<?php
/**
 * Currency Switcher module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Show prices and take orders in other currencies at your own rates.
 */
class BAFW_Currency_Switcher extends BAFW_Module {

	const COOKIE = 'bafw_currency';

	/**
	 * Current currency code (cached for the request).
	 *
	 * @var string|null
	 */
	protected $current = null;

	/**
	 * Store currency.
	 *
	 * @var string
	 */
	protected $base = '';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'currency_switcher';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Currency Switcher', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Shoppers pick their currency. Prices, cart, shipping and orders use your own exchange rates.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'currency';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Pick the currency automatically from the shopper\'s country', 'bright-addons-for-woocommerce' ),
			__( 'Floating switcher on every page', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Repeater columns.
	 *
	 * @return array
	 */
	public function columns() {
		$codes = array();
		foreach ( get_woocommerce_currencies() as $code => $name ) {
			$codes[ $code ] = $code . ' - ' . $name;
		}
		return array(
			'code'     => array(
				'label'   => __( 'Currency', 'bright-addons-for-woocommerce' ),
				'type'    => 'select',
				'options' => $codes,
			),
			'rate'     => array(
				'label'       => __( 'Rate (1 store currency =)', 'bright-addons-for-woocommerce' ),
				'type'        => 'number',
				'step'        => 'any',
				'placeholder' => '0.92',
			),
			'decimals' => array(
				'label'   => __( 'Decimals', 'bright-addons-for-woocommerce' ),
				'type'    => 'number',
				'step'    => '1',
				'default' => '2',
				'width'   => '90px',
			),
			'position' => array(
				'label'   => __( 'Symbol position', 'bright-addons-for-woocommerce' ),
				'type'    => 'select',
				'options' => array(
					'left'        => __( 'Left', 'bright-addons-for-woocommerce' ),
					'right'       => __( 'Right', 'bright-addons-for-woocommerce' ),
					'left_space'  => __( 'Left with space', 'bright-addons-for-woocommerce' ),
					'right_space' => __( 'Right with space', 'bright-addons-for-woocommerce' ),
				),
			),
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
				'title'     => __( 'Extra currencies', 'bright-addons-for-woocommerce' ),
				'id'        => $this->opt( 'list' ),
				'type'      => 'bafw_repeater',
				'columns'   => is_admin() ? $this->columns() : array(),
				'default'   => array(),
				'add_label' => __( 'Add currency', 'bright-addons-for-woocommerce' ),
				'desc'      => sprintf(
					/* translators: %s: store currency */
					__( 'Your store currency is %s. Add as many currencies as you need. Check that your payment methods accept these currencies.', 'bright-addons-for-woocommerce' ),
					esc_html( get_option( 'woocommerce_currency' ) )
				),
			),
			array(
				'title'   => __( 'Switcher style', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'style' ),
				'type'    => 'select',
				'default' => 'dropdown',
				'options' => array(
					'dropdown' => __( 'Dropdown', 'bright-addons-for-woocommerce' ),
					'buttons'  => __( 'Buttons', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Place the switcher with the shortcode', 'bright-addons-for-woocommerce' ) . ' <code>[bafw_currency_switcher]</code>. ' . esc_html__( 'It also shows on the cart and checkout pages.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Most extra currencies.
	 *
	 * @return int
	 */
	public function max() {
		return 50;
	}

	/**
	 * Extra currencies: code => [ rate, decimals, position ].
	 *
	 * @return array
	 */
	public function currencies() {
		$out  = array();
		$base = get_option( 'woocommerce_currency' );
		foreach ( (array) get_option( $this->opt( 'list' ), array() ) as $row ) {
			if ( empty( $row['code'] ) || $row['code'] === $base || (float) $row['rate'] <= 0 || isset( $out[ $row['code'] ] ) ) {
				continue;
			}
			$out[ $row['code'] ] = array(
				'rate'     => (float) $row['rate'],
				'decimals' => '' === (string) $row['decimals'] ? 2 : min( 4, absint( $row['decimals'] ) ),
				'position' => in_array( $row['position'], array( 'left', 'right', 'left_space', 'right_space' ), true ) ? $row['position'] : 'left',
			);
			if ( count( $out ) >= $this->max() ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Start.
	 */
	public function init() {
		$this->base = (string) get_option( 'woocommerce_currency' );
		if ( ! $this->currencies() ) {
			add_shortcode( 'bafw_currency_switcher', '__return_empty_string' );
			return;
		}
		add_action( 'wp_loaded', array( $this, 'maybe_switch' ), 5 );
		add_shortcode( 'bafw_currency_switcher', array( $this, 'shortcode' ) );

		add_filter( 'woocommerce_currency', array( $this, 'currency' ), 9999 );
		add_filter( 'wc_get_price_decimals', array( $this, 'decimals' ), 9999 );
		add_filter( 'option_woocommerce_currency_pos', array( $this, 'position' ), 9999 );

		$price_hooks = array(
			'woocommerce_product_get_price',
			'woocommerce_product_get_regular_price',
			'woocommerce_product_get_sale_price',
			'woocommerce_product_variation_get_price',
			'woocommerce_product_variation_get_regular_price',
			'woocommerce_product_variation_get_sale_price',
			'woocommerce_variation_prices_price',
			'woocommerce_variation_prices_regular_price',
			'woocommerce_variation_prices_sale_price',
		);
		foreach ( $price_hooks as $hook ) {
			add_filter( $hook, array( $this, 'convert_price' ), 9999 );
		}
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'price_hash' ), 9999 );
		add_filter( 'woocommerce_package_rates', array( $this, 'shipping' ), 9999 );
		add_filter( 'woocommerce_shipping_free_shipping_instance_option', array( $this, 'free_shipping_min' ), 10, 2 );
		add_filter( 'woocommerce_coupon_get_amount', array( $this, 'coupon_amount' ), 9999, 2 );
		add_filter( 'woocommerce_coupon_get_minimum_amount', array( $this, 'convert_price' ), 9999 );
		add_filter( 'bafw_convert_amount', array( $this, 'convert_price' ) );
		add_filter( 'woocommerce_coupon_get_maximum_amount', array( $this, 'convert_price' ), 9999 );
		add_action( 'woocommerce_before_cart', array( $this, 'print_switcher' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'print_switcher' ), 5 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'block_switcher' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'block_switcher' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'note_rate' ) );
	}

	/**
	 * Whether this request is a shopper page (never admin screens or admin API calls).
	 *
	 * @return bool
	 */
	public function is_frontend() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( is_admin() && wp_doing_ajax() ) {
			$referer = wp_get_referer();
			if ( ! $referer || false !== strpos( $referer, '/wp-admin/' ) ) {
				return false;
			}
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
			return 0 === strpos( ltrim( $route, '/' ), 'wc/store' );
		}
		return true;
	}

	/**
	 * Chosen currency code.
	 *
	 * @return string
	 */
	public function current() {
		if ( null !== $this->current ) {
			return $this->current;
		}
		$list = $this->currencies();
		$code = '';
		if ( isset( $_COOKIE[ self::COOKIE ] ) ) {
			$code = strtoupper( sanitize_key( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) );
		}
		/**
		 * Chosen currency before validation (Pro picks one from the country).
		 *
		 * @param string $code Code from the cookie, or ''.
		 * @param array  $list Extra currencies.
		 */
		$code          = (string) apply_filters( 'bafw_currency_detect', $code, $list );
		$this->current = isset( $list[ $code ] ) ? $code : $this->base;
		return $this->current;
	}

	/**
	 * Settings of the current currency, or null for the store currency.
	 *
	 * @return array|null
	 */
	public function active() {
		if ( ! $this->is_frontend() ) {
			return null;
		}
		$list = $this->currencies();
		$code = $this->current();
		return isset( $list[ $code ] ) ? $list[ $code ] : null;
	}

	/**
	 * Switch from ?bafw_currency=EUR.
	 */
	public function maybe_switch() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A display preference, like a language switch; only known codes are accepted.
		if ( ! isset( $_GET['bafw_currency'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- As above.
		$code = strtoupper( sanitize_key( wp_unslash( $_GET['bafw_currency'] ) ) );
		$list = $this->currencies();
		if ( $code !== $this->base && ! isset( $list[ $code ] ) ) {
			return;
		}
		if ( ! headers_sent() ) {
			setcookie( self::COOKIE, $code, time() + 30 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
		}
		$_COOKIE[ self::COOKIE ] = $code;
		$this->current           = null;
		if ( WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		wp_safe_redirect( remove_query_arg( 'bafw_currency' ) );
		exit;
	}

	/**
	 * Currency code.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public function currency( $code ) {
		return $this->active() ? $this->current() : $code;
	}

	/**
	 * Decimals.
	 *
	 * @param int $decimals Decimals.
	 * @return int
	 */
	public function decimals( $decimals ) {
		$active = $this->active();
		return $active ? $active['decimals'] : $decimals;
	}

	/**
	 * Symbol position.
	 *
	 * @param string $pos Position.
	 * @return string
	 */
	public function position( $pos ) {
		$active = $this->active();
		return $active ? $active['position'] : $pos;
	}

	/**
	 * Convert an amount from the store currency.
	 *
	 * @param mixed $amount Amount.
	 * @return mixed
	 */
	public function convert_price( $amount ) {
		$active = $this->active();
		if ( ! $active || '' === $amount || null === $amount || ! is_numeric( $amount ) ) {
			return $amount;
		}
		return round( (float) $amount * $active['rate'], max( 2, $active['decimals'] ) );
	}

	/**
	 * Separate price cache per currency.
	 *
	 * @param array $hash Hash.
	 * @return array
	 */
	public function price_hash( $hash ) {
		$hash[] = 'bafw-cur:' . ( $this->active() ? $this->current() : $this->base );
		return $hash;
	}

	/**
	 * Shipping costs.
	 *
	 * @param WC_Shipping_Rate[] $rates Rates.
	 * @return array
	 */
	public function shipping( $rates ) {
		$active = $this->active();
		if ( ! $active ) {
			return $rates;
		}
		foreach ( $rates as $rate ) {
			$rate->set_cost( (float) $rate->get_cost() * $active['rate'] );
			$taxes = array();
			foreach ( (array) $rate->get_taxes() as $key => $tax ) {
				$taxes[ $key ] = (float) $tax * $active['rate'];
			}
			$rate->set_taxes( $taxes );
		}
		return $rates;
	}

	/**
	 * Free shipping minimum amount.
	 *
	 * @param mixed  $value Value.
	 * @param string $key   Option key.
	 * @return mixed
	 */
	public function free_shipping_min( $value, $key ) {
		return 'min_amount' === $key ? $this->convert_price( $value ) : $value;
	}

	/**
	 * Fixed coupon amounts.
	 *
	 * @param mixed     $amount Amount.
	 * @param WC_Coupon $coupon Coupon.
	 * @return mixed
	 */
	public function coupon_amount( $amount, $coupon ) {
		if ( $coupon instanceof WC_Coupon && $coupon->is_type( array( 'fixed_cart', 'fixed_product' ) ) ) {
			return $this->convert_price( $amount );
		}
		return $amount;
	}

	/**
	 * Note the rate on the order.
	 *
	 * @param WC_Order $order Order.
	 */
	public function note_rate( $order ) {
		$active = $this->active();
		if ( $active ) {
			$order->update_meta_data( '_bafw_currency_rate', $active['rate'] );
			$order->update_meta_data( '_bafw_base_currency', $this->base );
		}
	}

	/**
	 * Switcher markup.
	 *
	 * @param string $style dropdown or buttons.
	 * @return string
	 */
	public function switcher( $style = '' ) {
		$style   = $style ? $style : $this->get( 'style' );
		$codes   = array_merge( array( $this->base ), array_keys( $this->currencies() ) );
		$current = $this->current();
		$names   = get_woocommerce_currencies();
		$url     = remove_query_arg( 'bafw_currency' );
		/**
		 * What the switcher shows (Pro: flags, names, symbols).
		 *
		 * @param array $show flag, name, symbol (bool).
		 */
		$show  = (array) apply_filters(
			'bafw_currency_show',
			array(
				'flag'   => true,
				'name'   => false,
				'symbol' => true,
			)
		);
		$label = function ( $code, $in_menu ) use ( $names, $show ) {
			$html = '';
			$flag = ! empty( $show['flag'] ) ? self::flag_url( $code ) : '';
			if ( $flag ) {
				$html .= '<img class="bafw-currency__flag" src="' . esc_url( $flag ) . '" alt="" width="24" height="18" loading="lazy">';
			}
			$text  = $code . ( ! empty( $show['symbol'] ) ? ' (' . html_entity_decode( get_woocommerce_currency_symbol( $code ) ) . ')' : '' );
			$html .= '<span class="bafw-currency__code">' . esc_html( $text ) . '</span>';
			if ( $in_menu && ! empty( $show['name'] ) && isset( $names[ $code ] ) ) {
				$html .= '<span class="bafw-currency__name">' . esc_html( $names[ $code ] ) . '</span>';
			}
			return $html;
		};
		if ( 'buttons' === $style ) {
			$out = '<div class="bafw-currency bafw-currency--buttons" role="group" aria-label="' . esc_attr__( 'Currency', 'bright-addons-for-woocommerce' ) . '">';
			foreach ( $codes as $code ) {
				$out .= '<a class="bafw-currency__btn' . ( $code === $current ? ' is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'bafw_currency', $code, $url ) ) . '" rel="nofollow" title="' . esc_attr( isset( $names[ $code ] ) ? $names[ $code ] : $code ) . '"' . ( $code === $current ? ' aria-current="true"' : '' ) . '>' . $label( $code, false ) . '</a>';
			}
			return $out . '</div>';
		}
		$id   = 'bafw-cur-' . wp_unique_id();
		$out  = '<div class="bafw-currency bafw-currency--dropdown">';
		$out .= '<button type="button" class="bafw-currency__toggle" aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"><span class="screen-reader-text">' . esc_html__( 'Currency:', 'bright-addons-for-woocommerce' ) . ' </span>' . $label( $current, false ) . '<span class="bafw-currency__caret" aria-hidden="true">' . wp_kses( bafw_icon( 'next' ), bafw_svg_kses() ) . '</span></button>';
		$out .= '<ul class="bafw-currency__menu" id="' . esc_attr( $id ) . '" hidden>';
		foreach ( $codes as $code ) {
			$out .= '<li><a class="bafw-currency__opt' . ( $code === $current ? ' is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'bafw_currency', $code, $url ) ) . '" rel="nofollow"' . ( $code === $current ? ' aria-current="true"' : '' ) . '>' . $label( $code, true ) . '</a></li>';
		}
		return $out . '</ul></div>';
	}

	/**
	 * Flag image for a currency (MIT flag-icons), or empty.
	 *
	 * @param string $code Currency code.
	 * @return string
	 */
	public static function flag_url( $code ) {
		$map = array(
			'USD' => 'us', 'EUR' => 'eu', 'GBP' => 'gb', 'AUD' => 'au', 'CAD' => 'ca', 'NZD' => 'nz', 'JPY' => 'jp', 'CNY' => 'cn', 'INR' => 'in', 'BDT' => 'bd',
			'PKR' => 'pk', 'SGD' => 'sg', 'HKD' => 'hk', 'CHF' => 'ch', 'SEK' => 'se', 'NOK' => 'no', 'DKK' => 'dk', 'PLN' => 'pl', 'CZK' => 'cz', 'HUF' => 'hu',
			'RON' => 'ro', 'BGN' => 'bg', 'TRY' => 'tr', 'RUB' => 'ru', 'UAH' => 'ua', 'ZAR' => 'za', 'NGN' => 'ng', 'KES' => 'ke', 'EGP' => 'eg', 'MAD' => 'ma',
			'AED' => 'ae', 'SAR' => 'sa', 'QAR' => 'qa', 'KWD' => 'kw', 'BHD' => 'bh', 'OMR' => 'om', 'ILS' => 'il', 'BRL' => 'br', 'MXN' => 'mx', 'ARS' => 'ar',
			'CLP' => 'cl', 'COP' => 'co', 'PEN' => 'pe', 'KRW' => 'kr', 'TWD' => 'tw', 'THB' => 'th', 'VND' => 'vn', 'IDR' => 'id', 'MYR' => 'my', 'PHP' => 'ph',
			'LKR' => 'lk', 'NPR' => 'np', 'ISK' => 'is', 'GEL' => 'ge', 'KZT' => 'kz',
		); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.ArrayItemNoNewLine
		$code = strtoupper( (string) $code );
		return isset( $map[ $code ] ) ? BAFW_URL . 'assets/img/flags/' . $map[ $code ] . '.svg' : '';
	}

	/**
	 * [bafw_currency_switcher style="buttons"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'style' => '' ), $atts, 'bafw_currency_switcher' );
		$this->enqueue();
		return wp_kses( $this->switcher( in_array( $atts['style'], array( 'dropdown', 'buttons' ), true ) ? $atts['style'] : '' ), bafw_ui_kses() );
	}

	/**
	 * Classic cart and checkout.
	 */
	public function print_switcher() {
		$this->enqueue();
		echo wp_kses( '<div class="bafw-currency-wrap">' . $this->switcher() . '</div>', bafw_ui_kses() );
	}

	/**
	 * Block cart and checkout.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_switcher( $content ) {
		$this->enqueue();
		return wp_kses( '<div class="bafw-currency-wrap">' . $this->switcher() . '</div>', bafw_ui_kses() ) . $content;
	}
}
