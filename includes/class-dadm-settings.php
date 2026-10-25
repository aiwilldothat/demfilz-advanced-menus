<?php
/**
 * Plugin settings and style options.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defaults, sanitising and storage for the two option arrays.
 */
class DADM_Settings {

	const OPTION       = 'dadm_settings';
	const STYLE_OPTION = 'dadm_style';

	/**
	 * Request cache of the merged settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Request cache of the merged style.
	 *
	 * @var array|null
	 */
	private static $style_cache = null;

	/**
	 * Behaviour defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enhance_mode'                 => 'all',
			'enhance_locations'            => array(),
			'depth_override'               => true,
			'toggles'                      => 'auto',
			'breakpoint'                   => 992,
			'open_on'                      => 'hover',
			'hover_delay'                  => 150,
			'animation'                    => 'fade',
			'arrows'                       => true,
			'search_live'                  => true,
			'search_post_types'            => array( 'post', 'page', 'product' ),
			'search_min'                   => 2,
			'search_max'                   => 6,
			'offcanvas_enable'             => false,
			'offcanvas_menu'               => 0,
			'offcanvas_side'               => 'right',
			'offcanvas_width'              => 320,
			'offcanvas_button'             => 'floating',
			'offcanvas_button_pos'         => 'bottom-right',
			'offcanvas_trigger'            => '',
			'offcanvas_button_label'       => '',
			'offcanvas_button_mobile_only' => true,
			'offcanvas_logo'               => true,
			'offcanvas_search'             => true,
			'offcanvas_account'            => true,
			'offcanvas_cart'               => true,
			'sticky_enable'                => false,
			'sticky_selector'              => '',
			'sticky_offset'                => 0,
			'sticky_shrink'                => true,
			'sticky_mobile'                => false,
			'cache_minutes'                => 15,
			'keep_data'                    => false,
		);
	}

	/**
	 * Styling defaults (edited in the Customizer).
	 *
	 * @return array
	 */
	public static function style_defaults() {
		return array(
			'accent'       => '#4338ca',
			'accent_text'  => '#ffffff',
			'panel_bg'     => '#ffffff',
			'panel_text'   => '#1f2937',
			'panel_muted'  => '#6b7280',
			'panel_hover'  => '#f3f4f6',
			'radius'       => 12,
			'shadow'       => 'soft',
			'font_size'    => 15,
			'badge_radius' => 999,
			'drawer_bg'    => '#111827',
			'drawer_text'  => '#f9fafb',
			'scheme'       => 'light',
		);
	}

