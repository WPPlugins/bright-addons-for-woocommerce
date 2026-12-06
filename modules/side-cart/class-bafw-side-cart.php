<?php
/**
 * Side Cart + Free Shipping Bar module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slide-in cart and a free shipping progress bar.
 */
class BAFW_Side_Cart extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'side_cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Side Cart and Free Shipping Bar', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'A cart that slides in after Add to cart, with quantity buttons and a "spend X more for free shipping" bar.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'cart';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( '"You may also like" products inside the side cart', 'bright-addons-for-woocommerce' ),
			__( 'Coupon field in the side cart', 'bright-addons-for-woocommerce' ),
			__( 'Left or right side, your color, bar on product pages', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Open after Add to cart', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Slide the cart in when a product is added', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'auto_open' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Floating cart button', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show a round cart button with the item count in the corner', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'button' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Title', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'title' ),
				'type'    => 'text',
				'default' => __( 'Your cart', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Free shipping bar', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show how much more is needed for free shipping (side cart and cart page)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'bar' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'             => __( 'Free shipping from', 'bright-addons-for-woocommerce' ),
				'desc'              => __( 'Empty = use the minimum amount of your Free shipping method.', 'bright-addons-for-woocommerce' ),
				'id'                => $this->opt( 'threshold' ),
				'type'              => 'number',
				'default'           => '',
				'css'               => 'width:8em;',
				'custom_attributes' => array( 'min' => '0', 'step' => 'any' ),
			),
			array(
				'title'   => __( 'Bar text', 'bright-addons-for-woocommerce' ),
				'desc'    => __( '{amount} is replaced with the amount left.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'bar_text' ),
				'type'    => 'text',
				'default' => __( 'Spend {amount} more for free shipping!', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Done text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'bar_done' ),
				'type'    => 'text',
				'default' => __( 'You get free shipping!', 'bright-addons-for-woocommerce' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Any link with the class "bafw-open-cart" (for example your header cart icon) opens the side cart.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'wp_footer', array( $this, 'drawer' ), 20 );
		add_action( 'wc_ajax_bafw_side_cart', array( $this, 'ajax_html' ) );
		add_action( 'wc_ajax_bafw_side_cart_qty', array( $this, 'ajax_qty' ) );
		if ( $this->on( 'bar' ) ) {
			add_action( 'woocommerce_before_cart', array( $this, 'cart_page_bar' ) );
			add_filter( 'render_block_woocommerce/cart', array( $this, 'block_cart_bar' ) );
		}
	}

	/**
	 * Whether to show on this page.
	 *
	 * @return bool
	 */
	protected function show_here() {
		return ! is_cart() && ! is_checkout();
	}

	/**
	 * Script.
	 */
	public function assets() {
		if ( $this->on( 'bar' ) && is_cart() ) {
			$this->enqueue();
		}
		if ( ! $this->show_here() ) {
			return;
		}
		$this->enqueue(
			array(
				'html'     => bafw_ajax_url( 'side_cart' ),
				'qty'      => bafw_ajax_url( 'side_cart_qty' ),
				'nonce'    => wp_create_nonce( 'bafw-side-cart' ),
				'autoOpen' => $this->on( 'auto_open' ),
			),
			'bafwSideCart'
		);
	}

	/**
	 * Free shipping threshold in the current currency, or 0.
	 *
	 * @return float
	 */
	public function threshold() {
		$value = (string) $this->get( 'threshold' );
		if ( '' === $value ) {
			$value = (string) get_transient( 'bafw_free_ship_min' );
			if ( '' === $value ) {
				$value = '0';
				$zones = WC_Shipping_Zones::get_zones();
				$zones[] = array( 'zone_id' => 0 );
				foreach ( $zones as $zone_data ) {
					$zone = new WC_Shipping_Zone( $zone_data['zone_id'] );
					foreach ( $zone->get_shipping_methods( true ) as $method ) {
						if ( 'free_shipping' === $method->id && in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either' ), true ) && (float) $method->get_option( 'min_amount' ) > 0 ) {
							$value = (string) $method->get_option( 'min_amount' );
							break 2;
						}
					}
				}
				set_transient( 'bafw_free_ship_min', $value, HOUR_IN_SECONDS );
			}
		}
		/**
		 * Amount in the store currency converted to the shopper's currency.
		 *
		 * @param float $amount Amount.
		 */
		return (float) apply_filters( 'bafw_convert_amount', (float) $value );
	}

	/**
	 * Free shipping bar markup.
	 *
	 * @return string
	 */
	public function bar() {
		$goal = $this->threshold();
		if ( $goal <= 0 || ! WC()->cart ) {
			return '';
		}
		$total   = (float) WC()->cart->get_displayed_subtotal();
		$percent = min( 100, max( 0, $total / $goal * 100 ) );
		$left    = max( 0, $goal - $total );
		$text    = $left > 0 ? str_replace( '{amount}', wp_strip_all_tags( wc_price( $left ) ), (string) $this->get( 'bar_text' ) ) : (string) $this->get( 'bar_done' );
		return '<div class="bafw-ship-bar' . ( $left > 0 ? '' : ' is-done' ) . '"><p class="bafw-ship-bar__text"><span class="bafw-ship-bar__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'truck' ), bafw_svg_kses() ) . '</span><span>' . esc_html( $text ) . '</span></p><div class="bafw-ship-bar__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) round( $percent ) ) . '"><span style="width:' . esc_attr( (string) round( $percent, 1 ) ) . '%"></span></div></div>';
	}

	/**
	 * Drawer body markup.
	 *
	 * @return string
	 */
	public function body() {
		$cart = WC()->cart;
		if ( ! $cart || $cart->is_empty() ) {
			return '<div class="bafw-sc__empty"><p>' . esc_html__( 'Your cart is empty.', 'bright-addons-for-woocommerce' ) . '</p><a class="button" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Start shopping', 'bright-addons-for-woocommerce' ) . '</a></div>';
		}
		$out = $this->on( 'bar' ) ? $this->bar() : '';
		$out .= '<ul class="bafw-sc__items">';
		foreach ( $cart->get_cart() as $key => $item ) {
			$product = $item['data'];
			if ( ! $product instanceof WC_Product || ! $product->exists() || $item['quantity'] <= 0 ) {
				continue;
			}
			$link  = $product->is_visible() ? $product->get_permalink( $item ) : '';
			$name  = apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $item, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
			$out  .= '<li class="bafw-sc__item" data-key="' . esc_attr( $key ) . '">';
			$out  .= '<span class="bafw-sc__img">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</span>';
			$out  .= '<span class="bafw-sc__info">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . wp_kses_post( $name ) . '</a>' : wp_kses_post( $name ) );
			$out  .= wp_kses_post( wc_get_formatted_cart_item_data( $item ) );
			$out  .= '<span class="bafw-sc__price">' . wp_kses_post( $cart->get_product_price( $product ) ) . '</span>';
			$sold  = $product->is_sold_individually();
			$out  .= '<span class="bafw-sc__qty">';
			if ( ! $sold ) {
				$out .= '<button type="button" class="bafw-sc__minus" aria-label="' . esc_attr__( 'Decrease quantity', 'bright-addons-for-woocommerce' ) . '">&minus;</button>';
			}
			$out .= '<span class="bafw-sc__num">' . esc_html( (string) $item['quantity'] ) . '</span>';
			if ( ! $sold ) {
				$out .= '<button type="button" class="bafw-sc__plus" aria-label="' . esc_attr__( 'Increase quantity', 'bright-addons-for-woocommerce' ) . '">+</button>';
			}
			$out .= '</span></span>';
			$out .= '<span class="bafw-sc__line">' . wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ) . '<button type="button" class="bafw-sc__remove" aria-label="' . esc_attr( sprintf( /* translators: %s: product */ __( 'Remove %s', 'bright-addons-for-woocommerce' ), wp_strip_all_tags( $name ) ) ) . '">' . wp_kses( bafw_icon( 'trash' ), bafw_svg_kses() ) . '</button></span>';
			$out .= '</li>';
		}
		$out .= '</ul>';
		/**
		 * Inside the side cart, after the items (Pro: suggestions and coupon).
		 *
		 * @param string $html HTML.
		 */
		$out .= (string) apply_filters( 'bafw_side_cart_after_items', '' );
		$out .= '<div class="bafw-sc__foot">';
		foreach ( $cart->get_fees() as $fee ) {
			$out .= '<p class="bafw-sc__row"><span>' . esc_html( $fee->name ) . '</span><span>' . wp_kses_post( wc_price( $fee->total ) ) . '</span></p>';
		}
		$out .= '<p class="bafw-sc__row bafw-sc__subtotal"><span>' . esc_html__( 'Subtotal', 'bright-addons-for-woocommerce' ) . '</span><strong>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</strong></p>';
		$out .= '<div class="bafw-sc__buttons"><a class="button alt bafw-sc__checkout" href="' . esc_url( wc_get_checkout_url() ) . '"><span class="bafw-sc__btn-icon" aria-hidden="true">' . wp_kses( bafw_icon( 'lock' ), bafw_svg_kses() ) . '</span>' . esc_html__( 'Checkout', 'bright-addons-for-woocommerce' ) . '</a><a class="button bafw-sc__view" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'bright-addons-for-woocommerce' ) . '</a></div>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Drawer shell in the footer.
	 */
	public function drawer() {
		if ( ! $this->show_here() || ! WC()->cart ) {
			return;
		}
		/**
		 * Drawer classes (Pro: side).
		 *
		 * @param string $classes Classes.
		 */
		$classes = (string) apply_filters( 'bafw_side_cart_class', 'bafw-sc--right' );
		$count   = WC()->cart->get_cart_contents_count();
		/**
		 * Floating cart button icon (Pro: cart, bag or basket).
		 *
		 * @param string $icon Icon name.
		 */
		$icon = (string) apply_filters( 'bafw_side_cart_icon', 'cart' );
		/**
		 * Floating cart button classes (Pro: corner).
		 *
		 * @param string $classes Classes.
		 */
		$toggle = (string) apply_filters( 'bafw_side_cart_toggle_class', 'bafw-sc-toggle bafw-open-cart' );
		?>
		<div class="bafw-sc <?php echo esc_attr( $classes ); ?>" hidden>
			<div class="bafw-sc__overlay" data-bafw-sc-close></div>
			<aside class="bafw-sc__panel" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $this->get( 'title' ) ); ?>" tabindex="-1">
				<div class="bafw-sc__head">
					<h2><?php echo esc_html( $this->get( 'title' ) ); ?> <span class="bafw-sc__count" data-bafw-count="cart"><?php echo esc_html( (string) $count ); ?></span></h2>
					<button type="button" class="bafw-sc__close" data-bafw-sc-close aria-label="<?php esc_attr_e( 'Close', 'bright-addons-for-woocommerce' ); ?>"><?php echo wp_kses( bafw_icon( 'close' ), bafw_svg_kses() ); ?></button>
				</div>
				<div class="bafw-sc__body"></div>
			</aside>
		</div>
		<?php if ( $this->on( 'button' ) ) : ?>
			<button type="button" class="<?php echo esc_attr( $toggle ); ?>" aria-label="<?php esc_attr_e( 'Open cart', 'bright-addons-for-woocommerce' ); ?>">
				<?php echo wp_kses( bafw_icon( $icon ), bafw_svg_kses() ); ?>
				<span class="bafw-sc-toggle__count" data-bafw-count="cart"><?php echo esc_html( (string) $count ); ?></span>
			</button>
		<?php endif; ?>
		<?php
	}

	/**
	 * Response with the drawer body.
	 */
	protected function respond() {
		WC()->cart->calculate_totals();
		wp_send_json_success(
			array(
				'html'  => $this->body(),
				'count' => WC()->cart->get_cart_contents_count(),
			)
		);
	}

	/**
	 * AJAX: drawer body.
	 */
	public function ajax_html() {
		$this->respond();
	}

	/**
	 * AJAX: change a quantity (0 removes).
	 */
	public function ajax_qty() {
		check_ajax_referer( 'bafw-side-cart', 'nonce' );
		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$qty  = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;
		$item = $key ? WC()->cart->get_cart_item( $key ) : array();
		if ( ! $item ) {
			$this->respond();
		}
		if ( 0 === $qty ) {
			WC()->cart->remove_cart_item( $key );
		} elseif ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, applied on purpose.
			WC()->cart->set_quantity( $key, $qty, true );
		}
		$errors = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$errors[] = wp_strip_all_tags( $notice['notice'] );
		}
		wc_clear_notices();
		WC()->cart->calculate_totals();
		wp_send_json_success(
			array(
				'html'    => $this->body(),
				'count'   => WC()->cart->get_cart_contents_count(),
				'message' => implode( ' ', $errors ),
			)
		);
	}

	/**
	 * Classic cart page bar.
	 */
	public function cart_page_bar() {
		echo wp_kses( $this->bar(), bafw_ui_kses() );
	}

	/**
	 * Block cart page bar.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_cart_bar( $content ) {
		return wp_kses( $this->bar(), bafw_ui_kses() ) . $content;
	}
}
