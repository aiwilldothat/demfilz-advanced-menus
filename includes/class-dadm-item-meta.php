<?php
/**
 * Per menu item options: schema, sanitising, storage and visibility.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * The `_dadm` post meta on nav_menu_item posts.
 */
class DADM_Item_Meta {

	const META_KEY = '_dadm';

	/**
	 * Request cache keyed by item id.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Every field with its default.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'icon'           => '',
			'icon_image'     => 0,
			'icon_pos'       => 'before',
			'badge'          => '',
			'badge_style'    => 'accent',
			'badge_bg'       => '',
			'badge_color'    => '',
			'desc_show'      => false,
			'highlight'      => 'none',
			'type'           => 'default',
			'no_link'        => false,
			'content'        => '',
			'search_scope'   => 'all',
			'search_style'   => 'inline',
			'cart_dropdown'  => true,
			'vis_login'      => 'all',
			'vis_roles'      => array(),
			'vis_device'     => 'all',
			'vis_from'       => '',
			'vis_to'         => '',
			'mega'           => false,
			'mega_cols'      => 0,
			'mega_width'     => 'full',
			'col_type'       => 'links',
			'col_span'       => 1,
			'col_hide_title' => false,
			'col_source'     => 'recent',
			'col_term'       => 0,
			'col_count'      => 4,
			'col_image'      => 0,
			'col_pattern'    => 0,
		);
	}

	/**
	 * Allowed values for the select fields.
	 *
	 * @return array
	 */
	public static function choices() {
		return array(
			'icon_pos'     => array( 'before', 'after', 'above', 'only' ),
			'badge_style'  => array( 'accent', 'success', 'warning', 'danger', 'neutral', 'custom' ),
			'highlight'    => array( 'none', 'solid', 'outline' ),
			'type'         => array( 'default', 'search', 'cart', 'account', 'content', 'divider' ),
			'search_scope' => array( 'all', 'products', 'posts' ),
			'search_style' => array( 'inline', 'expand' ),
			'vis_login'    => array( 'all', 'in', 'out' ),
			'vis_device'   => array( 'all', 'desktop', 'mobile' ),
			'mega_width'   => array( 'full', 'content', 'auto' ),
			'col_type'     => array( 'links', 'content', 'products', 'categories', 'posts', 'image', 'pattern' ),
			'col_source'   => array( 'recent', 'featured', 'sale', 'best', 'category' ),
		);
	}

