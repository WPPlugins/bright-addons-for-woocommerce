<?php
/**
 * Module registry.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the modules and keeps track of which are on.
 */
class BAFW_Modules {

	/**
	 * Module objects keyed by id.
	 *
	 * @var BAFW_Module[]
	 */
	protected static $modules = array();

	/**
	 * Every module: id => [ folder, class, group, on by default ].
	 *
	 * Modules added after 1.0.0 are off by default, so an update never changes a live store.
	 * An entry may have a fifth item: the full path of the module file, for modules kept outside modules/.
	 *
	 * @return array
	 */
	public static function registry() {
		$modules = array(
			'wishlist'            => array( 'wishlist', 'BAFW_Wishlist', 'shop', true ),
			'quick_view'          => array( 'quick-view', 'BAFW_Quick_View', 'shop', true ),
			'compare'             => array( 'compare', 'BAFW_Compare', 'shop', true ),
			'swatches'            => array( 'swatches', 'BAFW_Swatches', 'shop', true ),
			'badges'              => array( 'badges', 'BAFW_Badges', 'shop', true ),
			'custom_tabs'         => array( 'custom-tabs', 'BAFW_Custom_Tabs', 'shop', false ),
			'size_chart'          => array( 'size-chart', 'BAFW_Size_Chart', 'shop', false ),
			'product_video'       => array( 'product-video', 'BAFW_Product_Video', 'shop', false ),
			'gallery_slider'      => array( 'gallery-slider', 'BAFW_Gallery_Slider', 'shop', false ),
			'product_addons'      => array( 'product-addons', 'BAFW_Product_Addons', 'shop', false ),
			'catalog_mode'        => array( 'catalog-mode', 'BAFW_Catalog_Mode', 'shop', false ),
			'pre_orders'          => array( 'pre-orders', 'BAFW_Pre_Orders', 'shop', false ),
			'side_cart'           => array( 'side-cart', 'BAFW_Side_Cart', 'checkout', false ),
			'buy_now'             => array( 'buy-now', 'BAFW_Buy_Now', 'checkout', false ),
			'checkout_fields'     => array( 'checkout-fields', 'BAFW_Checkout_Fields', 'checkout', false ),
			'one_page_checkout'   => array( 'one-page-checkout', 'BAFW_One_Page_Checkout', 'checkout', false ),
			'min_max'             => array( 'min-max', 'BAFW_Min_Max', 'checkout', false ),
			'thank_you'           => array( 'thank-you', 'BAFW_Thank_You', 'checkout', false ),
			'role_pricing'        => array( 'role-pricing', 'BAFW_Role_Pricing', 'pricing', false ),
			'discount_rules'      => array( 'discount-rules', 'BAFW_Discount_Rules', 'pricing', false ),
			'currency_switcher'   => array( 'currency-switcher', 'BAFW_Currency_Switcher', 'pricing', false ),
			'gift_cards'          => array( 'gift-cards', 'BAFW_Gift_Cards', 'pricing', false ),
			'sales_notifications' => array( 'sales-notifications', 'BAFW_Sales_Notifications', 'marketing', false ),
			'recommendations'     => array( 'recommendations', 'BAFW_Recommendations', 'marketing', false ),
			'countdown'           => array( 'countdown', 'BAFW_Countdown', 'marketing', false ),
			'back_in_stock'       => array( 'back-in-stock', 'BAFW_Back_In_Stock', 'marketing', false ),
			'abandoned_cart'      => array( 'abandoned-cart', 'BAFW_Abandoned_Cart', 'marketing', false ),
			'pdf_invoices'        => array( 'pdf-invoices', 'BAFW_Pdf_Invoices', 'orders', false ),
			'subscriptions'       => array( 'subscriptions', 'BAFW_Subscriptions', 'orders', false ),
		);

		/**
		 * Lets other code add modules.
		 *
		 * @param array $modules id => [ folder, class, group, on by default, file (optional) ].
		 */
		return (array) apply_filters( 'bafw_module_registry', $modules );
	}

	/**
	 * Module groups for the dashboard.
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			'shop'      => __( 'Shop and product pages', 'bright-addons-for-woocommerce' ),
			'checkout'  => __( 'Cart and checkout', 'bright-addons-for-woocommerce' ),
			'pricing'   => __( 'Prices, discounts and gift cards', 'bright-addons-for-woocommerce' ),
			'marketing' => __( 'Marketing and sales', 'bright-addons-for-woocommerce' ),
			'orders'    => __( 'Orders and subscriptions', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Whether a module is on by default.
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public static function default_on( $id ) {
		$registry = self::registry();
		return isset( $registry[ $id ] ) && $registry[ $id ][3];
	}

	/**
	 * Group of a module.
	 *
	 * @param string $id Module id.
	 * @return string
	 */
	public static function group_of( $id ) {
		$registry = self::registry();
		return isset( $registry[ $id ] ) ? $registry[ $id ][2] : 'shop';
	}

	/**
	 * Load every module class and start the ones that are on.
	 */
	public static function load() {
		foreach ( self::registry() as $id => $info ) {
			$file = ! empty( $info[4] ) ? (string) $info[4] : BAFW_PATH . 'modules/' . $info[0] . '/class-bafw-' . $info[0] . '.php';
			if ( 0 !== strpos( wp_normalize_path( $file ), wp_normalize_path( BAFW_PATH ) ) || ! file_exists( $file ) ) {
				continue;
			}
			require_once $file;
			if ( class_exists( $info[1] ) ) {
				$class                = $info[1];
				self::$modules[ $id ] = new $class();
			}
		}

		/**
		 * Fires when modules are registered, before they start.
		 *
		 * @param BAFW_Module[] $modules Modules.
		 */
		do_action( 'bafw_modules_registered', self::$modules );

		foreach ( self::$modules as $id => $module ) {
			$module->always();
			if ( bafw_module_enabled( $id ) ) {
				$module->init();
			}
		}
	}

	/**
	 * All modules.
	 *
	 * @return BAFW_Module[]
	 */
	public static function all() {
		return self::$modules;
	}

	/**
	 * One module.
	 *
	 * @param string $id Module id.
	 * @return BAFW_Module|null
	 */
	public static function get( $id ) {
		return isset( self::$modules[ $id ] ) ? self::$modules[ $id ] : null;
	}
}
