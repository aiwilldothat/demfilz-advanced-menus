<?php
/**
 * Off-canvas drawer and its toggle button.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the drawer in the footer and the burger buttons.
 */
class DADM_Offcanvas {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_footer', array( $this, 'output' ), 30 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_fragments' ), 20 );
	}

	/**
	 * Whether the drawer is enabled and has a menu.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) DADM_Settings::get( 'offcanvas_enable' ) && (int) DADM_Settings::get( 'offcanvas_menu' ) > 0 && wp_get_nav_menu_object( (int) DADM_Settings::get( 'offcanvas_menu' ) );
	}

	/**
	 * Label for the burger button.
	 *
	 * @return string
	 */
	public static function label() {
		$label = (string) DADM_Settings::get( 'offcanvas_button_label' );
		return '' !== $label ? $label : __( 'Menu', 'demfilz-advanced-menus' );
	}

	/**
	 * Print the drawer and the floating button.
	 *
	 * @return void
	 */
	public function output() {
		if ( ! self::enabled() ) {
			return;
		}
		DADM_Frontend::enqueue();

		if ( 'floating' === DADM_Settings::get( 'offcanvas_button' ) ) {
			$class = 'dadm-burger-floating dadm-pos-' . sanitize_html_class( DADM_Settings::get( 'offcanvas_button_pos' ) );
			if ( DADM_Settings::get( 'offcanvas_button_mobile_only' ) ) {
				$class .= ' dadm-mobile-only';
			}
			echo self::button_html( self::label(), $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source in button_html().
		}

		echo $this->drawer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped fragments and wp_nav_menu().
	}

	/**
	 * Burger button markup.
	 *
	 * @param string $label Visible label (also the accessible name).
	 * @param string $extra_class Extra classes.
	 * @return string Escaped markup.
	 */
	public static function button_html( $label = '', $extra_class = '' ) {
		$label = '' !== $label ? $label : self::label();
		$html  = '<button type="button" class="dadm-burger ' . esc_attr( trim( $extra_class ) ) . '" aria-controls="dadm-offcanvas" aria-expanded="false" data-dadm-open>';
		$html .= '<span class="dadm-burger-icon" aria-hidden="true"><span></span><span></span><span></span></span>';
		$html .= '<span class="dadm-burger-label">' . esc_html( $label ) . '</span>';
		$html .= '</button>';
		return $html;
	}

	/**
	 * Drawer markup.
	 *
	 * @return string
	 */
	public function drawer_html() {
		$menu_id = (int) DADM_Settings::get( 'offcanvas_menu' );
		$side    = DADM_Settings::get( 'offcanvas_side' );
		$label   = self::label();

		$menu = wp_nav_menu(
			array(
				'menu'         => $menu_id,
				'container'    => false,
				'menu_class'   => 'dadm-menu dadm-drawer',
				'depth'        => 0,
				'fallback_cb'  => false,
				'echo'         => false,
				'dadm'         => true,
				'dadm_context' => 'offcanvas',
			)
		);

		$html  = '<div class="dadm-oc-backdrop" hidden></div>';
		$html .= '<div class="dadm-offcanvas dadm-offcanvas-' . esc_attr( $side ) . '" id="dadm-offcanvas" role="dialog" aria-modal="true" aria-label="' . esc_attr( $label ) . '" hidden>';
		$html .= '<div class="dadm-oc-panel">';
		$html .= '<div class="dadm-oc-head">';
		$html .= '<button type="button" class="dadm-oc-close" aria-label="' . esc_attr__( 'Close menu', 'demfilz-advanced-menus' ) . '">' . DADM_Icons::svg( 'close' ) . '</button>';
		if ( DADM_Settings::get( 'offcanvas_logo' ) ) {
			$html .= '<div class="dadm-oc-brand" aria-hidden="true">' . $this->brand_html() . '</div>';
		}
		$html .= '</div>';

		$types = $this->menu_item_types( $menu_id );

		if ( DADM_Settings::get( 'offcanvas_search' ) && ! in_array( 'search', $types, true ) ) {
			$item        = new stdClass();
			$item->title = __( 'Search', 'demfilz-advanced-menus' );
			$meta        = DADM_Item_Meta::defaults();
			$args        = (object) array( 'dadm_context' => 'offcanvas' );
			$html       .= '<div class="dadm-oc-search">' . DADM_Special::search( $item, $meta, $args ) . '</div>';
		}

		$html .= DADM_Special::kses(
			DADM_Special::capture(
				static function () use ( $menu_id ) {
					/**
					 * Runs inside the drawer before the menu. Output is filtered with the plugin's kses allowlist.
					 *
					 * @param int $menu_id Menu id.
					 */
					do_action( 'dadm_before_drawer_menu', $menu_id );
				}
			)
		);
		$html .= '<nav class="dadm-oc-nav" aria-label="' . esc_attr( $label ) . '">' . $menu . '</nav>';
		$html .= DADM_Special::kses(
			DADM_Special::capture(
				static function () use ( $menu_id ) {
					/**
					 * Runs inside the drawer after the menu. Output is filtered with the plugin's kses allowlist.
					 *
					 * @param int $menu_id Menu id.
					 */
					do_action( 'dadm_after_drawer_menu', $menu_id );
				}
			)
		);

		$foot = '';
		if ( DADM_Settings::get( 'offcanvas_account' ) && ! in_array( 'account', $types, true ) ) {
			$links = DADM_Woo::account_links();
			if ( $links ) {
				$foot .= '<a class="dadm-oc-link" href="' . esc_url( is_user_logged_in() ? DADM_Woo::account_url() : $links[0]['url'] ) . '">' . DADM_Icons::svg( 'user' ) . '<span>' . esc_html( is_user_logged_in() ? __( 'My account', 'demfilz-advanced-menus' ) : __( 'Log in', 'demfilz-advanced-menus' ) ) . '</span></a>';
			}
		}
		if ( DADM_Settings::get( 'offcanvas_cart' ) && DADM_Woo::active() && ! in_array( 'cart', $types, true ) ) {
			$foot .= '<a class="dadm-oc-link dadm-cart-link" href="' . esc_url( DADM_Woo::cart_url() ) . '">' . DADM_Icons::svg( 'cart' ) . '<span>' . esc_html__( 'Cart', 'demfilz-advanced-menus' ) . '</span>' . DADM_Woo::count_html() . '</a>';
		}
		if ( '' !== $foot ) {
			$html .= '<div class="dadm-oc-foot">' . $foot . '</div>';
		}

		$html .= '</div></div>';
		return $html;
	}

	/**
	 * Special item types present in a menu, so the drawer does not repeat them.
	 *
	 * @param int $menu_id Menu id.
	 * @return string[]
	 */
	private function menu_item_types( $menu_id ) {
		$types = array();
		$items = wp_get_nav_menu_items( (int) $menu_id );
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			$meta = DADM_Item_Meta::get( $item->ID );
			if ( 'default' !== $meta['type'] ) {
				$types[] = $meta['type'];
			}
		}
		return array_values( array_unique( $types ) );
	}

	/**
	 * Site logo or name for the drawer head.
	 *
	 * @return string
	 */
	private function brand_html() {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$img = wp_get_attachment_image(
				$logo_id,
				'medium',
				false,
				array(
					'class' => 'dadm-oc-logo',
					'alt'   => '',
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		return '<span class="dadm-oc-title">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}
	/**
	 * The drawer prints after the footer scripts, so the cart fragments script is queued here when
	 * the drawer shows a cart link or a cart item.
	 *
	 * @return void
	 */
	public function enqueue_fragments() {
		if ( ! self::enabled() || ! DADM_Woo::active() ) {
			return;
		}
		if ( DADM_Settings::get( 'offcanvas_cart' ) ) {
			DADM_Woo::enqueue_fragments();
			return;
		}
		$items = wp_get_nav_menu_items( (int) DADM_Settings::get( 'offcanvas_menu' ) );
		foreach ( (array) $items as $item ) {
			if ( isset( $item->ID ) ) {
				$meta = DADM_Item_Meta::get( (int) $item->ID );
				if ( isset( $meta['type'] ) && 'cart' === $meta['type'] ) {
					DADM_Woo::enqueue_fragments();
					return;
				}
			}
		}
	}
}
