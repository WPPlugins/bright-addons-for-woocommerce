<?php
/**
 * Subscriptions module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Simple subscriptions with renewal orders and payment links.
 *
 * Renewals are new orders that the customer pays from an email link (manual renewal).
 * Cards are not charged automatically.
 */
class BAFW_Subscriptions extends BAFW_Module {

	const CPT      = 'bafw_subscription';
	const ENDPOINT = 'bafw-subscriptions';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'subscriptions';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Subscriptions', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Sell weekly, monthly or yearly plans. Each renewal creates an order and emails the customer a payment link.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'refresh';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Free trials and sign-up fees', 'bright-addons-for-woocommerce' ),
			__( 'Customers can pause and resume', 'bright-addons-for-woocommerce' ),
			__( 'Reminder email before each renewal', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Periods.
	 *
	 * @return array
	 */
	public function periods() {
		return array(
			'day'   => __( 'day', 'bright-addons-for-woocommerce' ),
			'week'  => __( 'week', 'bright-addons-for-woocommerce' ),
			'month' => __( 'month', 'bright-addons-for-woocommerce' ),
			'year'  => __( 'year', 'bright-addons-for-woocommerce' ),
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
				'title'             => __( 'Put on hold after (days unpaid)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'grace' ),
				'type'              => 'number',
				'default'           => '7',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1' ),
			),
			array(
				'title'   => __( 'Customers can cancel', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show a Cancel button in My Account > Subscriptions', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'cancel' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Shipping on renewals', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Copy the first order\'s shipping cost to renewals (when the subscription was the only product in that order)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'shipping' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Tick "Subscription" on a simple product in Product data > Bright Addons and choose how often it renews. Customers need an account, so the checkout asks them to create one.', 'bright-addons-for-woocommerce' ) . '</p>';
					echo '<p><strong>' . esc_html__( 'How payments work:', 'bright-addons-for-woocommerce' ) . '</strong> ' . esc_html__( 'on each renewal date a new order is created and the customer gets an email with a link to pay it with any of your payment methods. Cards are not charged automatically.', 'bright-addons-for-woocommerce' ) . '</p>';
					echo '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CPT ) ) . '">' . esc_html__( 'View subscriptions', 'bright-addons-for-woocommerce' ) . '</a></p>';
				},
			),
		);
	}

	/**
	 * Records stay visible while the module is off (renewals stop).
	 */
	public function always() {
		if ( ! post_type_exists( self::CPT ) ) {
			register_post_type(
				self::CPT,
				array(
					'labels'          => array(
						'name'          => __( 'Subscriptions', 'bright-addons-for-woocommerce' ),
						'singular_name' => __( 'Subscription', 'bright-addons-for-woocommerce' ),
						'edit_item'     => __( 'Subscription', 'bright-addons-for-woocommerce' ),
						'not_found'     => __( 'No subscriptions yet.', 'bright-addons-for-woocommerce' ),
						'menu_name'     => __( 'Subscriptions', 'bright-addons-for-woocommerce' ),
					),
					'public'          => false,
					'show_ui'         => true,
					'show_in_menu'    => bafw_module_enabled( 'subscriptions' ) ? 'woocommerce' : false,
					'supports'        => array( 'title' ),
					'capability_type' => 'shop_order',
					'map_meta_cap'    => true,
					'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				)
			);
		}
		if ( is_admin() ) {
			add_filter( 'manage_' . self::CPT . '_posts_columns', array( $this, 'columns' ) );
			add_action( 'manage_' . self::CPT . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
			add_action( 'add_meta_boxes_' . self::CPT, array( $this, 'meta_boxes' ) );
			add_action( 'admin_post_bafw_sub_action', array( $this, 'admin_action' ) );
		}
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 30, 2 );
		add_action(
			'wp_enqueue_scripts',
			function () {
				if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
					$this->enqueue();
				}
			},
			20
		);
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 20, 2 );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'print_card' ), 5 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_checkout_registration_required', array( $this, 'need_account' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_item' ), 20, 3 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'create_from_order' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'create_from_order' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'order_status' ), 20, 3 );
		add_action( 'bafw_sub_tick', array( $this, 'tick' ) );
		add_action( 'admin_init', array( $this, 'schedule' ) );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_item' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'account_page' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( $this, 'account_title' ) );
		add_action( 'template_redirect', array( $this, 'customer_action' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'one_per_product' ), 20, 2 );
		if ( 'yes' !== get_option( 'bafw_sub_rewrite' ) ) {
			update_option( 'bafw_sub_rewrite', 'yes' );
			update_option( 'bafw_flush_rewrite', 'yes' );
		}
		add_action( 'init', array( $this, 'maybe_flush' ), 99 );
	}

	/**
	 * Refresh permalinks once for the My Account tab.
	 */
	public function maybe_flush() {
		if ( 'yes' === get_option( 'bafw_flush_rewrite' ) ) {
			update_option( 'bafw_flush_rewrite', 'no' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Hourly check.
	 */
	public function schedule() {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'bafw_sub_tick' ) ) {
			as_schedule_recurring_action( time() + 120, HOUR_IN_SECONDS, 'bafw_sub_tick', array(), 'bafw' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Plans                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Plan of a product, or null.
	 *
	 * @param WC_Product|null $product Product.
	 * @return array|null period, interval, length, trial, fee.
	 */
	public function plan( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) || 'yes' !== $product->get_meta( '_bafw_sub' ) || 'yes' === $product->get_meta( '_bafw_sub_once' ) ) {
			return null;
		}
		$periods = $this->periods();
		$period  = (string) $product->get_meta( '_bafw_sub_period' );
		$plan    = array(
			'period'   => isset( $periods[ $period ] ) ? $period : 'month',
			'interval' => max( 1, min( 12, absint( $product->get_meta( '_bafw_sub_interval' ) ) ) ),
			'length'   => absint( $product->get_meta( '_bafw_sub_length' ) ),
			'trial'    => 0,
			'fee'      => 0,
		);
		/**
		 * Plan of a product (Pro: trial and sign-up fee).
		 *
		 * @param array      $plan    Plan.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'bafw_subscription_plan', $plan, $product );
	}

	/**
	 * "every month", "every 2 weeks".
	 *
	 * @param array $plan Plan.
	 * @return string
	 */
	public function every( $plan ) {
		$names = array(
			'day'   => array( __( 'day', 'bright-addons-for-woocommerce' ), __( 'days', 'bright-addons-for-woocommerce' ) ),
			'week'  => array( __( 'week', 'bright-addons-for-woocommerce' ), __( 'weeks', 'bright-addons-for-woocommerce' ) ),
			'month' => array( __( 'month', 'bright-addons-for-woocommerce' ), __( 'months', 'bright-addons-for-woocommerce' ) ),
			'year'  => array( __( 'year', 'bright-addons-for-woocommerce' ), __( 'years', 'bright-addons-for-woocommerce' ) ),
		);
		$n     = (int) $plan['interval'];
		$word  = $names[ $plan['period'] ][ $n > 1 ? 1 : 0 ];
		/* translators: 1: number, 2: period */
		$text = $n > 1 ? sprintf( __( 'every %1$d %2$s', 'bright-addons-for-woocommerce' ), $n, $word ) : sprintf( /* translators: %s: period */ __( 'every %s', 'bright-addons-for-woocommerce' ), $word );
		if ( $plan['length'] ) {
			/* translators: %d: payments */
			$text .= ', ' . sprintf( _n( '%d payment', '%d payments', $plan['length'], 'bright-addons-for-woocommerce' ), $plan['length'] );
		}
		return $text;
	}

	/**
	 * Add a period to a timestamp.
	 *
	 * @param int   $from Start.
	 * @param array $plan Plan.
	 * @return int
	 */
	public function add_period( $from, $plan ) {
		$date = ( new DateTimeImmutable( '@' . $from ) )->setTimezone( wp_timezone() );
		$date = $date->modify( '+' . (int) $plan['interval'] . ' ' . $plan['period'] );
		return $date ? $date->getTimestamp() : $from + 30 * DAY_IN_SECONDS;
	}

	/**
	 * Price text.
	 *
	 * @param string     $html    Price.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	/**
	 * Short period after the price: "/ month", or "every 3 months".
	 *
	 * @param array $plan Plan.
	 * @return string
	 */
	public function short_every( $plan ) {
		if ( 1 === (int) $plan['interval'] && ! $plan['length'] ) {
			$names = array(
				'day'   => __( 'day', 'bright-addons-for-woocommerce' ),
				'week'  => __( 'week', 'bright-addons-for-woocommerce' ),
				'month' => __( 'month', 'bright-addons-for-woocommerce' ),
				'year'  => __( 'year', 'bright-addons-for-woocommerce' ),
			);
			return '/ ' . $names[ $plan['period'] ];
		}
		return $this->every( $plan );
	}

	public function price_html( $html, $product ) {
		$plan = $this->plan( $product );
		if ( ! $plan || '' === $html || ! bafw_grid_on( 'subscriptions', $product ) ) {
			return $html;
		}
		$html .= ' <span class="bafw-sub-period">' . esc_html( $this->short_every( $plan ) ) . '</span>';
		/**
		 * Price text extras (Pro: trial and fee).
		 *
		 * @param string $html Extra HTML.
		 * @param array  $plan Plan.
		 */
		return $html . (string) apply_filters( 'bafw_subscription_price_extra', '', $plan );
	}

	/**
	 * Cart line note.
	 *
	 * @param array $data Data.
	 * @param array $item Item.
	 * @return array
	 */
	/**
	 * Subscription card above Add to cart.
	 */
	public function print_card() {
		global $product;
		$plan = $this->plan( $product );
		if ( ! $plan ) {
			return;
		}
		$chips = array(
			array( 'refresh', __( 'Automatic renewal', 'bright-addons-for-woocommerce' ) ),
			array( 'calendar', __( 'Flexible billing', 'bright-addons-for-woocommerce' ) ),
		);
		if ( $this->on( 'cancel' ) ) {
			$chips[] = array( 'close', __( 'Cancel anytime', 'bright-addons-for-woocommerce' ) );
		}
		/* translators: %s: billing period, for example "every month" */
		$line = sprintf( __( 'Renews %s', 'bright-addons-for-woocommerce' ), $this->every( $plan ) );
		echo '<div class="bafw-sub-card"><p class="bafw-sub-card__head"><span class="bafw-sub-card__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'refresh' ), bafw_svg_kses() ) . '</span><span><strong>' . esc_html__( 'Subscription', 'bright-addons-for-woocommerce' ) . '</strong><small>' . esc_html( $line ) . '</small></span></p>';
		/**
		 * Plan choice inside the card (Pro: subscribe or buy once).
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 * @param array      $plan    Plan.
		 */
		echo wp_kses( (string) apply_filters( 'bafw_subscription_choice', '', $product, $plan ), bafw_ui_kses() );
		echo '<ul class="bafw-sub-card__chips">';
		foreach ( $chips as $chip ) {
			echo '<li><span aria-hidden="true">' . wp_kses( bafw_icon( $chip[0] ), bafw_svg_kses() ) . '</span>' . esc_html( $chip[1] ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * "Subscribe now" on subscription products.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function button_text( $text, $product ) {
		if ( ! $this->plan( $product ) ) {
			return $text;
		}
		return (string) apply_filters( 'bafw_subscription_button_text', __( 'Subscribe now', 'bright-addons-for-woocommerce' ) );
	}

	public function item_data( $data, $item ) {
		$plan = isset( $item['data'] ) ? $this->plan( $item['data'] ) : null;
		if ( $plan ) {
			$data[] = array(
				'key'   => __( 'Renews', 'bright-addons-for-woocommerce' ),
				'value' => esc_html( $this->every( $plan ) ),
			);
		}
		return $data;
	}

	/**
	 * Whether the cart has a subscription.
	 *
	 * @return bool
	 */
	protected function cart_has_subscription() {
		if ( ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( $this->plan( $item['data'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Accounts are needed to manage subscriptions.
	 *
	 * @param bool $required Required.
	 * @return bool
	 */
	public function need_account( $required ) {
		return $required || ( ! is_user_logged_in() && $this->cart_has_subscription() );
	}

	/**
	 * One of each subscription per cart.
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product.
	 * @return bool
	 */
	public function one_per_product( $passed, $product_id ) {
		if ( ! $passed || ! $this->plan( wc_get_product( $product_id ) ) || ! WC()->cart ) {
			return $passed;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( (int) $item['product_id'] === (int) $product_id ) {
				wc_add_notice( __( 'This subscription is already in your cart.', 'bright-addons-for-woocommerce' ), 'error' );
				return false;
			}
		}
		return $passed;
	}

	/**
	 * Plan on the order line.
	 *
	 * @param WC_Order_Item_Product $item   Item.
	 * @param string                $key    Key.
	 * @param array                 $values Cart item.
	 */
	public function line_item( $item, $key, $values ) {
		$plan = isset( $values['data'] ) ? $this->plan( $values['data'] ) : null;
		if ( $plan ) {
			$item->add_meta_data( '_bafw_sub_plan', $plan, true );
			// Recurring price in the store currency, before trials and one-time fees.
			$item->add_meta_data( '_bafw_sub_price', (float) $values['data']->get_price( 'edit' ), true );
			$item->add_meta_data( __( 'Renews', 'bright-addons-for-woocommerce' ), $this->every( $plan ), true );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Records                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Subscription data.
	 *
	 * @param int $id Subscription.
	 * @return array
	 */
	public function data( $id ) {
		$data = get_post_meta( $id, '_bafw_sub', true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Save subscription data.
	 *
	 * @param int   $id   Subscription.
	 * @param array $data Data.
	 */
	public function save_data( $id, $data ) {
		update_post_meta( $id, '_bafw_sub', $data );
		update_post_meta( $id, '_bafw_sub_status', $data['status'] );
		update_post_meta( $id, '_bafw_sub_next', (int) $data['next'] );
		update_post_meta( $id, '_bafw_sub_user', (int) $data['user_id'] );
	}

	/**
	 * Statuses.
	 *
	 * @return array
	 */
	public function statuses() {
		return array(
			'pending'   => __( 'Waiting for first payment', 'bright-addons-for-woocommerce' ),
			'active'    => __( 'Active', 'bright-addons-for-woocommerce' ),
			'on-hold'   => __( 'On hold (payment due)', 'bright-addons-for-woocommerce' ),
			'paused'    => __( 'Paused', 'bright-addons-for-woocommerce' ),
			'cancelled' => __( 'Cancelled', 'bright-addons-for-woocommerce' ),
			'expired'   => __( 'Finished', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Create subscriptions for a new order.
	 *
	 * @param WC_Order $order Order.
	 */
	public function create_from_order( $order ) {
		if ( ! $order instanceof WC_Order || $order->get_meta( '_bafw_subscriptions' ) || $order->get_meta( '_bafw_subscription_id' ) ) {
			return;
		}
		$ids        = array();
		$line_count = count( $order->get_items() );
		foreach ( $order->get_items() as $item ) {
			$plan = $item->get_meta( '_bafw_sub_plan' );
			if ( ! is_array( $plan ) ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'   => self::CPT,
					'post_status' => 'publish',
					/* translators: 1: product, 2: email */
					'post_title'  => sprintf( __( '%1$s for %2$s', 'bright-addons-for-woocommerce' ), $item->get_name(), $order->get_billing_email() ),
					'post_author' => $order->get_customer_id() ? $order->get_customer_id() : 0,
				)
			);
			if ( ! $post_id || is_wp_error( $post_id ) ) {
				continue;
			}
			$this->save_data(
				$post_id,
				array(
					'status'         => 'pending',
					'user_id'        => (int) $order->get_customer_id(),
					'email'          => $order->get_billing_email(),
					'product_id'     => (int) $item->get_product_id(),
					'name'           => $item->get_name(),
					'qty'            => (int) $item->get_quantity(),
					'price'          => (float) $item->get_meta( '_bafw_sub_price' ),
					'plan'           => $plan,
					'payments'       => 0,
					'next'           => 0,
					'parent'         => $order->get_id(),
					'pending_order'  => 0,
					'shipping_lines' => ( 1 === $line_count && $this->on( 'shipping' ) ) ? $this->shipping_copy( $order ) : array(),
					'start'          => time(),
				)
			);
			$ids[] = $post_id;
		}
		if ( $ids ) {
			$order->update_meta_data( '_bafw_subscriptions', $ids );
			$order->save();
			if ( $order->is_paid() ) {
				$this->order_status( $order->get_id(), '', $order->get_status() );
			}
		}
	}

	/**
	 * Shipping lines to copy.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	protected function shipping_copy( $order ) {
		$out = array();
		foreach ( $order->get_items( 'shipping' ) as $ship ) {
			$out[] = array(
				'method_title' => $ship->get_method_title(),
				'method_id'    => $ship->get_method_id(),
				'total'        => (float) $ship->get_total(),
			);
		}
		return $out;
	}

	/**
	 * Order paid or failed: update subscriptions.
	 *
	 * @param int    $order_id Order.
	 * @param string $from     Old status.
	 * @param string $to       New status.
	 */
	public function order_status( $order_id, $from, $to ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$paid = in_array( $to, wc_get_is_paid_statuses(), true );
		// First order.
		foreach ( (array) $order->get_meta( '_bafw_subscriptions' ) as $sub_id ) {
			$data = $this->data( (int) $sub_id );
			if ( ! $data ) {
				continue;
			}
			if ( $paid && 'pending' === $data['status'] ) {
				$data['status']   = 'active';
				$data['payments'] = 1;
				$trial            = isset( $data['plan']['trial'] ) ? absint( $data['plan']['trial'] ) : 0;
				$data['next']     = $trial ? time() + $trial * DAY_IN_SECONDS : $this->add_period( time(), $data['plan'] );
				if ( ! $trial && $data['plan']['length'] && $data['payments'] >= $data['plan']['length'] ) {
					$data['status'] = 'expired';
				}
				$this->save_data( (int) $sub_id, $data );
			} elseif ( in_array( $to, array( 'cancelled', 'refunded' ), true ) && 'pending' === $data['status'] ) {
				$data['status'] = 'cancelled';
				$this->save_data( (int) $sub_id, $data );
			}
		}
		// Renewal order.
		$sub_id = (int) $order->get_meta( '_bafw_subscription_id' );
		if ( $sub_id && $paid && ! $order->get_meta( '_bafw_renewal_counted' ) ) {
			$data = $this->data( $sub_id );
			if ( $data ) {
				$data['payments']++;
				$data['pending_order'] = 0;
				$base                  = max( (int) $data['next'], time() - DAY_IN_SECONDS * 3 );
				$data['next']          = $this->add_period( $base, $data['plan'] );
				$data['status']        = ( $data['plan']['length'] && $data['payments'] >= $data['plan']['length'] ) ? 'expired' : ( in_array( $data['status'], array( 'cancelled', 'paused' ), true ) ? $data['status'] : 'active' );
				$this->save_data( $sub_id, $data );
				$order->update_meta_data( '_bafw_renewal_counted', 'yes' );
				$order->save();
			}
		}
	}

	/**
	 * Create due renewals, put unpaid ones on hold.
	 */
	public function tick() {
		$due = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Hourly job, own post type.
					array(
						'key'   => '_bafw_sub_status',
						'value' => array( 'active', 'on-hold' ),
						'compare' => 'IN',
					),
					array(
						'key'     => '_bafw_sub_next',
						'value'   => time(),
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		$grace = max( 1, absint( $this->get( 'grace' ) ) ) * DAY_IN_SECONDS;
		foreach ( $due as $sub_id ) {
			$data = $this->data( $sub_id );
			if ( ! $data ) {
				continue;
			}
			if ( $data['pending_order'] ) {
				$pending = wc_get_order( $data['pending_order'] );
				if ( $pending && $pending->needs_payment() && 'active' === $data['status'] && time() > (int) $data['next'] + $grace ) {
					$data['status'] = 'on-hold';
					$this->save_data( $sub_id, $data );
					$pending->add_order_note( __( 'Subscription put on hold: renewal not paid.', 'bright-addons-for-woocommerce' ) );
				}
				continue;
			}
			if ( 'active' === $data['status'] ) {
				$this->create_renewal( $sub_id );
			}
		}
		/**
		 * After the hourly check (Pro: reminders).
		 */
		do_action( 'bafw_sub_after_tick' );
	}

	/**
	 * Create a renewal order and email the payment link.
	 *
	 * @param int $sub_id Subscription.
	 * @return WC_Order|null
	 */
	public function create_renewal( $sub_id ) {
		$data   = $this->data( $sub_id );
		$parent = $data ? wc_get_order( $data['parent'] ) : null;
		if ( ! $data || ! $parent ) {
			return null;
		}
		$order = wc_create_order(
			array(
				'customer_id' => (int) $data['user_id'],
				'status'      => 'pending',
			)
		);
		if ( is_wp_error( $order ) ) {
			return null;
		}
		$product = wc_get_product( $data['product_id'] );
		$total   = (float) $data['price'] * max( 1, (int) $data['qty'] );
		if ( $product ) {
			$order->add_product(
				$product,
				max( 1, (int) $data['qty'] ),
				array(
					'subtotal' => $total,
					'total'    => $total,
				)
			);
		} else {
			$fee = new WC_Order_Item_Fee();
			$fee->set_name( $data['name'] );
			$fee->set_total( $total );
			$order->add_item( $fee );
		}
		foreach ( (array) $data['shipping_lines'] as $line ) {
			$ship = new WC_Order_Item_Shipping();
			$ship->set_method_title( $line['method_title'] );
			$ship->set_method_id( $line['method_id'] );
			$ship->set_total( (float) $line['total'] );
			$order->add_item( $ship );
		}
		$order->set_address( $parent->get_address( 'billing' ), 'billing' );
		$order->set_address( $parent->get_address( 'shipping' ), 'shipping' );
		$order->set_currency( get_option( 'woocommerce_currency' ) );
		$order->set_payment_method( $parent->get_payment_method() );
		$order->set_payment_method_title( $parent->get_payment_method_title() );
		$order->update_meta_data( '_bafw_subscription_id', $sub_id );
		$order->calculate_totals();
		/* translators: %d: subscription id */
		$order->add_order_note( sprintf( __( 'Renewal order for subscription #%d.', 'bright-addons-for-woocommerce' ), $sub_id ) );
		$order->save();
		$data['pending_order'] = $order->get_id();
		$this->save_data( $sub_id, $data );
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['WC_Email_Customer_Invoice'] ) ) {
			$emails['WC_Email_Customer_Invoice']->trigger( $order->get_id(), $order );
		}
		return $order;
	}

	/* ------------------------------------------------------------------ */
	/* My Account                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Endpoint.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;
		return $vars;
	}

	/**
	 * Menu item.
	 *
	 * @param array $items Items.
	 * @return array
	 */
	public function menu_item( $items ) {
		$new = array();
		foreach ( $items as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'orders' === $key ) {
				$new[ self::ENDPOINT ] = __( 'Subscriptions', 'bright-addons-for-woocommerce' );
			}
		}
		if ( ! isset( $new[ self::ENDPOINT ] ) ) {
			$new[ self::ENDPOINT ] = __( 'Subscriptions', 'bright-addons-for-woocommerce' );
		}
		return $new;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function account_title() {
		return __( 'Subscriptions', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Subscriptions of a user.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public function for_user( $user_id ) {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_key'       => '_bafw_sub_user', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Own post type, small.
				'meta_value'     => (int) $user_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Own post type, small.
			)
		);
	}

	/**
	 * Action link for a customer.
	 *
	 * @param int    $sub_id Subscription.
	 * @param string $do     Action.
	 * @return string
	 */
	public function action_url( $sub_id, $do ) {
		return wp_nonce_url( add_query_arg( array( 'bafw_sub' => $sub_id, 'bafw_do' => $do ), wc_get_account_endpoint_url( self::ENDPOINT ) ), 'bafw-sub-' . $sub_id . '-' . $do );
	}

	/**
	 * My Account page.
	 */
	public function account_page() {
		$ids = $this->for_user( get_current_user_id() );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'You have no subscriptions yet.', 'bright-addons-for-woocommerce' ) . '</p>';
			return;
		}
		$labels = $this->statuses();
		echo '<table class="woocommerce-orders-table shop_table shop_table_responsive bafw-subs"><thead><tr><th>' . esc_html__( 'Subscription', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Status', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Next payment', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Price', 'bright-addons-for-woocommerce' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $ids as $id ) {
			$data = $this->data( $id );
			if ( ! $data ) {
				continue;
			}
			$actions = array();
			if ( $data['pending_order'] ) {
				$pending = wc_get_order( $data['pending_order'] );
				if ( $pending && $pending->needs_payment() ) {
					$actions[] = '<a class="button" href="' . esc_url( $pending->get_checkout_payment_url() ) . '">' . esc_html__( 'Pay now', 'bright-addons-for-woocommerce' ) . '</a>';
				}
			}
			if ( $this->on( 'cancel' ) && in_array( $data['status'], array( 'active', 'on-hold', 'paused' ), true ) ) {
				$actions[] = '<a class="button bafw-sub-cancel" href="' . esc_url( $this->action_url( $id, 'cancel' ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Cancel this subscription?', 'bright-addons-for-woocommerce' ) ) . '\');">' . esc_html__( 'Cancel', 'bright-addons-for-woocommerce' ) . '</a>';
			}
			/**
			 * Customer actions (Pro: pause / resume).
			 *
			 * @param array $actions HTML links.
			 * @param int   $id      Subscription.
			 * @param array $data    Data.
			 */
			$actions = (array) apply_filters( 'bafw_subscription_actions', $actions, $id, $data );
			$next    = in_array( $data['status'], array( 'active', 'on-hold' ), true ) && $data['next'] ? date_i18n( get_option( 'date_format' ), (int) $data['next'] ) : '&ndash;';
			echo '<tr><td data-title="' . esc_attr__( 'Subscription', 'bright-addons-for-woocommerce' ) . '">' . esc_html( $data['name'] ) . ( $data['qty'] > 1 ? ' &times; ' . esc_html( (string) $data['qty'] ) : '' ) . '<br><small>' . esc_html( $this->every( $data['plan'] ) ) . '</small></td>';
			echo '<td data-title="' . esc_attr__( 'Status', 'bright-addons-for-woocommerce' ) . '"><span class="bafw-sub-status bafw-sub-status--' . esc_attr( sanitize_html_class( $data['status'] ) ) . '">' . esc_html( isset( $labels[ $data['status'] ] ) ? $labels[ $data['status'] ] : $data['status'] ) . '</span></td>';
			echo '<td data-title="' . esc_attr__( 'Next payment', 'bright-addons-for-woocommerce' ) . '">' . wp_kses_post( $next ) . '</td>';
			echo '<td data-title="' . esc_attr__( 'Price', 'bright-addons-for-woocommerce' ) . '">' . wp_kses_post( wc_price( (float) $data['price'] * max( 1, (int) $data['qty'] ) ) ) . '</td>';
			echo '<td>' . wp_kses_post( implode( ' ', $actions ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Customer actions.
	 */
	public function customer_action() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified below.
		if ( ! isset( $_GET['bafw_sub'], $_GET['bafw_do'], $_GET['_wpnonce'] ) || ! is_user_logged_in() ) {
			return;
		}
		$id = absint( $_GET['bafw_sub'] );
		$do = sanitize_key( wp_unslash( $_GET['bafw_do'] ) );
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bafw-sub-' . $id . '-' . $do ) ) {
			return;
		}
		// phpcs:enable
		$data = $this->data( $id );
		if ( ! $data || (int) $data['user_id'] !== get_current_user_id() ) {
			return;
		}
		if ( 'cancel' === $do && $this->on( 'cancel' ) && in_array( $data['status'], array( 'active', 'on-hold', 'paused' ), true ) ) {
			$data['status'] = 'cancelled';
			$this->save_data( $id, $data );
			wc_add_notice( __( 'Your subscription is cancelled.', 'bright-addons-for-woocommerce' ) );
			bafw_mail( get_option( 'admin_email' ), __( 'A subscription was cancelled', 'bright-addons-for-woocommerce' ), __( 'Subscription cancelled', 'bright-addons-for-woocommerce' ), '<p>' . esc_html( get_the_title( $id ) ) . '</p>' );
		}
		/**
		 * Other customer actions (Pro).
		 *
		 * @param string $do   Action.
		 * @param int    $id   Subscription.
		 * @param array  $data Data.
		 */
		do_action( 'bafw_subscription_customer_action', $do, $id, $data );
		wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		return array(
			'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'       => __( 'Subscription', 'bright-addons-for-woocommerce' ),
			'bafw_status' => __( 'Status', 'bright-addons-for-woocommerce' ),
			'bafw_next'   => __( 'Next payment', 'bright-addons-for-woocommerce' ),
			'bafw_total'  => __( 'Price', 'bright-addons-for-woocommerce' ),
			'date'        => __( 'Started', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Column values.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Subscription.
	 */
	public function column( $column, $post_id ) {
		$data = $this->data( $post_id );
		if ( ! $data ) {
			return;
		}
		$labels = $this->statuses();
		if ( 'bafw_status' === $column ) {
			$class = 'active' === $data['status'] ? 'bafw-pill--green' : ( in_array( $data['status'], array( 'on-hold', 'pending', 'paused' ), true ) ? 'bafw-pill--amber' : 'bafw-pill--red' );
			echo '<span class="bafw-pill ' . esc_attr( $class ) . '">' . esc_html( isset( $labels[ $data['status'] ] ) ? $labels[ $data['status'] ] : $data['status'] ) . '</span>';
		} elseif ( 'bafw_next' === $column ) {
			echo esc_html( in_array( $data['status'], array( 'active', 'on-hold' ), true ) && $data['next'] ? date_i18n( get_option( 'date_format' ), (int) $data['next'] ) : '-' );
		} elseif ( 'bafw_total' === $column ) {
			echo wp_kses_post( wc_price( (float) $data['price'] * max( 1, (int) $data['qty'] ) ) ) . '<br><small>' . esc_html( $this->every( $data['plan'] ) ) . '</small>';
		}
	}

	/**
	 * Boxes.
	 */
	public function meta_boxes() {
		remove_meta_box( 'submitdiv', self::CPT, 'side' );
		add_meta_box( 'bafw-sub', __( 'Subscription details', 'bright-addons-for-woocommerce' ), array( $this, 'details_box' ), self::CPT, 'normal', 'high' );
		add_meta_box( 'bafw-sub-actions', __( 'Actions', 'bright-addons-for-woocommerce' ), array( $this, 'actions_box' ), self::CPT, 'side', 'high' );
	}

	/**
	 * Details.
	 *
	 * @param WP_Post $post Post.
	 */
	public function details_box( $post ) {
		$data = $this->data( $post->ID );
		if ( ! $data ) {
			return;
		}
		$labels = $this->statuses();
		$parent = wc_get_order( $data['parent'] );
		$rows   = array(
			__( 'Status', 'bright-addons-for-woocommerce' )           => isset( $labels[ $data['status'] ] ) ? $labels[ $data['status'] ] : $data['status'],
			__( 'Customer', 'bright-addons-for-woocommerce' )         => $data['email'],
			__( 'Product', 'bright-addons-for-woocommerce' )          => $data['name'] . ' x ' . $data['qty'],
			__( 'Plan', 'bright-addons-for-woocommerce' )             => $this->every( $data['plan'] ),
			__( 'Payments made', 'bright-addons-for-woocommerce' )    => (string) $data['payments'],
			__( 'Next payment', 'bright-addons-for-woocommerce' )     => $data['next'] ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $data['next'] ) : '-',
		);
		echo '<table class="widefat striped" style="max-width:640px"><tbody>';
		foreach ( $rows as $k => $v ) {
			echo '<tr><th style="width:180px">' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
		}
		if ( $parent ) {
			echo '<tr><th>' . esc_html__( 'First order', 'bright-addons-for-woocommerce' ) . '</th><td><a href="' . esc_url( $parent->get_edit_order_url() ) . '">#' . esc_html( $parent->get_order_number() ) . '</a></td></tr>';
		}
		if ( $data['pending_order'] && wc_get_order( $data['pending_order'] ) ) {
			$pending = wc_get_order( $data['pending_order'] );
			echo '<tr><th>' . esc_html__( 'Renewal waiting for payment', 'bright-addons-for-woocommerce' ) . '</th><td><a href="' . esc_url( $pending->get_edit_order_url() ) . '">#' . esc_html( $pending->get_order_number() ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Admin actions.
	 *
	 * @param WP_Post $post Post.
	 */
	public function actions_box( $post ) {
		$data = $this->data( $post->ID );
		if ( ! $data ) {
			return;
		}
		$links = array();
		if ( in_array( $data['status'], array( 'active', 'on-hold', 'paused' ), true ) ) {
			$links['renew']  = __( 'Create renewal order now', 'bright-addons-for-woocommerce' );
			$links['cancel'] = __( 'Cancel subscription', 'bright-addons-for-woocommerce' );
		}
		if ( in_array( $data['status'], array( 'cancelled', 'on-hold', 'paused', 'pending' ), true ) ) {
			$links['activate'] = __( 'Set active', 'bright-addons-for-woocommerce' );
		}
		foreach ( $links as $do => $label ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=bafw_sub_action&do=' . $do . '&sub=' . $post->ID ), 'bafw-sub-admin-' . $post->ID );
			echo '<p><a class="button' . ( 'cancel' === $do ? '' : ' button-primary' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
		}
		echo '<p><a class="submitdelete" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'bright-addons-for-woocommerce' ) . '</a></p>';
	}

	/**
	 * Handle admin actions.
	 */
	public function admin_action() {
		$id = isset( $_GET['sub'] ) ? absint( $_GET['sub'] ) : 0;
		check_admin_referer( 'bafw-sub-admin-' . $id );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'bright-addons-for-woocommerce' ) );
		}
		$do   = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$data = $this->data( $id );
		if ( $data ) {
			if ( 'cancel' === $do ) {
				$data['status'] = 'cancelled';
				$this->save_data( $id, $data );
			} elseif ( 'activate' === $do ) {
				$data['status'] = 'active';
				if ( ! $data['next'] || $data['next'] < time() ) {
					$data['next'] = $this->add_period( time(), $data['plan'] );
				}
				$this->save_data( $id, $data );
			} elseif ( 'renew' === $do && ! $data['pending_order'] ) {
				$this->create_renewal( $id );
			}
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Product fields                                                      */
	/* ------------------------------------------------------------------ */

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
				'id'            => '_bafw_sub',
				'label'         => __( 'Subscription', 'bright-addons-for-woocommerce' ),
				'description'   => __( 'Sell this simple product as a subscription (the price is charged each period)', 'bright-addons-for-woocommerce' ),
				'value'         => 'yes' === $product->get_meta( '_bafw_sub' ) ? 'yes' : 'no',
				'wrapper_class' => 'show_if_simple',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => '_bafw_sub_interval',
				'label'         => __( 'Renews every', 'bright-addons-for-woocommerce' ),
				'options'       => array_combine( range( 1, 12 ), range( 1, 12 ) ),
				'value'         => (string) max( 1, absint( $product->get_meta( '_bafw_sub_interval' ) ) ),
				'wrapper_class' => 'show_if_simple',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => '_bafw_sub_period',
				'label'         => __( 'Period', 'bright-addons-for-woocommerce' ),
				'options'       => $this->periods(),
				'value'         => (string) ( $product->get_meta( '_bafw_sub_period' ) ? $product->get_meta( '_bafw_sub_period' ) : 'month' ),
				'wrapper_class' => 'show_if_simple',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => '_bafw_sub_length',
				'label'             => __( 'Number of payments', 'bright-addons-for-woocommerce' ),
				'type'              => 'number',
				'value'             => (string) $product->get_meta( '_bafw_sub_length' ),
				'placeholder'       => __( 'Until cancelled', 'bright-addons-for-woocommerce' ),
				'custom_attributes' => array( 'min' => '0' ),
				'wrapper_class'     => 'show_if_simple',
			)
		);
		do_action( 'bafw_subscriptions_product_fields', $product );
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
		$product->update_meta_data( '_bafw_sub', isset( $_POST['_bafw_sub'] ) ? 'yes' : 'no' );
		$period = isset( $_POST['_bafw_sub_period'] ) ? sanitize_key( wp_unslash( $_POST['_bafw_sub_period'] ) ) : 'month';
		$product->update_meta_data( '_bafw_sub_period', array_key_exists( $period, $this->periods() ) ? $period : 'month' );
		$product->update_meta_data( '_bafw_sub_interval', isset( $_POST['_bafw_sub_interval'] ) ? (string) max( 1, min( 12, absint( $_POST['_bafw_sub_interval'] ) ) ) : '1' );
		$length = isset( $_POST['_bafw_sub_length'] ) ? absint( $_POST['_bafw_sub_length'] ) : 0;
		// phpcs:enable
		$product->update_meta_data( '_bafw_sub_length', $length ? (string) $length : '' );
		do_action( 'bafw_subscriptions_save_product', $product );
	}
}
