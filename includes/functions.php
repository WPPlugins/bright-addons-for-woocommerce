<?php
/**
 * Helper functions.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Pro features are active (premium code with a valid license).
 *
 * @return bool
 */
function bafw_is_pro() {
	return (bool) apply_filters( 'bafw_is_pro', false );
}

/**
 * Whether a module is switched on.
 *
 * @param string $id Module id.
 * @return bool
 */
function bafw_module_enabled( $id ) {
	return 'yes' === get_option( 'bafw_module_' . $id, BAFW_Modules::default_on( $id ) ? 'yes' : 'no' );
}

/**
 * Send an email in the WooCommerce email design.
 *
 * @param string|array $to          Recipient(s).
 * @param string       $subject     Subject.
 * @param string       $heading     Heading inside the email.
 * @param string       $html        Body HTML (already escaped).
 * @param array        $attachments File paths.
 * @return bool
 */
function bafw_mail( $to, $subject, $heading, $html, $attachments = array() ) {
	if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
		return false;
	}
	$mailer  = WC()->mailer();
	$message = $mailer->wrap_message( $heading, $html );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	return (bool) $mailer->send( $to, wp_strip_all_tags( $subject ), $message, $headers, $attachments );
}

/**
 * User roles as id => name, for settings.
 *
 * @param bool $with_guest Add a "Guest" choice.
 * @return array
 */
function bafw_role_options( $with_guest = false ) {
	$roles = array();
	if ( $with_guest ) {
		$roles['guest'] = __( 'Guest (not logged in)', 'bright-addons-for-woocommerce' );
	}
	foreach ( wp_roles()->get_names() as $key => $name ) {
		$roles[ $key ] = translate_user_role( $name );
	}
	return $roles;
}

/**
 * Roles of the current visitor ("guest" when not logged in).
 *
 * @return string[]
 */
function bafw_current_roles() {
	if ( ! is_user_logged_in() ) {
		return array( 'guest' );
	}
	$user = wp_get_current_user();
	return $user && $user->roles ? array_values( (array) $user->roles ) : array();
}

/**
 * Product categories as id => name, for settings.
 *
 * @return array
 */
function bafw_category_options() {
	$out   = array();
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'number'     => 500,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return $out;
	}
	foreach ( $terms as $term ) {
		$out[ $term->term_id ] = $term->name;
	}
	return $out;
}

/**
 * Category ids of a product (the parent product for variations).
 *
 * @param WC_Product $product Product.
 * @return int[]
 */
function bafw_product_cat_ids( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return array();
	}
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	return array_map( 'absint', wc_get_product_cat_ids( $id ) );
}

/**
 * Simple rate limit per visitor: true while under the limit.
 *
 * @param string $key    Action key.
 * @param int    $max    Allowed attempts.
 * @param int    $window Seconds.
 * @return bool
 */
function bafw_rate_ok( $key, $max = 5, $window = 600 ) {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$name  = 'bafw_rl_' . md5( $key . '|' . $ip );
	$count = (int) get_transient( $name );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $name, $count + 1, $window );
	return true;
}

/**
 * Today's date in the site timezone (Y-m-d).
 *
 * @return string
 */
function bafw_today() {
	return current_time( 'Y-m-d' );
}

/**
 * Inline SVG icons used by the buttons.
 *
 * @param string $name Icon name.
 * @return string Safe SVG markup.
 */
function bafw_icon( $name ) {
	$name = (string) $name;
	if ( 0 === strpos( $name, 'custom-' ) ) {
		$url = bafw_custom_icon_url( $name );
		return $url ? '<svg class="bafw-icon bafw-icon--custom" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><image href="' . esc_url( $url ) . '" width="24" height="24" preserveAspectRatio="xMidYMid meet"></image></svg>' : '';
	}
	$icons = bafw_icon_paths();
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="bafw-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * URL of a custom icon ("custom-<attachment id>"), or empty.
 *
 * @param string $name Icon name.
 * @return string
 */
function bafw_custom_icon_url( $name ) {
	$id = absint( substr( (string) $name, 7 ) );
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return '';
	}
	$mime = (string) get_post_mime_type( $id );
	if ( 0 !== strpos( $mime, 'image/' ) ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $id, 'thumbnail' );
	return $url ? $url : (string) wp_get_attachment_url( $id );
}

/**
 * Whether an icon name can be shown (library icon or a custom image icon).
 *
 * @param string $name Icon name.
 * @return bool
 */
function bafw_icon_exists( $name ) {
	return '' !== bafw_icon( (string) $name );
}

