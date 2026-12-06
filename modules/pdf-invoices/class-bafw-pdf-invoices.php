<?php
/**
 * PDF Invoices module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-bafw-pdf.php';

/**
 * PDF invoices for orders: download in admin and My Account, attach to emails.
 */
class BAFW_Pdf_Invoices extends BAFW_Module {

	/**
	 * Preview mode: no invoice numbers are given out.
	 *
	 * @var bool
	 */
	public $preview = false;


	/**
	 * PDF files made for emails in this request.
	 *
	 * @var string[]
	 */
	protected $temp_files = array();


	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'pdf_invoices';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'PDF Invoices', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Numbered PDF invoices attached to order emails and ready to download in the order screen and My Account.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'file';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Packing slips', 'bright-addons-for-woocommerce' ),
			__( 'Your logo and color on the invoice', 'bright-addons-for-woocommerce' ),
			__( 'Download many invoices at once from the orders list', 'bright-addons-for-woocommerce' ),
			__( 'Live editor: fonts, text size, colors, header and footer', 'bright-addons-for-woocommerce' ),
			__( 'Bold header design, document title, paper size and margins', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Attach to emails', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'emails' ),
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'css'     => 'min-width:300px;',
				'default' => array( 'customer_completed_order', 'customer_invoice' ),
				'options' => array(
					'customer_processing_order' => __( 'Processing order', 'bright-addons-for-woocommerce' ),
					'customer_completed_order'  => __( 'Completed order', 'bright-addons-for-woocommerce' ),
					'customer_invoice'          => __( 'Customer invoice / order details', 'bright-addons-for-woocommerce' ),
					'new_order'                 => __( 'New order (admin)', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Customers can download', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show an "Invoice" button in My Account > Orders for processing and completed orders', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'my_account' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Number prefix', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'prefix' ),
				'type'    => 'text',
				'default' => 'INV-',
				'css'     => 'width:8em;',
			),
			array(
				'title'             => __( 'Next invoice number', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'next' ),
				'type'              => 'number',
				'default'           => '1',
				'css'               => 'width:8em;',
				'custom_attributes' => array( 'min' => '1' ),
			),
			array(
				'title'   => __( 'Shop details', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Shown under your shop name: address, tax / VAT number, phone. Empty = your WooCommerce store address.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'shop' ),
				'type'    => 'textarea',
				'default' => '',
				'css'     => 'min-height:90px;',
			),
			array(
				'title'   => __( 'Footer note', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'footer' ),
				'type'    => 'text',
				'default' => __( 'Thank you for your order!', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'    => __( 'Live preview', 'bright-addons-for-woocommerce' ),
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'live' ),
				'callback' => array( $this, 'live_panel' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Invoices use the standard PDF fonts: Latin languages print correctly; other alphabets are shown as close Latin letters.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Admin hooks that work while the module is off too (settings preview).
	 */
	public function always() {
		add_action( 'wp_ajax_bafw_pdf_preview', array( $this, 'ajax_preview' ) );
	}

	/**
	 * Live preview panel on the settings screen.
	 */
	public function live_panel() {
		$types = $this->types();
		echo '<div class="bafw-pdf-live" data-nonce="' . esc_attr( wp_create_nonce( 'bafw-pdf-preview' ) ) . '">';
		echo '<div class="bafw-pdf-live__bar"><strong>' . esc_html__( 'Live preview', 'bright-addons-for-woocommerce' ) . '</strong><span class="bafw-pdf-live__types">';
		foreach ( $types as $key => $label ) {
			echo '<button type="button" class="bafw-pdf-live__type' . ( 'invoice' === $key ? ' is-active' : '' ) . '" data-type="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</button>';
		}
		echo '</span><span class="bafw-pdf-live__status" aria-live="polite"></span></div>';
		echo '<div class="bafw-pdf-live__frame"><iframe title="' . esc_attr__( 'Invoice preview', 'bright-addons-for-woocommerce' ) . '"></iframe><p class="bafw-pdf-live__empty" hidden></p></div>';
		echo '<p class="description">' . esc_html__( 'Uses your latest order. Changes show here right away; click Save changes to keep them.', 'bright-addons-for-woocommerce' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Preview PDF with unsaved settings, as base64.
	 */
	public function ajax_preview() {
		check_ajax_referer( 'bafw-pdf-preview', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'bright-addons-for-woocommerce' ) ), 403 );
		}
		$allowed = array();
		foreach ( $this->settings() as $field ) {
			if ( ! empty( $field['id'] ) && 0 === strpos( $field['id'], 'bafw_' ) ) {
				$allowed[ $field['id'] ] = isset( $field['type'] ) ? $field['type'] : 'text';
			}
		}
		$posted = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? map_deep( wp_unslash( $_POST['settings'] ), 'sanitize_textarea_field' ) : array();
		foreach ( $posted as $id => $value ) {
			$id = sanitize_key( (string) $id );
			if ( ! isset( $allowed[ $id ] ) || in_array( $allowed[ $id ], array( 'bafw_html', 'title', 'sectionend' ), true ) || $this->opt( 'next' ) === $id ) {
				continue;
			}
			if ( 'color' === $allowed[ $id ] ) {
				$value = (string) sanitize_hex_color( (string) $value );
			}
			add_filter(
				'pre_option_' . $id,
				static function () use ( $value ) {
					return $value;
				}
			);
		}
		$orders = wc_get_orders(
			array(
				'limit'   => 1,
				'type'    => 'shop_order',
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		);
		if ( ! $orders ) {
			wp_send_json_error( array( 'message' => __( 'Add an order to see the preview.', 'bright-addons-for-woocommerce' ) ), 404 );
		}
		$type          = isset( $_POST['type'] ) && 'packing_slip' === sanitize_key( wp_unslash( $_POST['type'] ) ) ? 'packing_slip' : 'invoice';
		$this->preview = true;
		$pdf           = $this->build( array( $orders[0] ), $type );
		$this->preview = false;
		wp_send_json_success( array( 'pdf' => base64_encode( $pdf ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Sends the PDF file to the preview frame.
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'account_assets' ), 20 );
		add_action( 'admin_post_bafw_pdf', array( $this, 'download' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_box' ), 30 );
		add_filter( 'woocommerce_email_attachments', array( $this, 'attach' ), 20, 4 );
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'list_action' ), 20, 2 );
		if ( $this->on( 'my_account' ) ) {
			add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'account_action' ), 20, 2 );
		}
	}

	/**
	 * Invoice number (given on first use).
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function number( $order ) {
		$num = (string) $order->get_meta( '_bafw_invoice_number' );
		if ( '' === $num && $this->preview ) {
			return (string) $this->get( 'prefix' ) . str_pad( (string) max( 1, absint( get_option( $this->opt( 'next' ), 1 ) ) ), 4, '0', STR_PAD_LEFT );
		}
		if ( '' === $num ) {
			$next = max( 1, absint( get_option( $this->opt( 'next' ), 1 ) ) );
			$num  = (string) $this->get( 'prefix' ) . str_pad( (string) $next, 4, '0', STR_PAD_LEFT );
			update_option( $this->opt( 'next' ), $next + 1 );
			$order->update_meta_data( '_bafw_invoice_number', $num );
			$order->update_meta_data( '_bafw_invoice_date', time() );
			$order->save();
		}
		return $num;
	}

	/**
	 * Document types.
	 *
	 * @return array
	 */
	public function types() {
		/**
		 * Document types (Pro adds packing slip).
		 *
		 * @param array $types type => label.
		 */
		return (array) apply_filters( 'bafw_pdf_types', array( 'invoice' => __( 'Invoice', 'bright-addons-for-woocommerce' ) ) );
	}

	/**
	 * Draw one document onto a PDF.
	 *
	 * @param BAFW_PDF $pdf   PDF.
	 * @param WC_Order $order Order.
	 * @param string   $type  invoice or packing_slip.
	 */
	public function draw( $pdf, $order, $type = 'invoice' ) {
		$design = $this->design( $order );
		$color  = $design['color'];
		$ink    = $design['text_color'];
		$muted  = $design['muted_color'];
		$tpl    = $design['template'];
		$show   = $design['show'];
		$k      = $design['scale'];
		$slip   = 'packing_slip' === $type;
		$left   = $design['margin'];
		$right  = $pdf->w - $design['margin'];
		$heading_ink = '' !== (string) $design['heading_color'] ? $design['heading_color'] : $ink;
		$price_ink   = '' !== (string) $design['price_color'] ? $design['price_color'] : $ink;
		$new_page    = static function () use ( $pdf, $design ) {
			$pdf->add_page();
			if ( '' !== (string) $design['page_bg'] ) {
				$pdf->rect( 0, 0, $pdf->w, $pdf->h, $design['page_bg'] );
			}
			if ( '' !== (string) $design['bg_image'] ) {
				$pdf->jpeg_cover( $design['bg_image'], 0, 0, $pdf->w, $pdf->h );
			}
		};
		$new_page();
		if ( 'classic' === $tpl ) {
			$pdf->rect( 0, 0, $pdf->w, 6, $color );
		}
		if ( 'bold' === $tpl ) {
			$pdf->rect( 0, 0, $pdf->w, 118, $color );
		}
		$head_ink   = 'bold' === $tpl ? '#ffffff' : $ink;
		$head_muted = 'bold' === $tpl ? '#ece9ff' : $muted;
		$title_ink  = 'bold' === $tpl ? '#ffffff' : $color;
		$center     = 'center' === $design['header_layout'];

		// Header: logo or shop name, shop details, document title and meta.
		$y = 58;
		if ( ! empty( $design['logo'] ) ) {
			$lw   = 120;
			$used = $pdf->jpeg( $design['logo'], $center ? ( $pdf->w - $lw ) / 2 : $left, 36, $lw );
			$y    = $used ? 36 + $used + 18 : $y;
		}
		if ( empty( $design['logo'] ) || 58 === $y || $design['shop_name'] ) {
			if ( ! empty( $design['logo'] ) && 58 !== $y ) {
				$y += 2;
			}
			$pdf->text( $center ? $pdf->w / 2 : $left, $y, get_bloginfo( 'name' ), 18 * $k, true, $head_ink, $center ? 'center' : 'left' );
			$y += 18 * $k;
		}
		$shop = trim( (string) $this->get( 'shop' ) );
		if ( '' === $shop ) {
			$shop = implode( "\n", array_filter( array( get_option( 'woocommerce_store_address' ), get_option( 'woocommerce_store_address_2' ), trim( get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ) ) ) ) );
		}
		foreach ( preg_split( '/\r\n|\r|\n/', $shop ) as $line ) {
			if ( '' !== trim( $line ) ) {
				$pdf->text( $center ? $pdf->w / 2 : $left, $y, $line, 9 * $k, false, $head_muted, $center ? 'center' : 'left' );
				$y += 12 * $k;
			}
		}

		$label = $slip ? __( 'PACKING SLIP', 'bright-addons-for-woocommerce' ) : ( '' !== $design['title'] ? $design['title'] : __( 'INVOICE', 'bright-addons-for-woocommerce' ) );
		$meta  = array();
		if ( ! $slip ) {
			$meta[ __( 'Invoice number', 'bright-addons-for-woocommerce' ) ] = $this->number( $order );
			$meta[ __( 'Invoice date', 'bright-addons-for-woocommerce' ) ]   = date_i18n( get_option( 'date_format' ), (int) $order->get_meta( '_bafw_invoice_date' ) ? (int) $order->get_meta( '_bafw_invoice_date' ) : time() );
		}
		$meta[ __( 'Order number', 'bright-addons-for-woocommerce' ) ] = '#' . $order->get_order_number();
		$meta[ __( 'Order date', 'bright-addons-for-woocommerce' ) ]   = $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '';
		if ( ! $slip && $show['payment'] && $order->get_payment_method_title() ) {
			$meta[ __( 'Payment', 'bright-addons-for-woocommerce' ) ] = $order->get_payment_method_title();
		}
		if ( $slip && $order->get_shipping_method() ) {
			$meta[ __( 'Shipping', 'bright-addons-for-woocommerce' ) ] = $order->get_shipping_method();
		}
		if ( $center ) {
			$y += 10;
			$pdf->text( $pdf->w / 2, $y + 12, $label, 22 * $k, true, $title_ink, 'center' );
			$my = max( $y + 34, 'bold' === $tpl ? 140 : 0 );
			foreach ( $meta as $mk => $mv ) {
				$pdf->text( $pdf->w / 2 - 6, $my, $mk, 9 * $k, false, $muted, 'right' );
				$pdf->text( $pdf->w / 2 + 6, $my, $mv, 9 * $k, true, $ink );
				$my += 13 * $k;
			}
		} else {
			$pdf->text( $right, 62, $label, 22 * $k, true, $title_ink, 'right' );
			$my = 'bold' === $tpl ? 140 : 84;
			foreach ( $meta as $mk => $mv ) {
				$pdf->text( $right - 150, $my, $mk, 9 * $k, false, $muted );
				$pdf->text( $right, $my, $mv, 9 * $k, true, $ink, 'right' );
				$my += 13 * $k;
			}
		}
		if ( '' !== $design['header_note'] ) {
			$my += 4;
			foreach ( $pdf->wrap( $design['header_note'], 9 * $k, false, $right - $left ) as $line ) {
				$pdf->text( $left, $my, $line, 9 * $k, false, $muted );
				$my += 12 * $k;
			}
		}

		$y = max( $y, $my, 'bold' === $tpl ? 128 : 0 ) + 14;
		if ( 'bold' !== $tpl ) {
			$pdf->line( $left, $y, $right, $y, 'minimal' === $tpl ? '#e6e4f0' : $color, 'minimal' === $tpl ? 0.7 : 1.4 );
		}
		$y += 26;
		$pdf->text( $left, $y, $slip ? __( 'Shipping address', 'bright-addons-for-woocommerce' ) : __( 'Billing address', 'bright-addons-for-woocommerce' ), 10.5 * $k, true, $heading_ink );
		$address = $slip && $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
		$ay      = $y + 15 * $k;
		foreach ( explode( '<br/>', str_replace( array( '<br />', '<br>' ), '<br/>', (string) $address ) ) as $line ) {
			$pdf->text( $left, $ay, $line, 9.5 * $k, false, $ink );
			$ay += 12.5 * $k;
		}
		if ( ! $slip ) {
			if ( $show['contact'] && $order->get_billing_email() ) {
				$pdf->text( $left, $ay, $order->get_billing_email(), 9.5 * $k, false, $muted );
				$ay += 12.5 * $k;
			}
			if ( $show['contact'] && $order->get_billing_phone() ) {
				$pdf->text( $left, $ay, $order->get_billing_phone(), 9.5 * $k, false, $muted );
				$ay += 12.5 * $k;
			}
			if ( $order->get_formatted_shipping_address() && $order->get_formatted_shipping_address() !== $order->get_formatted_billing_address() ) {
				$sx = $pdf->w / 2;
				$pdf->text( $sx, $y, __( 'Shipping address', 'bright-addons-for-woocommerce' ), 10.5 * $k, true, $heading_ink );
				$sy = $y + 15 * $k;
				foreach ( explode( '<br/>', str_replace( array( '<br />', '<br>' ), '<br/>', (string) $order->get_formatted_shipping_address() ) ) as $line ) {
					$pdf->text( $sx, $sy, $line, 9.5 * $k, false, $ink );
					$sy += 12.5 * $k;
				}
				$ay = max( $ay, $sy );
			}
		}

		// Items table.
		$y      = $ay + 20;
		$col_q  = $slip ? $right : $right - 160;
		$col_p  = $right - 80;
		$thead  = '' !== (string) $design['table_head'] ? $design['table_head'] : ( 'modern' === $tpl || 'bold' === $tpl ? 'filled' : ( 'classic' === $tpl ? 'light' : 'line' ) );
		$header = static function ( $y ) use ( $pdf, $left, $right, $col_q, $col_p, $slip, $color, $thead, $ink, $k ) {
			$head = $color;
			if ( 'filled' === $thead ) {
				$pdf->rect( $left, $y - 15, $right - $left, 24, $color );
				$head = '#ffffff';
			} elseif ( 'light' === $thead ) {
				$pdf->rect( $left, $y - 13, $right - $left, 20, '#f3f1ff' );
			} elseif ( 'dark' === $thead ) {
				$pdf->rect( $left, $y - 15, $right - $left, 24, $ink );
				$head = '#ffffff';
			} else {
				$pdf->line( $left, $y + 7, $right, $y + 7, $ink, 1 );
				$head = $ink;
			}
			$pdf->text( $left + 8, $y, __( 'Product', 'bright-addons-for-woocommerce' ), 9 * $k, true, $head );
			$pdf->text( $col_q - ( $slip ? 8 : 0 ), $y, __( 'Qty', 'bright-addons-for-woocommerce' ), 9 * $k, true, $head, 'right' );
			if ( ! $slip ) {
				$pdf->text( $col_p, $y, __( 'Price', 'bright-addons-for-woocommerce' ), 9 * $k, true, $head, 'right' );
				$pdf->text( $right - 8, $y, __( 'Total', 'bright-addons-for-woocommerce' ), 9 * $k, true, $head, 'right' );
			}
		};
		$header( $y );
		$y       += 22;
		$currency = array( 'currency' => $order->get_currency() );
		$name_w   = ( $slip ? $col_q - 60 : $col_q - 40 ) - $left;
		$row      = 0;
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$lines   = $pdf->wrap( $item->get_name(), 9.5 * $k, true, $name_w );
			$details = array();
			if ( $show['sku'] && $product && $product->get_sku() ) {
				/* translators: %s: SKU */
				$details[] = sprintf( __( 'SKU: %s', 'bright-addons-for-woocommerce' ), $product->get_sku() );
			}
			foreach ( $item->get_formatted_meta_data( '_', true ) as $meta_row ) {
				$details[] = wp_strip_all_tags( $meta_row->display_key ) . ': ' . wp_strip_all_tags( $meta_row->display_value );
			}
			$needed = count( $lines ) * 12 * $k + count( $details ) * 11 * $k + 10;
			if ( $y + $needed > $pdf->h - 120 ) {
				$new_page();
				$y = 60;
				$header( $y );
				$y += 22;
			}
			if ( $design['stripes'] && 1 === $row % 2 ) {
				$pdf->rect( $left, $y - 12 * $k, $right - $left, $needed + 4, '#f8f7fc' );
			}
			++$row;
			$top = $y;
			foreach ( $lines as $line ) {
				$pdf->text( $left + 8, $y, $line, 9.5 * $k, true, $ink );
				$y += 12 * $k;
			}
			foreach ( $details as $d ) {
				foreach ( $pdf->wrap( $d, 8 * $k, false, $name_w ) as $dl ) {
					$pdf->text( $left + 8, $y, $dl, 8 * $k, false, $muted );
					$y += 11 * $k;
				}
			}
			$pdf->text( $col_q - ( $slip ? 8 : 0 ), $top, (string) $item->get_quantity(), 9.5 * $k, false, $ink, 'right' );
			if ( ! $slip ) {
				$unit = $item->get_quantity() ? (float) $order->get_item_subtotal( $item, false, true ) : 0;
				$pdf->text( $col_p, $top, wp_strip_all_tags( wc_price( $unit, $currency ) ), 9.5 * $k, false, $price_ink, 'right' );
				$pdf->text( $right - 8, $top, wp_strip_all_tags( wc_price( (float) $item->get_subtotal(), $currency ) ), 9.5 * $k, true, $price_ink, 'right' );
			}
			$y += 4;
			if ( 'none' !== $design['table_lines'] ) {
				$pdf->line( $left, $y, $right, $y, '#e6e4f0' );
			}
			if ( 'grid' === $design['table_lines'] ) {
				$pdf->line( $left, $top - 12 * $k, $left, $y, '#e6e4f0' );
				$pdf->line( $right, $top - 12 * $k, $right, $y, '#e6e4f0' );
			}
			$y += 14;
		}

		if ( ! $slip ) {
			$y += 4;
			foreach ( $order->get_order_item_totals() as $key => $total ) {
				if ( 'payment_method' === $key ) {
					continue;
				}
				if ( $y > $pdf->h - 90 ) {
					$new_page();
					$y = 60;
				}
				$is_total = 'order_total' === $key;
				if ( $is_total && 'minimal' !== $tpl ) {
					$y += 4;
					$pdf->rect( $col_p - 160, $y - 15, $right - ( $col_p - 160 ), 24, 'bold' === $tpl ? $color : '#f3f1ff' );
				}
				$pdf->text( $col_p - 70, $y, wp_strip_all_tags( $total['label'] ), ( $is_total ? 11 : 9.5 ) * $k, $is_total, $is_total ? ( 'bold' === $tpl ? '#ffffff' : $color ) : $muted, 'right' );
				$pdf->text( $right - 8, $y, wp_strip_all_tags( $total['value'] ), ( $is_total ? 11 : 9.5 ) * $k, $is_total, $is_total && 'bold' === $tpl ? '#ffffff' : $price_ink, 'right' );
				$y += $is_total ? 18 : 14;
			}
		}

		if ( $show['note'] && $order->get_customer_note() ) {
			$y += 10;
			$pdf->text( $left, $y, __( 'Note', 'bright-addons-for-woocommerce' ), 9 * $k, true, $heading_ink );
			$y += 12;
			foreach ( $pdf->wrap( $order->get_customer_note(), 9 * $k, false, $right - $left ) as $line ) {
				$pdf->text( $left, $y, $line, 9 * $k, false, $muted );
				$y += 11 * $k;
			}
		}

		if ( '' !== $design['thanks'] && ! $slip ) {
			$y += 24;
			if ( $y > $pdf->h - 90 ) {
				$new_page();
				$y = 60;
			}
			foreach ( $pdf->wrap( $design['thanks'], 12 * $k, true, $right - $left ) as $line ) {
				$pdf->text( $pdf->w / 2, $y, $line, 12 * $k, true, $color, 'center' );
				$y += 15 * $k;
			}
		}

		$footer  = (string) apply_filters( 'bafw_pdf_footer', (string) $this->get( 'footer' ), $order );
		$footer2 = $design['footer_2'];
		if ( '' !== trim( $footer ) || '' !== trim( $footer2 ) ) {
			$fy = $pdf->h - ( '' !== trim( $footer2 ) ? 70 : 58 );
			if ( 'bold' === $tpl ) {
				$pdf->rect( 0, $fy - 8, $pdf->w, $pdf->h - $fy + 8, $color );
			} else {
				$pdf->line( $left, $fy, $right, $fy, '#e6e4f0' );
			}
			$fink = 'bold' === $tpl ? '#ffffff' : $muted;
			if ( '' !== trim( $footer ) ) {
				$pdf->text( $pdf->w / 2, $fy + 18, $footer, 9 * $k, false, $fink, 'center' );
			}
			if ( '' !== trim( $footer2 ) ) {
				$pdf->text( $pdf->w / 2, $fy + 32, $footer2, 8 * $k, false, $fink, 'center' );
			}
		}
	}

	/**
	 * A media library image as a JPEG file the PDF can use. PNG, GIF and WebP are converted
	 * (transparent parts become the background color). Opacity below 100 fades the image into that color.
	 *
	 * @param int    $id      Attachment.
	 * @param string $bg      Background color (hex).
	 * @param int    $opacity 0 to 100.
	 * @param int    $max     Longest side in pixels.
	 * @return string File path or empty.
	 */
	public function pdf_image( $id, $bg = '#ffffff', $opacity = 100, $max = 1600 ) {
		$id   = absint( $id );
		$file = $id ? get_attached_file( $id ) : '';
		if ( ! $file || ! is_readable( $file ) || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$mime    = (string) get_post_mime_type( $id );
		$opacity = max( 0, min( 100, (int) $opacity ) );
		if ( in_array( $mime, array( 'image/jpeg', 'image/jpg' ), true ) && 100 === $opacity && filesize( $file ) < 3 * MB_IN_BYTES ) {
			return $file;
		}
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return in_array( $mime, array( 'image/jpeg', 'image/jpg' ), true ) ? $file : '';
		}
		$dir = $this->folder();
		if ( '' === $dir ) {
			return '';
		}
		$out = $dir . '/img-' . md5( $file . filemtime( $file ) . $bg . $opacity . $max ) . '.jpg';
		if ( file_exists( $out ) ) {
			return $out;
		}
		$data = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local media file.
		$src  = $data ? @imagecreatefromstring( $data ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unsupported images return false.
		if ( ! $src ) {
			return '';
		}
		$w     = imagesx( $src );
		$h     = imagesy( $src );
		$scale = min( 1, $max / max( $w, $h ) );
		$nw    = max( 1, (int) round( $w * $scale ) );
		$nh    = max( 1, (int) round( $h * $scale ) );
		$dst   = imagecreatetruecolor( $nw, $nh );
		$hex   = ltrim( (string) sanitize_hex_color( $bg ) ? (string) sanitize_hex_color( $bg ) : '#ffffff', '#' );
		$fill  = imagecolorallocate( $dst, hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		imagefilledrectangle( $dst, 0, 0, $nw, $nh, $fill );
		imagealphablending( $dst, true );
		if ( 100 === $opacity ) {
			imagecopyresampled( $dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h );
		} else {
			$tmp = imagecreatetruecolor( $nw, $nh );
			imagefilledrectangle( $tmp, 0, 0, $nw, $nh, $fill );
			imagecopyresampled( $tmp, $src, 0, 0, 0, 0, $nw, $nh, $w, $h );
			imagecopymerge( $dst, $tmp, 0, 0, 0, 0, $nw, $nh, $opacity );
			imagedestroy( $tmp );
		}
		imagejpeg( $dst, $out, 85 );
		imagedestroy( $src );
		imagedestroy( $dst );
		return file_exists( $out ) ? $out : '';
	}

	/**
	 * Design settings with defaults.
	 *
	 * @param WC_Order|null $order Order.
	 * @return array
	 */
	public function design( $order = null ) {
		$defaults = array(
			'color'         => '#6a4dff',
			'text_color'    => '#14122b',
			'muted_color'   => '#555566',
			'logo'          => '',
			'template'      => 'modern',
			'font'          => 'helvetica',
			'scale'         => 1,
			'paper'         => 'a4',
			'margin'        => 48,
			'header_layout' => 'split',
			'shop_name'     => false,
			'title'         => '',
			'header_note'   => '',
			'thanks'        => '',
			'footer_2'      => '',
			'stripes'       => false,
			'page_bg'       => '',
			'bg_image'      => '',
			'table_head'    => '',
			'table_lines'   => 'rows',
			'heading_color' => '',
			'price_color'   => '',
			'show'          => array(
				'sku'     => true,
				'contact' => true,
				'payment' => true,
				'note'    => true,
			),
		);
		/**
		 * Design settings (Pro: designs, logo, colors, fonts, header and footer).
		 *
		 * @param array         $design Design.
		 * @param WC_Order|null $order  Order.
		 */
		$design             = wp_parse_args( (array) apply_filters( 'bafw_pdf_design', $defaults, $order ), $defaults );
		$design['show']     = wp_parse_args( (array) $design['show'], $defaults['show'] );
		$design['template'] = in_array( $design['template'], array( 'modern', 'classic', 'minimal', 'bold' ), true ) ? $design['template'] : 'modern';
		$design['scale']    = max( 0.8, min( 1.25, (float) $design['scale'] ) );
		$design['margin']   = max( 24, min( 80, (float) $design['margin'] ) );
		foreach ( array( 'title', 'header_note', 'thanks', 'footer_2' ) as $key ) {
			$design[ $key ] = (string) $design[ $key ];
		}
		foreach ( array( 'page_bg', 'heading_color', 'price_color' ) as $key ) {
			$design[ $key ] = (string) sanitize_hex_color( (string) $design[ $key ] );
		}
		$design['table_head']  = in_array( $design['table_head'], array( 'filled', 'light', 'dark', 'line' ), true ) ? $design['table_head'] : '';
		$design['table_lines'] = in_array( $design['table_lines'], array( 'rows', 'grid', 'none' ), true ) ? $design['table_lines'] : 'rows';
		$design['bg_image']    = is_string( $design['bg_image'] ) && '' !== $design['bg_image'] && is_readable( $design['bg_image'] ) ? $design['bg_image'] : '';
		return $design;
	}

	/**
	 * PDF for orders.
	 *
	 * @param WC_Order[] $orders Orders.
	 * @param string     $type   Type.
	 * @return string
	 */
	public function build( $orders, $type = 'invoice' ) {
		$pdf    = new BAFW_PDF();
		$design = $this->design( $orders ? reset( $orders ) : null );
		$pdf->setup( $design['font'], $design['paper'] );
		foreach ( $orders as $order ) {
			$this->draw( $pdf, $order, $type );
		}
		return $pdf->output();
	}

	/**
	 * Download link.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $type  Type.
	 * @return string
	 */
	public function url( $order, $type = 'invoice' ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=bafw_pdf&type=' . $type . '&order=' . $order->get_id() ), 'bafw-pdf-' . $order->get_id() );
	}

	/**
	 * Send a PDF to the browser.
	 */
	public function download() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked below with the order id.
		$id   = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'invoice';
		// phpcs:enable
		check_admin_referer( 'bafw-pdf-' . $id );
		$order = $id ? wc_get_order( $id ) : null;
		$types = $this->types();
		if ( ! $order || ! isset( $types[ $type ] ) ) {
			wp_die( esc_html__( 'Order not found.', 'bright-addons-for-woocommerce' ) );
		}
		$is_shop  = current_user_can( 'edit_shop_orders' );
		$is_owner = get_current_user_id() && (int) $order->get_customer_id() === get_current_user_id() && 'invoice' === $type && $order->has_status( array( 'processing', 'completed' ) );
		if ( ! $is_shop && ! $is_owner ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'bright-addons-for-woocommerce' ) );
		}
		$this->send_pdf( $this->build( array( $order ), $type ), sanitize_file_name( ( 'invoice' === $type ? $this->number( $order ) : $type . '-' . $order->get_order_number() ) . '.pdf' ) );
	}

