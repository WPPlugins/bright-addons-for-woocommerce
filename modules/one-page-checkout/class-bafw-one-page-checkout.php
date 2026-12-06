<?php
/**
 * One Page Checkout module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pick products and pay on one page.
 */
class BAFW_One_Page_Checkout extends BAFW_Module {

	/**
	 * Whether the current page shows a one page checkout.
	 *
	 * @var bool|null
	 */
	protected $is_opc = null;

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'one_page_checkout';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'One Page Checkout', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Product choice and checkout on one page: for landing pages, events and single-product stores.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'bolt';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Two-column layout: products beside the checkout', 'bright-addons-for-woocommerce' ),
			__( 'Add the product automatically when the page opens', 'bright-addons-for-woocommerce' ),
			__( 'Empty the cart first, for single-offer pages', 'bright-addons-for-woocommerce' ),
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
				'type' => 'bafw_html',
				'id'   => $this->opt( 'help' ),
				'title' => __( 'How to use', 'bright-addons-for-woocommerce' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Add the shortcode to any page, with the product IDs to offer:', 'bright-addons-for-woocommerce' ) . '</p>';
					echo '<p><code>[bafw_one_page_checkout products="12,34,56"]</code></p>';
					echo '<p>' . esc_html__( 'Or tick "One page checkout" on a product (Product data > Bright Addons) to show the checkout under that product.', 'bright-addons-for-woocommerce' ) . '</p>';
					echo '<p>' . esc_html__( 'This module uses the classic checkout form, so it works the same on every theme.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
			array(
				'title'   => __( 'Heading above the checkout', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'heading' ),
				'type'    => 'text',
				'default' => __( 'Your details', 'bright-addons-for-woocommerce' ),
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_shortcode( 'bafw_one_page_checkout', array( $this, 'shortcode' ) );
		add_filter( 'woocommerce_is_checkout', array( $this, 'is_checkout' ) );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'product_checkout' ), 5 );
		add_filter( 'render_block_woocommerce/product-details', array( $this, 'block_product_checkout' ), 10, 3 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'stay_on_page' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'woocommerce_after_order_notes', array( $this, 'hidden_field' ) );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'review_thumb' ), 20, 3 );
	}

	/**
	 * In the order review of a one page checkout (also when WooCommerce refreshes it).
	 *
	 * @return bool
	 */
	protected function in_review() {
		return did_action( 'woocommerce_review_order_before_cart_contents' ) && $this->is_opc_request();
	}

	/**
	 * A one page checkout page, or WooCommerce refreshing its order review.
	 *
	 * @return bool
	 */
	public function is_opc_request() {
		if ( $this->page_has_opc() ) {
			return true;
		}
		if ( ! wp_doing_ajax() ) {
			return false;
		}
		// WooCommerce's own order review nonce, sent with every update_order_review request.
		$nonce_value = isset( $_POST['security'] ) ? sanitize_key( wp_unslash( $_POST['security'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'update-order-review' ) ) {
			return false;
		}
		// Sanitized right away. Only the plugin's own flag (bafw_opc=1) is looked for; nothing else is parsed or used.
		$post_data = isset( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ? sanitize_text_field( wp_unslash( $_POST['post_data'] ) ) : '';
		if ( '' === $post_data ) {
			return false;
		}
		return 1 === preg_match( '/(?:^|&)bafw_opc=1(?:&|$)/', $post_data );
	}

	/**
	 * Hidden field in the checkout form.
	 */
	public function hidden_field() {
		if ( $this->page_has_opc() ) {
			echo '<input type="hidden" name="bafw_opc" value="1">';
		}
	}

	/**
	 * Product image in "Your order".
	 *
	 * @param string $name Name HTML.
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 * @return string
	 */
	public function review_thumb( $name, $item, $key ) {
		if ( ! $this->in_review() || empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
			return $name;
		}
		return '<span class="bafw-opc__thumb">' . wp_kses_post( $item['data']->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</span>' . $name;
	}

	/**
	 * Whether this page has a one page checkout.
	 *
	 * @return bool
	 */
	public function page_has_opc() {
		if ( null !== $this->is_opc ) {
			return $this->is_opc;
		}
		$this->is_opc = false;
		if ( is_admin() || wp_doing_ajax() || ! did_action( 'wp' ) ) {
			return false;
		}
		if ( is_product() ) {
			$this->is_opc = 'yes' === get_post_meta( get_queried_object_id(), '_bafw_opc', true );
		} elseif ( is_singular() ) {
			$post         = get_post( get_queried_object_id() );
			$this->is_opc = $post && has_shortcode( (string) $post->post_content, 'bafw_one_page_checkout' );
		}
		return $this->is_opc;
	}

	/**
	 * Load WooCommerce's checkout scripts on these pages.
	 *
	 * @param bool $is Is checkout.
	 * @return bool
	 */
	public function is_checkout( $is ) {
		return $is || $this->page_has_opc();
	}

	/**
	 * Front end files.
	 */
	public function assets() {
		if ( ! $this->page_has_opc() ) {
			return;
		}
		$this->enqueue(
			array(
				'addUrl'    => WC_AJAX::get_endpoint( 'add_to_cart' ),
				'removeUrl' => WC_AJAX::get_endpoint( 'remove_from_cart' ),
				'i18n'      => array(
					'added'   => __( 'Added. Your order below is updated.', 'bright-addons-for-woocommerce' ),
					'removed' => __( 'Removed from your order.', 'bright-addons-for-woocommerce' ),
				),
			),
			'bafwOpc',
			array( 'jquery', 'bafw-frontend', 'wc-checkout' )
		);
	}

	/**
	 * After adding to the cart from a one page checkout product, stay on the page.
	 *
	 * @param string          $url     Redirect.
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public function stay_on_page( $url, $product = null ) {
		if ( $product instanceof WC_Product && 'yes' === $product->get_meta( '_bafw_opc' ) ) {
			return $product->get_permalink() . '#bafw-opc';
		}
		return $url;
	}

	/**
	 * Cart keys of a product.
	 *
	 * @param int $product_id Product.
	 * @return array key => quantity
	 */
	protected function in_cart( $product_id ) {
		$out = array();
		if ( WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $key => $item ) {
				if ( (int) $item['product_id'] === (int) $product_id ) {
					$out[ $key ] = (int) $item['quantity'];
				}
			}
		}
		return $out;
	}

	/**
	 * Checkout form markup.
	 *
	 * @return string
	 */
	protected function checkout_html() {
		$html = '<div class="bafw-opc__checkout" id="bafw-opc">';
		if ( '' !== trim( (string) $this->get( 'heading' ) ) ) {
			$html .= '<h2 class="bafw-opc__heading">' . esc_html( $this->get( 'heading' ) ) . '</h2>';
		}
		if ( WC()->cart && ! WC()->cart->is_empty() ) {
			$html .= do_shortcode( '[woocommerce_checkout]' );
		} else {
			$html .= '<p class="bafw-opc__empty">' . esc_html__( 'Choose a product above to start your order.', 'bright-addons-for-woocommerce' ) . '</p>';
		}
		return $html . '</div>';
	}

	/**
	 * [bafw_one_page_checkout products="1,2"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'products' => '',
				'layout'   => '',
			),
			$atts,
			'bafw_one_page_checkout'
		);
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}
		/**
		 * Before the one page checkout renders (Pro can add products or empty the cart).
		 *
		 * @param array $atts Attributes.
		 */
		do_action( 'bafw_opc_before', $atts );

		$ids  = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $atts['products'] ) ) ), 0, 30 );
		$rows = '';
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! bafw_product_is_public( $product ) ) {
				continue;
			}
			$in_cart = $this->in_cart( $product->get_id() );
			$rows   .= '<li class="bafw-opc__item' . ( $in_cart ? ' is-in-cart' : '' ) . '">';
			$rows   .= '<span class="bafw-opc__img">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</span>';
			$rows   .= '<span class="bafw-opc__info"><strong>' . esc_html( $product->get_name() ) . '</strong><span class="bafw-opc__price">' . wp_kses_post( $product->get_price_html() ) . '</span></span>';
			if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
				if ( $in_cart ) {
					$rows .= '<button type="button" class="button bafw-opc__remove" data-key="' . esc_attr( (string) key( $in_cart ) ) . '">' . esc_html__( 'Remove', 'bright-addons-for-woocommerce' ) . '</button>';
				} else {
					$rows .= '<button type="button" class="button alt bafw-opc__add" data-product="' . esc_attr( (string) $product->get_id() ) . '">' . esc_html__( 'Add', 'bright-addons-for-woocommerce' ) . '</button>';
				}
			} elseif ( $product->is_in_stock() ) {
				$rows .= '<a class="button" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'Choose options', 'bright-addons-for-woocommerce' ) . '</a>';
			} else {
				$rows .= '<span class="bafw-stock out-of-stock">' . esc_html__( 'Out of stock', 'bright-addons-for-woocommerce' ) . '</span>';
			}
			$rows .= '</li>';
		}

		/**
		 * Wrapper classes (Pro adds layouts).
		 *
		 * @param array $classes Classes.
		 * @param array $atts    Attributes.
		 */
		$classes = (array) apply_filters( 'bafw_opc_classes', array( 'woocommerce', 'bafw-opc' ), $atts );
		$html    = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		if ( $rows ) {
			$html .= '<ul class="bafw-opc__products">' . $rows . '</ul>';
		}
		$html .= $this->checkout_html() . '</div>';
		return wp_kses( $html, bafw_checkout_kses() );
	}

	/**
	 * Checkout below a product (classic themes).
	 */
	public function product_checkout() {
		global $product;
		if ( wp_is_block_theme() || ! $product instanceof WC_Product || 'yes' !== $product->get_meta( '_bafw_opc' ) ) {
			return;
		}
		do_action( 'bafw_opc_before', array( 'products' => (string) $product->get_id() ) );
		echo wp_kses( '<div class="woocommerce bafw-opc bafw-opc--product">' . $this->checkout_html() . '</div>', bafw_checkout_kses() );
	}

	/**
	 * Checkout below a product (block themes).
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_product_checkout( $content ) {
		if ( ! is_product() ) {
			return $content;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || 'yes' !== $product->get_meta( '_bafw_opc' ) || ! BAFW_Buttons::once( 'opc', $product->get_id() ) ) {
			return $content;
		}
		do_action( 'bafw_opc_before', array( 'products' => (string) $product->get_id() ) );
		return wp_kses( '<div class="woocommerce bafw-opc bafw-opc--product">' . $this->checkout_html() . '</div>', bafw_checkout_kses() ) . $content;
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_opc',
				'label'       => __( 'One page checkout', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Show the checkout form under this product, so shoppers buy without leaving the page', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_opc' ) ? 'yes' : 'no',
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
		$product->update_meta_data( '_bafw_opc', isset( $_POST['_bafw_opc'] ) ? 'yes' : 'no' );
	}
}