/**
 * Icon value from settings: a known icon, "none", or the fallback.
 *
 * @param string $name     Icon name.
 * @param string $fallback Fallback.
 * @return string
 */
function bafw_icon_value( $name, $fallback = '' ) {
	$name = (string) $name;
	return 'none' === $name || bafw_icon_exists( $name ) ? $name : $fallback;
}

/**
 * Icon names and their SVG, for the admin icon picker.
 *
 * @return array name => svg
 */
function bafw_icon_list() {
	$out = array();
	foreach ( array_keys( bafw_icon_paths() ) as $name ) {
		if ( in_array( $name, array( 'heart-full', 'close', 'prev', 'next' ), true ) ) {
			continue;
		}
		$out[ $name ] = bafw_icon( $name );
	}
	return $out;
}

/**
 * SVG paths of the icon library (Pro adds more with the bafw_icons filter).
 *
 * @return array name => SVG inner markup
 */
function bafw_icon_paths() {
	static $cache = null;
	if ( null !== $cache && did_action( 'init' ) ) {
		return $cache;
	}
	$icons = array(
		'heart'      => '<path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 2.9 4.5 6.6 4.1c2.1-.2 3.9.9 5.4 2.8 1.5-1.9 3.3-3 5.4-2.8 3.7.4 5.7 4.3 4.2 7.7C19.5 16.4 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'heart-full' => '<path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 2.9 4.5 6.6 4.1c2.1-.2 3.9.9 5.4 2.8 1.5-1.9 3.3-3 5.4-2.8 3.7.4 5.7 4.3 4.2 7.7C19.5 16.4 12 21 12 21z" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'eye'        => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/>',
		'compare'    => '<path d="M7 4 3 8l4 4M3 8h13M17 12l4 4-4 4M21 16H8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'close'      => '<path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'prev'       => '<path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'next'       => '<path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'swatch'     => '<circle cx="7" cy="8" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17" cy="8" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="16.5" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/>',
		'tag'        => '<path d="M3 12V4h8l10 10-8 8L3 12z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="7.5" cy="8.5" r="1.5" fill="currentColor"/>',
		'form' => '<path d="M5 3h14v18H5zM8 8h8M8 12h8M8 16h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'hash' => '<path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'users' => '<path d="M16 20v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 20v-1a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'percent' => '<path d="M19 5 5 19M7 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM17 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'currency' => '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'cart' => '<path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.8h8.2a2 2 0 0 0 2-1.6L21 8H6M10 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'lock' => '<path d="M6 11h12v10H6zM8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'calendar' => '<path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4M8 14h2M12 14h2M16 14h2M8 17h2M12 17h2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'gallery' => '<path d="M3 5h14v12H3zM7 21h14V9M3 14l4-4 4 4 2-2 4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'table' => '<path d="M3 4h18v16H3zM3 9h18M3 14h18M9 4v16M15 4v16" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'truck' => '<path d="M2 6h12v10H2zM14 9h4l4 4v3h-8M6 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM18 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'bag' => '<path d="M5 8h14l-1 13H6L5 8zM9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'basket' => '<path d="M3 10h18l-2 10H5L3 10zM8 10l4-6 4 6M9 14v3M15 14v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>',
		'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9L12 3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3zM9 12l2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>',
		'info' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 11v6M12 7.5v.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'question' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17v.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'crown' => '<path d="M3 7l4 4 5-6 5 6 4-4-2 12H5L3 7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'user' => '<path d="M20 21v-1a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5v1M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'video' => '<path d="M3 6h13v12H3zM16 10l5-3v10l-5-3" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'pen' => '<path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		'clock' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'mail' => '<path d="M3 5h18v14H3zM3 7l9 6 9-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'ruler' => '<path d="M3 17 17 3l4 4L7 21l-4-4zM7 13l2 2M10 10l2 2M13 7l2 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'tabs' => '<path d="M3 8h18v12H3zM3 8V4h6v4M9 4h6v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'play' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM10 8l6 4-6 4V8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'check' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12l3 3 5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'plus' => '<path d="M4 4h16v16H4zM12 8v8M8 12h8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'refresh' => '<path d="M21 12a9 9 0 0 1-15.4 6.4L3 16M3 12a9 9 0 0 1 15.4-6.4L21 8M21 3v5h-5M3 21v-5h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'file' => '<path d="M14 3H6v18h12V7l-4-4zM14 3v4h4M9 13h6M9 17h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'gift' => '<path d="M3 8h18v4H3zM5 12v9h14v-9M12 8v13M12 8S10.5 3 8 4s0 4 4 4zM12 8s1.5-5 4-4 0 4-4 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'trash'      => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
	);
	/**
	 * Icon library: name => SVG inner markup (24 x 24, stroke icons).
	 *
	 * @param array $icons Icons.
	 */
	$cache = (array) apply_filters( 'bafw_icons', $icons );
	return $cache;
}

