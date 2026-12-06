<?php
/**
 * Main plugin class.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Boots the plugin.
 */
final class BAFW_Plugin {

	/**
	 * Instance.
	 *
	 * @var BAFW_Plugin|null
	 */
	protected static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return BAFW_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Start.
	 */
	protected function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_no_woocommerce' ) );
			return;
		}

		BAFW_Buttons::init();
		BAFW_Fields::init();
		BAFW_Cart_Price::init();
		BAFW_Modules::load();

		if ( is_admin() ) {
			require_once BAFW_PATH . 'includes/admin/class-bafw-dashboard.php';
			require_once BAFW_PATH . 'includes/admin/class-bafw-product-tab.php';
			require_once BAFW_PATH . 'includes/admin/class-bafw-review-notice.php';
			new BAFW_Dashboard();
			new BAFW_Product_Tab();
			new BAFW_Review_Notice();
		}

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'settings_page' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BAFW_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add the Bright Addons tab to WooCommerce > Settings.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function settings_page( $pages ) {
		require_once BAFW_PATH . 'includes/admin/class-bafw-settings-page.php';
		$pages[] = new BAFW_Settings_Page();
		return $pages;
	}

	/**
	 * Front end CSS and JS.
	 */
	public function frontend_assets() {
		$any = false;
		foreach ( array_keys( BAFW_Modules::all() ) as $id ) {
			if ( bafw_module_enabled( $id ) ) {
				$any = true;
				break;
			}
		}
		if ( ! $any ) {
			return;
		}

		wp_enqueue_style( 'bafw-frontend', BAFW_URL . 'assets/css/frontend.css', array(), BAFW_VERSION );
		wp_enqueue_script( 'bafw-frontend', BAFW_URL . 'assets/js/frontend.js', array( 'jquery' ), BAFW_VERSION, true );

		/**
		 * Data passed to the front end script.
		 *
		 * @param array $data Data.
		 */
		$data = apply_filters(
			'bafw_frontend_data',
			array(
				'i18n' => array(
					'close'   => __( 'Close', 'bright-addons-for-woocommerce' ),
					'loading' => __( 'Loading…', 'bright-addons-for-woocommerce' ),
					'error'   => __( 'Something went wrong. Please try again.', 'bright-addons-for-woocommerce' ),
				),
			)
		);

		wp_localize_script( 'bafw-frontend', 'bafwData', $data );

		/**
		 * Inline CSS variables from module settings.
		 *
		 * @param string $css CSS.
		 */
		$css = apply_filters( 'bafw_inline_css', '' );
		if ( $css ) {
			wp_add_inline_style( 'bafw-frontend', wp_strip_all_tags( $css ) );
		}
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=bafw-dashboard' ) ) . '">' . esc_html__( 'Modules', 'bright-addons-for-woocommerce' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=bright_addons' ) ) . '">' . esc_html__( 'Settings', 'bright-addons-for-woocommerce' ) . '</a>',
		);
		if ( ! bafw_is_pro() ) {
			$extra[] = '<a href="' . esc_url( BAFW_PRICING_URL ) . '" target="_blank" rel="noopener" style="color:#6A4DFF;font-weight:600">' . esc_html__( 'Get Pro', 'bright-addons-for-woocommerce' ) . '</a>';
		}
		return array_merge( $extra, $links );
	}

	/**
	 * Notice when WooCommerce is missing.
	 */
	public function notice_no_woocommerce() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Bright Addons for WooCommerce needs WooCommerce. Please install and activate WooCommerce.', 'bright-addons-for-woocommerce' ) . '</p></div>';
	}

	/**
	 * Deactivation: stop the repeating background jobs (they are added again on the next activation).
	 */
	public static function deactivate() {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		foreach ( array( 'bafw_ac_tick', 'bafw_sub_tick', 'bafw_preorder_release_check' ) as $hook ) {
			as_unschedule_all_actions( $hook );
		}
	}

	/**
	 * Activation: create the Wishlist and Compare pages.
	 */
	public static function activate() {
		$pages = array(
			'bafw_wishlist_page' => array(
				'title'     => __( 'Wishlist', 'bright-addons-for-woocommerce' ),
				'shortcode' => '[bafw_wishlist]',
			),
			'bafw_compare_page'  => array(
				'title'     => __( 'Compare', 'bright-addons-for-woocommerce' ),
				'shortcode' => '[bafw_compare]',
			),
		);

		foreach ( $pages as $option => $page ) {
			$existing = absint( get_option( $option ) );
			if ( $existing && get_post( $existing ) && 'trash' !== get_post_status( $existing ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page['title'],
					'post_content' => '<!-- wp:shortcode -->' . $page['shortcode'] . '<!-- /wp:shortcode -->',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_option( $option, $id );
			}
		}

		update_option( 'bafw_flush_rewrite', 'yes' );
	}
}
