<?php
/**
 * Product Add-ons module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Extra options on products (gift wrap, engraving, sizes) with optional prices.
 */
class BAFW_Product_Addons extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'product_addons';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Add-ons', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Extra options on products such as gift wrap, engraving text or a choice list, each with an optional price.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'plus';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Add-on groups for whole categories', 'bright-addons-for-woocommerce' ),
			__( 'Radio, text area, number and date fields', 'bright-addons-for-woocommerce' ),
			__( 'Prices as a percent of the product price', 'bright-addons-for-woocommerce' ),
			__( 'Icon for each add-on from a big icon library, or your own icon', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Field types.
	 *
	 * @return array
	 */
	public function types() {
		/**
		 * Add-on field types.
		 *
		 * @param array $types type => label.
		 */
		return apply_filters(
			'bafw_addon_types',
			array(
				'checkbox' => __( 'Checkbox', 'bright-addons-for-woocommerce' ),
				'text'     => __( 'Text', 'bright-addons-for-woocommerce' ),
				'select'   => __( 'Dropdown', 'bright-addons-for-woocommerce' ),
			)
		);
	}

	/**
	 * Add-on columns.
	 *
	 * @return array
	 */
	public function columns() {
		/**
		 * Add-on columns.
		 *
		 * @param array $columns Columns.
		 */
		return apply_filters(
			'bafw_addon_columns',
			array(
				'label'    => array(
					'label' => __( 'Label', 'bright-addons-for-woocommerce' ),
					'type'  => 'text',
				),
				'type'     => array(
					'label'   => __( 'Type', 'bright-addons-for-woocommerce' ),
					'type'    => 'select',
					'options' => $this->types(),
				),
				'choices'  => array(
					'label'       => __( 'Choices: name|price, comma separated', 'bright-addons-for-woocommerce' ),
					'type'        => 'text',
					'placeholder' => 'Small, Large|5',
				),
				'price'    => array(
					'label' => __( 'Price', 'bright-addons-for-woocommerce' ),
					'type'  => 'number',
					'step'  => 'any',
					'width' => '90px',
				),
				'required' => array(
					'label' => __( 'Required', 'bright-addons-for-woocommerce' ),
					'type'  => 'checkbox',
					'width' => '70px',
				),
			)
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
				'title'   => __( 'Show total', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show the price with the chosen options under the fields', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'total' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Add options to a product in its "Product Add-ons" tab (Product data). Checkbox and Text use the Price column; Dropdown choices take "name|price".', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'bafw_quick_view_assets', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render' ), 5 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 20, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_item_data' ), 20, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'from_session' ), 20, 2 );
		add_filter( 'woocommerce_add_cart_item', array( $this, 'apply_price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_item' ), 20, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'loop_link' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loop_url' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'no_ajax' ), 20, 3 );
		if ( is_admin() ) {
			add_filter( 'woocommerce_product_data_tabs', array( $this, 'data_tab' ) );
			add_action( 'woocommerce_product_data_panels', array( $this, 'data_panel' ) );
			add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
			require_once __DIR__ . '/class-bafw-addons-builder.php';
			add_action( 'admin_enqueue_scripts', array( 'BAFW_Addons_Builder', 'assets' ) );
		}
	}

	/**
	 * Add-ons of a product, cleaned.
	 *
	 * @param WC_Product $product Product (variations use the parent).
	 * @return array
	 */
	public function addons( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return array();
		}
		$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$rows   = $source ? $source->get_meta( '_bafw_addons' ) : array();
		$rows   = is_array( $rows ) ? $rows : array();
		/**
		 * Add-ons for a product (Pro adds category groups).
		 *
		 * @param array      $rows    Add-ons.
		 * @param WC_Product $product Product.
		 */
		$rows  = (array) apply_filters( 'bafw_product_addons', $rows, $source ? $source : $product );
		$types = $this->types();
		$out   = array();
		foreach ( $rows as $i => $row ) {
			if ( empty( $row['label'] ) || ! isset( $types[ $row['type'] ] ) ) {
				continue;
			}
			$row['key']     = 'bafw_addon_' . substr( md5( $row['label'] . '|' . $i ), 0, 8 );
			$row['options'] = $this->parse_choices( isset( $row['choices'] ) ? $row['choices'] : '' );
			$out[]          = $row;
		}
		return $out;
	}

	/**
	 * "Small, Large|5" to [ value => [ label, price ] ].
	 *
	 * @param string $raw Choices.
	 * @return array
	 */
	public function parse_choices( $raw ) {
		$out = array();
		foreach ( explode( ',', (string) $raw ) as $part ) {
			$bits  = array_map( 'trim', explode( '|', $part ) );
			$label = $bits[0];
			if ( '' === $label ) {
				continue;
			}
			$out[ sanitize_title( $label ) ] = array(
				'label' => $label,
				'price' => isset( $bits[1] ) ? (float) $bits[1] : 0,
			);
		}
		return $out;
	}

	/**
	 * Price of an add-on choice in the store currency.
	 *
	 * @param array      $addon   Add-on.
	 * @param float      $amount  Listed amount.
	 * @param WC_Product $product Product.
	 * @return float
	 */
	public function amount( $addon, $amount, $product ) {
		/**
		 * Add-on price (Pro: percent prices).
		 *
		 * @param float      $amount  Amount.
		 * @param array      $addon   Add-on.
		 * @param WC_Product $product Product.
		 */
		return max( 0, (float) apply_filters( 'bafw_addon_amount', (float) $amount, $addon, $product ) );
	}

	/**
	 * Price label.
	 *
	 * @param float $amount Amount (store currency).
	 * @return string
	 */
	protected function price_label( $amount ) {
		return $amount > 0 ? ' (+' . wp_strip_all_tags( wc_price( (float) apply_filters( 'bafw_convert_amount', $amount ) ) ) . ')' : '';
	}

	/**
	 * Front end files (product pages, and pages with Quick View buttons).
	 */
	public function enqueue_assets() {
		$this->enqueue(
			array(
				'format' => array(
					'symbol'   => html_entity_decode( get_woocommerce_currency_symbol() ),
					'decimals' => wc_get_price_decimals(),
					'decimal'  => wc_get_price_decimal_separator(),
					'thousand' => wc_get_price_thousand_separator(),
					'format'   => html_entity_decode( get_woocommerce_price_format() ),
				),
				'i18n'   => array( 'total' => __( 'Total', 'bright-addons-for-woocommerce' ) ),
			),
			'bafwAddons'
		);
	}

	/**
	 * Fields on the product page.
	 */
	public function render() {
		global $product;
		$addons = $this->addons( $product );
		if ( ! $addons ) {
			return;
		}
		$this->enqueue_assets();
		$base = (float) wc_get_price_to_display( $product );
		/**
		 * Add-ons card title (Pro: your own text). Empty = no title.
		 *
		 * @param string $title Title.
		 */
		$title = (string) apply_filters( 'bafw_addons_title', __( 'Product add-ons', 'bright-addons-for-woocommerce' ) );
		echo bafw_cart_nonce_input(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr().
		echo '<div class="bafw-addons" data-base="' . esc_attr( (string) $base ) . '" data-total="' . esc_attr( $this->on( 'total' ) ? '1' : '0' ) . '">';
		if ( '' !== $title ) {
			echo '<p class="bafw-addons__head"><span class="bafw-addons__head-icon" aria-hidden="true">' . wp_kses( bafw_icon( 'plus' ), bafw_svg_kses() ) . '</span>' . esc_html( $title ) . '</p>';
		}
		echo '<div class="bafw-addons__list">';
		foreach ( $addons as $addon ) {
			$key      = $addon['key'];
			$required = ! empty( $addon['required'] ) && 'yes' === $addon['required'];
			$req_html = $required ? ' <abbr class="required" title="' . esc_attr__( 'required', 'bright-addons-for-woocommerce' ) . '">*</abbr>' : '';
			$price    = $this->amount( $addon, isset( $addon['price'] ) ? (float) $addon['price'] : 0, $product );
			$shown    = (float) apply_filters( 'bafw_convert_amount', $price );
			$icon     = isset( $addon['icon'] ) && '' !== $addon['icon'] && 'none' !== $addon['icon'] ? (string) $addon['icon'] : '';
			$desc     = isset( $addon['desc'] ) ? (string) $addon['desc'] : '';
			$max      = isset( $addon['max'] ) && absint( $addon['max'] ) ? min( 500, absint( $addon['max'] ) ) : 0;
			$icon_h   = '' !== $icon ? '<span class="bafw-addon__icon" aria-hidden="true">' . wp_kses( bafw_icon( $icon ), bafw_svg_kses() ) . '</span>' : '';
			$info     = '<span class="bafw-addon__info"><span class="bafw-addon__label">' . esc_html( $addon['label'] ) . $req_html . '</span>' . ( '' !== $desc ? '<span class="bafw-addon__desc">' . esc_html( $desc ) . '</span>' : '' ) . '</span>';
			$price_h  = $price > 0 ? '<span class="bafw-addon__price">+' . wp_kses_post( wc_price( $shown ) ) . '</span>' : '';
			/**
			 * Extra attributes of an add-on wrapper (Pro: conditions and width).
			 *
			 * @param array $attrs  name => value.
			 * @param array $addon  Add-on.
			 * @param array $addons All add-ons.
			 */
			$attrs = (array) apply_filters( 'bafw_addon_attrs', array(), $addon, $addons );
			$class = 'bafw-addon bafw-addon--' . $addon['type'];
			if ( isset( $attrs['class'] ) ) {
				$class .= ' ' . $attrs['class'];
				unset( $attrs['class'] );
			}
			$attr_html = '';
			foreach ( $attrs as $name => $value ) {
				$attr_html .= ' ' . sanitize_key( $name ) . '="' . esc_attr( (string) $value ) . '"';
			}
			echo '<div class="' . esc_attr( $class ) . '"' . $attr_html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Names sanitized and values escaped above.
			/**
			 * Markup of an add-on field type the free plugin does not render (Pro field types).
			 *
			 * @param string     $html    Markup (empty = default rendering).
			 * @param array      $addon   Add-on.
			 * @param WC_Product $product Product.
			 * @param array      $parts   icon, info, price and required markup.
			 */
			$custom = (string) apply_filters(
				'bafw_addon_field_html',
				'',
				$addon,
				$product,
				array(
					'icon'     => $icon_h,
					'info'     => $info,
					'price'    => $price_h,
					'shown'    => $shown,
					'required' => $required,
				)
			);
			if ( '' !== $custom ) {
				echo wp_kses( $custom, bafw_ui_kses() );
				echo '</div>';
				continue;
			}
			switch ( $addon['type'] ) {
				case 'checkbox':
					echo wp_kses( '<label class="bafw-addon__row"><input type="checkbox" class="bafw-addon__check" name="' . esc_attr( $key ) . '" value="1" data-price="' . esc_attr( (string) $shown ) . '"' . ( $required ? ' required' : '' ) . '>' . $icon_h . $info . $price_h . '</label>', bafw_ui_kses() );
					break;
				case 'select':
				case 'radio':
					echo wp_kses( '<div class="bafw-addon__row">' . $icon_h . $info . '</div>', bafw_ui_kses() );
					if ( 'radio' === $addon['type'] ) {
						echo '<div class="bafw-addon__choices" role="radiogroup" aria-label="' . esc_attr( $addon['label'] ) . '">';
						foreach ( $addon['options'] as $value => $choice ) {
							$p = $this->amount( $addon, $choice['price'], $product );
							echo '<label class="bafw-addon__radio"><input type="radio" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" data-price="' . esc_attr( (string) apply_filters( 'bafw_convert_amount', $p ) ) . '"' . ( $required ? ' required' : '' ) . '><span>' . esc_html( $choice['label'] . $this->price_label( $p ) ) . '</span></label>';
						}
						echo '</div>';
					} else {
						echo '<select name="' . esc_attr( $key ) . '"' . ( $required ? ' required' : '' ) . ' aria-label="' . esc_attr( $addon['label'] ) . '"><option value="" data-price="0">' . esc_html__( 'Choose an option', 'bright-addons-for-woocommerce' ) . '</option>';
						foreach ( $addon['options'] as $value => $choice ) {
							$p = $this->amount( $addon, $choice['price'], $product );
							echo '<option value="' . esc_attr( $value ) . '" data-price="' . esc_attr( (string) apply_filters( 'bafw_convert_amount', $p ) ) . '">' . esc_html( $choice['label'] . $this->price_label( $p ) ) . '</option>';
						}
						echo '</select>';
					}
					break;
				case 'textarea':
					echo wp_kses( '<label class="bafw-addon__field"><span class="bafw-addon__row">' . $icon_h . $info . $price_h . '</span><span class="bafw-addon__input"><textarea name="' . esc_attr( $key ) . '" rows="3" maxlength="' . esc_attr( (string) ( $max ? $max : 500 ) ) . '" data-price="' . esc_attr( (string) $shown ) . '"' . ( $required ? ' required' : '' ) . '></textarea>' . ( $max ? '<span class="bafw-addon__count" aria-hidden="true">0 / ' . esc_html( (string) $max ) . '</span>' : '' ) . '</span></label>', bafw_ui_kses() );
					break;
				default:
					$type = in_array( $addon['type'], array( 'number', 'date' ), true ) ? $addon['type'] : 'text';
					echo wp_kses( '<label class="bafw-addon__field"><span class="bafw-addon__row">' . $icon_h . $info . $price_h . '</span><span class="bafw-addon__input"><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $key ) . '" maxlength="' . esc_attr( (string) ( $max ? $max : 200 ) ) . '" data-price="' . esc_attr( (string) $shown ) . '"' . ( $required ? ' required' : '' ) . ( 'text' === $type ? ' placeholder="' . esc_attr__( 'Your text here', 'bright-addons-for-woocommerce' ) . '"' : '' ) . '>' . ( $max && 'text' === $type ? '<span class="bafw-addon__count" aria-hidden="true">0 / ' . esc_html( (string) $max ) . '</span>' : '' ) . '</span></label>', bafw_ui_kses() );
			}
			echo '</div>';
		}
		echo '</div>';
		if ( $this->on( 'total' ) ) {
			echo '<p class="bafw-addons__total">' . esc_html__( 'Total', 'bright-addons-for-woocommerce' ) . ': <strong></strong></p>';
		}
		echo '</div>';
	}

	/**
	 * Read posted add-ons.
	 *
	 * @param WC_Product $product Product.
	 * @return array List of [ label, value, price ].
	 */
	protected function posted( $product ) {
		$out = array();
		$nonce_value = isset( $_REQUEST['bafw_cart_nonce'] ) ? sanitize_key( wp_unslash( $_REQUEST['bafw_cart_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-cart-fields' ) ) {
			return $out;
		}
		$addons = $this->addons( $product );
		$values = array();
		foreach ( $addons as $addon ) {
			$values[ $addon['key'] ] = isset( $_REQUEST[ $addon['key'] ] ) ? map_deep( wp_unslash( $_REQUEST[ $addon['key'] ] ), 'sanitize_textarea_field' ) : '';
		}
		foreach ( $addons as $addon ) {
			$raw = $values[ $addon['key'] ];
			if ( ! $this->active( $addon, $values, $addons ) ) {
				continue;
			}
			/**
			 * Cart row for an add-on (Pro field types and prices). Return an array row, false to skip, or null for the default.
			 *
			 * @param array|false|null $row     Row: label, value, price.
			 * @param array            $addon   Add-on.
			 * @param mixed            $raw     Sent value (sanitized).
			 * @param WC_Product       $product Product.
			 */
			$row = apply_filters( 'bafw_addon_posted_row', null, $addon, $raw, $product );
			if ( false === $row ) {
				continue;
			}
			if ( is_array( $row ) ) {
				if ( isset( $row['label'], $row['value'] ) && '' !== (string) $row['value'] ) {
					$out[] = array(
						'label' => (string) $row['label'],
						'value' => (string) $row['value'],
						'price' => max( 0, (float) ( isset( $row['price'] ) ? $row['price'] : 0 ) ),
					);
				}
				continue;
			}
			if ( is_array( $raw ) ) {
				continue;
			}
			$raw = 'textarea' === $addon['type'] ? sanitize_textarea_field( (string) $raw ) : sanitize_text_field( (string) $raw );
			if ( '' === $raw ) {
				continue;
			}
			if ( in_array( $addon['type'], array( 'select', 'radio' ), true ) ) {
				if ( ! isset( $addon['options'][ $raw ] ) ) {
					continue;
				}
				$out[] = array(
					'label' => $addon['label'],
					'value' => $addon['options'][ $raw ]['label'],
					'price' => $this->amount( $addon, $addon['options'][ $raw ]['price'], $product ),
				);
			} elseif ( 'checkbox' === $addon['type'] ) {
				$out[] = array(
					'label' => $addon['label'],
					'value' => __( 'Yes', 'bright-addons-for-woocommerce' ),
					'price' => $this->amount( $addon, isset( $addon['price'] ) ? (float) $addon['price'] : 0, $product ),
				);
			} else {
				$out[] = array(
					'label' => $addon['label'],
					'value' => mb_substr( $raw, 0, ! empty( $addon['max'] ) && absint( $addon['max'] ) ? min( 500, absint( $addon['max'] ) ) : ( 'textarea' === $addon['type'] ? 500 : 200 ) ),
					'price' => $this->amount( $addon, isset( $addon['price'] ) ? (float) $addon['price'] : 0, $product ),
				);
			}
		}
		return $out;
	}

	/**
	 * Required add-ons.
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product.
	 * @param int  $quantity   Quantity.
	 * @return bool
	 */
	public function validate( $passed, $product_id, $quantity ) {
		$product = wc_get_product( $product_id );
		if ( ! $passed || ! $product ) {
			return $passed;
		}
		$addons = $this->addons( $product );
		if ( ! $addons ) {
			return $passed;
		}
		$sent = false;
		foreach ( $addons as $addon ) {
			if ( isset( $_REQUEST[ $addon['key'] ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks that the field was sent; the nonce is verified next.
				$sent = true;
				break;
			}
		}
		if ( $sent ) {
			// Add-on fields were sent, so they must come from our product form.
			$nonce_value = isset( $_REQUEST['bafw_cart_nonce'] ) ? sanitize_key( wp_unslash( $_REQUEST['bafw_cart_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce_value, 'bafw-cart-fields' ) ) {
				wc_add_notice( __( 'This page has expired. Please reload it and try again.', 'bright-addons-for-woocommerce' ), 'error' );
				return false;
			}
		}
		$given  = wp_list_pluck( $this->posted( $product ), 'label' );
		$values = array();
		foreach ( $addons as $addon ) {
			$values[ $addon['key'] ] = isset( $_REQUEST[ $addon['key'] ] ) ? map_deep( wp_unslash( $_REQUEST[ $addon['key'] ] ), 'sanitize_textarea_field' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce was verified above when fields were sent.
		}
		foreach ( $addons as $addon ) {
			if ( ! $this->active( $addon, $values, $addons ) || ! empty( $addon['no_input'] ) ) {
				continue;
			}
			if ( ! empty( $addon['required'] ) && 'yes' === $addon['required'] && ! in_array( $addon['label'], $given, true ) ) {
				/* translators: %s: option */
				wc_add_notice( sprintf( __( 'Please fill in "%s".', 'bright-addons-for-woocommerce' ), $addon['label'] ), 'error' );
				return false;
			}
		}
		return $passed;
	}

	/**
	 * Whether an add-on is in use for the sent values (Pro: conditions).
	 *
	 * @param array $addon  Add-on.
	 * @param array $values Sent values by key.
	 * @param array $addons All add-ons.
	 * @return bool
	 */
	protected function active( $addon, $values, $addons ) {
		/**
		 * Whether an add-on is shown and counted.
		 *
		 * @param bool  $active Active.
		 * @param array $addon  Add-on.
		 * @param array $values Sent values by key.
		 * @param array $addons All add-ons.
		 */
		return (bool) apply_filters( 'bafw_addon_active', true, $addon, $values, $addons );
	}

	/**
	 * Store choices on the cart item.
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product.
	 * @param int   $variation_id Variation.
	 * @return array
	 */
	public function cart_item_data( $data, $product_id, $variation_id ) {
		$posted = $this->posted( wc_get_product( $product_id ) );
		if ( $posted ) {
			$data['bafw_addons'] = $posted;
		}
		return $data;
	}

	/**
	 * Price extra for a cart item.
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	public function apply_price( $item ) {
		if ( ! empty( $item['bafw_addons'] ) && isset( $item['data'] ) ) {
			BAFW_Cart_Price::set( $item['data'], 'addons', array_sum( wp_list_pluck( $item['bafw_addons'], 'price' ) ) );
		}
		return $item;
	}

	/**
	 * Restore from the session.
	 *
	 * @param array $item   Cart item.
	 * @param array $values Session values.
	 * @return array
	 */
	public function from_session( $item, $values ) {
		if ( ! empty( $values['bafw_addons'] ) ) {
			$item['bafw_addons'] = $values['bafw_addons'];
			$item                = $this->apply_price( $item );
		}
		return $item;
	}

	/**
	 * Show choices in the cart.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public function item_data( $data, $item ) {
		foreach ( isset( $item['bafw_addons'] ) ? (array) $item['bafw_addons'] : array() as $row ) {
			$data[] = array(
				'key'   => $row['label'],
				'value' => esc_html( $row['value'] . ( $row['price'] > 0 ? $this->price_label( $row['price'] ) : '' ) ),
			);
		}
		return $data;
	}

	/**
	 * Save choices on the order line.
	 *
	 * @param WC_Order_Item_Product $item   Item.
	 * @param string                $key    Cart key.
	 * @param array                 $values Cart item.
	 */
	public function line_item( $item, $key, $values ) {
		foreach ( isset( $values['bafw_addons'] ) ? (array) $values['bafw_addons'] : array() as $row ) {
			$item->add_meta_data( $row['label'], $row['value'] . ( $row['price'] > 0 ? $this->price_label( $row['price'] ) : '' ) );
		}
	}

	/**
	 * Shop pages: products with add-ons link to the product page.
	 *
	 * @param string     $link    Link.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_link( $link, $product ) {
		if ( ! $product->is_type( 'simple' ) || ! $this->addons( $product ) ) {
			return $link;
		}
		return '<a href="' . esc_url( $product->get_permalink() ) . '" class="button">' . esc_html__( 'Choose options', 'bright-addons-for-woocommerce' ) . '</a>';
	}

	/**
	 * Shop page link URL.
	 *
	 * @param string     $url     URL.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_url( $url, $product ) {
		return ( $product->is_type( 'simple' ) && ! is_product() && $this->addons( $product ) ) ? $product->get_permalink() : $url;
	}

	/**
	 * No AJAX add to cart for products with add-ons.
	 *
	 * @param bool       $supports Supports.
	 * @param string     $feature  Feature.
	 * @param WC_Product $product  Product.
	 * @return bool
	 */
	public function no_ajax( $supports, $feature, $product ) {
		return ( 'ajax_add_to_cart' === $feature && $this->addons( $product ) ) ? false : $supports;
	}

	/**
	 * Product data tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function data_tab( $tabs ) {
		$tabs['bafw_addons'] = array(
			'label'    => __( 'Product Add-ons', 'bright-addons-for-woocommerce' ),
			'target'   => 'bafw_addons_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 87,
		);
		return $tabs;
	}

	/**
	 * Panel.
	 */
	public function data_panel() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$rows = $product_object->get_meta( '_bafw_addons' );
		echo '<div id="bafw_addons_data" class="panel woocommerce_options_panel hidden">';
		BAFW_Addons_Builder::render( '_bafw_addons', $this->columns(), $this->types(), is_array( $rows ) ? array_values( $rows ) : array() );
		echo '</div>';
	}

	/**
	 * Save.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save( $product ) {
		$nonce_value = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'woocommerce_save_data' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		// The builder adds _bafw_addons_ui. Without it (the panel did not load) the saved add-ons are kept.
		if ( ! isset( $_POST['_bafw_addons_ui'] ) && ! isset( $_POST['_bafw_addons'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method; sanitize_rows() then cleans each column.
		$raw = isset( $_POST['_bafw_addons'] ) && is_array( $_POST['_bafw_addons'] ) ? map_deep( wp_unslash( $_POST['_bafw_addons'] ), 'wp_kses_post' ) : array();
		$product->update_meta_data( '_bafw_addons', BAFW_Fields::sanitize_rows( $raw, $this->columns() ) );
	}
}