	/**
	 * Merged settings.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $fallback Value when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Persist settings and reset the cache.
	 *
	 * @param array $settings Sanitised settings.
	 * @return void
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, $settings );
		self::$cache = null;
	}

	/**
	 * Merged style values.
	 *
	 * @return array
	 */
	public static function style() {
		if ( null === self::$style_cache ) {
			$saved             = get_option( self::STYLE_OPTION, array() );
			self::$style_cache = array_merge( self::style_defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$style_cache;
	}

	/**
	 * Persist style values and reset the cache.
	 *
	 * @param array $style Sanitised style.
	 * @return void
	 */
	public static function save_style( array $style ) {
		update_option( self::STYLE_OPTION, $style );
		self::$style_cache = null;
	}

	/**
	 * Allowed values for the select style settings.
	 *
	 * @return array Key => allowed values.
	 */
	public static function choices() {
		return array(
			'enhance_mode'         => array( 'all', 'selected', 'none' ),
			'toggles'              => array( 'auto', 'always', 'never' ),
			'open_on'              => array( 'hover', 'click' ),
			'animation'            => array( 'fade', 'slide', 'none' ),
			'offcanvas_side'       => array( 'left', 'right' ),
			'offcanvas_button'     => array( 'floating', 'none' ),
			'offcanvas_button_pos' => array( 'top-right', 'top-left', 'bottom-right', 'bottom-left' ),
		);
	}

	/**
	 * Sanitise a raw settings array (from a form or an import).
	 *
	 * @param array $raw     Raw values.
	 * @param array $current Values to fall back to.
	 * @param bool  $partial Keep current booleans the raw array does not mention (imports); forms send every field.
	 * @return array
	 */
	public static function sanitize( $raw, $current = array(), $partial = false ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$current = array_merge( self::defaults(), is_array( $current ) ? $current : array() );
		$clean   = $current;
		$choices = self::choices();

		foreach ( $choices as $key => $allowed ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$value         = sanitize_key( (string) $raw[ $key ] );
				$clean[ $key ] = in_array( $value, $allowed, true ) ? $value : $current[ $key ];
			}
		}

		$bools = array(
			'depth_override',
			'arrows',
			'search_live',
			'offcanvas_enable',
			'offcanvas_button_mobile_only',
			'offcanvas_logo',
			'offcanvas_search',
			'offcanvas_account',
			'offcanvas_cart',
			'sticky_enable',
			'sticky_shrink',
			'sticky_mobile',
			'keep_data',
		);
		foreach ( $bools as $key ) {
			if ( $partial && ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			$clean[ $key ] = ! empty( $raw[ $key ] ) && ( ! is_scalar( $raw[ $key ] ) || '0' !== (string) $raw[ $key ] );
		}

		$ints = array(
			'breakpoint'      => array( 480, 1600 ),
			'hover_delay'     => array( 0, 1000 ),
			'search_min'      => array( 1, 6 ),
			'search_max'      => array( 1, 12 ),
			'offcanvas_width' => array( 240, 600 ),
			'sticky_offset'   => array( 0, 400 ),
			'cache_minutes'   => array( 0, 1440 ),
			'offcanvas_menu'  => array( 0, PHP_INT_MAX ),
		);
		foreach ( $ints as $key => $range ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && '' !== $raw[ $key ] ) {
				$value         = (int) $raw[ $key ];
				$clean[ $key ] = max( $range[0], min( $range[1], $value ) );
			}
		}

		if ( isset( $raw['enhance_locations'] ) ) {
			$clean['enhance_locations'] = array_values( array_filter( array_map( 'sanitize_key', (array) $raw['enhance_locations'] ) ) );
		}

		if ( isset( $raw['search_post_types'] ) ) {
			$clean['search_post_types'] = array_values( array_filter( array_map( 'sanitize_key', (array) $raw['search_post_types'] ) ) );
		}

		if ( isset( $raw['offcanvas_button_label'] ) && is_scalar( $raw['offcanvas_button_label'] ) ) {
			$clean['offcanvas_button_label'] = mb_substr( sanitize_text_field( (string) $raw['offcanvas_button_label'] ), 0, 40 );
		}

		if ( isset( $raw['sticky_selector'] ) && is_scalar( $raw['sticky_selector'] ) ) {
			$clean['sticky_selector'] = self::sanitize_selector( (string) $raw['sticky_selector'] );
		}
		if ( isset( $raw['offcanvas_trigger'] ) && is_scalar( $raw['offcanvas_trigger'] ) ) {
			$clean['offcanvas_trigger'] = self::sanitize_selector( (string) $raw['offcanvas_trigger'] );
		}

		return $clean;
	}

	/**
	 * Keep a CSS selector to a safe character set.
	 *
	 * @param string $selector Raw selector.
	 * @return string
	 */
	public static function sanitize_selector( $selector ) {
		$selector = trim( wp_strip_all_tags( $selector ) );
		$selector = preg_replace( '/[^A-Za-z0-9_\-#.\[\]="\':,\s>+~*()]/', '', $selector );
		return mb_substr( (string) $selector, 0, 200 );
	}

	/**
	 * Sanitise the style array.
	 *
	 * @param array $raw     Raw values.
	 * @param array $current Values to fall back to.
	 * @return array
	 */
	public static function sanitize_style( $raw, $current = array() ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$current = array_merge( self::style_defaults(), is_array( $current ) ? $current : array() );
		$clean   = $current;

		foreach ( array( 'accent', 'accent_text', 'panel_bg', 'panel_text', 'panel_muted', 'panel_hover', 'drawer_bg', 'drawer_text' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$color         = sanitize_hex_color( (string) $raw[ $key ] );
				$clean[ $key ] = $color ? $color : $current[ $key ];
			}
		}

		foreach ( array(
			'radius'       => 40,
			'font_size'    => 24,
			'badge_radius' => 999,
		) as $key => $max ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && '' !== $raw[ $key ] ) {
				$clean[ $key ] = max( 0, min( $max, (int) $raw[ $key ] ) );
			}
		}
		if ( isset( $raw['font_size'] ) ) {
			$clean['font_size'] = max( 10, $clean['font_size'] );
		}

		if ( isset( $raw['shadow'] ) && is_scalar( $raw['shadow'] ) ) {
			$shadow          = sanitize_key( (string) $raw['shadow'] );
			$clean['shadow'] = in_array( $shadow, array( 'none', 'soft', 'strong' ), true ) ? $shadow : $current['shadow'];
		}
		if ( isset( $raw['scheme'] ) && is_scalar( $raw['scheme'] ) ) {
			$scheme          = sanitize_key( (string) $raw['scheme'] );
			$clean['scheme'] = in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : $current['scheme'];
		}

		return $clean;
	}