/**
 * An icon as a CSS data URI (for mask-image), or empty.
 *
 * @param string $name Icon name.
 * @return string
 */
function bafw_icon_data_uri( $name ) {
	if ( 0 === strpos( (string) $name, 'custom-' ) ) {
		return bafw_custom_icon_url( $name );
	}
	$svg = bafw_icon( $name );
	if ( '' === $svg ) {
		return '';
	}
	$svg = str_replace( array( ' class="bafw-icon"', ' aria-hidden="true"', ' focusable="false"', 'currentColor' ), array( '', '', '', '#000' ), $svg );
	$svg = str_replace( '<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ', $svg );
	return 'data:image/svg+xml,' . rawurlencode( $svg );
}

/**
 * Allowed tags for bafw_icon() output, for wp_kses.
 *
 * @return array
 */
function bafw_svg_kses() {
	return array(
		'svg'    => array(
			'class'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'path'   => array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'image'  => array(
			'href'                => true,
			'width'               => true,
			'height'              => true,
			'preserveaspectratio' => true,
		),
		'circle' => array(
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		),
	);
}

/**
 * Allowed HTML for plugin markup returned by shortcodes: post HTML plus SVG icons and simple form controls.
 *
 * @return array
 */
function bafw_ui_kses() {
	static $allowed = null;
	if ( null !== $allowed ) {
		return $allowed;
	}
	$common  = array(
		'class'       => true,
		'id'          => true,
		'name'        => true,
		'value'       => true,
		'type'        => true,
		'title'       => true,
		'style'       => true,
		'hidden'      => true,
		'disabled'    => true,
		'required'    => true,
		'checked'     => true,
		'selected'    => true,
		'placeholder' => true,
		'min'         => true,
		'max'         => true,
		'step'        => true,
		'for'         => true,
		'role'        => true,
		'tabindex'    => true,
		'autocomplete' => true,
		'maxlength'   => true,
		'rows'        => true,
		'novalidate'  => true,
		'method'      => true,
		'action'      => true,
		'inputmode'   => true,
		'pattern'     => true,
		'aria-label'  => true,
		'aria-hidden' => true,
		'aria-pressed' => true,
		'aria-haspopup' => true,
		'aria-live'   => true,
		'aria-selected' => true,
		'aria-expanded' => true,
		'data-*'      => true,
	);
	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( array( 'form', 'input', 'button', 'select', 'option', 'textarea', 'label', 'span', 'div', 'p', 'ul', 'li', 'a', 'img', 'table', 'tr', 'td', 'th', 'thead', 'tbody', 'template', 'strong', 'bdi', 'del', 'ins' ) as $tag ) {
		$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $common );
	}
	$allowed['a']   = array_merge( $allowed['a'], array( 'href' => true, 'rel' => true, 'target' => true ) );
	$allowed['img'] = array_merge( $allowed['img'], array( 'src' => true, 'srcset' => true, 'sizes' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true, 'decoding' => true ) );
	$allowed        = array_merge( $allowed, bafw_svg_kses() );
	return $allowed;
}

/**
 * Allowed HTML for WooCommerce checkout and order markup shown inside plugin shortcodes:
 * the plugin markup list plus the form parts WooCommerce and payment gateways print.
 *
 * @return array
 */
function bafw_checkout_kses() {
	static $allowed = null;
	if ( null !== $allowed ) {
		return $allowed;
	}
	$allowed = bafw_ui_kses();
	$extra   = array(
		'class'            => true,
		'id'               => true,
		'style'            => true,
		'hidden'           => true,
		'role'             => true,
		'aria-describedby' => true,
		'aria-required'    => true,
		'aria-invalid'     => true,
		'aria-label'       => true,
		'aria-hidden'      => true,
		'data-*'           => true,
	);
	foreach ( array( 'fieldset', 'legend', 'noscript', 'abbr', 'small', 'h2', 'h3', 'section', 'header', 'footer', 'dl', 'dt', 'dd', 'tfoot', 'address', 'mark' ) as $tag ) {
		$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $extra );
	}
	foreach ( array( 'input', 'select', 'textarea', 'button', 'form', 'label', 'option' ) as $tag ) {
		$allowed[ $tag ] = array_merge(
			$allowed[ $tag ],
			$extra,
			array(
				'readonly'     => true,
				'autofocus'    => true,
				'multiple'     => true,
				'size'         => true,
				'enctype'      => true,
				'formnovalidate' => true,
				'cols'         => true,
				'wrap'         => true,
				'spellcheck'   => true,
			)
		);
	}
	$allowed['iframe'] = array(
		'src'             => true,
		'title'           => true,
		'width'           => true,
		'height'          => true,
		'frameborder'     => true,
		'allow'           => true,
		'allowfullscreen' => true,
		'loading'         => true,
		'class'           => true,
		'id'              => true,
		'name'            => true,
		'style'           => true,
	);
	return $allowed;
}

