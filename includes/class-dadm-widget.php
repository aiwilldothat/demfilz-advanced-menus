<?php
/**
 * Legacy widget for sidebars and footers.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Advanced Menu" widget.
 */
class DADM_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'dadm_menu',
			__( 'Advanced Menu', 'demfilz-advanced-menus' ),
			array(
				'description'                 => __( 'A menu with icons, badges, visibility rules and mega columns.', 'demfilz-advanced-menus' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * Hook the registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'widgets_init',
			function () {
				register_widget( 'DADM_Widget' );
			}
		);
	}

	/**
	 * Output the widget.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Widget instance.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args(
			(array) $instance,
			array(
				'title'  => '',
				'menu'   => 0,
				'layout' => 'vertical',
			)
		);
		$title    = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
		$html     = DADM_Shortcode::render_menu(
			array(
				'id'     => (int) $instance['menu'],
				'layout' => 'horizontal' === $instance['layout'] ? 'horizontal' : 'vertical',
				'label'  => $title,
			)
		);
		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from the theme.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from the theme.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source in render_menu().
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sidebar markup from the theme.
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Widget instance.
	 * @return void
	 */
	public function form( $instance ) {
		$instance = wp_parse_args(
			(array) $instance,
			array(
				'title'  => '',
				'menu'   => 0,
				'layout' => 'vertical',
			)
		);
		$menus    = wp_get_nav_menus();
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'demfilz-advanced-menus' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>"><?php esc_html_e( 'Menu:', 'demfilz-advanced-menus' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'menu' ) ); ?>">
				<option value="0"><?php esc_html_e( 'Select a menu', 'demfilz-advanced-menus' ); ?></option>
				<?php foreach ( $menus as $menu ) : ?>
					<option value="<?php echo esc_attr( (string) $menu->term_id ); ?>" <?php selected( (int) $instance['menu'], (int) $menu->term_id ); ?>><?php echo esc_html( $menu->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>"><?php esc_html_e( 'Layout:', 'demfilz-advanced-menus' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
				<option value="vertical" <?php selected( $instance['layout'], 'vertical' ); ?>><?php esc_html_e( 'Vertical', 'demfilz-advanced-menus' ); ?></option>
				<option value="horizontal" <?php selected( $instance['layout'], 'horizontal' ); ?>><?php esc_html_e( 'Horizontal', 'demfilz-advanced-menus' ); ?></option>
			</select>
		</p>
		<?php
	}

	/**
	 * Sanitise the settings.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Old values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'  => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'menu'   => isset( $new_instance['menu'] ) ? absint( $new_instance['menu'] ) : 0,
			'layout' => isset( $new_instance['layout'] ) && 'horizontal' === $new_instance['layout'] ? 'horizontal' : 'vertical',
		);
	}
}

DADM_Widget::init();