	/**
	 * Labels for the editor UI. Only call on admin screens (after init).
	 *
	 * @return array Field => ( value => label ).
	 */
	public static function labels() {
		return array(
			'icon_pos'     => array(
				'before' => __( 'Before the label', 'demfilz-advanced-menus' ),
				'after'  => __( 'After the label', 'demfilz-advanced-menus' ),
				'above'  => __( 'Above the label', 'demfilz-advanced-menus' ),
				'only'   => __( 'Icon only (label for screen readers)', 'demfilz-advanced-menus' ),
			),
			'badge_style'  => array(
				'accent'  => __( 'Accent', 'demfilz-advanced-menus' ),
				'success' => __( 'Green', 'demfilz-advanced-menus' ),
				'warning' => __( 'Amber', 'demfilz-advanced-menus' ),
				'danger'  => __( 'Red', 'demfilz-advanced-menus' ),
				'neutral' => __( 'Grey', 'demfilz-advanced-menus' ),
				'custom'  => __( 'Custom colours', 'demfilz-advanced-menus' ),
			),
			'highlight'    => array(
				'none'    => __( 'None', 'demfilz-advanced-menus' ),
				'solid'   => __( 'Solid button', 'demfilz-advanced-menus' ),
				'outline' => __( 'Outline button', 'demfilz-advanced-menus' ),
			),
			'type'         => array(
				'default' => __( 'Standard link', 'demfilz-advanced-menus' ),
				'search'  => __( 'Search form', 'demfilz-advanced-menus' ),
				'cart'    => __( 'Cart (WooCommerce)', 'demfilz-advanced-menus' ),
				'account' => __( 'Account (login, logout, my account)', 'demfilz-advanced-menus' ),
				'content' => __( 'Custom content (HTML and shortcodes)', 'demfilz-advanced-menus' ),
				'divider' => __( 'Divider', 'demfilz-advanced-menus' ),
			),
			'search_scope' => array(
				'all'      => __( 'Everything', 'demfilz-advanced-menus' ),
				'products' => __( 'Products only', 'demfilz-advanced-menus' ),
				'posts'    => __( 'Posts and pages only', 'demfilz-advanced-menus' ),
			),
			'search_style' => array(
				'inline' => __( 'Inline field', 'demfilz-advanced-menus' ),
				'expand' => __( 'Icon that expands', 'demfilz-advanced-menus' ),
			),
			'vis_login'    => array(
				'all' => __( 'Everyone', 'demfilz-advanced-menus' ),
				'in'  => __( 'Logged in users', 'demfilz-advanced-menus' ),
				'out' => __( 'Logged out visitors', 'demfilz-advanced-menus' ),
			),
			'vis_device'   => array(
				'all'     => __( 'All devices', 'demfilz-advanced-menus' ),
				'desktop' => __( 'Desktop only', 'demfilz-advanced-menus' ),
				'mobile'  => __( 'Mobile only', 'demfilz-advanced-menus' ),
			),
			'mega_width'   => array(
				'full'    => __( 'Full width', 'demfilz-advanced-menus' ),
				'content' => __( 'Menu width', 'demfilz-advanced-menus' ),
				'auto'    => __( 'Fit content', 'demfilz-advanced-menus' ),
			),
			'col_type'     => array(
				'links'      => __( 'Links (the child items)', 'demfilz-advanced-menus' ),
				'content'    => __( 'Custom content', 'demfilz-advanced-menus' ),
				'products'   => __( 'Products (WooCommerce)', 'demfilz-advanced-menus' ),
				'categories' => __( 'Product categories (WooCommerce)', 'demfilz-advanced-menus' ),
				'posts'      => __( 'Recent posts', 'demfilz-advanced-menus' ),
				'image'      => __( 'Image', 'demfilz-advanced-menus' ),
				'pattern'    => __( 'Synced pattern', 'demfilz-advanced-menus' ),
			),
			'col_source'   => array(
				'recent'   => __( 'Most recent', 'demfilz-advanced-menus' ),
				'featured' => __( 'Featured products', 'demfilz-advanced-menus' ),
				'sale'     => __( 'On sale', 'demfilz-advanced-menus' ),
				'best'     => __( 'Best selling', 'demfilz-advanced-menus' ),
				'category' => __( 'From a category', 'demfilz-advanced-menus' ),
			),
		);
	}

