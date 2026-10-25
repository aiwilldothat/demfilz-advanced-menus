<?php
/**
 * Settings screen. Variables come from DADM_Admin::render().
 *
 * @package DemfilzAdvancedMenus
 *
 * @var string $notice     Notice key.
 * @var string $tab        Active tab.
 * @var array  $tabs       Tab labels.
 * @var array  $settings   Current settings.
 * @var array  $menus      Nav menus.
 * @var array  $locations  Registered locations.
 * @var array  $post_types Public post types.
 * @var array  $warnings   Configuration warnings.
 */

defined( 'ABSPATH' ) || exit;

$dadm_notices = array(
	'saved'        => array( 'success', __( 'Settings saved.', 'demfilz-advanced-menus' ) ),
	'imported'     => array( 'success', __( 'Settings imported.', 'demfilz-advanced-menus' ) ),
	'reset'        => array( 'success', __( 'Settings reset to the defaults.', 'demfilz-advanced-menus' ) ),
	'import_error' => array( 'error', __( 'That file could not be imported. Choose a JSON export made by this plugin.', 'demfilz-advanced-menus' ) ),
);

$dadm_check = function ( $key ) use ( $settings ) {
	return checked( ! empty( $settings[ $key ] ), true, false );
};
$dadm_sel   = function ( $key, $value ) use ( $settings ) {
	return selected( (string) $settings[ $key ], (string) $value, false );
};
?>
<div class="wrap dadm-wrap">
	<h1 class="dadm-title"><?php echo DADM_Icons::svg( 'sparkle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at source with wp_kses(). ?> <?php esc_html_e( 'Advanced Menus', 'demfilz-advanced-menus' ); ?> <span class="dadm-version"><?php echo esc_html( DADM_VERSION ); ?></span></h1>
	<p class="dadm-lead"><?php esc_html_e( 'Icons, badges, visibility rules and mega columns are set on each item under Appearance > Menus. This screen controls how menus behave site wide.', 'demfilz-advanced-menus' ); ?></p>
	<p class="dadm-actions">
		<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Edit menus', 'demfilz-advanced-menus' ); ?></a>
		<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=dadm_style' ) ); ?>"><?php esc_html_e( 'Colours and shape (live preview)', 'demfilz-advanced-menus' ); ?></a>
	</p>

	<?php if ( '' !== $notice && isset( $dadm_notices[ $notice ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $dadm_notices[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $dadm_notices[ $notice ][1] ); ?></p></div>
	<?php endif; ?>
	<?php foreach ( $warnings as $dadm_warning ) : ?>
		<div class="notice notice-warning"><p><?php echo esc_html( $dadm_warning ); ?></p></div>
	<?php endforeach; ?>

	<nav class="nav-tab-wrapper dadm-nav-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'demfilz-advanced-menus' ); ?>">
		<?php foreach ( $tabs as $dadm_key => $dadm_label ) : ?>
			<a class="nav-tab<?php echo $dadm_key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( DADM_Admin::url( $dadm_key ) ); ?>" data-tab="<?php echo esc_attr( $dadm_key ); ?>"><?php echo esc_html( $dadm_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="<?php echo esc_url( DADM_Admin::url( $tab ) ); ?>" class="dadm-form">
		<?php wp_nonce_field( 'dadm_save_settings', 'dadm_settings_nonce' ); ?>

		<section class="dadm-panel<?php echo 'integration' === $tab ? ' is-active' : ''; ?>" data-tab="integration">
			<h2><?php esc_html_e( 'Which menus get the extras', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enhance theme menus', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<fieldset>
							<label><input type="radio" name="dadm[enhance_mode]" value="all" <?php checked( $settings['enhance_mode'], 'all' ); ?> /> <?php esc_html_e( 'Every menu the theme prints (recommended)', 'demfilz-advanced-menus' ); ?></label><br />
							<label><input type="radio" name="dadm[enhance_mode]" value="selected" <?php checked( $settings['enhance_mode'], 'selected' ); ?> /> <?php esc_html_e( 'Only the locations ticked below', 'demfilz-advanced-menus' ); ?></label><br />
							<label><input type="radio" name="dadm[enhance_mode]" value="none" <?php checked( $settings['enhance_mode'], 'none' ); ?> /> <?php esc_html_e( 'None: no extras in theme menus (login and date rules still apply). Shortcodes, blocks, widgets and the drawer keep everything.', 'demfilz-advanced-menus' ); ?></label>
						</fieldset>
						<div class="dadm-locations">
							<input type="hidden" name="dadm[enhance_locations][]" value="" />
							<?php if ( $locations ) : ?>
								<?php foreach ( $locations as $dadm_slug => $dadm_desc ) : ?>
									<label class="dadm-inline"><input type="checkbox" name="dadm[enhance_locations][]" value="<?php echo esc_attr( $dadm_slug ); ?>" <?php checked( in_array( $dadm_slug, (array) $settings['enhance_locations'], true ) ); ?> /> <?php echo esc_html( $dadm_desc ); ?> <code><?php echo esc_html( $dadm_slug ); ?></code></label>
								<?php endforeach; ?>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'The active theme registers no menu locations.', 'demfilz-advanced-menus' ); ?></p>
							<?php endif; ?>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mega menu depth', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label><input type="checkbox" name="dadm[depth_override]" value="1" <?php echo $dadm_check( 'depth_override' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'When a theme prints a menu two levels deep, allow three levels for menus that contain a mega item', 'demfilz-advanced-menus' ); ?></label>
						<p class="description"><?php esc_html_e( 'Mega columns need three levels: the panel item, the column headings and the column links.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Submenu indicators', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label><input type="checkbox" name="dadm[arrows]" value="1" <?php echo $dadm_check( 'arrows' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Add a small arrow to items with a submenu in theme menus', 'demfilz-advanced-menus' ); ?></label>
						<p class="description"><?php esc_html_e( 'Switch off if your theme already draws its own arrows.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-toggles"><?php esc_html_e( 'Submenu toggle buttons', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[toggles]" id="dadm-toggles">
							<option value="auto" <?php echo $dadm_sel( 'toggles', 'auto' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Only in menus this plugin renders (drawer, shortcode, block, widget)', 'demfilz-advanced-menus' ); ?></option>
							<option value="always" <?php echo $dadm_sel( 'toggles', 'always' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Also in theme menus', 'demfilz-advanced-menus' ); ?></option>
							<option value="never" <?php echo $dadm_sel( 'toggles', 'never' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Never', 'demfilz-advanced-menus' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'A toggle button lets keyboard and touch users open a submenu without following the parent link.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'behaviour' === $tab ? ' is-active' : ''; ?>" data-tab="behaviour">
			<h2><?php esc_html_e( 'How submenus open', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dadm-breakpoint"><?php esc_html_e( 'Mobile breakpoint (px)', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="number" id="dadm-breakpoint" name="dadm[breakpoint]" value="<?php echo esc_attr( (string) $settings['breakpoint'] ); ?>" min="480" max="1600" class="small-text" />
						<p class="description"><?php esc_html_e( 'Below this width mega panels become nested lists, device rules switch and the drawer button shows when set to mobile only.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-open_on"><?php esc_html_e( 'Open submenus on', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[open_on]" id="dadm-open_on">
							<option value="hover" <?php echo $dadm_sel( 'open_on', 'hover' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Hover (click on touch screens)', 'demfilz-advanced-menus' ); ?></option>
							<option value="click" <?php echo $dadm_sel( 'open_on', 'click' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Click', 'demfilz-advanced-menus' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-hover_delay"><?php esc_html_e( 'Hover delay (ms)', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="number" id="dadm-hover_delay" name="dadm[hover_delay]" value="<?php echo esc_attr( (string) $settings['hover_delay'] ); ?>" min="0" max="1000" class="small-text" />
						<p class="description"><?php esc_html_e( 'A short delay stops panels flashing open as the pointer crosses the menu.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-animation"><?php esc_html_e( 'Animation', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[animation]" id="dadm-animation">
							<option value="fade" <?php echo $dadm_sel( 'animation', 'fade' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Fade', 'demfilz-advanced-menus' ); ?></option>
							<option value="slide" <?php echo $dadm_sel( 'animation', 'slide' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Slide up', 'demfilz-advanced-menus' ); ?></option>
							<option value="none" <?php echo $dadm_sel( 'animation', 'none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'None', 'demfilz-advanced-menus' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Visitors who ask for reduced motion never see animations.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'offcanvas' === $tab ? ' is-active' : ''; ?>" data-tab="offcanvas">
			<h2><?php esc_html_e( 'Off-canvas drawer', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Drawer', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label><input type="checkbox" name="dadm[offcanvas_enable]" value="1" <?php echo $dadm_check( 'offcanvas_enable' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Enable the slide in drawer', 'demfilz-advanced-menus' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-offcanvas_menu"><?php esc_html_e( 'Menu to show', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[offcanvas_menu]" id="dadm-offcanvas_menu">
							<option value="0"><?php esc_html_e( 'Select a menu', 'demfilz-advanced-menus' ); ?></option>
							<?php foreach ( $menus as $dadm_menu ) : ?>
								<option value="<?php echo esc_attr( (string) $dadm_menu->term_id ); ?>" <?php selected( (int) $settings['offcanvas_menu'], (int) $dadm_menu->term_id ); ?>><?php echo esc_html( $dadm_menu->name ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( ! $menus ) : ?>
							<p class="description"><?php esc_html_e( 'Create a menu under Appearance > Menus first.', 'demfilz-advanced-menus' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-offcanvas_side"><?php esc_html_e( 'Slides in from', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[offcanvas_side]" id="dadm-offcanvas_side">
							<option value="right" <?php echo $dadm_sel( 'offcanvas_side', 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Right', 'demfilz-advanced-menus' ); ?></option>
							<option value="left" <?php echo $dadm_sel( 'offcanvas_side', 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Left', 'demfilz-advanced-menus' ); ?></option>
						</select>
						<label class="dadm-inline-field"><?php esc_html_e( 'Width (px)', 'demfilz-advanced-menus' ); ?> <input type="number" name="dadm[offcanvas_width]" value="<?php echo esc_attr( (string) $settings['offcanvas_width'] ); ?>" min="240" max="600" class="small-text" /></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-offcanvas_button"><?php esc_html_e( 'Floating button', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<select name="dadm[offcanvas_button]" id="dadm-offcanvas_button">
							<option value="floating" <?php echo $dadm_sel( 'offcanvas_button', 'floating' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'Show a floating button', 'demfilz-advanced-menus' ); ?></option>
							<option value="none" <?php echo $dadm_sel( 'offcanvas_button', 'none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php esc_html_e( 'No floating button (I will place my own)', 'demfilz-advanced-menus' ); ?></option>
						</select>
						<div class="dadm-sub-fields" data-depends="dadm-offcanvas_button" data-value="floating">
							<label class="dadm-inline-field"><?php esc_html_e( 'Position', 'demfilz-advanced-menus' ); ?>
								<select name="dadm[offcanvas_button_pos]">
									<?php
									$dadm_positions = array(
										'top-right'    => __( 'Top right', 'demfilz-advanced-menus' ),
										'top-left'     => __( 'Top left', 'demfilz-advanced-menus' ),
										'bottom-right' => __( 'Bottom right', 'demfilz-advanced-menus' ),
										'bottom-left'  => __( 'Bottom left', 'demfilz-advanced-menus' ),
									);
									foreach ( $dadm_positions as $dadm_value => $dadm_label ) :
										?>
										<option value="<?php echo esc_attr( $dadm_value ); ?>" <?php echo $dadm_sel( 'offcanvas_button_pos', $dadm_value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() output. ?>><?php echo esc_html( $dadm_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="dadm-inline-field"><?php esc_html_e( 'Label', 'demfilz-advanced-menus' ); ?> <input type="text" name="dadm[offcanvas_button_label]" value="<?php echo esc_attr( $settings['offcanvas_button_label'] ); ?>" placeholder="<?php esc_attr_e( 'Menu', 'demfilz-advanced-menus' ); ?>" class="regular-text" maxlength="40" /></label><br />
							<label><input type="checkbox" name="dadm[offcanvas_button_mobile_only]" value="1" <?php echo $dadm_check( 'offcanvas_button_mobile_only' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Only below the mobile breakpoint', 'demfilz-advanced-menus' ); ?></label>
						</div>
						<p class="description"><?php esc_html_e( 'Most themes already have a menu button on phones. Reuse it below, or open the drawer from any element with the attribute data-dadm-open, the [demfilz_menu_button] shortcode or the block set to "Drawer button".', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-offcanvas_trigger"><?php esc_html_e( 'Reuse the theme\'s menu button', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="text" id="dadm-offcanvas_trigger" name="dadm[offcanvas_trigger]" value="<?php echo esc_attr( $settings['offcanvas_trigger'] ); ?>" class="regular-text code" placeholder=".menu-toggle" />
						<p class="description"><?php esc_html_e( 'A CSS selector for the theme\'s own menu button, for example .menu-toggle or #mobile-menu-button. Clicks on it open this drawer instead of the theme\'s menu, so you can switch the floating button off.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Inside the drawer', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label><input type="checkbox" name="dadm[offcanvas_logo]" value="1" <?php echo $dadm_check( 'offcanvas_logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Site logo or name', 'demfilz-advanced-menus' ); ?></label><br />
						<label><input type="checkbox" name="dadm[offcanvas_search]" value="1" <?php echo $dadm_check( 'offcanvas_search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Search box', 'demfilz-advanced-menus' ); ?></label><br />
						<label><input type="checkbox" name="dadm[offcanvas_account]" value="1" <?php echo $dadm_check( 'offcanvas_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Account link (log in, or my account)', 'demfilz-advanced-menus' ); ?></label><br />
						<label><input type="checkbox" name="dadm[offcanvas_cart]" value="1" <?php echo $dadm_check( 'offcanvas_cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Cart link with count (WooCommerce)', 'demfilz-advanced-menus' ); ?></label>
					</td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'sticky' === $tab ? ' is-active' : ''; ?>" data-tab="sticky">
			<h2><?php esc_html_e( 'Sticky header', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Sticky', 'demfilz-advanced-menus' ); ?></th>
					<td><label><input type="checkbox" name="dadm[sticky_enable]" value="1" <?php echo $dadm_check( 'sticky_enable' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Keep the header on screen while scrolling', 'demfilz-advanced-menus' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-sticky_selector"><?php esc_html_e( 'Header selector', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="text" id="dadm-sticky_selector" name="dadm[sticky_selector]" value="<?php echo esc_attr( $settings['sticky_selector'] ); ?>" class="regular-text code" placeholder="#masthead" list="dadm-sticky-suggestions" />
						<datalist id="dadm-sticky-suggestions">
							<?php foreach ( array( '#masthead', '.site-header', 'header.site-header', '#header', '#site-header', '.elementor-location-header', '.ast-primary-header-bar', '.dadm-nav' ) as $dadm_suggestion ) : ?>
								<option value="<?php echo esc_attr( $dadm_suggestion ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
						<p class="description"><?php esc_html_e( 'A CSS selector for the element to stick, for example #masthead, header.site-header or .dadm-nav. The first match is used. Right click your header and choose Inspect to find its id or class. If the theme already keeps its header on screen, leave this off: elements that are already sticky or fixed are skipped.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="dadm-sticky_offset"><?php esc_html_e( 'Top offset (px)', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="number" id="dadm-sticky_offset" name="dadm[sticky_offset]" value="<?php echo esc_attr( (string) $settings['sticky_offset'] ); ?>" min="0" max="400" class="small-text" />
						<p class="description"><?php esc_html_e( 'The admin bar is added automatically when it is shown.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Options', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label><input type="checkbox" name="dadm[sticky_shrink]" value="1" <?php echo $dadm_check( 'sticky_shrink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Add the class dadm-shrink after scrolling 80px (style it in your CSS)', 'demfilz-advanced-menus' ); ?></label><br />
						<label><input type="checkbox" name="dadm[sticky_mobile]" value="1" <?php echo $dadm_check( 'sticky_mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Also sticky below the mobile breakpoint', 'demfilz-advanced-menus' ); ?></label>
						<p class="description"><?php esc_html_e( 'While stuck the element has the class dadm-stuck and a placeholder keeps the page from jumping.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'search' === $tab ? ' is-active' : ''; ?>" data-tab="search">
			<h2><?php esc_html_e( 'Search items', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Live results', 'demfilz-advanced-menus' ); ?></th>
					<td><label><input type="checkbox" name="dadm[search_live]" value="1" <?php echo $dadm_check( 'search_live' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Show matching pages, posts and products while typing', 'demfilz-advanced-menus' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Search these types', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<input type="hidden" name="dadm[search_post_types][]" value="" />
						<?php foreach ( $post_types as $dadm_pt ) : ?>
							<label class="dadm-inline"><input type="checkbox" name="dadm[search_post_types][]" value="<?php echo esc_attr( $dadm_pt->name ); ?>" <?php checked( in_array( $dadm_pt->name, (array) $settings['search_post_types'], true ) ); ?> /> <?php echo esc_html( $dadm_pt->labels->name ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Used when an item searches "Everything". Product and post scopes are fixed.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Limits', 'demfilz-advanced-menus' ); ?></th>
					<td>
						<label class="dadm-inline-field"><?php esc_html_e( 'Minimum characters', 'demfilz-advanced-menus' ); ?> <input type="number" name="dadm[search_min]" value="<?php echo esc_attr( (string) $settings['search_min'] ); ?>" min="1" max="6" class="small-text" /></label>
						<label class="dadm-inline-field"><?php esc_html_e( 'Maximum results', 'demfilz-advanced-menus' ); ?> <input type="number" name="dadm[search_max]" value="<?php echo esc_attr( (string) $settings['search_max'] ); ?>" min="1" max="12" class="small-text" /></label>
					</td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'tools' === $tab ? ' is-active' : ''; ?>" data-tab="tools">
			<h2><?php esc_html_e( 'Tools', 'demfilz-advanced-menus' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dadm-cache_minutes"><?php esc_html_e( 'Product column cache (minutes)', 'demfilz-advanced-menus' ); ?></label></th>
					<td>
						<input type="number" id="dadm-cache_minutes" name="dadm[cache_minutes]" value="<?php echo esc_attr( (string) $settings['cache_minutes'] ); ?>" min="0" max="1440" class="small-text" />
						<p class="description"><?php esc_html_e( 'Product lists in mega columns are cached for this long and refreshed whenever a product is saved. 0 disables the cache.', 'demfilz-advanced-menus' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Uninstall', 'demfilz-advanced-menus' ); ?></th>
					<td><label><input type="checkbox" name="dadm[keep_data]" value="1" <?php echo $dadm_check( 'keep_data' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() output. ?> /> <?php esc_html_e( 'Keep menu item options and settings when the plugin is deleted', 'demfilz-advanced-menus' ); ?></label></td>
				</tr>
			</table>
		</section>

		<section class="dadm-panel<?php echo 'help' === $tab ? ' is-active' : ''; ?>" data-tab="help">
			<h2><?php esc_html_e( 'Building a mega menu', 'demfilz-advanced-menus' ); ?></h2>
			<div class="dadm-help">
				<ol>
					<li><?php esc_html_e( 'Under Appearance > Menus, give a top level item child items (the columns) and give those their own children (the links).', 'demfilz-advanced-menus' ); ?></li>
					<li><?php esc_html_e( 'On the top level item click Options, open the Mega menu tab, tick "Mega menu" and save.', 'demfilz-advanced-menus' ); ?></li>
					<li><?php esc_html_e( 'On a column item choose a column content type to show products, product categories, posts, an image, a synced pattern or custom content instead of links.', 'demfilz-advanced-menus' ); ?></li>
				</ol>
				<p><strong><?php esc_html_e( 'Block theme?', 'demfilz-advanced-menus' ); ?></strong> <?php esc_html_e( 'The plugin switches Appearance > Menus on for block themes. Build the menu there, then place it with the "Advanced Menu" block in your header template, or use the drawer, which works with every theme.', 'demfilz-advanced-menus' ); ?></p>
			</div>
			<h2><?php esc_html_e( 'Placing menus', 'demfilz-advanced-menus' ); ?></h2>
			<div class="dadm-help">
				<p><strong><?php esc_html_e( 'Block:', 'demfilz-advanced-menus' ); ?></strong> <?php esc_html_e( 'add "Advanced Menu" in the editor, pick a menu and a layout (horizontal, vertical or drawer button).', 'demfilz-advanced-menus' ); ?></p>
				<p><strong><?php esc_html_e( 'Shortcodes:', 'demfilz-advanced-menus' ); ?></strong></p>
				<ul>
					<li><code>[demfilz_menu id="12"]</code> <?php esc_html_e( 'horizontal bar. Attributes: id or menu (slug), layout="horizontal|vertical", sticky="1", depth="0", class="", label="".', 'demfilz-advanced-menus' ); ?></li>
					<li><code>[demfilz_menu menu="footer" layout="vertical"]</code> <?php esc_html_e( 'vertical list.', 'demfilz-advanced-menus' ); ?></li>
					<li><code>[demfilz_menu_button label="Menu"]</code> <?php esc_html_e( 'a button that opens the drawer.', 'demfilz-advanced-menus' ); ?></li>
				</ul>
				<p><strong><?php esc_html_e( 'Widget:', 'demfilz-advanced-menus' ); ?></strong> <?php esc_html_e( '"Advanced Menu" under Appearance > Widgets.', 'demfilz-advanced-menus' ); ?></p>
				<p><strong><?php esc_html_e( 'Drawer trigger:', 'demfilz-advanced-menus' ); ?></strong> <?php esc_html_e( 'any element with the attribute', 'demfilz-advanced-menus' ); ?> <code>data-dadm-open</code>.</p>
				<p><strong><?php esc_html_e( 'Theme menus:', 'demfilz-advanced-menus' ); ?></strong> <?php esc_html_e( 'pass dadm_skip => true to wp_nav_menu() to leave a specific menu alone, or dadm => true to force the extras on.', 'demfilz-advanced-menus' ); ?></p>
				<h2><?php esc_html_e( 'For developers', 'demfilz-advanced-menus' ); ?></h2>
				<ul>
					<li><code>dadm_item_visible</code> <?php esc_html_e( '(bool $visible, array $meta, object $item): override visibility rules.', 'demfilz-advanced-menus' ); ?></li>
					<li><code>dadm_icons</code> <?php esc_html_e( '(array $icons): add icons, each array( group, inner SVG on a 24 x 24 grid ).', 'demfilz-advanced-menus' ); ?></li>
					<li><code>dadm_search_results</code> <?php esc_html_e( '(array $results, string $q, string $scope): change live search rows.', 'demfilz-advanced-menus' ); ?></li>
					<li><code>dadm_column_html</code> <?php esc_html_e( '(string $html, array $meta, object $item): change a mega column body; the result is kses filtered.', 'demfilz-advanced-menus' ); ?></li>
					<li><code>dadm_product_query_args</code> <?php esc_html_e( '(array $args, string $source, int $term): change the product column query.', 'demfilz-advanced-menus' ); ?></li>
					<li><code>dadm_before_drawer_menu</code>, <code>dadm_after_drawer_menu</code> <?php esc_html_e( '(int $menu_id): actions that print inside the drawer.', 'demfilz-advanced-menus' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'Item options are stored in the _dadm post meta of each menu item. The REST route dadm/v1/search returns public, published content only.', 'demfilz-advanced-menus' ); ?></p>
			</div>
		</section>

		<p class="submit dadm-submit">
			<?php submit_button( __( 'Save settings', 'demfilz-advanced-menus' ), 'primary', 'dadm-save', false ); ?>
		</p>
	</form>

	<div class="dadm-panel dadm-tools-extra<?php echo 'tools' === $tab ? ' is-active' : ''; ?>" data-tab="tools">
		<h2><?php esc_html_e( 'Export, import and reset', 'demfilz-advanced-menus' ); ?></h2>
		<div class="dadm-tool-grid">
			<div class="dadm-tool">
				<h3><?php esc_html_e( 'Export', 'demfilz-advanced-menus' ); ?></h3>
				<p><?php esc_html_e( 'Download the settings and colours as JSON to reuse on another site.', 'demfilz-advanced-menus' ); ?></p>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dadm_export' ), 'dadm_export' ) ); ?>"><?php esc_html_e( 'Download JSON', 'demfilz-advanced-menus' ); ?></a>
			</div>
			<div class="dadm-tool">
				<h3><?php esc_html_e( 'Import', 'demfilz-advanced-menus' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<?php wp_nonce_field( 'dadm_import' ); ?>
					<input type="hidden" name="action" value="dadm_import" />
					<p><input type="file" name="dadm_import" accept="application/json,.json" required /></p>
					<?php submit_button( __( 'Import JSON', 'demfilz-advanced-menus' ), 'secondary', 'dadm-import-submit', false ); ?>
				</form>
			</div>
			<div class="dadm-tool">
				<h3><?php esc_html_e( 'Reset', 'demfilz-advanced-menus' ); ?></h3>
				<p><?php esc_html_e( 'Put every setting and colour back to the defaults. Menu item options are kept.', 'demfilz-advanced-menus' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dadm-reset-form">
					<?php wp_nonce_field( 'dadm_reset' ); ?>
					<input type="hidden" name="action" value="dadm_reset" />
					<?php submit_button( __( 'Reset to defaults', 'demfilz-advanced-menus' ), 'delete', 'dadm-reset-submit', false ); ?>
				</form>
			</div>
		</div>
	</div>
</div>
