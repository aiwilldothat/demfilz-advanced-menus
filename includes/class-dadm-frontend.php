<?php
/**
 * Front end: enhances wp_nav_menu() output through core filters and loads the assets.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu enhancement, assets and body classes.
 */
class DADM_Frontend {

	/**
	 * Whether the assets were enqueued in this request.
	 *
	 * @var bool
	 */
	private static $enqueued = false;

	/**
	 * Per menu "has a mega item" cache.
	 *
	 * @var array
	 */
	private $mega_cache = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
		add_action( 'wp_head', array( $this, 'head_script' ), 1 );
		add_filter( 'body_class', array( $this, 'body_class' ) );

		add_filter( 'wp_nav_menu_args', array( $this, 'menu_args' ), 20 );
		add_filter( 'wp_nav_menu_objects', array( $this, 'objects' ), 20, 2 );
		add_filter( 'nav_menu_item_title', array( $this, 'title' ), 20, 3 );
		add_filter( 'nav_menu_link_attributes', array( $this, 'link_attributes' ), 20, 3 );
		add_filter( 'walker_nav_menu_start_el', array( $this, 'start_el' ), 20, 4 );
		add_filter( 'nav_menu_submenu_css_class', array( $this, 'submenu_class' ), 20, 3 );
		add_filter( 'nav_menu_item_id', array( $this, 'item_id' ), 20, 3 );

