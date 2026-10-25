<?php
/**
 * REST endpoint for live search results.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * GET /dadm/v1/search
 */
class DADM_REST {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Register the route.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'dadm/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search' ),
				// Public by design: a read only search of published, public, non password protected content of
				// public post types, the same data the site search prints for any visitor (see search()).
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'     => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'scope' => array(
						'type'    => 'string',
						'default' => 'all',
						'enum'    => array( 'all', 'products', 'posts' ),
					),
				),
			)
		);
	}

	/**
	 * Post types searched for a scope, limited to public types that exist.
	 *
	 * @param string $scope all|products|posts.
	 * @return string[]
	 */
	public static function post_types( $scope ) {
		$configured = (array) DADM_Settings::get( 'search_post_types' );
		$public     = get_post_types( array( 'public' => true ), 'names' );
		unset( $public['attachment'] );

		if ( 'products' === $scope ) {
			return isset( $public['product'] ) ? array( 'product' ) : array();
		}
		if ( 'posts' === $scope ) {
			return array_values( array_intersect( array( 'post', 'page' ), array_keys( $public ) ) );
		}
		$types = array_values( array_intersect( $configured, array_keys( $public ) ) );
		return $types ? $types : array_values( array_intersect( array( 'post', 'page' ), array_keys( $public ) ) );
	}

	/**
	 * Search handler.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function search( WP_REST_Request $request ) {
		$q     = trim( mb_substr( (string) $request->get_param( 'q' ), 0, 100 ) );
		$scope = (string) $request->get_param( 'scope' );
		$min   = (int) DADM_Settings::get( 'search_min' );
		$max   = max( 1, min( 12, (int) DADM_Settings::get( 'search_max' ) ) );

		$response = array(
			'query'   => $q,
			'results' => array(),
		);

		if ( ! DADM_Settings::get( 'search_live' ) || mb_strlen( $q ) < $min ) {
			return self::respond( $response );
		}

		$types = self::post_types( $scope );
		if ( empty( $types ) ) {
			return self::respond( $response );
		}

		$args = array(
			's'                   => $q,
			'post_type'           => $types,
			'post_status'         => 'publish',
			'posts_per_page'      => $max,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'has_password'        => false,
		);
		if ( in_array( 'product', $types, true ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array( 'exclude-from-search', 'outofstock' ) : array( 'exclude-from-search' ),
					'operator' => 'NOT IN',
				),
			);
		}

		$query = new WP_Query( $args );
		foreach ( $query->posts as $post ) {
			$type_obj = get_post_type_object( $post->post_type );
			$thumb    = get_the_post_thumbnail_url( $post, 'thumbnail' );
			$price    = '';
			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $post->ID );
				if ( $product ) {
					// Current price only: drop the struck-out regular price and WooCommerce's screen reader sentences.
					$price_html = preg_replace( '#<del\b[^>]*>.*?</del>#si', '', (string) $product->get_price_html() );
					$price_html = preg_replace( '#<span class="screen-reader-text">.*?</span>#si', '', (string) $price_html );
					$price      = trim( html_entity_decode( wp_strip_all_tags( (string) $price_html ), ENT_QUOTES, 'UTF-8' ) );
				}
			}
			$response['results'][] = array(
				'id'    => (int) $post->ID,
				'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $post ),
				'type'  => $type_obj ? $type_obj->labels->singular_name : $post->post_type,
				'thumb' => $thumb ? $thumb : '',
				'price' => $price,
			);
		}

		/**
		 * Filter the live search results.
		 *
		 * @param array  $results Result rows (id, title, url, type, thumb, price).
		 * @param string $q       Search term.
		 * @param string $scope   Scope.
		 */
		$response['results'] = apply_filters( 'dadm_search_results', $response['results'], $q, $scope );

		return self::respond( $response );
	}

	/**
	 * Wrap a payload in a response that is never cached.
	 *
	 * @param array $payload Response data.
	 * @return WP_REST_Response
	 */
	private static function respond( array $payload ) {
		$rest = rest_ensure_response( $payload );
		$rest->header( 'Cache-Control', 'no-store' );
		return $rest;
	}
}
