<?php
/**
 * Wishlist module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product wishlist for shoppers and guests.
 */
class BAFW_Wishlist extends BAFW_Module {

	const META   = '_bafw_wishlist';
	const COOKIE = 'bafw_wishlist';
	const MAX    = 100;

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'wishlist';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Wishlist', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Shoppers save products to a wishlist page and come back to buy them later. Works for guests too.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'heart';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Share the wishlist with a link and social buttons', 'bright-addons-for-woocommerce' ),
			__( 'Add all to cart in one click', 'bright-addons-for-woocommerce' ),
			__( 'Wishlist tab in My Account', 'bright-addons-for-woocommerce' ),
			__( 'Button styles: Icon only, Icon + Text or Custom text', 'bright-addons-for-woocommerce' ),
			__( 'Your own icon, colors and hover effects', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	protected function fields() {
		return array(
			array(
				'title'    => __( 'Wishlist page', 'bright-addons-for-woocommerce' ),
				'desc'     => __( 'Page that shows the wishlist. It needs the [bafw_wishlist] shortcode.', 'bright-addons-for-woocommerce' ),
				'id'       => $this->opt( 'page' ),
				'type'     => 'single_select_page',
				'default'  => '',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Button on product pages', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'single_position' ),
				'type'    => 'select',
				'default' => 'after_cart',
				'options' => array(
					'after_cart' => __( 'Under the Add to cart button', 'bright-addons-for-woocommerce' ),
					'after_meta' => __( 'After the product meta', 'bright-addons-for-woocommerce' ),
					'hide'       => __( 'Hide (use the [bafw_buttons] shortcode)', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button on shop pages', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'loop_position' ),
				'type'    => 'select',
				'default' => 'image',
				'options' => array(
					'image'      => __( 'Heart icon on the product image', 'bright-addons-for-woocommerce' ),
					'after_cart' => __( 'Under the Add to cart button', 'bright-addons-for-woocommerce' ),
					'hide'       => __( 'Hide', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button_text' ),
				'type'    => 'text',
				'default' => __( 'Add to wishlist', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Text when added', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'added_text' ),
				'type'    => 'text',
				'default' => __( 'In your wishlist', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Guests', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Let visitors who are not logged in use the wishlist (saved in their browser for 30 days, moved to their account when they log in)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'guests' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Remove after adding to cart', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Remove a product from the wishlist when it is added to the cart from the wishlist page', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'remove_on_cart' ),
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'   => __( 'Button color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'color' ),
				'type'    => 'color',
				'default' => '#6a4dff',
				'css'     => 'width:6em;',
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'bafw_loop_buttons_image', array( $this, 'loop_image_button' ), 10, 2 );
		add_filter( 'bafw_loop_buttons_after_cart', array( $this, 'loop_after_button' ), 10, 2 );
		add_filter( 'bafw_single_buttons_after_cart', array( $this, 'single_after_cart' ), 10, 2 );
		add_filter( 'bafw_single_buttons_after_meta', array( $this, 'single_after_meta' ), 10, 2 );
		add_filter( 'bafw_frontend_data', array( $this, 'frontend_data' ) );
		add_filter( 'bafw_inline_css', array( $this, 'inline_css' ) );
		add_action( 'wc_ajax_bafw_wishlist_toggle', array( $this, 'ajax_toggle' ) );
		add_action( 'wp_login', array( $this, 'merge_guest_list' ), 10, 2 );
		add_shortcode( 'bafw_wishlist', array( $this, 'shortcode_page' ) );
		add_shortcode( 'bafw_wishlist_count', array( $this, 'shortcode_count' ) );
		add_shortcode( 'bafw_wishlist_button', array( $this, 'shortcode_button' ) );
		add_action( 'template_redirect', array( $this, 'handle_remove_link' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'maybe_remove_after_cart' ), 10, 2 );
	}

	/* ------------------------------------------------------------------ */
	/* Storage                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Product IDs in the current visitor's wishlist.
	 *
	 * @return int[]
	 */
	public function get_ids() {
		if ( is_user_logged_in() ) {
			$ids = get_user_meta( get_current_user_id(), self::META, true );
			$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
		} elseif ( $this->on( 'guests' ) ) {
			$ids = bafw_cookie_ids( self::COOKIE, self::MAX );
		} else {
			$ids = array();
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Save the current visitor's wishlist.
	 *
	 * @param int[] $ids Product IDs.
	 */
	public function set_ids( $ids ) {
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, self::MAX );

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META, $ids );
		} else {
			bafw_set_cookie_ids( self::COOKIE, $ids );
		}
	}

	/**
	 * Move the guest wishlist into the account on login.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public function merge_guest_list( $login, $user ) {
		$guest = bafw_cookie_ids( self::COOKIE, self::MAX );
		if ( ! $guest || ! $user instanceof WP_User ) {
			return;
		}

		$saved = get_user_meta( $user->ID, self::META, true );
		$saved = is_array( $saved ) ? array_map( 'absint', $saved ) : array();
		$ids   = array_slice( array_values( array_unique( array_merge( $saved, $guest ) ) ), 0, self::MAX );

		update_user_meta( $user->ID, self::META, $ids );
		bafw_set_cookie_ids( self::COOKIE, array() );
	}

	/**
	 * Whether the visitor can use the wishlist.
	 *
	 * @return bool
	 */
	public function can_use() {
		return is_user_logged_in() || $this->on( 'guests' );
	}

	/**
	 * Wishlist page URL.
	 *
	 * @return string
	 */
	public function page_url() {
		$page = absint( $this->get( 'page' ) );
		return $page ? get_permalink( $page ) : '';
	}

	/* ------------------------------------------------------------------ */
	/* Buttons                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Whether the button is hidden for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	protected function hidden_for( $product ) {
		return 'yes' === $product->get_meta( '_bafw_hide_wishlist' );
	}

	/**
	 * Button markup.
	 *
	 * @param WC_Product $product Product.
	 * @param bool       $icon_only Icon only.
	 * @return string
	 */
	public function button( $product, $icon_only = false ) {
		if ( ! $product instanceof WC_Product || $this->hidden_for( $product ) ) {
			return '';
		}

		/**
		 * Wishlist button look (Pro: style, icon, extra classes).
		 *
		 * @param array      $args      icon_only, icon, icon_on, show_icon, class.
		 * @param WC_Product $product   Product.
		 * @param bool       $on_image  Whether this is the icon button on a product image.
		 */
		$look = (array) apply_filters(
			'bafw_wishlist_button_args',
			array(
				'icon_only' => $icon_only,
				'icon'      => 'heart',
				'icon_on'   => 'heart-full',
				'show_icon' => true,
				'class'     => $icon_only ? '' : 'bafw-wishlist-btn--outline',
			),
			$product,
			$icon_only
		);
		$icon_only = ! empty( $look['icon_only'] );
		$icon_off  = $look['show_icon'] || $icon_only ? '<span class="bafw-icon-off">' . wp_kses( bafw_icon( (string) $look['icon'] ), bafw_svg_kses() ) . '</span><span class="bafw-icon-on">' . wp_kses( bafw_icon( (string) $look['icon_on'] ), bafw_svg_kses() ) . '</span>' : '';

		$id     = $product->get_id();
		$active = in_array( $id, $this->get_ids(), true );
		$text   = $active ? $this->get( 'added_text' ) : $this->get( 'button_text' );
		$class  = 'bafw-btn bafw-wishlist-btn' . ( $icon_only ? ' bafw-btn--icon' : '' ) . ( $active ? ' is-active' : '' ) . ( empty( $look['class'] ) ? '' : ' ' . $look['class'] );
		$attrs  = sprintf(
			' type="button" class="%1$s" data-product="%2$d" aria-pressed="%3$s" aria-label="%4$s" data-text-add="%5$s" data-text-added="%6$s"',
			esc_attr( $class ),
			$id,
			$active ? 'true' : 'false',
			esc_attr( $this->get( 'button_text' ) . ': ' . $product->get_name() ),
			esc_attr( $this->get( 'button_text' ) ),
			esc_attr( $this->get( 'added_text' ) )
		);

		if ( ! $this->can_use() ) {
			$url = wc_get_page_permalink( 'myaccount' );
			return '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class . ' bafw-wishlist-login' ) . '" title="' . esc_attr__( 'Log in to use your wishlist', 'bright-addons-for-woocommerce' ) . '">' . $icon_off . ( $icon_only ? '' : '<span class="bafw-btn__text">' . esc_html( $this->get( 'button_text' ) ) . '</span>' ) . '</a>';
		}

		$html  = '<button' . $attrs . '>';
		$html .= $icon_off;
		if ( ! $icon_only ) {
			$html .= '<span class="bafw-btn__text">' . esc_html( $text ) . '</span>';
		}
		$html .= '</button>';

		return $html;
	}

	/**
	 * Loop: on the image.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_image_button( $buttons, $product ) {
		if ( 'image' === $this->get( 'loop_position' ) ) {
			$buttons['wishlist'] = $this->button( $product, true );
		}
		return $buttons;
	}

	/**
	 * Loop: under Add to cart.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_after_button( $buttons, $product ) {
		if ( 'after_cart' === $this->get( 'loop_position' ) ) {
			$buttons['wishlist'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * Product page: under Add to cart.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function single_after_cart( $buttons, $product ) {
		$position = $this->get( 'single_position' );
		if ( 'after_cart' === $position || ( 'hide' === $position && BAFW_Buttons::in_shortcode() ) ) {
			$buttons['wishlist'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * Product page: after meta.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function single_after_meta( $buttons, $product ) {
		if ( 'after_meta' === $this->get( 'single_position' ) ) {
			$buttons['wishlist'] = $this->button( $product );
		}
		return $buttons;
	}

	/* ------------------------------------------------------------------ */
	/* Front end data                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * Script data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function frontend_data( $data ) {
		$data['wishlist'] = array(
			'endpoint' => bafw_ajax_url( 'wishlist_toggle' ),
			'nonce'    => is_user_logged_in() ? wp_create_nonce( 'bafw-wishlist' ) : '',
			'loggedIn' => is_user_logged_in(),
			'ids'      => is_user_logged_in() ? $this->get_ids() : array(),
			'cookie'   => self::COOKIE,
			'pageUrl'  => $this->page_url(),
			'removeOnCart' => $this->on( 'remove_on_cart' ),
			'i18n'     => array(
				'added'   => __( 'Added to your wishlist.', 'bright-addons-for-woocommerce' ),
				'removed' => __( 'Removed from your wishlist.', 'bright-addons-for-woocommerce' ),
				'view'    => __( 'View wishlist', 'bright-addons-for-woocommerce' ),
			),
		);
		return $data;
	}

	/**
	 * Button color.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function inline_css( $css ) {
		$color = sanitize_hex_color( $this->get( 'color' ) );
		if ( $color ) {
			$css .= ':root{--bafw-wishlist:' . $color . ';}';
		}
		return $css;
	}

	/* ------------------------------------------------------------------ */
	/* AJAX                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Add or remove a product.
	 */
	public function ajax_toggle() {
		if ( is_user_logged_in() ) {
			check_ajax_referer( 'bafw-wishlist', 'nonce' );
		} elseif ( ! $this->on( 'guests' ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to use the wishlist.', 'bright-addons-for-woocommerce' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above for logged-in users; guests only change their own browser cookie.
		$id      = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
		$product = $id ? wc_get_product( $id ) : null;

		if ( ! bafw_product_is_public( $product ) ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available.', 'bright-addons-for-woocommerce' ) ), 404 );
		}

		$ids = $this->get_ids();
		if ( in_array( $id, $ids, true ) ) {
			$ids   = array_values( array_diff( $ids, array( $id ) ) );
			$added = false;
		} else {
			if ( count( $ids ) >= self::MAX ) {
				wp_send_json_error( array( 'message' => __( 'Your wishlist is full.', 'bright-addons-for-woocommerce' ) ), 400 );
			}
			$ids[] = $id;
			$added = true;
		}

		$this->set_ids( $ids );

		wp_send_json_success(
			array(
				'added' => $added,
				'ids'   => $ids,
				'count' => count( $ids ),
			)
		);
	}

	/**
	 * Remove link on the wishlist page (works without JavaScript).
	 */
	public function handle_remove_link() {
		if ( ! isset( $_GET['bafw-remove'], $_GET['_wpnonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bafw-wishlist-remove' ) ) {
			return;
		}

		$id = absint( $_GET['bafw-remove'] );
		$this->set_ids( array_diff( $this->get_ids(), array( $id ) ) );

		wp_safe_redirect( remove_query_arg( array( 'bafw-remove', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Optionally remove a product once it is added to the cart from the wishlist page.
	 *
	 * @param string $cart_item_key Cart key.
	 * @param int    $product_id    Product.
	 */
	public function maybe_remove_after_cart( $cart_item_key, $product_id ) {
		if ( ! $this->on( 'remove_on_cart' ) ) {
			return;
		}
		$nonce_value = isset( $_REQUEST['bafw_wl_nonce'] ) ? sanitize_key( wp_unslash( $_REQUEST['bafw_wl_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-wishlist-cart' ) ) {
			return;
		}
		if ( empty( $_REQUEST['bafw_from_wishlist'] ) ) {
			return;
		}
		$this->set_ids( array_diff( $this->get_ids(), array( absint( $product_id ) ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Shortcodes                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * [bafw_wishlist_button id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => 0,
				'icon' => 'no',
			),
			$atts,
			'bafw_wishlist_button'
		);

		$product = absint( $atts['id'] ) ? wc_get_product( absint( $atts['id'] ) ) : null;
		if ( ! $product ) {
			global $product;
		}

		return $product instanceof WC_Product ? wp_kses( $this->button( $product, 'yes' === $atts['icon'] ), bafw_ui_kses() ) : '';
	}

	/**
	 * [bafw_wishlist_count] heart with the number of items, linking to the wishlist page.
	 *
	 * @return string
	 */
	public function shortcode_count() {
		$count = count( $this->get_ids() );
		$url   = $this->page_url();

		return wp_kses( '<a class="bafw-wishlist-count" href="' . esc_url( $url ? $url : home_url( '/' ) ) . '" aria-label="' . esc_attr__( 'Wishlist', 'bright-addons-for-woocommerce' ) . '">' . wp_kses( bafw_icon( 'heart' ), bafw_svg_kses() ) . '<span class="bafw-count" data-bafw-count="wishlist">' . esc_html( (string) $count ) . '</span></a>', bafw_ui_kses() );
	}

	/**
	 * [bafw_wishlist] page content.
	 *
	 * @return string
	 */
	public function shortcode_page() {
		/**
		 * Lets Pro show a shared wishlist instead of the visitor's own.
		 *
		 * @param array $context ids, shared (bool), owner (user id).
		 */
		$context = apply_filters(
			'bafw_wishlist_page_context',
			array(
				'ids'    => $this->get_ids(),
				'shared' => false,
				'owner'  => get_current_user_id(),
			)
		);

		$ids      = array_map( 'absint', (array) $context['ids'] );
		$shared   = ! empty( $context['shared'] );
		$products = array();

		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( bafw_product_is_public( $product ) ) {
				$products[] = $product;
			}
		}

		ob_start();

		echo '<div class="woocommerce bafw-wishlist' . ( $shared ? ' is-shared' : '' ) . '">';

		if ( ! $shared && ! $this->can_use() ) {
			echo '<p class="bafw-empty">' . esc_html__( 'Please log in to see your wishlist.', 'bright-addons-for-woocommerce' ) . ' <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in', 'bright-addons-for-woocommerce' ) . '</a></p></div>';
			return wp_kses( ob_get_clean(), bafw_ui_kses() );
		}

		if ( ! $products ) {
			echo '<p class="bafw-empty">' . esc_html__( 'Your wishlist is empty.', 'bright-addons-for-woocommerce' ) . ' <a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Browse products', 'bright-addons-for-woocommerce' ) . '</a></p></div>';
			return wp_kses( ob_get_clean(), bafw_ui_kses() );
		}

		echo '<div class="bafw-wishlist-head"><h3 class="bafw-wishlist-head__title">' . wp_kses( bafw_icon( 'heart' ), bafw_svg_kses() ) . esc_html__( 'My Wishlist', 'bright-addons-for-woocommerce' ) . '</h3><span class="bafw-wishlist-head__count">' . esc_html( sprintf( /* translators: %d: number of products */ _n( '%d item', '%d items', count( $products ), 'bright-addons-for-woocommerce' ), count( $products ) ) ) . '</span></div>';
		echo '<table class="bafw-table bafw-wishlist-table shop_table shop_table_responsive"><thead><tr>';
		echo '<th class="bafw-col-image"><span class="screen-reader-text">' . esc_html__( 'Image', 'bright-addons-for-woocommerce' ) . '</span></th>';
		echo '<th>' . esc_html__( 'Product', 'bright-addons-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Price', 'bright-addons-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Stock', 'bright-addons-for-woocommerce' ) . '</th>';
		echo '<th class="bafw-col-cart"><span class="screen-reader-text">' . esc_html__( 'Add to cart', 'bright-addons-for-woocommerce' ) . '</span></th>';
		if ( ! $shared ) {
			echo '<th class="bafw-col-remove"><span class="screen-reader-text">' . esc_html__( 'Remove', 'bright-addons-for-woocommerce' ) . '</span></th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $products as $product ) {
			$id   = $product->get_id();
			$link = $product->get_permalink();

			echo '<tr data-product="' . esc_attr( (string) $id ) . '">';

			echo '<td class="bafw-col-image"><a href="' . esc_url( $link ) . '">' . wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ) . '</a></td>';
			echo '<td data-title="' . esc_attr__( 'Product', 'bright-addons-for-woocommerce' ) . '"><a href="' . esc_url( $link ) . '">' . esc_html( $product->get_name() ) . '</a></td>';
			echo '<td data-title="' . esc_attr__( 'Price', 'bright-addons-for-woocommerce' ) . '">' . wp_kses_post( $product->get_price_html() ) . '</td>';
			echo '<td data-title="' . esc_attr__( 'Stock', 'bright-addons-for-woocommerce' ) . '">' . ( $product->is_in_stock() ? '<span class="bafw-stock in-stock">' . esc_html__( 'In stock', 'bright-addons-for-woocommerce' ) . '</span>' : '<span class="bafw-stock out-of-stock">' . esc_html__( 'Out of stock', 'bright-addons-for-woocommerce' ) . '</span>' ) . '</td>';
			echo wp_kses( '<td class="bafw-col-cart">' . $this->cart_button( $product ) . '</td>', bafw_ui_kses() );
			if ( ! $shared ) {
				$remove = wp_nonce_url( add_query_arg( 'bafw-remove', $id ), 'bafw-wishlist-remove' );
				echo '<td class="bafw-col-remove"><a href="' . esc_url( $remove ) . '" class="bafw-remove" data-product="' . esc_attr( (string) $id ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from wishlist', 'bright-addons-for-woocommerce' ), $product->get_name() ) ) . '">' . wp_kses( bafw_icon( 'trash' ), bafw_svg_kses() ) . '</a></td>';
			}
			echo '</tr>';
		}

		echo '</tbody></table>';

		/**
		 * After the wishlist table (Pro adds sharing and Add all to cart here).
		 *
		 * @param WC_Product[] $products Products.
		 * @param bool         $shared   Whether this is a shared wishlist.
		 */
		do_action( 'bafw_wishlist_after_table', $products, $shared );

		echo '</div>';

		return wp_kses( ob_get_clean(), bafw_ui_kses() );
	}

	/**
	 * Add to cart button for the wishlist table.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function cart_button( $product ) {
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			$url = add_query_arg(
				array(
					'add-to-cart'        => $product->get_id(),
					'bafw_from_wishlist' => 1,
					'bafw_wl_nonce'      => wp_create_nonce( 'bafw-wishlist-cart' ),
				),
				$this->page_url() ? $this->page_url() : $product->get_permalink()
			);
			return '<a href="' . esc_url( $url ) . '" data-quantity="1" data-product_id="' . esc_attr( (string) $product->get_id() ) . '" data-bafw_from_wishlist="1" data-bafw_wl_nonce="' . esc_attr( wp_create_nonce( 'bafw-wishlist-cart' ) ) . '" class="button add_to_cart_button ajax_add_to_cart bafw-wl-cart" rel="nofollow">' . esc_html( $product->add_to_cart_text() ) . '</a>';
		}

		return '<a href="' . esc_url( $product->get_permalink() ) . '" class="button">' . esc_html( $product->is_in_stock() ? __( 'Select options', 'bright-addons-for-woocommerce' ) : __( 'Read more', 'bright-addons-for-woocommerce' ) ) . '</a>';
	}

	/* ------------------------------------------------------------------ */
	/* Product tab                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_hide_wishlist',
				'label'       => __( 'Hide wishlist button', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Do not show the wishlist button for this product', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_hide_wishlist' ) ? 'yes' : 'no',
			)
		);
	}

	/**
	 * Save product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save_product( $product ) {
		$nonce_value = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'woocommerce_save_data' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$product->update_meta_data( '_bafw_hide_wishlist', isset( $_POST['_bafw_hide_wishlist'] ) ? 'yes' : 'no' );
	}
}
