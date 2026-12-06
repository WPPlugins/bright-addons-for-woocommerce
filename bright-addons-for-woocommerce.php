<?php
/**
 * Plugin Name:       Bright Addons for WooCommerce - Wishlist, Quick View, Variation Swatches & Side Cart
 * Plugin URI:        https://brightaddons.com/woocommerce/
 * Description:       28 WooCommerce modules in one plugin: Wishlist, Quick View, Compare, Swatches, Badges, Side Cart, Checkout Field Editor, Gift Cards, Subscriptions, PDF Invoices and more. Turn each module on or off in WooCommerce > Bright Addons.
 * Version:           1.0.24
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Bright Addons
 * Author URI:        https://brightaddons.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bright-addons-for-woocommerce
 * WC requires at least: 8.5
 * WC tested up to:   11.2
 *
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'bafw_fs' ) ) {
	// Another copy (free or Pro) is already loaded: let Freemius switch between them.
	bafw_fs()->set_basename( true, __FILE__ );
	return;
}

define( 'BAFW_VERSION', '1.0.24' );
define( 'BAFW_FILE', __FILE__ );
define( 'BAFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'BAFW_URL', plugin_dir_url( __FILE__ ) );
define( 'BAFW_PRICING_URL', 'https://brightaddons.com/pricing/' );

if ( ! function_exists( 'bafw_fs' ) ) {
	/**
	 * Freemius SDK access.
	 *
	 * @return Freemius
	 */
	function bafw_fs() {
		global $bafw_fs;

		if ( ! isset( $bafw_fs ) ) {
			if ( ! defined( 'WP_FS__PRODUCT_44324_MULTISITE' ) ) {
				define( 'WP_FS__PRODUCT_44324_MULTISITE', true );
			}

			require_once __DIR__ . '/vendor/freemius/start.php';

			$bafw_fs = fs_dynamic_init(
				array(
					'id'                  => '44324',
					'slug'                => 'bright-addons-for-woocommerce',
					'type'                => 'plugin',
					'public_key'          => 'pk_1150137b68d658a5855ea565833f7',
					'is_premium'          => false,
					'premium_suffix'      => 'Pro',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					'menu'                => array(
						'slug'       => 'bafw-dashboard',
						'first-path' => 'admin.php?page=bafw-dashboard',
						'parent'     => array(
							'slug' => 'woocommerce',
						),
						'account'    => true,
						'contact'    => false,
						'support'    => false,
						'pricing'    => false,
					),
				)
			);
		}

		return $bafw_fs;
	}

	bafw_fs();
	bafw_fs()->add_filter(
		'pricing_url',
		static function () {
			return BAFW_PRICING_URL;
		}
	);
	do_action( 'bafw_fs_loaded' );
}

// WooCommerce feature compatibility (HPOS and Cart / Checkout blocks).
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BAFW_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BAFW_FILE, true );
		}
	}
);

require_once BAFW_PATH . 'includes/functions.php';
require_once BAFW_PATH . 'includes/class-bafw-module.php';
require_once BAFW_PATH . 'includes/class-bafw-modules.php';
require_once BAFW_PATH . 'includes/class-bafw-buttons.php';
require_once BAFW_PATH . 'includes/class-bafw-fields.php';
require_once BAFW_PATH . 'includes/class-bafw-cart-price.php';
require_once BAFW_PATH . 'includes/class-bafw-plugin.php';

register_activation_hook( __FILE__, array( 'BAFW_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BAFW_Plugin', 'deactivate' ) );

add_action( 'init', array( 'BAFW_Plugin', 'instance' ), 5 );
