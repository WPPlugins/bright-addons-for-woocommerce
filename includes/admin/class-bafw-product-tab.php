<?php
/**
 * "Bright Addons" tab in the Product data box.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per-product options from the modules that are on.
 */
class BAFW_Product_Tab {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/**
	 * Modules that are on.
	 *
	 * @return BAFW_Module[]
	 */
	protected function modules() {
		$on = array();
		foreach ( BAFW_Modules::all() as $id => $module ) {
			if ( bafw_module_enabled( $id ) ) {
				$on[ $id ] = $module;
			}
		}
		return $on;
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function tab( $tabs ) {
		if ( ! $this->modules() ) {
			return $tabs;
		}

		$tabs['bafw'] = array(
			'label'    => __( 'Bright Addons', 'bright-addons-for-woocommerce' ),
			'target'   => 'bafw_product_data',
			'class'    => array(),
			'priority' => 85,
		);
		return $tabs;
	}

	/**
	 * Tab content.
	 */
	public function panel() {
		global $product_object;

		$modules = $this->modules();
		if ( ! $modules || ! $product_object instanceof WC_Product ) {
			return;
		}

		echo '<div id="bafw_product_data" class="panel woocommerce_options_panel hidden">';
		foreach ( $modules as $module ) {
			ob_start();
			$module->product_fields( $product_object );
			$html = ob_get_clean();
			if ( '' === trim( $html ) ) {
				continue;
			}
			// A group made only for some product types (gift cards and subscriptions for simple products,
			// swatches for variable products) is hidden with its fields, so no empty title is left behind.
			$extra = trim( (string) $module->product_types() );
			$extra = '' !== $extra ? ' ' . $extra : '';
			echo '<div class="options_group bafw-product-group' . esc_attr( $extra ) . '"><h4 class="bafw-product-group__title">' . esc_html( $module->title() ) . '</h4>';
			echo wp_kses( $html, bafw_ui_kses() );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Save. WooCommerce checks the nonce and capability before this action runs.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save( $product ) {
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		foreach ( $this->modules() as $module ) {
			$module->save_product( $product );
		}
	}
}
