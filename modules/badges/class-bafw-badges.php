<?php
/**
 * Product Badges module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sale, New, Sold out and custom badges on product images.
 */
class BAFW_Badges extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'badges';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Badges', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Sale percentage, New, Sold out and your own badges on product images.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'tag';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Badge designs and positions', 'bright-addons-for-woocommerce' ),
			__( 'Featured, Best seller and Low stock badges', 'bright-addons-for-woocommerce' ),
			__( 'Custom badge colors and start / end dates per product', 'bright-addons-for-woocommerce' ),
			__( 'Corner ribbon, pill and more shapes', 'bright-addons-for-woocommerce' ),
			__( 'Gradient, soft and outlined fills', 'bright-addons-for-woocommerce' ),
			__( 'Pick any icon for each badge, or upload your own', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Sale badge', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'sale' ),
				'type'    => 'select',
				'default' => 'percent',
				'options' => array(
					'percent' => __( 'Discount percentage, for example -20%', 'bright-addons-for-woocommerce' ),
					'text'    => __( 'Text', 'bright-addons-for-woocommerce' ),
					'off'     => __( 'Off', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Sale text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'sale_text' ),
				'type'    => 'text',
				'default' => __( 'Sale', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Sale badge color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'sale_bg' ),
				'type'    => 'color',
				'default' => '#ff4d8d',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'New badge', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show a badge on recently added products', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'new' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'             => __( 'New for (days)', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'new_days' ),
				'type'              => 'number',
				'default'           => '14',
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '365',
					'step' => '1',
				),
			),
			array(
				'title'   => __( 'New text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'new_text' ),
				'type'    => 'text',
				'default' => __( 'New', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'New badge color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'new_bg' ),
				'type'    => 'color',
				'default' => '#6a4dff',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Sold out badge', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show a badge on products that are out of stock', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'stock' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Sold out text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'stock_text' ),
				'type'    => 'text',
				'default' => __( 'Sold out', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Sold out badge color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'stock_bg' ),
				'type'    => 'color',
				'default' => '#14122b',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Custom badge color', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'For the custom badge text you set on a product (Product data > Bright Addons).', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'custom_bg' ),
				'type'    => 'color',
				'default' => '#ffb400',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Text color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'text_color' ),
				'type'    => 'color',
				'default' => '#ffffff',
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Product page', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show badges on the product page image too', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'single' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'init', array( $this, 'replace_sale_flash' ) );
		add_filter( 'woocommerce_sale_flash', array( $this, 'sale_flash_filter' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-sale-badge', array( $this, 'block_badge' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'block_gallery' ), 10, 3 );
		add_filter( 'bafw_inline_css', array( $this, 'inline_css' ) );
	}

	/**
	 * Use our badges in place of WooCommerce's "Sale!" flash.
	 */
	public function replace_sale_flash() {
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'print_loop' ), 10 );

		if ( $this->on( 'single' ) ) {
			remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
			add_action( 'woocommerce_before_single_product_summary', array( $this, 'print_single' ), 10 );
		}
	}

	/**
	 * Badges for a product.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $context loop or single.
	 * @return array List of [ key, text, class ].
	 */
	public function badges( $product, $context = 'loop' ) {
		$badges = array();

		if ( ! $product instanceof WC_Product ) {
			return $badges;
		}

		$custom = trim( (string) $product->get_meta( '_bafw_badge_text' ) );
		if ( '' !== $custom ) {
			$badges['custom'] = array(
				'text'  => $custom,
				'class' => 'bafw-badge--custom',
			);
		}

		$sale = $this->get( 'sale' );
		if ( 'off' !== $sale && $product->is_on_sale() ) {
			$percent = 'percent' === $sale ? $this->percent( $product ) : 0;
			$badges['sale'] = array(
				/* translators: %d: discount percentage */
				'text'  => $percent ? sprintf( __( '-%d%%', 'bright-addons-for-woocommerce' ), $percent ) : $this->get( 'sale_text' ),
				'class' => 'bafw-badge--sale',
			);
		}

		if ( $this->on( 'new' ) ) {
			$created = $product->get_date_created();
			$days    = max( 1, absint( $this->get( 'new_days' ) ) );
			if ( $created && $created->getTimestamp() > time() - $days * DAY_IN_SECONDS ) {
				$badges['new'] = array(
					'text'  => $this->get( 'new_text' ),
					'class' => 'bafw-badge--new',
					'icon'  => 'sparkle',
				);
			}
		}

		if ( $this->on( 'stock' ) && ! $product->is_in_stock() ) {
			$badges['stock'] = array(
				'text'  => $this->get( 'stock_text' ),
				'class' => 'bafw-badge--stock',
			);
		}

		/**
		 * Badges for a product.
		 *
		 * @param array      $badges  key => [ text, class, style ].
		 * @param WC_Product $product Product.
		 * @param string     $context loop or single.
		 */
		return (array) apply_filters( 'bafw_badges', $badges, $product, $context );
	}

	/**
	 * Biggest discount in percent.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public function percent( $product ) {
		$max = 0;

		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices( true );
			foreach ( $prices['regular_price'] as $id => $regular ) {
				$price = isset( $prices['sale_price'][ $id ] ) ? (float) $prices['sale_price'][ $id ] : 0;
				if ( (float) $regular > 0 && $price > 0 && $price < (float) $regular ) {
					$max = max( $max, (int) round( 100 - $price / (float) $regular * 100 ) );
				}
			}
		} elseif ( $product->is_type( 'simple' ) || $product->is_type( 'external' ) ) {
			$regular = (float) $product->get_regular_price();
			$price   = (float) $product->get_sale_price();
			if ( $regular > 0 && $price > 0 && $price < $regular ) {
				$max = (int) round( 100 - $price / $regular * 100 );
			}
		}

		return $max;
	}

	/**
	 * Badge markup.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $context Context.
	 * @return string
	 */
	public function html( $product, $context = 'loop' ) {
		$badges = $this->badges( $product, $context );
		if ( ! $badges ) {
			return '';
		}

		/**
		 * Wrapper classes (Pro adds design and position).
		 *
		 * @param array $classes Classes.
		 */
		$classes = apply_filters( 'bafw_badges_classes', array( 'bafw-badges', 'bafw-badges--' . $context ) );

		$out = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		foreach ( $badges as $key => $badge ) {
			$style = isset( $badge['style'] ) ? ' style="' . esc_attr( $badge['style'] ) . '"' : '';
			$icon  = ! empty( $badge['icon'] ) ? wp_kses( bafw_icon( (string) $badge['icon'] ), bafw_svg_kses() ) : '';
			$out  .= '<span class="' . esc_attr( 'bafw-badge ' . $badge['class'] . ( $icon ? ' has-icon' : '' ) ) . '"' . $style . '>' . $icon . esc_html( $badge['text'] ) . '</span>';
		}
		$out .= '</div>';

		return $out;
	}

	/**
	 * Print in shop loops.
	 */
	public function print_loop() {
		global $product;
		if ( ! $product instanceof WC_Product || ! bafw_grid_on( 'badges', $product ) || ! BAFW_Buttons::once( 'badges', $product->get_id() ) ) {
			return;
		}
		echo wp_kses( $this->html( $product, 'loop' ), bafw_ui_kses() );
	}

	/**
	 * Print on product pages.
	 */
	public function print_single() {
		global $product;
		// Block themes: the Product Image Gallery block shows the badges instead (see block_gallery()).
		if ( wp_is_block_theme() || ! $product instanceof WC_Product || ! BAFW_Buttons::once( 'badges_single', $product->get_id() ) ) {
			return;
		}
		echo wp_kses( $this->html( $product, 'single' ), bafw_ui_kses() );
	}

	/**
	 * Other code that prints WooCommerce's sale flash (page builders) gets our badges.
	 *
	 * @param string     $html    Sale flash.
	 * @param WP_Post    $post    Post.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function sale_flash_filter( $html, $post, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $html;
		}
		if ( is_product() && get_queried_object_id() === $product->get_id() ) {
			return BAFW_Buttons::once( 'badges_single', $product->get_id() ) && $this->on( 'single' ) ? $this->html( $product, 'single' ) : '';
		}
		return $this->html( $product, 'loop' );
	}

	/**
	 * Block themes: badges on the main product image.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block_gallery( $content, $block, $instance = null ) {
		if ( ! $this->on( 'single' ) || ! is_product() ) {
			return $content;
		}
		$id = get_queried_object_id();
		if ( ! $id || ! BAFW_Buttons::once( 'badges_single', $id ) ) {
			return $content;
		}
		$html = wp_kses( $this->html( wc_get_product( $id ), 'single' ), bafw_ui_kses() );
		$pos  = strpos( $content, '>' );
		if ( ! $html || false === $pos ) {
			return $content;
		}
		return substr( $content, 0, $pos + 1 ) . $html . substr( $content, $pos + 1 );
	}

	/**
	 * Block themes: the Product Sale Badge block shows our badges.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block_badge( $content, $block, $instance = null ) {
		$post_id = ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) ? absint( $instance->context['postId'] ) : 0;
		if ( ! $post_id ) {
			return $content;
		}
		if ( ! bafw_grid_on( 'badges', $post_id ) ) {
			return $content;
		}
		if ( ! BAFW_Buttons::once( 'badges', $post_id ) ) {
			return '';
		}
		$html = $this->html( wc_get_product( $post_id ), 'loop' );
		return $html ? '<div class="bafw-badges-block">' . wp_kses( $html, bafw_ui_kses() ) . '</div>' : '';
	}

	/**
	 * Colors.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function inline_css( $css ) {
		$vars = array(
			'--bafw-badge-sale'   => $this->get( 'sale_bg' ),
			'--bafw-badge-new'    => $this->get( 'new_bg' ),
			'--bafw-badge-stock'  => $this->get( 'stock_bg' ),
			'--bafw-badge-custom' => $this->get( 'custom_bg' ),
			'--bafw-badge-text'   => $this->get( 'text_color' ),
		);
		$out  = '';
		foreach ( $vars as $var => $value ) {
			$color = sanitize_hex_color( $value );
			if ( $color ) {
				$out .= $var . ':' . $color . ';';
			}
		}
		return $out ? $css . ':root{' . $out . '}' : $css;
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_text_input(
			array(
				'id'          => '_bafw_badge_text',
				'label'       => __( 'Custom badge', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Short text shown as a badge on this product, for example "Hot" or "Eco". Leave empty for none.', 'bright-addons-for-woocommerce' ),
				'desc_tip'    => true,
				'value'       => (string) $product->get_meta( '_bafw_badge_text' ),
				'custom_attributes' => array( 'maxlength' => '30' ),
			)
		);
		do_action( 'bafw_badges_product_fields', $product );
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
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$text = isset( $_POST['_bafw_badge_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_bafw_badge_text'] ) ) : '';
		// phpcs:enable
		$product->update_meta_data( '_bafw_badge_text', mb_substr( $text, 0, 30 ) );
		do_action( 'bafw_badges_save_product', $product );
	}
}
