<?php
/**
 * Gift Cards module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sell gift cards; codes are WooCommerce coupons that keep a balance.
 */
class BAFW_Gift_Cards extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'gift_cards';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Gift Cards', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Sell gift cards emailed to the recipient. The code works at checkout and keeps its balance until it is used up.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'gift';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Shoppers choose any amount (with your minimum and maximum)', 'bright-addons-for-woocommerce' ),
			__( 'Send the gift card on a chosen date', 'bright-addons-for-woocommerce' ),
			__( 'Balance returned when an order is refunded', 'bright-addons-for-woocommerce' ),
			__( 'Card designs and your own uploaded designs', 'bright-addons-for-woocommerce' ),
			__( '"Email to me" delivery and a Custom amount button', 'bright-addons-for-woocommerce' ),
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
				'title'             => __( 'Valid for (days)', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'Empty = no expiry.', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'days' ),
				'type'              => 'number',
				'default'           => '365',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1' ),
			),
			array(
				'title'   => __( 'Email subject', 'bright-addons-for-woocommerce' ),
				'desc'    => __( '{sender} is replaced.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'subject' ),
				'type'    => 'text',
				'default' => __( 'You received a gift card from {sender}', 'bright-addons-for-woocommerce' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Make a simple, virtual product, tick "Gift card" in Product data > Bright Addons and list the amounts. Codes are created when the order is paid (processing or completed) and appear in Marketing > Coupons. Balance check shortcode:', 'bright-addons-for-woocommerce' ) . ' <code>[bafw_gift_card_balance]</code></p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'fields_html' ), 6 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 20, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_item_data' ), 20, 2 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'from_session' ), 20, 2 );
		add_filter( 'woocommerce_add_cart_item', array( $this, 'apply_price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_item' ), 20, 3 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'issue' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'issue' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'deduct' ), 5 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'deduct' ), 5 );
		add_action( 'woocommerce_order_status_on-hold', array( $this, 'deduct' ), 5 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'restore' ) );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'loop_link' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'no_ajax' ), 20, 3 );
		add_shortcode( 'bafw_gift_card_balance', array( $this, 'balance_shortcode' ) );
		add_action( 'wc_ajax_bafw_gc_balance', array( $this, 'ajax_balance' ) );
	}

	/**
	 * Whether a product is a gift card.
	 *
	 * @param WC_Product|null $product Product.
	 * @return bool
	 */
	public function is_gift_card( $product ) {
		return $product instanceof WC_Product && $product->is_type( 'simple' ) && 'yes' === $product->get_meta( '_bafw_gift_card' );
	}

	/**
	 * Amounts of a gift card product.
	 *
	 * @param WC_Product $product Product.
	 * @return float[]
	 */
	public function amounts( $product ) {
		$out = array();
		foreach ( explode( ',', (string) $product->get_meta( '_bafw_gc_amounts' ) ) as $amount ) {
			$amount = (float) wc_format_decimal( trim( $amount ) );
			if ( $amount > 0 ) {
				$out[] = $amount;
			}
		}
		if ( ! $out && (float) $product->get_regular_price( 'edit' ) > 0 ) {
			$out[] = (float) $product->get_regular_price( 'edit' );
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * "From $25" on gift cards.
	 *
	 * @param string     $html    HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function price_html( $html, $product ) {
		if ( ! $this->is_gift_card( $product ) ) {
			return $html;
		}
		$amounts = $this->amounts( $product );
		if ( count( $amounts ) < 2 ) {
			return $html;
		}
		return wc_format_price_range( (float) apply_filters( 'bafw_convert_amount', min( $amounts ) ), (float) apply_filters( 'bafw_convert_amount', max( $amounts ) ) );
	}

	/**
	 * Gift cards need the form, so no AJAX add from shop pages.
	 *
	 * @param string     $link    Link.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_link( $link, $product ) {
		return $this->is_gift_card( $product ) ? '<a href="' . esc_url( $product->get_permalink() ) . '" class="button">' . esc_html__( 'Choose amount', 'bright-addons-for-woocommerce' ) . '</a>' : $link;
	}

	/**
	 * No AJAX add.
	 *
	 * @param bool       $supports Supports.
	 * @param string     $feature  Feature.
	 * @param WC_Product $product  Product.
	 * @return bool
	 */
	public function no_ajax( $supports, $feature, $product ) {
		return ( 'ajax_add_to_cart' === $feature && $this->is_gift_card( $product ) ) ? false : $supports;
	}

	/**
	 * Form fields on the product page.
	 */
	public function fields_html() {
		global $product;
		if ( ! $this->is_gift_card( $product ) ) {
			return;
		}
		$this->enqueue();
		$amounts = $this->amounts( $product );
		$first   = $amounts ? wc_price( (float) apply_filters( 'bafw_convert_amount', $amounts[0] ) ) : '';
		echo bafw_cart_nonce_input(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr().
		echo '<div class="bafw-gc" data-symbol=""' . esc_attr( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) . '">';
		/**
		 * Gift card preview design (Pro: designs).
		 *
		 * @param array      $design  key, label, bg (CSS background), image (URL), icon.
		 * @param WC_Product $product Product.
		 */
		$design = (array) apply_filters(
			'bafw_gift_card_preview',
			array(
				'key'   => 'classic',
				'label' => __( 'Gift Card', 'bright-addons-for-woocommerce' ),
				'bg'    => 'linear-gradient(135deg,#6a4dff,#a54bd8)',
				'image' => '',
				'icon'  => 'gift',
			),
			$product
		);
		echo '<div class="bafw-gc-card" data-design="' . esc_attr( (string) $design['key'] ) . '" style="' . esc_attr( 'background:' . ( $design['image'] ? 'url(' . esc_url_raw( (string) $design['image'] ) . ') center/cover' : (string) $design['bg'] ) ) . '">';
		echo '<span class="bafw-gc-card__icon" aria-hidden="true">' . wp_kses( bafw_icon( (string) $design['icon'] ), bafw_svg_kses() ) . '</span>';
		echo '<span class="bafw-gc-card__store">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
		echo '<span class="bafw-gc-card__label">' . esc_html( (string) $design['label'] ) . '</span>';
		echo '<span class="bafw-gc-card__amount" aria-live="polite">' . wp_kses_post( $first ) . '</span></div>';
		if ( count( $amounts ) > 1 ) {
			echo '<div class="bafw-gc__row"><span class="bafw-gc__label">' . esc_html__( 'Choose an amount', 'bright-addons-for-woocommerce' ) . '</span><span class="bafw-gc__amounts">';
			foreach ( $amounts as $i => $amount ) {
				echo '<label><input type="radio" name="bafw_gc_amount" value="' . esc_attr( (string) $amount ) . '"' . checked( 0, $i, false ) . '><span>' . wp_kses_post( wc_price( (float) apply_filters( 'bafw_convert_amount', $amount ) ) ) . '</span></label>';
			}
			/**
			 * More amount buttons (Pro: Custom).
			 *
			 * @param WC_Product $product Product.
			 */
			do_action( 'bafw_gift_card_amount_buttons', $product );
			echo '</span></div>';
		} elseif ( $amounts ) {
			echo '<input type="hidden" name="bafw_gc_amount" value="' . esc_attr( (string) $amounts[0] ) . '">';
		}
		/**
		 * After the amounts (Pro: custom amount, designs, delivery).
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'bafw_gift_card_fields', $product );
		echo '<div class="bafw-gc__who">';
		echo '<p class="bafw-gc__row bafw-gc__to"><label>' . esc_html__( 'Recipient email', 'bright-addons-for-woocommerce' ) . ' <abbr class="required">*</abbr><input type="email" name="bafw_gc_to" required placeholder="' . esc_attr__( 'name@example.com', 'bright-addons-for-woocommerce' ) . '"></label></p>';
		echo '<p class="bafw-gc__row bafw-gc__half"><label>' . esc_html__( 'Recipient name', 'bright-addons-for-woocommerce' ) . '<input type="text" name="bafw_gc_name" maxlength="80"></label></p>';
		echo '<p class="bafw-gc__row bafw-gc__half"><label>' . esc_html__( 'Your name', 'bright-addons-for-woocommerce' ) . '<input type="text" name="bafw_gc_from" maxlength="80"></label></p>';
		echo '<p class="bafw-gc__row bafw-gc__full"><label>' . esc_html__( 'Message', 'bright-addons-for-woocommerce' ) . '<textarea name="bafw_gc_message" rows="3" maxlength="300" placeholder="' . esc_attr__( 'Write a short note (optional)', 'bright-addons-for-woocommerce' ) . '"></textarea></label></p>';
		echo '</div></div>';
	}

	/**
	 * Posted gift card data.
	 *
	 * @param WC_Product $product Product.
	 * @return array|WP_Error
	 */
	protected function posted( $product ) {
		$nonce_value = isset( $_REQUEST['bafw_cart_nonce'] ) ? sanitize_key( wp_unslash( $_REQUEST['bafw_cart_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-cart-fields' ) ) {
			return new WP_Error( 'bafw_gc_expired', __( 'This page has expired. Please reload it and try again.', 'bright-addons-for-woocommerce' ) );
		}
		$amount = isset( $_REQUEST['bafw_gc_amount'] ) ? (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_REQUEST['bafw_gc_amount'] ) ) ) : 0;
		$data   = array(
			'to'      => isset( $_REQUEST['bafw_gc_to'] ) ? sanitize_email( wp_unslash( $_REQUEST['bafw_gc_to'] ) ) : '',
			'name'    => isset( $_REQUEST['bafw_gc_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_REQUEST['bafw_gc_name'] ) ), 0, 80 ) : '',
			'from'    => isset( $_REQUEST['bafw_gc_from'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_REQUEST['bafw_gc_from'] ) ), 0, 80 ) : '',
			'message' => isset( $_REQUEST['bafw_gc_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_REQUEST['bafw_gc_message'] ) ), 0, 300 ) : '',
		);
		/**
		 * Gift card amount check (Pro: custom amounts).
		 *
		 * @param bool       $valid   Valid.
		 * @param float      $amount  Amount.
		 * @param WC_Product $product Product.
		 */
		/**
		 * Gift card amount picked (Pro: custom amount).
		 *
		 * @param float      $amount  Amount.
		 * @param WC_Product $product Product.
		 */
		$amount = (float) apply_filters( 'bafw_gift_card_amount', $amount, $product );
		$valid  = (bool) apply_filters( 'bafw_gift_card_amount_valid', in_array( $amount, $this->amounts( $product ), true ), $amount, $product );
		if ( ! $valid || $amount <= 0 ) {
			return new WP_Error( 'amount', __( 'Please choose a gift card amount.', 'bright-addons-for-woocommerce' ) );
		}
		/**
		 * Whether the recipient email is needed (Pro: "send to me").
		 *
		 * @param bool       $needed  Needed.
		 * @param WC_Product $product Product.
		 */
		if ( ! is_email( $data['to'] ) && apply_filters( 'bafw_gift_card_needs_email', true, $product ) ) {
			return new WP_Error( 'email', __( 'Please enter the recipient\'s email.', 'bright-addons-for-woocommerce' ) );
		}
		$data['amount'] = $amount;
		/**
		 * Extra gift card data (Pro: delivery date).
		 *
		 * @param array      $data    Data.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'bafw_gift_card_posted', $data, $product );
	}

	/**
	 * Validate.
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product.
	 * @param int  $quantity   Qty.
	 * @return bool
	 */
	public function validate( $passed, $product_id, $quantity ) {
		$product = wc_get_product( $product_id );
		if ( ! $passed || ! $this->is_gift_card( $product ) ) {
			return $passed;
		}
		$data = $this->posted( $product );
		if ( is_wp_error( $data ) ) {
			wc_add_notice( $data->get_error_message(), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Store on the cart item.
	 *
	 * @param array $item_data  Data.
	 * @param int   $product_id Product.
	 * @return array
	 */
	public function cart_item_data( $item_data, $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $this->is_gift_card( $product ) ) {
			$data = $this->posted( $product );
			if ( ! is_wp_error( $data ) ) {
				$item_data['bafw_gc'] = $data;
			}
		}
		return $item_data;
	}

	/**
	 * Price = chosen amount.
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	public function apply_price( $item ) {
		if ( ! empty( $item['bafw_gc']['amount'] ) && isset( $item['data'] ) ) {
			BAFW_Cart_Price::set_base( $item['data'], (float) $item['bafw_gc']['amount'] );
		}
		return $item;
	}

	/**
	 * From session.
	 *
	 * @param array $item   Item.
	 * @param array $values Session.
	 * @return array
	 */
	public function from_session( $item, $values ) {
		if ( ! empty( $values['bafw_gc'] ) ) {
			$item['bafw_gc'] = $values['bafw_gc'];
			$item            = $this->apply_price( $item );
		}
		return $item;
	}

	/**
	 * Cart display.
	 *
	 * @param array $data Data.
	 * @param array $item Item.
	 * @return array
	 */
	public function item_data( $data, $item ) {
		if ( empty( $item['bafw_gc'] ) ) {
			return $data;
		}
		$data[] = array(
			'key'   => __( 'To', 'bright-addons-for-woocommerce' ),
			'value' => esc_html( '' !== $item['bafw_gc']['to'] ? trim( $item['bafw_gc']['name'] . ' <' . $item['bafw_gc']['to'] . '>' ) : __( 'Me (sent to my billing email)', 'bright-addons-for-woocommerce' ) ),
		);
		if ( ! empty( $item['bafw_gc']['send_on'] ) ) {
			$data[] = array(
				'key'   => __( 'Send on', 'bright-addons-for-woocommerce' ),
				'value' => esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item['bafw_gc']['send_on'] ) ) ),
			);
		}
		return $data;
	}

	/**
	 * Order line.
	 *
	 * @param WC_Order_Item_Product $item   Item.
	 * @param string                $key    Key.
	 * @param array                 $values Cart item.
	 */
	public function line_item( $item, $key, $values ) {
		if ( empty( $values['bafw_gc'] ) ) {
			return;
		}
		$item->add_meta_data( '_bafw_gc', $values['bafw_gc'], true );
		$item->add_meta_data( __( 'Gift card for', 'bright-addons-for-woocommerce' ), '' !== $values['bafw_gc']['to'] ? $values['bafw_gc']['to'] : __( 'Me (billing email)', 'bright-addons-for-woocommerce' ), true );
	}

	/**
	 * Create codes when the order is paid.
	 *
	 * @param int $order_id Order.
	 */
	public function issue( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			$data = $item->get_meta( '_bafw_gc' );
			if ( ! is_array( $data ) || $item->get_meta( '_bafw_gc_codes' ) ) {
				continue;
			}
			$codes = array();
			for ( $i = 0; $i < max( 1, (int) $item->get_quantity() ); $i++ ) {
				$code   = 'GIFT-' . strtoupper( wp_generate_password( 4, false, false ) . '-' . wp_generate_password( 4, false, false ) );
				$coupon = new WC_Coupon();
				$coupon->set_code( $code );
				$coupon->set_discount_type( 'fixed_cart' );
				$coupon->set_amount( (float) $data['amount'] );
				$coupon->set_individual_use( false );
				$days = absint( $this->get( 'days' ) );
				if ( $days ) {
					$coupon->set_date_expires( time() + $days * DAY_IN_SECONDS );
				}
				/* translators: %s: order number */
				$coupon->set_description( sprintf( __( 'Gift card from order #%s (Bright Addons)', 'bright-addons-for-woocommerce' ), $order->get_order_number() ) );
				$coupon->update_meta_data( '_bafw_gift_card', 'yes' );
				$coupon->update_meta_data( '_bafw_gc_initial', (float) $data['amount'] );
				$coupon->update_meta_data( '_bafw_gc_order', $order->get_id() );
				$coupon->save();
				$codes[] = $code;
			}
			$item->update_meta_data( '_bafw_gc_codes', $codes );
			$item->save();
			/**
			 * Whether to send now (Pro: delivery date).
			 *
			 * @param bool                  $send Send now.
			 * @param array                 $data Gift card data.
			 * @param WC_Order_Item_Product $item Item.
			 */
			if ( apply_filters( 'bafw_gift_card_send_now', true, $data, $item ) ) {
				$this->send( $order, $item );
			}
		}
	}

	/**
	 * Email the codes.
	 *
	 * @param WC_Order              $order Order.
	 * @param WC_Order_Item_Product $item  Item.
	 */
	public function send( $order, $item ) {
		$data  = $item->get_meta( '_bafw_gc' );
		$codes = (array) $item->get_meta( '_bafw_gc_codes' );
		if ( ! is_array( $data ) || ! $codes || $item->get_meta( '_bafw_gc_sent' ) ) {
			return;
		}
		/**
		 * Gift card recipient email (Pro: "send to me").
		 *
		 * @param string   $to    Email.
		 * @param array    $data  Gift card data.
		 * @param WC_Order $order Order.
		 */
		$data['to'] = (string) apply_filters( 'bafw_gift_card_recipient', $data['to'], $data, $order );
		if ( ! is_email( $data['to'] ) ) {
			return;
		}
		$sender  = '' !== $data['from'] ? $data['from'] : $order->get_billing_first_name();
		$subject = str_replace( '{sender}', $sender, (string) $this->get( 'subject' ) );
		$value   = wc_price( (float) $data['amount'], array( 'currency' => get_option( 'woocommerce_currency' ) ) );
		$html    = '<p>' . esc_html( sprintf( /* translators: 1: name, 2: sender */ __( 'Hi %1$s, %2$s sent you a gift card.', 'bright-addons-for-woocommerce' ), '' !== $data['name'] ? $data['name'] : __( 'there', 'bright-addons-for-woocommerce' ), $sender ) ) . '</p>';
		if ( '' !== $data['message'] ) {
			$html .= '<blockquote style="margin:14px 0;padding:10px 14px;border-left:3px solid #6a4dff;background:#f6f4ff">' . nl2br( esc_html( $data['message'] ) ) . '</blockquote>';
		}
		/**
		 * Card design in the email (Pro: chosen design).
		 *
		 * @param array $design bg (CSS color or gradient), color (fallback color), image (URL), label.
		 * @param array $data   Gift card data.
		 */
		$design = (array) apply_filters(
			'bafw_gift_card_email_design',
			array(
				'bg'    => 'linear-gradient(135deg,#6a4dff,#a54bd8)',
				'color' => '#6a4dff',
				'image' => '',
				'label' => __( 'Gift Card', 'bright-addons-for-woocommerce' ),
			),
			$data
		);
		foreach ( $codes as $code ) {
			$top   = $design['image'] ? '<img src="' . esc_url( (string) $design['image'] ) . '" alt="" width="520" style="display:block;width:100%;height:auto;border-radius:12px 12px 0 0">' : '<div style="padding:26px 22px;border-radius:12px 12px 0 0;background-color:' . esc_attr( (string) $design['color'] ) . ';background-image:' . esc_attr( (string) $design['bg'] ) . ';color:#fff"><div style="font-size:13px;opacity:.85">' . esc_html( get_bloginfo( 'name' ) ) . '</div><div style="font-size:20px;font-weight:bold">' . esc_html( (string) $design['label'] ) . '</div><div style="margin-top:8px;font-size:28px;font-weight:bold">' . wp_kses_post( $value ) . '</div></div>';
			$html .= '<div style="margin:14px 0;border:1px solid #e7e4f3;border-radius:12px">' . $top . '<div style="padding:16px;text-align:center"><div style="font-size:12px;color:#777;text-transform:uppercase;letter-spacing:1px">' . esc_html__( 'Your code', 'bright-addons-for-woocommerce' ) . '</div><div style="margin-top:4px;font-size:22px;font-weight:bold;letter-spacing:2px">' . esc_html( $code ) . '</div></div></div>';
		}
		$html .= '<p>' . esc_html__( 'Enter the code as a coupon at checkout. Any balance left stays on the card for next time.', 'bright-addons-for-woocommerce' ) . '</p><p><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a></p>';
		bafw_mail( $data['to'], $subject, __( 'Your gift card', 'bright-addons-for-woocommerce' ), $html );
		$item->update_meta_data( '_bafw_gc_sent', time() );
		$item->save();
		/* translators: %s: email */
		$order->add_order_note( sprintf( __( 'Gift card emailed to %s.', 'bright-addons-for-woocommerce' ), $data['to'] ) );
	}

	/**
	 * Gift card coupons used on an order: code => amount used.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	protected function used_cards( $order ) {
		$out = array();
		foreach ( $order->get_items( 'coupon' ) as $item ) {
			$coupon = new WC_Coupon( $item->get_code() );
			if ( $coupon->get_id() && 'yes' === $coupon->get_meta( '_bafw_gift_card' ) ) {
				$out[ $item->get_code() ] = (float) $item->get_discount() + (float) $item->get_discount_tax();
			}
		}
		return $out;
	}

	/**
	 * Lower the balance once per order.
	 *
	 * @param int $order_id Order.
	 */
	public function deduct( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_bafw_gc_deducted' ) ) {
			return;
		}
		$cards = $this->used_cards( $order );
		if ( ! $cards ) {
			return;
		}
		// Orders paid in another currency (Currency Switcher): balances are kept in the store currency.
		$rate = (float) $order->get_meta( '_bafw_currency_rate' );
		if ( $rate > 0 ) {
			foreach ( $cards as $code => $used ) {
				$cards[ $code ] = $used / $rate;
			}
		}
		foreach ( $cards as $code => $used ) {
			$coupon = new WC_Coupon( $code );
			$left   = max( 0, (float) $coupon->get_amount( 'edit' ) - $used );
			$coupon->set_amount( $left );
			if ( $left <= 0 ) {
				$coupon->set_date_expires( time() - HOUR_IN_SECONDS );
			}
			$coupon->save();
		}
		$order->update_meta_data( '_bafw_gc_deducted', $cards );
		$order->save();
	}

	/**
	 * Give the balance back when an order is cancelled.
	 *
	 * @param int $order_id Order.
	 */
	public function restore( $order_id ) {
		$order = wc_get_order( $order_id );
		$cards = $order ? $order->get_meta( '_bafw_gc_deducted' ) : array();
		if ( ! is_array( $cards ) || ! $cards ) {
			return;
		}
		foreach ( $cards as $code => $used ) {
			$coupon = new WC_Coupon( $code );
			if ( ! $coupon->get_id() ) {
				continue;
			}
			$coupon->set_amount( (float) $coupon->get_amount( 'edit' ) + (float) $used );
			$days = absint( $this->get( 'days' ) );
			$coupon->set_date_expires( $days ? time() + $days * DAY_IN_SECONDS : null );
			$coupon->save();
		}
		$order->delete_meta_data( '_bafw_gc_deducted' );
		$order->add_order_note( __( 'Gift card balance returned.', 'bright-addons-for-woocommerce' ) );
		$order->save();
	}

	/**
	 * Balance check form.
	 *
	 * @return string
	 */
	public function balance_shortcode() {
		$this->enqueue(
			array(
				'endpoint' => bafw_ajax_url( 'gc_balance' ),
				'nonce'    => wp_create_nonce( 'bafw-gc' ),
			),
			'bafwGc'
		);
		return wp_kses( '<form class="bafw-gc-balance"><label for="bafw-gc-code">' . esc_html__( 'Gift card code', 'bright-addons-for-woocommerce' ) . '</label><div class="bafw-gc-balance__row"><input type="text" id="bafw-gc-code" name="code" placeholder="GIFT-XXXX-XXXX" required><button type="submit" class="button">' . esc_html__( 'Check balance', 'bright-addons-for-woocommerce' ) . '</button></div><p class="bafw-gc-balance__out" role="status"></p></form>', bafw_ui_kses() );
	}

	/**
	 * Balance lookup.
	 */
	public function ajax_balance() {
		check_ajax_referer( 'bafw-gc', 'nonce' );
		if ( ! bafw_rate_ok( 'gc_balance', 10, 600 ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many tries. Please wait a few minutes.', 'bright-addons-for-woocommerce' ) ), 429 );
		}
		$code   = isset( $_POST['code'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		$coupon = $code ? new WC_Coupon( $code ) : null;
		if ( ! $coupon || ! $coupon->get_id() || 'yes' !== $coupon->get_meta( '_bafw_gift_card' ) ) {
			wp_send_json_error( array( 'message' => __( 'This gift card code was not found.', 'bright-addons-for-woocommerce' ) ), 404 );
		}
		$expires = $coupon->get_date_expires();
		$balance = ( $expires && $expires->getTimestamp() < time() ) ? 0 : (float) $coupon->get_amount( 'edit' );
		/* translators: %s: amount */
		$text = sprintf( __( 'Balance: %s', 'bright-addons-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) apply_filters( 'bafw_convert_amount', $balance ) ) ) );
		if ( $expires && $balance > 0 ) {
			/* translators: %s: date */
			$text .= ' ' . sprintf( __( '(valid until %s)', 'bright-addons-for-woocommerce' ), wc_format_datetime( $expires ) );
		}
		wp_send_json_success( array( 'message' => $text ) );
	}

	/**
	 * Product types these fields apply to.
	 *
	 * @return string
	 */
	public function product_types() {
		return 'show_if_simple';
	}

	/**
	 * Fields in the product data tab.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'            => '_bafw_gift_card',
				'label'         => __( 'Gift card', 'bright-addons-for-woocommerce' ),
				'description'   => __( 'Sell this simple product as a gift card (make it virtual too)', 'bright-addons-for-woocommerce' ),
				'value'         => 'yes' === $product->get_meta( '_bafw_gift_card' ) ? 'yes' : 'no',
				'wrapper_class' => 'show_if_simple',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => '_bafw_gc_amounts',
				'label'         => __( 'Gift card amounts', 'bright-addons-for-woocommerce' ),
				'value'         => (string) $product->get_meta( '_bafw_gc_amounts' ),
				'placeholder'   => '25, 50, 100',
				'desc_tip'      => true,
				'description'   => __( 'Comma separated. Empty = the regular price.', 'bright-addons-for-woocommerce' ),
				'wrapper_class' => 'show_if_simple',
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
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$product->update_meta_data( '_bafw_gift_card', isset( $_POST['_bafw_gift_card'] ) ? 'yes' : 'no' );
		$raw = isset( $_POST['_bafw_gc_amounts'] ) ? sanitize_text_field( wp_unslash( $_POST['_bafw_gc_amounts'] ) ) : '';
		// phpcs:enable
		$clean = array();
		foreach ( explode( ',', $raw ) as $amount ) {
			$amount = wc_format_decimal( trim( $amount ) );
			if ( (float) $amount > 0 ) {
				$clean[] = $amount;
			}
		}
		$product->update_meta_data( '_bafw_gc_amounts', implode( ', ', array_slice( $clean, 0, 12 ) ) );
	}
}
