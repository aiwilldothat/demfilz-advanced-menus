<?php
/**
 * Plugin bootstrap.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin components together.
 */
class DADM_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var DADM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Front end menu enhancement.
	 *
	 * @var DADM_Frontend
	 */
	public $frontend;

	/**
	 * Off-canvas drawer.
	 *
	 * @var DADM_Offcanvas
	 */
	public $offcanvas;

	/**
	 * Shortcodes and block.
	 *
	 * @var DADM_Shortcode
	 */
	public $shortcode;

	/**
	 * REST endpoints.
	 *
	 * @var DADM_REST
	 */
	public $rest;

	/**
	 * Customizer section.
	 *
	 * @var DADM_Customizer
	 */
	public $customizer;

	/**
	 * Menu editor fields.
	 *
	 * @var DADM_Menu_Editor
	 */
	public $editor;

	/**
	 * Settings screen.
	 *
	 * @var DADM_Admin
	 */
	public $admin;

	/**
	 * Get the single instance.
	 *
	 * @return DADM_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register every component.
	 */
	private function __construct() {
		$this->frontend   = new DADM_Frontend();
		$this->offcanvas  = new DADM_Offcanvas();
		$this->shortcode  = new DADM_Shortcode();
		$this->rest       = new DADM_REST();
		$this->customizer = new DADM_Customizer();
		$this->editor     = new DADM_Menu_Editor();
		$this->admin      = new DADM_Admin();

		$this->frontend->register();
		$this->offcanvas->register();
		$this->shortcode->register();
		$this->rest->register();
		$this->customizer->register();
		$this->editor->register();
		$this->admin->register();

		DADM_Woo::register();

		add_action( 'init', array( $this, 'maybe_upgrade' ), 5 );
		add_action( 'after_setup_theme', array( $this, 'block_theme_support' ), 11 );
	}

	/**
	 * Block themes register no menu support, which removes Appearance > Menus.
	 * The plugin needs that screen, so add the support for them.
	 *
	 * @return void
	 */
	public function block_theme_support() {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && ! current_theme_supports( 'menus' ) ) {
			add_theme_support( 'menus' );
		}
	}

	/**
	 * Seed options when the plugin was installed without running activation.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		if ( DADM_VERSION === get_option( 'dadm_version' ) ) {
			return;
		}
		if ( false === get_option( DADM_Settings::OPTION, false ) ) {
			add_option( DADM_Settings::OPTION, DADM_Settings::defaults() );
		}
		if ( false === get_option( DADM_Settings::STYLE_OPTION, false ) ) {
			add_option( DADM_Settings::STYLE_OPTION, DADM_Settings::style_defaults() );
		}
		update_option( 'dadm_version', DADM_VERSION );
	}
}
