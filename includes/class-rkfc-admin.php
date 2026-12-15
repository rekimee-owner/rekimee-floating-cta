<?php
/**
 * Settings screen.
 *
 * Saving goes through options.php and the Settings API, which checks the
 * nonce and the manage_options capability before RKFC_Settings::sanitize runs.
 *
 * @package RekimeeFloatingCTA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen.
 */
class RKFC_Admin {

	const PAGE = 'rekimee-floating-cta';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Registers hooks.
	 */
	public static function register_hooks(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RKFC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the page under Settings.
	 */
	public static function menu(): void {
		$hook       = add_options_page(
			__( 'Floating CTA', 'rekimee-floating-cta' ),
			__( 'Floating CTA', 'rekimee-floating-cta' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
		self::$hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'rekimee-floating-cta' ) . '</a>' );
		return $links;
	}

	/**
	 * Loads the color picker, media picker and preview script on this page only.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function assets( $hook ): void {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'rkfc-front', RKFC_URL . 'assets/css/frontend.css', array(), RKFC_VERSION );
		wp_enqueue_style( 'rkfc-admin', RKFC_URL . 'assets/css/admin.css', array( 'rkfc-front' ), RKFC_VERSION );
		wp_enqueue_script( 'rkfc-admin', RKFC_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), RKFC_VERSION, true );
		wp_add_inline_script(
			'rkfc-admin',
			'window.rkfcAdmin = ' . wp_json_encode(
				array(
					'icons' => RKFC_Frontend::ICONS,
					'pick'  => __( 'Choose a photo', 'rekimee-floating-cta' ),
					'use'   => __( 'Use this photo', 'rekimee-floating-cta' ),
					/* translators: %s: number of days left before the end time. */
					'days'  => __( '%s days', 'rekimee-floating-cta' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Field name helper.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function name( $key ) {
		return RKFC_Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Prints the description under a field.
	 *
	 * @param string $help Help text.
	 */
	private static function help( $help ): void {
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
	}

	/**
	 * Prints a row that only holds a note.
	 *
	 * @param string $help Note.
	 */
	private static function help_row( $help ): void {
		echo '<tr><td colspan="2" class="rkfc-note">';
		self::help( $help );
		echo '</td></tr>';
	}

	/**
	 * Prints a text input.
	 *
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $key   Key.
	 * @param string               $label Label.
	 * @param string               $help  Help text.
	 * @param string               $type  Input type.
	 */
	private static function text( array $s, $key, $label, $help = '', $type = 'text' ): void {
		$value = is_array( $s[ $key ] ) ? implode( ', ', $s[ $key ] ) : (string) $s[ $key ];
		echo '<tr><th scope="row"><label for="rkfc-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		printf(
			'<input type="%1$s" id="rkfc-%2$s" name="%3$s" value="%4$s" class="%5$s" data-rkfc="%2$s"%6$s>',
			esc_attr( $type ),
			esc_attr( $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( $value ),
			esc_attr( 'number' === $type || 'time' === $type ? 'small-text' : 'regular-text' ),
			'number' === $type ? ' min="0" step="1"' : ''
		);
		self::help( $help );
		echo '</td></tr>';
	}

	/**
	 * Prints a textarea for text that may hold line breaks.
	 *
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $key   Key.
	 * @param string               $label Label.
	 * @param string               $help  Help text.
	 */
	private static function textarea( array $s, $key, $label, $help = '' ): void {
		echo '<tr><th scope="row"><label for="rkfc-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		printf(
			'<textarea id="rkfc-%1$s" name="%2$s" rows="2" class="large-text" data-rkfc="%1$s">%3$s</textarea>',
			esc_attr( $key ),
			esc_attr( self::name( $key ) ),
			esc_textarea( (string) $s[ $key ] )
		);
		self::help( $help );
		echo '</td></tr>';
	}

	/**
	 * Prints a color input.
	 *
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $key   Key.
	 * @param string               $label Label.
	 */
	private static function color( array $s, $key, $label ): void {
		echo '<tr><th scope="row"><label for="rkfc-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		printf(
			'<input type="text" id="rkfc-%1$s" name="%2$s" value="%3$s" class="rkfc-color" data-rkfc="%1$s" data-default-color="%4$s">',
			esc_attr( $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( $s[ $key ] ),
			esc_attr( RKFC_Settings::defaults()[ $key ] )
		);
		echo '</td></tr>';
	}

	/**
	 * Prints a checkbox.
	 *
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $key   Key.
	 * @param string               $label Row label.
	 * @param string               $text  Checkbox text.
	 */
	private static function checkbox( array $s, $key, $label, $text ): void {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label>';
		printf(
			'<input type="checkbox" name="%1$s" value="1" data-rkfc="%2$s"%3$s> %4$s',
			esc_attr( self::name( $key ) ),
			esc_attr( $key ),
			checked( (bool) $s[ $key ], true, false ),
			esc_html( $text )
		);
		echo '</label></td></tr>';
	}

	/**
	 * Prints a select box.
	 *
	 * @param array<string, mixed>  $s       Settings.
	 * @param string                $key     Key.
	 * @param string                $label   Label.
	 * @param array<string, string> $options Value => label.
	 * @param string                $help    Help text.
	 */
	private static function select( array $s, $key, $label, array $options, $help = '' ): void {
		echo '<tr><th scope="row"><label for="rkfc-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		printf( '<select id="rkfc-%1$s" name="%2$s" data-rkfc="%1$s">', esc_attr( $key ), esc_attr( self::name( $key ) ) );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $s[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
		self::help( $help );
		echo '</td></tr>';
	}

	/**
	 * Prints a section heading and opens its table.
	 *
	 * @param string $title Title.
	 * @param string $intro Short note under the heading.
	 */
	private static function section( $title, $intro = '' ): void {
		echo '<h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $intro ) {
			echo '<p>' . esc_html( $intro ) . '</p>';
		}
		echo '<table class="form-table" role="presentation">';
	}

	/**
	 * Icon choices.
	 *
	 * @return array<string, string>
	 */
	private static function icon_choices() {
		return array(
			'none'  => __( 'No icon', 'rekimee-floating-cta' ),
			'arrow' => __( 'Arrow', 'rekimee-floating-cta' ),
			'phone' => __( 'Phone', 'rekimee-floating-cta' ),
			'chat'  => __( 'Chat', 'rekimee-floating-cta' ),
			'mail'  => __( 'Mail', 'rekimee-floating-cta' ),
			'check' => __( 'Check mark', 'rekimee-floating-cta' ),
			'line'  => __( 'Message bubble (for LINE and similar)', 'rekimee-floating-cta' ),
		);
	}

	/**
	 * Prints the fields for one button.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @param int                  $n Button number.
	 */
	private static function button_fields( array $s, $n ): void {
		$p = 'btn' . $n;
		/* translators: %d: button number. */
		self::section( sprintf( __( 'Button %d', 'rekimee-floating-cta' ), $n ), 1 === $n ? __( 'The main button. Leave the text of buttons 2 and 3 empty to hide them.', 'rekimee-floating-cta' ) : '' );
		self::text( $s, $p . '_text', __( 'Text', 'rekimee-floating-cta' ) );
		self::text( $s, $p . '_text_sp', __( 'Text on smartphones', 'rekimee-floating-cta' ), __( 'Leave empty to use the same text as PC. A shorter text keeps the button on one line.', 'rekimee-floating-cta' ) );
		self::text( $s, $p . '_url', __( 'Link', 'rekimee-floating-cta' ), __( 'http, https, tel: and mailto: links, or a path such as /contact/.', 'rekimee-floating-cta' ) );
		self::select( $s, $p . '_icon', __( 'Icon', 'rekimee-floating-cta' ), self::icon_choices() );
		self::checkbox( $s, $p . '_hours_only', __( 'Opening hours', 'rekimee-floating-cta' ), __( 'Show this button only during opening hours (for phone and chat)', 'rekimee-floating-cta' ) );
		self::checkbox( $s, $p . '_new_tab', __( 'Open in', 'rekimee-floating-cta' ), __( 'Open the link in a new tab', 'rekimee-floating-cta' ) );
		self::checkbox( $s, $p . '_nofollow', __( 'rel="nofollow"', 'rekimee-floating-cta' ), __( 'Add nofollow', 'rekimee-floating-cta' ) );
		self::checkbox( $s, $p . '_sponsored', __( 'rel="sponsored"', 'rekimee-floating-cta' ), __( 'Add sponsored (for ads and affiliate links)', 'rekimee-floating-cta' ) );
		echo '</table>';
	}

	/**
	 * Prints the photo picker.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function avatar_field( array $s ): void {
		$url = $s['avatar_id'] > 0 ? wp_get_attachment_image_url( $s['avatar_id'], 'thumbnail' ) : '';
		echo '<tr><th scope="row">' . esc_html__( 'Photo of the person', 'rekimee-floating-cta' ) . '</th><td class="rkfc-avatar-field">';
		printf(
			'<input type="hidden" name="%1$s" value="%2$d" data-rkfc="avatar_id" data-url="%3$s">',
			esc_attr( self::name( 'avatar_id' ) ),
			(int) $s['avatar_id'],
			esc_url( (string) $url )
		);
		printf(
			'<img class="rkfc-avatar-thumb" src="%1$s" alt=""%2$s>',
			esc_url( (string) $url ),
			$url ? '' : ' hidden'
		);
		echo '<button type="button" class="button rkfc-avatar-pick">' . esc_html__( 'Choose a photo', 'rekimee-floating-cta' ) . '</button> ';
		echo '<button type="button" class="button-link rkfc-avatar-clear">' . esc_html__( 'Remove', 'rekimee-floating-cta' ) . '</button>';
		self::help( __( 'Used by the consultation card. A square photo of a real member of staff works best.', 'rekimee-floating-cta' ) );
		echo '</td></tr>';
	}

	/**
	 * Prints the opening days.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function days_field( array $s ): void {
		$names = array(
			0 => __( 'Sun', 'rekimee-floating-cta' ),
			1 => __( 'Mon', 'rekimee-floating-cta' ),
			2 => __( 'Tue', 'rekimee-floating-cta' ),
			3 => __( 'Wed', 'rekimee-floating-cta' ),
			4 => __( 'Thu', 'rekimee-floating-cta' ),
			5 => __( 'Fri', 'rekimee-floating-cta' ),
			6 => __( 'Sat', 'rekimee-floating-cta' ),
		);
		echo '<tr><th scope="row">' . esc_html__( 'Open on', 'rekimee-floating-cta' ) . '</th><td>';
		foreach ( $names as $day => $label ) {
			printf(
				'<label class="rkfc-inline"><input type="checkbox" name="%1$s[]" value="%2$d"%3$s> %4$s</label>',
				esc_attr( self::name( 'hours_days' ) ),
				(int) $day,
				checked( in_array( $day, $s['hours_days'], true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</td></tr>';
	}

	/**
	 * Prints the per-page rules.
	 *
	 * @param array<string, mixed> $s Settings.
	 */
	private static function rules_field( array $s ): void {
		echo '<h2>' . esc_html__( 'Per-page messages', 'rekimee-floating-cta' ) . '</h2>';
		echo '<p>' . esc_html__( 'Change the headline and the main button on posts in certain categories or with certain IDs. The first matching row wins. Empty fields keep the usual text.', 'rekimee-floating-cta' ) . '</p>';
		echo '<table class="widefat striped rkfc-rules"><thead><tr>';
		foreach ( array( __( 'Category IDs', 'rekimee-floating-cta' ), __( 'Post IDs', 'rekimee-floating-cta' ), __( 'Headline', 'rekimee-floating-cta' ), __( 'Button text', 'rekimee-floating-cta' ), __( 'Button link', 'rekimee-floating-cta' ) ) as $head ) {
			echo '<th scope="col">' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		for ( $i = 0; $i < RKFC_Settings::RULES; $i++ ) {
			$rule = $s['rules'][ $i ] ?? array(
				'cat_ids'   => array(),
				'post_ids'  => array(),
				'headline'  => '',
				'btn1_text' => '',
				'btn1_url'  => '',
			);
			$base = self::name( 'rules' ) . '[' . $i . ']';
			echo '<tr>';
			printf( '<td><input type="text" name="%1$s[cat_ids]" value="%2$s" class="widefat" aria-label="%3$s"></td>', esc_attr( $base ), esc_attr( implode( ', ', $rule['cat_ids'] ) ), esc_attr__( 'Category IDs', 'rekimee-floating-cta' ) );
			printf( '<td><input type="text" name="%1$s[post_ids]" value="%2$s" class="widefat" aria-label="%3$s"></td>', esc_attr( $base ), esc_attr( implode( ', ', $rule['post_ids'] ) ), esc_attr__( 'Post IDs', 'rekimee-floating-cta' ) );
			printf( '<td><textarea name="%1$s[headline]" rows="2" class="widefat" aria-label="%3$s">%2$s</textarea></td>', esc_attr( $base ), esc_textarea( $rule['headline'] ), esc_attr__( 'Headline', 'rekimee-floating-cta' ) );
			printf( '<td><input type="text" name="%1$s[btn1_text]" value="%2$s" class="widefat" aria-label="%3$s"></td>', esc_attr( $base ), esc_attr( $rule['btn1_text'] ), esc_attr__( 'Button text', 'rekimee-floating-cta' ) );
			printf( '<td><input type="text" name="%1$s[btn1_url]" value="%2$s" class="widefat" aria-label="%3$s"></td>', esc_attr( $base ), esc_attr( $rule['btn1_url'] ), esc_attr__( 'Button link', 'rekimee-floating-cta' ) );
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Renders the settings page.
	 */
	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = RKFC_Settings::get();
		?>
		<div class="wrap rkfc-admin">
			<h1><?php esc_html_e( 'Floating CTA', 'rekimee-floating-cta' ); ?></h1>

			<div class="rkfc-preview-wrap" aria-hidden="true">
				<div class="rkfc-preview-col">
					<p class="rkfc-preview-label"><?php esc_html_e( 'PC', 'rekimee-floating-cta' ); ?></p>
					<div class="rkfc-preview-stage rkfc-preview-pc" id="rkfc-preview-pc"></div>
				</div>
				<div class="rkfc-preview-col">
					<p class="rkfc-preview-label"><?php esc_html_e( 'Smartphone', 'rekimee-floating-cta' ); ?></p>
					<div class="rkfc-preview-stage rkfc-preview-sp" id="rkfc-preview-sp"></div>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( RKFC_Settings::GROUP );

				self::section( __( 'Display', 'rekimee-floating-cta' ) );
				self::select(
					$s,
					'mode',
					__( 'Status', 'rekimee-floating-cta' ),
					array(
						'off'      => __( 'Off', 'rekimee-floating-cta' ),
						'admins'   => __( 'Administrators only (test)', 'rekimee-floating-cta' ),
						'everyone' => __( 'Everyone', 'rekimee-floating-cta' ),
					)
				);
				self::select(
					$s,
					'template',
					__( 'Design', 'rekimee-floating-cta' ),
					array(
						'bold'    => __( 'Bold card: thick border, slanted button, offset shadow', 'rekimee-floating-cta' ),
						'consult' => __( 'Consultation card: photo, opening status and two buttons', 'rekimee-floating-cta' ),
						'dock'    => __( 'Button dock: up to three buttons where the thumb rests', 'rekimee-floating-cta' ),
					),
					__( 'The button dock shows the buttons only, without the headline.', 'rekimee-floating-cta' )
				);
				self::select(
					$s,
					'skin',
					__( 'Look', 'rekimee-floating-cta' ),
					array(
						'brand' => __( 'Sharp: thick border and offset shadow', 'rekimee-floating-cta' ),
						'soft'  => __( 'Soft: rounded corners and a light shadow', 'rekimee-floating-cta' ),
					)
				);
				self::select(
					$s,
					'pc_position',
					__( 'Position on PC', 'rekimee-floating-cta' ),
					array(
						'right'  => __( 'Bottom right', 'rekimee-floating-cta' ),
						'left'   => __( 'Bottom left', 'rekimee-floating-cta' ),
						'center' => __( 'Bottom center', 'rekimee-floating-cta' ),
					),
					__( 'On smartphones it always sits at the bottom of the screen.', 'rekimee-floating-cta' )
				);
				self::checkbox( $s, 'show_pc', __( 'PC', 'rekimee-floating-cta' ), __( 'Show on screens 768px and wider', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'show_sp', __( 'Smartphone', 'rekimee-floating-cta' ), __( 'Show on screens narrower than 768px', 'rekimee-floating-cta' ) );
				echo '</table>';

				self::section( __( 'Text', 'rekimee-floating-cta' ) );
				self::text( $s, 'chip_text', __( 'Label', 'rekimee-floating-cta' ), __( 'A short tag such as "Free".', 'rekimee-floating-cta' ) );
				self::text( $s, 'kicker', __( 'Small line', 'rekimee-floating-cta' ), __( 'Shown next to the label.', 'rekimee-floating-cta' ) );
				self::textarea( $s, 'headline', __( 'Headline', 'rekimee-floating-cta' ), __( 'Up to three lines.', 'rekimee-floating-cta' ) );
				self::textarea( $s, 'headline_sp', __( 'Headline on smartphones', 'rekimee-floating-cta' ), __( 'Leave empty to use the same text as PC.', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'late_enabled', __( 'Near the end', 'rekimee-floating-cta' ), __( 'Change the headline for readers who have read most of the page', 'rekimee-floating-cta' ) );
				self::text( $s, 'late_percent', __( 'Read at least (%)', 'rekimee-floating-cta' ), '', 'number' );
				self::textarea( $s, 'late_headline', __( 'Headline near the end', 'rekimee-floating-cta' ) );
				echo '</table>';

				for ( $n = 1; $n <= RKFC_Settings::BUTTONS; $n++ ) {
					self::button_fields( $s, $n );
				}

				self::section( __( 'Person and opening hours', 'rekimee-floating-cta' ), __( 'The photo and status appear on the consultation card. Opening hours also control buttons marked as opening hours only.', 'rekimee-floating-cta' ) );
				self::avatar_field( $s );
				self::text( $s, 'person_name', __( 'Name', 'rekimee-floating-cta' ), __( 'Shown next to the photo on the consultation card.', 'rekimee-floating-cta' ) );
				self::text( $s, 'person_role', __( 'Role', 'rekimee-floating-cta' ), __( 'For example "Career adviser".', 'rekimee-floating-cta' ) );
				self::text( $s, 'status_text', __( 'Status line', 'rekimee-floating-cta' ), __( 'For example "Advisers are available now". A green dot appears during opening hours.', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'hours_enabled', __( 'Opening hours', 'rekimee-floating-cta' ), __( 'Use opening hours (site time zone)', 'rekimee-floating-cta' ) );
				self::days_field( $s );
				self::text( $s, 'hours_start', __( 'From', 'rekimee-floating-cta' ), '', 'time' );
				self::text( $s, 'hours_end', __( 'Until', 'rekimee-floating-cta' ), __( 'An earlier time than "From" means past midnight.', 'rekimee-floating-cta' ), 'time' );
				self::text( $s, 'off_text', __( 'Status outside opening hours', 'rekimee-floating-cta' ), __( 'Leave empty to hide the status line outside opening hours.', 'rekimee-floating-cta' ) );
				echo '</table>';

				self::section( __( 'Extras', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'countdown_enabled', __( 'Countdown', 'rekimee-floating-cta' ), __( 'Show the time left until the end time set under "Where it appears"', 'rekimee-floating-cta' ) );
				self::text( $s, 'countdown_text', __( 'Text before the countdown', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'progress_bar', __( 'Reading progress', 'rekimee-floating-cta' ), __( 'Show a thin line at the top of the page that grows as the reader scrolls', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'attention', __( 'Small nudge', 'rekimee-floating-cta' ), __( 'Move the card once, gently, shortly after it appears (skipped for visitors who turn off animations)', 'rekimee-floating-cta' ) );
				echo '</table>';

				self::section( __( 'A/B test', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'ab_enabled', __( 'A/B test', 'rekimee-floating-cta' ), __( 'Show version B to some visitors', 'rekimee-floating-cta' ) );
				self::textarea( $s, 'ab_headline', __( 'Headline (B)', 'rekimee-floating-cta' ) );
				self::text( $s, 'ab_btn1_text', __( 'Main button text (B)', 'rekimee-floating-cta' ) );
				self::text( $s, 'ab_split', __( 'Share of visitors who see B (%)', 'rekimee-floating-cta' ), __( 'Each visitor keeps the same version. Results appear in Google Analytics as the rkfc_click event, split by rkfc_variant.', 'rekimee-floating-cta' ), 'number' );
				echo '</table>';

				self::section( __( 'Colors and size', 'rekimee-floating-cta' ) );
				self::color( $s, 'ink', __( 'Text and border', 'rekimee-floating-cta' ) );
				self::color( $s, 'surface', __( 'Card background', 'rekimee-floating-cta' ) );
				self::color( $s, 'accent', __( 'Main button (bold card)', 'rekimee-floating-cta' ) );
				self::color( $s, 'accent2', __( 'Shadow, main button of the other designs, progress line', 'rekimee-floating-cta' ) );
				self::color( $s, 'chip_bg', __( 'Label and countdown', 'rekimee-floating-cta' ) );
				self::help_row( __( 'Text on each color is set to white or the text color automatically, whichever is easier to read.', 'rekimee-floating-cta' ) );
				self::text( $s, 'font_size_pc', __( 'Font size on PC (px)', 'rekimee-floating-cta' ), '', 'number' );
				self::text( $s, 'font_size_sp', __( 'Font size on smartphones (px)', 'rekimee-floating-cta' ), '', 'number' );
				self::select(
					$s,
					'animation',
					__( 'How it appears', 'rekimee-floating-cta' ),
					array(
						'slide' => __( 'Slide in', 'rekimee-floating-cta' ),
						'fade'  => __( 'Fade in', 'rekimee-floating-cta' ),
						'none'  => __( 'Appear at once', 'rekimee-floating-cta' ),
					)
				);
				self::text( $s, 'z_index', __( 'Stacking order (z-index)', 'rekimee-floating-cta' ), __( 'Raise this if another element covers the CTA.', 'rekimee-floating-cta' ), 'number' );
				echo '</table>';

				self::section( __( 'When it appears', 'rekimee-floating-cta' ) );
				self::text( $s, 'trigger_scroll', __( 'After scrolling (px)', 'rekimee-floating-cta' ), __( '0 shows it right away.', 'rekimee-floating-cta' ), 'number' );
				self::text( $s, 'trigger_delay', __( 'After waiting (seconds)', 'rekimee-floating-cta' ), __( 'Both conditions must be met.', 'rekimee-floating-cta' ), 'number' );
				self::checkbox( $s, 'exit_intent', __( 'Exit intent', 'rekimee-floating-cta' ), __( 'Also show it when the mouse leaves the top of the window (PC)', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'hide_on_scroll_down', __( 'Get out of the way', 'rekimee-floating-cta' ), __( 'Hide while scrolling down and come back when scrolling up', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'closable', __( 'Close button', 'rekimee-floating-cta' ), __( 'Show a close button', 'rekimee-floating-cta' ) );
				self::select(
					$s,
					'after_close',
					__( 'After closing', 'rekimee-floating-cta' ),
					array(
						'tab'  => __( 'Leave a small tab that brings it back', 'rekimee-floating-cta' ),
						'hide' => __( 'Hide it completely', 'rekimee-floating-cta' ),
					)
				);
				self::text( $s, 'close_days', __( 'Stay closed for (days)', 'rekimee-floating-cta' ), __( '0 hides it until the browser tab is closed. Changing the text or link shows it again.', 'rekimee-floating-cta' ), 'number' );
				self::text( $s, 'max_per_day', __( 'Times per visitor per day', 'rekimee-floating-cta' ), __( '0 means no limit.', 'rekimee-floating-cta' ), 'number' );
				self::select(
					$s,
					'source',
					__( 'Visitors who came from', 'rekimee-floating-cta' ),
					array(
						'all'      => __( 'Anywhere', 'rekimee-floating-cta' ),
						'search'   => __( 'Search engines', 'rekimee-floating-cta' ),
						'social'   => __( 'Social media', 'rekimee-floating-cta' ),
						'campaign' => __( 'Ads and links with UTM parameters', 'rekimee-floating-cta' ),
					),
					__( 'Decided by the first page of each visit.', 'rekimee-floating-cta' )
				);
				echo '</table>';

				self::section( __( 'Where it appears', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'show_front', __( 'Front page', 'rekimee-floating-cta' ), __( 'Show on the front page', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'show_archives', __( 'Lists', 'rekimee-floating-cta' ), __( 'Show on category, tag, search and other list pages', 'rekimee-floating-cta' ) );

				echo '<tr><th scope="row">' . esc_html__( 'Post types', 'rekimee-floating-cta' ) . '</th><td>';
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
					if ( 'attachment' === $type->name ) {
						continue;
					}
					printf(
						'<label class="rkfc-inline"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>',
						esc_attr( self::name( 'post_types' ) ),
						esc_attr( $type->name ),
						checked( in_array( $type->name, $s['post_types'], true ), true, false ),
						esc_html( $type->labels->name )
					);
				}
				echo '</td></tr>';

				self::text( $s, 'include_cat_ids', __( 'Only these category IDs', 'rekimee-floating-cta' ), __( 'For posts. Separate with commas. Leave empty for all categories.', 'rekimee-floating-cta' ) );
				self::text( $s, 'exclude_ids', __( 'Hide on these post IDs', 'rekimee-floating-cta' ), __( 'Separate with commas.', 'rekimee-floating-cta' ) );
				self::select(
					$s,
					'visitor',
					__( 'Visitors', 'rekimee-floating-cta' ),
					array(
						'all'        => __( 'Everyone', 'rekimee-floating-cta' ),
						'logged_out' => __( 'Only visitors who are not logged in', 'rekimee-floating-cta' ),
						'logged_in'  => __( 'Only logged-in users', 'rekimee-floating-cta' ),
					)
				);
				self::text( $s, 'schedule_start', __( 'Start', 'rekimee-floating-cta' ), __( 'Site time zone. Leave empty to start now.', 'rekimee-floating-cta' ), 'datetime-local' );
				self::text( $s, 'schedule_end', __( 'End', 'rekimee-floating-cta' ), __( 'Leave empty for no end.', 'rekimee-floating-cta' ), 'datetime-local' );
				echo '</table>';

				self::rules_field( $s );

				self::section( __( 'Measurement', 'rekimee-floating-cta' ) );
				self::checkbox( $s, 'ga4', __( 'Google Analytics', 'rekimee-floating-cta' ), __( 'Send rkfc_impression, rkfc_click and rkfc_close events when GA4 (gtag or Tag Manager) is on the page', 'rekimee-floating-cta' ) );
				echo '</table>';

				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
