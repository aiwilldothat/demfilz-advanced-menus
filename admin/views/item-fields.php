<?php
/**
 * Fields for one menu item. Variables come from DADM_Menu_Editor::fields().
 *
 * @package DemfilzAdvancedMenus
 *
 * @var int    $item_id Menu item id.
 * @var array  $meta    Item options.
 * @var array  $labels  Select labels.
 * @var array  $roles   Site roles.
 * @var bool   $woo     WooCommerce active.
 * @var string $name    Input name prefix.
 * @var string $id      Input id prefix.
 */

defined( 'ABSPATH' ) || exit;

$dadm_select = function ( $field, $current, $options, $extra_class = '' ) use ( $name, $id ) {
	$html = '<select name="' . esc_attr( $name . '[' . $field . ']' ) . '" id="' . esc_attr( $id . '-' . $field ) . '" class="dadm-f-' . esc_attr( $field ) . ( '' !== $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '">';
	foreach ( $options as $value => $label ) {
		$html .= '<option value="' . esc_attr( (string) $value ) . '"' . selected( (string) $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $html . '</select>';
};

/*
 * Term and pattern selects start with the chosen option only; the full option
 * lists live in one <template> per list in the footer and are copied in by
 * menu-editor.js when the panel opens. Keeps the Menus screen light.
 */
$dadm_lazy_select = function ( $field_id, $template, $selected, $selected_label, $first_label, $target ) use ( $id ) {
	$html  = '<select id="' . esc_attr( $id . '-' . $field_id ) . '" class="dadm-lazy-select" data-template="' . esc_attr( $template ) . '" data-target="' . esc_attr( $target ) . '">';
	$html .= '<option value="0">' . esc_html( $first_label ) . '</option>';
	if ( $selected > 0 && '' !== $selected_label ) {
		$html .= '<option value="' . esc_attr( (string) $selected ) . '" selected="selected">' . esc_html( $selected_label ) . '</option>';
	}
	return $html . '</select>';
};

$dadm_term_label = function ( $term_id ) {
	if ( $term_id <= 0 ) {
		return '';
	}
	$term = get_term( (int) $term_id );
	return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
};

$dadm_icon_preview = DADM_Icons::for_item( $meta );
$dadm_has_icon     = '' !== $dadm_icon_preview;
$dadm_col_img      = $meta['col_image'] ? wp_get_attachment_image( (int) $meta['col_image'], 'thumbnail', false, array( 'alt' => '' ) ) : '';
$dadm_badge_custom = 'custom' === $meta['badge_style'];
$dadm_term_name    = $dadm_term_label( (int) $meta['col_term'] );
$dadm_pattern_name = $meta['col_pattern'] ? get_the_title( (int) $meta['col_pattern'] ) : '';
$dadm_spans        = array(
	1 => '1',
	2 => '2',
	3 => '3',
	4 => '4',
);
$dadm_type_options = $labels['type'];
$dadm_col_options  = $labels['col_type'];
if ( ! $woo ) {
	/* translators: %s: item or column type label */
	$dadm_needs_woo = __( '%s (needs WooCommerce)', 'demfilz-advanced-menus' );

	$dadm_type_options['cart']      = sprintf( $dadm_needs_woo, $dadm_type_options['cart'] );
	$dadm_col_options['products']   = sprintf( $dadm_needs_woo, $dadm_col_options['products'] );
	$dadm_col_options['categories'] = sprintf( $dadm_needs_woo, $dadm_col_options['categories'] );
}
?>
<div class="dadm-fields" data-dadm-item="<?php echo esc_attr( (string) $item_id ); ?>">
	<div class="dadm-fields-bar">
		<span class="dadm-fields-brand"><?php echo DADM_Icons::svg( 'sparkle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source with wp_kses(). ?> <?php esc_html_e( 'Advanced Menus', 'demfilz-advanced-menus' ); ?></span>
		<span class="dadm-fields-summary"><?php echo esc_html( DADM_Item_Meta::summary( $meta ) ); ?></span>
		<button type="button" class="button-link dadm-fields-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-body"><?php esc_html_e( 'Options', 'demfilz-advanced-menus' ); ?></button>
	</div>
	<div class="dadm-fields-body" id="<?php echo esc_attr( $id ); ?>-body" hidden>
		<div class="dadm-tabs" role="tablist">
			<button type="button" role="tab" class="dadm-tab-btn is-active" aria-selected="true" data-tab="icon"><?php esc_html_e( 'Icon and badge', 'demfilz-advanced-menus' ); ?></button>
			<button type="button" role="tab" class="dadm-tab-btn" aria-selected="false" data-tab="vis"><?php esc_html_e( 'Visibility', 'demfilz-advanced-menus' ); ?></button>
			<button type="button" role="tab" class="dadm-tab-btn" aria-selected="false" data-tab="mega"><?php esc_html_e( 'Mega menu', 'demfilz-advanced-menus' ); ?></button>
			<button type="button" role="tab" class="dadm-tab-btn" aria-selected="false" data-tab="adv"><?php esc_html_e( 'Type and content', 'demfilz-advanced-menus' ); ?></button>
		</div>

		<div class="dadm-tab-panel is-active" data-tab="icon" role="tabpanel">
			<div class="dadm-row dadm-icon-row">
				<span class="dadm-icon-preview<?php echo $dadm_has_icon ? '' : ' is-empty'; ?>" data-none="<?php esc_attr_e( 'None', 'demfilz-advanced-menus' ); ?>"><?php echo $dadm_has_icon ? $dadm_icon_preview : esc_html__( 'None', 'demfilz-advanced-menus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source. ?></span>
				<button type="button" class="button dadm-pick-icon"><?php esc_html_e( 'Choose icon', 'demfilz-advanced-menus' ); ?></button>
				<button type="button" class="button dadm-pick-image"><?php esc_html_e( 'Use an image', 'demfilz-advanced-menus' ); ?></button>
				<button type="button" class="button-link dadm-clear-icon"<?php echo $dadm_has_icon ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'demfilz-advanced-menus' ); ?></button>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[icon]" value="<?php echo esc_attr( $meta['icon'] ); ?>" class="dadm-f-icon" />
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[icon_image]" value="<?php echo esc_attr( (string) $meta['icon_image'] ); ?>" class="dadm-f-icon_image" />
			</div>
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-icon_pos"><?php esc_html_e( 'Icon position', 'demfilz-advanced-menus' ); ?></label>
				<?php echo $dadm_select( 'icon_pos', $meta['icon_pos'], $labels['icon_pos'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
			</p>
			<p class="dadm-row dadm-row-2">
				<label for="<?php echo esc_attr( $id ); ?>-badge"><?php esc_html_e( 'Badge text', 'demfilz-advanced-menus' ); ?>
					<input type="text" id="<?php echo esc_attr( $id ); ?>-badge" name="<?php echo esc_attr( $name ); ?>[badge]" value="<?php echo esc_attr( $meta['badge'] ); ?>" maxlength="24" class="dadm-f-badge" placeholder="<?php esc_attr_e( 'New', 'demfilz-advanced-menus' ); ?>" />
				</label>
				<label for="<?php echo esc_attr( $id ); ?>-badge_style"><?php esc_html_e( 'Badge style', 'demfilz-advanced-menus' ); ?>
					<?php echo $dadm_select( 'badge_style', $meta['badge_style'], $labels['badge_style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
				</label>
			</p>
			<p class="dadm-row dadm-row-2 dadm-badge-custom"<?php echo $dadm_badge_custom ? '' : ' hidden'; ?>>
				<label for="<?php echo esc_attr( $id ); ?>-badge_bg"><?php esc_html_e( 'Badge background', 'demfilz-advanced-menus' ); ?>
					<input type="color" id="<?php echo esc_attr( $id ); ?>-badge_bg" name="<?php echo esc_attr( $name ); ?>[badge_bg]" value="<?php echo esc_attr( '' !== $meta['badge_bg'] ? $meta['badge_bg'] : '#4338ca' ); ?>"<?php echo $dadm_badge_custom ? '' : ' disabled'; ?> />
				</label>
				<label for="<?php echo esc_attr( $id ); ?>-badge_color"><?php esc_html_e( 'Badge text colour', 'demfilz-advanced-menus' ); ?>
					<input type="color" id="<?php echo esc_attr( $id ); ?>-badge_color" name="<?php echo esc_attr( $name ); ?>[badge_color]" value="<?php echo esc_attr( '' !== $meta['badge_color'] ? $meta['badge_color'] : '#ffffff' ); ?>"<?php echo $dadm_badge_custom ? '' : ' disabled'; ?> />
				</label>
			</p>
			<p class="dadm-row">
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[desc_show]" value="1" <?php checked( $meta['desc_show'] ); ?> class="dadm-f-desc_show" /> <?php esc_html_e( 'Show the description under the label', 'demfilz-advanced-menus' ); ?></label>
				<span class="description"><?php esc_html_e( 'The text comes from this item\'s "Description" field above. If you cannot see that field, open Screen Options (top right) and tick Description.', 'demfilz-advanced-menus' ); ?></span>
			</p>
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-highlight"><?php esc_html_e( 'Highlight', 'demfilz-advanced-menus' ); ?></label>
				<?php echo $dadm_select( 'highlight', $meta['highlight'], $labels['highlight'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
			</p>
		</div>

		<div class="dadm-tab-panel" data-tab="vis" role="tabpanel">
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-vis_login"><?php esc_html_e( 'Show to', 'demfilz-advanced-menus' ); ?></label>
				<?php echo $dadm_select( 'vis_login', $meta['vis_login'], $labels['vis_login'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
			</p>
			<div class="dadm-row dadm-roles"<?php echo 'in' === $meta['vis_login'] ? '' : ' hidden'; ?>>
				<span class="dadm-row-label"><?php esc_html_e( 'Only these roles (leave all unticked for any role)', 'demfilz-advanced-menus' ); ?></span>
				<?php foreach ( $roles as $dadm_role_key => $dadm_role ) : ?>
					<label class="dadm-role"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[vis_roles][]" value="<?php echo esc_attr( $dadm_role_key ); ?>" <?php checked( in_array( $dadm_role_key, (array) $meta['vis_roles'], true ) ); ?> /> <?php echo esc_html( translate_user_role( $dadm_role['name'] ) ); ?></label>
				<?php endforeach; ?>
				<?php foreach ( array_diff( (array) $meta['vis_roles'], array_keys( $roles ) ) as $dadm_missing_role ) : ?>
					<label class="dadm-role dadm-role-missing"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[vis_roles][]" value="<?php echo esc_attr( $dadm_missing_role ); ?>" checked="checked" /> <?php echo esc_html( $dadm_missing_role ); ?> <?php esc_html_e( '(role no longer exists)', 'demfilz-advanced-menus' ); ?></label>
				<?php endforeach; ?>
			</div>
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-vis_device"><?php esc_html_e( 'Device', 'demfilz-advanced-menus' ); ?></label>
				<?php echo $dadm_select( 'vis_device', $meta['vis_device'], $labels['vis_device'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
			</p>
			<p class="dadm-row dadm-row-2">
				<label for="<?php echo esc_attr( $id ); ?>-vis_from"><?php esc_html_e( 'Show from', 'demfilz-advanced-menus' ); ?>
					<input type="datetime-local" id="<?php echo esc_attr( $id ); ?>-vis_from" name="<?php echo esc_attr( $name ); ?>[vis_from]" value="<?php echo esc_attr( str_replace( ' ', 'T', $meta['vis_from'] ) ); ?>" />
				</label>
				<label for="<?php echo esc_attr( $id ); ?>-vis_to"><?php esc_html_e( 'Until', 'demfilz-advanced-menus' ); ?>
					<input type="datetime-local" id="<?php echo esc_attr( $id ); ?>-vis_to" name="<?php echo esc_attr( $name ); ?>[vis_to]" value="<?php echo esc_attr( str_replace( ' ', 'T', $meta['vis_to'] ) ); ?>" />
				</label>
			</p>
			<p class="description"><?php esc_html_e( 'Login and date rules remove the item on the server. Device rules hide it with CSS at the breakpoint set under Appearance > Advanced Menus. Dates use the site timezone.', 'demfilz-advanced-menus' ); ?></p>
		</div>

		<div class="dadm-tab-panel" data-tab="mega" role="tabpanel">
			<div class="dadm-mega-fields">
				<p class="dadm-row">
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[mega]" value="1" <?php checked( $meta['mega'] ); ?> class="dadm-f-mega" /> <strong><?php esc_html_e( 'Mega menu: show the child items as columns', 'demfilz-advanced-menus' ); ?></strong></label>
				</p>
				<p class="dadm-row dadm-row-2">
					<label for="<?php echo esc_attr( $id ); ?>-mega_cols"><?php esc_html_e( 'Columns', 'demfilz-advanced-menus' ); ?>
						<?php
						$dadm_cols = array( 0 => __( 'Auto (fits every column and its span)', 'demfilz-advanced-menus' ) );
						for ( $dadm_i = 1; $dadm_i <= 6; $dadm_i++ ) {
							$dadm_cols[ $dadm_i ] = (string) $dadm_i;
						}
						echo $dadm_select( 'mega_cols', $meta['mega_cols'], $dadm_cols ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure.
						?>
					</label>
					<label for="<?php echo esc_attr( $id ); ?>-mega_width"><?php esc_html_e( 'Panel width', 'demfilz-advanced-menus' ); ?>
						<?php echo $dadm_select( 'mega_width', $meta['mega_width'], $labels['mega_width'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</label>
				</p>
				<p class="description"><?php esc_html_e( 'Each child item becomes a column heading; its own children are the column links. To fill a column with products, categories, posts, an image, a pattern or custom content, open the child item and choose a column content type.', 'demfilz-advanced-menus' ); ?></p>
			</div>
			<div class="dadm-col-fields">
				<p class="description"><?php esc_html_e( 'This item is a column when its parent is a mega menu. Otherwise these settings do nothing.', 'demfilz-advanced-menus' ); ?></p>
				<p class="dadm-row dadm-row-2">
					<label for="<?php echo esc_attr( $id ); ?>-col_type"><?php esc_html_e( 'Column content', 'demfilz-advanced-menus' ); ?>
						<?php echo $dadm_select( 'col_type', $meta['col_type'], $dadm_col_options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</label>
					<label for="<?php echo esc_attr( $id ); ?>-col_span"><?php esc_html_e( 'Column span', 'demfilz-advanced-menus' ); ?>
						<?php echo $dadm_select( 'col_span', $meta['col_span'], $dadm_spans ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</label>
				</p>
				<p class="dadm-row">
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[col_hide_title]" value="1" <?php checked( $meta['col_hide_title'] ); ?> /> <?php esc_html_e( 'Hide the column heading', 'demfilz-advanced-menus' ); ?></label>
				</p>
				<div class="dadm-col-sub dadm-col-sub-products"<?php echo 'products' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<p class="dadm-row dadm-row-2">
						<label for="<?php echo esc_attr( $id ); ?>-col_source"><?php esc_html_e( 'Products', 'demfilz-advanced-menus' ); ?>
							<?php echo $dadm_select( 'col_source', $meta['col_source'], $labels['col_source'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
						</label>
						<label for="<?php echo esc_attr( $id ); ?>-col_count"><?php esc_html_e( 'How many', 'demfilz-advanced-menus' ); ?>
							<input type="number" id="<?php echo esc_attr( $id ); ?>-col_count" name="<?php echo esc_attr( $name ); ?>[col_count]" value="<?php echo esc_attr( (string) $meta['col_count'] ); ?>" min="1" max="12" class="dadm-f-col_count" />
						</label>
					</p>
					<p class="dadm-row dadm-col-term-products"<?php echo 'category' === $meta['col_source'] ? '' : ' hidden'; ?>>
						<label for="<?php echo esc_attr( $id ); ?>-col_term_product"><?php esc_html_e( 'Product category', 'demfilz-advanced-menus' ); ?></label>
						<?php echo $dadm_lazy_select( 'col_term_product', 'dadm-tpl-product_cat', (int) $meta['col_term'], $dadm_term_name, __( 'Choose a category', 'demfilz-advanced-menus' ), 'col_term' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</p>
				</div>
				<div class="dadm-col-sub dadm-col-sub-categories"<?php echo 'categories' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<p class="dadm-row dadm-row-2">
						<label for="<?php echo esc_attr( $id ); ?>-col_term_parent"><?php esc_html_e( 'Categories under', 'demfilz-advanced-menus' ); ?>
							<?php echo $dadm_lazy_select( 'col_term_parent', 'dadm-tpl-product_cat', (int) $meta['col_term'], $dadm_term_name, __( 'Top level categories', 'demfilz-advanced-menus' ), 'col_term' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
						</label>
						<label for="<?php echo esc_attr( $id ); ?>-col_count_cats"><?php esc_html_e( 'How many', 'demfilz-advanced-menus' ); ?>
							<input type="number" id="<?php echo esc_attr( $id ); ?>-col_count_cats" value="<?php echo esc_attr( (string) $meta['col_count'] ); ?>" min="1" max="12" data-target="col_count" />
						</label>
					</p>
					<p class="description"><?php esc_html_e( 'Lists product categories with their thumbnail and product count.', 'demfilz-advanced-menus' ); ?></p>
				</div>
				<div class="dadm-col-sub dadm-col-sub-posts"<?php echo 'posts' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<p class="dadm-row dadm-row-2">
						<label for="<?php echo esc_attr( $id ); ?>-col_term_post"><?php esc_html_e( 'Category (optional)', 'demfilz-advanced-menus' ); ?>
							<?php echo $dadm_lazy_select( 'col_term_post', 'dadm-tpl-category', (int) $meta['col_term'], $dadm_term_name, __( 'All categories', 'demfilz-advanced-menus' ), 'col_term' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
						</label>
						<label for="<?php echo esc_attr( $id ); ?>-col_count_posts"><?php esc_html_e( 'How many', 'demfilz-advanced-menus' ); ?>
							<input type="number" id="<?php echo esc_attr( $id ); ?>-col_count_posts" value="<?php echo esc_attr( (string) $meta['col_count'] ); ?>" min="1" max="12" data-target="col_count" />
						</label>
					</p>
				</div>
				<div class="dadm-col-sub dadm-col-sub-image"<?php echo 'image' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<div class="dadm-row dadm-image-row">
						<span class="dadm-col-image-preview<?php echo '' !== $dadm_col_img ? '' : ' is-empty'; ?>"><?php echo $dadm_col_img ? $dadm_col_img : esc_html__( 'No image', 'demfilz-advanced-menus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?></span>
						<button type="button" class="button dadm-pick-col-image"><?php esc_html_e( 'Choose image', 'demfilz-advanced-menus' ); ?></button>
						<button type="button" class="button-link dadm-clear-col-image"<?php echo $meta['col_image'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'demfilz-advanced-menus' ); ?></button>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>[col_image]" value="<?php echo esc_attr( (string) $meta['col_image'] ); ?>" class="dadm-f-col_image" />
					</div>
					<p class="description"><?php esc_html_e( 'The image links to this item\'s URL.', 'demfilz-advanced-menus' ); ?></p>
				</div>
				<div class="dadm-col-sub dadm-col-sub-pattern"<?php echo 'pattern' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<p class="dadm-row">
						<label for="<?php echo esc_attr( $id ); ?>-col_pattern"><?php esc_html_e( 'Synced pattern', 'demfilz-advanced-menus' ); ?></label>
						<?php echo $dadm_lazy_select( 'col_pattern', 'dadm-tpl-wp_block', (int) $meta['col_pattern'], (string) $dadm_pattern_name, __( 'Choose a pattern', 'demfilz-advanced-menus' ), 'col_pattern' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
						<span class="description"><?php esc_html_e( 'Build the content once under Appearance > Patterns (synced), then pick it here.', 'demfilz-advanced-menus' ); ?></span>
					</p>
				</div>
				<div class="dadm-col-sub dadm-col-sub-content"<?php echo 'content' === $meta['col_type'] ? '' : ' hidden'; ?>>
					<p class="description"><?php esc_html_e( 'Enter the content under the "Type and content" tab (Custom content).', 'demfilz-advanced-menus' ); ?></p>
				</div>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[col_term]" value="<?php echo esc_attr( (string) $meta['col_term'] ); ?>" class="dadm-f-col_term" />
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[col_pattern]" value="<?php echo esc_attr( (string) $meta['col_pattern'] ); ?>" class="dadm-f-col_pattern" />
			</div>
			<p class="dadm-mega-note description"><?php esc_html_e( 'Inside a column: mega menu options apply to top level items (the panel) and their direct children (the columns), not here.', 'demfilz-advanced-menus' ); ?></p>
		</div>

		<div class="dadm-tab-panel" data-tab="adv" role="tabpanel">
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-type"><?php esc_html_e( 'Item type', 'demfilz-advanced-menus' ); ?></label>
				<?php echo $dadm_select( 'type', $meta['type'], $dadm_type_options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
				<span class="description"><?php esc_html_e( 'Search, Cart, Account, Custom content and Divider replace the link. Add such items as a Custom Link with # as the URL; the label is used where a label makes sense.', 'demfilz-advanced-menus' ); ?></span>
			</p>
			<div class="dadm-type-sub dadm-type-sub-search"<?php echo 'search' === $meta['type'] ? '' : ' hidden'; ?>>
				<p class="dadm-row dadm-row-2">
					<label for="<?php echo esc_attr( $id ); ?>-search_scope"><?php esc_html_e( 'Search in', 'demfilz-advanced-menus' ); ?>
						<?php echo $dadm_select( 'search_scope', $meta['search_scope'], $labels['search_scope'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</label>
					<label for="<?php echo esc_attr( $id ); ?>-search_style"><?php esc_html_e( 'Search style', 'demfilz-advanced-menus' ); ?>
						<?php echo $dadm_select( 'search_style', $meta['search_style'], $labels['search_style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>
					</label>
				</p>
			</div>
			<div class="dadm-type-sub dadm-type-sub-cart"<?php echo 'cart' === $meta['type'] ? '' : ' hidden'; ?>>
				<?php if ( ! $woo ) : ?>
					<p class="description"><?php esc_html_e( 'The cart item needs WooCommerce and stays hidden until it is active.', 'demfilz-advanced-menus' ); ?></p>
				<?php endif; ?>
				<p class="dadm-row">
					<input type="hidden" name="<?php echo esc_attr( $name ); ?>[cart_dropdown]" value="0" />
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[cart_dropdown]" value="1" <?php checked( $meta['cart_dropdown'] ); ?> /> <?php esc_html_e( 'Show the cart contents in a dropdown', 'demfilz-advanced-menus' ); ?></label>
				</p>
			</div>
			<p class="dadm-row">
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[no_link]" value="1" <?php checked( $meta['no_link'] ); ?> /> <?php esc_html_e( 'No link (a heading that cannot be clicked)', 'demfilz-advanced-menus' ); ?></label>
			</p>
			<p class="dadm-row">
				<label for="<?php echo esc_attr( $id ); ?>-content"><?php esc_html_e( 'Custom content', 'demfilz-advanced-menus' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-content" name="<?php echo esc_attr( $name ); ?>[content]" rows="4" class="widefat" placeholder="<?php esc_attr_e( 'HTML and shortcodes, for example [demfilz_menu id=&quot;5&quot;] or an image with a link.', 'demfilz-advanced-menus' ); ?>"><?php echo esc_textarea( $meta['content'] ); ?></textarea>
				<span class="description"><?php esc_html_e( 'Used by the "Custom content" item type and by "Custom content" columns.', 'demfilz-advanced-menus' ); ?></span>
			</p>
		</div>
	</div>
</div>
