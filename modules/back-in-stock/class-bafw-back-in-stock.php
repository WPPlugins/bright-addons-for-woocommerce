<?php
/**
 * Back in Stock Alerts module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Email me when available" for out-of-stock products.
 */
class BAFW_Back_In_Stock extends BAFW_Module {

	const CPT = 'bafw_stock_alert';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'back_in_stock';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Back in Stock Alerts', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Shoppers leave their email on sold-out products and get an email the moment they are back in stock.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'mail';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( '"12 people are waiting" on the product page', 'bright-addons-for-woocommerce' ),
			__( 'Your own email subject and text', 'bright-addons-for-woocommerce' ),
			__( 'Export the waiting list as CSV', 'bright-addons-for-woocommerce' ),
			__( 'Your own form text, button, icon and colors', 'bright-addons-for-woocommerce' ),
			__( 'Email to you when someone joins a waiting list', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Form title', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'title' ),
				'type'    => 'text',
				'default' => __( 'Email me when it is back in stock', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Consent text', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Shown with a checkbox. Empty = no checkbox.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'consent' ),
				'type'    => 'text',
				'default' => __( 'I agree to get one email about this product.', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Thank you message', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'thanks' ),
				'type'    => 'text',
				'default' => __( 'Thanks! We will email you when it is back.', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'    => __( 'Waiting list', 'bright-addons-for-woocommerce' ),
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'list' ),
				'callback' => array( $this, 'admin_list' ),
			),
		);
	}

