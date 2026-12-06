<?php
/**
 * Extra amounts on cart items (add-on options, gift card amounts, sign-up fees).
 *
 * Amounts are kept in memory for the product objects in the cart and added to the price
 * after role prices and before currency conversion. Nothing is ever saved to the product.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart item price extras.
 */
class BAFW_Cart_Price {

	/**
	 * Object id => [ key => amount ].
	 *
	 * @var array
	 */
	protected static $extra = array();

	/**
	 * Object id => fixed base price (replaces the product price, for example a chosen gift card amount).
	 *
	 * @var array
	 */
	protected static $base = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_variation_get_price' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'filter' ), 50, 2 );
		}
	}

	/**
	 * Set an extra amount (store currency) for a cart product object.
	 *
	 * @param WC_Product $product Product object from the cart item.
	 * @param string     $key     Who adds it.
	 * @param float      $amount  Amount.
	 */
	public static function set( $product, $key, $amount ) {
		if ( $product instanceof WC_Product ) {
			self::$extra[ spl_object_id( $product ) ][ $key ] = (float) $amount;
		}
	}

	/**
	 * Replace the price of a cart product object (store currency).
	 *
	 * @param WC_Product $product Product object from the cart item.
	 * @param float      $price   Price.
	 */
	public static function set_base( $product, $price ) {
		if ( $product instanceof WC_Product ) {
			self::$base[ spl_object_id( $product ) ] = (float) $price;
		}
	}

	/**
	 * Price filter.
	 *
	 * @param mixed      $price   Price.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public static function filter( $price, $product ) {
		$id = spl_object_id( $product );
		if ( isset( self::$base[ $id ] ) ) {
			$price = self::$base[ $id ];
		}
		if ( ! empty( self::$extra[ $id ] ) ) {
			$price = (float) $price + array_sum( self::$extra[ $id ] );
		}
		return $price;
	}
}
