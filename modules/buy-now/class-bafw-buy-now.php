<?php
/**
 * Buy Now module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * A "Buy now" button that goes straight to checkout.
 */
class BAFW_Buy_Now extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'buy_now';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Buy Now Button', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'A "Buy now" button next to Add to cart that skips the cart and opens the checkout.', 'bright-addons-for-woocommerce' );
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
			__( 'Sticky Add to cart bar while scrolling the product page', 'bright-addons-for-woocommerce' ),
			__( 'Buy now buttons on shop pages', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'text' ),
				'type'    => 'text',
				'default' => __( 'Buy now', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Empty the cart first', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Buy only this product (other cart items are removed)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'clear' ),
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
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'button' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect' ), 99 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'maybe_clear' ), 1 );
		add_filter( 'bafw_inline_css', array( $this, 'css' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
	}

	/**
	 * Whether this request is a Buy now.
	 *
	 * @return bool
	 */
	protected function is_buy_now() {
		$nonce_value = isset( $_REQUEST['bafw_buy_now_nonce'] ) ? sanitize_key( wp_unslash( $_REQUEST['bafw_buy_now_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-buy-now' ) ) {
			return false;
		}
		return ! empty( $_REQUEST['bafw_buy_now'] );
	}

	/**
	 * Button in the add to cart form.
	 */
	public function button() {
		global $product;
		if ( ! $product instanceof WC_Product || $product->is_type( array( 'external', 'grouped' ) ) || ! $product->is_purchasable() ) {
			return;
		}
		$classes = array( 'button', 'alt', 'bafw-buy-now' );
		if ( wp_is_block_theme() ) {
			$classes[] = 'wp-element-button';
		}
		if ( $product->is_type( 'variable' ) ) {
			$classes[] = 'disabled';
		}
		/**
		 * Buy now button classes (Pro: style, position, mobile).
		 *
		 * @param string[]   $classes Classes.
		 * @param WC_Product $product Product.
		 */
		$classes = (array) apply_filters( 'bafw_buy_now_classes', $classes, $product );
		/**
		 * Buy now button icon name (Pro: choose or hide it).
		 *
		 * @param string $icon Icon name from bafw_icon().
		 */
		$icon = (string) apply_filters( 'bafw_buy_now_icon', 'bolt' );
		echo '<button type="submit" name="bafw_buy_now" value="1" class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ) . '">';
		if ( '' !== $icon ) {
			echo '<span class="bafw-buy-now__icon" aria-hidden="true">' . wp_kses( bafw_icon( $icon ), bafw_svg_kses() ) . '</span>';
		}
		echo '<span class="bafw-buy-now__text">' . esc_html( $this->get( 'text' ) ) . '</span></button>';
		echo '<input type="hidden" name="bafw_buy_now_nonce" value="' . esc_attr( wp_create_nonce( 'bafw-buy-now' ) ) . '">';
		if ( $product->is_type( 'simple' ) ) {
			echo '<input type="hidden" name="add-to-cart" value="' . esc_attr( (string) $product->get_id() ) . '" class="bafw-buy-now-id" disabled>';
		}
	}

	/**
	 * Script.
	 */
	public function assets() {
		if ( is_product() ) {
			$this->enqueue();
		}
	}

	/**
	 * Go to checkout.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public function redirect( $url ) {
		if ( ! $this->is_buy_now() ) {
			return $url;
		}
		/**
		 * Where Buy now goes (Pro: cart or checkout).
		 *
		 * @param string $url Checkout address.
		 */
		return (string) apply_filters( 'bafw_buy_now_redirect', wc_get_checkout_url() );
	}

	/**
	 * Empty the cart before a Buy now.
	 *
	 * @param bool $passed Passed.
	 * @return bool
	 */
	public function maybe_clear( $passed ) {
		if ( $passed && $this->is_buy_now() && $this->on( 'clear' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			WC()->cart->empty_cart();
		}
		return $passed;
	}

	/**
	 * Color.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function css( $css ) {
		$color = sanitize_hex_color( $this->get( 'color' ) );
		return $color ? $css . ':root{--bafw-buy-now:' . $color . ';}' : $css;
	}
}