		$this->register_optimizer_exclusions();
	}

	/**
	 * Register the public stylesheet and script (enqueued only when needed).
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( 'dadm-menus', DADM_URL . 'public/css/menus.css', array(), DADM_VERSION );
		wp_register_script( 'dadm-menus', DADM_URL . 'public/js/menus.js', array(), DADM_VERSION, true );
	}

	/**
	 * Whether a feature that needs the assets on every page is switched on.
	 *
	 * @return bool
	 */
	public function assets_needed() {
		return 'none' !== DADM_Settings::get( 'enhance_mode' )
			|| DADM_Offcanvas::enabled()
			|| ( DADM_Settings::get( 'sticky_enable' ) && '' !== DADM_Settings::get( 'sticky_selector' ) );
	}

	/**
	 * Enqueue on the front end when needed.
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		if ( $this->assets_needed() ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueue the assets once, with the style variables and the script config.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;

		if ( ! wp_style_is( 'dadm-menus', 'registered' ) ) {
			wp_register_style( 'dadm-menus', DADM_URL . 'public/css/menus.css', array(), DADM_VERSION );
			wp_register_script( 'dadm-menus', DADM_URL . 'public/js/menus.js', array(), DADM_VERSION, true );
		}

		wp_enqueue_style( 'dadm-menus' );
		wp_add_inline_style( 'dadm-menus', DADM_Settings::style_css() );

		wp_enqueue_script( 'dadm-menus' );
		wp_localize_script( 'dadm-menus', 'dadmConfig', self::script_config() );
	}

	/**
	 * Configuration handed to the front end script.
	 *
	 * @return array
	 */
	public static function script_config() {
		$s = DADM_Settings::all();
		return array(
			'breakpoint' => (int) $s['breakpoint'],
			'openOn'     => $s['open_on'],
			'hoverDelay' => (int) $s['hover_delay'],
			'toggles'    => $s['toggles'],
			'animation'  => $s['animation'],
			'sticky'     => array(
				'enable'   => (bool) $s['sticky_enable'] && '' !== $s['sticky_selector'],
				'selector' => $s['sticky_selector'],
				'offset'   => (int) $s['sticky_offset'],
				'shrink'   => (bool) $s['sticky_shrink'],
				'mobile'   => (bool) $s['sticky_mobile'],
			),
			'search'     => array(
				'live' => (bool) $s['search_live'],
				'min'  => (int) $s['search_min'],
				'max'  => (int) $s['search_max'],
				'url'  => esc_url_raw( rest_url( 'dadm/v1/search' ) ),
			),
			'offcanvas'  => array(
				'enable'  => (bool) $s['offcanvas_enable'] && (int) $s['offcanvas_menu'] > 0,
				'side'    => $s['offcanvas_side'],
				'trigger' => (string) $s['offcanvas_trigger'],
			),
			'i18n'       => array(
				'open'      => __( 'Open submenu', 'demfilz-advanced-menus' ),
				'close'     => __( 'Close submenu', 'demfilz-advanced-menus' ),
				'noResults' => __( 'No matches. Press Enter to search the whole site.', 'demfilz-advanced-menus' ),
				'searching' => __( 'Searching', 'demfilz-advanced-menus' ),
				/* translators: %d: number of results */
				'results'   => __( '%d results', 'demfilz-advanced-menus' ),
				'oneResult' => __( '1 result', 'demfilz-advanced-menus' ),
			),
		);
	}

	/**
	 * Mark the document as desktop or mobile before the first paint, so the
	 * breakpoint can be configured without media queries in the stylesheet.
	 *
	 * @return void
	 */
	public function head_script() {
		$bp = (int) DADM_Settings::get( 'breakpoint' );
		$js = '(function(){var d=document.documentElement,m=window.matchMedia("(min-width:' . $bp . 'px)");function a(){d.classList.toggle("dadm-desktop",m.matches);d.classList.toggle("dadm-mobile",!m.matches);}a();if(m.addEventListener){m.addEventListener("change",a);}else if(m.addListener){m.addListener(a);}})();';
		wp_print_inline_script_tag( $js, array( 'id' => 'dadm-breakpoint' ) );
	}

	/**
	 * Body classes describing the configured behaviour.
	 *
	 * @param array $classes Existing classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		$style     = DADM_Settings::style();
		$classes[] = 'dadm-scheme-' . sanitize_html_class( $style['scheme'] );
		$classes[] = 'dadm-open-' . sanitize_html_class( DADM_Settings::get( 'open_on' ) );
		$classes[] = 'dadm-anim-' . sanitize_html_class( DADM_Settings::get( 'animation' ) );
		if ( DADM_Offcanvas::enabled() ) {
			$classes[] = 'dadm-oc-' . sanitize_html_class( DADM_Settings::get( 'offcanvas_side' ) );
		}
		return $classes;
	}

	/**
	 * Whether a wp_nav_menu() call should be enhanced.
	 *
	 * @param array|object $args wp_nav_menu args.
	 * @return bool
	 */
	public function is_enhanced( $args ) {
		$args = (array) $args;
		if ( ! empty( $args['dadm_skip'] ) ) {
			return false;
		}
		if ( ! empty( $args['dadm'] ) ) {
			return true;
		}
		if ( is_admin() && ! ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
			return false;
		}
		$mode = DADM_Settings::get( 'enhance_mode' );
		if ( 'none' === $mode ) {
			return false;
		}
		if ( 'all' === $mode ) {
			return true;
		}
		$location = isset( $args['theme_location'] ) ? (string) $args['theme_location'] : '';
		return '' !== $location && in_array( $location, (array) DADM_Settings::get( 'enhance_locations' ), true );
	}

	/**
	 * Resolve the menu term id a wp_nav_menu() call will render.
	 *
	 * @param array $args wp_nav_menu args.
	 * @return int
	 */
	public function resolve_menu_id( array $args ) {
		$menu = null;
		if ( ! empty( $args['menu'] ) ) {
			$menu = wp_get_nav_menu_object( $args['menu'] );
		}
		if ( ! $menu && ! empty( $args['theme_location'] ) ) {
			$locations = get_nav_menu_locations();
			if ( isset( $locations[ $args['theme_location'] ] ) ) {
				$menu = wp_get_nav_menu_object( $locations[ $args['theme_location'] ] );
			}
		}
		return $menu ? (int) $menu->term_id : 0;
	}

	/**
	 * Whether a menu contains a top level mega item.
	 *
	 * @param int $menu_id Menu term id.
	 * @return bool
	 */
	public function menu_has_mega( $menu_id ) {
		$menu_id = (int) $menu_id;
		if ( $menu_id <= 0 ) {
			return false;
		}
		if ( ! isset( $this->mega_cache[ $menu_id ] ) ) {
			$this->mega_cache[ $menu_id ] = false;
			$items                        = wp_get_nav_menu_items( $menu_id );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( 0 === (int) $item->menu_item_parent ) {
						$meta = DADM_Item_Meta::get( $item->ID );
						if ( $meta['mega'] ) {
							$this->mega_cache[ $menu_id ] = true;
							break;
						}
					}
				}
			}
		}
		return $this->mega_cache[ $menu_id ];
	}

	/**
	 * Add the plugin class to enhanced menus and lift a depth of 2 to 3 for mega menus.
	 *
	 * @param array $args wp_nav_menu args.
	 * @return array
	 */
	public function menu_args( $args ) {
		if ( ! $this->is_enhanced( $args ) ) {
			return $args;
		}
		$classes = isset( $args['menu_class'] ) ? (string) $args['menu_class'] : '';
		if ( ! preg_match( '/(^|\s)dadm-menu(\s|$)/', $classes ) ) {
			$args['menu_class'] = trim( $classes . ' dadm-menu' );
		}

		if ( DADM_Settings::get( 'depth_override' ) && isset( $args['depth'] ) && 2 === (int) $args['depth'] && $this->menu_has_mega( $this->resolve_menu_id( $args ) ) ) {
			$args['depth'] = 3;
		}

		if ( ! self::$enqueued ) {
			self::enqueue();
		}
		return $args;
	}

	/**
	 * Apply visibility rules, compute depth and attach the plugin classes.
	 *
	 * @param array  $items Sorted menu items.
	 * @param object $args  wp_nav_menu args.
	 * @return array
	 */
	public function objects( $items, $args ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}

		// Visibility rules apply to every menu; the markup extras only to enhanced ones.
		$enhanced = $this->is_enhanced( $args );
		$context  = isset( $args->dadm_context ) ? (string) $args->dadm_context : 'menu';
		$by_id    = array();
		$hidden   = array();

		$clones = array();
		foreach ( $items as $item ) {
			$clones[] = clone $item;
		}
		$items = $clones;

		foreach ( $items as $item ) {
			$by_id[ $item->ID ] = $item;
			$item->dadm         = DADM_Item_Meta::get( $item->ID );
			if ( ! DADM_Item_Meta::is_visible( $item->dadm, $item ) ) {
				$hidden[ $item->ID ] = true;
			}
			if ( 'cart' === $item->dadm['type'] && ! DADM_Woo::active() ) {
				$hidden[ $item->ID ] = true;
			}
		}

		// Hidden parents hide their descendants.
		$changed = true;
		while ( $changed ) {
			$changed = false;
			foreach ( $items as $item ) {
				$parent = (int) $item->menu_item_parent;
				if ( $parent && isset( $hidden[ $parent ] ) && ! isset( $hidden[ $item->ID ] ) ) {
					$hidden[ $item->ID ] = true;
					$changed             = true;
				}
			}
		}

		$kept     = array();
		$children = array();
		foreach ( $items as $item ) {
			if ( isset( $hidden[ $item->ID ] ) ) {
				continue;
			}
			$kept[] = $item;
			$parent = (int) $item->menu_item_parent;
			if ( $parent ) {
				$children[ $parent ] = isset( $children[ $parent ] ) ? $children[ $parent ] + 1 : 1;
			}
		}

		if ( ! $enhanced ) {
			foreach ( $kept as $item ) {
				$classes = array_values( array_diff( (array) $item->classes, array( 'menu-item-has-children' ) ) );
				if ( ! empty( $children[ $item->ID ] ) ) {
					$classes[] = 'menu-item-has-children';
				}
				$item->classes = $classes;
				unset( $item->dadm );
			}
			return $kept;
		}

		$parent_of = array();
		foreach ( $kept as $item ) {
			$parent_of[ $item->ID ] = (int) $item->menu_item_parent;
		}

		$depth     = array();
		$has_mega  = false;
		$max_depth = isset( $args->depth ) ? (int) $args->depth : 0;

		foreach ( $kept as $item ) {
			$parent = (int) $item->menu_item_parent;
			$d      = $this->item_depth( (int) $item->ID, $parent_of, $depth );

			$depth[ $item->ID ]      = $d;
			$item->dadm_depth        = $d;
			$item->dadm_context      = $context;
			$item->dadm_has_children = ! empty( $children[ $item->ID ] ) && ( $max_depth <= 0 || $d < $max_depth - 1 );
			$item->dadm_parent_mega  = $parent && isset( $by_id[ $parent ] ) && 1 === $d && ! empty( $by_id[ $parent ]->dadm['mega'] );
			$item->dadm_in_mega      = $d >= 2 && $this->top_is_mega( (int) $item->ID, $parent_of, $by_id );

			$classes = array();
			foreach ( (array) $item->classes as $existing ) {
				$existing = (string) $existing;
				if ( 'menu-item-has-children' !== $existing && 0 !== strpos( $existing, 'dadm-' ) ) {
					$classes[] = $existing;
				}
			}
			if ( $item->dadm_has_children ) {
				$classes[] = 'menu-item-has-children';
			}
			$classes[] = 'dadm-item';

			$meta = $item->dadm;

			if ( 0 === $d && $meta['mega'] && $item->dadm_has_children ) {
				$has_mega = true;
				$cols     = (int) $meta['mega_cols'];
				if ( $cols <= 0 ) {
					$cols = 0;
					foreach ( $kept as $child ) {
						if ( (int) $child->menu_item_parent === (int) $item->ID ) {
							$cols += max( 1, (int) $child->dadm['col_span'] );
						}
					}
				}
				$cols      = max( 1, min( 12, $cols ) );
				$classes[] = 'dadm-mega';
				$classes[] = 'dadm-mega-w-' . $meta['mega_width'];
				$classes[] = 'dadm-mega-cols-' . $cols;
			} elseif ( 0 === $d ) {
				$item->dadm['mega'] = false;
			}

			if ( $item->dadm_parent_mega ) {
				$classes[] = 'dadm-col';
				$classes[] = 'dadm-col-' . $meta['col_type'];
				$classes[] = 'dadm-col-span-' . (int) $meta['col_span'];
				if ( $meta['col_hide_title'] ) {
					$classes[] = 'dadm-col-notitle';
				}
			}

			if ( '' !== $meta['icon'] || $meta['icon_image'] ) {
				$classes[] = 'dadm-has-icon';
				$classes[] = 'dadm-icon-' . $meta['icon_pos'];
			}
			if ( '' !== $meta['badge'] ) {
				$classes[] = 'dadm-has-badge';
			}
			if ( $meta['desc_show'] && '' !== trim( (string) $item->description ) ) {
				$classes[] = 'dadm-has-desc';
			}
			if ( 'none' !== $meta['highlight'] ) {
				$classes[] = 'dadm-hl-' . $meta['highlight'];
			}
			if ( 'default' !== $meta['type'] ) {
				$classes[] = 'dadm-type-' . $meta['type'];
			}
			if ( ( 'cart' === $meta['type'] && $meta['cart_dropdown'] ) || ( 'account' === $meta['type'] && is_user_logged_in() ) ) {
				$classes[] = 'dadm-has-panel';
			}
			if ( $meta['no_link'] ) {
				$classes[] = 'dadm-nolink';
			}
			if ( 'all' !== $meta['vis_device'] ) {
				$classes[] = 'dadm-' . $meta['vis_device'] . '-only';
			}

			$item->classes = array_unique( $classes );
		}

		if ( $has_mega && isset( $args->menu_class ) ) {
			$args->menu_class = trim( $args->menu_class . ' dadm-has-mega' );
		}

		return $kept;
	}

	/**
	 * Depth of an item from the parent map, independent of menu_order.
	 *
	 * @param int   $id        Item id.
	 * @param array $parent_of Item id => parent id, for the kept items.
	 * @param array $depth     Resolved depths, filled as a side effect.
	 * @param int   $level     Recursion guard.
	 * @return int
	 */
	private function item_depth( $id, array $parent_of, array &$depth, $level = 0 ) {
		if ( isset( $depth[ $id ] ) ) {
			return $depth[ $id ];
		}
		$parent = isset( $parent_of[ $id ] ) ? $parent_of[ $id ] : 0;
		$d      = 0;
		if ( $parent && isset( $parent_of[ $parent ] ) && $level < 20 ) {
			$d = $this->item_depth( $parent, $parent_of, $depth, $level + 1 ) + 1;
		}
		$depth[ $id ] = $d;
		return $d;
	}

	/**
	 * Wrap the title with the icon, badge and description.
	 *
	 * @param string $title Title markup.
	 * @param object $item  Menu item.
	 * @param object $args  wp_nav_menu args.
	 * @return string
	 */
	public function title( $title, $item, $args ) {
		if ( ! isset( $item->dadm ) || ! $this->is_enhanced( $args ) ) {
			return $title;
		}
		$meta = $item->dadm;
		if ( in_array( $meta['type'], array( 'search', 'cart', 'account', 'divider', 'content' ), true ) ) {
			return $title;
		}

		$icon  = DADM_Icons::for_item( $meta );
		$badge = '';
		if ( '' !== $meta['badge'] ) {
			$style = '';
			if ( 'custom' === $meta['badge_style'] ) {
				$bg    = sanitize_hex_color( (string) $meta['badge_bg'] );
				$fg    = sanitize_hex_color( (string) $meta['badge_color'] );
				$style = ( $bg ? 'background:' . $bg . ';' : '' ) . ( $fg ? 'color:' . $fg . ';' : '' );
			}
			$badge = '<span class="dadm-badge dadm-badge-' . esc_attr( $meta['badge_style'] ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . esc_html( $meta['badge'] ) . '</span>';
		}

		$label_class = 'dadm-label' . ( '' !== $icon && 'only' === $meta['icon_pos'] ? ' dadm-sr' : '' );
		$text        = '<span class="' . $label_class . '">' . $title . '</span>';
		if ( $meta['desc_show'] && '' !== trim( (string) $item->description ) ) {
			$text = '<span class="dadm-text">' . $text . '<span class="dadm-desc">' . esc_html( $item->description ) . '</span></span>';
		}

		$html = ( 'after' === $meta['icon_pos'] ) ? $text . $icon : $icon . $text;
		if ( ! empty( $item->dadm_parent_mega ) ) {
			return $html . $badge;
		}
		$html .= $badge;

		$context = isset( $args->dadm_context ) ? $args->dadm_context : 'menu';
		if ( ! empty( $item->dadm_has_children ) && empty( $item->dadm_in_mega ) && ( 'menu' !== $context || DADM_Settings::get( 'arrows' ) ) && ! $this->uses_toggles( $args ) ) {
			$html .= '<span class="dadm-arrow" aria-hidden="true">' . DADM_Icons::svg( 'chevron-down' ) . '</span>';
		}
		return $html;
	}

	/**
	 * Whether the top level ancestor of an item is a mega menu (its lists are always open on desktop).
	 *
	 * @param int   $id        Item id.
	 * @param array $parent_of Item id => parent id map.
	 * @param array $by_id     Items keyed by id.
	 * @return bool
	 */
	private function top_is_mega( $id, array $parent_of, array $by_id ) {
		$guard = 0;
		while ( isset( $parent_of[ $id ] ) && $parent_of[ $id ] > 0 && $guard < 50 ) {
			$id = $parent_of[ $id ];
			++$guard;
		}
		return isset( $by_id[ $id ] ) && ! empty( $by_id[ $id ]->dadm['mega'] );
	}

	/**
	 * Unique list item ids for the plugin's own renders, so a menu the theme prints and the drawer
	 * prints again does not repeat ids on one page.
	 *
	 * @param string $id   Item id attribute.
	 * @param object $item Menu item.
	 * @param object $args wp_nav_menu args.
	 * @return string
	 */
	public function item_id( $id, $item, $args ) {
		$context = isset( $args->dadm_context ) ? (string) $args->dadm_context : 'menu';
		if ( 'menu' === $context || '' === (string) $id ) {
			return $id;
		}
		return 'dadm-' . sanitize_html_class( $context ) . '-' . $id;
	}

	/**
	 * Whether toggle buttons are injected for this menu.
	 *
	 * @param object $args wp_nav_menu args.
	 * @return bool
	 */
	public function uses_toggles( $args ) {
		$mode = DADM_Settings::get( 'toggles' );
		if ( 'never' === $mode ) {
			return false;
		}
		if ( 'always' === $mode ) {
			return true;
		}
		$context = isset( $args->dadm_context ) ? $args->dadm_context : 'menu';
		return 'menu' !== $context;
	}

	/**
	 * Link attributes: no-link headings, submenu ARIA and icon-only labels.
	 *
	 * @param array  $atts  Attributes.
	 * @param object $item  Menu item.
	 * @param object $args  wp_nav_menu args.
	 * @return array
	 */
	public function link_attributes( $atts, $item, $args ) {
		if ( ! isset( $item->dadm ) || ! $this->is_enhanced( $args ) ) {
			return $atts;
		}
		$meta = $item->dadm;

		if ( $meta['no_link'] || ( isset( $atts['href'] ) && '#' === $atts['href'] && ! empty( $item->dadm_has_children ) ) ) {
			unset( $atts['href'] );
			if ( ! empty( $item->dadm_has_children ) ) {
				$atts['role']     = 'button';
				$atts['tabindex'] = '0';
			}
		}

		if ( ! empty( $item->dadm_has_children ) && empty( $item->dadm_parent_mega ) && empty( $item->dadm_in_mega ) && ! $this->uses_toggles( $args ) ) {
			$atts['aria-haspopup'] = 'true';
			$atts['aria-expanded'] = 'false';
		}

		if ( 'only' === $meta['icon_pos'] && ( '' !== $meta['icon'] || $meta['icon_image'] ) && empty( $atts['aria-label'] ) ) {
			$atts['aria-label'] = wp_strip_all_tags( (string) $item->title );
		}

		return $atts;
	}

	/**
	 * Replace the output of special items and columns; add toggle buttons.
	 *
	 * @param string $output Item markup.
	 * @param object $item   Menu item.
	 * @param int    $depth  Depth.
	 * @param object $args   wp_nav_menu args.
	 * @return string
	 */
	public function start_el( $output, $item, $depth, $args ) {
		if ( ! isset( $item->dadm ) || ! $this->is_enhanced( $args ) ) {
			return $output;
		}
		$meta = $item->dadm;

		switch ( $meta['type'] ) {
			case 'search':
				return DADM_Special::search( $item, $meta, $args );
			case 'cart':
				return DADM_Special::cart( $item, $meta, $args );
			case 'account':
				return DADM_Special::account( $item, $meta, $args );
			case 'divider':
				return DADM_Special::divider( $args );
			case 'content':
				return DADM_Special::custom( $meta );
		}

		if ( ! empty( $item->dadm_parent_mega ) && 'links' !== $meta['col_type'] ) {
			$atts  = array( 'href' => ! empty( $item->url ) ? $item->url : '' );
			$title = apply_filters( 'the_title', $item->title, $item->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter, as the walker applies it.
			$title = $this->title( $title, $item, $args );
			return DADM_Special::column( $item, $meta, $title, $atts );
		}

		if ( ! empty( $item->dadm_has_children ) && $this->uses_toggles( $args ) ) {
			$label   = wp_strip_all_tags( (string) $item->title );
			$output .= '<button type="button" class="dadm-toggle" aria-expanded="false" aria-label="' . esc_attr(
				sprintf(
				/* translators: %s: menu item label */
					__( 'Open submenu of %s', 'demfilz-advanced-menus' ),
					$label
				)
			) . '">' . DADM_Icons::svg( 'chevron-down' ) . '</button>';
		}

		return $output;
	}

	/**
	 * Mark submenus with their level.
	 *
	 * @param array  $classes Submenu classes.
	 * @param object $args    wp_nav_menu args.
	 * @param int    $depth   Depth.
	 * @return array
	 */
	public function submenu_class( $classes, $args, $depth ) {
		if ( $this->is_enhanced( $args ) ) {
			$classes[] = 'dadm-sub';
			$classes[] = 'dadm-sub-' . (int) $depth;
		}
		return $classes;
	}

	/**
	 * Keep the menu script out of minifier bundles so updates are never served stale.
	 *
	 * @return void
	 */
	private function register_optimizer_exclusions() {
		add_filter(
			'w3tc_minify_js_do_tag_minification',
			function ( $do_minify, $script_tag = '', $file = '' ) {
				if ( false !== strpos( (string) $file, 'demfilz-advanced-menus' ) || false !== strpos( (string) $script_tag, 'demfilz-advanced-menus' ) ) {
					return false;
				}
				return $do_minify;
			},
			10,
			3
		);
		add_filter(
			'autoptimize_filter_js_exclude',
			function ( $exclude ) {
				return rtrim( (string) $exclude, ', ' ) . ', demfilz-advanced-menus';
			}
		);
		$list_exclude = function ( $excludes ) {
			$excludes   = is_array( $excludes ) ? $excludes : array();
			$excludes[] = 'demfilz-advanced-menus';
			return $excludes;
		};
		add_filter( 'litespeed_optimize_js_excludes', $list_exclude );
		add_filter( 'litespeed_optm_js_defer_exc', $list_exclude );
		add_filter( 'rocket_delay_js_exclusions', $list_exclude );
		$rocket_exclude = function ( $excludes ) {
			$excludes   = is_array( $excludes ) ? $excludes : array();
			$excludes[] = '/wp-content/plugins/demfilz-advanced-menus/(.*)\.js';
			return $excludes;
		};
		add_filter( 'rocket_exclude_js', $rocket_exclude );
		add_filter( 'rocket_minify_excluded_external_js', $rocket_exclude );
		$handle_exclude = function ( $handles ) {
			$handles   = is_array( $handles ) ? $handles : array();
			$handles[] = 'dadm-menus';
			return $handles;
		};
		add_filter( 'sgo_js_minify_exclude', $handle_exclude );
		add_filter( 'sgo_javascript_combine_exclude', $handle_exclude );
	}
}
