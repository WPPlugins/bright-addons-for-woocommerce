<?php
/**
 * Min / Max Quantities module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minimum, maximum and step quantities for products.
 */
class BAFW_Min_Max extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'min_max';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Min / Max Quantities', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Set the smallest and largest quantity shoppers can buy, and sell in steps such as packs of 6.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'hash';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Rules per category', 'bright-addons-for-woocommerce' ),
			__( 'Order limits: items and order amount', 'bright-addons-for-woocommerce' ),
			__( 'Skip limits for chosen roles, custom messages', 'bright-addons-for-woocommerce' ),
			__( 'Your own info box text and style', 'bright-addons-for-woocommerce' ),
			__( 'Quantity box shape, colors and live message on or off', 'bright-addons-for-woocommerce' ),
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
				'title'             => __( 'Default minimum', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'For every product without its own setting. Empty = no limit.', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'min' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
			),
			array(
				'title'             => __( 'Default maximum', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'max' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
			),
			array(
				'title'             => __( 'Default step', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'Quantities must be a multiple of this number.', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'step' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
			),
			array(
				'type' => 'bafw_html',
				'id'   => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Set limits for one product in Product data > Bright Addons.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'input_args' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_args' ), 20, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'loop_args' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add' ), 20, 4 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_update' ), 20, 4 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ) );
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'store_min' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'store_max' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_multiple_of', array( $this, 'store_step' ), 20, 3 );
		add_action( 'woocommerce_before_add_to_cart_quantity', array( $this, 'info_box' ) );
		add_action( 'woocommerce_before_single_variation', array( $this, 'info_box' ) );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_info_box' ), 6 );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_info_box' ), 6 );
	}

	/**
	 * Info box with the limits, plus the data for the live quantity check.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public function info_html( $product = null ) {
		if ( ! $product instanceof WC_Product ) {
			global $product;
		}
		if ( ! $product instanceof WC_Product || ! BAFW_Buttons::once( 'min_max_info', $product->get_id() ) ) {
			return '';
		}
		$limits = $this->limits( $product );
		$lines  = array();
		if ( $limits['min'] > 1 ) {
			/* translators: %d: quantity */
			$lines['min'] = sprintf( __( 'Minimum quantity: %d', 'bright-addons-for-woocommerce' ), $limits['min'] );
		}
		if ( $limits['max'] ) {
			/* translators: %d: quantity */
			$lines['max'] = sprintf( __( 'Maximum quantity: %d', 'bright-addons-for-woocommerce' ), $limits['max'] );
		}
		if ( $limits['step'] > 1 ) {
			/* translators: %d: quantity */
			$lines['step'] = sprintf( __( 'Sold in multiples of %d', 'bright-addons-for-woocommerce' ), $limits['step'] );
		}
		/**
		 * Lines of the quantity info box (Pro: custom text, hide the box).
		 *
		 * @param array      $lines   type => text.
		 * @param array      $limits  Limits.
		 * @param WC_Product $product Product.
		 */
		$lines = (array) apply_filters( 'bafw_min_max_info', $lines, $limits, $product );

		$sentinel = 987654;
		$data     = array(
			'min'  => str_replace( (string) $sentinel, '{qty}', $this->message( 'min', $product, $sentinel ) ),
			'max'  => str_replace( (string) $sentinel, '{qty}', $this->message( 'max', $product, $sentinel ) ),
			'step' => str_replace( (string) $sentinel, '{qty}', $this->message( 'step', $product, $sentinel ) ),
		);
		$this->enqueue();

		$out = '<div class="bafw-qty-rules" data-msg-min="' . esc_attr( $data['min'] ) . '" data-msg-max="' . esc_attr( $data['max'] ) . '" data-msg-step="' . esc_attr( $data['step'] ) . '"' . ( $lines ? '' : ' hidden' ) . '>';
		if ( $lines ) {
			$out .= '<span class="bafw-qty-rules__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'info' ), bafw_svg_kses() ) . '</span><ul class="bafw-qty-rules__list">';
			foreach ( $lines as $type => $text ) {
				$out .= '<li class="bafw-qty-rules__' . esc_attr( sanitize_html_class( (string) $type ) ) . '">' . esc_html( $text ) . '</li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div>';
	}

	/**
	 * Classic product page.
	 */
	public function info_box() {
		echo wp_kses( $this->info_html(), bafw_ui_kses() );
	}

	/**
	 * Block product page.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_info_box( $content ) {
		if ( ! is_product() ) {
			return $content;
		}
		return wp_kses( $this->info_html( wc_get_product( get_queried_object_id() ) ), bafw_ui_kses() ) . $content;
	}

	/**
	 * Limits for a product: min, max (0 = none), step.
	 *
	 * @param WC_Product $product Product (or variation).
	 * @return array
	 */
	public function limits( $product ) {
		$limits = array(
			'min'  => 0,
			'max'  => 0,
			'step' => 1,
		);
		if ( ! $product instanceof WC_Product ) {
			return $limits;
		}
		$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$own    = $source ? array(
			'min'  => $source->get_meta( '_bafw_min_qty' ),
			'max'  => $source->get_meta( '_bafw_max_qty' ),
			'step' => $source->get_meta( '_bafw_step_qty' ),
		) : array();
		foreach ( array( 'min', 'max', 'step' ) as $key ) {
			$value = isset( $own[ $key ] ) && '' !== $own[ $key ] ? $own[ $key ] : $this->get( $key );
			if ( '' !== (string) $value ) {
				$limits[ $key ] = max( 'step' === $key ? 1 : 0, absint( $value ) );
			}
		}
		/**
		 * Quantity limits for a product (Pro adds category rules and role exceptions).
		 *
		 * @param array      $limits  min, max, step.
		 * @param WC_Product $product Product.
		 * @param bool       $own     Whether the product has its own setting.
		 */
		$limits = (array) apply_filters( 'bafw_min_max_limits', $limits, $product, $source && ( '' !== $own['min'] || '' !== $own['max'] || '' !== $own['step'] ) );
		if ( $limits['max'] && $limits['min'] > $limits['max'] ) {
			$limits['max'] = $limits['min'];
		}
		return $limits;
	}

	/**
	 * Message text.
	 *
	 * @param string     $type    min, max or step.
	 * @param WC_Product $product Product.
	 * @param int        $value   Limit.
	 * @return string
	 */
	public function message( $type, $product, $value ) {
		$name = $product->get_name();
		if ( 'min' === $type ) {
			/* translators: 1: product, 2: quantity */
			$text = sprintf( __( 'The minimum quantity for "%1$s" is %2$d.', 'bright-addons-for-woocommerce' ), $name, $value );
		} elseif ( 'max' === $type ) {
			/* translators: 1: product, 2: quantity */
			$text = sprintf( __( 'The maximum quantity for "%1$s" is %2$d.', 'bright-addons-for-woocommerce' ), $name, $value );
		} else {
			/* translators: 1: product, 2: step */
			$text = sprintf( __( '"%1$s" is sold in multiples of %2$d.', 'bright-addons-for-woocommerce' ), $name, $value );
		}
		/**
		 * Min / max message.
		 *
		 * @param string     $text    Message.
		 * @param string     $type    min, max or step.
		 * @param WC_Product $product Product.
		 * @param int        $value   Limit.
		 */
		return (string) apply_filters( 'bafw_min_max_message', $text, $type, $product, $value );
	}

	/**
	 * Quantity box arguments.
	 *
	 * @param array      $args    Args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function input_args( $args, $product ) {
		$limits = $this->limits( $product );
		if ( $limits['min'] ) {
			$args['min_value'] = $limits['min'];
			if ( ! is_cart() && ( ! isset( $args['input_value'] ) || (int) $args['input_value'] < $limits['min'] ) ) {
				$args['input_value'] = $limits['min'];
			}
		}
		if ( $limits['max'] ) {
			$args['max_value'] = isset( $args['max_value'] ) && $args['max_value'] > 0 ? min( (int) $args['max_value'], $limits['max'] ) : $limits['max'];
		}
		if ( $limits['step'] > 1 ) {
			$args['step'] = $limits['step'];
		}
		return $args;
	}

	/**
	 * Variation data for the variation form.
	 *
	 * @param array                $data      Data.
	 * @param WC_Product_Variable  $product   Parent.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public function variation_args( $data, $product, $variation ) {
		$limits = $this->limits( $variation );
		if ( $limits['min'] ) {
			$data['min_qty'] = $limits['min'];
		}
		if ( $limits['max'] ) {
			$data['max_qty'] = isset( $data['max_qty'] ) && '' !== $data['max_qty'] && (int) $data['max_qty'] > 0 ? min( (int) $data['max_qty'], $limits['max'] ) : $limits['max'];
		}
		return $data;
	}

	/**
	 * Shop page Add to cart adds the minimum.
	 *
	 * @param array      $args    Args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_args( $args, $product ) {
		$limits = $this->limits( $product );
		$qty    = max( 1, $limits['min'], $limits['step'] > 1 ? $limits['step'] : 1 );
		if ( $limits['step'] > 1 && $qty % $limits['step'] ) {
			$qty = (int) ceil( $qty / $limits['step'] ) * $limits['step'];
		}
		$args['quantity'] = $qty;
		return $args;
	}

	/**
	 * Quantity of a product already in the cart.
	 *
	 * @param int $product_id   Product.
	 * @param int $variation_id Variation.
	 * @return int
	 */
	protected function in_cart( $product_id, $variation_id ) {
		$qty = 0;
		if ( WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $item ) {
				if ( (int) $item['product_id'] === (int) $product_id && (int) $item['variation_id'] === (int) $variation_id ) {
					$qty += (int) $item['quantity'];
				}
			}
		}
		return $qty;
	}

	/**
	 * Check a quantity, add an error notice when it fails.
	 *
	 * @param WC_Product $product Product.
	 * @param int        $qty     Quantity.
	 * @param bool       $check_min Also check the minimum.
	 * @return bool
	 */
	public function check( $product, $qty, $check_min = true ) {
		$limits = $this->limits( $product );
		if ( $check_min && $limits['min'] && $qty < $limits['min'] ) {
			wc_add_notice( $this->message( 'min', $product, $limits['min'] ), 'error' );
			return false;
		}
		if ( $limits['max'] && $qty > $limits['max'] ) {
			wc_add_notice( $this->message( 'max', $product, $limits['max'] ), 'error' );
			return false;
		}
		if ( $limits['step'] > 1 && $qty % $limits['step'] ) {
			wc_add_notice( $this->message( 'step', $product, $limits['step'] ), 'error' );
			return false;
		}
		return true;
	}

	/**
	 * Adding to the cart.
	 *
	 * @param bool $passed       Passed.
	 * @param int  $product_id   Product.
	 * @param int  $quantity     Quantity.
	 * @param int  $variation_id Variation.
	 * @return bool
	 */
	public function validate_add( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( ! $passed ) {
			return $passed;
		}
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product ) {
			return $passed;
		}
		$total = (int) $quantity + $this->in_cart( $product_id, $variation_id );
		return $this->check( $product, $total );
	}

	/**
	 * Changing a quantity in the cart.
	 *
	 * @param bool   $passed        Passed.
	 * @param string $cart_item_key Key.
	 * @param array  $values        Item.
	 * @param int    $quantity      New quantity.
	 * @return bool
	 */
	public function validate_update( $passed, $cart_item_key, $values, $quantity ) {
		if ( ! $passed || empty( $values['data'] ) ) {
			return $passed;
		}
		return $this->check( $values['data'], (int) $quantity );
	}

	/**
	 * Final check before checkout.
	 */
	public function check_cart() {
		if ( ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['data'] ) && $item['data'] instanceof WC_Product ) {
				$this->check( $item['data'], (int) $item['quantity'] );
			}
		}
		/**
		 * After the per-product checks (Pro adds order limits).
		 */
		do_action( 'bafw_min_max_check_cart' );
	}

	/**
	 * Block cart minimum.
	 *
	 * @param mixed      $value   Value.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public function store_min( $value, $product ) {
		$limits = $this->limits( $product );
		return $limits['min'] ? $limits['min'] : $value;
	}

	/**
	 * Block cart maximum.
	 *
	 * @param mixed      $value   Value.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public function store_max( $value, $product ) {
		$limits = $this->limits( $product );
		return $limits['max'] ? ( $value ? min( (int) $value, $limits['max'] ) : $limits['max'] ) : $value;
	}

	/**
	 * Block cart step.
	 *
	 * @param mixed      $value   Value.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public function store_step( $value, $product ) {
		$limits = $this->limits( $product );
		return $limits['step'] > 1 ? $limits['step'] : $value;
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		foreach ( array(
			'_bafw_min_qty'  => __( 'Minimum quantity', 'bright-addons-for-woocommerce' ),
			'_bafw_max_qty'  => __( 'Maximum quantity', 'bright-addons-for-woocommerce' ),
			'_bafw_step_qty' => __( 'Quantity step', 'bright-addons-for-woocommerce' ),
		) as $key => $label ) {
			woocommerce_wp_text_input(
				array(
					'id'                => $key,
					'label'             => $label,
					'type'              => 'number',
					'value'             => (string) $product->get_meta( $key ),
					'placeholder'       => __( 'Default', 'bright-addons-for-woocommerce' ),
					'custom_attributes' => array(
						'min'  => '0',
						'step' => '1',
					),
				)
			);
		}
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
		foreach ( array( '_bafw_min_qty', '_bafw_max_qty', '_bafw_step_qty' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			$product->update_meta_data( $key, '' === $value ? '' : (string) absint( $value ) );
		}
	}
}
