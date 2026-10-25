<?php
/**
 * Per item fields in Appearance > Menus.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the "Advanced Menus" panel on every menu item.
 */
class DADM_Menu_Editor {

	/**
	 * Cached term lists for the column selects.
	 *
	 * @var array|null
	 */
	private static $terms = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'fields' ), 10, 1 );
		add_action( 'wp_update_nav_menu_item', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_footer-nav-menus.php', array( $this, 'picker' ) );
	}

	/**
	 * Product categories and post categories for the column selects.
	 *
	 * @return array
	 */
	public static function terms() {
		if ( null === self::$terms ) {
			self::$terms = array(
				'product_cat' => array(),
				'category'    => array(),
			);
			foreach ( array_keys( self::$terms ) as $taxonomy ) {
				if ( ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}
				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
						'number'     => 300,
						'orderby'    => 'name',
					)
				);
				if ( ! is_wp_error( $terms ) ) {
					self::$terms[ $taxonomy ] = $terms;
				}
			}
		}
		return self::$terms;
	}

	/**
	 * Published synced patterns for the pattern column select.
	 *
	 * @return WP_Post[]
	 */
	public static function patterns() {
		if ( ! post_type_exists( 'wp_block' ) ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'     => 'wp_block',
				'post_status'   => 'publish',
				'numberposts'   => 100,
				'orderby'       => 'title',
				'order'         => 'ASC',
				'no_found_rows' => true,
			)
		);
		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Print the fields for one item.
	 *
	 * @param int $item_id Menu item id.
	 * @return void
	 */
	public function fields( $item_id ) {
		$item_id = (int) $item_id;
		$meta    = DADM_Item_Meta::get( $item_id );
		$labels  = DADM_Item_Meta::labels();
		$roles   = wp_roles()->roles;
		$woo     = DADM_Woo::active();
		$name    = 'dadm[' . $item_id . ']';
		$id      = 'dadm-' . $item_id;

		require DADM_PATH . 'admin/views/item-fields.php';
	}

	/**
	 * Save the fields for one item.
	 *
	 * @param int $menu_id Menu id.
	 * @param int $item_id Menu item id.
	 * @return void
	 */
	public function save( $menu_id, $item_id ) {
		// The fields are posted with the core menu form, so verify the core nonce that form carries.
		if ( ! isset( $_POST['update-nav-menu-nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$item_id = (int) $item_id;
		if ( ! isset( $_POST['dadm'][ $item_id ] ) || ! is_array( $_POST['dadm'][ $item_id ] ) ) {
			return;
		}
		// Sanitising happens field by field in DADM_Item_Meta::sanitize().
		$raw = wp_unslash( $_POST['dadm'][ $item_id ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		DADM_Item_Meta::save( $item_id, DADM_Item_Meta::sanitize( $raw ) );
	}

	/**
	 * Editor assets on the menus screen only.
	 *
	 * @param string $hook Current screen hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'dadm-menu-editor', DADM_URL . 'admin/css/menu-editor.css', array(), DADM_VERSION );
		wp_enqueue_script( 'dadm-menu-editor', DADM_URL . 'admin/js/menu-editor.js', array( 'media-editor' ), DADM_VERSION, true );

		$icons = array();
		foreach ( DADM_Icons::defs() as $key => $def ) {
			$icons[ $key ] = array(
				'group' => $def[0],
				'svg'   => DADM_Icons::svg( $key ),
				'label' => ucwords( str_replace( '-', ' ', $key ) ),
			);
		}

		wp_localize_script(
			'dadm-menu-editor',
			'dadmEditor',
			array(
				'icons'  => $icons,
				'groups' => DADM_Icons::groups(),
				'i18n'   => array(
					'chooseImage' => __( 'Choose an icon image', 'demfilz-advanced-menus' ),
					'useImage'    => __( 'Use this image', 'demfilz-advanced-menus' ),
					'none'        => __( 'None', 'demfilz-advanced-menus' ),
					'icon'        => __( 'Icon', 'demfilz-advanced-menus' ),
					'badge'       => __( 'Badge', 'demfilz-advanced-menus' ),
					'mega'        => __( 'Mega menu', 'demfilz-advanced-menus' ),
					'visibility'  => __( 'Visibility rules', 'demfilz-advanced-menus' ),
					'highlight'   => __( 'Highlighted', 'demfilz-advanced-menus' ),
					'noOptions'   => __( 'No options set', 'demfilz-advanced-menus' ),
					'noIcons'     => __( 'No icons match.', 'demfilz-advanced-menus' ),
					'chooseTerm'  => __( 'Choose', 'demfilz-advanced-menus' ),
				),
			)
		);
	}

	/**
	 * Icon picker dialog, printed once per screen.
	 *
	 * @return void
	 */
	public function picker() {
		$groups   = DADM_Icons::groups();
		$terms    = self::terms();
		$patterns = self::patterns();
		$keywords = DADM_Icons::keywords();
		?>
		<template id="dadm-tpl-product_cat">
			<?php foreach ( $terms['product_cat'] as $term ) : ?>
				<option value="<?php echo esc_attr( (string) $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</template>
		<template id="dadm-tpl-category">
			<?php foreach ( $terms['category'] as $term ) : ?>
				<option value="<?php echo esc_attr( (string) $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</template>
		<template id="dadm-tpl-wp_block">
			<?php foreach ( $patterns as $pattern ) : ?>
				<option value="<?php echo esc_attr( (string) $pattern->ID ); ?>"><?php echo esc_html( get_the_title( $pattern ) ); ?></option>
			<?php endforeach; ?>
		</template>
		<div class="dadm-picker" id="dadm-icon-picker" role="dialog" aria-modal="true" aria-labelledby="dadm-picker-title" hidden>
			<div class="dadm-picker-backdrop"></div>
			<div class="dadm-picker-panel">
				<div class="dadm-picker-head">
					<h2 id="dadm-picker-title"><?php esc_html_e( 'Choose an icon', 'demfilz-advanced-menus' ); ?></h2>
					<button type="button" class="dadm-picker-close" aria-label="<?php esc_attr_e( 'Close', 'demfilz-advanced-menus' ); ?>"><?php echo DADM_Icons::svg( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source with wp_kses(). ?></button>
				</div>
				<div class="dadm-picker-tools">
					<label class="screen-reader-text" for="dadm-picker-search"><?php esc_html_e( 'Search icons', 'demfilz-advanced-menus' ); ?></label>
					<input type="search" id="dadm-picker-search" placeholder="<?php esc_attr_e( 'Search icons', 'demfilz-advanced-menus' ); ?>" autocomplete="off" />
					<div class="dadm-picker-groups" role="group" aria-label="<?php esc_attr_e( 'Icon groups', 'demfilz-advanced-menus' ); ?>">
						<button type="button" class="button is-active" data-group=""><?php esc_html_e( 'All', 'demfilz-advanced-menus' ); ?></button>
						<?php foreach ( $groups as $key => $label ) : ?>
							<button type="button" class="button" data-group="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="dadm-picker-grid" role="listbox" aria-label="<?php esc_attr_e( 'Icons', 'demfilz-advanced-menus' ); ?>">
					<?php foreach ( DADM_Icons::defs() as $key => $def ) : ?>
						<button type="button" class="dadm-picker-icon" role="option" aria-selected="false" data-icon="<?php echo esc_attr( $key ); ?>" data-group="<?php echo esc_attr( $def[0] ); ?>" data-keywords="<?php echo esc_attr( isset( $keywords[ $key ] ) ? $keywords[ $key ] : '' ); ?>" title="<?php echo esc_attr( ucwords( str_replace( '-', ' ', $key ) ) ); ?>">
							<?php echo DADM_Icons::svg( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source with wp_kses(). ?>
							<span><?php echo esc_html( ucwords( str_replace( '-', ' ', $key ) ) ); ?></span>
						</button>
					<?php endforeach; ?>
					<p class="dadm-picker-empty" hidden><?php esc_html_e( 'No icons match.', 'demfilz-advanced-menus' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}
}
