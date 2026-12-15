<?php
/**
 * Settings storage and sanitization.
 *
 * All settings live in one option (rkfc_settings). Every value is
 * sanitized against a fixed schema on save and again on read, so a
 * value that reaches the front end is always one of the shapes below.
 *
 * @package RekimeeFloatingCTA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings schema, defaults and sanitization.
 */
class RKFC_Settings {

	const OPTION = 'rkfc_settings';
	const GROUP  = 'rkfc_settings_group';

	/**
	 * Number of buttons and of per-page rules.
	 */
	const BUTTONS = 3;
	const RULES   = 5;

	/**
	 * Allowed values for choice fields.
	 *
	 * @var array<string, string[]>
	 */
	const CHOICES = array(
		'mode'        => array( 'off', 'admins', 'everyone' ),
		'template'    => array( 'bold', 'consult', 'dock' ),
		'skin'        => array( 'brand', 'soft' ),
		'after_close' => array( 'tab', 'hide' ),
		'pc_position' => array( 'right', 'left', 'center' ),
		'animation'   => array( 'slide', 'fade', 'none' ),
		'visitor'     => array( 'all', 'logged_out', 'logged_in' ),
		'source'      => array( 'all', 'search', 'social', 'campaign' ),
		'btn1_icon'   => array( 'none', 'arrow', 'phone', 'chat', 'mail', 'check', 'line' ),
		'btn2_icon'   => array( 'none', 'arrow', 'phone', 'chat', 'mail', 'check', 'line' ),
		'btn3_icon'   => array( 'none', 'arrow', 'phone', 'chat', 'mail', 'check', 'line' ),
	);

	/**
	 * Color fields.
	 *
	 * @var string[]
	 */
	const COLORS = array( 'ink', 'surface', 'accent', 'accent2', 'chip_bg' );

	/**
	 * Registers hooks.
	 */
	public static function register_hooks(): void {
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
	}

