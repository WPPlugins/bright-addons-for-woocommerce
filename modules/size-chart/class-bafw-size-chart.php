<?php
/**
 * Size Chart module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Size guides that open in a popup on product pages.
 */
class BAFW_Size_Chart extends BAFW_Module {

	const CPT = 'bafw_size_chart';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'size_chart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Size Chart', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Size guides for categories or single products, opened from a "Size guide" link on the product page.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'ruler';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Show the chart as a product tab too', 'bright-addons-for-woocommerce' ),
			__( 'Button style and position', 'bright-addons-for-woocommerce' ),
			__( '"How to measure" image above the chart', 'bright-addons-for-woocommerce' ),
			__( '"How to Measure" tab with your text and image', 'bright-addons-for-woocommerce' ),
			__( 'Table header and highlight colors, button styles, icon library', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Link text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'link' ),
				'type'    => 'text',
				'default' => __( 'Size guide', 'bright-addons-for-woocommerce' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CPT ) ) . '">' . esc_html__( 'Manage size charts', 'bright-addons-for-woocommerce' ) . '</a></p>';
					echo '<p>' . esc_html__( 'Create a chart (add a Table block with your sizes), choose its categories, and it shows on those products. Pick a different chart for one product in Product data > Bright Addons.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Charts stay editable while the module is off.
	 */
	public function always() {
		if ( ! post_type_exists( self::CPT ) ) {
			register_post_type(
				self::CPT,
				array(
					'labels'          => array(
						'name'          => __( 'Size charts', 'bright-addons-for-woocommerce' ),
						'singular_name' => __( 'Size chart', 'bright-addons-for-woocommerce' ),
						'add_new_item'  => __( 'Add size chart', 'bright-addons-for-woocommerce' ),
						'edit_item'     => __( 'Edit size chart', 'bright-addons-for-woocommerce' ),
						'menu_name'     => __( 'Size charts', 'bright-addons-for-woocommerce' ),
					),
					'public'          => false,
					'show_ui'         => true,
					'show_in_menu'    => bafw_module_enabled( 'size_chart' ) ? 'edit.php?post_type=product' : false,
					'show_in_rest'    => true,
					'supports'        => array( 'title', 'editor', 'thumbnail' ),
					'capability_type' => 'product',
					'map_meta_cap'    => true,
				)
			);
		}
		add_action( 'add_meta_boxes_' . self::CPT, array( $this, 'meta_box' ) );
		add_action( 'save_post_' . self::CPT, array( $this, 'save_chart' ) );
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'link' ), 29 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_link' ), 5 );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_link' ), 5 );
		add_action( 'wp_footer', array( $this, 'chart_template' ) );
		add_shortcode( 'bafw_size_chart', array( $this, 'shortcode' ) );
	}

	/**
	 * Chart for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return WP_Post|null
	 */
	public function chart_for( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		$choice = (string) $product->get_meta( '_bafw_size_chart' );
		if ( 'none' === $choice ) {
			return null;
		}
		if ( absint( $choice ) ) {
			$post = get_post( absint( $choice ) );
			return $post && self::CPT === $post->post_type && 'publish' === $post->post_status ? $post : null;
		}
		$cats = bafw_product_cat_ids( $product );
		if ( ! $cats ) {
			return null;
		}
		$charts = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'menu_order date',
			)
		);
		foreach ( $charts as $chart ) {
			$chart_cats = array_map( 'absint', (array) get_post_meta( $chart->ID, '_bafw_cats', true ) );
			if ( array_intersect( $chart_cats, $cats ) ) {
				return $chart;
			}
		}
		return null;
	}

	/**
	 * Chart content.
	 *
	 * @param WP_Post $chart Chart.
	 * @return string
	 */
	public function chart_html( $chart ) {
		/**
		 * Above the chart (Pro: measuring image).
		 *
		 * @param string  $html  HTML.
		 * @param WP_Post $chart Chart.
		 */
		$top   = wp_kses_post( (string) apply_filters( 'bafw_size_chart_top', '', $chart ) );
		$table = '<div class="bafw-size-chart__content">' . wp_kses_post( apply_filters( 'the_content', $chart->post_content ) ) . '</div>'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
		/**
		 * More tabs next to the chart (Pro: How to measure).
		 *
		 * @param array   $tabs  label => escaped HTML.
		 * @param WP_Post $chart Chart.
		 */
		$tabs = (array) apply_filters( 'bafw_size_chart_tabs', array(), $chart );
		$out  = '<div class="bafw-size-chart"><div class="bafw-size-chart__head">' . wp_kses( bafw_icon( 'ruler' ), bafw_svg_kses() ) . '<h2 class="bafw-size-chart__title">' . esc_html( get_the_title( $chart ) ) . '</h2></div>';
		if ( ! $tabs ) {
			return $out . $top . $table . '</div>';
		}
		$out .= '<div class="bafw-size-tabs" role="tablist">';
		$out .= '<button type="button" class="bafw-size-tab is-active" role="tab" aria-selected="true" data-tab="0">' . esc_html__( 'Size Chart', 'bright-addons-for-woocommerce' ) . '</button>';
		$i    = 0;
		foreach ( array_keys( $tabs ) as $label ) {
			++$i;
			$out .= '<button type="button" class="bafw-size-tab" role="tab" aria-selected="false" data-tab="' . esc_attr( (string) $i ) . '">' . esc_html( $label ) . '</button>';
		}
		$out .= '</div><div class="bafw-size-pane is-active" data-pane="0">' . $top . $table . '</div>';
		$i    = 0;
		foreach ( $tabs as $html ) {
			++$i;
			$out .= '<div class="bafw-size-pane" data-pane="' . esc_attr( (string) $i ) . '" hidden>' . wp_kses_post( (string) $html ) . '</div>';
		}
		return $out . '</div>';
	}

	/**
	 * Link markup.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function link_html( $product ) {
		$chart = $this->chart_for( $product );
		if ( ! $chart ) {
			return '';
		}
		$this->enqueue( array( 'title' => $this->get( 'link' ) ), 'bafwSizeChart' );
		/**
		 * Link classes (Pro: button style).
		 *
		 * @param string $classes Classes.
		 */
		$classes = (string) apply_filters( 'bafw_size_chart_link_class', 'bafw-size-link is-button' );
		/**
		 * Link icon (Pro: icon choice, 'none' for no icon).
		 *
		 * @param string $icon Icon name.
		 */
		$icon = (string) apply_filters( 'bafw_size_chart_icon', 'ruler' );
		return '<p class="bafw-size-link-wrap"><button type="button" class="' . esc_attr( $classes ) . '" data-chart="' . esc_attr( (string) $chart->ID ) . '" aria-haspopup="dialog">' . ( 'none' === $icon ? '' : wp_kses( bafw_icon( $icon ), bafw_svg_kses() ) ) . '<span>' . esc_html( $this->get( 'link' ) ) . '</span></button></p>';
	}

	/**
	 * Classic product page.
	 */
	public function link() {
		global $product;
		if ( ! wp_is_block_theme() ) {
			echo wp_kses( $this->link_html( $product ), bafw_ui_kses() );
		}
	}

	/**
	 * Block product page.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_link( $content ) {
		if ( ! is_product() || ! BAFW_Buttons::once( 'size_link', get_queried_object_id() ) ) {
			return $content;
		}
		return wp_kses( $this->link_html( wc_get_product( get_queried_object_id() ) ), bafw_ui_kses() ) . $content;
	}

	/**
	 * Chart in the page, copied into the popup.
	 */
	public function chart_template() {
		if ( ! is_product() ) {
			return;
		}
		$chart = $this->chart_for( wc_get_product( get_queried_object_id() ) );
		if ( $chart ) {
			echo wp_kses( '<template id="bafw-size-chart-' . esc_attr( (string) $chart->ID ) . '">' . $this->chart_html( $chart ) . '</template>', bafw_ui_kses() );
		}
	}

	/**
	 * [bafw_size_chart id="12"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'id' => 0 ), $atts, 'bafw_size_chart' );
		$chart = get_post( absint( $atts['id'] ) );
		if ( ! $chart || self::CPT !== $chart->post_type || 'publish' !== $chart->post_status ) {
			return '';
		}
		$this->enqueue();
		return wp_kses( $this->chart_html( $chart ), bafw_ui_kses() );
	}

	/**
	 * Categories box.
	 *
	 * @param WP_Post $post Chart.
	 */
	public function meta_box( $post ) {
		add_meta_box(
			'bafw-size-chart-cats',
			__( 'Show for categories', 'bright-addons-for-woocommerce' ),
			function ( $post ) {
				$saved = array_map( 'absint', (array) get_post_meta( $post->ID, '_bafw_cats', true ) );
				wp_nonce_field( 'bafw-size-chart', 'bafw_size_chart_nonce' );
				echo '<div style="max-height:260px;overflow:auto">';
				foreach ( bafw_category_options() as $id => $name ) {
					echo '<label style="display:block;margin:4px 0"><input type="checkbox" name="bafw_cats[]" value="' . esc_attr( (string) $id ) . '"' . checked( in_array( (int) $id, $saved, true ), true, false ) . '> ' . esc_html( $name ) . '</label>';
				}
				echo '</div>';
			},
			self::CPT,
			'side'
		);
	}

	/**
	 * Save categories.
	 *
	 * @param int $post_id Chart.
	 */
	public function save_chart( $post_id ) {
		$nonce_value = isset( $_POST['bafw_size_chart_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bafw_size_chart_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-size-chart' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$cats = isset( $_POST['bafw_cats'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['bafw_cats'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint.
		update_post_meta( $post_id, '_bafw_cats', array_values( array_filter( $cats ) ) );
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		$options = array(
			''     => __( 'From its category', 'bright-addons-for-woocommerce' ),
			'none' => __( 'No size chart', 'bright-addons-for-woocommerce' ),
		);
		foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'posts_per_page' => 100 ) ) as $chart ) {
			$options[ (string) $chart->ID ] = $chart->post_title;
		}
		woocommerce_wp_select(
			array(
				'id'      => '_bafw_size_chart',
				'label'   => __( 'Size chart', 'bright-addons-for-woocommerce' ),
				'options' => $options,
				'value'   => (string) $product->get_meta( '_bafw_size_chart' ),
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
		$value = isset( $_POST['_bafw_size_chart'] ) ? sanitize_text_field( wp_unslash( $_POST['_bafw_size_chart'] ) ) : '';
		$product->update_meta_data( '_bafw_size_chart', 'none' === $value ? 'none' : ( absint( $value ) ? (string) absint( $value ) : '' ) );
	}
}
