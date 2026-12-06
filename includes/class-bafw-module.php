<?php
/**
 * Base class for every module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * A module: one WooCommerce feature with its own settings section.
 */
abstract class BAFW_Module {

	/**
	 * Cached defaults (option id => default).
	 *
	 * @var array|null
	 */
	protected $defaults = null;

	/**
	 * Module id, used in option names.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Module title.
	 *
	 * @return string
	 */
	abstract public function title();

	/**
	 * Short description.
	 *
	 * @return string
	 */
	abstract public function description();

	/**
	 * Icon name for bafw_icon().
	 *
	 * @return string
	 */
	public function icon() {
		return 'heart';
	}

	/**
	 * What Pro adds, for the dashboard.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array();
	}

	/**
	 * Settings fields (WooCommerce settings API format), without the section title and end.
	 *
	 * @return array
	 */
	abstract protected function fields();

	/**
	 * Runs on every request while the module is on.
	 */
	abstract public function init();

	/**
	 * Runs on every request, on or off (for things that must keep working, such as stored records).
	 */
	public function always() {}

	/**
	 * Enqueue this module's own front end files (assets/css/modules/{slug}.css and assets/js/modules/{slug}.js).
	 *
	 * @param array  $data     Data for the script, available as window[ $var ].
	 * @param string $var      JavaScript variable name.
	 * @param array  $js_deps  Script dependencies.
	 */
	protected function enqueue( $data = array(), $var = '', $js_deps = array( 'jquery', 'bafw-frontend' ) ) {
		$slug = str_replace( '_', '-', $this->id() );
		if ( file_exists( BAFW_PATH . 'assets/css/modules/' . $slug . '.css' ) ) {
			wp_enqueue_style( 'bafw-' . $slug, BAFW_URL . 'assets/css/modules/' . $slug . '.css', array( 'bafw-frontend' ), BAFW_VERSION );
		}
		if ( file_exists( BAFW_PATH . 'assets/js/modules/' . $slug . '.js' ) ) {
			wp_enqueue_script( 'bafw-' . $slug, BAFW_URL . 'assets/js/modules/' . $slug . '.js', $js_deps, BAFW_VERSION, true );
			if ( $var ) {
				wp_localize_script( 'bafw-' . $slug, $var, $data );
			}
		}
	}

	/**
	 * Full settings section.
	 *
	 * @return array
	 */
	public function settings() {
		/**
		 * Filter a module's settings fields.
		 *
		 * @param array       $fields Fields.
		 * @param BAFW_Module $module Module.
		 */
		$fields = apply_filters( 'bafw_' . $this->id() . '_settings', $this->fields(), $this );

		return array_merge(
			array(
				array(
					'title' => $this->title(),
					'type'  => 'title',
					'desc'  => $this->description(),
					'id'    => 'bafw_' . $this->id() . '_options',
				),
			),
			$fields,
			array(
				array(
					'type' => 'sectionend',
					'id'   => 'bafw_' . $this->id() . '_options',
				),
			)
		);
	}

	/**
	 * Read a module option.
	 *
	 * @param string $key Option key without the module prefix.
	 * @return mixed
	 */
	public function get( $key ) {
		$id = 'bafw_' . $this->id() . '_' . $key;

		if ( null === $this->defaults ) {
			$this->defaults = array();
			foreach ( $this->settings() as $field ) {
				if ( isset( $field['id'], $field['default'] ) ) {
					$this->defaults[ $field['id'] ] = $field['default'];
				}
			}
		}

		$default = isset( $this->defaults[ $id ] ) ? $this->defaults[ $id ] : '';

		return get_option( $id, $default );
	}

	/**
	 * Whether a yes/no option is on.
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	public function on( $key ) {
		return 'yes' === $this->get( $key );
	}

	/**
	 * Option id helper.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	protected function opt( $key ) {
		return 'bafw_' . $this->id() . '_' . $key;
	}

	/**
	 * WooCommerce show_if_* classes when the product fields only apply to some product types.
	 *
	 * @return string Empty for every product type.
	 */
	public function product_types() {
		return '';
	}

	/**
	 * Fields in the product data tab.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {}

	/**
	 * Save product data tab fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save_product( $product ) {}
}
