<?php
/**
 * WooCommerce bridge. Every method is safe to call when WooCommerce is absent.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart count fragments, product queries and account links.
 */
class DADM_Woo {

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Register the WooCommerce hooks.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! self::active() ) {
			return;
		}
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_product_set_stock_status' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'bump_cache' ) );
		}
	}

	/**
	 * Number of items in the cart.
	 *
	 * @return int
	 */
	public static function cart_count() {
		if ( ! self::active() || ! WC()->cart ) {
			return 0;
		}
		return (int) WC()->cart->get_cart_contents_count();
	}

	/**
	 * Cart page URL.
	 *
	 * @return string
	 */
	public static function cart_url() {
		return self::active() ? (string) wc_get_cart_url() : '';
	}

	/**
	 * Account page URL, or the WordPress login / profile URL without WooCommerce.
	 *
	 * @return string
	 */
	public static function account_url() {
		if ( self::active() ) {
			$url = wc_get_page_permalink( 'myaccount' );
			if ( $url ) {
				return (string) $url;
			}
		}
		return is_user_logged_in() ? get_edit_profile_url() : wp_login_url();
	}

	/**
	 * Markup for the cart count bubble (also used as a cart fragment).
	 *
	 * @return string
	 */
	public static function count_html() {
		$count = self::cart_count();
		$class = 'dadm-cart-count' . ( $count > 0 ? '' : ' dadm-cart-empty' );
		/* translators: %d: number of items in the cart */
		$label = sprintf( _n( '%d item in the cart', '%d items in the cart', $count, 'demfilz-advanced-menus' ), $count );
		return '<span class="' . esc_attr( $class ) . '" data-count="' . esc_attr( (string) $count ) . '"><span class="dadm-sr">' . esc_html( $label ) . '</span><span aria-hidden="true">' . esc_html( (string) $count ) . '</span></span>';
	}

	/**
	 * Load WooCommerce's cart fragments script, so the count and the mini cart refresh after an AJAX
	 * add to cart on sites that do not print the classic cart widget.
	 *
	 * @return void
	 */
	public static function enqueue_fragments() {
		if ( self::active() && wp_script_is( 'wc-cart-fragments', 'registered' ) && ! wp_script_is( 'wc-cart-fragments', 'enqueued' ) ) {
			wp_enqueue_script( 'wc-cart-fragments' );
		}
	}

	/**
	 * Add the cart count to the WooCommerce cart fragments.
	 *
	 * @param array $fragments Existing fragments.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['.dadm-cart-count'] = self::count_html();
		return $fragments;
	}

	/**
	 * Links for the account dropdown.
	 *
	 * @return array List of array( 'label' => string, 'url' => string ).
	 */
	public static function account_links() {
		$links = array();

		if ( ! is_user_logged_in() ) {
			$links[] = array(
				'label' => __( 'Log in', 'demfilz-advanced-menus' ),
				'url'   => self::active() ? self::account_url() : wp_login_url(),
			);
			if ( get_option( 'users_can_register' ) ) {
				$links[] = array(
					'label' => __( 'Register', 'demfilz-advanced-menus' ),
					'url'   => self::active() ? self::account_url() : wp_registration_url(),
				);
			}
			return $links;
		}

		if ( self::active() && function_exists( 'wc_get_account_menu_items' ) ) {
			foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
				$links[] = array(
					'label' => $label,
					'url'   => 'customer-logout' === $endpoint ? wp_logout_url( home_url( '/' ) ) : wc_get_account_endpoint_url( $endpoint ),
				);
			}
			return $links;
		}

		$links[] = array(
			'label' => __( 'Profile', 'demfilz-advanced-menus' ),
			'url'   => get_edit_profile_url(),
		);
		if ( current_user_can( 'edit_posts' ) ) {
			$links[] = array(
				'label' => __( 'Dashboard', 'demfilz-advanced-menus' ),
				'url'   => admin_url(),
			);
		}
		$links[] = array(
			'label' => __( 'Log out', 'demfilz-advanced-menus' ),
			'url'   => wp_logout_url( home_url( '/' ) ),
		);
		return $links;
	}

	/**
	 * Product ids for a mega column, cached in a transient.
	 *
	 * @param string $source recent|featured|sale|best|category.
	 * @param int    $term   Product category id for the category source.
	 * @param int    $count  Number of products.
	 * @return int[]
	 */
	public static function product_ids( $source, $term, $count ) {
		if ( ! self::active() ) {
			return array();
		}
		$count   = max( 1, min( 12, (int) $count ) );
		$term    = (int) $term;
		$minutes = (int) DADM_Settings::get( 'cache_minutes' );
		$key     = 'dadm_pc_' . (int) get_option( 'dadm_pc_ver', 1 ) . '_' . md5( $source . '|' . $term . '|' . $count );

		if ( $minutes > 0 ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return array_map( 'intval', $cached );
			}
		}

		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => $count,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			'update_post_meta_cache' => false,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		);

		switch ( $source ) {
			case 'featured':
				$args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'featured' ),
				);
				break;
			case 'sale':
				$ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
				if ( empty( $ids ) ) {
					return array();
				}
				$args['post__in'] = array_map( 'intval', $ids );
				break;
			case 'best':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value_num';
				break;
			case 'category':
				if ( $term <= 0 ) {
					return array();
				}
				$args['tax_query'][] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => array( $term ),
				);
				break;
		}

		/**
		 * Filter the WP_Query arguments of a product column.
		 *
		 * @param array  $args   Query arguments.
		 * @param string $source Column source.
		 * @param int    $term   Product category id.
		 */
		$args  = apply_filters( 'dadm_product_query_args', $args, $source, $term );
		$query = new WP_Query( $args );
		$ids   = array_map( 'intval', (array) $query->posts );

		if ( $minutes > 0 ) {
			set_transient( $key, $ids, $minutes * MINUTE_IN_SECONDS );
			$keys = get_option( 'dadm_pc_keys', array() );
			$keys = is_array( $keys ) ? $keys : array();
			if ( ! in_array( $key, $keys, true ) ) {
				$keys[] = $key;
				update_option( 'dadm_pc_keys', array_slice( $keys, -200 ), false );
			}
		}
		return $ids;
	}

	/**
	 * Invalidate every product column cache by bumping the key version.
	 *
	 * @return void
	 */
	public static function bump_cache() {
		$keys = get_option( 'dadm_pc_keys', array() );
		foreach ( is_array( $keys ) ? $keys : array() as $key ) {
			delete_transient( (string) $key );
		}
		delete_option( 'dadm_pc_keys' );
		update_option( 'dadm_pc_ver', (int) get_option( 'dadm_pc_ver', 1 ) + 1, false );
	}
}
