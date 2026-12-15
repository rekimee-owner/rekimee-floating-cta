<?php
/**
 * Minimal stand-ins for the WordPress functions this plugin calls.
 * They let the tests run the plugin's own code without WordPress.
 */
define( 'ABSPATH', '/tmp/' );
define( 'RKFC_URL', 'https://example.com/p/' );
define( 'RKFC_VERSION', '1' );
$GLOBALS['opt']    = array();
$GLOBALS['admin']  = false;
$GLOBALS['inline'] = array();
function add_action() {}
function add_filter() {}
function register_setting() {}
function apply_filters( $h, $v ) { return $v; }
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function sanitize_text_field( $s ) { $s = strip_tags( $s ); return trim( preg_replace( '/[\r\n\t ]+/', ' ', $s ) ); }
function sanitize_hex_color( $c ) { return preg_match( '|^#([A-Fa-f0-9]{3}){1,2}$|', $c ) ? $c : null; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $k ) ); }
function absint( $v ) { return abs( (int) $v ); }
function get_post_types() { return array( 'post' => 'post', 'page' => 'page' ); }
function wp_timezone() { return new DateTimeZone( 'Asia/Tokyo' ); }
function wp_timezone_string() { return 'Asia/Tokyo'; }
function home_url( $p = '' ) { return 'https://example.com' . $p; }
function esc_url_raw( $u, $p ) { foreach ( $p as $s ) { if ( stripos( $u, $s . ':' ) === 0 ) { return $u; } } return ''; }
function esc_url( $u ) { return htmlspecialchars( $u, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_attr__( $s ) { return esc_attr( $s ); }
function esc_html__( $s ) { return esc_html( $s ); }
function __( $s ) { return $s; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_embed() { return false; }
function is_404() { return false; }
function is_customize_preview() { return false; }
function current_user_can() { return $GLOBALS['admin']; }
function is_user_logged_in() { return $GLOBALS['admin']; }
function is_front_page() { return false; }
function is_singular() { return true; }
function get_queried_object_id() { return 10; }
function get_post_type() { return 'post'; }
function has_category() { return true; }
function wp_enqueue_style() {}
function wp_enqueue_script() {}
function wp_add_inline_style( $h, $c ) { $GLOBALS['inline']['css'] = $c; }
function wp_add_inline_script( $h, $c ) { $GLOBALS['inline']['js'] = $c; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function wp_kses_post( $s ) { return $s; }
function wp_get_attachment_image() { return '<img class="rkfc__avatar" alt="" src="https://example.com/a.jpg" width="96" height="96">'; }
require __DIR__ . '/../includes/class-rkfc-settings.php';
require __DIR__ . '/../includes/class-rkfc-frontend.php';

/**
 * Renders the CTA for the given settings.
 *
 * @return array{0:string,1:array<string,string>}
 */
function rkfc_test_render( array $settings, $admin = false ) {
	$GLOBALS['opt']['rkfc_settings'] = $settings;
	$GLOBALS['admin']                = $admin;
	$GLOBALS['inline']               = array();
	ob_start();
	RKFC_Frontend::enqueue();
	RKFC_Frontend::render();
	return array( (string) ob_get_clean(), $GLOBALS['inline'] );
}
