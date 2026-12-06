<?php
/**
 * Catalog Mode + Request a Quote module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hide prices or Add to cart, and take quote requests instead.
 */
class BAFW_Catalog_Mode extends BAFW_Module {

	const CPT = 'bafw_quote';

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'catalog_mode';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Catalog Mode and Request a Quote', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Hide prices or Add to cart (for everyone or only guests) and let shoppers send a quote request instead.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'lock';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Quote list: request several products at once', 'bright-addons-for-woocommerce' ),
			__( 'Turn a quote into an order with a payment link', 'bright-addons-for-woocommerce' ),
			__( 'Catalog mode only for chosen categories', 'bright-addons-for-woocommerce' ),
			__( 'Quote form builder: add, edit, reorder and switch fields', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Applies to', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'who' ),
				'type'    => 'select',
				'default' => 'guests',
				'options' => array(
					'guests'   => __( 'Guests only (logged-in customers shop as usual)', 'bright-addons-for-woocommerce' ),
					'everyone' => __( 'Everyone', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Hide prices', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'hide_price' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Text instead of the price', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'price_text' ),
				'type'    => 'text',
				'default' => __( 'Log in to see prices', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Link the text to the login page', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'price_link' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Hide Add to cart', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Products can not be bought (hiding prices also does this)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'hide_cart' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Request a quote button', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show a "Request a quote" button where Add to cart was', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'quote' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'quote_text' ),
				'type'    => 'text',
				'default' => __( 'Request a quote', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Send requests to', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Empty = the site admin email.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'email' ),
				'type'    => 'email',
				'default' => '',
			),
			array(
				'title'   => __( 'Thank you message', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'thanks' ),
				'type'    => 'text',
				'default' => __( 'Thank you! We will reply with a quote soon.', 'bright-addons-for-woocommerce' ),
			),
		);
	}

	/**
	 * Quote records are kept even while the module is off.
	 */
	public function always() {
		add_action( 'init', array( $this, 'register_cpt' ), 20 );
		if ( did_action( 'init' ) ) {
			$this->register_cpt();
		}
	}

	/**
	 * Quote post type (private, admin only).
	 */
	public function register_cpt() {
		if ( post_type_exists( self::CPT ) ) {
			return;
		}
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Quote requests', 'bright-addons-for-woocommerce' ),
					'singular_name' => __( 'Quote request', 'bright-addons-for-woocommerce' ),
					'menu_name'     => __( 'Quotes', 'bright-addons-for-woocommerce' ),
					'edit_item'     => __( 'Quote request', 'bright-addons-for-woocommerce' ),
					'not_found'     => __( 'No quote requests yet.', 'bright-addons-for-woocommerce' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => bafw_module_enabled( 'catalog_mode' ) ? 'woocommerce' : false,
				'supports'        => array( 'title' ),
				'capability_type' => 'shop_order',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'add_meta_boxes_' . self::CPT, array( $this, 'meta_box' ) );
		add_action( 'save_post_' . self::CPT, array( $this, 'save_admin' ), 10, 2 );
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 9999, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'purchasable' ), 9999, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'purchasable' ), 9999, 2 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_quote' ), 31 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_single_quote' ) );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_single_quote' ) );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'loop_link' ), 9999, 2 );
		add_filter( 'render_block_woocommerce/product-button', array( $this, 'block_loop_button' ), 20, 3 );
		add_action( 'wc_ajax_bafw_quote_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_footer', array( $this, 'form_template' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 20 );
	}

	/**
	 * Whether catalog mode applies to a product for this visitor.
	 *
	 * @param WC_Product|null $product Product.
	 * @return bool
	 */
	public function applies( $product = null ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( 'guests' === $this->get( 'who' ) && is_user_logged_in() ) {
			return false;
		}
		if ( $product instanceof WC_Product ) {
			$source = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
			if ( $source && 'yes' === $source->get_meta( '_bafw_catalog_exclude' ) ) {
				return false;
			}
		}
		/**
		 * Whether catalog mode applies (Pro: categories).
		 *
		 * @param bool            $applies Applies.
		 * @param WC_Product|null $product Product.
		 */
		return (bool) apply_filters( 'bafw_catalog_applies', true, $product );
	}

	/**
	 * Hidden price.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function price_html( $html, $product ) {
		if ( ! $this->on( 'hide_price' ) || ! $this->applies( $product ) ) {
			return $html;
		}
		$text = (string) $this->get( 'price_text' );
		if ( '' === $text ) {
			return '';
		}
		if ( $this->on( 'price_link' ) && ! is_user_logged_in() ) {
			return '<a class="bafw-catalog-price" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html( $text ) . '</a>';
		}
		return '<span class="bafw-catalog-price">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Not purchasable.
	 *
	 * @param bool       $purchasable Purchasable.
	 * @param WC_Product $product     Product.
	 * @return bool
	 */
	public function purchasable( $purchasable, $product ) {
		if ( ( $this->on( 'hide_cart' ) || $this->on( 'hide_price' ) ) && $this->applies( $product ) ) {
			return false;
		}
		return $purchasable;
	}

	/**
	 * Quote button markup.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $class   Extra class.
	 * @return string
	 */
	public function quote_button( $product, $class = '' ) {
		if ( ! $this->on( 'quote' ) || ! $product instanceof WC_Product ) {
			return '';
		}
		/**
		 * Quote button (Pro: "Add to quote list").
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 * @param string     $class   Class.
		 */
		return (string) apply_filters(
			'bafw_quote_button',
			'<button type="button" class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', (array) apply_filters( 'bafw_quote_button_classes', array( 'button', 'bafw-quote-btn', 'bafw-quote-btn--outline' ) ) ) ) . ' ' . $class ) . '" data-product="' . esc_attr( (string) $product->get_id() ) . '" data-name="' . esc_attr( $product->get_name() ) . '" data-image="' . esc_url( (string) wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ) . '"><span class="bafw-quote-btn__icon" aria-hidden="true">' . wp_kses( bafw_icon( 'file' ), bafw_svg_kses() ) . '</span><span>' . esc_html( $this->get( 'quote_text' ) ) . '</span></button>',
			$product,
			$class
		);
	}

	/**
	 * Classic product page.
	 */
	public function single_quote() {
		global $product;
		if ( wp_is_block_theme() || ! $product instanceof WC_Product || ! $this->applies( $product ) ) {
			return;
		}
		echo wp_kses( $this->quote_button( $product, 'bafw-quote-btn--single' ), bafw_ui_kses() );
	}

	/**
	 * Block product page.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function block_single_quote( $content ) {
		if ( ! is_product() ) {
			return $content;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || ! $this->applies( $product ) || ! BAFW_Buttons::once( 'quote_single', $product->get_id() ) ) {
			return $content;
		}
		return $content . wp_kses( $this->quote_button( $product, 'bafw-quote-btn--single' ), bafw_ui_kses() );
	}

	/**
	 * Shop loops (classic).
	 *
	 * @param string     $link    Link.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_link( $link, $product ) {
		if ( ! $this->applies( $product ) || ! ( $this->on( 'hide_cart' ) || $this->on( 'hide_price' ) ) ) {
			return $link;
		}
		return $this->quote_button( $product, 'bafw-quote-btn--loop' );
	}

	/**
	 * Shop loops (blocks).
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block_loop_button( $content, $block, $instance = null ) {
		$id      = ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) ? absint( $instance->context['postId'] ) : 0;
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || ! $this->applies( $product ) || ! ( $this->on( 'hide_cart' ) || $this->on( 'hide_price' ) ) ) {
			return $content;
		}
		// Keep our other buttons (wishlist, compare) that are appended after WooCommerce's button.
		$extra = '';
		$pos   = strpos( $content, '<div class="bafw-' );
		if ( false !== $pos ) {
			$extra = substr( $content, $pos );
		}
		return '<div class="wp-block-button bafw-quote-wrap">' . $this->quote_button( $product, 'bafw-quote-btn--loop' ) . '</div>' . $extra;
	}

	/**
	 * Script.
	 */
	public function assets() {
		if ( ! $this->on( 'quote' ) || ! $this->applies() ) {
			return;
		}
		$this->enqueue(
			array(
				'endpoint' => bafw_ajax_url( 'quote_submit' ),
				'nonce'    => wp_create_nonce( 'bafw-quote' ),
				'title'    => $this->get( 'quote_text' ),
			),
			'bafwQuote'
		);
	}

	/**
	 * Form markup (copied into the popup).
	 */
	public function form_template() {
		if ( ! $this->on( 'quote' ) || ! $this->applies() || is_admin() ) {
			return;
		}
		$user   = wp_get_current_user();
		$fields = $this->form_fields();
		?>
		<template id="bafw-quote-form">
			<form class="bafw-quote-form" novalidate>
				<h2 class="bafw-quote-form__title"><?php echo esc_html( $this->get( 'quote_text' ) ); ?></h2>
				<input type="hidden" name="product" value="">
				<p class="bafw-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'bright-addons-for-woocommerce' ); ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
				<div class="bafw-quote-form__wrap">
					<div class="bafw-quote-form__aside"><span class="bafw-quote-form__img"></span><p class="bafw-quote-form__product"></p></div>
					<div class="bafw-quote-form__main">
						<p><label><?php esc_html_e( 'Name', 'bright-addons-for-woocommerce' ); ?> <abbr class="required">*</abbr><input type="text" name="name" required autocomplete="name" placeholder="<?php esc_attr_e( 'Your name', 'bright-addons-for-woocommerce' ); ?>" value="<?php echo esc_attr( $user->exists() ? $user->display_name : '' ); ?>"></label></p>
						<p><label><?php esc_html_e( 'Email', 'bright-addons-for-woocommerce' ); ?> <abbr class="required">*</abbr><input type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Your email address', 'bright-addons-for-woocommerce' ); ?>" value="<?php echo esc_attr( $user->exists() ? $user->user_email : '' ); ?>"></label></p>
						<?php
						$custom = $this->custom_fields();
						if ( $custom ) {
							echo '<div class="bafw-quote-form__grid bafw-quote-form__custom">';
							foreach ( $custom as $field ) {
								echo wp_kses( $this->field_html( $field ), bafw_ui_kses() );
							}
							echo '</div>';
						} else {
							?>
						<?php if ( ! empty( $fields['company'] ) ) : ?>
								<p><label><?php esc_html_e( 'Company', 'bright-addons-for-woocommerce' ); ?><input type="text" name="company" autocomplete="organization"></label></p>
							<?php endif; ?>
							<?php if ( ! empty( $fields['phone'] ) || ! empty( $fields['qty'] ) ) : ?>
								<div class="bafw-quote-form__grid">
									<?php if ( ! empty( $fields['phone'] ) ) : ?>
										<p><label><?php esc_html_e( 'Phone', 'bright-addons-for-woocommerce' ); ?><input type="tel" name="phone" autocomplete="tel"></label></p>
									<?php endif; ?>
									<?php if ( ! empty( $fields['qty'] ) ) : ?>
										<p><label><?php esc_html_e( 'Quantity', 'bright-addons-for-woocommerce' ); ?><input type="number" name="qty" min="1" value="1"></label></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<?php if ( ! empty( $fields['message'] ) ) : ?>
								<p><label><?php esc_html_e( 'Message', 'bright-addons-for-woocommerce' ); ?><textarea name="message" rows="3" placeholder="<?php esc_attr_e( 'Tell us your requirements', 'bright-addons-for-woocommerce' ); ?>"></textarea></label></p>
							<?php endif; ?>
							<?php
						}
						?>
						<p class="bafw-quote-form__error" role="alert" hidden></p>
						<button type="submit" class="button alt bafw-quote-form__send"><span class="bafw-quote-btn__icon" aria-hidden="true"><?php echo wp_kses( bafw_icon( 'send' ), bafw_svg_kses() ); ?></span><?php esc_html_e( 'Send quote request', 'bright-addons-for-woocommerce' ); ?></button>
					</div>
				</div>
			</form>
		</template>
		<?php
	}

	/**
	 * Quote form fields from the form builder (Pro). Empty = the standard form.
	 * Each field: key, label, type (text, email, phone, quantity, message, textarea, number, select, checkbox, date),
	 * required, options (list), placeholder, width (full or half).
	 *
	 * @return array
	 */
	public function custom_fields() {
		/**
		 * Quote form builder fields.
		 *
		 * @param array $fields Fields.
		 */
		$fields = (array) apply_filters( 'bafw_quote_custom_fields', array() );
		$out    = array();
		foreach ( $fields as $field ) {
			if ( empty( $field['key'] ) || empty( $field['label'] ) || empty( $field['type'] ) ) {
				continue;
			}
			$out[] = wp_parse_args(
				$field,
				array(
					'required'    => false,
					'options'     => array(),
					'placeholder' => '',
					'width'       => 'full',
				)
			);
		}
		return $out;
	}

	/**
	 * Input name for a builder field (built-in fields keep their names).
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function field_name( $field ) {
		$map = array(
			'phone'    => 'phone',
			'quantity' => 'qty',
			'message'  => 'message',
		);
		return isset( $map[ $field['type'] ] ) ? $map[ $field['type'] ] : 'bafw_q_' . sanitize_key( $field['key'] );
	}

	/**
	 * One builder field.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	protected function field_html( $field ) {
		$name  = $this->field_name( $field );
		$req   = ! empty( $field['required'] );
		$attrs = ' name="' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . ( '' !== $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '' );
		$label = esc_html( $field['label'] ) . ( $req ? ' <abbr class="required">*</abbr>' : '' );
		$wide  = 'half' === $field['width'] ? '' : ' bafw-quote-form__full';
		switch ( $field['type'] ) {
			case 'message':
			case 'textarea':
				$input = '<textarea rows="3"' . $attrs . '></textarea>';
				break;
			case 'select':
				$input = '<select' . $attrs . '><option value="">' . esc_html__( 'Choose...', 'bright-addons-for-woocommerce' ) . '</option>';
				foreach ( (array) $field['options'] as $option ) {
					$input .= '<option value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</option>';
				}
				$input .= '</select>';
				break;
			case 'checkbox':
				return '<p class="bafw-quote-form__check' . $wide . '"><label><input type="checkbox" value="1"' . $attrs . '> ' . $label . '</label></p>';
			case 'quantity':
				$input = '<input type="number" min="1" value="1"' . $attrs . '>';
				break;
			case 'number':
				$input = '<input type="number" step="any"' . $attrs . '>';
				break;
			case 'phone':
				$input = '<input type="tel" autocomplete="tel"' . $attrs . '>';
				break;
			case 'email':
				$input = '<input type="email"' . $attrs . '>';
				break;
			case 'date':
				$input = '<input type="date"' . $attrs . '>';
				break;
			default:
				$input = '<input type="text"' . $attrs . '>';
		}
		return '<p class="' . esc_attr( trim( $wide ) ) . '"><label>' . $label . $input . '</label></p>';
	}

	/**
	 * Read the builder fields from the request: label => value. Sends an error when a required field is empty.
	 *
	 * @return array
	 */
	protected function posted_custom() {
		$out = array();
		$nonce_value = isset( $_POST['nonce'] ) ? sanitize_key( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-quote' ) ) {
			return $out;
		}
		foreach ( $this->custom_fields() as $field ) {
			if ( in_array( $field['type'], array( 'phone', 'quantity', 'message' ), true ) ) {
				$name = $this->field_name( $field );
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in ajax_submit().
				$raw  = isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
				if ( ! empty( $field['required'] ) && '' === trim( $raw ) ) {
					/* translators: %s: field label */
					wp_send_json_error( array( 'message' => sprintf( __( 'Please fill in: %s', 'bright-addons-for-woocommerce' ), $field['label'] ) ), 400 );
				}
				continue;
			}
			$name = $this->field_name( $field );
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in ajax_submit().
			if ( 'textarea' === $field['type'] ) {
				$value = isset( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
			} elseif ( 'email' === $field['type'] ) {
				$value = isset( $_POST[ $name ] ) ? sanitize_email( wp_unslash( $_POST[ $name ] ) ) : '';
			} elseif ( 'checkbox' === $field['type'] ) {
				$value = ! empty( $_POST[ $name ] ) ? __( 'Yes', 'bright-addons-for-woocommerce' ) : '';
			} else {
				$value = isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
			}
			// phpcs:enable
			if ( 'select' === $field['type'] && '' !== $value && ! in_array( $value, (array) $field['options'], true ) ) {
				$value = '';
			}
			if ( 'number' === $field['type'] && '' !== $value ) {
				$value = (string) (float) $value;
			}
			if ( 'date' === $field['type'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				$value = '';
			}
			if ( ! empty( $field['required'] ) && '' === trim( $value ) ) {
				/* translators: %s: field label */
				wp_send_json_error( array( 'message' => sprintf( __( 'Please fill in: %s', 'bright-addons-for-woocommerce' ), $field['label'] ) ), 400 );
			}
			if ( '' !== $value ) {
				$out[ mb_substr( $field['label'], 0, 80 ) ] = mb_substr( $value, 0, 1000 );
			}
		}
		return $out;
	}

	/**
	 * Save a request.
	 */
	/**
	 * Optional form fields (Pro: choose them, add Company).
	 *
	 * @return array field => bool
	 */
	public function form_fields() {
		return (array) apply_filters(
			'bafw_quote_fields',
			array(
				'phone'   => true,
				'qty'     => true,
				'message' => true,
				'company' => false,
			)
		);
	}

	public function ajax_submit() {
		check_ajax_referer( 'bafw-quote', 'nonce' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_success( array( 'message' => $this->get( 'thanks' ) ) );
		}
		if ( ! bafw_rate_ok( 'quote', 5, 15 * MINUTE_IN_SECONDS ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'bright-addons-for-woocommerce' ) ), 429 );
		}
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$fields  = $this->form_fields();
		$company = ! empty( $fields['company'] ) && isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
		if ( '' !== $company ) {
			/* translators: %s: company name */
			$message = trim( sprintf( __( 'Company: %s', 'bright-addons-for-woocommerce' ), mb_substr( $company, 0, 120 ) ) . "\n" . $message );
		}
		$items   = array();
		if ( isset( $_POST['items'] ) ) {
			$raw = json_decode( sanitize_text_field( wp_unslash( $_POST['items'] ) ), true );
			foreach ( is_array( $raw ) ? array_slice( $raw, 0, 30 ) : array() as $row ) {
				$items[] = array(
					'product' => isset( $row['product'] ) ? absint( $row['product'] ) : 0,
					'qty'     => isset( $row['qty'] ) ? max( 1, absint( $row['qty'] ) ) : 1,
				);
			}
		} else {
			$items[] = array(
				'product' => isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0,
				'qty'     => isset( $_POST['qty'] ) ? max( 1, absint( $_POST['qty'] ) ) : 1,
			);
		}
		// phpcs:enable
		if ( '' === $name || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your name and a valid email.', 'bright-addons-for-woocommerce' ) ), 400 );
		}
		$extra = $this->custom_fields() ? $this->posted_custom() : array();
		$clean = array();
		foreach ( $items as $row ) {
			$product = $row['product'] ? wc_get_product( $row['product'] ) : null;
			if ( bafw_product_is_public( $product ) ) {
				$clean[] = array(
					'product' => $product->get_id(),
					'qty'     => min( 100000, $row['qty'] ),
				);
			}
		}
		if ( ! $clean ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available.', 'bright-addons-for-woocommerce' ) ), 400 );
		}
		$this->save_quote( $name, $email, $phone, $message, $clean, $extra );
		wp_send_json_success( array( 'message' => $this->get( 'thanks' ) ) );
	}

	/**
	 * Store a quote and email the shop.
	 *
	 * @param string $name    Name.
	 * @param string $email   Email.
	 * @param string $phone   Phone.
	 * @param string $message Message.
	 * @param array  $items   Items.
	 * @param array  $extra   Form builder answers: label => value.
	 * @return int Post id.
	 */
	public function save_quote( $name, $email, $phone, $message, $items, $extra = array() ) {
		$first = wc_get_product( $items[0]['product'] );
		$title = sprintf( /* translators: 1: name, 2: product */ __( '%1$s: %2$s', 'bright-addons-for-woocommerce' ), $name, $first ? $first->get_name() : '' );
		if ( count( $items ) > 1 ) {
			/* translators: %d: more products */
			$title .= ' ' . sprintf( __( '+ %d more', 'bright-addons-for-woocommerce' ), count( $items ) - 1 );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_bafw_quote', compact( 'name', 'email', 'phone', 'message', 'items', 'extra' ) );
		update_post_meta( $id, '_bafw_quote_status', 'new' );

		$rows = '';
		foreach ( $items as $row ) {
			$p     = wc_get_product( $row['product'] );
			$rows .= '<tr><td style="padding:6px;border:1px solid #eee">' . esc_html( $p ? $p->get_name() : '#' . $row['product'] ) . '</td><td style="padding:6px;border:1px solid #eee">' . esc_html( (string) $row['qty'] ) . '</td></tr>';
		}
		$html  = '<p>' . esc_html__( 'A new quote request:', 'bright-addons-for-woocommerce' ) . '</p>';
		$html .= '<p><strong>' . esc_html( $name ) . '</strong><br>' . esc_html( $email ) . ( $phone ? '<br>' . esc_html( $phone ) : '' ) . '</p>';
		$html .= '<table cellspacing="0" style="border-collapse:collapse">' . $rows . '</table>';
		$html .= $message ? '<p>' . nl2br( esc_html( $message ) ) . '</p>' : '';
		foreach ( (array) $extra as $label => $value ) {
			$html .= '<p><strong>' . esc_html( (string) $label ) . ':</strong> ' . nl2br( esc_html( (string) $value ) ) . '</p>';
		}
		$html .= '<p><a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '">' . esc_html__( 'Open the request', 'bright-addons-for-woocommerce' ) . '</a></p>';
		$to    = is_email( $this->get( 'email' ) ) ? $this->get( 'email' ) : get_option( 'admin_email' );
		bafw_mail( $to, sprintf( /* translators: %s: name */ __( 'New quote request from %s', 'bright-addons-for-woocommerce' ), $name ), __( 'New quote request', 'bright-addons-for-woocommerce' ), $html );
		/**
		 * After a quote request is saved.
		 *
		 * @param int $id Quote id.
		 */
		do_action( 'bafw_quote_saved', $id );
		return $id;
	}

	/**
	 * List columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		return array(
			'cb'           => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'        => __( 'Request', 'bright-addons-for-woocommerce' ),
			'bafw_contact' => __( 'Contact', 'bright-addons-for-woocommerce' ),
			'bafw_status'  => __( 'Status', 'bright-addons-for-woocommerce' ),
			'date'         => __( 'Date', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Column values.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Quote.
	 */
	public function column( $column, $post_id ) {
		$data = (array) get_post_meta( $post_id, '_bafw_quote', true );
		if ( 'bafw_contact' === $column ) {
			echo esc_html( isset( $data['email'] ) ? $data['email'] : '' );
		} elseif ( 'bafw_status' === $column ) {
			$status = (string) get_post_meta( $post_id, '_bafw_quote_status', true );
			$labels = $this->statuses();
			echo '<span class="bafw-pill' . ( 'new' === $status ? ' bafw-pill--amber' : ' bafw-pill--green' ) . '">' . esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ) . '</span>';
		}
	}

	/**
	 * Statuses.
	 *
	 * @return array
	 */
	public function statuses() {
		return array(
			'new'     => __( 'New', 'bright-addons-for-woocommerce' ),
			'replied' => __( 'Replied', 'bright-addons-for-woocommerce' ),
			'sent'    => __( 'Quote sent', 'bright-addons-for-woocommerce' ),
			'ordered' => __( 'Order created', 'bright-addons-for-woocommerce' ),
			'closed'  => __( 'Closed', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function meta_box( $post ) {
		add_meta_box( 'bafw-quote-details', __( 'Request details', 'bright-addons-for-woocommerce' ), array( $this, 'details' ), self::CPT, 'normal', 'high' );
		remove_meta_box( 'submitdiv', self::CPT, 'side' );
		add_meta_box( 'bafw-quote-status', __( 'Status', 'bright-addons-for-woocommerce' ), array( $this, 'status_box' ), self::CPT, 'side', 'high' );
	}

	/**
	 * Details.
	 *
	 * @param WP_Post $post Post.
	 */
	public function details( $post ) {
		$data = wp_parse_args(
			(array) get_post_meta( $post->ID, '_bafw_quote', true ),
			array(
				'name'    => '',
				'email'   => '',
				'phone'   => '',
				'message' => '',
				'items'   => array(),
				'extra'   => array(),
				'note'    => '',
			)
		);
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_nonce_field( 'bafw-quote-edit', 'bafw_quote_edit_nonce' );

		echo '<div class="bafw-quote-edit">';
		echo '<h3>' . esc_html__( 'Customer', 'bright-addons-for-woocommerce' ) . '</h3><div class="bafw-quote-edit__grid">';
		echo '<label>' . esc_html__( 'Name', 'bright-addons-for-woocommerce' ) . '<input type="text" name="bafw_q[name]" value="' . esc_attr( $data['name'] ) . '"></label>';
		echo '<label>' . esc_html__( 'Email', 'bright-addons-for-woocommerce' ) . '<input type="email" name="bafw_q[email]" value="' . esc_attr( $data['email'] ) . '"></label>';
		echo '<label>' . esc_html__( 'Phone', 'bright-addons-for-woocommerce' ) . '<input type="text" name="bafw_q[phone]" value="' . esc_attr( $data['phone'] ) . '"></label>';
		echo '</div>';
		if ( $data['email'] ) {
			echo '<p><a class="button" href="mailto:' . esc_attr( $data['email'] ) . '?subject=' . rawurlencode( get_bloginfo( 'name' ) . ': ' . __( 'Your quote', 'bright-addons-for-woocommerce' ) ) . '">' . esc_html__( 'Reply by email', 'bright-addons-for-woocommerce' ) . '</a></p>';
		}

		echo '<h3>' . esc_html__( 'Products', 'bright-addons-for-woocommerce' ) . '</h3>';
		echo '<table class="widefat bafw-quote-items"><thead><tr><th>' . esc_html__( 'Product', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Quantity', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Quoted price (each)', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Line total', 'bright-addons-for-woocommerce' ) . '</th><th>' . esc_html__( 'Remove', 'bright-addons-for-woocommerce' ) . '</th></tr></thead><tbody>';
		$sum = 0;
		foreach ( (array) $data['items'] as $i => $row ) {
			$p     = wc_get_product( $row['product'] );
			$qty   = max( 1, absint( $row['qty'] ) );
			$price = isset( $row['price'] ) && '' !== (string) $row['price'] ? (float) $row['price'] : ( $p ? (float) $p->get_price( 'edit' ) : 0 );
			$sum  += $price * $qty;
			echo '<tr><td>' . ( $p ? wp_kses_post( $p->get_image( array( 40, 40 ) ) ) . ' <a href="' . esc_url( (string) get_edit_post_link( $p->get_id() ) ) . '">' . esc_html( $p->get_name() ) . '</a>' : '#' . esc_html( (string) $row['product'] ) ) . '<input type="hidden" name="bafw_q[items][' . esc_attr( (string) $i ) . '][product]" value="' . esc_attr( (string) absint( $row['product'] ) ) . '"></td>';
			echo '<td><input type="number" min="1" step="1" style="width:80px" name="bafw_q[items][' . esc_attr( (string) $i ) . '][qty]" value="' . esc_attr( (string) $qty ) . '"></td>';
			echo '<td><input type="number" min="0" step="any" style="width:110px" name="bafw_q[items][' . esc_attr( (string) $i ) . '][price]" value="' . esc_attr( isset( $row['price'] ) ? (string) $row['price'] : '' ) . '" placeholder="' . esc_attr( $p ? (string) $p->get_price( 'edit' ) : '' ) . '"></td>';
			echo '<td>' . wp_kses_post( wc_price( $price * $qty ) ) . '</td>';
			echo '<td><input type="checkbox" name="bafw_q[items][' . esc_attr( (string) $i ) . '][remove]" value="1" aria-label="' . esc_attr__( 'Remove', 'bright-addons-for-woocommerce' ) . '"></td></tr>';
		}
		echo '</tbody><tfoot><tr><th colspan="3" style="text-align:right">' . esc_html__( 'Quote total', 'bright-addons-for-woocommerce' ) . '</th><th colspan="2">' . wp_kses_post( wc_price( $sum ) ) . '</th></tr></tfoot></table>';
		echo '<p class="bafw-quote-edit__add"><select class="wc-product-search" style="min-width:320px" name="bafw_q[add]" data-placeholder="' . esc_attr__( 'Add a product...', 'bright-addons-for-woocommerce' ) . '" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true"></select> <input type="number" min="1" step="1" value="1" style="width:80px" name="bafw_q[add_qty]" aria-label="' . esc_attr__( 'Quantity', 'bright-addons-for-woocommerce' ) . '"></p>';
		echo '<p class="description">' . esc_html__( 'Change quantities and prices, add or remove products, then click Save quote. Empty price = the product price.', 'bright-addons-for-woocommerce' ) . '</p>';

		if ( $data['message'] || ! empty( $data['extra'] ) ) {
			echo '<h3>' . esc_html__( 'From the customer', 'bright-addons-for-woocommerce' ) . '</h3>';
			if ( $data['message'] ) {
				echo '<p class="bafw-quote-edit__msg">' . nl2br( esc_html( $data['message'] ) ) . '</p>';
			}
			if ( ! empty( $data['extra'] ) && is_array( $data['extra'] ) ) {
				echo '<table class="widefat striped" style="max-width:600px"><tbody>';
				foreach ( $data['extra'] as $label => $value ) {
					echo '<tr><th style="width:35%">' . esc_html( (string) $label ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
			}
		}
		echo '<h3>' . esc_html__( 'Private note', 'bright-addons-for-woocommerce' ) . '</h3><textarea name="bafw_q[note]" rows="3" style="width:100%">' . esc_textarea( (string) $data['note'] ) . '</textarea>';
		echo '</div>';
		/**
		 * After the quote details (Pro: create order, email the quote).
		 *
		 * @param WP_Post $post Quote.
		 */
		do_action( 'bafw_quote_details', $post );
	}

	/**
	 * Save the edited quote.
	 *
	 * @param int     $post_id Quote.
	 * @param WP_Post $post    Post.
	 */
	public function save_admin( $post_id, $post ) {
		$nonce_value = isset( $_POST['bafw_quote_edit_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bafw_quote_edit_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'bafw-quote-edit' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw  = isset( $_POST['bafw_q'] ) && is_array( $_POST['bafw_q'] ) ? map_deep( wp_unslash( $_POST['bafw_q'] ), 'sanitize_textarea_field' ) : array();
		$data = (array) get_post_meta( $post_id, '_bafw_quote', true );
		$data['name']  = isset( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : ( isset( $data['name'] ) ? $data['name'] : '' );
		$data['email'] = isset( $raw['email'] ) ? sanitize_email( $raw['email'] ) : ( isset( $data['email'] ) ? $data['email'] : '' );
		$data['phone'] = isset( $raw['phone'] ) ? sanitize_text_field( $raw['phone'] ) : ( isset( $data['phone'] ) ? $data['phone'] : '' );
		$data['note']  = isset( $raw['note'] ) ? sanitize_textarea_field( $raw['note'] ) : '';
		$items         = array();
		foreach ( isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array() as $row ) {
			if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
				continue;
			}
			$product = isset( $row['product'] ) ? wc_get_product( absint( $row['product'] ) ) : null;
			if ( ! $product ) {
				continue;
			}
			$price   = isset( $row['price'] ) && '' !== trim( (string) $row['price'] ) ? (string) max( 0, (float) wc_format_decimal( $row['price'] ) ) : '';
			$items[] = array(
				'product' => $product->get_id(),
				'qty'     => min( 100000, max( 1, absint( isset( $row['qty'] ) ? $row['qty'] : 1 ) ) ),
				'price'   => $price,
			);
		}
		$add = isset( $raw['add'] ) ? wc_get_product( absint( $raw['add'] ) ) : null;
		if ( $add ) {
			$items[] = array(
				'product' => $add->get_id(),
				'qty'     => min( 100000, max( 1, absint( isset( $raw['add_qty'] ) ? $raw['add_qty'] : 1 ) ) ),
				'price'   => '',
			);
		}
		$data['items'] = $items;
		update_post_meta( $post_id, '_bafw_quote', $data );
		$status = isset( $_POST['bafw_quote_status'] ) ? sanitize_key( wp_unslash( $_POST['bafw_quote_status'] ) ) : '';
		if ( isset( $this->statuses()[ $status ] ) ) {
			update_post_meta( $post_id, '_bafw_quote_status', $status );
		}
	}

	/**
	 * Status box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function status_box( $post ) {
		$status = (string) get_post_meta( $post->ID, '_bafw_quote_status', true );
		$labels = $this->statuses();
		echo '<p><label for="bafw-quote-status-select"><strong>' . esc_html__( 'Status', 'bright-addons-for-woocommerce' ) . '</strong></label><br><select id="bafw-quote-status-select" name="bafw_quote_status" style="width:100%">';
		foreach ( $labels as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $status, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
		echo '<p><button type="submit" class="button button-primary button-large" style="width:100%">' . esc_html__( 'Save quote', 'bright-addons-for-woocommerce' ) . '</button></p>';
		echo '<p><a class="submitdelete" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'bright-addons-for-woocommerce' ) . '</a></p>';
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_bafw_catalog_exclude',
				'label'       => __( 'Sell normally', 'bright-addons-for-woocommerce' ),
				'description' => __( 'Catalog mode does not apply to this product', 'bright-addons-for-woocommerce' ),
				'value'       => 'yes' === $product->get_meta( '_bafw_catalog_exclude' ) ? 'yes' : 'no',
			)
		);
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
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at the top of this method.
		$product->update_meta_data( '_bafw_catalog_exclude', isset( $_POST['_bafw_catalog_exclude'] ) ? 'yes' : 'no' );
	}
}