	/**
	 * A stored colour re-validated at output, falling back to the default.
	 *
	 * @param array  $style Style values.
	 * @param string $key   Colour key.
	 * @return string Hex colour.
	 */
	private static function hex( array $style, $key ) {
		$color = isset( $style[ $key ] ) && is_scalar( $style[ $key ] ) ? sanitize_hex_color( (string) $style[ $key ] ) : '';
		if ( ! $color ) {
			$defaults = self::style_defaults();
			$color    = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '#000000';
		}
		return $color;
	}

	/**
	 * CSS custom properties for the style values.
	 *
	 * @return string CSS text.
	 */
	public static function style_css() {
		$s       = self::style();
		$shadows = array(
			'none'   => 'none',
			'soft'   => '0 12px 32px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.08)',
			'strong' => '0 24px 60px rgba(15, 23, 42, 0.28), 0 4px 12px rgba(15, 23, 42, 0.14)',
		);
		$shadow  = isset( $shadows[ $s['shadow'] ] ) ? $shadows[ $s['shadow'] ] : $shadows['soft'];

		$vars = array(
			'--dadm-accent'       => self::hex( $s, 'accent' ),
			'--dadm-accent-text'  => self::hex( $s, 'accent_text' ),
			'--dadm-panel-bg'     => self::hex( $s, 'panel_bg' ),
			'--dadm-panel-text'   => self::hex( $s, 'panel_text' ),
			'--dadm-panel-muted'  => self::hex( $s, 'panel_muted' ),
			'--dadm-panel-hover'  => self::hex( $s, 'panel_hover' ),
			'--dadm-radius'       => (int) $s['radius'] . 'px',
			'--dadm-shadow'       => $shadow,
			'--dadm-font-size'    => (int) $s['font_size'] . 'px',
			'--dadm-badge-radius' => (int) $s['badge_radius'] . 'px',
			'--dadm-drawer-bg'    => self::hex( $s, 'drawer_bg' ),
			'--dadm-drawer-text'  => self::hex( $s, 'drawer_text' ),
			'--dadm-hover-delay'  => (int) self::get( 'hover_delay' ) . 'ms',
			'--dadm-drawer-width' => (int) self::get( 'offcanvas_width' ) . 'px',
		);

		$css = ':root{';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}
		$css .= '}';

		// Dark panels reuse the drawer colours through the variables, so the Customizer preview follows live edits.
		$dark  = 'body.dadm-scheme-dark{--dadm-panel-bg:var(--dadm-drawer-bg);--dadm-panel-text:var(--dadm-drawer-text);--dadm-panel-muted:#9ca3af;--dadm-panel-hover:rgba(255,255,255,0.08);}';
		$dark .= '@media (prefers-color-scheme: dark){body.dadm-scheme-auto{--dadm-panel-bg:var(--dadm-drawer-bg);--dadm-panel-text:var(--dadm-drawer-text);--dadm-panel-muted:#9ca3af;--dadm-panel-hover:rgba(255,255,255,0.08);}}';

		return $css . $dark;
	}
}
