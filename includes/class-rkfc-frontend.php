<?php
/**
 * Front-end output.
 *
 * The CTA is rendered once in the footer. The script only reads a JSON
 * config and the markup; it never sends anything to this site. Clicks
 * are reported to Google Analytics only when gtag or dataLayer exists.
 *
 * @package RekimeeFloatingCTA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the floating CTA.
 */
class RKFC_Frontend {

	/**
	 * Icon paths, drawn on a 24px grid with a 2px stroke.
	 *
	 * @var array<string, string>
	 */
	const ICONS = array(
		'arrow' => 'M5 12h14M13 6l6 6-6 6',
		'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z',
		'chat'  => 'M4 5h16v11H10l-5 4v-4H4z',
		'mail'  => 'M3 6h18v12H3zM3 7l9 6 9-6',
		'check' => 'M5 12l4 4L19 6',
		'line'  => 'M12 4c5 0 9 3.1 9 7s-4 7-9 7c-.9 0-1.8-.1-2.6-.3L5 20l1.1-3.6C4.2 15.1 3 13.2 3 11c0-3.9 4-7 9-7zM8 9.5v3h2M12.5 9.5v3M15 12.5v-3l2 3v-3',
	);

	/**
	 * Settings for the current request, or null when the CTA is not shown.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $settings = null;

	/**
	 * Registers hooks.
	 */
	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// Before wp_print_footer_scripts (priority 20) so the markup exists when the script runs.
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );
	}

	/**
	 * Decides whether the CTA belongs on this request.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return bool
	 */
	public static function should_display( array $s ) {
		if ( is_admin() || is_feed() || is_embed() || is_404() || is_customize_preview() ) {
			return false;
		}

		if ( 'off' === $s['mode'] ) {
			return false;
		}
		if ( 'admins' === $s['mode'] && ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( 'logged_out' === $s['visitor'] && is_user_logged_in() ) {
			return false;
		}
		if ( 'logged_in' === $s['visitor'] && ! is_user_logged_in() ) {
			return false;
		}

		if ( '' === $s['btn1_text'] && '' === $s['headline'] ) {
			return false;
		}

		$end = RKFC_Settings::to_timestamp( $s['schedule_end'] );
		// The start time is checked only in the browser, so a page cached
		// before the start still shows the CTA once the start time passes.
		if ( $end && time() >= $end ) {
			return false;
		}

		if ( is_front_page() ) {
			$show = (bool) $s['show_front'];
		} elseif ( is_singular() ) {
			$post_id = get_queried_object_id();
			$show    = in_array( get_post_type( $post_id ), $s['post_types'], true )
				&& ! in_array( $post_id, $s['exclude_ids'], true );

			if ( $show && ! empty( $s['include_cat_ids'] ) && 'post' === get_post_type( $post_id ) ) {
				$show = has_category( $s['include_cat_ids'], $post_id );
			}
		} else {
			$show = (bool) $s['show_archives'];
		}

		/**
		 * Filters whether the floating CTA is shown on the current request.
		 *
		 * @param bool                 $show     Whether to show the CTA.
		 * @param array<string, mixed> $settings Sanitized settings.
		 */
		return (bool) apply_filters( 'rkfc_should_display', $show, $s );
	}

	/**
	 * Applies the first per-page rule that matches the current post.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<string, mixed> Settings with the rule applied; 'rule' holds its number or 0.
	 */
	public static function apply_rules( array $s ) {
		$s['rule'] = 0;
		if ( empty( $s['rules'] ) || ! is_singular() ) {
			return $s;
		}
		$post_id = get_queried_object_id();
		foreach ( $s['rules'] as $index => $rule ) {
			$match = in_array( $post_id, $rule['post_ids'], true )
				|| ( ! empty( $rule['cat_ids'] ) && has_category( $rule['cat_ids'], $post_id ) );
			if ( ! $match ) {
				continue;
			}
			if ( '' !== $rule['headline'] ) {
				$s['headline']    = $rule['headline'];
				$s['headline_sp'] = '';
			}
			if ( '' !== $rule['btn1_text'] ) {
				$s['btn1_text']    = $rule['btn1_text'];
				$s['btn1_text_sp'] = '';
			}
			if ( '' !== $rule['btn1_url'] ) {
				$s['btn1_url'] = $rule['btn1_url'];
			}
			$s['rule'] = $index + 1;
			break;
		}
		return $s;
	}

	/**
	 * Enqueues the CSS and JS only on pages that show the CTA.
	 */
	public static function enqueue(): void {
		$s = RKFC_Settings::get();
		if ( ! self::should_display( $s ) ) {
			return;
		}
		$s              = self::apply_rules( $s );
		self::$settings = $s;

		wp_enqueue_style( 'rkfc', RKFC_URL . 'assets/css/frontend.css', array(), RKFC_VERSION );
		wp_add_inline_style( 'rkfc', self::inline_css( $s ) );

		wp_enqueue_script( 'rkfc', RKFC_URL . 'assets/js/frontend.js', array(), RKFC_VERSION, true );
		wp_add_inline_script(
			'rkfc',
			'window.rkfcConfig = ' . wp_json_encode( self::script_config( $s ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * Relative luminance of a #rrggbb or #rgb color (WCAG 2).
	 *
	 * @param string $hex Sanitized hex color.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$out = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			$out += $weight * $c;
		}
		return $out;
	}

	/**
	 * Picks white or the ink color, whichever reads better on a background.
	 *
	 * @param string $bg  Background color.
	 * @param string $ink Ink color.
	 * @return string
	 */
	public static function text_on( $bg, $ink ) {
		$l     = self::luminance( $bg );
		$white = 1.05 / ( $l + 0.05 );
		$li    = self::luminance( $ink );
		$dark  = ( max( $l, $li ) + 0.05 ) / ( min( $l, $li ) + 0.05 );
		return $white >= $dark ? '#ffffff' : $ink;
	}

	/**
	 * Builds the CSS custom properties. Every value is a sanitized hex color or an integer.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return string
	 */
	public static function inline_css( array $s ) {
		return sprintf(
			'#rkfc,#rkfc-tab,#rkfc-progress{--rkfc-ink:%1$s;--rkfc-surface:%2$s;--rkfc-accent:%3$s;--rkfc-on-accent:%4$s;--rkfc-accent2:%5$s;--rkfc-on-accent2:%6$s;--rkfc-chip:%7$s;--rkfc-on-chip:%8$s;--rkfc-fs-pc:%9$dpx;--rkfc-fs-sp:%10$dpx;--rkfc-z:%11$d;}',
			$s['ink'],
			$s['surface'],
			$s['accent'],
			self::text_on( $s['accent'], $s['ink'] ),
			$s['accent2'],
			self::text_on( $s['accent2'], $s['ink'] ),
			$s['chip_bg'],
			self::text_on( $s['chip_bg'], $s['ink'] ),
			(int) $s['font_size_pc'],
			(int) $s['font_size_sp'],
			(int) $s['z_index']
		);
	}

	/**
	 * Converts HH:MM to minutes after midnight.
	 *
	 * @param string $time Time.
	 * @return int
	 */
	private static function minutes( $time ) {
		$parts = explode( ':', $time );
		return (int) $parts[0] * 60 + (int) ( $parts[1] ?? 0 );
	}

	/**
	 * Data the script needs. Strings are inserted with textContent, never as HTML.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<string, mixed>
	 */
	private static function script_config( array $s ) {
		$fingerprint = substr(
			md5(
				(string) wp_json_encode(
					array(
						$s['template'],
						$s['chip_text'],
						$s['kicker'],
						$s['headline'],
						$s['headline_sp'],
						$s['late_headline'],
						$s['btn1_text'],
						$s['btn1_text_sp'],
						$s['btn1_url'],
						$s['btn2_text'],
						$s['btn2_text_sp'],
						$s['btn2_url'],
						$s['btn3_text'],
						$s['btn3_text_sp'],
						$s['btn3_url'],
						$s['ab_headline'],
						$s['ab_btn1_text'],
						$s['rule'],
					)
				)
			),
			0,
			10
		);

		return array(
			'template'   => $s['template'],
			'scroll'     => (int) $s['trigger_scroll'],
			'delay'      => (int) $s['trigger_delay'],
			'exitIntent' => (bool) $s['exit_intent'],
			'tuck'       => (bool) $s['hide_on_scroll_down'],
			'closeDays'  => (int) $s['close_days'],
			'closeTab'   => (bool) $s['closable'] && 'tab' === $s['after_close'],
			'maxPerDay'  => (int) $s['max_per_day'],
			'source'     => $s['source'],
			'start'      => RKFC_Settings::to_timestamp( $s['schedule_start'] ),
			'end'        => RKFC_Settings::to_timestamp( $s['schedule_end'] ),
			'countdown'  => (bool) $s['countdown_enabled'],
			'progress'   => (bool) $s['progress_bar'],
			'attention'  => (bool) $s['attention'],
			'ga4'        => (bool) $s['ga4'],
			'pc'         => (bool) $s['show_pc'],
			'sp'         => (bool) $s['show_sp'],
			'campaign'   => $fingerprint,
			'rule'       => (int) $s['rule'],
			'tz'         => wp_timezone_string(),
			'i18n'       => array(
				/* translators: %s: number of days left before the end time. */
				'days' => __( '%s days', 'rekimee-floating-cta' ),
			),
			'hours'      => array(
				'enabled' => (bool) $s['hours_enabled'],
				'days'    => $s['hours_days'],
				'start'   => self::minutes( $s['hours_start'] ),
				'end'     => self::minutes( $s['hours_end'] ),
				'offText' => $s['off_text'],
			),
			'late'       => array(
				'enabled' => (bool) $s['late_enabled'] && '' !== $s['late_headline'],
				'percent' => (int) $s['late_percent'],
				'text'    => $s['late_headline'],
			),
			'ab'         => array(
				'enabled'  => (bool) $s['ab_enabled'] && ( '' !== $s['ab_headline'] || '' !== $s['ab_btn1_text'] ),
				'split'    => (int) $s['ab_split'],
				'headline' => $s['ab_headline'],
				'btnText'  => $s['ab_btn1_text'],
			),
		);
	}

	/**
	 * Builds the rel attribute for a button.
	 *
	 * @param array<string, mixed> $s      Settings.
	 * @param string               $prefix btn1, btn2 or btn3.
	 * @return string
	 */
	private static function rel( array $s, $prefix ) {
		$rel = array();
		if ( $s[ $prefix . '_new_tab' ] ) {
			$rel[] = 'noopener';
			$rel[] = 'noreferrer';
		}
		if ( $s[ $prefix . '_nofollow' ] ) {
			$rel[] = 'nofollow';
		}
		if ( $s[ $prefix . '_sponsored' ] ) {
			$rel[] = 'sponsored';
		}
		return implode( ' ', $rel );
	}

	/**
	 * Prints text whose line breaks become <br>. Each line is escaped.
	 *
	 * @param string $text Text.
	 */
	private static function lines( $text ): void {
		foreach ( explode( "\n", $text ) as $i => $line ) {
			if ( $i > 0 ) {
				echo '<br>';
			}
			echo esc_html( $line );
		}
	}

	/**
	 * Prints a text that may have a shorter smartphone version.
	 *
	 * @param string $pc   PC text.
	 * @param string $sp   Smartphone text; empty means same as PC.
	 * @param string $role Role used by the script to swap the text.
	 */
	private static function dual_text( $pc, $sp, $role ): void {
		if ( '' === $sp || $sp === $pc ) {
			echo '<span data-rkfc-text="' . esc_attr( $role ) . '">';
			self::lines( $pc );
			echo '</span>';
			return;
		}
		echo '<span class="rkfc__pc" data-rkfc-text="' . esc_attr( $role ) . '">';
		self::lines( $pc );
		echo '</span><span class="rkfc__sp" data-rkfc-text="' . esc_attr( $role ) . '">';
		self::lines( $sp );
		echo '</span>';
	}

	/**
	 * Prints an icon.
	 *
	 * @param string $name Icon name.
	 */
	private static function icon( $name ): void {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return;
		}
		echo '<svg class="rkfc__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . esc_attr( self::ICONS[ $name ] ) . '"/></svg>';
	}

	/**
	 * Prints one button.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @param int                  $n Button number.
	 */
	private static function button( array $s, $n ): void {
		$prefix = 'btn' . $n;
		$text   = $s[ $prefix . '_text' ];
		if ( '' === $text ) {
			return;
		}
		$url = $s[ $prefix . '_url' ];
		$rel = self::rel( $s, $prefix );

		$icon = $s[ $prefix . '_icon' ];
		echo '<a class="rkfc__btn rkfc__btn--' . esc_attr( (string) $n ) . ( 'none' === $icon ? '' : ' rkfc__btn--icon-' . esc_attr( $icon ) ) . '" data-rkfc-btn="' . esc_attr( (string) $n ) . '"';
		if ( '' !== $url ) {
			echo ' href="' . esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ) . '"';
		}
		if ( $s[ $prefix . '_new_tab' ] ) {
			echo ' target="_blank"';
		}
		if ( '' !== $rel ) {
			echo ' rel="' . esc_attr( $rel ) . '"';
		}
		if ( $s['hours_enabled'] && $s[ $prefix . '_hours_only' ] ) {
			echo ' data-rkfc-hours="1"';
		}
		echo '><span class="rkfc__btn-in">';
		self::icon( $icon );
		echo '<span class="rkfc__btn-label">';
		self::dual_text( $text, $s[ $prefix . '_text_sp' ], 'btn' . $n );
		echo '</span></span></a>';
	}

	/**
	 * Prints the photo of the person, if any.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function avatar( array $s ): void {
		if ( $s['avatar_id'] <= 0 ) {
			return;
		}
		echo wp_kses_post(
			wp_get_attachment_image(
				$s['avatar_id'],
				array( 96, 96 ),
				false,
				array(
					'class'    => 'rkfc__avatar',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			)
		);
	}

	/**
	 * Prints the label, small line and headline.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function body( array $s ): void {
		echo '<div class="rkfc__body">';
		if ( '' !== $s['chip_text'] || '' !== $s['kicker'] ) {
			echo '<p class="rkfc__meta">';
			if ( '' !== $s['chip_text'] ) {
				echo '<span class="rkfc__chip"><span>' . esc_html( $s['chip_text'] ) . '</span></span>';
			}
			if ( '' !== $s['kicker'] ) {
				echo '<span class="rkfc__kicker">' . esc_html( $s['kicker'] ) . '</span>';
			}
			echo '</p>';
		}
		if ( '' !== $s['headline'] ) {
			echo '<p class="rkfc__headline">';
			self::dual_text( $s['headline'], $s['headline_sp'], 'headline' );
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * Prints the person block of the consultation card: photo, name, role and status.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function person( array $s ): void {
		$has_face = $s['avatar_id'] > 0;
		if ( $has_face ) {
			echo '<div class="rkfc__face">';
			self::avatar( $s );
			echo '<span class="rkfc__dot" aria-hidden="true"></span></div>';
		}
		echo '<div class="rkfc__main">';
		if ( '' !== $s['person_name'] || '' !== $s['person_role'] || '' !== $s['status_text'] ) {
			echo '<p class="rkfc__who">';
			if ( '' !== $s['person_name'] ) {
				echo '<span class="rkfc__name">' . esc_html( $s['person_name'] ) . '</span>';
			}
			if ( '' !== $s['person_role'] ) {
				echo '<span class="rkfc__role">' . esc_html( $s['person_role'] ) . '</span>';
			}
			if ( '' !== $s['status_text'] ) {
				echo '<span class="rkfc__status" data-rkfc-status>';
				if ( ! $has_face ) {
					echo '<span class="rkfc__dot" aria-hidden="true"></span>';
				}
				echo '<span data-rkfc-status-text>' . esc_html( $s['status_text'] ) . '</span></span>';
			}
			echo '</p>';
		}
		self::body( $s );
		echo '</div>';
	}

	/**
	 * Prints the CTA markup in the footer.
	 */
	public static function render(): void {
		$s = self::$settings;
		if ( null === $s ) {
			return;
		}

		$classes = array(
			'rkfc',
			'rkfc--t-' . $s['template'],
			'rkfc--s-' . $s['skin'],
			'rkfc--pc-' . $s['pc_position'],
			'rkfc--anim-' . $s['animation'],
		);
		if ( 'consult' === $s['template'] && $s['avatar_id'] > 0 ) {
			$classes[] = 'rkfc--has-face';
		}

		if ( $s['progress_bar'] ) {
			echo '<div id="rkfc-progress" class="rkfc-progress" aria-hidden="true" hidden><span></span></div>';
		}

		echo '<div id="rkfc" class="' . esc_attr( implode( ' ', $classes ) ) . '" role="complementary" aria-label="' . esc_attr__( 'Call to action', 'rekimee-floating-cta' ) . '" hidden>';

		if ( $s['countdown_enabled'] && '' !== $s['schedule_end'] ) {
			echo '<p class="rkfc__count" hidden><span class="rkfc__count-label">' . esc_html( $s['countdown_text'] ) . '</span> <span class="rkfc__count-time" data-rkfc-count></span></p>';
		}

		echo '<div class="rkfc__card">';

		if ( 'dock' !== $s['template'] ) {
			echo '<div class="rkfc__head">';
			if ( 'consult' === $s['template'] ) {
				self::person( $s );
			} else {
				self::body( $s );
			}
			echo '</div>';
		}

		echo '<div class="rkfc__buttons">';
		for ( $n = 1; $n <= RKFC_Settings::BUTTONS; $n++ ) {
			self::button( $s, $n );
		}
		echo '</div>';

		if ( $s['closable'] ) {
			echo '<button type="button" class="rkfc__close" aria-label="' . esc_attr__( 'Close', 'rekimee-floating-cta' ) . '"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
		}

		echo '</div>';

		if ( 'admins' === $s['mode'] ) {
			echo '<span class="rkfc__badge">' . esc_html__( 'Visible to administrators only', 'rekimee-floating-cta' ) . '</span>';
		}

		echo '</div>';

		if ( $s['closable'] && 'tab' === $s['after_close'] ) {
			// Name the tab after what it brings back: the main button.
			$label = '' !== $s['btn1_text_sp'] ? $s['btn1_text_sp'] : ( '' !== $s['btn1_text'] ? $s['btn1_text'] : $s['chip_text'] );
			echo '<button type="button" id="rkfc-tab" class="rkfc-tab rkfc-tab--t-' . esc_attr( $s['template'] ) . ' rkfc-tab--s-' . esc_attr( $s['skin'] ) . ' rkfc-tab--pc-' . esc_attr( $s['pc_position'] ) . '" aria-label="' . esc_attr__( 'Show the message again', 'rekimee-floating-cta' ) . '" hidden>';
			if ( 'consult' === $s['template'] && $s['avatar_id'] > 0 ) {
				self::avatar( $s );
			} else {
				echo '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 15l6-6 6 6"/></svg>';
			}
			echo '<span class="rkfc-tab__label">' . esc_html( self::short( $label ) ) . '</span></button>';
		}
	}

	/**
	 * Shortens a label for the reopen tab.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function short( $text ) {
		$text = str_replace( "\n", ' ', $text );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 12 ) {
			return mb_substr( $text, 0, 11 ) . '…';
		}
		return $text;
	}
}
