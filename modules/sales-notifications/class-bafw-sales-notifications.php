<?php
/**
 * Sales Notifications module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Small popups that show real recent purchases.
 */
class BAFW_Sales_Notifications extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'sales_notifications';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Sales Notifications', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Small popups with real recent purchases ("Anna from Berlin bought a Hoodie 5 minutes ago") to build trust.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'bell';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( '"12 sold in the last 24 hours" on product pages', 'bright-addons-for-woocommerce' ),
			__( 'Position and dark design', 'bright-addons-for-woocommerce' ),
			__( 'Hide on chosen pages, mobile on or off', 'bright-addons-for-woocommerce' ),
			__( 'Choose what the popup shows: name, place, product, time, image', 'bright-addons-for-woocommerce' ),
			__( 'Card, compact or pill layout, colors and animations', 'bright-addons-for-woocommerce' ),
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
				'title'             => __( 'Orders from the last (days)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'days' ),
				'type'              => 'number',
				'default'           => '14',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1', 'max' => '90' ),
			),
			array(
				'title'   => __( 'Buyer name', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'name' ),
				'type'    => 'select',
				'default' => 'first',
				'options' => array(
					'first'   => __( 'First name only (Anna)', 'bright-addons-for-woocommerce' ),
					'someone' => __( 'No name ("Someone")', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Place', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'place' ),
				'type'    => 'select',
				'default' => 'city',
				'options' => array(
					'city'    => __( 'City', 'bright-addons-for-woocommerce' ),
					'country' => __( 'Country', 'bright-addons-for-woocommerce' ),
					'none'    => __( 'Do not show', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'             => __( 'First popup after (seconds)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'delay' ),
				'type'              => 'number',
				'default'           => '6',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1' ),
			),
			array(
				'title'             => __( 'Time between popups (seconds)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'gap' ),
				'type'              => 'number',
				'default'           => '12',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '3' ),
			),
			array(
				'title'             => __( 'Popup shows for (seconds)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'show' ),
				'type'              => 'number',
				'default'           => '6',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '2' ),
			),
			array(
				'title'             => __( 'Popups per visit', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'limit' ),
				'type'              => 'number',
				'default'           => '5',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1', 'max' => '20' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Only real orders (processing or completed) are shown, with no last names, emails or addresses. Nothing is made up.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'wc_ajax_bafw_sales_feed', array( $this, 'feed' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'clear_cache' ) );
	}

	/**
	 * Script.
	 */
	public function assets() {
		if ( is_cart() || is_checkout() || is_account_page() ) {
			return;
		}
		/**
		 * Whether to show sales popups on this page.
		 *
		 * @param bool $show Show.
		 */
		if ( ! apply_filters( 'bafw_sales_notifications_show', true ) ) {
			return;
		}
		$this->enqueue(
			array(
				'feed'  => bafw_ajax_url( 'sales_feed' ),
				'delay' => max( 1, absint( $this->get( 'delay' ) ) ) * 1000,
				'gap'   => max( 3, absint( $this->get( 'gap' ) ) ) * 1000,
				'show'  => max( 2, absint( $this->get( 'show' ) ) ) * 1000,
				'limit' => max( 1, absint( $this->get( 'limit' ) ) ),
				'i18n'  => array(
					'close' => __( 'Close', 'bright-addons-for-woocommerce' ),
					/* translators: 1: buyer name, 2: place */
					'from'  => __( '%1$s from %2$s', 'bright-addons-for-woocommerce' ),
				),
				'clock' => bafw_icon( 'clock' ),
				'check' => bafw_icon( 'check' ),
				/**
				 * Parts of the popup to show (Pro: content toggles).
				 *
				 * @param array $parts name, place, product, time, image => bool.
				 */
				'parts' => (array) apply_filters(
					'bafw_sales_notifications_parts',
					array(
						'name'    => true,
						'place'   => true,
						'product' => true,
						'time'    => true,
						'image'   => true,
					)
				),
				/**
				 * Popup classes (Pro: position and design).
				 *
				 * @param string $classes Classes.
				 */
				'class' => (string) apply_filters( 'bafw_sales_notifications_class', 'bafw-sn--bottom-left' ),
			),
			'bafwSales'
		);
	}

	/**
	 * Clear the cached feed when orders change.
	 */
	public function clear_cache() {
		delete_transient( 'bafw_sales_feed' );
		update_option( 'bafw_sales_feed_v', absint( get_option( 'bafw_sales_feed_v', 1 ) ) + 1, true );
	}

	/**
	 * Recent purchases.
	 *
	 * @return array
	 */
	public function items() {
		/**
		 * Settings that change the feed, so a change makes a fresh feed.
		 *
		 * @param array $parts Parts.
		 */
		$key    = 'bafw_sales_feed_' . md5( (string) wp_json_encode( apply_filters( 'bafw_sales_notifications_cache', array( $this->get( 'days' ), $this->get( 'name' ), $this->get( 'place' ), get_option( 'bafw_sales_feed_v', 1 ) ) ) ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$days   = max( 1, min( 90, absint( $this->get( 'days' ) ) ) );
		$orders = wc_get_orders(
			array(
				'status'       => array( 'wc-processing', 'wc-completed' ),
				'limit'        => 20,
				'orderby'      => 'date',
				'order'        => 'DESC',
				'date_created' => '>' . ( time() - $days * DAY_IN_SECONDS ),
				'type'         => 'shop_order',
			)
		);
		$items  = array();
		$names  = WC()->countries ? WC()->countries->get_countries() : array();
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
				if ( ! $product ) {
					continue;
				}
				$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
				if ( ! bafw_product_is_public( $parent ) ) {
					continue;
				}
				$name = 'first' === $this->get( 'name' ) ? trim( (string) $order->get_billing_first_name() ) : '';
				$name = '' !== $name ? $name : __( 'Someone', 'bright-addons-for-woocommerce' );
				$city = '';
				if ( 'city' === $this->get( 'place' ) ) {
					$city = trim( (string) $order->get_billing_city() );
				} elseif ( 'country' === $this->get( 'place' ) ) {
					$code = $order->get_billing_country();
					$city = $code && isset( $names[ $code ] ) ? $names[ $code ] : '';
				}
				$created = $order->get_date_created();
				$image   = wp_get_attachment_image_url( $parent->get_image_id(), 'woocommerce_gallery_thumbnail' );
				$item = array(
					'name'  => $name,
					'place' => $city,
					'who'   => $city ? sprintf( /* translators: 1: buyer, 2: place */ __( '%1$s from %2$s', 'bright-addons-for-woocommerce' ), $name, $city ) : $name,
					'what'  => $parent->get_name(),
					'url'   => $parent->get_permalink(),
					'img'   => $image ? $image : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ),
					/* translators: %s: time, for example "5 minutes" */
					'when'  => $created ? sprintf( __( '%s ago', 'bright-addons-for-woocommerce' ), human_time_diff( $created->getTimestamp() ) ) : '',
					'label' => __( 'purchased', 'bright-addons-for-woocommerce' ),
				);
				/**
				 * One popup item (Pro: city and country together).
				 *
				 * @param array    $item  Item.
				 * @param WC_Order $order Order.
				 */
				$items[] = (array) apply_filters( 'bafw_sales_notifications_item', $item, $order );
				break;
			}
		}
		set_transient( $key, $items, 10 * MINUTE_IN_SECONDS );
		return $items;
	}

	/**
	 * AJAX feed.
	 */
	public function feed() {
		wp_send_json_success( array( 'items' => $this->items() ) );
	}
}