	/**
	 * Output a PDF.
	 *
	 * @param string $data     PDF.
	 * @param string $filename File name.
	 */
	public function send_pdf( $data, $filename ) {
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $data ) );
		echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary PDF.
		exit;
	}

	/**
	 * Box on the order screen.
	 */
	public function meta_box() {
		$screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
		foreach ( $screens as $screen ) {
			add_meta_box( 'bafw-pdf', __( 'PDF documents', 'bright-addons-for-woocommerce' ), array( $this, 'box' ), $screen, 'side', 'default' );
		}
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post|WC_Order $post_or_order Order.
	 */
	public function box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		foreach ( $this->types() as $type => $label ) {
			echo '<p><a class="button" target="_blank" href="' . esc_url( $this->url( $order, $type ) ) . '">' . esc_html( $label ) . ' (PDF)</a></p>';
		}
		$num = (string) $order->get_meta( '_bafw_invoice_number' );
		if ( $num ) {
			/* translators: %s: invoice number */
			echo '<p class="description">' . esc_html( sprintf( __( 'Invoice number: %s', 'bright-addons-for-woocommerce' ), $num ) ) . '</p>';
		}
	}

	/**
	 * Attach to emails.
	 *
	 * @param array    $attachments Files.
	 * @param string   $email_id    Email id.
	 * @param mixed    $order       Order.
	 * @param WC_Email $email       Email.
	 * @return array
	 */
	public function attach( $attachments, $email_id, $order, $email = null ) {
		if ( ! $order instanceof WC_Order || ! in_array( $email_id, (array) $this->get( 'emails' ), true ) ) {
			return $attachments;
		}
		$dir = $this->folder();
		if ( ! $dir ) {
			return $attachments;
		}
		$file = trailingslashit( $dir ) . sanitize_file_name( $this->number( $order ) . '-' . strtolower( wp_generate_password( 24, false, false ) ) . '.pdf' );
		if ( false === file_put_contents( $file, $this->build( array( $order ) ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Private temporary file for the email.
			return $attachments;
		}
		$attachments[] = $file;
		if ( ! $this->temp_files ) {
			// Delete the temporary files once the emails are sent (also deferred emails).
			add_action( 'shutdown', array( $this, 'delete_temp_files' ), PHP_INT_MAX );
		}
		$this->temp_files[] = $file;
		return $attachments;
	}

	/**
	 * Remove the temporary PDF files made for emails.
	 */
	public function delete_temp_files() {
		foreach ( $this->temp_files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}
		$this->temp_files = array();
	}

	/**
	 * Private folder for email attachments.
	 *
	 * @return string
	 */
	protected function folder() {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			return '';
		}
		$dir = trailingslashit( $upload['basedir'] ) . 'bafw-invoices';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Folder protection.
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Folder protection.
		}
		return $dir;
	}

	/**
	 * Orders list action.
	 *
	 * @param array    $actions Actions.
	 * @param WC_Order $order   Order.
	 * @return array
	 */
	public function list_action( $actions, $order ) {
		$actions['bafw_invoice'] = array(
			'url'    => $this->url( $order ),
			'name'   => __( 'Invoice PDF', 'bright-addons-for-woocommerce' ),
			'action' => 'bafw-invoice',
		);
		return $actions;
	}

	/**
	 * My Account action.
	 *
	 * @param array    $actions Actions.
	 * @param WC_Order $order   Order.
	 * @return array
	 */
	/**
	 * Invoice button style in My Account.
	 */
	public function account_assets() {
		if ( function_exists( 'is_account_page' ) && is_account_page() && $this->on( 'my_account' ) ) {
			wp_enqueue_style( 'bafw-pdf-invoices', BAFW_URL . 'assets/css/modules/pdf-invoices.css', array(), BAFW_VERSION );
		}
	}

	public function account_action( $actions, $order ) {
		if ( $order->has_status( array( 'processing', 'completed' ) ) ) {
			$actions['bafw_invoice'] = array(
				'url'  => $this->url( $order ),
				'name' => __( 'Invoice', 'bright-addons-for-woocommerce' ),
			);
		}
		return $actions;
	}
}
