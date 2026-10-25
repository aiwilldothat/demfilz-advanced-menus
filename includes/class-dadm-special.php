<?php
/**
 * Renderers for the special item types and mega column bodies.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Search, cart, account, custom content, dividers and column content.
 */
class DADM_Special {

	/**
	 * Run a callback and return everything it printed, closing every buffer it leaves open.
	 *
	 * The buffer opened here is closed in a finally block, so an exception thrown by a hooked
	 * callback cannot leave the buffer stack misaligned, and any buffer a callback opened on top
	 * of ours is closed together with it.
	 *
	 * @param callable $callback Callback that prints output.
	 * @return string Captured output.
	 */
	public static function capture( callable $callback ) {
		$level = ob_get_level();
		$out   = '';
		ob_start();
		try {
			$callback();
		} finally {
			while ( ob_get_level() > $level ) {
				$out = (string) ob_get_clean() . $out;
			}
		}
		return $out;
	}

	/**
	 * Counter for unique element ids.
	 *
	 * @var int
	 */
	private static $counter = 0;

	/**
	 * Nesting depth of custom content renders (a guard against content that embeds itself).
	 *
	 * @var int
	 */
	private static $content_depth = 0;

	/**
	 * Next unique id.
	 *
	 * @param string $prefix Id prefix.
	 * @return string
	 */
	public static function uid( $prefix = 'dadm' ) {
		++self::$counter;
		return $prefix . '-' . self::$counter;
	}

