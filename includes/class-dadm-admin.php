<?php
/**
 * Settings screen under Appearance, with import, export and reset tools.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Appearance > Advanced Menus.
 */
class DADM_Admin {

	/**
	 * Hook suffix of the settings screen.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . DADM_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_post_dadm_export', array( $this, 'export' ) );
		add_action( 'admin_post_dadm_import', array( $this, 'import' ) );
		add_action( 'admin_post_dadm_reset', array( $this, 'reset' ) );
		add_action( 'admin_post_dadm_dismiss_welcome', array( $this, 'dismiss_welcome' ) );
		add_action( 'admin_notices', array( $this, 'welcome_notice' ) );
	}

	/**
	 * One time pointer after activation.
	 *
	 * @return void
	 */
	public function welcome_notice() {
		if ( ! get_option( 'dadm_show_welcome' ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'nav-menus', 'themes', 'dashboard', $this->hook ), true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=dadm_dismiss_welcome' ), 'dadm_dismiss_welcome' );
		echo '<div class="notice notice-info dadm-welcome"><p><strong>' . esc_html__( 'Advanced Menus is ready.', 'demfilz-advanced-menus' ) . '</strong> ';
		echo esc_html__( 'Open a menu item under Appearance > Menus and click "Options" for icons, badges, visibility rules and mega columns. The drawer, sticky header and search live under Appearance > Advanced Menus.', 'demfilz-advanced-menus' );
		echo ' <a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Edit menus', 'demfilz-advanced-menus' ) . '</a> | ';
		echo '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'demfilz-advanced-menus' ) . '</a> | ';
		echo '<a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', 'demfilz-advanced-menus' ) . '</a></p></div>';
	}

	/**
	 * Dismiss the welcome notice.
	 *
	 * @return void
	 */
	public function dismiss_welcome() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'demfilz-advanced-menus' ) );
		}
		check_admin_referer( 'dadm_dismiss_welcome' );
		delete_option( 'dadm_show_welcome' );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::url() );
		exit;
	}

	/**
	 * Add the screen under Appearance.
	 *
	 * @return void
	 */
	public function menu() {
		$this->hook = (string) add_theme_page(
			__( 'Advanced Menus', 'demfilz-advanced-menus' ),
			__( 'Advanced Menus', 'demfilz-advanced-menus' ),
			'edit_theme_options',
			'dadm-settings',
			array( $this, 'render' )
		);
		if ( '' !== $this->hook ) {
			add_action( 'load-' . $this->hook, array( $this, 'handle_save' ) );
		}
	}

	/**
	 * Save the settings form before the screen renders, then redirect so a refresh never re-submits.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! isset( $_POST['dadm_settings_nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'demfilz-advanced-menus' ) );
		}
		check_admin_referer( 'dadm_save_settings', 'dadm_settings_nonce' );

		// Sanitising happens field by field in DADM_Settings::sanitize().
		$raw = isset( $_POST['dadm'] ) && is_array( $_POST['dadm'] ) ? wp_unslash( $_POST['dadm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		DADM_Settings::save( DADM_Settings::sanitize( $raw, DADM_Settings::all() ) );

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'integration';
		wp_safe_redirect( self::url( $tab ) . '&dadm_notice=saved' );
		exit;
	}

	/**
	 * Screen assets.
	 *
	 * @param string $hook Current screen hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( '' === $this->hook || $hook !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'dadm-admin', DADM_URL . 'admin/css/admin.css', array(), DADM_VERSION );
		wp_enqueue_script( 'dadm-admin', DADM_URL . 'admin/js/admin.js', array(), DADM_VERSION, true );
		wp_localize_script(
			'dadm-admin',
			'dadmAdmin',
			array(
				'confirmReset' => __( 'Reset every Advanced Menus setting to the defaults? Menu item options are kept.', 'demfilz-advanced-menus' ),
			)
		);
	}

	/**
	 * Settings link on the plugins list.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'themes.php?page=dadm-settings' ) ) . '">' . esc_html__( 'Settings', 'demfilz-advanced-menus' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Menus', 'demfilz-advanced-menus' ) . '</a>'
		);
		return $links;
	}

	/**
	 * URL of the settings screen, optionally on a tab.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$url = admin_url( 'themes.php?page=dadm-settings' );
		return '' !== $tab ? $url . '&tab=' . rawurlencode( $tab ) : $url;
	}

	/**
	 * Render the screen, saving first when the form was submitted.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'demfilz-advanced-menus' ) );
		}

		$notice = '';
		if ( isset( $_GET['dadm_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			$notice = sanitize_key( wp_unslash( $_GET['dadm_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'integration'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.

		$settings = DADM_Settings::all();
		$warnings = array();
		if ( $settings['offcanvas_enable'] && ! wp_get_nav_menu_object( (int) $settings['offcanvas_menu'] ) ) {
			$warnings[] = __( 'The drawer is enabled but has no menu. Choose one under Off-canvas > Menu to show.', 'demfilz-advanced-menus' );
		}
		if ( $settings['sticky_enable'] && '' === trim( (string) $settings['sticky_selector'] ) ) {
			$warnings[] = __( 'The sticky header is enabled but has no selector. Enter one under Sticky header > Header selector.', 'demfilz-advanced-menus' );
		}
		if ( 'selected' === $settings['enhance_mode'] && empty( $settings['enhance_locations'] ) ) {
			$warnings[] = __( 'Theme menus are set to "only the locations ticked below" but no location is ticked, so no theme menu gets the extras.', 'demfilz-advanced-menus' );
		}
		$menus      = wp_get_nav_menus();
		$locations  = get_registered_nav_menus();
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );
		$tabs = array(
			'integration' => __( 'Theme menus', 'demfilz-advanced-menus' ),
			'behaviour'   => __( 'Behaviour', 'demfilz-advanced-menus' ),
			'offcanvas'   => __( 'Off-canvas', 'demfilz-advanced-menus' ),
			'sticky'      => __( 'Sticky header', 'demfilz-advanced-menus' ),
			'search'      => __( 'Search', 'demfilz-advanced-menus' ),
			'tools'       => __( 'Tools', 'demfilz-advanced-menus' ),
			'help'        => __( 'Help', 'demfilz-advanced-menus' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'integration';
		}

		require DADM_PATH . 'admin/views/settings.php';
	}

	/**
	 * Download the settings as JSON.
	 *
	 * @return void
	 */
	public function export() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'demfilz-advanced-menus' ) );
		}
		check_admin_referer( 'dadm_export' );

		$payload = array(
			'plugin'   => 'demfilz-advanced-menus',
			'version'  => DADM_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => DADM_Settings::all(),
			'style'    => DADM_Settings::style(),
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="demfilz-advanced-menus-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Import settings from an uploaded JSON file.
	 *
	 * @return void
	 */
	public function import() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'demfilz-advanced-menus' ) );
		}
		check_admin_referer( 'dadm_import' );

		$file = isset( $_FILES['dadm_import'] ) ? $_FILES['dadm_import'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated below.
		if ( ! $file || ! isset( $file['tmp_name'], $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			wp_safe_redirect( self::url( 'tools' ) . '&dadm_notice=import_error' );
			exit;
		}
		if ( (int) $file['size'] > 200 * 1024 ) {
			wp_safe_redirect( self::url( 'tools' ) . '&dadm_notice=import_error' );
			exit;
		}

		$json = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload, not a URL.
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) || empty( $data['plugin'] ) || 'demfilz-advanced-menus' !== $data['plugin'] ) {
			wp_safe_redirect( self::url( 'tools' ) . '&dadm_notice=import_error' );
			exit;
		}

		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$settings = $data['settings'];
			// Menu ids differ between sites: keep the current drawer menu unless the imported one exists here.
			if ( isset( $settings['offcanvas_menu'] ) && ! wp_get_nav_menu_object( (int) $settings['offcanvas_menu'] ) ) {
				$settings['offcanvas_menu'] = (int) DADM_Settings::get( 'offcanvas_menu' );
			}
			DADM_Settings::save( DADM_Settings::sanitize( $settings, DADM_Settings::all(), true ) );
		}
		if ( isset( $data['style'] ) && is_array( $data['style'] ) ) {
			DADM_Settings::save_style( DADM_Settings::sanitize_style( $data['style'], DADM_Settings::style() ) );
		}

		wp_safe_redirect( self::url( 'tools' ) . '&dadm_notice=imported' );
		exit;
	}

	/**
	 * Reset the settings and style to the defaults.
	 *
	 * @return void
	 */
	public function reset() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'demfilz-advanced-menus' ) );
		}
		check_admin_referer( 'dadm_reset' );

		DADM_Settings::save( DADM_Settings::defaults() );
		DADM_Settings::save_style( DADM_Settings::style_defaults() );
		DADM_Woo::bump_cache();

		wp_safe_redirect( self::url( 'tools' ) . '&dadm_notice=reset' );
		exit;
	}
}
