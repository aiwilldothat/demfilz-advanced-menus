<?php
/**
 * Shortcodes and the editor block.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * [demfilz_menu], [demfilz_menu_button] and the demfilz/advanced-menu block.
 */
class DADM_Shortcode {

	/**
	 * Menu ids being rendered right now, to stop a menu embedding itself.
	 *
	 * @var array
	 */
	private static $rendering = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'demfilz_menu', array( $this, 'menu' ) );
		add_shortcode( 'demfilz_menu_button', array( $this, 'button' ) );
		add_action( 'init', array( $this, 'register_block' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );
		add_action( 'enqueue_block_assets', array( $this, 'editor_preview_css' ) );
	}

	/**
	 * Resolve a menu from an id, slug or name.
	 *
	 * @param mixed $menu Id, slug, name or object.
	 * @return WP_Term|false
	 */
	public static function find_menu( $menu ) {
		if ( is_numeric( $menu ) && (int) $menu > 0 ) {
			return wp_get_nav_menu_object( (int) $menu );
		}
		if ( is_string( $menu ) && '' !== trim( $menu ) ) {
			return wp_get_nav_menu_object( trim( $menu ) );
		}
		return false;
	}

	/**
	 * Render a menu.
	 *
	 * @param array $atts Attributes: id, menu, layout, sticky, class, depth, label.
	 * @return string
	 */
	public static function render_menu( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'menu'   => '',
				'layout' => 'horizontal',
				'sticky' => '0',
				'class'  => '',
				'depth'  => 0,
				'label'  => '',
			),
			(array) $atts,
			'demfilz_menu'
		);

		$layout = in_array( $atts['layout'], array( 'horizontal', 'vertical', 'button' ), true ) ? $atts['layout'] : 'horizontal';

		if ( 'button' === $layout ) {
			return self::render_button(
				array(
					'label' => $atts['label'],
					'class' => $atts['class'],
				)
			);
		}

		$menu = self::find_menu( (int) $atts['id'] > 0 ? (int) $atts['id'] : $atts['menu'] );
		if ( ! $menu ) {
			if ( current_user_can( 'edit_theme_options' ) ) {
				return '<p class="dadm-note">' . esc_html__( 'Advanced Menus: choose a menu to display.', 'demfilz-advanced-menus' ) . '</p>';
			}
			return '';
		}

		if ( isset( self::$rendering[ $menu->term_id ] ) ) {
			return '';
		}
		self::$rendering[ $menu->term_id ] = true;

		DADM_Frontend::enqueue();

		$context = 'vertical' === $layout ? 'vertical' : 'bar';
		$classes = array( 'dadm-nav', 'dadm-nav-' . $context );
		if ( '' !== $atts['class'] ) {
			foreach ( preg_split( '/\s+/', (string) $atts['class'] ) as $extra ) {
				$extra = sanitize_html_class( $extra );
				if ( '' !== $extra ) {
					$classes[] = $extra;
				}
			}
		}
		$sticky = ! empty( $atts['sticky'] ) && '0' !== (string) $atts['sticky'] && 'false' !== (string) $atts['sticky'];
		$label  = '' !== $atts['label'] ? $atts['label'] : $menu->name;

		$html  = '<nav class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-label="' . esc_attr( $label ) . '"' . ( $sticky ? ' data-dadm-sticky="1"' : '' ) . '>';
		$html .= wp_nav_menu(
			array(
				'menu'         => $menu->term_id,
				'container'    => false,
				'menu_class'   => 'dadm-menu dadm-' . $context,
				'depth'        => max( 0, (int) $atts['depth'] ),
				'fallback_cb'  => false,
				'echo'         => false,
				'dadm'         => true,
				'dadm_context' => $context,
			)
		);
		$html .= '</nav>';

		unset( self::$rendering[ $menu->term_id ] );

		return $html;
	}

	/**
	 * Render a drawer button.
	 *
	 * @param array $atts Attributes: label, class.
	 * @return string
	 */
	public static function render_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'label' => '',
				'class' => '',
			),
			(array) $atts,
			'demfilz_menu_button'
		);

		if ( ! DADM_Offcanvas::enabled() ) {
			if ( current_user_can( 'edit_theme_options' ) ) {
				return '<p class="dadm-note">' . esc_html__( 'Advanced Menus: enable the off-canvas drawer under Appearance > Advanced Menus to use this button.', 'demfilz-advanced-menus' ) . '</p>';
			}
			return '';
		}

		DADM_Frontend::enqueue();
		$class = 'dadm-burger-inline';
		foreach ( preg_split( '/\s+/', (string) $atts['class'] ) as $extra ) {
			$extra = sanitize_html_class( $extra );
			if ( '' !== $extra ) {
				$class .= ' ' . $extra;
			}
		}
		return DADM_Offcanvas::button_html( sanitize_text_field( (string) $atts['label'] ), $class );
	}

	/**
	 * Shortcode callback: menu.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function menu( $atts ) {
		return self::render_menu( $atts );
	}

	/**
	 * Shortcode callback: button.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function button( $atts ) {
		return self::render_button( $atts );
	}

	/**
	 * Register the editor block.
	 *
	 * @return void
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'dadm-block',
			DADM_URL . 'blocks/menu-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-data', 'wp-i18n' ),
			DADM_VERSION,
			true
		);
		wp_set_script_translations( 'dadm-block', 'demfilz-advanced-menus', DADM_PATH . 'languages' );

		register_block_type(
			'demfilz/advanced-menu',
			array(
				'api_version'     => 2,
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'editor_script'   => 'dadm-block',
				'style'           => 'dadm-menus',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'menuId' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'layout' => array(
						'type'    => 'string',
						'default' => 'horizontal',
					),
					'sticky' => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'label'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$attributes = wp_parse_args(
			(array) $attributes,
			array(
				'menuId' => 0,
				'layout' => 'horizontal',
				'sticky' => false,
				'label'  => '',
			)
		);
		$html       = self::render_menu(
			array(
				'id'     => (int) $attributes['menuId'],
				'layout' => (string) $attributes['layout'],
				'sticky' => $attributes['sticky'] ? '1' : '0',
				'label'  => (string) $attributes['label'],
			)
		);
		if ( '' === $html ) {
			return '';
		}
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'dadm-block' ) ) : 'class="dadm-block"';
		return '<div ' . $wrapper . '>' . $html . '</div>';
	}

	/**
	 * Style variables inside the block editor.
	 *
	 * @return void
	 */
	public function editor_assets() {
		wp_enqueue_style( 'dadm-menus' );
		wp_add_inline_style( 'dadm-menus', DADM_Settings::style_css() );
	}

	/**
	 * Inside the editor canvas the menu script does not run, so show a compact
	 * preview: the top level only, laid out as on the front end.
	 *
	 * @return void
	 */
	public function editor_preview_css() {
		if ( ! is_admin() ) {
			return;
		}
		$css  = '.editor-styles-wrapper .dadm-block ul.sub-menu,.editor-styles-wrapper .dadm-block .dadm-panel,.editor-styles-wrapper .dadm-block .dadm-search-results{display:none !important;}';
		$css .= '.editor-styles-wrapper .dadm-block .dadm-menu.dadm-bar{display:flex;flex-wrap:wrap;align-items:center;gap:2px;}';
		$css .= '.editor-styles-wrapper .dadm-block .dadm-menu.dadm-bar li.menu-item > a{display:inline-flex;align-items:center;padding:.6em .85em;text-decoration:none;color:inherit;}';
		$css .= '.editor-styles-wrapper .dadm-block .dadm-toggle{display:inline-flex;}';
		wp_add_inline_style( 'dadm-menus', DADM_Settings::style_css() . $css );
	}
}
