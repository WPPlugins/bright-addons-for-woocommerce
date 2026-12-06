<?php
/**
 * Abandoned Cart Recovery module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Save carts, email a reminder with a link that restores the cart.
 */
class BAFW_Abandoned_Cart extends BAFW_Module {

	const DB_VERSION = '1';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'abandoned_cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Abandoned Cart Recovery', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'When a shopper leaves without paying, email them a reminder with a link that brings their cart back.', 'bright-addons-for-woocommerce' );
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
			__( 'Up to 3 reminder emails', 'bright-addons-for-woocommerce' ),
			__( 'A unique discount coupon in the email', 'bright-addons-for-woocommerce' ),
			__( 'Your own email subject and text', 'bright-addons-for-woocommerce' ),
			__( 'Email templates, your button text, color and shape', 'bright-addons-for-woocommerce' ),
			__( 'Checkout notice title, icon, layout and color', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bafw_carts';
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	protected function fields() {
		return array(
			array(
				'title'             => __( 'Abandoned after (minutes)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'after' ),
				'type'              => 'number',
				'default'           => '60',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '15' ),
			),
			array(
				'title'             => __( 'Send the reminder after (hours)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'delay' ),
				'type'              => 'number',
				'default'           => '1',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '0', 'step' => 'any' ),
			),
			array(
				'title'   => __( 'Email subject', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'subject' ),
				'type'    => 'text',
				'default' => __( 'You left something in your cart', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Checkout notice', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Shown under the email field at checkout. Empty = no notice.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'notice' ),
				'type'    => 'text',
				'default' => __( 'We save your cart so we can send you a reminder if you do not finish your order.', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'    => __( 'Email preview', 'bright-addons-for-woocommerce' ),
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'preview' ),
				'callback' => array( $this, 'admin_preview' ),
			),
			array(
				'title'             => __( 'Delete records after (days)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'keep' ),
				'type'              => 'number',
				'default'           => '30',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1' ),
			),
			array(
				'title'    => __( 'Recent carts', 'bright-addons-for-woocommerce' ),
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'list' ),
				'callback' => array( $this, 'admin_list' ),
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'install' ) );
		add_action( 'admin_init', array( $this, 'schedule' ) );
		add_action( 'woocommerce_cart_updated', array( $this, 'save_logged_in' ), 20 );
		add_action( 'wc_ajax_bafw_ac_capture', array( $this, 'ajax_capture' ) );
		add_action( 'woocommerce_store_api_cart_update_customer_from_request', array( $this, 'capture_block' ), 20, 2 );
		add_action( 'woocommerce_store_api_checkout_update_customer_from_request', array( $this, 'capture_block' ), 20, 2 );
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'notice' ) );
		add_filter( 'render_block_woocommerce/checkout-contact-information-block', array( $this, 'block_notice' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'woocommerce_new_order', array( $this, 'order_placed' ), 20, 2 );
		add_action( 'bafw_ac_tick', array( $this, 'tick' ) );
		add_action( 'wp_loaded', array( $this, 'handle_links' ), 30 );
		add_action( 'wp_loaded', array( $this, 'handle_confirm' ), 30 );
	}

	/**
	 * Create the table.
	 */
	public function install() {
		if ( get_option( 'bafw_ac_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			session_key VARCHAR(64) NOT NULL DEFAULT '',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			email VARCHAR(190) NOT NULL DEFAULT '',
			first_name VARCHAR(100) NOT NULL DEFAULT '',
			cart LONGTEXT NULL,
			total DECIMAL(19,4) NOT NULL DEFAULT 0,
			currency VARCHAR(8) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			token VARCHAR(64) NOT NULL DEFAULT '',
			mails INT UNSIGNED NOT NULL DEFAULT 0,
			order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			coupon VARCHAR(64) NOT NULL DEFAULT '',
			created DATETIME NOT NULL,
			updated DATETIME NOT NULL,
			last_mail DATETIME NULL,
			PRIMARY KEY  (id),
			KEY session_key (session_key),
			KEY status (status),
			KEY token (token)
			) {$charset};"
		);
		update_option( 'bafw_ac_db', self::DB_VERSION );
	}

	/**
	 * Run the check every 15 minutes.
	 */
	public function schedule() {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'bafw_ac_tick' ) ) {
			as_schedule_recurring_action( time() + 300, 15 * MINUTE_IN_SECONDS, 'bafw_ac_tick', array(), 'bafw' );
		}
	}

	/**
	 * Whether the table exists.
	 *
	 * @return bool
	 */
	protected function ready() {
		return get_option( 'bafw_ac_db' ) === self::DB_VERSION;
	}

	/**
	 * Cart contents as a small array.
	 *
	 * @return array
	 */
	protected function cart_items() {
		$items = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$items[] = array(
				'product_id'   => (int) $item['product_id'],
				'variation_id' => (int) $item['variation_id'],
				'variation'    => isset( $item['variation'] ) ? array_map( 'sanitize_text_field', (array) $item['variation'] ) : array(),
				'quantity'     => (int) $item['quantity'],
			);
		}
		return $items;
	}

	/**
	 * Save the current cart.
	 *
	 * @param string $email      Email.
	 * @param string $first_name First name.
	 */
	public function save( $email = '', $first_name = '' ) {
		if ( ! $this->ready() || ! WC()->cart || ! WC()->session ) {
			return;
		}
		$key = (string) WC()->session->get_customer_id();
		if ( '' === $key ) {
			return;
		}
		// Skip the database when nothing changed since the last save.
		$hash = md5( WC()->cart->get_cart_hash() . '|' . $email . '|' . $first_name );
		if ( WC()->session->get( 'bafw_ac_hash' ) === $hash ) {
			return;
		}
		WC()->session->set( 'bafw_ac_hash', $hash );
		global $wpdb;
		$table = self::table();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE session_key = %s AND status IN ('active','abandoned') ORDER BY id DESC LIMIT 1", $table, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the row changes on every cart update, so it is not cached.
		if ( WC()->cart->is_empty() ) {
			if ( $row ) {
				$wpdb->delete( $table, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			}
			return;
		}
		$now  = current_time( 'mysql', true );
		$data = array(
			'user_id'  => get_current_user_id(),
			'cart'     => wp_json_encode( $this->cart_items() ),
			'total'    => (float) WC()->cart->get_subtotal(),
			'currency' => get_woocommerce_currency(),
			'updated'  => $now,
			'status'   => 'active',
		);
		if ( $email ) {
			$data['email'] = substr( $email, 0, 190 );
		}
		if ( $first_name ) {
			$data['first_name'] = substr( $first_name, 0, 100 );
		}
		if ( $row ) {
			$wpdb->update( $table, $data, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		} else {
			$data['session_key'] = $key;
			$data['token']       = wp_generate_password( 32, false, false );
			$data['created']     = $now;
			$wpdb->insert( $table, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
	}

	/**
	 * Logged-in shoppers.
	 */
	public function save_logged_in() {
		if ( ! is_user_logged_in() || wp_doing_cron() ) {
			return;
		}
		$user = wp_get_current_user();
		$this->save( (string) $user->user_email, (string) $user->first_name );
	}

	/**
	 * Classic checkout: email typed.
	 */
	public function ajax_capture() {
		check_ajax_referer( 'bafw-ac', 'nonce' );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name  = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		if ( is_email( $email ) && bafw_rate_ok( 'ac_capture', 30, 600 ) ) {
			$this->save( $email, $name );
		}
		wp_send_json_success();
	}

	/**
	 * Block checkout: customer details sent.
	 *
	 * @param WC_Customer     $customer Customer.
	 * @param WP_REST_Request $request  Request.
	 */
	public function capture_block( $customer, $request ) {
		$email = $customer instanceof WC_Customer ? (string) $customer->get_billing_email() : '';
		if ( is_email( $email ) ) {
			$this->save( $email, (string) $customer->get_billing_first_name() );
		}
	}

	/**
	 * Script for the classic checkout.
	 */
	public function assets() {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
			$this->enqueue(
				array(
					'endpoint' => bafw_ajax_url( 'ac_capture' ),
					'nonce'    => wp_create_nonce( 'bafw-ac' ),
				),
				'bafwAc'
			);
		}
	}

	/**
	 * Notice text.
	 *
	 * @return string
	 */
	protected function notice_html() {
		$text = trim( (string) $this->get( 'notice' ) );
		if ( '' === $text ) {
			return '';
		}
		$look = $this->look();
		$this->enqueue();
		$out  = '<div class="bafw-ac-notice bafw-ac-notice--' . esc_attr( sanitize_html_class( (string) $look['notice_layout'] ) ) . '">';
		if ( 'none' !== $look['notice_icon'] ) {
			$out .= '<span class="bafw-ac-notice__icon" aria-hidden="true">' . wp_kses( bafw_icon( (string) $look['notice_icon'] ), bafw_svg_kses() ) . '</span>';
		}
		$out .= '<span class="bafw-ac-notice__body">';
		if ( '' !== $look['notice_title'] ) {
			$out .= '<strong class="bafw-ac-notice__title">' . esc_html( (string) $look['notice_title'] ) . '</strong>';
		}
		return $out . '<span class="bafw-ac-notice__text">' . esc_html( $text ) . '</span></span></div>';
	}

	/**
	 * Look of the checkout notice and the emails (Pro: settings).
	 *
	 * @return array
	 */
	public function look() {
		/**
		 * Abandoned cart notice and email look.
		 *
		 * @param array $look Settings.
		 */
		return wp_parse_args(
			(array) apply_filters( 'bafw_ac_look', array() ),
			array(
				'notice_title'  => __( "Don't leave your cart behind!", 'bright-addons-for-woocommerce' ),
				'notice_icon'   => 'cart',
				'notice_layout' => 'box',
				'template'      => 'modern',
				'heading'       => __( 'Your cart is waiting', 'bright-addons-for-woocommerce' ),
				'button_text'   => __( 'Return to your cart', 'bright-addons-for-woocommerce' ),
				'button_color'  => '#6a4dff',
				'button_shape'  => 'rounded',
			)
		);
	}

	/**
	 * Email body.
	 *
	 * @param string $text    Intro text.
	 * @param array  $items   Items: name, qty, img, price.
	 * @param string $extra   Extra HTML (coupon).
	 * @param string $restore Return link.
	 * @param string $unsub   Unsubscribe link.
	 * @return string
	 */
	public function email_body( $text, $items, $extra, $restore, $unsub ) {
		$look   = $this->look();
		$color  = sanitize_hex_color( (string) $look['button_color'] );
		$color  = $color ? $color : '#6a4dff';
		$radius = array(
			'rounded' => '8px',
			'pill'    => '999px',
			'square'  => '0',
		);
		$radius = isset( $radius[ $look['button_shape'] ] ) ? $radius[ $look['button_shape'] ] : '8px';
		$modern = 'modern' === $look['template'];
		$list   = '';
		foreach ( $items as $item ) {
			$cell  = $modern ? 'padding:10px 12px;border-top:1px solid #eeecf5' : 'padding:6px 8px 6px 0';
			$list .= '<tr><td style="' . $cell . ';width:64px">' . ( $item['img'] ? '<img src="' . esc_url( $item['img'] ) . '" width="56" height="56" alt="" style="display:block;border-radius:8px">' : '' ) . '</td><td style="' . $cell . '"><strong>' . esc_html( $item['name'] ) . '</strong><br><span style="color:#777">&times; ' . esc_html( (string) $item['qty'] ) . '</span></td><td style="' . $cell . ';text-align:right;white-space:nowrap">' . wp_kses_post( $item['price'] ) . '</td></tr>';
		}
		$html  = '<p>' . esc_html( $text ) . '</p>';
		$html .= '<table cellspacing="0" cellpadding="0" style="width:100%;' . ( $modern ? 'border:1px solid #eeecf5;border-radius:10px;border-collapse:separate;overflow:hidden' : '' ) . '">' . $list . '</table>' . $extra;
		$html .= '<p style="margin-top:22px;text-align:' . ( 'minimal' === $look['template'] ? 'left' : 'center' ) . '"><a href="' . esc_url( $restore ) . '" style="display:inline-block;padding:13px 26px;background:' . esc_attr( $color ) . ';color:#fff;border-radius:' . esc_attr( $radius ) . ';text-decoration:none;font-weight:bold">' . esc_html( (string) $look['button_text'] ) . '</a></p>';
		$html .= '<p style="font-size:12px;color:#888">' . esc_html__( 'Do not want these reminders?', 'bright-addons-for-woocommerce' ) . ' <a href="' . esc_url( $unsub ) . '">' . esc_html__( 'Unsubscribe', 'bright-addons-for-woocommerce' ) . '</a></p>';
		return $html;
	}

	/**
	 * Settings: preview of the first reminder with sample products.
	 */
	public function admin_preview() {
		$steps = $this->steps();
		$step  = $steps ? reset( $steps ) : array(
			'subject' => $this->get( 'subject' ),
			'text'    => '',
		);
		$items = array();
		$ids   = wc_get_products(
			array(
				'limit'  => 2,
				'status' => 'publish',
				'return' => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$items[] = array(
					'name'  => $p->get_name(),
					'qty'   => 1,
					'img'   => wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_gallery_thumbnail' ),
					'price' => wc_price( (float) $p->get_price() ),
				);
			}
		}
		if ( ! $items ) {
			$items[] = array(
				'name'  => __( 'Sample product', 'bright-addons-for-woocommerce' ),
				'qty'   => 1,
				'img'   => wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ),
				'price' => wc_price( 25 ),
			);
		}
		$look    = $this->look();
		$name    = __( 'Anna', 'bright-addons-for-woocommerce' );
		$subject = str_replace( '{first_name}', $name, (string) $step['subject'] );
		$text    = str_replace( '{first_name}', $name, (string) $step['text'] );
		echo '<div class="bafw-mail-preview"><div class="bafw-mail-preview__bar"><span></span><span></span><span></span><strong>' . esc_html( $subject ) . '</strong></div>';
		echo '<div class="bafw-mail-preview__head" style="background:' . esc_attr( (string) sanitize_hex_color( (string) get_option( 'woocommerce_email_base_color', '#6a4dff' ) ) ) . '">' . esc_html( (string) $look['heading'] ) . '</div>';
		echo '<div class="bafw-mail-preview__body">' . wp_kses_post( $this->email_body( $text, $items, '', '#', '#' ) ) . '</div></div>';
		echo '<p class="description">' . esc_html__( 'Save changes to update the preview. Real emails use your WooCommerce email header and footer.', 'bright-addons-for-woocommerce' ) . '</p>';
	}

	/**
	 * Classic checkout notice.
	 */
	public function notice() {
		echo wp_kses( $this->notice_html(), bafw_ui_kses() );
	}

	/**
	 * Block checkout notice.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_notice( $content ) {
		return $content . wp_kses( $this->notice_html(), bafw_ui_kses() );
	}

	/**
	 * A new order: the cart is recovered or simply bought.
	 *
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order.
	 */
	public function order_placed( $order_id, $order = null ) {
		if ( ! $this->ready() || ! WC()->session ) {
			return;
		}
		global $wpdb;
		$table = self::table();
		$key   = (string) WC()->session->get_customer_id();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE session_key = %s AND status IN ('active','abandoned','clicked') ORDER BY id DESC LIMIT 1", $table, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; read once when the order is placed.
		if ( ! $row ) {
			return;
		}
		if ( (int) $row->mails > 0 ) {
			$wpdb->update( $table, array( 'status' => 'recovered', 'order_id' => absint( $order_id ), 'updated' => current_time( 'mysql', true ) ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
			if ( $order ) {
				$order->add_order_note( __( 'Recovered by an abandoned cart reminder (Bright Addons).', 'bright-addons-for-woocommerce' ) );
			}
		} else {
			$wpdb->delete( $table, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
	}

	/**
	 * Mark abandoned carts, send reminders, delete old records.
	 */
	public function tick() {
		if ( ! $this->ready() ) {
			return;
		}
		global $wpdb;
		$table = self::table();
		$after = max( 15, absint( $this->get( 'after' ) ) );
		$cut   = gmdate( 'Y-m-d H:i:s', time() - $after * MINUTE_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table, updated by the scheduled task; not cached.
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'abandoned' WHERE status = 'active' AND updated < %s", $table, $cut ) );
		$keep = max( 1, absint( $this->get( 'keep' ) ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE updated < %s", $table, gmdate( 'Y-m-d H:i:s', time() - $keep * DAY_IN_SECONDS ) ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status = 'abandoned' AND email <> '' ORDER BY updated ASC LIMIT 50", $table ) );
		// phpcs:enable
		foreach ( $rows as $row ) {
			$this->maybe_mail( $row );
		}
	}

	/**
	 * Email steps: list of [ hours after abandoning, subject, text ].
	 *
	 * @return array
	 */
	public function steps() {
		/**
		 * Reminder emails (Pro: up to 3).
		 *
		 * @param array $steps Steps.
		 */
		return (array) apply_filters(
			'bafw_ac_steps',
			array(
				array(
					'hours'   => (float) $this->get( 'delay' ),
					'subject' => (string) $this->get( 'subject' ),
					'text'    => __( 'Hi {first_name}, you left some items in your cart. They are still waiting for you.', 'bright-addons-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Send the next reminder when it is due.
	 *
	 * @param object $row Record.
	 */
	public function maybe_mail( $row ) {
		$steps = $this->steps();
		$step  = isset( $steps[ (int) $row->mails ] ) ? $steps[ (int) $row->mails ] : null;
		if ( ! $step ) {
			return;
		}
		// Due a number of hours after the last cart activity (never before the cart counts as abandoned).
		$due = strtotime( $row->updated . ' UTC' ) + max( max( 15, absint( $this->get( 'after' ) ) ) * MINUTE_IN_SECONDS, (int) round( (float) $step['hours'] * HOUR_IN_SECONDS ) );
		if ( time() < $due ) {
			return;
		}
		$items = json_decode( (string) $row->cart, true );
		if ( ! is_array( $items ) || ! $items ) {
			return;
		}
		$list = array();
		foreach ( array_slice( $items, 0, 6 ) as $item ) {
			$p = wc_get_product( $item['variation_id'] ? $item['variation_id'] : $item['product_id'] );
			if ( ! $p ) {
				continue;
			}
			$img    = wp_get_attachment_image_url( $p->get_image_id() ? $p->get_image_id() : ( $p->get_parent_id() ? get_post_thumbnail_id( $p->get_parent_id() ) : 0 ), 'woocommerce_gallery_thumbnail' );
			$list[] = array(
				'name'  => $p->get_name(),
				'qty'   => (int) $item['quantity'],
				'img'   => $img ? $img : '',
				'price' => wc_price( (float) $p->get_price() * (int) $item['quantity'], array( 'currency' => $row->currency ) ),
			);
		}
		$restore = add_query_arg( 'bafw_ac_restore', $row->token, home_url( '/' ) );
		$unsub   = add_query_arg( 'bafw_ac_unsub', $row->token, home_url( '/' ) );
		$name    = '' !== $row->first_name ? $row->first_name : __( 'there', 'bright-addons-for-woocommerce' );
		$text    = str_replace( '{first_name}', $name, (string) $step['text'] );
		/**
		 * Extra email content (Pro: coupon).
		 *
		 * @param string $html HTML.
		 * @param object $row  Record.
		 * @param int    $step Step index.
		 */
		$extra = (string) apply_filters( 'bafw_ac_email_extra', '', $row, (int) $row->mails );
		$html  = $this->email_body( $text, $list, $extra, $restore, $unsub );
		$look  = $this->look();
		bafw_mail( $row->email, str_replace( '{first_name}', $name, (string) $step['subject'] ), (string) $look['heading'], $html );
		global $wpdb;
		$wpdb->update( self::table(), array( 'mails' => (int) $row->mails + 1, 'last_mail' => current_time( 'mysql', true ) ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Keep only the characters a token can have.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	private static function clean_token( $token ) {
		return substr( (string) preg_replace( '/[^A-Za-z0-9]/', '', $token ), 0, 64 );
	}

	/**
	 * Saved cart row for a token, or null.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	private function row_for_token( $token ) {
		if ( strlen( $token ) < 20 ) {
			return null;
		}
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s LIMIT 1', self::table(), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; read once per email link.
		if ( ! $row || ! hash_equals( (string) $row->token, $token ) ) {
			return null;
		}
		return $row;
	}

	/**
	 * Restore and unsubscribe links from the reminder emails.
	 *
	 * Opening a link never changes anything. It shows a short page that asks the visitor to confirm,
	 * and only that confirmation (a POST with a nonce) restores the cart or stops the emails.
	 */
	public function handle_links() {
		if ( ! $this->ready() || 'POST' === $this->request_method() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Opening the link only shows a confirmation page; nothing is changed here.
		$restore = isset( $_GET['bafw_ac_restore'] ) ? self::clean_token( sanitize_text_field( wp_unslash( $_GET['bafw_ac_restore'] ) ) ) : '';
		$unsub   = isset( $_GET['bafw_ac_unsub'] ) ? self::clean_token( sanitize_text_field( wp_unslash( $_GET['bafw_ac_unsub'] ) ) ) : '';
		// phpcs:enable
		if ( '' === $restore && '' === $unsub ) {
			return;
		}
		$do    = '' !== $restore ? 'restore' : 'unsub';
		$token = '' !== $restore ? $restore : $unsub;
		if ( ! $this->row_for_token( $token ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		$this->confirm_page( $do, $token );
	}

	/**
	 * Confirmation page for a restore or unsubscribe link.
	 *
	 * @param string $do    restore or unsub.
	 * @param string $token Token.
	 */
	private function confirm_page( $do, $token ) {
		if ( 'restore' === $do ) {
			$title  = __( 'Restore your saved cart', 'bright-addons-for-woocommerce' );
			$text   = __( 'Add the products you left in your cart back to it and continue to checkout.', 'bright-addons-for-woocommerce' );
			$button = __( 'Restore my cart', 'bright-addons-for-woocommerce' );
		} else {
			$title  = __( 'Stop cart reminders', 'bright-addons-for-woocommerce' );
			$text   = __( 'You will not get more emails about this cart.', 'bright-addons-for-woocommerce' );
			$button = __( 'Stop the emails', 'bright-addons-for-woocommerce' );
		}
		nocache_headers();
		$html  = '<h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p>';
		$html .= '<form method="post" action="' . esc_url( home_url( '/' ) ) . '">';
		$html .= '<input type="hidden" name="bafw_ac_token" value="' . esc_attr( $token ) . '">';
		$html .= wp_nonce_field( 'bafw-ac-' . $do, 'bafw_ac_nonce', false, false );
		$html .= '<p><button type="submit" class="button">' . esc_html( $button ) . '</button> ';
		$html .= '<a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'bright-addons-for-woocommerce' ) . '</a></p></form>';
		wp_die( wp_kses( $html, bafw_ui_kses() ), esc_html( $title ), array( 'response' => 200 ) );
	}

	/**
	 * Request method of the current request.
	 *
	 * @return string
	 */
	private function request_method() {
		return isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	}

	/**
	 * Confirmed restore or unsubscribe (POST from the confirmation page).
	 */
	public function handle_confirm() {
		if ( 'POST' !== $this->request_method() || ! $this->ready() ) {
			return;
		}
		// The nonce field is only present on our confirmation form; every other POST stops here.
		$nonce_value = isset( $_POST['bafw_ac_nonce'] ) ? sanitize_key( wp_unslash( $_POST['bafw_ac_nonce'] ) ) : '';
		if ( '' === $nonce_value ) {
			return;
		}
		$restore_ok = false !== wp_verify_nonce( $nonce_value, 'bafw-ac-restore' );
		$unsub_ok   = false !== wp_verify_nonce( $nonce_value, 'bafw-ac-unsub' );
		if ( ! $restore_ok && ! $unsub_ok ) {
			wc_add_notice( __( 'This link has expired. Please open it from the email again.', 'bright-addons-for-woocommerce' ), 'error' );
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
		$do = $restore_ok ? 'restore' : 'unsub';
		$token = isset( $_POST['bafw_ac_token'] ) ? self::clean_token( sanitize_text_field( wp_unslash( $_POST['bafw_ac_token'] ) ) ) : '';
		$row   = $this->row_for_token( $token );
		if ( ! $row ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		global $wpdb;
		if ( 'unsub' === $do ) {
			$wpdb->update( self::table(), array( 'status' => 'unsubscribed' ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			wc_add_notice( __( 'You will not get more cart reminders.', 'bright-addons-for-woocommerce' ) );
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
		if ( ! WC()->cart || in_array( $row->status, array( 'recovered', 'unsubscribed' ), true ) ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		// Add the saved products to the visitor's cart. The current cart is kept, never replaced.
		$in_cart = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$in_cart[] = (int) $item['product_id'] . ':' . (int) $item['variation_id'];
		}
		foreach ( (array) json_decode( (string) $row->cart, true ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['product_id'] ) ) {
				continue;
			}
			$product_id   = absint( $item['product_id'] );
			$variation_id = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
			if ( in_array( $product_id . ':' . $variation_id, $in_cart, true ) || ! bafw_product_is_public( wc_get_product( $product_id ) ) ) {
				continue;
			}
			$variation = isset( $item['variation'] ) ? array_map( 'sanitize_text_field', (array) $item['variation'] ) : array();
			WC()->cart->add_to_cart( $product_id, max( 1, absint( isset( $item['quantity'] ) ? $item['quantity'] : 1 ) ), $variation_id, $variation );
		}
		if ( $row->coupon && ! WC()->cart->has_discount( $row->coupon ) ) {
			WC()->cart->apply_coupon( $row->coupon );
		}
		// Fill the checkout for guests only, never change a logged-in account.
		if ( $row->email && WC()->customer && ! is_user_logged_in() ) {
			WC()->customer->set_billing_email( $row->email );
			if ( $row->first_name ) {
				WC()->customer->set_billing_first_name( $row->first_name );
			}
			WC()->customer->save();
		}
		$wpdb->update( self::table(), array( 'status' => 'clicked', 'session_key' => (string) WC()->session->get_customer_id() ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * Settings list.
	 */
	public function admin_list() {
		if ( ! $this->ready() ) {
			echo '<p>' . esc_html__( 'Turn the module on and reload this page to start saving carts.', 'bright-addons-for-woocommerce' ) . '</p>';
			return;
		}
		global $wpdb;
		$table = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table, shown on the settings screen; not cached.
		$stats = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n, SUM(total) AS t FROM %i GROUP BY status', $table ), OBJECT_K );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY updated DESC LIMIT 20', $table ) );
		// phpcs:enable
		$get = static function ( $key, $field ) use ( $stats ) {
			return isset( $stats[ $key ] ) ? $stats[ $key ]->$field : 0;
		};
		echo '<div class="bafw-stat-row">';
		echo '<div class="bafw-stat"><strong>' . esc_html( (string) ( (int) $get( 'abandoned', 'n' ) + (int) $get( 'clicked', 'n' ) ) ) . '</strong>' . esc_html__( 'Abandoned carts', 'bright-addons-for-woocommerce' ) . '</div>';
		echo '<div class="bafw-stat"><strong>' . esc_html( (string) (int) $get( 'recovered', 'n' ) ) . '</strong>' . esc_html__( 'Recovered', 'bright-addons-for-woocommerce' ) . '</div>';
		echo '<div class="bafw-stat"><strong>' . wp_kses_post( wc_price( (float) $get( 'recovered', 't' ) ) ) . '</strong>' . esc_html__( 'Recovered value', 'bright-addons-for-woocommerce' ) . '</div>';
		echo '</div>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No carts saved yet.', 'bright-addons-for-woocommerce' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped bafw-records"><thead><tr><th>' . esc_html__( 'Email', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Cart', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Status', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Emails sent', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Last change', 'bright-addons-for-woocommerce' ) . '</th></tr></thead><tbody>';
		$pill = array(
			'active'       => '',
			'abandoned'    => 'bafw-pill--amber',
			'clicked'      => 'bafw-pill--amber',
			'recovered'    => 'bafw-pill--green',
			'unsubscribed' => 'bafw-pill--red',
		);
		foreach ( $rows as $row ) {
			$count = 0;
			foreach ( (array) json_decode( (string) $row->cart, true ) as $item ) {
				$count += (int) $item['quantity'];
			}
			echo '<tr><td>' . esc_html( $row->email ? $row->email : __( '(no email yet)', 'bright-addons-for-woocommerce' ) ) . '</td><td>' . esc_html( sprintf( /* translators: %d: items */ _n( '%d item', '%d items', $count, 'bright-addons-for-woocommerce' ), $count ) ) . ', ' . wp_kses_post( wc_price( (float) $row->total, array( 'currency' => $row->currency ) ) ) . '</td><td><span class="bafw-pill ' . esc_attr( isset( $pill[ $row->status ] ) ? $pill[ $row->status ] : '' ) . '">' . esc_html( ucfirst( $row->status ) ) . '</span></td><td>' . esc_html( (string) $row->mails ) . '</td><td>' . esc_html( human_time_diff( strtotime( $row->updated . ' UTC' ) ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