	/**
	 * Records stay readable while the module is off.
	 */
	public function always() {
		if ( ! post_type_exists( self::CPT ) ) {
			register_post_type(
				self::CPT,
				array(
					'public'   => false,
					'show_ui'  => false,
					'rewrite'  => false,
					'supports' => array( 'title' ),
				)
			);
		}
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'form' ), 31 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_form' ) );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_form' ) );
		add_filter( 'render_block_woocommerce/product-stock-indicator', array( $this, 'block_form' ) );
		add_action( 'wc_ajax_bafw_stock_alert', array( $this, 'ajax_subscribe' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'status_changed' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'status_changed' ), 10, 3 );
		add_action( 'bafw_stock_alert_send', array( $this, 'send' ) );
		add_filter( 'woocommerce_get_price_html', array( $this, 'out_of_stock_tag' ), 30, 2 );
	}

	/**
	 * Card texts and icon (Pro: custom text, icon and tag).
	 *
	 * @return array
	 */
	public function texts() {
		/**
		 * Back in stock card texts.
		 *
		 * @param array $texts desc, button, icon, tag (empty tag = no tag).
		 */
		return (array) apply_filters(
			'bafw_stock_alert_texts',
			array(
				'desc'   => __( 'Leave your email and we will let you know as soon as it is available again.', 'bright-addons-for-woocommerce' ),
				'button' => __( 'Notify Me', 'bright-addons-for-woocommerce' ),
				'icon'   => 'bell',
				'tag'    => __( 'Out of Stock', 'bright-addons-for-woocommerce' ),
			)
		);
	}

	/**
	 * Large "Out of Stock" tag next to the price on the product page.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function out_of_stock_tag( $html, $product ) {
		if ( is_admin() || ! is_product() || ! $product instanceof WC_Product || $product->is_in_stock() || $product->get_id() !== get_queried_object_id() || '' === $html ) {
			return $html;
		}
		$texts = $this->texts();
		if ( empty( $texts['tag'] ) || did_action( 'woocommerce_after_single_product' ) ) {
			return $html;
		}
		$this->enqueue();
		return $html . ' <span class="bafw-oos-tag">' . esc_html( (string) $texts['tag'] ) . '</span>';
	}

	/**
	 * Form markup.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function form_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$variable = $product->is_type( 'variable' );
		if ( ! $variable && $product->is_in_stock() ) {
			return '';
		}
		$this->enqueue(
			array(
				'endpoint' => bafw_ajax_url( 'stock_alert' ),
				'nonce'    => wp_create_nonce( 'bafw-stock-alert' ),
			),
			'bafwStock'
		);
		$user    = wp_get_current_user();
		$consent = (string) $this->get( 'consent' );
		$texts   = $this->texts();
		$icon    = isset( $texts['icon'] ) ? (string) $texts['icon'] : 'bell';
		$out     = '<form class="bafw-stock-alert' . ( $variable ? ' is-variable' : '' ) . ( 'none' === $icon ? ' no-icon' : '' ) . '"' . ( $variable ? ' hidden' : '' ) . ' data-product="' . esc_attr( (string) $product->get_id() ) . '" novalidate>';
		if ( 'none' !== $icon ) {
			$out .= '<span class="bafw-stock-alert__icon" aria-hidden="true">' . wp_kses( bafw_icon( $icon ), bafw_svg_kses() ) . '</span>';
		}
		$out .= '<div class="bafw-stock-alert__body">';
		$out .= '<p class="bafw-stock-alert__title">' . esc_html( $this->get( 'title' ) ) . '</p>';
		if ( ! empty( $texts['desc'] ) ) {
			$out .= '<p class="bafw-stock-alert__desc">' . esc_html( (string) $texts['desc'] ) . '</p>';
		}
		/**
		 * Line under the form title (Pro: waiting count).
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 */
		$out .= (string) apply_filters( 'bafw_stock_alert_note', '', $product );
		$out .= '<input type="hidden" name="product" value="' . esc_attr( (string) $product->get_id() ) . '"><input type="hidden" name="variation" value="">';
		$out .= '<p class="bafw-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'bright-addons-for-woocommerce' ) . '<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		$out .= '<div class="bafw-stock-alert__row"><label class="screen-reader-text" for="bafw-sa-' . esc_attr( (string) $product->get_id() ) . '">' . esc_html__( 'Email', 'bright-addons-for-woocommerce' ) . '</label><input type="email" id="bafw-sa-' . esc_attr( (string) $product->get_id() ) . '" name="email" required placeholder="' . esc_attr__( 'Your email', 'bright-addons-for-woocommerce' ) . '" value="' . esc_attr( $user->exists() ? $user->user_email : '' ) . '"><button type="submit" class="button bafw-stock-alert__btn">' . ( 'none' !== $icon ? wp_kses( bafw_icon( $icon ), bafw_svg_kses() ) : '' ) . '<span>' . esc_html( ! empty( $texts['button'] ) ? (string) $texts['button'] : __( 'Notify Me', 'bright-addons-for-woocommerce' ) ) . '</span></button></div>';
		if ( '' !== trim( $consent ) ) {
			$out .= '<label class="bafw-stock-alert__consent"><input type="checkbox" name="consent" value="1" required> ' . esc_html( $consent ) . '</label>';
		}
		$out .= '<p class="bafw-stock-alert__msg" role="status" hidden></p></div></form>';
		return $out;
	}

	/**
	 * Classic themes.
	 */
	public function form() {
		global $product;
		if ( ! wp_is_block_theme() ) {
			echo wp_kses( $this->form_html( $product ), bafw_ui_kses() );
		}
	}

	/**
	 * Block themes.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_form( $content ) {
		if ( ! is_product() ) {
			return $content;
		}
		$id = get_queried_object_id();
		if ( ! BAFW_Buttons::once( 'stock_alert', $id ) ) {
			return $content;
		}
		return $content . wp_kses( $this->form_html( wc_get_product( $id ) ), bafw_ui_kses() );
	}

	/**
	 * Waiting signups for a product.
	 *
	 * @param int $product_id Product or variation.
	 * @return WP_Post[]
	 */
	public function waiting( $product_id ) {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small private table.
					array(
						'key'   => '_bafw_product',
						'value' => absint( $product_id ),
					),
					array(
						'key'   => '_bafw_status',
						'value' => 'waiting',
					),
				),
			)
		);
	}

	/**
	 * Save a signup.
	 */
	public function ajax_subscribe() {
		check_ajax_referer( 'bafw-stock-alert', 'nonce' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_success( array( 'message' => $this->get( 'thanks' ) ) );
		}
		if ( ! bafw_rate_ok( 'stock_alert', 8, 15 * MINUTE_IN_SECONDS ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'bright-addons-for-woocommerce' ) ), 429 );
		}
		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$parent    = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
		$variation = isset( $_POST['variation'] ) ? absint( $_POST['variation'] ) : 0;
		$consent   = ! empty( $_POST['consent'] );
		// phpcs:enable
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email.', 'bright-addons-for-woocommerce' ) ), 400 );
		}
		if ( '' !== trim( (string) $this->get( 'consent' ) ) && ! $consent ) {
			wp_send_json_error( array( 'message' => __( 'Please tick the box to agree.', 'bright-addons-for-woocommerce' ) ), 400 );
		}
		$product = wc_get_product( $variation ? $variation : $parent );
		if ( ! $product || ( $variation && $product->get_parent_id() !== $parent ) || ! bafw_product_is_public( $variation ? wc_get_product( $parent ) : $product ) ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available.', 'bright-addons-for-woocommerce' ) ), 404 );
		}
		foreach ( $this->waiting( $product->get_id() ) as $existing ) {
			if ( strtolower( $existing->post_title ) === strtolower( $email ) ) {
				wp_send_json_success( array( 'message' => $this->get( 'thanks' ) ) );
			}
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $email,
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_bafw_product', $product->get_id() );
			update_post_meta( $id, '_bafw_status', 'waiting' );
			/**
			 * A shopper joined a waiting list (Pro: admin email).
			 *
			 * @param string     $email   Email.
			 * @param WC_Product $product Product or variation.
			 */
			do_action( 'bafw_stock_alert_subscribed', $email, $product );
		}
		wp_send_json_success( array( 'message' => $this->get( 'thanks' ) ) );
	}

	/**
	 * Queue emails when a product comes back.
	 *
	 * @param int             $product_id Product.
	 * @param string          $status     New status.
	 * @param WC_Product|null $product    Product.
	 */
	public function status_changed( $product_id, $status, $product = null ) {
		if ( 'instock' !== $status || ! $this->waiting( $product_id ) ) {
			return;
		}
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'bafw_stock_alert_send', array( 'product_id' => absint( $product_id ) ), 'bafw' );
		} else {
			$this->send( $product_id );
		}
	}

	/**
	 * Send the alerts for a product (50 per run).
	 *
	 * @param int $product_id Product.
	 */
	public function send( $product_id ) {
		$product = wc_get_product( absint( $product_id ) );
		if ( ! $product || ! $product->is_in_stock() ) {
			return;
		}
		$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$list   = array_slice( $this->waiting( $product->get_id() ), 0, 50 );
		/* translators: %s: product */
		$subject = (string) apply_filters( 'bafw_stock_alert_subject', sprintf( __( '%s is back in stock', 'bright-addons-for-woocommerce' ), $product->get_name() ), $product );
		$image   = wp_get_attachment_image_url( $product->get_image_id() ? $product->get_image_id() : $parent->get_image_id(), 'woocommerce_thumbnail' );
		$body    = (string) apply_filters( 'bafw_stock_alert_text', __( 'Good news! The product you asked about is back in stock. Popular items sell out fast, so grab it while you can.', 'bright-addons-for-woocommerce' ), $product );
		$html    = ( $image ? '<p><img src="' . esc_url( $image ) . '" alt="" width="160" style="border-radius:8px"></p>' : '' ) . '<p><strong>' . esc_html( $product->get_name() ) . '</strong></p><p>' . esc_html( $body ) . '</p><p><a href="' . esc_url( $product->get_permalink() ) . '" style="display:inline-block;padding:10px 18px;background:#6a4dff;color:#fff;border-radius:6px;text-decoration:none">' . esc_html__( 'Shop now', 'bright-addons-for-woocommerce' ) . '</a></p>';
		foreach ( $list as $signup ) {
			bafw_mail( $signup->post_title, $subject, __( 'Back in stock', 'bright-addons-for-woocommerce' ), $html );
			update_post_meta( $signup->ID, '_bafw_status', 'sent' );
			update_post_meta( $signup->ID, '_bafw_sent', time() );
		}
		if ( count( $this->waiting( $product->get_id() ) ) && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'bafw_stock_alert_send', array( 'product_id' => $product->get_id() ), 'bafw' );
		}
	}

	/**
	 * Waiting list on the settings screen.
	 */
	public function admin_list() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Summary for the settings screen.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS product_id, COUNT(*) AS waiting FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_bafw_product' INNER JOIN {$wpdb->postmeta} st ON st.post_id = p.ID AND st.meta_key = '_bafw_status' AND st.meta_value = 'waiting' WHERE p.post_type = %s GROUP BY pm.meta_value ORDER BY waiting DESC LIMIT 50",
				self::CPT
			)
		);
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'Nobody is waiting yet.', 'bright-addons-for-woocommerce' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped bafw-records"><thead><tr><th>' . esc_html__( 'Product', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Waiting', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Stock', 'bright-addons-for-woocommerce' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$p = wc_get_product( (int) $row->product_id );
			if ( ! $p ) {
				continue;
			}
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p->get_parent_id() ? $p->get_parent_id() : $p->get_id() ) ) . '">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</a></td><td>' . esc_html( (string) $row->waiting ) . '</td><td>' . ( $p->is_in_stock() ? '<span class="bafw-pill bafw-pill--green">' . esc_html__( 'In stock', 'bright-addons-for-woocommerce' ) . '</span>' : '<span class="bafw-pill bafw-pill--red">' . esc_html__( 'Out of stock', 'bright-addons-for-woocommerce' ) . '</span>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		/**
		 * After the waiting list (Pro: export).
		 */
		do_action( 'bafw_stock_alert_admin_after' );
	}
}
