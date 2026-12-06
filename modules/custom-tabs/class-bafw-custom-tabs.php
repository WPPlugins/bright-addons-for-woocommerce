<?php
/**
 * Custom Product Tabs module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add, rename and hide product page tabs.
 */
class BAFW_Custom_Tabs extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'custom_tabs';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Custom Product Tabs', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Add tabs such as Shipping, Care or FAQ to one product or all products, and rename or hide the default tabs.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'tabs';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Tabs for chosen categories only', 'bright-addons-for-woocommerce' ),
			__( 'Change the order of all tabs', 'bright-addons-for-woocommerce' ),
			__( 'Icon for each tab from a big icon library, or your own icon', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Tab columns.
	 *
	 * @return array
	 */
	public function columns() {
		/**
		 * Columns for store-wide tabs (Pro adds categories and order).
		 *
		 * @param array $columns Columns.
		 */
		return apply_filters(
			'bafw_custom_tabs_columns',
			array(
				'title'   => array(
					'label' => __( 'Tab title', 'bright-addons-for-woocommerce' ),
					'type'  => 'text',
					'width' => '200px',
				),
				'content' => array(
					'label' => __( 'Content', 'bright-addons-for-woocommerce' ),
					'type'  => 'editor',
				),
			)
		);
	}

	/**
	 * Product tab columns.
	 *
	 * @return array
	 */
	protected function product_columns() {
		/**
		 * Product tab columns (Pro adds an icon).
		 *
		 * @param array $columns Columns.
		 */
		return apply_filters( 'bafw_custom_tabs_product_columns', array(
			'title'   => array(
				'label' => __( 'Tab title', 'bright-addons-for-woocommerce' ),
				'type'  => 'text',
				'width' => '200px',
			),
			'content' => array(
				'label' => __( 'Content', 'bright-addons-for-woocommerce' ),
				'type'  => 'editor',
			),
		) );
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	protected function fields() {
		return array(
			array(
				'title'     => __( 'Tabs on every product', 'bright-addons-for-woocommerce' ),
				'id'        => $this->opt( 'global' ),
				'type'      => 'bafw_repeater',
				'columns'   => $this->columns(),
				'default'   => array(),
				'add_label' => __( 'Add tab', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Description tab title', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Empty = default.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'desc_title' ),
				'type'    => 'text',
				'default' => '',
			),
			array(
				'title'   => __( 'Additional information tab title', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'info_title' ),
				'type'    => 'text',
				'default' => '',
			),
			array(
				'title'   => __( 'Reviews tab title', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'reviews_title' ),
				'type'    => 'text',
				'default' => '',
			),
			array(
				'title'         => __( 'Hide default tabs', 'bright-addons-for-woocommerce' ),
				'desc'          => __( 'Description', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'hide_desc' ),
				'type'          => 'checkbox',
				'default'       => 'no',
				'checkboxgroup' => 'start',
			),
			array(
				'desc'          => __( 'Additional information', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'hide_info' ),
				'type'          => 'checkbox',
				'default'       => 'no',
				'checkboxgroup' => '',
			),
			array(
				'desc'          => __( 'Reviews', 'bright-addons-for-woocommerce' ),
				'id'            => $this->opt( 'hide_reviews' ),
				'type'          => 'checkbox',
				'default'       => 'no',
				'checkboxgroup' => 'end',
			),
		);
	}

	/**
	 * Start.
	 */
	/**
	 * Icon per tab key, printed as CSS after the tabs.
	 *
	 * @var array
	 */
	protected $icons = array();

	/**
	 * Tab design (Pro: style, icons, color).
	 *
	 * @return array style (pills, underline, boxed or theme) and icons (bool).
	 */
	public function view() {
		return (array) apply_filters(
			'bafw_custom_tabs_view',
			array(
				'style' => 'pills',
				'icons' => true,
			)
		);
	}

	public function init() {
		add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ), 40 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'woocommerce_product_after_tabs', array( $this, 'icon_css' ) );
		add_action( 'wp_footer', array( $this, 'icon_css' ) );
		if ( is_admin() ) {
			add_filter( 'woocommerce_product_data_tabs', array( $this, 'data_tab' ) );
			add_action( 'woocommerce_product_data_panels', array( $this, 'data_panel' ) );
			add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		}
	}

	/**
	 * Store-wide tabs that apply to a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	protected function global_tabs( $product ) {
		$rows = (array) get_option( $this->opt( 'global' ), array() );
		/**
		 * Store-wide tabs for a product (Pro filters by category).
		 *
		 * @param array      $rows    Tabs.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'bafw_custom_tabs_global', $rows, $product );
	}

	/**
	 * Add and change tabs.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	/**
	 * Tab style class on product pages.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		$view = $this->view();
		if ( function_exists( 'is_product' ) && is_product() && 'theme' !== $view['style'] ) {
			$classes[] = 'bafw-tabs';
			$classes[] = 'bafw-tabs--' . sanitize_html_class( (string) $view['style'] );
		}
		return $classes;
	}

	/**
	 * Tab styles on product pages.
	 */
	public function assets() {
		$view = $this->view();
		if ( is_product() && 'theme' !== $view['style'] ) {
			$this->enqueue();
		}
	}

	/**
	 * Icons for the tabs, as small CSS rules.
	 */
	public function icon_css() {
		static $done = false;
		$view = $this->view();
		if ( $done || ! $this->icons || empty( $view['icons'] ) || 'theme' === $view['style'] ) {
			return;
		}
		$done = true;
		$css  = '';
		foreach ( $this->icons as $key => $icon ) {
			$uri = bafw_icon_data_uri( $icon );
			if ( $uri ) {
				$sel  = 'html body.bafw-tabs ul.tabs li.' . sanitize_html_class( $key ) . '_tab > a::before';
				$css .= $sel . '{display:inline-block;-webkit-mask-image:url("' . $uri . '");mask-image:url("' . $uri . '");}';
			}
		}
		if ( '' !== $css ) {
			wp_register_style( 'bafw-tab-icons', false, array(), BAFW_VERSION );
			wp_enqueue_style( 'bafw-tab-icons' );
			wp_add_inline_style( 'bafw-tab-icons', wp_strip_all_tags( $css ) );
		}
	}

	public function tabs( $tabs ) {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return $tabs;
		}
		foreach ( array( 'description' => 'desc', 'additional_information' => 'info', 'reviews' => 'reviews' ) as $key => $short ) {
			if ( ! isset( $tabs[ $key ] ) ) {
				continue;
			}
			if ( $this->on( 'hide_' . $short ) ) {
				unset( $tabs[ $key ] );
				continue;
			}
			$title = trim( (string) $this->get( $short . '_title' ) );
			if ( '' !== $title ) {
				$tabs[ $key ]['title'] = 'reviews' === $key ? str_replace( '{count}', (string) $product->get_review_count(), $title ) : $title;
			}
		}
		$own      = $product->get_meta( '_bafw_tabs' );
		$all      = array_merge( $this->global_tabs( $product ), is_array( $own ) ? $own : array() );
		$priority = 40;
		foreach ( $all as $i => $tab ) {
			if ( empty( $tab['title'] ) ) {
				continue;
			}
			$priority += 5;
			$content   = (string) $tab['content'];
			$this->icons[ 'bafw_tab_' . $i ] = ! empty( $tab['icon'] ) && 'none' !== $tab['icon'] ? (string) $tab['icon'] : ( empty( $tab['icon'] ) ? 'tabs' : '' );
			if ( '' === $this->icons[ 'bafw_tab_' . $i ] ) {
				unset( $this->icons[ 'bafw_tab_' . $i ] );
			}
			$tabs[ 'bafw_tab_' . $i ] = array(
				'title'    => $tab['title'],
				'priority' => isset( $tab['priority'] ) && '' !== (string) $tab['priority'] ? (int) $tab['priority'] : $priority,
				'callback' => static function () use ( $content ) {
					echo '<div class="bafw-tab-content">' . wp_kses_post( wpautop( do_shortcode( $content ) ) ) . '</div>';
				},
			);
		}
		/**
		 * Final tabs (Pro: order).
		 *
		 * @param array $tabs Tabs.
		 */
		foreach ( array(
			'description'            => 'file',
			'additional_information' => 'list',
			'reviews'                => 'star',
		) as $key => $icon ) {
			if ( isset( $tabs[ $key ] ) ) {
				$this->icons[ $key ] = $icon;
			}
		}
		return (array) apply_filters( 'bafw_custom_tabs_final', $tabs );
	}

	/**
	 * "Custom Tabs" in the Product data box.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function data_tab( $tabs ) {
		$tabs['bafw_tabs'] = array(
			'label'    => __( 'Custom Tabs', 'bright-addons-for-woocommerce' ),
			'target'   => 'bafw_tabs_data',
			'class'    => array(),
			'priority' => 86,
		);
		return $tabs;
	}

	/**
	 * Panel.
	 */
	public function data_panel() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$rows = $product_object->get_meta( '_bafw_tabs' );
		echo '<div id="bafw_tabs_data" class="panel woocommerce_options_panel hidden"><p class="bafw-muted" style="margin:12px">' . esc_html__( 'Extra tabs for this product, shown after the default tabs. Store-wide tabs are in WooCommerce > Settings > Bright Addons > Custom Product Tabs.', 'bright-addons-for-woocommerce' ) . '</p>';
		BAFW_Fields::repeater( '_bafw_tabs', $this->product_columns(), is_array( $rows ) ? $rows : array(), __( 'Add tab', 'bright-addons-for-woocommerce' ) );
		echo '</div>';
	}

	/**
	 * Save.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save( $product ) {
		$nonce_value = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'woocommerce_save_data' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method; sanitize_rows() then cleans each column.
		$raw = isset( $_POST['_bafw_tabs'] ) && is_array( $_POST['_bafw_tabs'] ) ? map_deep( wp_unslash( $_POST['_bafw_tabs'] ), 'wp_kses_post' ) : array();
		$product->update_meta_data( '_bafw_tabs', BAFW_Fields::sanitize_rows( $raw, $this->product_columns() ) );
	}
}
