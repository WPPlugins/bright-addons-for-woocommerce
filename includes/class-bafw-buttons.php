<?php
/**
 * Shared places where module buttons are printed (shop loop, product page, blocks).
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collects buttons from the modules and prints them in groups.
 *
 * Modules add buttons with these filters, each receiving ( array $buttons, WC_Product $product ):
 * - bafw_loop_buttons_image      Icon buttons on the product image in shop loops.
 * - bafw_loop_buttons_after_cart Buttons under the Add to cart button in shop loops.
 * - bafw_single_buttons_after_cart Buttons under Add to cart on the product page.
 * - bafw_single_buttons_after_meta Buttons after the product meta on the product page.
 */
class BAFW_Buttons {

	/**
	 * True while the [bafw_buttons] shortcode collects buttons.
	 *
	 * @var bool
	 */
	protected static $shortcode = false;

	/**
	 * Whether buttons are being collected for the [bafw_buttons] shortcode.
	 *
	 * @return bool
	 */
	public static function in_shortcode() {
		return self::$shortcode;
	}

	/**
	 * Last product printed per place, so a product never gets the same group twice
	 * (block themes run both the block filters and WooCommerce's classic loop hooks).
	 *
	 * @var array
	 */
	protected static $last = array();

	/**
	 * Whether to print a group for a product, and remember it.
	 *
	 * @param string $place Place.
	 * @param int    $id    Product.
	 * @return bool
	 */
	public static function once( $place, $id ) {
		if ( isset( self::$last[ $place ] ) && self::$last[ $place ] === $id ) {
			return false;
		}
		self::$last[ $place ] = $id;
		return true;
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_before_shop_loop_item', array( __CLASS__, 'loop_image' ), 5 );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_after_cart' ), 15 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single_after_cart' ), 31 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single_after_meta' ), 45 );
		add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'block_button' ), 10, 3 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'block_add_to_cart' ), 10, 3 );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( __CLASS__, 'block_add_to_cart' ), 10, 3 );
		add_shortcode( 'bafw_buttons', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Collect buttons for a place.
	 *
	 * @param string     $place   Place.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function collect( $place, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$buttons = apply_filters( 'bafw_' . $place, array(), $product );
		$buttons = array_filter( (array) $buttons );
		if ( 0 === strpos( $place, 'loop_' ) ) {
			foreach ( array_keys( $buttons ) as $key ) {
				if ( is_string( $key ) && ! bafw_grid_on( $key, $product ) ) {
					unset( $buttons[ $key ] );
				}
			}
		}

		return implode( '', $buttons );
	}

	/**
	 * Print a group.
	 *
	 * @param string $place Place.
	 * @param string $class Wrapper class.
	 */
	protected static function group( $place, $class ) {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( 0 === strpos( $place, 'loop_' ) && ! self::once( $place, $product->get_id() ) ) {
			return;
		}
		$html = self::collect( $place, $product );
		if ( $html ) {
			echo wp_kses( '<div class="' . esc_attr( $class ) . '">' . $html . '</div>', bafw_ui_kses() );
		}
	}

	/**
	 * Icons on the image in shop loops.
	 */
	public static function loop_image() {
		self::group( 'loop_buttons_image', 'bafw-float-actions' );
	}

	/**
	 * Buttons under Add to cart in shop loops.
	 */
	public static function loop_after_cart() {
		self::group( 'loop_buttons_after_cart', 'bafw-loop-actions' );
	}

	/**
	 * Product page: under Add to cart.
	 */
	public static function single_after_cart() {
		// Block themes: printed after the Add to Cart block instead (see block_add_to_cart()).
		if ( wp_is_block_theme() ) {
			return;
		}
		self::group( 'single_buttons_after_cart', 'bafw-single-actions' );
	}

	/**
	 * Block themes: buttons under the Add to Cart block on product pages.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public static function block_add_to_cart( $content, $block, $instance = null ) {
		$post_id = ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) ? absint( $instance->context['postId'] ) : get_the_ID();
		$product = $post_id ? wc_get_product( $post_id ) : null;
		if ( ! $product || ! self::once( 'single_after_cart_block', $product->get_id() ) ) {
			return $content;
		}
		$html = self::collect( 'single_buttons_after_cart', $product );
		return $html ? $content . '<div class="bafw-single-actions">' . wp_kses( $html, bafw_ui_kses() ) . '</div>' : $content;
	}

	/**
	 * Product page: after the meta.
	 */
	public static function single_after_meta() {
		self::group( 'single_buttons_after_meta', 'bafw-single-actions bafw-single-actions--meta' );
	}

	/**
	 * Block themes: add the buttons to the Product Button block in product collections.
	 *
	 * @param string        $content Block HTML.
	 * @param array         $block   Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public static function block_button( $content, $block, $instance = null ) {
		$post_id = 0;
		if ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) {
			$post_id = absint( $instance->context['postId'] );
		}
		if ( ! $post_id ) {
			return $content;
		}

		$product = wc_get_product( $post_id );
		$float   = self::once( 'loop_buttons_image', $post_id ) ? self::collect( 'loop_buttons_image', $product ) : '';
		$inline  = self::once( 'loop_buttons_after_cart', $post_id ) ? self::collect( 'loop_buttons_after_cart', $product ) : '';

		if ( $float ) {
			$content .= '<div class="bafw-float-actions">' . $float . '</div>';
		}
		if ( $inline ) {
			$content .= '<div class="bafw-loop-actions">' . $inline . '</div>';
		}
		return $content;
	}

	/**
	 * [bafw_buttons id="123"] prints every product page button, for page builders.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'bafw_buttons' );
		$id      = absint( $atts['id'] );
		$product = $id ? wc_get_product( $id ) : null;

		if ( ! $product ) {
			global $product;
		}
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		self::$shortcode = true;
		$html            = self::collect( 'single_buttons_after_cart', $product ) . self::collect( 'single_buttons_after_meta', $product );
		self::$shortcode = false;

		return $html ? '<div class="bafw-single-actions">' . wp_kses( $html, bafw_ui_kses() ) . '</div>' : '';
	}
}
