<?php
/**
 * Customizer section with live preview of the menu styling.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the "Advanced Menus" section, its settings and the preview script.
 */
class DADM_Customizer {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'customize_register', array( $this, 'customize_register' ) );
		add_action( 'customize_preview_init', array( $this, 'preview_script' ) );
	}

	/**
	 * Field definitions: key => array( label, type, extra ).
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'accent'       => array( __( 'Accent colour (badges, highlights, active)', 'demfilz-advanced-menus' ), 'color' ),
			'accent_text'  => array( __( 'Text on accent colour', 'demfilz-advanced-menus' ), 'color' ),
			'panel_bg'     => array( __( 'Panel background', 'demfilz-advanced-menus' ), 'color' ),
			'panel_text'   => array( __( 'Panel text', 'demfilz-advanced-menus' ), 'color' ),
			'panel_muted'  => array( __( 'Panel muted text (descriptions, dates)', 'demfilz-advanced-menus' ), 'color' ),
			'panel_hover'  => array( __( 'Panel link hover background', 'demfilz-advanced-menus' ), 'color' ),
			'drawer_bg'    => array( __( 'Drawer and dark panel background', 'demfilz-advanced-menus' ), 'color' ),
			'drawer_text'  => array( __( 'Drawer and dark panel text', 'demfilz-advanced-menus' ), 'color' ),
			'scheme'       => array(
				__( 'Panel colour scheme', 'demfilz-advanced-menus' ),
				'select',
				array(
					'light' => __( 'Light', 'demfilz-advanced-menus' ),
					'dark'  => __( 'Dark', 'demfilz-advanced-menus' ),
					'auto'  => __( 'Auto: match the visitor\'s system setting', 'demfilz-advanced-menus' ),
				),
			),
			'radius'       => array( __( 'Panel corner radius (px)', 'demfilz-advanced-menus' ), 'range', array( 0, 40, 1 ) ),
			'shadow'       => array(
				__( 'Panel shadow', 'demfilz-advanced-menus' ),
				'select',
				array(
					'none'   => __( 'None', 'demfilz-advanced-menus' ),
					'soft'   => __( 'Soft', 'demfilz-advanced-menus' ),
					'strong' => __( 'Strong', 'demfilz-advanced-menus' ),
				),
			),
			'font_size'    => array( __( 'Panel font size (px)', 'demfilz-advanced-menus' ), 'range', array( 10, 24, 1 ) ),
			'badge_radius' => array( __( 'Badge corner radius (px)', 'demfilz-advanced-menus' ), 'range', array( 0, 999, 1 ) ),
		);
	}

	/**
	 * Add the section, settings and controls.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 * @return void
	 */
	public function customize_register( $wp_customize ) {
		$wp_customize->add_section(
			'dadm_style',
			array(
				'title'       => __( 'Advanced Menus', 'demfilz-advanced-menus' ),
				'priority'    => 160,
				'description' => __( 'Colours and shape of the menu panels, badges and drawer. Changes preview instantly.', 'demfilz-advanced-menus' ),
			)
		);

		$defaults = DADM_Settings::style_defaults();

		foreach ( self::fields() as $key => $field ) {
			$type  = $field[1];
			$extra = isset( $field[2] ) ? $field[2] : array();

			if ( 'color' === $type ) {
				$sanitize = 'sanitize_hex_color';
			} elseif ( 'select' === $type ) {
				$allowed  = array_keys( $extra );
				$sanitize = function ( $value ) use ( $allowed, $defaults, $key ) {
					$value = sanitize_key( (string) $value );
					return in_array( $value, $allowed, true ) ? $value : $defaults[ $key ];
				};
			} else {
				$sanitize = function ( $value ) use ( $extra ) {
					return max( (int) $extra[0], min( (int) $extra[1], (int) $value ) );
				};
			}

			$wp_customize->add_setting(
				'dadm_style[' . $key . ']',
				array(
					'type'              => 'option',
					'default'           => $defaults[ $key ],
					'transport'         => 'postMessage',
					'capability'        => 'edit_theme_options',
					'sanitize_callback' => $sanitize,
				)
			);

			if ( 'color' === $type ) {
				$wp_customize->add_control(
					new WP_Customize_Color_Control(
						$wp_customize,
						'dadm_style_' . $key,
						array(
							'label'    => $field[0],
							'section'  => 'dadm_style',
							'settings' => 'dadm_style[' . $key . ']',
						)
					)
				);
			} elseif ( 'select' === $type ) {
				$wp_customize->add_control(
					'dadm_style_' . $key,
					array(
						'label'    => $field[0],
						'section'  => 'dadm_style',
						'settings' => 'dadm_style[' . $key . ']',
						'type'     => 'select',
						'choices'  => $extra,
					)
				);
			} else {
				$wp_customize->add_control(
					'dadm_style_' . $key,
					array(
						'label'       => $field[0],
						'section'     => 'dadm_style',
						'settings'    => 'dadm_style[' . $key . ']',
						'type'        => 'number',
						'input_attrs' => array(
							'min'  => $extra[0],
							'max'  => $extra[1],
							'step' => $extra[2],
						),
					)
				);
			}
		}
	}

	/**
	 * Preview script that updates the CSS variables without a reload.
	 *
	 * @return void
	 */
	public function preview_script() {
		wp_enqueue_script( 'dadm-customizer-preview', DADM_URL . 'public/js/customizer-preview.js', array( 'customize-preview' ), DADM_VERSION, true );
	}
}
