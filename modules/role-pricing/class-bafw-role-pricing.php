<?php
/**
 * Role Based Pricing module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Different prices for user roles (wholesale, members, guests).
 */
class BAFW_Role_Pricing extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'role_pricing';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Role Based Pricing', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Give wholesale customers, members or any user role their own price or a percentage off.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'users';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Store-wide rules by role and category', 'bright-addons-for-woocommerce' ),
			__( 'Tax exempt roles (no tax for wholesale buyers)', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Show as a sale', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show the normal price crossed out next to the role price', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'as_sale' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'bafw_html',
				'id'   => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Set role prices for a product in Product data > Bright Addons. A role price never goes above a running sale price. To create a role such as "Wholesale customer", use a role editor plugin.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	/**
	 * Role of the last matched product rule.
	 *
	 * @var string
	 */
	protected $matched = '';

	public function init() {
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_card' ), 40, 2 );
		foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_variation_get_price' ) as $hook ) {
			add_filter( $hook, array( $this, 'filter_price' ), 20, 2 );
		}
		foreach ( array( 'woocommerce_product_get_sale_price', 'woocommerce_product_variation_get_sale_price' ) as $hook ) {
			add_filter( $hook, array( $this, 'filter_sale_price' ), 20, 2 );
		}
		add_filter( 'woocommerce_variation_prices_price', array( $this, 'filter_variation_price' ), 20, 2 );
		add_filter( 'woocommerce_variation_prices_sale_price', array( $this, 'filter_variation_sale_price' ), 20, 2 );
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'price_hash' ), 20 );
		add_filter( 'woocommerce_product_is_on_sale', array( $this, 'is_on_sale' ), 20, 2 );
	}

	/**
	 * Role columns for the product table.
	 *
	 * @return array
	 */
	protected function product_columns() {
		return array(
			'role'  => array(
				'label'   => __( 'Role', 'bright-addons-for-woocommerce' ),
				'type'    => 'select',
				'options' => bafw_role_options( true ),
			),
			'type'  => array(
				'label'   => __( 'Price type', 'bright-addons-for-woocommerce' ),
				'type'    => 'select',
				'options' => array(
					'percent' => __( 'Percent off', 'bright-addons-for-woocommerce' ),
					'fixed'   => __( 'Fixed price', 'bright-addons-for-woocommerce' ),
				),
			),
			'value' => array(
				'label' => __( 'Value', 'bright-addons-for-woocommerce' ),
				'type'  => 'number',
				'step'  => 'any',
			),
		);
	}

	/**
	 * Role price of a product for the current shopper, or null.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return float|null
	 */
	public function role_price( $product ) {
		$this->matched = '';
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		$regular = (float) $product->get_regular_price( 'edit' );
		if ( $regular <= 0 ) {
			return null;
		}
		$roles  = bafw_current_roles();
		$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$rules  = $source ? $source->get_meta( '_bafw_role_prices' ) : array();
		$price  = null;
		$match  = '';
		foreach ( is_array( $rules ) ? $rules : array() as $rule ) {
			if ( empty( $rule['role'] ) || ! in_array( $rule['role'], $roles, true ) || '' === (string) $rule['value'] ) {
				continue;
			}
			$value     = (float) $rule['value'];
			$candidate = 'fixed' === $rule['type'] ? $value : $regular * ( 1 - min( 100, max( 0, $value ) ) / 100 );
			if ( null === $price || $candidate < $price ) {
				$match = $rule['role'];
			}
			$price = null === $price ? $candidate : min( $price, $candidate );
		}
		$this->matched = $match;
		/**
		 * Role price for a product (Pro adds store-wide rules).
		 *
		 * @param float|null $price   Price or null.
		 * @param WC_Product $product Product.
		 * @param string[]   $roles   Shopper roles.
		 */
		$price = apply_filters( 'bafw_role_price', $price, $product, $roles );
		return null === $price ? null : max( 0, round( (float) $price, wc_get_price_decimals() ) );
	}

	/**
	 * Active price.
	 *
	 * @param mixed      $price   Price.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public function filter_price( $price, $product ) {
		$role = $this->role_price( $product );
		if ( null === $role ) {
			return $price;
		}
		return '' === $price || null === $price ? $role : min( (float) $price, $role );
	}

	/**
	 * Sale price (so themes show the normal price crossed out).
	 *
	 * @param mixed      $price   Sale price.
	 * @param WC_Product $product Product.
	 * @return mixed
	 */
	public function filter_sale_price( $price, $product ) {
		if ( ! $this->on( 'as_sale' ) ) {
			return $price;
		}
		$role = $this->role_price( $product );
		if ( null === $role || $role >= (float) $product->get_regular_price( 'edit' ) ) {
			return $price;
		}
		return '' === $price || null === $price ? $role : min( (float) $price, $role );
	}

	/**
	 * Variation price ranges.
	 *
	 * @param mixed                $price     Price.
	 * @param WC_Product_Variation $variation Variation.
	 * @return mixed
	 */
	public function filter_variation_price( $price, $variation ) {
		return $this->filter_price( $price, $variation );
	}

	/**
	 * Variation sale ranges.
	 *
	 * @param mixed                $price     Price.
	 * @param WC_Product_Variation $variation Variation.
	 * @return mixed
	 */
	public function filter_variation_sale_price( $price, $variation ) {
		return $this->filter_sale_price( $price, $variation );
	}

	/**
	 * Separate price cache per role.
	 *
	 * @param array $hash Hash parts.
	 * @return array
	 */
	public function price_hash( $hash ) {
		$hash[] = 'bafw-roles:' . implode( ',', bafw_current_roles() );
		return $hash;
	}

	/**
	 * On sale when the role price is lower than the normal price.
	 *
	 * @param bool       $on_sale On sale.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public function is_on_sale( $on_sale, $product ) {
		if ( $on_sale || ! $this->on( 'as_sale' ) || $product->is_type( 'variable' ) ) {
			return $on_sale;
		}
		$role = $this->role_price( $product );
		return null !== $role && $role < (float) $product->get_regular_price( 'edit' );
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	/**
	 * Role price card on the product page: role label, price, regular price and savings.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function price_card( $html, $product ) {
		if ( '' === $html || is_admin() || ! $product instanceof WC_Product || $product->is_type( 'variable' ) || ! is_product() || get_queried_object_id() !== $product->get_id() ) {
			return $html;
		}
		$price = $this->role_price( $product );
		// Only when the role price is the price the shopper pays (a lower sale price wins).
		if ( null === $price || abs( (float) $product->get_price() - $price ) > 0.001 ) {
			return $html;
		}
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price( 'edit' ) ) );
		$shown   = (float) wc_get_price_to_display( $product, array( 'price' => $price ) );
		if ( $regular <= 0 || $shown >= $regular ) {
			return $html;
		}
		$role  = $this->matched;
		$roles = bafw_role_options( true );
		if ( '' === $role || ! isset( $roles[ $role ] ) ) {
			$mine = bafw_current_roles();
			$role = $mine ? reset( $mine ) : '';
		}
		$name = isset( $roles[ $role ] ) ? $roles[ $role ] : __( 'Your', 'bright-addons-for-woocommerce' );
		if ( 'guest' === $role ) {
			$name = __( 'Guest', 'bright-addons-for-woocommerce' );
		}
		$card = array(
			/* translators: %s: user role name, for example Wholesale */
			'label' => sprintf( __( '%s price', 'bright-addons-for-woocommerce' ), $name ),
			'icon'  => 'users',
			'badge' => true,
			'style' => 'card',
		);
		/**
		 * Role price card settings (Pro: label, icon, badge, style).
		 *
		 * @param array      $card    label, icon, badge, style.
		 * @param string     $name    Role name.
		 * @param WC_Product $product Product.
		 */
		$card = (array) apply_filters( 'bafw_role_price_card', $card, $name, $product );
		if ( 'none' === $card['style'] ) {
			return $html;
		}
		wp_enqueue_style( 'bafw-role-pricing', BAFW_URL . 'assets/css/modules/role-pricing.css', array( 'bafw-frontend' ), BAFW_VERSION );
		$save = (int) round( ( 1 - $shown / $regular ) * 100 );
		$out  = '<span class="bafw-role-card bafw-role-card--' . esc_attr( sanitize_html_class( (string) $card['style'] ) ) . '"><span class="bafw-role-card__head">';
		$out .= '' !== (string) $card['icon'] ? '<span class="bafw-role-card__icon" aria-hidden="true">' . wp_kses( bafw_icon( (string) $card['icon'] ), bafw_svg_kses() ) . '</span>' : '';
		$out .= '<span class="bafw-role-card__label">' . esc_html( str_replace( '{role}', $name, (string) $card['label'] ) ) . '</span>';
		/* translators: %d: percent saved */
		$out .= ! empty( $card['badge'] ) && $save > 0 ? '<span class="bafw-role-card__save">' . esc_html( sprintf( __( 'Save %d%%', 'bright-addons-for-woocommerce' ), $save ) ) . '</span>' : '';
		$out .= '</span><span class="bafw-role-card__prices"><ins>' . wp_kses_post( wc_price( $shown ) ) . '</ins> <del aria-hidden="true">' . wp_kses_post( wc_price( $regular ) ) . '</del>' . wp_kses_post( $product->get_price_suffix( $price ) ) . '</span></span>';
		return $out;
	}

	public function product_fields( $product ) {
		$rows = $product->get_meta( '_bafw_role_prices' );
		echo '<div class="form-field bafw-product-repeater"><p class="bafw-muted" style="margin:8px 12px">' . esc_html__( 'Prices for user roles. "Percent off" uses the regular price; for variable products it applies to each variation.', 'bright-addons-for-woocommerce' ) . '</p>';
		BAFW_Fields::repeater( '_bafw_role_prices', $this->product_columns(), is_array( $rows ) ? $rows : array(), __( 'Add role price', 'bright-addons-for-woocommerce' ) );
		echo '</div>';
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
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method; sanitize_rows() then cleans each column.
		$raw = isset( $_POST['_bafw_role_prices'] ) && is_array( $_POST['_bafw_role_prices'] ) ? map_deep( wp_unslash( $_POST['_bafw_role_prices'] ), 'wp_kses_post' ) : array();
		$product->update_meta_data( '_bafw_role_prices', BAFW_Fields::sanitize_rows( $raw, $this->product_columns() ) );
	}
}
