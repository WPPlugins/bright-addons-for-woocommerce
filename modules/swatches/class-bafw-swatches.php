<?php
/**
 * Variation Swatches module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Color and label buttons instead of variation dropdowns.
 */
class BAFW_Swatches extends BAFW_Module {

	const TYPES_OPTION = 'bafw_swatch_types';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'swatches';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Variation Swatches', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Color and label buttons instead of dropdowns for variable products.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'swatch';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Image swatches', 'bright-addons-for-woocommerce' ),
			__( 'Swatches on shop pages that change the product image', 'bright-addons-for-woocommerce' ),
			__( 'Round or square shapes, tooltips, crossed-out unavailable options', 'bright-addons-for-woocommerce' ),
			__( 'A color and an image for each value, per product (also for custom attributes)', 'bright-addons-for-woocommerce' ),
			__( 'Label styles and image swatch sizes', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Product pages', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show swatches on product pages (and in Quick View)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'single' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Other attributes', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show attributes without a swatch type (and custom product attributes) as label buttons', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'auto_label' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Show selected value', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show the chosen value next to the attribute name, for example "Color: Red"', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'show_selected' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'             => __( 'Swatch size (px)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'size' ),
				'type'              => 'number',
				'default'           => '34',
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => '20',
					'max'  => '80',
					'step' => '1',
				),
			),
			array(
				'title'   => __( 'Selected border color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'active_color' ),
				'type'    => 'color',
				'default' => '#6a4dff',
				'css'     => 'width:6em;',
			),
			array(
				'type' => 'info',
				'text' => __( 'Set the swatch type of each attribute in Products > Attributes (edit an attribute), and pick each color in the attribute\'s terms.', 'bright-addons-for-woocommerce' ),
				'id'   => $this->opt( 'info' ),
			),
		);
	}

	/**
	 * Swatch types.
	 *
	 * @return array
	 */
	public function types() {
		return apply_filters(
			'bafw_swatch_types',
			array(
				''      => __( 'Dropdown (default)', 'bright-addons-for-woocommerce' ),
				'color' => __( 'Color', 'bright-addons-for-woocommerce' ),
				'label' => __( 'Label (button)', 'bright-addons-for-woocommerce' ),
			)
		);
	}

	/**
	 * Swatch type of an attribute taxonomy.
	 *
	 * @param string $taxonomy Taxonomy, for example pa_color.
	 * @return string
	 */
	public function type_of( $taxonomy ) {
		$id    = wc_attribute_taxonomy_id_by_name( $taxonomy );
		$map   = (array) get_option( self::TYPES_OPTION, array() );
		$type  = $id && isset( $map[ $id ] ) ? (string) $map[ $id ] : '';
		$types = $this->types();

		return isset( $types[ $type ] ) ? $type : '';
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'swatches_html' ), 20, 2 );
		add_filter( 'bafw_inline_css', array( $this, 'inline_css' ) );
		add_filter( 'bafw_frontend_data', array( $this, 'frontend_data' ) );

		if ( is_admin() ) {
			add_action( 'woocommerce_after_add_attribute_fields', array( $this, 'attribute_field_add' ) );
			add_action( 'woocommerce_after_edit_attribute_fields', array( $this, 'attribute_field_edit' ) );
			add_action( 'woocommerce_attribute_added', array( $this, 'save_attribute_type' ) );
			add_action( 'woocommerce_attribute_updated', array( $this, 'save_attribute_type' ) );
			add_action( 'woocommerce_attribute_deleted', array( $this, 'delete_attribute_type' ) );
			add_action( 'admin_init', array( $this, 'term_hooks' ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Attribute screens                                                   */
	/* ------------------------------------------------------------------ */

	/**
	 * Select markup.
	 *
	 * @param string $current Current type.
	 */
	protected function type_select( $current ) {
		echo '<select name="bafw_swatch_type" id="bafw_swatch_type">';
		foreach ( $this->types() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		wp_nonce_field( 'bafw-swatch-type', 'bafw_swatch_type_nonce' );
	}

	/**
	 * Field on "Add new attribute".
	 */
	public function attribute_field_add() {
		echo '<div class="form-field"><label for="bafw_swatch_type">' . esc_html__( 'Swatch type', 'bright-addons-for-woocommerce' ) . '</label>';
		$this->type_select( '' );
		echo '<p class="description">' . esc_html__( 'How this attribute shows on product pages (Bright Addons Variation Swatches).', 'bright-addons-for-woocommerce' ) . '</p></div>';
	}

	/**
	 * Field on "Edit attribute".
	 */
	public function attribute_field_edit() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which attribute is being edited.
		$id      = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		$map     = (array) get_option( self::TYPES_OPTION, array() );
		$current = isset( $map[ $id ] ) ? $map[ $id ] : '';

		echo '<tr class="form-field"><th scope="row" valign="top"><label for="bafw_swatch_type">' . esc_html__( 'Swatch type', 'bright-addons-for-woocommerce' ) . '</label></th><td>';
		$this->type_select( $current );
		echo '<p class="description">' . esc_html__( 'How this attribute shows on product pages (Bright Addons Variation Swatches).', 'bright-addons-for-woocommerce' ) . '</p></td></tr>';
	}

	/**
	 * Save the type.
	 *
	 * @param int $id Attribute id.
	 */
	public function save_attribute_type( $id ) {
		if ( ! isset( $_POST['bafw_swatch_type'], $_POST['bafw_swatch_type_nonce'] ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bafw_swatch_type_nonce'] ) ), 'bafw-swatch-type' ) ) {
			return;
		}

		$type  = sanitize_key( wp_unslash( $_POST['bafw_swatch_type'] ) );
		$types = $this->types();
		$map   = (array) get_option( self::TYPES_OPTION, array() );

		if ( '' === $type || ! isset( $types[ $type ] ) ) {
			unset( $map[ absint( $id ) ] );
		} else {
			$map[ absint( $id ) ] = $type;
		}

		update_option( self::TYPES_OPTION, $map );
	}

	/**
	 * Forget the type when an attribute is deleted.
	 *
	 * @param int $id Attribute id.
	 */
	public function delete_attribute_type( $id ) {
		$map = (array) get_option( self::TYPES_OPTION, array() );
		unset( $map[ absint( $id ) ] );
		update_option( self::TYPES_OPTION, $map );
	}

	/**
	 * Term screen hooks for every attribute taxonomy.
	 */
	public function term_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( $this, 'term_field_add' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'term_field_edit' ), 10, 2 );
			add_action( 'created_' . $taxonomy, array( $this, 'save_term' ) );
			add_action( 'edited_' . $taxonomy, array( $this, 'save_term' ) );
			add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'term_columns' ) );
			add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'term_column' ), 10, 3 );
		}
	}

	/**
	 * Taxonomy on the current term screen.
	 *
	 * @return string
	 */
	protected function current_taxonomy() {
		// phpcs:ignore WordPress.Security.NonceVerification -- Only reads the screen taxonomy.
		return isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
	}

	/**
	 * Field on "Add new term".
	 *
	 * @param string $taxonomy Taxonomy.
	 */
	/**
	 * Link to the attribute edit screen, where the swatch type is chosen.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	protected function attribute_edit_url( $taxonomy ) {
		$id = wc_attribute_taxonomy_id_by_name( $taxonomy );
		return admin_url( 'edit.php?post_type=product&page=product_attributes&edit=' . absint( $id ) );
	}

	/**
	 * Help shown on value screens when the attribute has no swatch type with its own settings.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $type     Swatch type.
	 * @return string
	 */
	protected function type_help( $taxonomy, $type ) {
		$types = $this->types();
		/* translators: 1: swatch type, for example Dropdown */
		$text = sprintf( __( 'This attribute shows as: %s.', 'bright-addons-for-woocommerce' ), isset( $types[ $type ] ) ? $types[ $type ] : $type );
		$more = isset( $types['image'] ) ? __( 'To give each value a color or an image, set the Swatch type to Color or Image.', 'bright-addons-for-woocommerce' ) : __( 'To give each value a color, set the Swatch type to Color.', 'bright-addons-for-woocommerce' );
		return '<p class="bafw-swatch-help">' . esc_html( $text . ' ' . $more ) . ' <a href="' . esc_url( $this->attribute_edit_url( $taxonomy ) ) . '">' . esc_html__( 'Change the swatch type', 'bright-addons-for-woocommerce' ) . '</a></p>';
	}

	public function term_field_add( $taxonomy ) {
		$type = $this->type_of( $taxonomy );
		wp_nonce_field( 'bafw-term', 'bafw_term_nonce' );
		echo '<div class="form-field bafw-term-swatch"><label for="bafw_color">' . esc_html__( 'Swatch color', 'bright-addons-for-woocommerce' ) . '</label><input type="text" class="bafw-color-field" name="bafw_color" id="bafw_color" value=""><p class="description">' . esc_html__( 'Shown as a round color swatch on the product page. Leave empty to show the name.', 'bright-addons-for-woocommerce' ) . '</p></div>';
		do_action( 'bafw_swatches_term_field_add', $taxonomy, $type );
	}

	/**
	 * Field on "Edit term".
	 *
	 * @param WP_Term $term     Term.
	 * @param string  $taxonomy Taxonomy.
	 */
	public function term_field_edit( $term, $taxonomy ) {
		$type  = $this->type_of( $taxonomy );
		$color = (string) get_term_meta( $term->term_id, 'bafw_color', true );
		wp_nonce_field( 'bafw-term', 'bafw_term_nonce' );
		echo '<tr class="form-field bafw-term-swatch"><th scope="row"><label for="bafw_color">' . esc_html__( 'Swatch color', 'bright-addons-for-woocommerce' ) . '</label></th><td><input type="text" class="bafw-color-field" name="bafw_color" id="bafw_color" value="' . esc_attr( $color ) . '"><p class="description">' . esc_html__( 'Shown as a round color swatch on the product page. Leave empty to show the name.', 'bright-addons-for-woocommerce' ) . '</p></td></tr>';
		do_action( 'bafw_swatches_term_field_edit', $term, $taxonomy, $type );
	}

	/**
	 * Swatch type picked from the values when the attribute has no type set:
	 * values with colors show as color swatches (Pro: values with images as image swatches).
	 *
	 * @param string $type  Type set on the attribute.
	 * @param array  $items Items.
	 * @return string
	 */
	public function auto_type( $type, $items ) {
		if ( '' !== $type ) {
			return $type;
		}
		$auto = '';
		foreach ( $items as $item ) {
			if ( ! empty( $item['color'] ) ) {
				$auto = 'color';
				break;
			}
		}
		/**
		 * Swatch type picked from the values (Pro: image).
		 *
		 * @param string $auto  color or empty.
		 * @param array  $items Items.
		 */
		return (string) apply_filters( 'bafw_swatch_auto_type', $auto, $items );
	}

	/**
	 * Save term color.
	 *
	 * @param int $term_id Term.
	 */
	public function save_term( $term_id ) {
		$nonce_value = isset( $_POST['bafw_term_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bafw_term_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-term' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		if ( isset( $_POST['bafw_color'] ) ) {
			$color = sanitize_hex_color( wp_unslash( $_POST['bafw_color'] ) );
			if ( $color ) {
				update_term_meta( $term_id, 'bafw_color', $color );
			} else {
				delete_term_meta( $term_id, 'bafw_color' );
			}
		}
		do_action( 'bafw_swatches_save_term', $term_id );
	}

	/**
	 * Preview column on the terms list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function term_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$new['bafw_swatch'] = '';
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * Preview column content.
	 *
	 * @param string $content Content.
	 * @param string $column  Column.
	 * @param int    $term_id Term.
	 * @return string
	 */
	public function term_column( $content, $column, $term_id ) {
		if ( 'bafw_swatch' !== $column ) {
			return $content;
		}
		$color = sanitize_hex_color( (string) get_term_meta( $term_id, 'bafw_color', true ) );
		if ( $color ) {
			return '<span class="bafw-term-preview" style="background:' . esc_attr( $color ) . '"></span>';
		}
		return (string) apply_filters( 'bafw_swatches_term_preview', $content, $term_id );
	}

	/* ------------------------------------------------------------------ */
	/* Front end                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Replace the dropdown with swatches (the dropdown stays, hidden, so WooCommerce works as usual).
	 *
	 * @param string $html Dropdown HTML.
	 * @param array  $args Arguments.
	 * @return string
	 */
	public function swatches_html( $html, $args ) {
		if ( ! $this->on( 'single' ) || empty( $args['attribute'] ) || empty( $args['product'] ) || ! $args['product'] instanceof WC_Product ) {
			return $html;
		}

		$product   = $args['product'];
		$attribute = (string) $args['attribute'];

		if ( 'yes' === $product->get_meta( '_bafw_disable_swatches' ) ) {
			return $html;
		}

		$options = isset( $args['options'] ) ? (array) $args['options'] : array();
		if ( empty( $options ) ) {
			$attributes = $product->get_variation_attributes();
			$options    = isset( $attributes[ $attribute ] ) ? (array) $attributes[ $attribute ] : array();
		}
		if ( empty( $options ) ) {
			return $html;
		}

		$is_tax = taxonomy_exists( $attribute );
		$type   = $is_tax ? $this->type_of( $attribute ) : '';
		/**
		 * Swatch type for this product and attribute (Pro: per product settings).
		 *
		 * @param string     $type      color, label, image or empty for dropdown.
		 * @param WC_Product $product   Product.
		 * @param string     $attribute Attribute name.
		 */
		$type = (string) apply_filters( 'bafw_swatch_type_for', $type, $product, $attribute );
		if ( 'dropdown' === $type ) {
			return $html;
		}

		/**
		 * Swatch items: value, name, color, term, image (Pro: per product colors and images).
		 *
		 * @param array      $items     Items.
		 * @param WC_Product $product   Product.
		 * @param string     $attribute Attribute name.
		 */
		$items = (array) apply_filters( 'bafw_swatch_items', $this->items( $product, $attribute, $options, $is_tax ), $product, $attribute );
		if ( ! $items ) {
			return $html;
		}

		$type = $this->auto_type( $type, $items );
		if ( '' === $type ) {
			if ( ! $this->on( 'auto_label' ) ) {
				return $html;
			}
			$type = 'label';
		}

		$name = 'attribute_' . sanitize_title( $attribute );

		$out  = '<div class="bafw-swatches-wrap" data-attribute="' . esc_attr( $name ) . '" data-type="' . esc_attr( $type ) . '">';
		$out .= $html;
		$out .= $this->list_html( $items, $type, wc_attribute_label( $attribute, $product ) );
		$out .= '</div>';

		return $out;
	}

	/**
	 * Items for an attribute: value, name, color, image.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $attribute Attribute.
	 * @param array      $options   Option values.
	 * @param bool       $is_tax    Taxonomy attribute.
	 * @return array
	 */
	public function items( $product, $attribute, $options, $is_tax ) {
		$items = array();

		if ( $is_tax ) {
			$terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );
			foreach ( $terms as $term ) {
				if ( ! in_array( $term->slug, $options, true ) ) {
					continue;
				}
				$items[] = array(
					'value' => $term->slug,
					'name'  => apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
					'color' => sanitize_hex_color( (string) get_term_meta( $term->term_id, 'bafw_color', true ) ),
					'term'  => $term->term_id,
				);
			}
		} else {
			foreach ( $options as $option ) {
				$items[] = array(
					'value' => $option,
					'name'  => apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
					'color' => '',
					'term'  => 0,
				);
			}
		}

		return $items;
	}

	/**
	 * Swatch list markup.
	 *
	 * @param array  $items Items.
	 * @param string $type  Type.
	 * @param string $label Attribute label.
	 * @return string
	 */
	public function list_html( $items, $type, $label ) {
		$out = '<ul class="bafw-swatches bafw-swatches--' . esc_attr( $type ) . '" role="group" aria-label="' . esc_attr( $label ) . '">';

		foreach ( $items as $item ) {
			$inner = '';
			$style = '';
			$class = 'bafw-swatch bafw-swatch--' . $type;

			if ( 'color' === $type ) {
				if ( $item['color'] ) {
					$style = ' style="--bafw-swatch-color:' . esc_attr( $item['color'] ) . '"';
					$inner = '<span class="bafw-swatch__fill" aria-hidden="true"></span>';
				} else {
					$class .= ' bafw-swatch--nocolor';
					$inner  = '<span class="bafw-swatch__text">' . esc_html( $item['name'] ) . '</span>';
				}
			} elseif ( 'label' === $type ) {
				$inner = '<span class="bafw-swatch__text">' . esc_html( $item['name'] ) . '</span>';
			} else {
				/**
				 * Inner markup for other swatch types (Pro: image).
				 *
				 * @param string $inner Escaped HTML.
				 * @param array  $item  Item.
				 * @param string $type  Type.
				 */
				$inner = (string) apply_filters( 'bafw_swatch_inner', '<span class="bafw-swatch__text">' . esc_html( $item['name'] ) . '</span>', $item, $type );
			}

			$out .= '<li><button type="button" class="' . esc_attr( $class ) . '" data-value="' . esc_attr( $item['value'] ) . '" data-name="' . esc_attr( $item['name'] ) . '" aria-pressed="false" title="' . esc_attr( $item['name'] ) . '"' . $style . '>' . $inner;
			if ( 'label' !== $type ) {
				$out .= '<span class="screen-reader-text">' . esc_html( $item['name'] ) . '</span>';
			}
			$out .= '</button></li>';
		}

		$out .= '</ul>';

		return $out;
	}

	/**
	 * Script data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function frontend_data( $data ) {
		$data['swatches'] = array(
			'showSelected' => $this->on( 'show_selected' ),
		);
		return $data;
	}

	/**
	 * Size and colors.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function inline_css( $css ) {
		$size   = max( 20, min( 80, absint( $this->get( 'size' ) ) ) );
		$active = sanitize_hex_color( $this->get( 'active_color' ) );
		$css   .= ':root{--bafw-swatch-size:' . $size . 'px;' . ( $active ? '--bafw-swatch-active:' . $active . ';' : '' ) . '}';
		return $css;
	}

	/**
	 * Product types these fields apply to.
	 *
	 * @return string
	 */
	public function product_types() {
		return 'show_if_variable';
	}

	/**
	 * Fields in the product data tab.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'            => '_bafw_disable_swatches',
				'wrapper_class' => 'show_if_variable',
				'label'       => __( 'Use dropdowns', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Show the normal dropdowns instead of swatches for this product', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_disable_swatches' ) ? 'yes' : 'no',
			)
		);
		/**
		 * More swatch fields on the product (Pro: colors and images per product).
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'bafw_swatches_product_fields', $product );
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
		$product->update_meta_data( '_bafw_disable_swatches', isset( $_POST['_bafw_disable_swatches'] ) ? 'yes' : 'no' );
		/**
		 * Save more swatch fields (Pro).
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'bafw_swatches_save_product', $product );
	}
}