	/**
	 * Registers the option with the Settings API.
	 * options.php then checks the nonce and the manage_options capability.
	 */
	public static function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values. The defaults keep the CTA hidden from visitors
	 * until an administrator switches it on.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$defaults = array(
			'mode'          => 'admins',
			'template'      => 'bold',
			'skin'          => 'brand',
			'pc_position'   => 'right',
			'show_pc'       => true,
			'show_sp'       => true,

			'chip_text'     => '',
			'kicker'        => '',
			'headline'      => '',
			'headline_sp'   => '',
			'late_enabled'  => false,
			'late_percent'  => 70,
			'late_headline' => '',
		);

		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			$defaults[ 'btn' . $i . '_text' ]       = '';
			$defaults[ 'btn' . $i . '_url' ]        = '';
			$defaults[ 'btn' . $i . '_icon' ]       = 1 === $i ? 'arrow' : 'none';
			$defaults[ 'btn' . $i . '_new_tab' ]    = false;
			$defaults[ 'btn' . $i . '_nofollow' ]   = false;
			$defaults[ 'btn' . $i . '_sponsored' ]  = false;
			$defaults[ 'btn' . $i . '_hours_only' ] = false;
		}
		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			$defaults[ 'btn' . $i . '_text_sp' ] = '';
		}

		return array_merge(
			$defaults,
			array(
				'avatar_id'           => 0,
				'person_name'         => '',
				'person_role'         => '',
				'status_text'         => '',
				'hours_enabled'       => false,
				'hours_days'          => array( 1, 2, 3, 4, 5 ),
				'hours_start'         => '10:00',
				'hours_end'           => '19:00',
				'off_text'            => '',

				'countdown_enabled'   => false,
				'countdown_text'      => '',
				'progress_bar'        => false,
				'attention'           => true,

				'ab_enabled'          => false,
				'ab_headline'         => '',
				'ab_btn1_text'        => '',
				'ab_split'            => 50,

				'ink'                 => '#0b0b0f',
				'surface'             => '#ffffff',
				'accent'              => '#e5188c',
				'accent2'             => '#5246f0',
				'chip_bg'             => '#ffd23f',
				'font_size_pc'        => 15,
				'font_size_sp'        => 14,
				'animation'           => 'slide',
				'z_index'             => 9999,

				'trigger_scroll'      => 300,
				'trigger_delay'       => 0,
				'exit_intent'         => false,
				'hide_on_scroll_down' => true,
				'closable'            => true,
				'after_close'         => 'tab',
				'close_days'          => 7,
				'max_per_day'         => 0,
				'source'              => 'all',

				'show_front'          => false,
				'show_archives'       => false,
				'post_types'          => array( 'post' ),
				'include_cat_ids'     => array(),
				'exclude_ids'         => array(),
				'visitor'             => 'all',
				'schedule_start'      => '',
				'schedule_end'        => '',
				'rules'               => array(),

				'ga4'                 => true,
			)
		);
	}

	/**
	 * Returns the saved settings merged over the defaults and sanitized.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return self::sanitize( array_merge( self::defaults(), $saved ) );
	}

	/**
	 * Sanitizes a raw settings array against the schema.
	 * Unknown keys are dropped. Missing checkboxes become false.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$in       = is_array( $input ) ? $input : array();
		$out      = array();

		foreach ( $defaults as $key => $default ) {
			$value = array_key_exists( $key, $in ) ? $in[ $key ] : null;

			if ( isset( self::CHOICES[ $key ] ) ) {
				$value       = is_string( $value ) ? $value : '';
				$out[ $key ] = in_array( $value, self::CHOICES[ $key ], true ) ? $value : $default;
				continue;
			}

			if ( is_bool( $default ) ) {
				$out[ $key ] = self::to_bool( $value );
				continue;
			}

			if ( in_array( $key, self::COLORS, true ) ) {
				$color       = is_string( $value ) ? sanitize_hex_color( $value ) : null;
				$out[ $key ] = $color ? strtolower( $color ) : $default;
				continue;
			}

			if ( preg_match( '/^btn\d_url$/', $key ) ) {
				$out[ $key ] = self::sanitize_link( $value );
				continue;
			}

			switch ( $key ) {
				case 'headline':
				case 'headline_sp':
				case 'late_headline':
				case 'ab_headline':
					$out[ $key ] = self::sanitize_lines( $value, 120 );
					break;

				case 'late_percent':
					$out[ $key ] = self::clamp_int( $value, 10, 95, $default );
					break;
				case 'ab_split':
					$out[ $key ] = self::clamp_int( $value, 0, 100, $default );
					break;
				case 'font_size_pc':
				case 'font_size_sp':
					$out[ $key ] = self::clamp_int( $value, 11, 24, $default );
					break;
				case 'z_index':
					$out[ $key ] = self::clamp_int( $value, 1, 2147483647, $default );
					break;
				case 'trigger_scroll':
					$out[ $key ] = self::clamp_int( $value, 0, 20000, $default );
					break;
				case 'trigger_delay':
					$out[ $key ] = self::clamp_int( $value, 0, 600, $default );
					break;
				case 'close_days':
					$out[ $key ] = self::clamp_int( $value, 0, 365, $default );
					break;
				case 'max_per_day':
					$out[ $key ] = self::clamp_int( $value, 0, 50, $default );
					break;
				case 'avatar_id':
					$out[ $key ] = self::clamp_int( $value, 0, PHP_INT_MAX, 0 );
					break;

				case 'hours_days':
					$out[ $key ] = self::sanitize_days( $value );
					break;
				case 'hours_start':
				case 'hours_end':
					$out[ $key ] = self::sanitize_time( $value, $default );
					break;

				case 'post_types':
					$out[ $key ] = self::sanitize_post_types( $value );
					break;

				case 'include_cat_ids':
				case 'exclude_ids':
					$out[ $key ] = self::sanitize_id_list( $value );
					break;

				case 'schedule_start':
				case 'schedule_end':
					$out[ $key ] = self::sanitize_datetime( $value );
					break;

				case 'rules':
					$out[ $key ] = self::sanitize_rules( $value );
					break;

				default:
					// Plain text fields. Line breaks and tags are removed.
					$out[ $key ] = is_string( $value ) ? self::limit( sanitize_text_field( $value ), 80 ) : '';
					break;
			}
		}

		return $out;
	}

	/**
	 * Converts checkbox-like input to a boolean.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( $value, array( 1, '1', 'on', 'yes', 'true' ), true );
	}

	/**
	 * Clamps an integer into a range.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Fallback when not numeric.
	 * @return int
	 */
	private static function clamp_int( $value, $min, $max, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}
		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Cuts a string to a maximum number of characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum characters.
	 * @return string
	 */
	private static function limit( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * Text that may hold up to two line breaks. Tags are removed from each line.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Maximum characters.
	 * @return string
	 */
	private static function sanitize_lines( $value, $max ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$lines = preg_split( '/\r\n|\r|\n/', $value );
		$lines = is_array( $lines ) ? $lines : array();
		$clean = array();
		foreach ( $lines as $line ) {
			$line = sanitize_text_field( $line );
			if ( '' !== $line ) {
				$clean[] = $line;
			}
		}
		return self::limit( implode( "\n", array_slice( $clean, 0, 3 ) ), $max );
	}

	/**
	 * Accepts only http, https, tel and mailto links, or a site-relative path.
	 *
	 * @param mixed $value Raw URL.
	 * @return string
	 */
	public static function sanitize_link( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value, " \t\n\r\0\x0B\f" );
		if ( '' === $value ) {
			return '';
		}
		if ( 0 === strpos( $value, '//' ) ) {
			$value = 'https:' . $value;
		} elseif ( 0 === strpos( $value, '/' ) ) {
			$value = home_url( $value );
		} elseif ( ! preg_match( '/^[a-z][a-z0-9+.\-]*:/i', $value ) && '#' !== $value[0] && '?' !== $value[0] ) {
			// "contact/" means a page on this site, not a host called "contact".
			$value = home_url( '/' . $value );
		}
		return esc_url_raw( $value, array( 'http', 'https', 'tel', 'mailto' ) );
	}

	/**
	 * Keeps only public post types that exist.
	 *
	 * @param mixed $value Raw list.
	 * @return string[]
	 */
	private static function sanitize_post_types( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$allowed = get_post_types( array( 'public' => true ), 'names' );
		$out     = array();
		foreach ( $value as $type ) {
			$type = is_string( $type ) ? sanitize_key( $type ) : '';
			if ( '' !== $type && isset( $allowed[ $type ] ) ) {
				$out[] = $type;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Turns "12, 34 56" or an array into a list of positive integers.
	 *
	 * @param mixed $value Raw list.
	 * @return int[]
	 */
	private static function sanitize_id_list( $value ) {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,、]+/u', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$ids = array();
		foreach ( $value as $id ) {
			if ( ! is_scalar( $id ) ) {
				continue;
			}
			$id = absint( $id );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		$ids = array_values( array_unique( $ids ) );
		return array_slice( $ids, 0, 500 );
	}

	/**
	 * Days of the week, 0 (Sunday) to 6 (Saturday).
	 *
	 * @param mixed $value Raw list.
	 * @return int[]
	 */
	private static function sanitize_days( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$days = array();
		foreach ( $value as $day ) {
			if ( is_numeric( $day ) && (int) $day >= 0 && (int) $day <= 6 ) {
				$days[] = (int) $day;
			}
		}
		$days = array_values( array_unique( $days ) );
		sort( $days );
		return $days;
	}

	/**
	 * Accepts HH:MM from 00:00 to 24:00.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function sanitize_time( $value, $fallback ) {
		if ( is_string( $value ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$|^24:00$/', $value ) ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * Per-page rules. Each rule swaps the headline, the first button text
	 * and the first button link on posts in the given categories or IDs.
	 *
	 * @param mixed $value Raw rules.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sanitize_rules( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$rules = array();
		foreach ( array_values( $value ) as $raw ) {
			if ( count( $rules ) >= self::RULES ) {
				break;
			}
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$rule    = array(
				'cat_ids'   => self::sanitize_id_list( $raw['cat_ids'] ?? '' ),
				'post_ids'  => self::sanitize_id_list( $raw['post_ids'] ?? '' ),
				'headline'  => self::sanitize_lines( $raw['headline'] ?? '', 120 ),
				'btn1_text' => is_string( $raw['btn1_text'] ?? null ) ? self::limit( sanitize_text_field( $raw['btn1_text'] ), 80 ) : '',
				'btn1_url'  => self::sanitize_link( $raw['btn1_url'] ?? '' ),
			);
			$targets = ! empty( $rule['cat_ids'] ) || ! empty( $rule['post_ids'] );
			$changes = '' !== $rule['headline'] || '' !== $rule['btn1_text'] || '' !== $rule['btn1_url'];
			if ( $targets && $changes ) {
				$rules[] = $rule;
			}
		}
		return $rules;
	}

	/**
	 * Accepts a datetime-local value (YYYY-MM-DDTHH:MM) or nothing.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function sanitize_datetime( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ) {
			return '';
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value ) {
			return '';
		}
		return $value;
	}

	/**
	 * Converts a stored datetime-local value to a Unix timestamp in the site's time zone.
	 *
	 * @param string $value Stored value.
	 * @return int 0 when empty.
	 */
	public static function to_timestamp( $value ) {
		if ( '' === $value ) {
			return 0;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}
}