	/**
	 * Allowed HTML for custom content: post markup plus form controls and inline SVG.
	 *
	 * @return array
	 */
	public static function kses_allowed() {
		$allowed = wp_kses_allowed_html( 'post' );
		$form    = array(
			'form'     => array(
				'action'         => true,
				'method'         => true,
				'class'          => true,
				'id'             => true,
				'role'           => true,
				'aria-label'     => true,
				'target'         => true,
				'autocomplete'   => true,
				'enctype'        => true,
				'novalidate'     => true,
				'accept-charset' => true,
			),
			'input'    => array(
				'type'         => array(
					'values' => array( 'text', 'search', 'hidden', 'submit', 'button', 'checkbox', 'radio', 'email', 'tel', 'url', 'number', 'date', 'reset' ),
				),
				'name'         => true,
				'value'        => true,
				'placeholder'  => true,
				'class'        => true,
				'id'           => true,
				'required'     => true,
				'checked'      => true,
				'disabled'     => true,
				'readonly'     => true,
				'min'          => true,
				'max'          => true,
				'step'         => true,
				'aria-label'   => true,
				'autocomplete' => true,
				'size'         => true,
				'maxlength'    => true,
			),
			'select'   => array(
				'name'       => true,
				'class'      => true,
				'id'         => true,
				'required'   => true,
				'multiple'   => true,
				'aria-label' => true,
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
			),
			'optgroup' => array( 'label' => true ),
			'textarea' => array(
				'name'        => true,
				'class'       => true,
				'id'          => true,
				'rows'        => true,
				'cols'        => true,
				'placeholder' => true,
				'required'    => true,
				'aria-label'  => true,
			),
			'button'   => array(
				'type'           => true,
				'name'           => true,
				'value'          => true,
				'class'          => true,
				'id'             => true,
				'aria-label'     => true,
				'aria-expanded'  => true,
				'aria-controls'  => true,
				'disabled'       => true,
				'data-dadm-open' => true,
			),
			'label'    => array(
				'for'   => true,
				'class' => true,
			),
		);
		$iframe  = array(
			'iframe' => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'title'           => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'frameborder'     => true,
				'loading'         => true,
				'referrerpolicy'  => true,
			),
		);
		$global  = array(
			'class'             => true,
			'id'                => true,
			'style'             => true,
			'title'             => true,
			'role'              => true,
			'hidden'            => true,
			'dir'               => true,
			'lang'              => true,
			'tabindex'          => true,
			'data-*'            => true,
			'aria-label'        => true,
			'aria-labelledby'   => true,
			'aria-describedby'  => true,
			'aria-hidden'       => true,
			'aria-expanded'     => true,
			'aria-controls'     => true,
			'aria-autocomplete' => true,
			'aria-live'         => true,
			'aria-current'      => true,
		);
		$extra   = array_merge( $form, $iframe, DADM_Icons::kses_allowed() );
		foreach ( $extra as $tag => $attributes ) {
			$extra[ $tag ] = array_merge( $global, $attributes );
		}
		return array_merge( $allowed, $extra );
	}

	/**
	 * Sanitise custom content while keeping shortcodes, forms, embeds and inline SVG.
	 *
	 * @param string $html    Raw markup.
	 * @param bool   $trusted False limits the markup to what wp_kses_post allows (authors without unfiltered_html).
	 * @return string
	 */
	public static function kses( $html, $trusted = true ) {
		return wp_kses( $html, $trusted ? self::kses_allowed() : wp_kses_allowed_html( 'post' ) );
	}

	/**
	 * Render custom content (shortcodes expanded, then filtered).
	 *
	 * @param string $content Stored content.
	 * @return string
	 */
	public static function content( $content ) {
		if ( '' === trim( (string) $content ) || self::$content_depth >= 3 ) {
			return '';
		}
		++self::$content_depth;
		$html = self::kses( do_shortcode( shortcode_unautop( wpautop( $content ) ) ) );
		--self::$content_depth;
		return $html;
	}

	/**
	 * Visible label markup shared by the special items.
	 *
	 * @param string $title   Item title (already filtered by the walker).
	 * @param array  $meta    Item options.
	 * @param string $fallback Icon used when the item has none.
	 * @return string
	 */
	private static function label( $title, array $meta, $fallback ) {
		$icon = DADM_Icons::for_item( $meta );
		if ( '' === $icon && '' !== $fallback ) {
			$icon = '<span class="dadm-icon" aria-hidden="true">' . DADM_Icons::svg( $fallback ) . '</span>';
		}
		$label_class = 'dadm-label' . ( 'only' === $meta['icon_pos'] ? ' dadm-sr' : '' );
		$label       = '<span class="' . $label_class . '">' . $title . '</span>';

		return 'after' === $meta['icon_pos'] ? $label . $icon : $icon . $label;
	}

	/**
	 * Search form item.
	 *
	 * @param object $item Menu item.
	 * @param array  $meta Item options.
	 * @param object $args wp_nav_menu args.
	 * @return string
	 */
	public static function search( $item, array $meta, $args ) {
		$id       = self::uid( 'dadm-search' );
		$scope    = $meta['search_scope'];
		$products = 'products' === $scope && DADM_Woo::active();
		$style    = isset( $args->dadm_context ) && 'offcanvas' === $args->dadm_context ? 'inline' : $meta['search_style'];
		$title    = '' !== trim( wp_strip_all_tags( (string) $item->title ) ) ? $item->title : __( 'Search', 'demfilz-advanced-menus' );
		$live     = DADM_Settings::get( 'search_live' ) ? '1' : '0';

		$html  = '<form role="search" method="get" class="dadm-search dadm-search-' . esc_attr( $style ) . '" action="' . esc_url( home_url( '/' ) ) . '" data-scope="' . esc_attr( $scope ) . '" data-live="' . esc_attr( $live ) . '">';
		$html .= '<label class="dadm-sr" for="' . esc_attr( $id ) . '">' . esc_html( wp_strip_all_tags( $title ) ) . '</label>';
		if ( 'expand' === $style ) {
			$html .= '<button type="button" class="dadm-search-open" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '-field" aria-label="' . esc_attr__( 'Open search', 'demfilz-advanced-menus' ) . '">' . DADM_Icons::svg( 'search' ) . '</button>';
		}
		$html .= '<div class="dadm-search-field" id="' . esc_attr( $id ) . '-field">';
		$html .= '<input type="search" role="combobox" id="' . esc_attr( $id ) . '" class="dadm-search-input" name="s" placeholder="' . esc_attr( wp_strip_all_tags( $title ) ) . '" autocomplete="off" aria-autocomplete="list" aria-controls="' . esc_attr( $id ) . '-results" aria-expanded="false" value="' . esc_attr( get_search_query() ) . '" />';
		if ( $products ) {
			$html .= '<input type="hidden" name="post_type" value="product" />';
		}
		$html .= '<button type="submit" class="dadm-search-submit" aria-label="' . esc_attr__( 'Search', 'demfilz-advanced-menus' ) . '">' . DADM_Icons::svg( 'search' ) . '</button>';
		$html .= '</div>';
		$html .= '<div class="dadm-search-results" id="' . esc_attr( $id ) . '-results" role="listbox" aria-label="' . esc_attr__( 'Search results', 'demfilz-advanced-menus' ) . '" hidden></div>';
		$html .= '</form>';

		return $html;
	}

	/**
	 * Cart item: link with a live count and an optional mini cart panel.
	 *
	 * @param object $item Menu item.
	 * @param array  $meta Item options.
	 * @param object $args wp_nav_menu args.
	 * @return string
	 */
	public static function cart( $item, array $meta, $args ) {
		if ( ! DADM_Woo::active() ) {
			return '';
		}
		DADM_Woo::enqueue_fragments();
		$offcanvas = isset( $args->dadm_context ) && 'offcanvas' === $args->dadm_context;
		$dropdown  = $meta['cart_dropdown'] && ! $offcanvas && function_exists( 'woocommerce_mini_cart' ) && WC()->cart;
		// The count carries its own screen reader text, so the link needs no aria-label that would go stale.
		$html  = '<a class="dadm-cart-link" href="' . esc_url( DADM_Woo::cart_url() ) . '"' . ( $dropdown ? ' aria-haspopup="true" aria-expanded="false"' : '' ) . '>';
		$html .= self::label( $item->title, $meta, 'cart' );
		$html .= DADM_Woo::count_html();
		$html .= '</a>';

		if ( $dropdown ) {
			$mini  = self::capture( 'woocommerce_mini_cart' );
			$html .= '<div class="dadm-panel dadm-mini-cart" aria-label="' . esc_attr__( 'Cart contents', 'demfilz-advanced-menus' ) . '"><div class="widget_shopping_cart_content">' . wp_kses_post( $mini ) . '</div></div>';
		}
		return $html;
	}

	/**
	 * Account item: login link, or the account link with a dropdown when signed in.
	 *
	 * @param object $item Menu item.
	 * @param array  $meta Item options.
	 * @param object $args wp_nav_menu args.
	 * @return string
	 */
	public static function account( $item, array $meta, $args ) {
		$links     = DADM_Woo::account_links();
		$offcanvas = isset( $args->dadm_context ) && 'offcanvas' === $args->dadm_context;
		$title     = $item->title;

		if ( is_user_logged_in() ) {
			$user = wp_get_current_user();
			if ( '' === trim( wp_strip_all_tags( (string) $title ) ) ) {
				$title = esc_html( $user->display_name );
			}
			$html = '<a class="dadm-account-link" href="' . esc_url( DADM_Woo::account_url() ) . '"' . ( $links && ! $offcanvas ? ' aria-haspopup="true" aria-expanded="false"' : '' ) . '>' . self::label( $title, $meta, 'user' ) . '</a>';
			if ( $links && $offcanvas ) {
				$html .= '<button type="button" class="dadm-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Open account menu', 'demfilz-advanced-menus' ) . '">' . DADM_Icons::svg( 'chevron-down' ) . '</button>';
			}
			if ( $links ) {
				$html .= '<ul class="dadm-panel dadm-account-panel sub-menu' . ( $offcanvas ? ' dadm-account-inline' : '' ) . '">';
				foreach ( $links as $link ) {
					$html .= '<li class="menu-item"><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
				}
				$html .= '</ul>';
			}
			return $html;
		}

		if ( '' === trim( wp_strip_all_tags( (string) $title ) ) ) {
			$title = __( 'Log in', 'demfilz-advanced-menus' );
		}
		$url = $links ? $links[0]['url'] : wp_login_url();
		return '<a class="dadm-account-link" href="' . esc_url( $url ) . '">' . self::label( $title, $meta, 'user' ) . '</a>';
	}

	/**
	 * Divider item.
	 *
	 * @param object $args wp_nav_menu args.
	 * @return string
	 */
	public static function divider( $args ) {
		$vertical = isset( $args->dadm_context ) && in_array( $args->dadm_context, array( 'offcanvas', 'vertical' ), true );
		return '<span class="dadm-divider-line" role="separator" aria-orientation="' . ( $vertical ? 'horizontal' : 'vertical' ) . '"></span>';
	}

	/**
	 * Custom content item.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function custom( array $meta ) {
		return '<div class="dadm-content">' . self::content( $meta['content'] ) . '</div>';
	}

	/**
	 * Mega column with a non-link body (products, posts, image, content).
	 *
	 * @param object $item  Menu item (the column).
	 * @param array  $meta  Item options.
	 * @param string $title Filtered title markup.
	 * @param array  $atts  Link attributes from the walker.
	 * @return string
	 */
	public static function column( $item, array $meta, $title, array $atts ) {
		$html = '';

		if ( ! $meta['col_hide_title'] ) {
			$href = isset( $atts['href'] ) ? $atts['href'] : '';
			if ( '' !== $href && '#' !== $href && ! $meta['no_link'] ) {
				$html .= '<a class="dadm-col-title" href="' . esc_url( $href ) . '">' . $title . '</a>';
			} else {
				$html .= '<span class="dadm-col-title">' . $title . '</span>';
			}
		}

		switch ( $meta['col_type'] ) {
			case 'products':
				$body = self::products( $meta );
				break;
			case 'categories':
				$body = self::categories( $meta );
				break;
			case 'posts':
				$body = self::posts( $meta );
				break;
			case 'image':
				$body = self::image( $item, $meta, $atts );
				break;
			case 'pattern':
				$body = self::pattern( $meta );
				break;
			case 'content':
				$body = self::content( $meta['content'] );
				break;
			default:
				$body = '';
		}

		/**
		 * Filter the body of a mega column. The result is passed through the plugin's
		 * kses allowlist (post markup, forms, iframes, inline SVG) before output.
		 *
		 * @param string $body Column body markup.
		 * @param array  $meta Item options.
		 * @param object $item Menu item.
		 */
		$body = apply_filters( 'dadm_column_html', $body, $meta, $item );

		$html .= '<div class="dadm-col-body dadm-col-body-' . esc_attr( $meta['col_type'] ) . '">' . self::kses( (string) $body ) . '</div>';

		return $html;
	}

	/**
	 * Product cards for a column.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function products( array $meta ) {
		if ( ! DADM_Woo::active() ) {
			return self::editor_note( __( 'Products need WooCommerce.', 'demfilz-advanced-menus' ) );
		}
		$ids = DADM_Woo::product_ids( $meta['col_source'], $meta['col_term'], $meta['col_count'] );
		if ( empty( $ids ) ) {
			return self::editor_note( __( 'No products match this column yet.', 'demfilz-advanced-menus' ) );
		}
		$html = '<ul class="dadm-products">';
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_visible() ) {
				continue;
			}
			$html .= '<li class="dadm-product"><a href="' . esc_url( $product->get_permalink() ) . '">';
			$html .= '<span class="dadm-product-thumb">' . wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ) . '</span>';
			$html .= '<span class="dadm-product-name">' . esc_html( $product->get_name() ) . '</span>';
			$html .= '<span class="dadm-product-price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
			$html .= '</a></li>';
		}
		$html .= '</ul>';
		return $html;
	}

	/**
	 * Post cards for a column.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function posts( array $meta ) {
		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 12, (int) $meta['col_count'] ) ),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'has_password'        => false,
		);
		if ( (int) $meta['col_term'] > 0 ) {
			$query_args['cat'] = (int) $meta['col_term'];
		}
		$query = new WP_Query( $query_args );
		if ( ! $query->have_posts() ) {
			return self::editor_note( __( 'No posts to show yet.', 'demfilz-advanced-menus' ) );
		}
		$html = '<ul class="dadm-posts">';
		foreach ( $query->posts as $post ) {
			$thumb = get_the_post_thumbnail( $post, 'thumbnail', array( 'loading' => 'lazy' ) );
			$html .= '<li class="dadm-post"><a href="' . esc_url( get_permalink( $post ) ) . '">';
			if ( $thumb ) {
				$html .= '<span class="dadm-post-thumb">' . wp_kses_post( $thumb ) . '</span>';
			}
			$html .= '<span class="dadm-post-text"><span class="dadm-post-title">' . esc_html( get_the_title( $post ) ) . '</span>';
			$html .= '<span class="dadm-post-date">' . esc_html( get_the_date( '', $post ) ) . '</span></span>';
			$html .= '</a></li>';
		}
		$html .= '</ul>';
		return $html;
	}

	/**
	 * A note shown only to people who can edit menus; visitors get nothing.
	 *
	 * @param string $text Message.
	 * @return string
	 */
	public static function editor_note( $text ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return '';
		}
		return '<p class="dadm-empty">' . esc_html__( 'Advanced Menus:', 'demfilz-advanced-menus' ) . ' ' . esc_html( $text ) . '</p>';
	}

	/**
	 * Product category cards for a column.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function categories( array $meta ) {
		if ( ! DADM_Woo::active() || ! taxonomy_exists( 'product_cat' ) ) {
			return self::editor_note( __( 'Product categories need WooCommerce.', 'demfilz-advanced-menus' ) );
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => max( 0, (int) $meta['col_term'] ),
				'number'     => max( 1, min( 12, (int) $meta['col_count'] ) ),
				'hide_empty' => true,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return self::editor_note( __( 'No product categories with products here yet.', 'demfilz-advanced-menus' ) );
		}
		$html = '<ul class="dadm-cats">';
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug ) {
				continue;
			}
			$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$html    .= '<li class="dadm-cat"><a href="' . esc_url( get_term_link( $term ) ) . '">';
			if ( $thumb_id ) {
				$html .= '<span class="dadm-cat-thumb">' . wp_get_attachment_image(
					$thumb_id,
					'thumbnail',
					false,
					array(
						'loading' => 'lazy',
						'alt'     => '',
					)
				) . '</span>';
			}
			$html .= '<span class="dadm-cat-name">' . esc_html( $term->name ) . '</span>';
			$html .= '<span class="dadm-cat-count">' . esc_html( (string) $term->count ) . '</span>';
			$html .= '</a></li>';
		}
		$html .= '</ul>';
		return $html;
	}

	/**
	 * Synced pattern column.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function pattern( array $meta ) {
		$post = $meta['col_pattern'] ? get_post( (int) $meta['col_pattern'] ) : null;
		if ( ! $post || 'wp_block' !== $post->post_type || 'publish' !== $post->post_status ) {
			return self::editor_note( __( 'Choose a synced pattern for this column.', 'demfilz-advanced-menus' ) );
		}
		return do_blocks( $post->post_content );
	}

	/**
	 * Image column: the chosen image linked to the item's URL.
	 *
	 * @param object $item Menu item.
	 * @param array  $meta Item options.
	 * @param array  $atts Link attributes.
	 * @return string
	 */
	public static function image( $item, array $meta, array $atts ) {
		if ( empty( $meta['col_image'] ) ) {
			return '';
		}
		$img = wp_get_attachment_image(
			(int) $meta['col_image'],
			'medium_large',
			false,
			array(
				'class'   => 'dadm-col-img',
				'loading' => 'lazy',
			)
		);
		if ( ! $img ) {
			return '';
		}
		$href = isset( $atts['href'] ) ? $atts['href'] : '';
		if ( '' !== $href && '#' !== $href && ! $meta['no_link'] ) {
			$label = wp_strip_all_tags( (string) $item->title );
			return '<a class="dadm-col-image" href="' . esc_url( $href ) . '"' . ( '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $img . '</a>';
		}
		return '<span class="dadm-col-image">' . $img . '</span>';
	}
}
