<?php
/**
 * Built in inline SVG icon library.
 *
 * Every icon is drawn on a 24 x 24 grid with 2px strokes, so it inherits the
 * menu's text colour and size. Nothing is fetched from anywhere.
 *
 * @package DemfilzAdvancedMenus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon definitions and rendering.
 */
class DADM_Icons {

	/**
	 * Icon markup keyed by icon name. Value: array( group, inner SVG markup ).
	 *
	 * @return array
	 */
	public static function defs() {
		static $defs = null;
		if ( null !== $defs ) {
			return $defs;
		}
		$defs = array(
			// General.
			'home'          => array( 'general', '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>' ),
			'menu'          => array( 'general', '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>' ),
			'search'        => array( 'general', '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>' ),
			'user'          => array( 'general', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>' ),
			'users'         => array( 'general', '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 13.5a6 6 0 0 1 4 6.5"/>' ),
			'phone'         => array( 'general', '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>' ),
			'mail'          => array( 'general', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>' ),
			'chat'          => array( 'general', '<path d="M4 4h16v11H9l-5 4V4z"/>' ),
			'bell'          => array( 'general', '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4l2-2z"/><path d="M10 21h4"/>' ),
			'calendar'      => array( 'general', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>' ),
			'clock'         => array( 'general', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' ),
			'map-pin'       => array( 'general', '<path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>' ),
			'globe'         => array( 'general', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>' ),
			'info'          => array( 'general', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>' ),
			'help'          => array( 'general', '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.7"/><path d="M12 17h.01"/>' ),
			'check'         => array( 'general', '<path d="M4 12.5l5 5L20 6.5"/>' ),
			'close'         => array( 'general', '<path d="M6 6l12 12"/><path d="M18 6L6 18"/>' ),
			'plus'          => array( 'general', '<path d="M12 5v14"/><path d="M5 12h14"/>' ),
			'minus'         => array( 'general', '<path d="M5 12h14"/>' ),
			'chevron-down'  => array( 'general', '<path d="M6 9l6 6 6-6"/>' ),
			'chevron-up'    => array( 'general', '<path d="M6 15l6-6 6 6"/>' ),
			'chevron-right' => array( 'general', '<path d="M9 6l6 6-6 6"/>' ),
			'chevron-left'  => array( 'general', '<path d="M15 6l-6 6 6 6"/>' ),
			'arrow-right'   => array( 'general', '<path d="M4 12h16"/><path d="M13 5l7 7-7 7"/>' ),
			'arrow-left'    => array( 'general', '<path d="M20 12H4"/><path d="M11 5l-7 7 7 7"/>' ),
			'external'      => array( 'general', '<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 13v7H4V6h7"/>' ),
			'download'      => array( 'general', '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 20h16"/>' ),
			'upload'        => array( 'general', '<path d="M12 15V3"/><path d="M7 8l5-5 5 5"/><path d="M4 20h16"/>' ),
			'link'          => array( 'general', '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>' ),
			'star'          => array( 'general', '<path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z"/>' ),
			'heart'         => array( 'general', '<path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/>' ),
			'bolt'          => array( 'general', '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>' ),
			'fire'          => array( 'general', '<path d="M12 22a6 6 0 0 1-6-6c0-3 2-4.5 3-7 .5 1.5 1.5 2.5 2.5 2.5C11 8 12 4 15 2c0 4 3 5 3 10a6 6 0 0 1-6 10z"/>' ),
			'sparkle'       => array( 'general', '<path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>' ),
			'sun'           => array( 'general', '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="M4.9 4.9l1.4 1.4"/><path d="M17.7 17.7l1.4 1.4"/><path d="M4.9 19.1l1.4-1.4"/><path d="M17.7 6.3l1.4-1.4"/>' ),
			'moon'          => array( 'general', '<path d="M20 15A8 8 0 0 1 9 4a8 8 0 1 0 11 11z"/>' ),
			'eye'           => array( 'general', '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ),
			'lock'          => array( 'general', '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>' ),
			'key'           => array( 'general', '<circle cx="8" cy="14" r="4"/><path d="M11 11l9-9"/><path d="M17 5l3 3"/><path d="M14 8l2 2"/>' ),
			'shield'        => array( 'general', '<path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M9 12l2 2 4-4"/>' ),
			'settings'      => array( 'general', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/><path d="M4.9 4.9l2.1 2.1"/><path d="M17 17l2.1 2.1"/><path d="M4.9 19.1L7 17"/><path d="M17 7l2.1-2.1"/>' ),
			'sliders'       => array( 'general', '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/><circle cx="9" cy="6" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="7" cy="18" r="2" fill="currentColor"/>' ),
			'grid'          => array( 'general', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>' ),
			'list'          => array( 'general', '<path d="M9 6h12"/><path d="M9 12h12"/><path d="M9 18h12"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/>' ),
			'filter'        => array( 'general', '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>' ),
			'refresh'       => array( 'general', '<path d="M20 12a8 8 0 0 1-14 5.3"/><path d="M4 12a8 8 0 0 1 14-5.3"/><path d="M4 4v5h5"/><path d="M20 20v-5h-5"/>' ),
			'share'         => array( 'general', '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4"/><path d="M8.2 13.2l7.6 4.4"/>' ),
			'flag'          => array( 'general', '<path d="M5 22V3"/><path d="M5 4h13l-3 4 3 4H5"/>' ),
			'bookmark'      => array( 'general', '<path d="M6 3h12v18l-6-4-6 4z"/>' ),
			'file'          => array( 'general', '<path d="M6 2h8l5 5v15H6z"/><path d="M14 2v5h5"/>' ),
			'folder'        => array( 'general', '<path d="M3 5h6l2 2h10v13H3z"/>' ),
			'layers'        => array( 'general', '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/><path d="M3 17l9 5 9-5"/>' ),
			'rocket'        => array( 'general', '<path d="M5 15c-2 1-2 5-2 5s4 0 5-2"/><path d="M8 16l-1-3 8-8c2-2 5-2 6-1s1 4-1 6l-8 8z"/><circle cx="15" cy="9" r="1.5"/>' ),
			'smile'         => array( 'general', '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01"/><path d="M15 9h.01"/>' ),
			'thumbs-up'     => array( 'general', '<path d="M7 11v10H3V11z"/><path d="M7 11l4-8c2 0 3 1 3 3v3h5a2 2 0 0 1 2 2.3l-1.2 7A2 2 0 0 1 17.8 21H7"/>' ),
			'megaphone'     => array( 'general', '<path d="M3 10v4h3l8 5V5L6 10z"/><path d="M18 9a4 4 0 0 1 0 6"/>' ),
			'pen'           => array( 'general', '<path d="M4 20l4-1L19 8l-3-3L5 16z"/><path d="M14 7l3 3"/>' ),
			'code'          => array( 'general', '<path d="M8 8l-4 4 4 4"/><path d="M16 8l4 4-4 4"/><path d="M14 5l-4 14"/>' ),
			'briefcase'     => array( 'general', '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/>' ),
			'building'      => array( 'general', '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2"/><path d="M14 7h2"/><path d="M8 11h2"/><path d="M14 11h2"/><path d="M8 15h2"/><path d="M14 15h2"/><path d="M10 21v-3h4v3"/>' ),
			'graduation'    => array( 'general', '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 2 3 3 6 3s6-1 6-3v-5"/><path d="M22 9v6"/>' ),
			'award'         => array( 'general', '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>' ),
			'trophy'        => array( 'general', '<path d="M7 3h10v6a5 5 0 0 1-10 0z"/><path d="M7 5H4a3 3 0 0 0 3 5"/><path d="M17 5h3a3 3 0 0 1-3 5"/><path d="M12 14v4"/><path d="M8 21h8"/>' ),
			'leaf'          => array( 'general', '<path d="M4 20C4 9 12 4 21 4c0 9-5 17-16 16z"/><path d="M4 20c3-5 7-8 12-11"/>' ),
			'coffee'        => array( 'general', '<path d="M4 8h13v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h2a2.5 2.5 0 0 1 0 5h-2"/><path d="M8 3v2"/><path d="M12 3v2"/>' ),
			'utensils'      => array( 'general', '<path d="M5 3v18"/><path d="M3 3v5a2 2 0 0 0 4 0V3"/><path d="M17 3c-2 0-3 3-3 6s1 3 3 3v9"/>' ),
			'wrench'        => array( 'general', '<path d="M21 7a5 5 0 0 1-6.6 4.7L6 20a2 2 0 0 1-3-3l8.3-8.4A5 5 0 0 1 17 2l-3 3 1 3 3 1z"/>' ),
			'scissors'      => array( 'general', '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.5 8L20 19"/><path d="M8.5 16L20 5"/>' ),
			'car'           => array( 'general', '<path d="M5 11l2-5h10l2 5"/><rect x="3" y="11" width="18" height="7" rx="2"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>' ),
			'medical'       => array( 'general', '<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>' ),
			'paw'           => array( 'general', '<circle cx="7" cy="8" r="2"/><circle cx="17" cy="8" r="2"/><circle cx="4.5" cy="13" r="1.8"/><circle cx="19.5" cy="13" r="1.8"/><path d="M12 12c-3 0-6 3-6 6a2.5 2.5 0 0 0 3 2c1-.3 2-.8 3-.8s2 .5 3 .8a2.5 2.5 0 0 0 3-2c0-3-3-6-6-6z"/>' ),
			'dumbbell'      => array( 'general', '<path d="M6 8v8"/><path d="M18 8v8"/><path d="M3 10v4"/><path d="M21 10v4"/><path d="M6 12h12"/>' ),
			'newspaper'     => array( 'general', '<path d="M4 4h14v16H4z"/><path d="M18 8h2v10a2 2 0 0 1-4 0"/><path d="M7 8h8"/><path d="M7 12h8"/><path d="M7 16h5"/>' ),
			'mic'           => array( 'general', '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><path d="M12 18v3"/><path d="M9 21h6"/>' ),
			'wifi'          => array( 'general', '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><path d="M12 19.5h.01"/>' ),
			'printer'       => array( 'general', '<path d="M7 8V3h10v5"/><rect x="3" y="8" width="18" height="9" rx="2"/><path d="M7 14h10v7H7z"/>' ),
			// Commerce.
			'store'         => array( 'commerce', '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 11v9h14v-9"/><path d="M10 20v-5h4v5"/>' ),
			'cart'          => array( 'commerce', '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 11h11L21 7H6.2"/>' ),
			'bag'           => array( 'commerce', '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>' ),
			'basket'        => array( 'commerce', '<path d="M3 10h18l-2 10H5z"/><path d="M8 10l3-6"/><path d="M16 10l-3-6"/><path d="M9 14v3"/><path d="M12 14v3"/><path d="M15 14v3"/>' ),
			'tag'           => array( 'commerce', '<path d="M3 3h8l10 10-8 8L3 11V3z"/><circle cx="8" cy="8" r="1.5"/>' ),
			'gift'          => array( 'commerce', '<rect x="3" y="9" width="18" height="4"/><path d="M5 13v8h14v-8"/><path d="M12 9v12"/><path d="M12 9c-2-4-7-4-6-1s6 1 6 1zm0 0c2-4 7-4 6-1s-6 1-6 1z"/>' ),
			'truck'         => array( 'commerce', '<path d="M2 6h12v10H2z"/><path d="M14 10h4l4 4v2h-8z"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>' ),
			'box'           => array( 'commerce', '<path d="M12 2l9 5v10l-9 5-9-5V7l9-5z"/><path d="M3 7l9 5 9-5"/><path d="M12 12v10"/>' ),
			'credit-card'   => array( 'commerce', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>' ),
			'percent'       => array( 'commerce', '<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>' ),
			'dollar'        => array( 'commerce', '<path d="M12 2v20"/><path d="M17 6.5c-1-1.5-3-2-5-2-2.5 0-4.5 1.5-4.5 3.5S10 11 12 11.5s5 1 5 3.5-2.5 3.5-5 3.5c-2.5 0-4.5-1-5.5-2.5"/>' ),
			'receipt'       => array( 'commerce', '<path d="M5 3h14v18l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5L7 21l-2-1.5z"/><path d="M8 8h8"/><path d="M8 12h8"/>' ),
			'ticket'        => array( 'commerce', '<path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4z"/><path d="M14 7v10"/>' ),
			// Media.
			'image'         => array( 'media', '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-8 8"/>' ),
			'camera'        => array( 'media', '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>' ),
			'video'         => array( 'media', '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3z"/>' ),
			'music'         => array( 'media', '<path d="M9 18V6l11-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="17.5" cy="16" r="2.5"/>' ),
			'book'          => array( 'media', '<path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"/><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"/>' ),
			'headphones'    => array( 'media', '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4" height="6" rx="1"/><rect x="17" y="14" width="4" height="6" rx="1"/>' ),
			// Social.
			'facebook'      => array( 'social', '<path d="M15 3h-2.5A3.5 3.5 0 0 0 9 6.5V9H7v3h2v9h3v-9h2.5l.5-3h-3V7a1 1 0 0 1 1-1h2z"/>' ),
			'instagram'     => array( 'social', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>' ),
			'x-social'      => array( 'social', '<path d="M4 3h4l12 18h-4z"/><path d="M20 3l-7 8"/><path d="M4 21l7-8"/>' ),
			'youtube'       => array( 'social', '<path d="M3 8c0-2 1-3 3-3h12c2 0 3 1 3 3v8c0 2-1 3-3 3H6c-2 0-3-1-3-3z"/><path d="M10 9l5 3-5 3z"/>' ),
			'linkedin'      => array( 'social', '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 10v7"/><path d="M8 7h.01"/><path d="M12 17v-7"/><path d="M12 13a2.5 2.5 0 0 1 5 0v4"/>' ),
			'tiktok'        => array( 'social', '<path d="M14 3v11a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c0 3 2 5 5 5"/>' ),
			'whatsapp'      => array( 'social', '<path d="M4 20l1.3-3.9A8 8 0 1 1 8.2 19z"/><path d="M9 9c0 3 3 6 6 6l1-2-2-1-1 1a5 5 0 0 1-2-2l1-1-1-2z"/>' ),
			'pinterest'     => array( 'social', '<circle cx="12" cy="12" r="9"/><path d="M10 21l2-8"/><path d="M12 13c-2 0-3-1.5-2.5-3.5C10 7 12 6 14 6s3 1.5 3 3.5c0 2.5-1.5 4.5-3.5 4.5-1 0-1.5-.5-1.5-1"/>' ),
			'github'        => array( 'social', '<path d="M9 21v-3c-3 1-4-1-4-2s-1-1-1-1c1 0 2 1 2 1 1 2 3 1 3 1 0-1 .5-1.5 1-2-3-.3-5-1.5-5-5 0-1 .3-2 1-3-.3-1 0-2.5.3-3C7 3.5 9 5 9 5a8 8 0 0 1 6 0s2-1.5 2.7-1c.3.5.6 2 .3 3 .7 1 1 2 1 3 0 3.5-2 4.7-5 5 .5.5 1 1 1 2v4"/>' ),
			'telegram'      => array( 'social', '<path d="M21 4L3 11l6 2 2 6 3-4 5 3z"/><path d="M9 13l9-7"/>' ),
		);

		/**
		 * Add or replace icons. Each value is array( group, inner SVG markup on a 24 x 24 grid ).
		 *
		 * @param array $defs Icon definitions keyed by name.
		 */
		$defs = apply_filters( 'dadm_icons', $defs );

		return $defs;
	}

	/**
	 * Extra search words for the picker (icon name => space separated words).
	 *
	 * @return array
	 */
	public static function keywords() {
		return array(
			'cart'        => 'shopping trolley basket buy checkout',
			'bag'         => 'shopping purchase',
			'basket'      => 'shopping cart',
			'store'       => 'shop retail building',
			'tag'         => 'price label sale offer',
			'percent'     => 'sale discount offer',
			'dollar'      => 'money price pay currency',
			'credit-card' => 'payment pay visa card',
			'truck'       => 'delivery shipping freight van',
			'box'         => 'package parcel product',
			'gift'        => 'present voucher',
			'user'        => 'account profile person login member',
			'users'       => 'team people group members',
			'phone'       => 'call telephone contact mobile',
			'mail'        => 'email envelope contact newsletter',
			'chat'        => 'message support talk bubble',
			'help'        => 'question faq support',
			'info'        => 'about information',
			'map-pin'     => 'location address find us store locator',
			'home'        => 'house start front page',
			'search'      => 'find magnifier',
			'star'        => 'favourite favorite rating review',
			'heart'       => 'wishlist favourite favorite love',
			'bolt'        => 'fast lightning flash energy',
			'fire'        => 'hot trending popular',
			'sparkle'     => 'new magic ai shine',
			'calendar'    => 'date event booking appointment',
			'clock'       => 'time hours opening',
			'book'        => 'guide manual read blog docs',
			'newspaper'   => 'news blog articles press',
			'briefcase'   => 'business trade work jobs careers',
			'graduation'  => 'course learn education school',
			'wrench'      => 'tools service repair settings',
			'settings'    => 'gear cog preferences',
			'lock'        => 'secure login private',
			'shield'      => 'security warranty protection',
			'download'    => 'save file pdf',
			'external'    => 'link out new window',
			'image'       => 'photo picture gallery',
			'camera'      => 'photo gallery',
			'video'       => 'movie film youtube play',
			'music'       => 'audio song podcast',
			'headphones'  => 'audio podcast support',
			'globe'       => 'language world international website',
			'car'         => 'vehicle auto automotive parking',
			'medical'     => 'health doctor hospital first aid',
			'paw'         => 'pet dog cat animal',
			'utensils'    => 'food restaurant menu dining',
			'coffee'      => 'cafe drink',
			'leaf'        => 'eco green nature organic garden',
			'trophy'      => 'award winner best',
			'award'       => 'badge medal certified',
			'ticket'      => 'event tickets pass',
			'receipt'     => 'invoice order bill',
			'x-social'    => 'twitter',
		);
	}

	/**
	 * Whether an icon exists.
	 *
	 * @param string $key Icon name.
	 * @return bool
	 */
	public static function exists( $key ) {
		$defs = self::defs();
		return '' !== $key && isset( $defs[ $key ] );
	}

	/**
	 * Group labels for the picker.
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			'general'  => __( 'General', 'demfilz-advanced-menus' ),
			'commerce' => __( 'Shop', 'demfilz-advanced-menus' ),
			'media'    => __( 'Media', 'demfilz-advanced-menus' ),
			'social'   => __( 'Social', 'demfilz-advanced-menus' ),
		);
	}

	/**
	 * Allowed SVG markup for wp_kses.
	 *
	 * @return array
	 */
	public static function kses_allowed() {
		$shape = array(
			'd'      => true,
			'fill'   => true,
			'stroke' => true,
			'cx'     => true,
			'cy'     => true,
			'r'      => true,
			'x'      => true,
			'y'      => true,
			'rx'     => true,
			'ry'     => true,
			'width'  => true,
			'height' => true,
			'points' => true,
			'x1'     => true,
			'y1'     => true,
			'x2'     => true,
			'y2'     => true,
		);
		return array(
			'svg'      => array(
				'xmlns'           => true,
				'class'           => true,
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
				'role'            => true,
			),
			'path'     => $shape,
			'circle'   => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
			'g'        => array(
				'fill'   => true,
				'stroke' => true,
			),
		);
	}

	/**
	 * Inline SVG for an icon, or an empty string.
	 *
	 * @param string $key   Icon name.
	 * @param string $extra Extra class names.
	 * @return string Escaped markup.
	 */
	public static function svg( $key, $extra = '' ) {
		$defs = self::defs();
		if ( ! isset( $defs[ $key ] ) ) {
			return '';
		}
		$html = '<svg xmlns="http://www.w3.org/2000/svg" class="dadm-svg' . ( '' !== $extra ? ' ' . esc_attr( $extra ) : '' ) . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $defs[ $key ][1] . '</svg>';
		// wp_kses lowercases attribute names; browsers accept viewbox in HTML, but keep the canonical case.
		return str_replace( 'viewbox=', 'viewBox=', wp_kses( $html, self::kses_allowed() ) );
	}

	/**
	 * Icon wrapper for a menu item: a library icon or a media image.
	 *
	 * @param array $meta Item options.
	 * @return string Escaped markup or empty string.
	 */
	public static function for_item( array $meta ) {
		if ( ! empty( $meta['icon_image'] ) ) {
			$img = wp_get_attachment_image(
				(int) $meta['icon_image'],
				array( 48, 48 ),
				false,
				array(
					'class'   => 'dadm-icon-img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			if ( $img ) {
				return '<span class="dadm-icon dadm-icon-image" aria-hidden="true">' . $img . '</span>';
			}
		}
		if ( ! empty( $meta['icon'] ) ) {
			$svg = self::svg( $meta['icon'] );
			if ( '' !== $svg ) {
				return '<span class="dadm-icon" aria-hidden="true">' . $svg . '</span>';
			}
		}
		return '';
	}
}