	/**
	 * Options for one item, merged over the defaults.
	 *
	 * @param int $item_id Menu item post id.
	 * @return array
	 */
	public static function get( $item_id ) {
		$item_id = (int) $item_id;
		if ( ! isset( self::$cache[ $item_id ] ) ) {
			$saved                   = get_post_meta( $item_id, self::META_KEY, true );
			self::$cache[ $item_id ] = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache[ $item_id ];
	}

	/**
	 * Store options, or delete the meta when everything is default.
	 *
	 * @param int   $item_id Menu item post id.
	 * @param array $clean   Sanitised options.
	 * @return void
	 */
	public static function save( $item_id, array $clean ) {
		$item_id = (int) $item_id;
		unset( self::$cache[ $item_id ] );

		if ( self::is_default( $clean ) ) {
			delete_post_meta( $item_id, self::META_KEY );
			return;
		}

		// Keep only the values that differ from the defaults.
		$diff = array();
		foreach ( self::defaults() as $key => $default ) {
			if ( $clean[ $key ] !== $default ) {
				$diff[ $key ] = $clean[ $key ];
			}
		}
		update_post_meta( $item_id, self::META_KEY, $diff );
	}

	/**
	 * Whether every field is at its default.
	 *
	 * @param array $clean Sanitised options.
	 * @return bool
	 */
	public static function is_default( array $clean ) {
		foreach ( self::defaults() as $key => $default ) {
			if ( array_key_exists( $key, $clean ) && $clean[ $key ] !== $default ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Sanitise raw field values from the menu editor.
	 *
	 * @param array $raw Raw values, already unslashed.
	 * @return array Complete options array.
	 */
	public static function sanitize( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = self::defaults();

		foreach ( self::choices() as $key => $allowed ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$value = sanitize_key( (string) $raw[ $key ] );
				if ( in_array( $value, $allowed, true ) ) {
					$clean[ $key ] = $value;
				}
			}
		}

		foreach ( array( 'desc_show', 'no_link', 'mega', 'col_hide_title' ) as $key ) {
			$clean[ $key ] = ! empty( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && '0' !== (string) $raw[ $key ];
		}
		$clean['cart_dropdown'] = ! isset( $raw['cart_dropdown'] ) || ( ! empty( $raw['cart_dropdown'] ) && is_scalar( $raw['cart_dropdown'] ) && '0' !== (string) $raw['cart_dropdown'] );

		if ( isset( $raw['icon'] ) && is_scalar( $raw['icon'] ) ) {
			$icon          = sanitize_key( (string) $raw['icon'] );
			$clean['icon'] = DADM_Icons::exists( $icon ) ? $icon : '';
		}
		foreach ( array( 'icon_image', 'col_image', 'col_term', 'col_pattern' ) as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				$clean[ $key ] = absint( $raw[ $key ] );
			}
		}

		if ( isset( $raw['badge'] ) && is_scalar( $raw['badge'] ) ) {
			$clean['badge'] = mb_substr( sanitize_text_field( (string) $raw['badge'] ), 0, 24 );
		}
		foreach ( array( 'badge_bg', 'badge_color' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && 'custom' === $clean['badge_style'] ) {
				$color         = sanitize_hex_color( (string) $raw[ $key ] );
				$clean[ $key ] = $color ? $color : '';
			}
		}

		if ( isset( $raw['content'] ) && is_scalar( $raw['content'] ) ) {
			// Forms, embeds and inline SVG are kept only for authors WordPress trusts with unfiltered HTML.
			$clean['content'] = DADM_Special::kses( (string) $raw['content'], current_user_can( 'unfiltered_html' ) );
		}

		if ( isset( $raw['vis_roles'] ) ) {
			// Role keys are kept even when the role is not registered right now (a deactivated membership
			// plugin), so a rule never silently widens to every logged in user; the panel shows them as missing.
			$roles = array();
			foreach ( (array) $raw['vis_roles'] as $role ) {
				if ( is_scalar( $role ) ) {
					$role = sanitize_key( (string) $role );
					if ( '' !== $role && ! in_array( $role, $roles, true ) ) {
						$roles[] = $role;
					}
				}
			}
			$clean['vis_roles'] = array_slice( $roles, 0, 50 );
		}

		foreach ( array( 'vis_from', 'vis_to' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$clean[ $key ] = self::sanitize_datetime( (string) $raw[ $key ] );
			}
		}

		if ( isset( $raw['mega_cols'] ) ) {
			$clean['mega_cols'] = max( 0, min( 6, (int) $raw['mega_cols'] ) );
		}
		if ( isset( $raw['col_span'] ) ) {
			$clean['col_span'] = max( 1, min( 4, (int) $raw['col_span'] ) );
		}
		if ( isset( $raw['col_count'] ) ) {
			$clean['col_count'] = max( 1, min( 12, (int) $raw['col_count'] ) );
		}

		return $clean;
	}

	/**
	 * Accept a datetime-local value and store it as "Y-m-d H:i".
	 *
	 * @param string $value Raw value.
	 * @return string Normalised value or empty.
	 */
	public static function sanitize_datetime( $value ) {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$value = str_replace( 'T', ' ', $value );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $value ) ) {
			return '';
		}
		$dt = date_create_immutable( $value, wp_timezone() );
		return $dt ? $dt->format( 'Y-m-d H:i' ) : '';
	}

	/**
	 * Evaluate the visibility rules for the current visitor.
	 *
	 * @param array  $meta Item options.
	 * @param object $item Menu item object (for the filter).
	 * @return bool
	 */
	public static function is_visible( array $meta, $item = null ) {
		$visible   = true;
		$logged_in = is_user_logged_in();

		if ( 'in' === $meta['vis_login'] ) {
			if ( ! $logged_in ) {
				$visible = false;
			} elseif ( ! empty( $meta['vis_roles'] ) ) {
				$user    = wp_get_current_user();
				$visible = (bool) array_intersect( (array) $user->roles, $meta['vis_roles'] );
			}
		} elseif ( 'out' === $meta['vis_login'] && $logged_in ) {
			$visible = false;
		}

		if ( $visible && ( '' !== $meta['vis_from'] || '' !== $meta['vis_to'] ) ) {
			$now = current_datetime();
			if ( '' !== $meta['vis_from'] ) {
				$from = date_create_immutable( $meta['vis_from'], wp_timezone() );
				if ( $from && $now < $from ) {
					$visible = false;
				}
			}
			if ( $visible && '' !== $meta['vis_to'] ) {
				$to = date_create_immutable( $meta['vis_to'], wp_timezone() );
				if ( $to && $now > $to ) {
					$visible = false;
				}
			}
		}

		/**
		 * Override whether a menu item is shown to the current visitor.
		 *
		 * @param bool   $visible Computed visibility.
		 * @param array  $meta    Item options.
		 * @param object $item    Menu item.
		 */
		return (bool) apply_filters( 'dadm_item_visible', $visible, $meta, $item );
	}

	/**
	 * Short human summary of an item's options for the collapsed editor panel.
	 *
	 * @param array $meta Item options.
	 * @return string
	 */
	public static function summary( array $meta ) {
		$bits = array();
		if ( '' !== $meta['icon'] || $meta['icon_image'] ) {
			$bits[] = __( 'Icon', 'demfilz-advanced-menus' );
		}
		if ( '' !== $meta['badge'] ) {
			/* translators: %s: badge text */
			$bits[] = sprintf( __( 'Badge "%s"', 'demfilz-advanced-menus' ), $meta['badge'] );
		}
		if ( 'default' !== $meta['type'] ) {
			$labels = self::labels();
			$bits[] = isset( $labels['type'][ $meta['type'] ] ) ? $labels['type'][ $meta['type'] ] : $meta['type'];
		}
		if ( $meta['mega'] ) {
			$bits[] = __( 'Mega menu', 'demfilz-advanced-menus' );
		}
		if ( 'links' !== $meta['col_type'] ) {
			$labels = self::labels();
			$bits[] = isset( $labels['col_type'][ $meta['col_type'] ] ) ? $labels['col_type'][ $meta['col_type'] ] : $meta['col_type'];
		}
		if ( 'all' !== $meta['vis_login'] || 'all' !== $meta['vis_device'] || '' !== $meta['vis_from'] || '' !== $meta['vis_to'] ) {
			$bits[] = __( 'Visibility rules', 'demfilz-advanced-menus' );
		}
		if ( 'none' !== $meta['highlight'] ) {
			$bits[] = __( 'Highlighted', 'demfilz-advanced-menus' );
		}
		return $bits ? implode( ' / ', $bits ) : __( 'No options set', 'demfilz-advanced-menus' );
	}
}
