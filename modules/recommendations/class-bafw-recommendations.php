<?php
/**
 * Product Recommendations module (Frequently Bought Together).
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Frequently bought together" box with one Add to cart for all.
 */
class BAFW_Recommendations extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'recommendations';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Recommendations', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( '"Frequently bought together" on product pages: shoppers tick the extras and add them all with one click.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'sparkle';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Automatic picks from your real orders', 'bright-addons-for-woocommerce' ),
			__( 'Bundle discount when all are bought together', 'bright-addons-for-woocommerce' ),
			__( '"You may also like" on the cart page', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Heading', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'heading' ),
				'type'    => 'text',
				'default' => __( 'Frequently bought together', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'             => __( 'Number of products', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'limit' ),
				'type'              => 'number',
				'default'           => '4',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1', 'max' => '12' ),
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button' ),
				'type'    => 'text',
				'default' => __( 'Add selected to cart', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'When none are chosen', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Use the product\'s Upsells (Linked Products) when no products are chosen here', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'use_upsells' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Choose the products for each product in Product data > Bright Addons. Products with options (variable products) link to their page instead of a checkbox.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'print_box' ), 8 );
		add_filter( 'render_block_woocommerce/product-details', array( $this, 'block_box' ), 10, 3 );
		add_action( 'wc_ajax_bafw_fbt_add', array( $this, 'ajax_add' ) );
		add_shortcode( 'bafw_frequently_bought', array( $this, 'shortcode' ) );
	}

	/**
	 * Recommended products for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return WC_Product[]
	 */
	public function products_for( $product ) {
		$ids = $product->get_meta( '_bafw_fbt' );
		$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
		if ( ! $ids && $this->on( 'use_upsells' ) ) {
			$ids = array_map( 'absint', $product->get_upsell_ids() );
		}
		/**
		 * Recommended product ids (Pro adds picks from orders).
		 *
		 * @param int[]      $ids     Product ids.
		 * @param WC_Product $product Product.
		 */
		$ids = (array) apply_filters( 'bafw_recommendation_ids', $ids, $product );
		$out = array();
		/**
		 * Most products shown (Pro: your own number).
		 *
		 * @param int $limit Limit.
		 */
		$limit = max( 1, min( 12, (int) apply_filters( 'bafw_recommendation_limit', absint( $this->get( 'limit' ) ) ) ) );
		foreach ( array_slice( array_unique( array_map( 'absint', $ids ) ), 0, $limit ) as $id ) {
			$p = wc_get_product( $id );
			if ( bafw_product_is_public( $p ) && $p->get_id() !== $product->get_id() && $p->is_in_stock() ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/**
	 * Box markup.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function box( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$extras = $this->products_for( $product );
		if ( ! $extras ) {
			return '';
		}
		$this->enqueue(
			array(
				'endpoint' => bafw_ajax_url( 'fbt_add' ),
				'nonce'    => wp_create_nonce( 'bafw-fbt' ),
				'cartUrl'  => wc_get_cart_url(),
				'i18n'     => array(
					'added' => __( 'Added to your cart.', 'bright-addons-for-woocommerce' ),
					'cart'  => __( 'View cart', 'bright-addons-for-woocommerce' ),
					'none'  => __( 'Choose at least one product.', 'bright-addons-for-woocommerce' ),
				),
				'format'   => array(
					'symbol'    => html_entity_decode( get_woocommerce_currency_symbol() ),
					'decimals'  => wc_get_price_decimals(),
					'decimal'   => wc_get_price_decimal_separator(),
					'thousand'  => wc_get_price_thousand_separator(),
					'format'    => html_entity_decode( get_woocommerce_price_format() ),
				),
			),
			'bafwFbt'
		);

		/**
		 * Display (Pro: grid layout and columns).
		 *
		 * @param array      $view    layout (box or grid), columns, columns_tablet, columns_mobile.
		 * @param WC_Product $product Product.
		 */
		$view = (array) apply_filters(
			'bafw_fbt_view',
			array(
				'layout'         => 'box',
				'columns'        => 4,
				'columns_tablet' => 2,
				'columns_mobile' => 1,
			),
			$product
		);
		if ( 'grid' === $view['layout'] ) {
			return $this->grid( $product, $extras, $view );
		}

		$all   = array_merge( array( $product ), $extras );
		$items = '';
		foreach ( $all as $i => $p ) {
			$simple = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->supports( 'ajax_add_to_cart' );
			$price  = (float) wc_get_price_to_display( $p );
			$items .= $i ? '<span class="bafw-fbt__plus" aria-hidden="true">+</span>' : '';
			$items .= '<div class="bafw-fbt__card' . ( $simple ? '' : ' is-disabled' ) . '">';
			$items .= $simple ? '<label class="bafw-fbt__pick"><input type="checkbox" class="bafw-fbt__check" value="' . esc_attr( (string) $p->get_id() ) . '" data-price="' . esc_attr( (string) $price ) . '" checked><span class="screen-reader-text">' . esc_html( $p->get_name() ) . '</span></label>' : '';
			$items .= '<a class="bafw-fbt__thumb" href="' . esc_url( $p->get_permalink() ) . '">' . wp_kses_post( $p->get_image( 'woocommerce_thumbnail' ) ) . '</a>';
			$items .= '<span class="bafw-fbt__name">' . ( 0 === $i ? '<small>' . esc_html__( 'This item', 'bright-addons-for-woocommerce' ) . '</small>' : '' ) . '<a href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a></span>';
			$items .= '<span class="bafw-fbt__price">' . wp_kses_post( $p->get_price_html() ) . '</span>';
			$items .= $simple ? '' : '<a class="bafw-fbt__options" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'Choose options', 'bright-addons-for-woocommerce' ) . '</a>';
			$items .= '</div>';
		}

		/**
		 * Note under the total (Pro: bundle discount).
		 *
		 * @param string     $note    HTML.
		 * @param WC_Product $product Product.
		 */
		$note = (string) apply_filters( 'bafw_fbt_note', '', $product );

		$out  = '<section class="bafw-fbt" data-product="' . esc_attr( (string) $product->get_id() ) . '">';
		$out .= '<h2 class="bafw-fbt__title">' . esc_html( $this->get( 'heading' ) ) . '</h2>';
		$out .= '<div class="bafw-fbt__body"><div class="bafw-fbt__items">' . $items . '</div>';
		$out .= '<div class="bafw-fbt__side"><p class="bafw-fbt__total"><span>' . esc_html__( 'Total', 'bright-addons-for-woocommerce' ) . '</span> <strong class="bafw-fbt__sum"></strong></p>' . $note;
		$out .= '<button type="button" class="button alt bafw-fbt__add' . ( wp_is_block_theme() ? ' wp-element-button' : '' ) . '"><span class="bafw-fbt__add-icon" aria-hidden="true">' . wp_kses( bafw_icon( 'cart' ), bafw_svg_kses() ) . '</span>' . esc_html( $this->get( 'button' ) ) . '</button></div></div></section>';
		return $out;
	}

	/**
	 * "You may also like" grid: product cards with their own Add to cart (Pro layout).
	 *
	 * @param WC_Product   $product Product.
	 * @param WC_Product[] $extras  Products.
	 * @param array        $view    View.
	 * @return string
	 */
	protected function grid( $product, $extras, $view ) {
		wp_enqueue_script( 'wc-add-to-cart' );
		$cols  = max( 1, min( 6, (int) $view['columns'] ) );
		$tab   = max( 1, min( 4, (int) $view['columns_tablet'] ) );
		$mob   = max( 1, min( 3, (int) $view['columns_mobile'] ) );
		$out   = '<section class="bafw-fbt bafw-fbt--grid" style="' . esc_attr( '--bafw-cols:' . $cols . ';--bafw-cols-t:' . $tab . ';--bafw-cols-m:' . $mob ) . '">';
		$out  .= '<h2 class="bafw-fbt__title">' . esc_html( $this->get( 'heading' ) ) . '</h2><div class="bafw-fbt__grid">';
		foreach ( $extras as $p ) {
			$ajax  = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() && $p->supports( 'ajax_add_to_cart' );
			$out  .= '<div class="bafw-fbt__gcard"><a class="bafw-fbt__gimg" href="' . esc_url( $p->get_permalink() ) . '">' . wp_kses_post( $p->get_image( 'woocommerce_thumbnail' ) ) . '</a>';
			$out  .= '<a class="bafw-fbt__gname" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a><span class="bafw-fbt__gprice">' . wp_kses_post( $p->get_price_html() ) . '</span>';
			$out  .= '<a href="' . esc_url( $p->add_to_cart_url() ) . '" class="button bafw-fbt__gadd' . ( $ajax ? ' add_to_cart_button ajax_add_to_cart' : '' ) . '" data-product_id="' . esc_attr( (string) $p->get_id() ) . '" data-quantity="1" rel="nofollow"><span class="bafw-fbt__add-icon" aria-hidden="true">' . wp_kses( bafw_icon( 'cart' ), bafw_svg_kses() ) . '</span>' . esc_html( $p->add_to_cart_text() ) . '</a></div>';
		}
		return $out . '</div></section>';
	}

	/**
	 * Where the box shows (Pro: in the summary).
	 *
	 * @return string
	 */
	public function position() {
		return (string) apply_filters( 'bafw_fbt_position', 'tabs' );
	}

	/**
	 * Classic themes.
	 */
	public function print_box() {
		global $product;
		if ( wp_is_block_theme() || 'tabs' !== $this->position() ) {
			return;
		}
		echo wp_kses( $this->box( $product ), bafw_ui_kses() );
	}

	/**
	 * Block themes: above the product tabs.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_box( $content ) {
		if ( 'tabs' !== $this->position() || ! is_product() || ! BAFW_Buttons::once( 'fbt', get_queried_object_id() ) ) {
			return $content;
		}
		return wp_kses( $this->box( wc_get_product( get_queried_object_id() ) ), bafw_ui_kses() ) . $content;
	}

	/**
	 * [bafw_frequently_bought id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'bafw_frequently_bought' );
		$product = absint( $atts['id'] ) ? wc_get_product( absint( $atts['id'] ) ) : null;
		if ( ! $product ) {
			global $product;
		}
		return $product instanceof WC_Product ? wp_kses( $this->box( $product ), bafw_ui_kses() ) : '';
	}

	/**
	 * Add the chosen products.
	 */
	public function ajax_add() {
		check_ajax_referer( 'bafw-fbt', 'nonce' );
		$raw   = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$ids   = array_slice( array_filter( array_map( 'absint', explode( ',', $raw ) ) ), 0, 6 );
		$added = 0;
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! bafw_product_is_public( $product ) || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->supports( 'ajax_add_to_cart' ) ) {
				continue;
			}
			// Same quantity as the shop page button (Min / Max can raise it).
			$args = apply_filters( 'woocommerce_loop_add_to_cart_args', array( 'quantity' => 1 ), $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
			$qty  = max( 1, isset( $args['quantity'] ) ? absint( $args['quantity'] ) : 1 );
			if ( apply_filters( 'woocommerce_add_to_cart_validation', true, $id, $qty ) && WC()->cart->add_to_cart( $id, $qty ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
				++$added;
			}
		}
		if ( ! $added ) {
			$errors = array();
			foreach ( wc_get_notices( 'error' ) as $notice ) {
				$errors[] = wp_strip_all_tags( $notice['notice'] );
			}
			wc_clear_notices();
			wp_send_json_error( array( 'message' => $errors ? implode( ' ', $errors ) : __( 'Could not add these products.', 'bright-addons-for-woocommerce' ) ), 400 );
		}
		wc_clear_notices();
		WC_AJAX::get_refreshed_fragments();
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		$ids = $product->get_meta( '_bafw_fbt' );
		BAFW_Fields::product_search( '_bafw_fbt', __( 'Frequently bought together', 'bright-addons-for-woocommerce' ), is_array( $ids ) ? $ids : array(), __( 'Up to 4 products shown with this one. Empty = Upsells.', 'bright-addons-for-woocommerce' ) );
	}

	/**
	 * Save product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save_product( $product ) {
		$product->update_meta_data( '_bafw_fbt', array_slice( BAFW_Fields::posted_ids( '_bafw_fbt' ), 0, 4 ) );
	}
}
