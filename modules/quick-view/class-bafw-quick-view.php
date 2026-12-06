<?php
/**
 * Quick View module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product details and Add to cart in a popup.
 */
class BAFW_Quick_View extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'quick_view';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Quick View', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Shoppers open product details in a popup and add to cart without leaving the shop page.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'eye';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Image gallery with thumbnails', 'bright-addons-for-woocommerce' ),
			__( 'Previous and next product arrows', 'bright-addons-for-woocommerce' ),
			__( 'SKU, categories and tags in the popup', 'bright-addons-for-woocommerce' ),
			__( 'Gradient, solid or outlined Add to cart, your colors', 'bright-addons-for-woocommerce' ),
			__( 'Add to wishlist in the popup, layout and open animation', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Button on shop pages', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'loop_position' ),
				'type'    => 'select',
				'default' => 'image',
				'options' => array(
					'image'      => __( 'Eye icon on the product image', 'bright-addons-for-woocommerce' ),
					'after_cart' => __( 'Under the Add to cart button', 'bright-addons-for-woocommerce' ),
					'hide'       => __( 'Hide', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button_text' ),
				'type'    => 'text',
				'default' => __( 'Quick view', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'         => __( 'Show in the popup', 'bright-addons-for-woocommerce' ),
				'desc'          => __( 'Star rating', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'show_rating' ),
				'type'          => 'checkbox',
				'default'       => 'yes',
				'checkboxgroup' => 'start',
			),
			array(
				'desc'          => __( 'Short description', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'show_excerpt' ),
				'type'          => 'checkbox',
				'default'       => 'yes',
				'checkboxgroup' => '',
			),
			array(
				'desc'          => __( 'Add to cart', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'show_cart' ),
				'type'          => 'checkbox',
				'default'       => 'yes',
				'checkboxgroup' => '',
			),
			array(
				'desc'          => __( '"View full details" link', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'show_link' ),
				'type'          => 'checkbox',
				'default'       => 'yes',
				'checkboxgroup' => 'end',
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'bafw_loop_buttons_image', array( $this, 'loop_image_button' ), 20, 2 );
		add_filter( 'bafw_loop_buttons_after_cart', array( $this, 'loop_after_button' ), 20, 2 );
		add_filter( 'bafw_frontend_data', array( $this, 'frontend_data' ) );
		add_action( 'wc_ajax_bafw_quick_view', array( $this, 'ajax_view' ) );
		add_action( 'wc_ajax_bafw_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'scripts' ), 20 );
		add_shortcode( 'bafw_quick_view_button', array( $this, 'shortcode_button' ) );
	}

	/**
	 * The variation script is needed for variable products in the popup.
	 */
	public function scripts() {
		if ( is_shop() || is_product_taxonomy() || is_product() || is_front_page() || is_page() || is_search() ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
			/**
			 * Load the files other modules need inside the Quick View popup (for example Product Add-ons).
			 */
			do_action( 'bafw_quick_view_assets' );
		}
	}

	/**
	 * Button markup.
	 *
	 * @param WC_Product $product   Product.
	 * @param bool       $icon_only Icon only.
	 * @return string
	 */
	public function button( $product, $icon_only = false ) {
		if ( ! $product instanceof WC_Product || 'yes' === $product->get_meta( '_bafw_hide_quick_view' ) ) {
			return '';
		}

		$text = $this->get( 'button_text' );

		return sprintf(
			'<button type="button" class="%1$s" data-product="%2$d" aria-label="%3$s" aria-haspopup="dialog">%4$s%5$s</button>',
			esc_attr( 'bafw-btn bafw-qv-btn' . ( $icon_only ? ' bafw-btn--icon bafw-qv-btn--label' : '' ) ),
			$product->get_id(),
			esc_attr( $text . ': ' . $product->get_name() ),
			wp_kses( bafw_icon( 'eye' ), bafw_svg_kses() ),
			$icon_only ? '<span class="bafw-qv-btn__label" aria-hidden="true">' . esc_html( $text ) . '</span>' : '<span class="bafw-btn__text">' . esc_html( $text ) . '</span>'
		);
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
			$buttons['quick_view'] = $this->button( $product, true );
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
			$buttons['quick_view'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * [bafw_quick_view_button id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'   => 0,
				'icon' => 'no',
			),
			$atts,
			'bafw_quick_view_button'
		);
		$product = absint( $atts['id'] ) ? wc_get_product( absint( $atts['id'] ) ) : null;
		if ( ! $product ) {
			global $product;
		}
		return $product instanceof WC_Product ? wp_kses( $this->button( $product, 'yes' === $atts['icon'] ), bafw_ui_kses() ) : '';
	}

	/**
	 * Script data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function frontend_data( $data ) {
		$data['quickView'] = apply_filters(
			'bafw_quick_view_data',
			array(
				'endpoint' => bafw_ajax_url( 'quick_view' ),
				'cartUrl'  => bafw_ajax_url( 'add_to_cart' ),
				'nav'      => false,
				'i18n'     => array(
					'title' => __( 'Quick view', 'bright-addons-for-woocommerce' ),
					'prev'  => __( 'Previous product', 'bright-addons-for-woocommerce' ),
					'next'  => __( 'Next product', 'bright-addons-for-woocommerce' ),
					'added' => __( 'Added to your cart.', 'bright-addons-for-woocommerce' ),
					'cart'  => __( 'View cart', 'bright-addons-for-woocommerce' ),
				),
				'cartPage' => wc_get_cart_url(),
			)
		);
		return $data;
	}

	/**
	 * Popup content.
	 */
	public function ajax_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only product data.
		$id      = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
		$product = $id ? wc_get_product( $id ) : null;

		if ( ! bafw_product_is_public( $product ) || $product->is_type( 'variation' ) ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available.', 'bright-addons-for-woocommerce' ) ), 404 );
		}

		wp_send_json_success(
			array(
				'html' => $this->render( $product ),
				'id'   => $id,
			)
		);
	}

	/**
	 * Popup HTML.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function render( $product ) {
		global $post;

		$previous_post    = $post;
		$previous_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		$post = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Needed by WooCommerce templates; restored below.
		setup_postdata( $post );
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global product for its templates; restored below.

		$image_id = $product->get_image_id();
		$media    = '<div class="bafw-qv__main">' . ( $image_id ? wp_get_attachment_image( $image_id, 'woocommerce_single', false, array( 'class' => 'bafw-qv__img' ) ) : wc_placeholder_img( 'woocommerce_single', array( 'class' => 'bafw-qv__img' ) ) ) . '</div>';

		ob_start();
		?>
		<div class="bafw-qv product" data-product="<?php echo esc_attr( (string) $product->get_id() ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bafw-qv-cart' ) ); ?>">
			<div class="bafw-qv__media">
				<?php
				/**
				 * Popup images.
				 *
				 * @param string     $media   HTML.
				 * @param WC_Product $product Product.
				 */
				echo wp_kses( (string) apply_filters( 'bafw_quick_view_media', $media, $product ), bafw_ui_kses() );
				?>
			</div>
			<div class="bafw-qv__summary summary entry-summary">
				<h2 class="bafw-qv__title product_title"><?php echo esc_html( $product->get_name() ); ?></h2>
				<?php if ( $this->on( 'show_rating' ) && wc_review_ratings_enabled() && $product->get_rating_count() ) : ?>
					<div class="bafw-qv__rating"><?php echo wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ); ?></div>
				<?php endif; ?>
				<div class="bafw-qv__price price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
				<?php if ( $product->managing_stock() || ! $product->is_in_stock() ) : ?>
					<div class="bafw-qv__stock <?php echo esc_attr( $product->is_in_stock() ? 'in-stock' : 'out-of-stock' ); ?>"><?php echo wp_kses_post( wc_get_stock_html( $product ) ); ?></div>
				<?php endif; ?>
				<?php if ( $this->on( 'show_excerpt' ) && $product->get_short_description() ) : ?>
					<div class="bafw-qv__excerpt"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
				<?php endif; ?>
				<?php
				if ( $this->on( 'show_cart' ) ) {
					echo '<div class="bafw-qv__cart">';
					woocommerce_template_single_add_to_cart();
					echo '</div>';
				}

				$wishlist = bafw_module_enabled( 'wishlist' ) ? BAFW_Modules::get( 'wishlist' ) : null;
				/**
				 * Show the wishlist button in the popup (Pro setting).
				 *
				 * @param bool       $show    Show.
				 * @param WC_Product $product Product.
				 */
				if ( $wishlist && method_exists( $wishlist, 'button' ) && apply_filters( 'bafw_quick_view_wishlist', true, $product ) ) {
					echo wp_kses( '<div class="bafw-qv__wishlist">' . $wishlist->button( $product ) . '</div>', bafw_ui_kses() );
				}

				/**
				 * After the popup summary.
				 *
				 * @param WC_Product $product Product.
				 */
				do_action( 'bafw_quick_view_after_summary', $product );
				?>
				<?php if ( $this->on( 'show_link' ) ) : ?>
					<a class="bafw-qv__link" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'View full details', 'bright-addons-for-woocommerce' ); ?> &rarr;</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		$html = ob_get_clean();

		$post = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring.
		if ( $previous_post ) {
			setup_postdata( $previous_post );
		} else {
			wp_reset_postdata();
		}
		$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restoring WooCommerce's global product.

		return $html;
	}

	/**
	 * AJAX add to cart for simple and variable products in the popup.
	 */
	public function ajax_add_to_cart() {
		$nonce_value = isset( $_POST['bafw_qv_nonce'] ) ? sanitize_key( wp_unslash( $_POST['bafw_qv_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-qv-cart' ) ) {
			wp_send_json_error( array( 'message' => __( 'This page has expired. Please reload it and try again.', 'bright-addons-for-woocommerce' ) ), 403 );
		}
		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 1;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$variation    = array();

		foreach ( $_POST as $key => $value ) {
			$key = sanitize_title( wp_unslash( $key ) );
			if ( 0 === strpos( $key, 'attribute_' ) && is_scalar( $value ) ) {
				$variation[ $key ] = wc_clean( wp_unslash( $value ) );
			}
		}

		$product = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! bafw_product_is_public( $product ) || ! ( $product->is_type( 'simple' ) || $product->is_type( 'variable' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'This product can not be added here.', 'bright-addons-for-woocommerce' ) ), 400 );
		}

		$quantity = max( 1, $quantity );

		if ( $product->is_type( 'variable' ) && ! $variation_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose product options.', 'bright-addons-for-woocommerce' ) ), 400 );
		}

		/** This filter is documented in WooCommerce. */
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.

		if ( $passed && false !== WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) ) {
			do_action( 'woocommerce_ajax_added_to_cart', $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
			wc_clear_notices();
			WC_AJAX::get_refreshed_fragments();
			return;
		}

		$messages = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$messages[] = wp_strip_all_tags( isset( $notice['notice'] ) ? $notice['notice'] : '' );
		}
		wc_clear_notices();

		wp_send_json_error(
			array(
				'message' => $messages ? implode( ' ', $messages ) : __( 'Could not add this product to the cart.', 'bright-addons-for-woocommerce' ),
			),
			400
		);
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_hide_quick_view',
				'label'       => __( 'Hide quick view', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Do not show the quick view button for this product', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_hide_quick_view' ) ? 'yes' : 'no',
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
		$product->update_meta_data( '_bafw_hide_quick_view', isset( $_POST['_bafw_hide_quick_view'] ) ? 'yes' : 'no' );
	}
}
