<?php
/**
 * Pre-Orders module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sell products before they are released.
 */
class BAFW_Pre_Orders extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'pre_orders';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Pre-Orders', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Take orders before a product is released, with a release date and "Pre-order now" button.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'clock';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Special pre-order price or discount', 'bright-addons-for-woocommerce' ),
			__( 'Email customers automatically on release day', 'bright-addons-for-woocommerce' ),
			__( 'Countdown to the release date', 'bright-addons-for-woocommerce' ),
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
				'id'      => $this->opt( 'button' ),
				'type'    => 'text',
				'default' => __( 'Pre-order now', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Release text', 'bright-addons-for-woocommerce' ),
				'desc'    => __( '{date} is replaced with the release date.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'text' ),
				'type'    => 'text',
				'default' => __( 'Expected release date: {date}', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Separate orders', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Pre-order products can not be in the same cart as other products', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'separate' ),
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Turn on pre-orders for a product in Product data > Bright Addons. After the release date the product sells normally again (set its stock as usual).', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_product_is_in_stock', array( $this, 'in_stock' ), 20, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( $this, 'backorders' ), 20, 3 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_get_availability_text', array( $this, 'availability' ), 20, 2 );
		add_filter( 'woocommerce_get_availability_class', array( $this, 'availability_class' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'cart_note' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'separate' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_item' ), 20, 3 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'order_note' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'order_note' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'print_card' ), 25 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_card' ), 10, 3 );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_card' ), 10, 3 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_badge' ), 30, 2 );
	}

	/**
	 * Release date (Y-m-d) if the product is on pre-order now, else ''.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return string
	 */
	public function release( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		if ( ! $source || 'yes' !== $source->get_meta( '_bafw_preorder' ) ) {
			return '';
		}
		$date = (string) $source->get_meta( '_bafw_preorder_date' );
		if ( '' !== $date && $date <= bafw_today() ) {
			return '';
		}
		return '' === $date ? 'soon' : $date;
	}

	/**
	 * Release date text.
	 *
	 * @param string $date Date or "soon".
	 * @return string
	 */
	public function date_text( $date ) {
		return 'soon' === $date ? __( 'soon', 'bright-addons-for-woocommerce' ) : date_i18n( get_option( 'date_format' ), strtotime( $date ) );
	}

	/**
	 * Pre-order products can be bought without stock.
	 *
	 * @param bool       $in_stock In stock.
	 * @param WC_Product $product  Product.
	 * @return bool
	 */
	public function in_stock( $in_stock, $product ) {
		return $in_stock || '' !== $this->release( $product );
	}

	/**
	 * Allow backorders while on pre-order.
	 *
	 * @param bool       $allowed    Allowed.
	 * @param int        $product_id Product id.
	 * @param WC_Product $product    Product.
	 * @return bool
	 */
	public function backorders( $allowed, $product_id, $product = null ) {
		return $allowed || ( $product && '' !== $this->release( $product ) );
	}

	/**
	 * Button text.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function button_text( $text, $product ) {
		if ( ! $product instanceof WC_Product || '' === $this->release( $product ) ) {
			return $text;
		}
		if ( doing_filter( 'woocommerce_product_add_to_cart_text' ) && ! $product->is_type( 'simple' ) ) {
			return $text;
		}
		return (string) $this->get( 'button' );
	}

	/**
	 * Availability text.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function availability( $text, $product ) {
		$date = $this->release( $product );
		if ( '' === $date ) {
			return $text;
		}
		// The product page shows the pre-order card instead.
		if ( is_product() && did_action( 'wp' ) ) {
			return '';
		}
		return str_replace( '{date}', $this->date_text( $date ), (string) $this->get( 'text' ) );
	}

	/**
	 * Pre-order card on the product page: title, release text and date.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function card( $product ) {
		$date = $product instanceof WC_Product ? $this->release( $product ) : '';
		if ( '' === $date ) {
			return '';
		}
		$this->enqueue();
		$text = esc_html( (string) $this->get( 'text' ) );
		$text = str_replace( esc_html( '{date}' ), '<strong>' . esc_html( $this->date_text( $date ) ) . '</strong>', $text );
		/**
		 * Card title (Pro: your own text).
		 *
		 * @param string $title Title.
		 */
		$title = (string) apply_filters( 'bafw_preorder_card_title', __( 'Available for pre-order', 'bright-addons-for-woocommerce' ) );
		$out   = '<div class="bafw-preorder-card"><span class="bafw-preorder-card__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'calendar' ), bafw_svg_kses() ) . '</span><div class="bafw-preorder-card__body">';
		$out  .= '' !== $title ? '<p class="bafw-preorder-card__title">' . esc_html( $title ) . '</p>' : '';
		$out  .= '<p class="bafw-preorder-card__text">' . $text . '</p>';
		/**
		 * Extra HTML in the card (Pro: countdown to the release).
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 * @param string     $date    Release date or "soon".
		 */
		$out .= (string) apply_filters( 'bafw_preorder_card_extra', '', $product, $date );
		return $out . '</div></div>';
	}

	/**
	 * Classic themes: card above Add to cart.
	 */
	public function print_card() {
		global $product;
		if ( ! wp_is_block_theme() ) {
			echo wp_kses( $this->card( $product ), bafw_ui_kses() );
		}
	}

	/**
	 * Block themes: card above the Add to cart form.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_card( $content ) {
		if ( ! is_product() || ! BAFW_Buttons::once( 'preorder_card', get_queried_object_id() ) ) {
			return $content;
		}
		return wp_kses( $this->card( wc_get_product( get_queried_object_id() ) ), bafw_ui_kses() ) . $content;
	}

	/**
	 * "Pre-order" badge next to the price.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function price_badge( $html, $product ) {
		if ( '' === $html || is_admin() || ! $product instanceof WC_Product || '' === $this->release( $product ) || ! bafw_grid_on( 'pre_orders', $product ) ) {
			return $html;
		}
		/**
		 * Show the badge here (Pro: also on shop pages).
		 *
		 * @param bool       $show    Show.
		 * @param WC_Product $product Product.
		 */
		$main = is_product() && get_queried_object_id() === $product->get_id();
		if ( ! apply_filters( 'bafw_preorder_badge_show', $main, $product ) ) {
			return $html;
		}
		$this->enqueue();
		$label = (string) apply_filters( 'bafw_preorder_badge_text', __( 'Pre-order', 'bright-addons-for-woocommerce' ) );
		return '' === $label ? $html : $html . ' <span class="bafw-preorder-badge">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Availability class.
	 *
	 * @param string     $class   Class.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function availability_class( $class, $product ) {
		return '' === $this->release( $product ) ? $class : 'available-on-backorder bafw-preorder';
	}

	/**
	 * Cart line note.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public function cart_note( $data, $item ) {
		$date = isset( $item['data'] ) ? $this->release( $item['data'] ) : '';
		if ( '' !== $date ) {
			$data[] = array(
				'key'   => __( 'Pre-order', 'bright-addons-for-woocommerce' ),
				'value' => esc_html( $this->date_text( $date ) ),
			);
		}
		return $data;
	}

	/**
	 * Keep pre-orders separate.
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product.
	 * @return bool
	 */
	public function separate( $passed, $product_id ) {
		if ( ! $passed || ! $this->on( 'separate' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return $passed;
		}
		$adding = '' !== $this->release( wc_get_product( $product_id ) );
		foreach ( WC()->cart->get_cart() as $item ) {
			$is_pre = '' !== $this->release( $item['data'] );
			if ( $is_pre !== $adding ) {
				wc_add_notice( __( 'Pre-order products must be ordered on their own. Please complete or empty your current cart first.', 'bright-addons-for-woocommerce' ), 'error' );
				return false;
			}
		}
		return $passed;
	}

	/**
	 * Mark the order line.
	 *
	 * @param WC_Order_Item_Product $item   Item.
	 * @param string                $key    Cart key.
	 * @param array                 $values Cart item.
	 */
	public function line_item( $item, $key, $values ) {
		$date = isset( $values['data'] ) ? $this->release( $values['data'] ) : '';
		if ( '' !== $date ) {
			$item->add_meta_data( __( 'Pre-order release', 'bright-addons-for-woocommerce' ), $this->date_text( $date ), true );
			$item->add_meta_data( '_bafw_preorder_date', $date, true );
		}
	}

	/**
	 * Note on the order.
	 *
	 * @param WC_Order $order Order.
	 */
	public function order_note( $order ) {
		if ( ! $order instanceof WC_Order || $order->get_meta( '_bafw_has_preorder' ) ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_meta( '_bafw_preorder_date' ) ) {
				$order->update_meta_data( '_bafw_has_preorder', 'yes' );
				$order->add_order_note( __( 'This order contains pre-order products. Ship them on their release date.', 'bright-addons-for-woocommerce' ) );
				$order->save();
				return;
			}
		}
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_preorder',
				'label'       => __( 'Pre-order', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Take orders before release, even without stock', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_preorder' ) ? 'yes' : 'no',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_bafw_preorder_date',
				'label'       => __( 'Release date', 'bright-addons-for-woocommerce' ),
				'type'        => 'date',
				'value'       => (string) $product->get_meta( '_bafw_preorder_date' ),
				'description' => __( 'Empty = "soon". On this date the product sells normally.', 'bright-addons-for-woocommerce' ),
				'desc_tip'    => true,
			)
		);
		do_action( 'bafw_pre_orders_product_fields', $product );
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
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$product->update_meta_data( '_bafw_preorder', isset( $_POST['_bafw_preorder'] ) ? 'yes' : 'no' );
		$date = isset( $_POST['_bafw_preorder_date'] ) ? sanitize_text_field( wp_unslash( $_POST['_bafw_preorder_date'] ) ) : '';
		// phpcs:enable
		$product->update_meta_data( '_bafw_preorder_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
		do_action( 'bafw_pre_orders_save_product', $product );
	}
}
