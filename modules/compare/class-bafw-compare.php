<?php
/**
 * Product Compare module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Side-by-side product comparison.
 */
class BAFW_Compare extends BAFW_Module {

	const COOKIE = 'bafw_compare';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'compare';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Compare', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Shoppers compare products side by side: price, rating, stock, size, weight and attributes.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'compare';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Choose and reorder the compared fields', 'bright-addons-for-woocommerce' ),
			__( 'Sticky compare bar and "highlight differences"', 'bright-addons-for-woocommerce' ),
			__( 'Button and table styles, colors and image size', 'bright-addons-for-woocommerce' ),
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
				'title'    => __( 'Compare page', 'bright-addons-for-woocommerce' ),
				'desc'     => __( 'Page with the [bafw_compare] shortcode. The compare table also opens in a popup.', 'bright-addons-for-woocommerce' ),
				'id'       => $this->opt( 'page' ),
				'type'     => 'single_select_page',
				'default'  => '',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Button on shop pages', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'loop_position' ),
				'type'    => 'select',
				'default' => 'image',
				'options' => array(
					'image'      => __( 'Compare icon on the product image', 'bright-addons-for-woocommerce' ),
					'after_cart' => __( 'Under the Add to cart button', 'bright-addons-for-woocommerce' ),
					'hide'       => __( 'Hide', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button on product pages', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'single_position' ),
				'type'    => 'select',
				'default' => 'after_cart',
				'options' => array(
					'after_cart' => __( 'Under the Add to cart button', 'bright-addons-for-woocommerce' ),
					'after_meta' => __( 'After the product meta', 'bright-addons-for-woocommerce' ),
					'hide'       => __( 'Hide (use the [bafw_buttons] shortcode)', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button_text' ),
				'type'    => 'text',
				'default' => __( 'Compare', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Text when added', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'added_text' ),
				'type'    => 'text',
				'default' => __( 'In compare list', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'             => __( 'Most products', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'How many products can be compared at once (2 to 10).', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'max' ),
				'type'              => 'number',
				'default'           => '4',
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => '2',
					'max'  => '10',
					'step' => '1',
				),
			),
			array(
				'title'   => __( 'After adding a product', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'after_add' ),
				'type'    => 'select',
				'default' => 'popup',
				'options' => array(
					'popup'  => __( 'Open the compare popup', 'bright-addons-for-woocommerce' ),
					'notice' => __( 'Show a small message with a "Compare now" link', 'bright-addons-for-woocommerce' ),
				),
			),
		);
	}

	/**
	 * Most products in the list.
	 *
	 * @return int
	 */
	public function max() {
		/**
		 * Most products in the compare list.
		 *
		 * @param int $max From the "Most products" setting.
		 */
		return max( 2, min( 10, absint( apply_filters( 'bafw_compare_max', absint( $this->get( 'max' ) ) ) ) ) );
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'bafw_loop_buttons_image', array( $this, 'loop_image_button' ), 30, 2 );
		add_filter( 'bafw_loop_buttons_after_cart', array( $this, 'loop_after_button' ), 30, 2 );
		add_filter( 'bafw_single_buttons_after_cart', array( $this, 'single_after_cart' ), 30, 2 );
		add_filter( 'bafw_single_buttons_after_meta', array( $this, 'single_after_meta' ), 30, 2 );
		add_filter( 'bafw_frontend_data', array( $this, 'frontend_data' ) );
		add_action( 'wc_ajax_bafw_compare_table', array( $this, 'ajax_table' ) );
		add_shortcode( 'bafw_compare', array( $this, 'shortcode_page' ) );
		add_shortcode( 'bafw_compare_button', array( $this, 'shortcode_button' ) );
	}

	/**
	 * Button markup.
	 *
	 * @param WC_Product $product   Product.
	 * @param bool       $icon_only Icon only.
	 * @return string
	 */
	public function button( $product, $icon_only = false ) {
		if ( ! $product instanceof WC_Product || 'yes' === $product->get_meta( '_bafw_hide_compare' ) ) {
			return '';
		}

		$id     = $product->get_id();
		$list   = bafw_cookie_ids( self::COOKIE, $this->max() );
		$active = in_array( $id, $list, true );
		$text   = $active ? $this->get( 'added_text' ) : $this->get( 'button_text' );
		/**
		 * Extra classes for the compare button (Pro: style).
		 *
		 * @param string     $classes   Classes.
		 * @param WC_Product $product   Product.
		 * @param bool       $icon_only Icon button on a product image.
		 */
		$extra = (string) apply_filters( 'bafw_compare_button_classes', '', $product, $icon_only );
		$count = $icon_only ? '' : '<span class="bafw-compare-count"' . ( $list ? '' : ' hidden' ) . '>(<span data-bafw-count="compare">' . count( $list ) . '</span>)</span>';

		return sprintf(
			'<button type="button" class="%1$s" data-product="%2$d" aria-pressed="%3$s" aria-label="%4$s" data-text-add="%5$s" data-text-added="%6$s">%7$s%8$s</button>',
			esc_attr( 'bafw-btn bafw-compare-btn' . ( $icon_only ? ' bafw-btn--icon' : '' ) . ( $active ? ' is-active' : '' ) . ( '' !== $extra ? ' ' . $extra : '' ) ),
			$id,
			$active ? 'true' : 'false',
			esc_attr( $this->get( 'button_text' ) . ': ' . $product->get_name() ),
			esc_attr( $this->get( 'button_text' ) ),
			esc_attr( $this->get( 'added_text' ) ),
			wp_kses( bafw_icon( 'compare' ), bafw_svg_kses() ),
			$icon_only ? '' : '<span class="bafw-btn__text">' . esc_html( $text ) . '</span>' . $count
		);
	}

	/**
	 * Loop: on the image.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_image_button( $buttons, $product ) {
		if ( 'image' === $this->get( 'loop_position' ) ) {
			$buttons['compare'] = $this->button( $product, true );
		}
		return $buttons;
	}

	/**
	 * Loop: under Add to cart.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_after_button( $buttons, $product ) {
		if ( 'after_cart' === $this->get( 'loop_position' ) ) {
			$buttons['compare'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * Product page: under Add to cart.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function single_after_cart( $buttons, $product ) {
		$position = $this->get( 'single_position' );
		if ( 'after_cart' === $position || ( 'hide' === $position && BAFW_Buttons::in_shortcode() ) ) {
			$buttons['compare'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * Product page: after meta.
	 *
	 * @param array      $buttons Buttons.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function single_after_meta( $buttons, $product ) {
		if ( 'after_meta' === $this->get( 'single_position' ) ) {
			$buttons['compare'] = $this->button( $product );
		}
		return $buttons;
	}

	/**
	 * [bafw_compare_button id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'   => 0,
				'icon' => 'no',
			),
			$atts,
			'bafw_compare_button'
		);
		$product = absint( $atts['id'] ) ? wc_get_product( absint( $atts['id'] ) ) : null;
		if ( ! $product ) {
			global $product;
		}
		return $product instanceof WC_Product ? wp_kses( $this->button( $product, 'yes' === $atts['icon'] ), bafw_ui_kses() ) : '';
	}

	/**
	 * Script data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function frontend_data( $data ) {
		$page = absint( $this->get( 'page' ) );

		$data['compare'] = apply_filters(
			'bafw_compare_data',
			array(
				'endpoint' => bafw_ajax_url( 'compare_table' ),
				'cookie'   => self::COOKIE,
				'max'      => $this->max(),
				'afterAdd' => $this->get( 'after_add' ),
				'pageUrl'  => $page ? get_permalink( $page ) : '',
				'bar'      => false,
				'i18n'     => array(
					'title'   => __( 'Compare products', 'bright-addons-for-woocommerce' ),
					'added'   => __( 'Added to the compare list.', 'bright-addons-for-woocommerce' ),
					'removed' => __( 'Removed from the compare list.', 'bright-addons-for-woocommerce' ),
					/* translators: %d: number of products */
					'full'    => __( 'You can compare up to %d products. The oldest one was removed.', 'bright-addons-for-woocommerce' ),
					'now'     => __( 'Compare now', 'bright-addons-for-woocommerce' ),
					'clear'   => __( 'Clear all', 'bright-addons-for-woocommerce' ),
				),
			)
		);
		return $data;
	}

	/**
	 * Compared fields.
	 *
	 * @return array key => label
	 */
	public function fields_list() {
		$fields = array(
			'image'        => __( 'Image', 'bright-addons-for-woocommerce' ),
			'title'        => __( 'Product', 'bright-addons-for-woocommerce' ),
			'price'        => __( 'Price', 'bright-addons-for-woocommerce' ),
			'rating'       => __( 'Rating', 'bright-addons-for-woocommerce' ),
			'add_to_cart'  => __( 'Add to cart', 'bright-addons-for-woocommerce' ),
			'description'  => __( 'Description', 'bright-addons-for-woocommerce' ),
			'sku'          => __( 'SKU', 'bright-addons-for-woocommerce' ),
			'availability' => __( 'Availability', 'bright-addons-for-woocommerce' ),
			'weight'       => __( 'Weight', 'bright-addons-for-woocommerce' ),
			'dimensions'   => __( 'Dimensions', 'bright-addons-for-woocommerce' ),
			'attributes'   => __( 'Attributes', 'bright-addons-for-woocommerce' ),
		);

		/**
		 * Fields shown in the compare table, in order.
		 *
		 * @param array $fields key => label.
		 */
		return apply_filters( 'bafw_compare_fields', $fields );
	}

	/**
	 * Table HTML for product IDs.
	 *
	 * @param int[] $ids IDs.
	 * @return string
	 */
	public function table( $ids ) {
		$products = array();
		foreach ( array_slice( $ids, 0, $this->max() ) as $id ) {
			$product = wc_get_product( $id );
			if ( bafw_product_is_public( $product ) && ! $product->is_type( 'variation' ) ) {
				$products[] = $product;
			}
		}

		if ( ! $products ) {
			return '<div class="woocommerce bafw-compare"><p class="bafw-empty">' . esc_html__( 'No products to compare yet. Use the Compare button on products to add them.', 'bright-addons-for-woocommerce' ) . '</p></div>';
		}

		$rows = array();
		foreach ( $this->fields_list() as $key => $label ) {
			if ( 'attributes' === $key ) {
				foreach ( $this->attribute_names( $products ) as $name => $attr_label ) {
					$values = array();
					foreach ( $products as $product ) {
						$value    = $product->get_attribute( $name );
						$values[] = '' !== $value ? esc_html( $value ) : '&ndash;';
					}
					$rows[ 'attr-' . sanitize_title( $name ) ] = array(
						'label'  => $attr_label,
						'values' => $values,
					);
				}
				continue;
			}

			$values = array();
			foreach ( $products as $product ) {
				$values[] = $this->value( $key, $product );
			}
			$rows[ $key ] = array(
				'label'  => $label,
				'values' => $values,
			);
		}

		ob_start();
		echo '<div class="woocommerce bafw-compare">';
		do_action( 'bafw_compare_before_table', $products );
		echo '<div class="bafw-compare__scroll"><table class="bafw-table bafw-compare-table bafw-compare-table--cols-' . count( $products ) . '"><tbody>';

		echo '<tr class="bafw-compare__remove-row"><th></th>';
		foreach ( $products as $product ) {
			echo '<td><button type="button" class="bafw-compare-remove" data-product="' . esc_attr( (string) $product->get_id() ) . '">' . wp_kses( bafw_icon( 'close' ), bafw_svg_kses() ) . '<span>' . esc_html__( 'Remove', 'bright-addons-for-woocommerce' ) . '</span></button></td>';
		}
		echo '</tr>';

		foreach ( $rows as $key => $row ) {
			/**
			 * CSS classes for a compare row.
			 *
			 * @param array  $classes Classes.
			 * @param string $key     Row key.
			 * @param array  $values  Cell HTML for each product.
			 */
			$classes = apply_filters( 'bafw_compare_row_classes', array( 'bafw-row-' . sanitize_html_class( $key ) ), $key, $row['values'] );
			echo '<tr class="' . esc_attr( implode( ' ', $classes ) ) . '"><th scope="row">' . esc_html( $row['label'] ) . '</th>';
			foreach ( $row['values'] as $value ) {
				echo wp_kses( '<td>' . $value . '</td>', bafw_ui_kses() );
			}
			echo '</tr>';
		}

		echo '</tbody></table></div></div>';

		return wp_kses( ob_get_clean(), bafw_ui_kses() );
	}

	/**
	 * Attribute names used by the compared products.
	 *
	 * @param WC_Product[] $products Products.
	 * @return array name => label
	 */
	protected function attribute_names( $products ) {
		$names = array();
		foreach ( $products as $product ) {
			foreach ( $product->get_attributes() as $attribute ) {
				if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
					continue;
				}
				$name           = $attribute->get_name();
				$names[ $name ] = wc_attribute_label( $name, $product );
			}
		}
		return $names;
	}

	/**
	 * Cell value.
	 *
	 * @param string     $key     Field.
	 * @param WC_Product $product Product.
	 * @return string Escaped HTML.
	 */
	public function value( $key, $product ) {
		switch ( $key ) {
			case 'image':
				return '<a href="' . esc_url( $product->get_permalink() ) . '">' . wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ) . '</a>';
			case 'title':
				return '<a class="bafw-compare__title" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a>';
			case 'price':
				return wp_kses_post( $product->get_price_html() );
			case 'rating':
				return $product->get_rating_count() ? wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ) : '&ndash;';
			case 'add_to_cart':
				return $this->cart_button( $product );
			case 'description':
				$text = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
				return $text ? esc_html( wp_trim_words( wp_strip_all_tags( $text ), 25 ) ) : '&ndash;';
			case 'sku':
				return $product->get_sku() ? esc_html( $product->get_sku() ) : '&ndash;';
			case 'availability':
				return $product->is_in_stock() ? '<span class="bafw-stock in-stock">' . wp_kses( bafw_icon( 'check' ), bafw_svg_kses() ) . esc_html__( 'In stock', 'bright-addons-for-woocommerce' ) . '</span>' : '<span class="bafw-stock out-of-stock">' . esc_html__( 'Out of stock', 'bright-addons-for-woocommerce' ) . '</span>';
			case 'weight':
				return $product->has_weight() ? esc_html( wc_format_weight( $product->get_weight() ) ) : '&ndash;';
			case 'dimensions':
				return $product->has_dimensions() ? esc_html( wc_format_dimensions( $product->get_dimensions( false ) ) ) : '&ndash;';
		}

		/**
		 * Value for a custom compare field.
		 *
		 * @param string     $html    Escaped HTML.
		 * @param string     $key     Field.
		 * @param WC_Product $product Product.
		 */
		return (string) apply_filters( 'bafw_compare_value', '&ndash;', $key, $product );
	}

	/**
	 * Add to cart button.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	protected function cart_button( $product ) {
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			return '<a href="' . esc_url( $product->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . esc_attr( (string) $product->get_id() ) . '" class="button add_to_cart_button ajax_add_to_cart" rel="nofollow">' . esc_html( $product->add_to_cart_text() ) . '</a>';
		}
		return '<a href="' . esc_url( $product->get_permalink() ) . '" class="button">' . esc_html( $product->is_in_stock() ? __( 'Select options', 'bright-addons-for-woocommerce' ) : __( 'Read more', 'bright-addons-for-woocommerce' ) ) . '</a>';
	}

	/**
	 * Table for the popup.
	 */
	public function ajax_table() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only product data.
		$raw = isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '';
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ) ), 0, $this->max() );

		wp_send_json_success( array( 'html' => $this->table( $ids ) ) );
	}

	/**
	 * [bafw_compare] page.
	 *
	 * @return string
	 */
	public function shortcode_page() {
		return '<div class="bafw-compare-page" data-bafw-compare-page="1">' . wp_kses( $this->table( bafw_cookie_ids( self::COOKIE, $this->max() ) ), bafw_ui_kses() ) . '</div>';
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_hide_compare',
				'label'       => __( 'Hide compare button', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Do not show the compare button for this product', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_hide_compare' ) ? 'yes' : 'no',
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
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$product->update_meta_data( '_bafw_hide_compare', isset( $_POST['_bafw_hide_compare'] ) ? 'yes' : 'no' );
	}
}