/**
 * Parts of a style group. A preset name (button, box, text, accent) or a list of names and part arrays.
 * Each part: label, type (color or number), state (normal or hover), prop (CSS property), sel (extra selector, optional), max.
 *
 * @param string|array $parts Preset or parts.
 * @return array
 */
function bafw_style_parts( $parts ) {
	$lib = array(
		'bg'           => array( 'label' => __( 'Background', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'normal', 'prop' => 'background' ),
		'text'         => array( 'label' => __( 'Text', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'normal', 'prop' => 'color' ),
		'border_color' => array( 'label' => __( 'Border', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'normal', 'prop' => 'border-color' ),
		'border_width' => array( 'label' => __( 'Border size', 'bright-addons-for-woocommerce' ), 'type' => 'number', 'state' => 'normal', 'prop' => 'border-width', 'max' => 10 ),
		'radius'       => array( 'label' => __( 'Corner radius', 'bright-addons-for-woocommerce' ), 'type' => 'number', 'state' => 'normal', 'prop' => 'border-radius', 'max' => 60 ),
		'font_size'    => array( 'label' => __( 'Text size', 'bright-addons-for-woocommerce' ), 'type' => 'number', 'state' => 'normal', 'prop' => 'font-size', 'max' => 40 ),
		'hover_bg'     => array( 'label' => __( 'Background', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'hover', 'prop' => 'background' ),
		'hover_text'   => array( 'label' => __( 'Text', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'hover', 'prop' => 'color' ),
		'hover_border' => array( 'label' => __( 'Border', 'bright-addons-for-woocommerce' ), 'type' => 'color', 'state' => 'hover', 'prop' => 'border-color' ),
	);
	$presets = array(
		'button' => array( 'bg', 'text', 'border_color', 'border_width', 'radius', 'font_size', 'hover_bg', 'hover_text', 'hover_border' ),
		'box'    => array( 'bg', 'text', 'border_color', 'border_width', 'radius' ),
		'hoverbox' => array( 'bg', 'text', 'border_color', 'border_width', 'radius', 'hover_bg', 'hover_text', 'hover_border' ),
		'text'   => array( 'text', 'font_size' ),
	);
	if ( is_string( $parts ) ) {
		$parts = isset( $presets[ $parts ] ) ? $presets[ $parts ] : $presets['button'];
	}
	$out = array();
	foreach ( (array) $parts as $key => $part ) {
		if ( is_string( $part ) && isset( $lib[ $part ] ) ) {
			$out[ $part ] = $lib[ $part ];
		} elseif ( is_array( $part ) ) {
			$out[ $key ] = $part;
		}
	}
	foreach ( $out as $key => $part ) {
		$out[ $key ] = wp_parse_args(
			$part,
			array(
				'type'  => 'color',
				'state' => 'normal',
				'prop'  => 'color',
				'sel'   => '',
				'max'   => 60,
			)
		);
	}
	return $out;
}

/**
 * CSS for a saved style group.
 *
 * @param array        $value    Saved values.
 * @param string       $selector Selector.
 * @param string       $hover    Hover selector (empty = selector with :hover and :focus).
 * @param string|array $parts    Parts (as for bafw_style_parts()).
 * @return string
 */
function bafw_style_css( $value, $selector, $hover = '', $parts = 'button' ) {
	if ( ! is_array( $value ) || ! $value ) {
		return '';
	}
	$hover = '' !== $hover ? $hover : implode( ',', array_map( static function ( $s ) { return trim( $s ) . ':hover,' . trim( $s ) . ':focus-visible'; }, explode( ',', $selector ) ) );
	$rules = array();
	foreach ( bafw_style_parts( $parts ) as $key => $part ) {
		if ( ! isset( $value[ $key ] ) || '' === (string) $value[ $key ] ) {
			continue;
		}
		$v = 'color' === $part['type'] ? sanitize_hex_color( (string) $value[ $key ] ) : absint( $value[ $key ] ) . 'px';
		if ( ! $v ) {
			continue;
		}
		$sel = '' !== $part['sel'] ? $part['sel'] : ( 'hover' === $part['state'] ? $hover : $selector );
		$sel = implode( ',', array_map( static function ( $s ) { return 'html:root ' . trim( $s ); }, explode( ',', $sel ) ) );
		$decl = $part['prop'] . ':' . $v . '!important;';
		if ( 'border-width' === $part['prop'] ) {
			$decl .= 'border-style:solid!important;';
		}
		$rules[ $sel ] = ( isset( $rules[ $sel ] ) ? $rules[ $sel ] : '' ) . $decl;
	}
	$css = '';
	foreach ( $rules as $sel => $decl ) {
		$css .= $sel . '{' . $decl . '}';
	}
	return $css;
}

/**
 * Read a list of product IDs from a cookie.
 *
 * @param string $name Cookie name.
 * @param int    $max  Maximum number of IDs.
 * @return int[]
 */
function bafw_cookie_ids( $name, $max = 100 ) {
	if ( empty( $_COOKIE[ $name ] ) ) {
		return array();
	}

	$raw = sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) );
	$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );

	return array_slice( array_values( array_unique( $ids ) ), 0, $max );
}

/**
 * Set a cookie holding a list of product IDs.
 *
 * @param string $name Cookie name.
 * @param int[]  $ids  Product IDs.
 */
function bafw_set_cookie_ids( $name, $ids ) {
	$value = implode( ',', array_map( 'absint', $ids ) );

	if ( headers_sent() ) {
		return;
	}

	setcookie(
		$name,
		$value,
		array(
			'expires'  => $value ? time() + 30 * DAY_IN_SECONDS : time() - HOUR_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		)
	);
	$_COOKIE[ $name ] = $value;
}

/**
 * Whether a product can be shown to the current visitor.
 *
 * @param WC_Product|false|null $product Product.
 * @return bool
 */
function bafw_product_is_public( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	$status = $product->get_status();

	if ( post_password_required( $product->get_id() ) ) {
		return false;
	}

	if ( 'publish' === $status ) {
		return true;
	}

	return 'private' === $status && current_user_can( 'read_private_products' );
}

/**
 * URL of a WooCommerce AJAX endpoint.
 *
 * @param string $action Action name without prefix.
 * @return string
 */
function bafw_ajax_url( $action ) {
	return WC_AJAX::get_endpoint( 'bafw_' . $action );
}

/**
 * Hidden nonce field for the extra product fields (add-ons, gift card) inside the add to cart form.
 * The field has no id, so it can appear in more than one product form on a page.
 *
 * @return string
 */
function bafw_cart_nonce_input() {
	return '<input type="hidden" name="bafw_cart_nonce" value="' . esc_attr( wp_create_nonce( 'bafw-cart-fields' ) ) . '">';
}

/**
 * Render a "Pro" pill used in admin screens.
 *
 * @return string
 */
function bafw_pro_tag() {
	return '<span class="bafw-tag bafw-tag--pro">' . esc_html__( 'Pro', 'bright-addons-for-woocommerce' ) . '</span>';
}

/**
 * Where a product grid is: 'related' for related, up-sell and cross-sell lists, 'shop' for every other grid.
 *
 * @return string
 */
function bafw_grid_context() {
	$name = function_exists( 'wc_get_loop_prop' ) ? (string) wc_get_loop_prop( 'name' ) : '';
	if ( in_array( $name, array( 'related', 'up-sells', 'cross-sells' ), true ) ) {
		return 'related';
	}
	if ( ( function_exists( 'is_product' ) && is_product() ) || ( function_exists( 'is_cart' ) && is_cart() ) ) {
		return 'related';
	}
	return 'shop';
}

/**
 * Should a feature show in product grids? The main product on its own page always counts as "yes".
 * Pro reads the Shop grid switches through the bafw_grid_on filter.
 *
 * @param string         $key     Feature key (badges, wishlist, quick_view, compare, swatches, countdown, buy_now, video, subscriptions, bookings, gift_cards, pre_orders).
 * @param WC_Product|int $product Product or ID (optional).
 * @return bool
 */
function bafw_grid_on( $key, $product = null ) {
	$id = $product instanceof WC_Product ? $product->get_id() : absint( $product );
	if ( $id && function_exists( 'is_product' ) && is_product() && get_queried_object_id() === $id && '' === (string) wc_get_loop_prop( 'name' ) ) {
		return true;
	}
	return (bool) apply_filters( 'bafw_grid_on', true, $key, bafw_grid_context(), $id );
}
