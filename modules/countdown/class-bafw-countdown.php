<?php
/**
 * Sales Countdown module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Countdown to the end of a scheduled sale.
 */
class BAFW_Countdown extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'countdown';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Sales Countdown', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( '"Sale ends in 2d 05:12:10" on product pages, from the sale dates you already set in WooCommerce.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'clock';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Countdown on shop pages too', 'bright-addons-for-woocommerce' ),
			__( 'Stock progress bar ("Hurry, 70% sold")', 'bright-addons-for-woocommerce' ),
			__( 'Your own end date per product, without a sale', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'text' ),
				'type'    => 'text',
				'default' => __( 'Sale ends in', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'             => __( 'Show when less than (days) left', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'days' ),
				'type'              => 'number',
				'default'           => '7',
				'css'               => 'width:6em;',
				'custom_attributes' => array( 'min' => '1', 'max' => '365' ),
			),
			array(
				'title'   => __( 'Color', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'color' ),
				'type'    => 'color',
				'default' => '#ff4d8d',
				'css'     => 'width:6em;',
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Set a sale price and click "Schedule" on a product to give the sale an end date.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'single' ), 15 );
		add_filter( 'render_block_woocommerce/product-price', array( $this, 'block_single' ), 10, 3 );
		add_filter( 'bafw_inline_css', array( $this, 'css' ) );
	}

	/**
	 * End timestamp of the running sale, or 0.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public function sale_end( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return 0;
		}
		$ends = array();
		$list = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : array( $product );
		foreach ( array_slice( $list, 0, 50 ) as $p ) {
			$to = $p->get_date_on_sale_to( 'edit' );
			if ( $to && $p->is_on_sale( 'edit' ) ) {
				$ends[] = $to->getTimestamp();
			}
		}
		/**
		 * Countdown end time (Pro: own end date).
		 *
		 * @param int        $end     Timestamp or 0.
		 * @param WC_Product $product Product.
		 */
		$end = (int) apply_filters( 'bafw_countdown_end', $ends ? min( $ends ) : 0, $product );
		if ( $end <= time() || $end - time() > max( 1, absint( $this->get( 'days' ) ) ) * DAY_IN_SECONDS ) {
			return 0;
		}
		return $end;
	}

	/**
	 * Countdown markup.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $context single or loop.
	 * @return string
	 */
	public function html( $product, $context = 'single' ) {
		$end = $this->sale_end( $product );
		$out = '';
		if ( $end ) {
			$this->enqueue(
				array(
					'd'     => _x( 'd', 'days, short', 'bright-addons-for-woocommerce' ),
					'h'     => _x( 'h', 'hours, short', 'bright-addons-for-woocommerce' ),
					'm'     => _x( 'm', 'minutes, short', 'bright-addons-for-woocommerce' ),
					's'     => _x( 's', 'seconds, short', 'bright-addons-for-woocommerce' ),
					'days'  => __( 'Days', 'bright-addons-for-woocommerce' ),
					'hours' => __( 'Hours', 'bright-addons-for-woocommerce' ),
					'mins'  => __( 'Minutes', 'bright-addons-for-woocommerce' ),
					'secs'  => __( 'Seconds', 'bright-addons-for-woocommerce' ),
				),
				'bafwCountdown'
			);
			/**
			 * Countdown classes (Pro: display style).
			 *
			 * @param string[]   $classes Classes.
			 * @param string     $context single or loop.
			 * @param WC_Product $product Product.
			 */
			$classes = (array) apply_filters( 'bafw_countdown_classes', array( 'bafw-countdown', 'bafw-countdown--' . $context, 'loop' === $context ? 'bafw-countdown--inline' : 'bafw-countdown--boxes' ), $context, $product );
			/**
			 * Text shown when the countdown reaches zero (Pro). Empty hides the countdown.
			 *
			 * @param string $text Text.
			 */
			$ended = (string) apply_filters( 'bafw_countdown_ended_text', '' );
			$out  .= '<div class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ) . '" data-end="' . esc_attr( (string) ( $end * 1000 ) ) . '"' . ( '' !== $ended ? ' data-ended="' . esc_attr( $ended ) . '"' : '' ) . '>';
			$out  .= '<span class="bafw-countdown__label">' . ( 'single' === $context ? '<span class="bafw-countdown__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'clock' ), bafw_svg_kses() ) . '</span>' : '' ) . '<span class="bafw-countdown__text">' . esc_html( $this->get( 'text' ) ) . '</span></span>';
			$out  .= '<span class="bafw-countdown__time" aria-live="off"></span></div>';
		}
		return (string) apply_filters( 'bafw_countdown_html', $out, $product, $context );
	}

	/**
	 * Classic product page.
	 */
	/**
	 * Where the countdown shows on product pages (Pro: price or cart).
	 *
	 * @return string
	 */
	public function position() {
		return (string) apply_filters( 'bafw_countdown_position', 'price' );
	}

	public function single() {
		global $product;
		if ( ! wp_is_block_theme() && 'price' === $this->position() ) {
			echo wp_kses( $this->html( $product ), bafw_ui_kses() );
		}
	}

	/**
	 * Block product page.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block_single( $content, $block, $instance = null ) {
		if ( 'price' !== $this->position() || ! is_product() || ( $instance instanceof WP_Block && ! empty( $instance->context['queryId'] ) ) || ! BAFW_Buttons::once( 'countdown', get_queried_object_id() ) ) {
			return $content;
		}
		return $content . wp_kses( $this->html( wc_get_product( get_queried_object_id() ) ), bafw_ui_kses() );
	}

	/**
	 * Color.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function css( $css ) {
		$color = sanitize_hex_color( $this->get( 'color' ) );
		return $color ? $css . ':root{--bafw-countdown:' . $color . ';}' : $css;
	}
}
