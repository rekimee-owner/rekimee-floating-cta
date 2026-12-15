<?php
/**
 * Plugin Name:       Rekimee Floating CTA
 * Plugin URI:        https://rekimee.co.jp/
 * Description:       A free floating call-to-action with three designs, opening hours, a reopen tab, A/B tests and page rules. No database tables, no AJAX endpoints, no external requests.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Rekimee
 * Author URI:        https://rekimee.co.jp/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rekimee-floating-cta
 * Domain Path:       /languages
 *
 * @package RekimeeFloatingCTA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RKFC_VERSION', '1.0.0' );
define( 'RKFC_FILE', __FILE__ );
define( 'RKFC_DIR', plugin_dir_path( __FILE__ ) );
define( 'RKFC_URL', plugin_dir_url( __FILE__ ) );

require_once RKFC_DIR . 'includes/class-rkfc-settings.php';
require_once RKFC_DIR . 'includes/class-rkfc-frontend.php';

if ( is_admin() ) {
	require_once RKFC_DIR . 'includes/class-rkfc-admin.php';
}

/**
 * Boots the plugin.
 */
function rkfc_init(): void {
	RKFC_Settings::register_hooks();
	RKFC_Frontend::register_hooks();

	if ( is_admin() ) {
		RKFC_Admin::register_hooks();
	}
}
add_action( 'plugins_loaded', 'rkfc_init' );

/**
 * Loads translations from the plugin's own languages folder.
 * Needed when the plugin is installed from GitHub rather than WordPress.org.
 */
function rkfc_load_textdomain(): void {
	load_plugin_textdomain( 'rekimee-floating-cta', false, dirname( plugin_basename( RKFC_FILE ) ) . '/languages' );
}
add_action( 'init', 'rkfc_load_textdomain' );
