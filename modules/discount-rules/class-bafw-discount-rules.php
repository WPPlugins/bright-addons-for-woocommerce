<?php
/**
 * Discount Rules module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Quantity (bulk) discounts and a cart discount.
 */
class BAFW_Discount_Rules extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'discount_rules';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Discount Rules', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Quantity discounts ("buy 5, save 10%") with a price table on the product page, and a discount when the cart reaches an amount.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'percent';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Buy X get Y (BOGO) and category discounts', 'bright-addons-for-woocommerce' ),
			__( 'Rules for user roles and date ranges', 'bright-addons-for-woocommerce' ),
			__( '"You save" line in the cart and checkout', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Quantity discount label', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Shown as a line in the cart totals.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'qty_label' ),
				'type'    => 'text',
				'default' => __( 'Quantity discount', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Price table', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show the quantity discounts as a table on the product page', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'table' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'             => __( 'Cart discount: spend at least', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'Empty = no cart discount.', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'cart_min' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:8em;',
				'custom_attributes' => array( 'min' => '0', 'step' => 'any' ),
			),
			array(
				'title'             => __( 'Cart discount: percent off', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'cart_percent' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '0', 'max' => '100', 'step' => 'any' ),
			),
			array(
				'title'   => __( 'Cart discount label', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'cart_label' ),
				'type'    => 'text',
				'default' => __( 'Cart discount', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Not with coupons', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Skip these discounts when a coupon is used', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'no_coupons' ),
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'bafw_html',
				'id'   => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Set quantity discounts for a product in Product data > Bright Addons. Discounts show as lines in the cart totals, in both the classic and the block cart.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply' ), 20 );
		if ( $this->on( 'table' ) ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'price_table' ), 25 );
			add_filter( 'render_block_woocommerce/product-price', array( $this, 'block_table' ), 10, 3 );
		}
	}

	/**
	 * Tier columns.
	 *
	 * @return array
	 */
	protected function tier_columns() {
		return array(
			'qty'   => array(
				'label' => __( 'From quantity', 'bright-addons-for-woocommerce' ),
				'type'  => 'number',
				'step'  => '1',
			),
			'type'  => array(
				'label'   => __( 'Discount type', 'bright-addons-for-woocommerce' ),
				'type'    => 'select',
				'options' => array(
					'percent' => __( 'Percent off', 'bright-addons-for-woocommerce' ),
					'fixed'   => __( 'Amount off each item', 'bright-addons-for-woocommerce' ),
				),
			),
			'value' => array(
				'label' => __( 'Value', 'bright-addons-for-woocommerce' ),
				'type'  => 'number',
				'step'  => 'any',
			),
		);
	}

	/**
	 * Tiers of a product, smallest quantity first.
	 *
	 * @param WC_Product $product Product (variations use the parent).
	 * @return array
	 */
	public function tiers( $product ) {
		$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$rows   = $source ? $source->get_meta( '_bafw_qty_tiers' ) : array();
		$out    = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$qty = absint( $row['qty'] );
			if ( $qty < 1 || '' === (string) $row['value'] ) {
				continue;
			}
			$out[ $qty ] = array(
				'qty'   => $qty,
				'type'  => 'fixed' === $row['type'] ? 'fixed' : 'percent',
				'value' => max( 0, (float) $row['value'] ),
			);
		}
		ksort( $out );
		return array_values( $out );
	}

	/**
	 * Tier for a quantity.
	 *
	 * @param array $tiers Tiers.
	 * @param int   $qty   Quantity.
	 * @return array|null
	 */
	protected function tier_for( $tiers, $qty ) {
		$found = null;
		foreach ( $tiers as $tier ) {
			if ( $qty >= $tier['qty'] ) {
				$found = $tier;
			}
		}
		return $found;
	}

	/**
	 * Add discount lines to the cart.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function apply( $cart ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || $cart->is_empty() ) {
			return;
		}
		if ( $this->on( 'no_coupons' ) && $cart->get_applied_coupons() ) {
			return;
		}

		// Quantity per product (variations of one product count together).
		$qty_by_product = array();
		foreach ( $cart->get_cart() as $item ) {
			$qty_by_product[ $item['product_id'] ] = ( isset( $qty_by_product[ $item['product_id'] ] ) ? $qty_by_product[ $item['product_id'] ] : 0 ) + (int) $item['quantity'];
		}

		$qty_discount = 0.0;
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
				continue;
			}
			$tier = $this->tier_for( $this->tiers( $item['data'] ), $qty_by_product[ $item['product_id'] ] );
			if ( ! $tier ) {
				continue;
			}
			$unit = (float) $item['data']->get_price();
			$off  = 'fixed' === $tier['type'] ? min( $unit, $tier['value'] ) : $unit * min( 100, $tier['value'] ) / 100;
			$qty_discount += $off * (int) $item['quantity'];
		}

		/**
		 * Extra discounts (Pro): list of [ label, amount ].
		 *
		 * @param array   $extra Discounts.
		 * @param WC_Cart $cart  Cart.
		 */
		$extra = (array) apply_filters( 'bafw_discount_rules_extra', array(), $cart );

		$subtotal = (float) $cart->get_subtotal();
		$total    = 0.0;
		if ( $qty_discount > 0 ) {
			$amount = min( $qty_discount, $subtotal );
			$cart->add_fee( $this->get( 'qty_label' ), -1 * wc_format_decimal( $amount, wc_get_price_decimals() ), true );
			$total += $amount;
		}
		foreach ( $extra as $discount ) {
			$amount = min( (float) $discount[1], max( 0, $subtotal - $total ) );
			if ( $amount > 0 ) {
				$cart->add_fee( $discount[0], -1 * wc_format_decimal( $amount, wc_get_price_decimals() ), true );
				$total += $amount;
			}
		}

		$min     = (float) $this->get( 'cart_min' );
		$percent = (float) $this->get( 'cart_percent' );
		if ( '' !== (string) $this->get( 'cart_min' ) && $percent > 0 && $subtotal >= $min ) {
			$amount = max( 0, $subtotal - $total ) * min( 100, $percent ) / 100;
			if ( $amount > 0 ) {
				$cart->add_fee( $this->get( 'cart_label' ), -1 * wc_format_decimal( $amount, wc_get_price_decimals() ), true );
				$total += $amount;
			}
		}

		WC()->session && WC()->session->set( 'bafw_discount_total', $total );
	}

	/**
	 * Price table markup.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function table_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$tiers = $this->tiers( $product );
		if ( ! $tiers ) {
			return '';
		}
		$price = (float) $product->get_price();
		$each  = $price > 0 && ! $product->is_type( 'variable' );
		/**
		 * Price tiers display (Pro: style and title).
		 *
		 * @param array      $view    style (card or table) and title.
		 * @param WC_Product $product Product.
		 */
		$view  = (array) apply_filters(
			'bafw_discount_tiers_view',
			array(
				'style' => 'card',
				'title' => __( 'Buy more, save more', 'bright-addons-for-woocommerce' ),
			),
			$product
		);
		$rows  = array();
		foreach ( $tiers as $i => $tier ) {
			$next   = isset( $tiers[ $i + 1 ] ) ? $tiers[ $i + 1 ]['qty'] - 1 : 0;
			$rows[] = array(
				'min'   => $tier['qty'],
				'max'   => $next && $next >= $tier['qty'] ? $next : 0,
				'range' => $next && $next > $tier['qty'] ? $tier['qty'] . '&ndash;' . $next : ( $next === $tier['qty'] ? (string) $tier['qty'] : $tier['qty'] . '+' ),
				'disc'  => 'fixed' === $tier['type'] ? wc_price( $tier['value'] ) : esc_html( wc_format_localized_decimal( $tier['value'] ) ) . '%',
				'each'  => $each ? ( 'fixed' === $tier['type'] ? max( 0, $price - $tier['value'] ) : $price * ( 1 - min( 100, $tier['value'] ) / 100 ) ) : null,
			);
		}
		$this->enqueue();
		$title = (string) $view['title'];
		if ( 'table' === $view['style'] ) {
			$out  = '<div class="bafw-tiers bafw-tiers--table">' . ( '' !== $title ? '<p class="bafw-tiers__title">' . esc_html( $title ) . '</p>' : '' ) . '<table class="bafw-tiers__table"><thead><tr><th>' . esc_html__( 'Quantity', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Discount', 'bright-addons-for-woocommerce' ) . '</th>';
			$out .= $each ? '<th>' . esc_html__( 'Price each', 'bright-addons-for-woocommerce' ) . '</th>' : '';
			$out .= '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$out .= '<tr class="bafw-tiers__row" data-min="' . esc_attr( (string) $row['min'] ) . '" data-max="' . esc_attr( (string) $row['max'] ) . '"><td>' . $row['range'] . '</td><td>' . wp_kses_post( $row['disc'] ) . '</td>';
				$out .= null !== $row['each'] ? '<td>' . wp_kses_post( wc_price( $row['each'] ) ) . '</td>' : '';
				$out .= '</tr>';
			}
			return $out . '</tbody></table></div>';
		}
		$out  = '<div class="bafw-tiers bafw-tiers--card">';
		$out .= '' !== $title ? '<p class="bafw-tiers__title"><span class="bafw-tiers__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'tag' ), bafw_svg_kses() ) . '</span>' . esc_html( $title ) . '</p>' : '';
		$out .= '<ul class="bafw-tiers__list">';
		foreach ( $rows as $row ) {
			$out .= '<li class="bafw-tiers__row" data-min="' . esc_attr( (string) $row['min'] ) . '" data-max="' . esc_attr( (string) $row['max'] ) . '"><span class="bafw-tiers__check" aria-hidden="true">' . wp_kses( bafw_icon( 'check' ), bafw_svg_kses() ) . '</span><span class="bafw-tiers__text">';
			/* translators: 1: quantity range, for example 2-4 or 5+, 2: discount, for example 10% */
			$out .= wp_kses_post( sprintf( __( 'Buy %1$s and save %2$s', 'bright-addons-for-woocommerce' ), '<strong>' . $row['range'] . '</strong>', '<strong>' . $row['disc'] . '</strong>' ) );
			$out .= '</span>' . ( null !== $row['each'] ? '<span class="bafw-tiers__each">' . wp_kses_post( wc_price( $row['each'] ) ) . ' <small>' . esc_html__( 'each', 'bright-addons-for-woocommerce' ) . '</small></span>' : '' ) . '</li>';
		}
		return $out . '</ul></div>';
	}

	/**
	 * Classic product page.
	 */
	public function price_table() {
		global $product;
		if ( wp_is_block_theme() || ! $product instanceof WC_Product ) {
			return;
		}
		echo wp_kses( $this->table_html( $product ), bafw_ui_kses() );
	}

	/**
	 * Block themes: after the main Product Price block on the product page.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block_table( $content, $block, $instance = null ) {
		if ( ! is_product() || ( $instance instanceof WP_Block && ! empty( $instance->context['queryId'] ) ) ) {
			return $content;
		}
		$id = get_queried_object_id();
		if ( ! $id || ! BAFW_Buttons::once( 'discount_table', $id ) ) {
			return $content;
		}
		return $content . wp_kses( $this->table_html( wc_get_product( $id ) ), bafw_ui_kses() );
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		$rows = $product->get_meta( '_bafw_qty_tiers' );
		echo '<div class="form-field bafw-product-repeater"><p class="bafw-muted" style="margin:8px 12px">' . esc_html__( 'Quantity discounts: for example from 5 items 10% off, from 10 items 15% off.', 'bright-addons-for-woocommerce' ) . '</p>';
		BAFW_Fields::repeater( '_bafw_qty_tiers', $this->tier_columns(), is_array( $rows ) ? $rows : array(), __( 'Add tier', 'bright-addons-for-woocommerce' ) );
		echo '</div>';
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
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method; sanitize_rows() then cleans each column.
		$raw = isset( $_POST['_bafw_qty_tiers'] ) && is_array( $_POST['_bafw_qty_tiers'] ) ? map_deep( wp_unslash( $_POST['_bafw_qty_tiers'] ), 'wp_kses_post' ) : array();
		$product->update_meta_data( '_bafw_qty_tiers', BAFW_Fields::sanitize_rows( $raw, $this->tier_columns() ) );
	}
}
