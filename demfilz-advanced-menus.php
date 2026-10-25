<?php
/**
 * Plugin Name:       Demfilz Advanced Menus
 * Plugin URI:        https://demfilz.com/advanced-menus
 * Description:       Mega menus, icons, badges, visibility rules, a mobile off-canvas drawer, sticky headers, live search and product columns, all from the native menu editor. Works with any theme.
 * Version:           1.0.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Demfilz
 * Author URI:        https://demfilz.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       demfilz-advanced-menus
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

define( 'DADM_VERSION', '1.0.2' );
define( 'DADM_FILE', __FILE__ );
define( 'DADM_PATH', plugin_dir_path( __FILE__ ) );
define( 'DADM_URL', plugin_dir_url( __FILE__ ) );
define( 'DADM_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load the plugin classes and boot once every plugin is available.
 *
 * @return void
 */
function dadm_boot() {
	require_once DADM_PATH . 'includes/class-dadm-settings.php';
	require_once DADM_PATH . 'includes/class-dadm-icons.php';
	require_once DADM_PATH . 'includes/class-dadm-item-meta.php';
	require_once DADM_PATH . 'includes/class-dadm-woo.php';
	require_once DADM_PATH . 'includes/class-dadm-special.php';
	require_once DADM_PATH . 'includes/class-dadm-frontend.php';
	require_once DADM_PATH . 'includes/class-dadm-offcanvas.php';
	require_once DADM_PATH . 'includes/class-dadm-shortcode.php';
	require_once DADM_PATH . 'includes/class-dadm-widget.php';
	require_once DADM_PATH . 'includes/class-dadm-rest.php';
	require_once DADM_PATH . 'includes/class-dadm-customizer.php';
	require_once DADM_PATH . 'includes/class-dadm-menu-editor.php';
	require_once DADM_PATH . 'includes/class-dadm-admin.php';
	require_once DADM_PATH . 'includes/class-dadm-plugin.php';

	DADM_Plugin::instance();
}
add_action( 'plugins_loaded', 'dadm_boot' );

/**
 * Activation: seed the default options.
 *
 * @return void
 */
function dadm_activate() {
	require_once DADM_PATH . 'includes/class-dadm-settings.php';

	if ( false === get_option( DADM_Settings::OPTION, false ) ) {
		add_option( DADM_Settings::OPTION, DADM_Settings::defaults() );
	}
	if ( false === get_option( DADM_Settings::STYLE_OPTION, false ) ) {
		add_option( DADM_Settings::STYLE_OPTION, DADM_Settings::style_defaults() );
	}
	update_option( 'dadm_version', DADM_VERSION );
	update_option( 'dadm_show_welcome', 1, false );
}
register_activation_hook( __FILE__, 'dadm_activate' );
