<?php
/**
 * Custom Thank You Page module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Send customers to your own thank you page, or add a message to the default one.
 */
class BAFW_Thank_You extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'thank_you';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Custom Thank You Page', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Send customers to your own designed thank you page after checkout, or add a message and button to the default one.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'check';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Different pages per product, category or payment method', 'bright-addons-for-woocommerce' ),
			__( 'A coupon for the next order on the thank you page', 'bright-addons-for-woocommerce' ),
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
				'title'    => __( 'Thank you page', 'bright-addons-for-woocommerce' ),
				'desc'     => __( 'Empty = WooCommerce\'s default page. Put the [bafw_order_details] shortcode on your page to show the order.', 'bright-addons-for-woocommerce' ),
				'id'       => $this->opt( 'page' ),
				'type'     => 'single_select_page',
				'default'  => '',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => false,
			),
			array(
				'title'   => __( 'Message', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Shown at the top of the thank you page. {first_name} and {order_number} are replaced. HTML allowed.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'message' ),
				'type'    => 'textarea',
				'default' => '',
				'css'     => 'min-height:90px;',
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Empty = no button.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button' ),
				'type'    => 'text',
				'default' => __( 'Continue shopping', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Button link', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Empty = shop page.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button_url' ),
				'type'    => 'url',
				'default' => '',
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_get_checkout_order_received_url', array( $this, 'url' ), 20, 2 );
		add_action( 'woocommerce_before_thankyou', array( $this, 'message' ), 5 );
		add_shortcode( 'bafw_order_details', array( $this, 'shortcode' ) );
		add_filter( 'woocommerce_is_order_received_page', array( $this, 'is_received' ) );
	}

	/**
	 * Page for an order.
	 *
	 * @param WC_Order $order Order.
	 * @return int
	 */
	public function page_for( $order ) {
		/**
		 * Thank you page id for an order (Pro: rules).
		 *
		 * @param int      $page  Page id.
		 * @param WC_Order $order Order.
		 */
		return absint( apply_filters( 'bafw_thank_you_page', absint( $this->get( 'page' ) ), $order ) );
	}

	/**
	 * Redirect URL.
	 *
	 * @param string   $url   URL.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function url( $url, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $url;
		}
		$page = $this->page_for( $order );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return $url;
		}
		return add_query_arg(
			array(
				'bafw_order' => $order->get_id(),
				'key'        => $order->get_order_key(),
			),
			get_permalink( $page )
		);
	}

	/**
	 * Order from the URL, when the key matches.
	 *
	 * @return WC_Order|null
	 */
	public function current_order() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The order key is the access check, as on WooCommerce's own page.
		$id  = isset( $_GET['bafw_order'] ) ? absint( $_GET['bafw_order'] ) : 0;
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable
		$order = $id ? wc_get_order( $id ) : null;
		if ( ! $order || ! hash_equals( $order->get_order_key(), (string) $key ) ) {
			return null;
		}
		return $order;
	}

	/**
	 * Treat our page as the order received page (for analytics and themes).
	 *
	 * @param bool $is Is.
	 * @return bool
	 */
	public function is_received( $is ) {
		if ( $is || is_admin() || ! did_action( 'wp' ) ) {
			return $is;
		}
		$page = absint( $this->get( 'page' ) );
		return $page && is_page( $page ) && null !== $this->current_order();
	}

	/**
	 * Message markup.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function message_html( $order ) {
		$text = trim( (string) $this->get( 'message' ) );
		$out  = '';
		if ( '' !== $text && $order instanceof WC_Order ) {
			$text = str_replace( array( '{first_name}', '{order_number}' ), array( esc_html( $order->get_billing_first_name() ), esc_html( $order->get_order_number() ) ), $text );
			$out .= '<div class="bafw-thanks__message">' . wp_kses_post( wpautop( $text ) ) . '</div>';
		}
		/**
		 * Extra thank you content (Pro: next order coupon).
		 *
		 * @param string   $html  HTML.
		 * @param WC_Order $order Order.
		 */
		$out .= (string) apply_filters( 'bafw_thank_you_extra', '', $order );
		$label = trim( (string) $this->get( 'button' ) );
		if ( '' !== $label ) {
			$url  = $this->get( 'button_url' ) ? $this->get( 'button_url' ) : wc_get_page_permalink( 'shop' );
			$out .= '<p class="bafw-thanks__button"><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
		}
		if ( '' === $out ) {
			return '';
		}
		$this->enqueue();
		return '<div class="bafw-thanks">' . $out . '</div>';
	}

	/**
	 * Default thank you page.
	 *
	 * @param int $order_id Order.
	 */
	public function message( $order_id ) {
		echo wp_kses( $this->message_html( wc_get_order( $order_id ) ), bafw_ui_kses() );
	}

	/**
	 * [bafw_order_details].
	 *
	 * @return string
	 */
	public function shortcode() {
		$order = $this->current_order();
		if ( ! $order ) {
			return '<p class="bafw-thanks__missing">' . esc_html__( 'Thank you for your order.', 'bright-addons-for-woocommerce' ) . '</p>';
		}
		ob_start();
		echo wp_kses( $this->message_html( $order ), bafw_ui_kses() );
		echo '<div class="woocommerce bafw-thanks__order">';
		remove_action( 'woocommerce_before_thankyou', array( $this, 'message' ), 5 );
		wc_get_template( 'checkout/thankyou.php', array( 'order' => $order ) );
		add_action( 'woocommerce_before_thankyou', array( $this, 'message' ), 5 );
		echo '</div>';
		return wp_kses( ob_get_clean(), bafw_checkout_kses() );
	}
}
