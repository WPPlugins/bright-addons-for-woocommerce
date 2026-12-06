<?php
/**
 * Product Gallery Slider: replaces the product image gallery with a slider, and lets each
 * variation have its own gallery.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Module: product gallery slider and variation galleries.
 */
class BAFW_Gallery_Slider extends BAFW_Module {

	/**
	 * Variation gallery meta key.
	 */
	const META = '_bafw_vgallery';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'gallery_slider';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Gallery Slider', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'A product image slider with thumbnails or dots, and its own image gallery for every variation.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'gallery';
	}

	/**
	 * What Pro adds.
	 *
	 * @return array
	 */
	public function pro_features() {
		return array(
			__( 'Unlimited images in each variation gallery', 'bright-addons-for-woocommerce' ),
			__( 'Thumbnails left or right, carousel and grid layouts', 'bright-addons-for-woocommerce' ),
			__( 'Arrow styles, sizes, positions and your own arrow icons', 'bright-addons-for-woocommerce' ),
			__( 'Dot styles (dots, lines, numbers, 1 / 6), thumbnail slider arrows and spacing', 'bright-addons-for-woocommerce' ),
			__( 'Slide transition, hover zoom, autoplay and image counter', 'bright-addons-for-woocommerce' ),
			__( 'Image shape, fit, phone layout and full colors and styles', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Layouts.
	 *
	 * @return array
	 */
	public function layouts() {
		return apply_filters(
			'bafw_gallery_slider_layouts',
			array(
				'bottom' => __( 'Thumbnails below', 'bright-addons-for-woocommerce' ),
				'dots'   => __( 'Dots', 'bright-addons-for-woocommerce' ),
			)
		);
	}

	/**
	 * Most images in a variation gallery (0 = no limit).
	 *
	 * @return int
	 */
	public function variation_max() {
		return max( 0, (int) apply_filters( 'bafw_gallery_variation_max', 3 ) );
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	protected function fields() {
		return array(
			array(
				'title'   => __( 'Layout', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'layout' ),
				'type'    => 'bafw_choice',
				'default' => 'bottom',
				'options' => $this->layouts(),
			),
			array(
				'title'   => __( 'Thumbnails', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'thumbs_mode' ),
				'type'    => 'bafw_choice',
				'default' => 'slider',
				'options' => array(
					'slider' => __( 'Thumbnail slider (one row that slides)', 'bright-addons-for-woocommerce' ),
					'grid'   => __( 'All thumbnails (rows, like WooCommerce)', 'bright-addons-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Lightbox', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Click an image to see it full screen (works with every layout)', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'lightbox' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Arrows', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Show previous and next arrows on the image', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'arrows' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Variation galleries', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Each variation can have its own images. Add them in the Variations tab of the product, under each variation.', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'variations' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title' => __( 'Accent color', 'bright-addons-for-woocommerce' ),
				'id'    => $this->opt( 'style_accent' ),
				'type'  => 'bafw_style',
				'parts' => array(
					'active' => array(
						'label' => __( 'Active thumbnail and dot', 'bright-addons-for-woocommerce' ),
						'prop'  => '--bafw-gs-accent',
					),
				),
			),
			array(
				'title'    => __( 'Where to find it', 'bright-addons-for-woocommerce' ),
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'howto' ),
				'callback' => array( $this, 'admin_howto' ),
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		// Late priority so a theme or plugin that also swaps this template does not hide the slider.
		add_filter( 'wc_get_template', array( $this, 'template' ), PHP_INT_MAX - 10, 2 );
		add_filter( 'render_block_woocommerce/product-gallery', array( $this, 'block' ), 20, 3 );
		add_filter( 'bafw_inline_css', array( $this, 'style_css' ), 25 );
		add_shortcode( 'bafw_product_gallery', array( $this, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_assets' ), 30 );
		add_action( 'wp_footer', array( $this, 'fallback' ), 5 );
		if ( $this->on( 'variations' ) ) {
			add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
			if ( self::core_gallery() ) {
				// WooCommerce 11.1+ has its own variation gallery box: use it and add a short note.
				add_action( 'woocommerce_variation_after_upload_image', array( $this, 'core_note' ), 20, 3 );
			} else {
				add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'variation_field' ), 20, 3 );
				add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation' ), 20, 2 );
				add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ), 99 );
			}
		}
	}

	/**
	 * Images per variation, worked out once per page.
	 *
	 * @var array
	 */
	protected $variation_cache = array();

	/**
	 * Some themes (and theme add-ons) print the product images with their own code instead of the
	 * WooCommerce template. For those, print the slider in a template tag; the slider script swaps
	 * it in for the theme gallery before the theme slider starts.
	 */
	public function fallback() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$id = (int) get_queried_object_id();
		if ( ! $id ) {
			return;
		}
		$product = wc_get_product( $id );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		echo '<template id="bafw-gs-fallback" data-product="' . esc_attr( (string) $id ) . '">' . $this->html( $product ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
	}

	/**
	 * Does WooCommerce have its own variation gallery (11.1 and newer)?
	 *
	 * @return bool
	 */
	public static function core_gallery() {
		return class_exists( 'Automattic\\WooCommerce\\Internal\\VariationGallery\\ClassicVariationGalleryAdmin' ) && method_exists( 'WC_Product_Variation', 'get_gallery_image_ids' );
	}

	/**
	 * Note under the WooCommerce variation gallery box.
	 *
	 * @param int     $loop           Index.
	 * @param array   $variation_data Data.
	 * @param WP_Post $variation      Variation post.
	 */
	public function core_note( $loop, $variation_data, $variation ) {
		$max = $this->variation_max();
		if ( $max ) {
			/* translators: %d: number of images. */
			$text = sprintf( _n( 'Bright Addons Gallery Slider shows the first %d image of this variation gallery when a shopper picks this variation.', 'Bright Addons Gallery Slider shows the first %d images of this variation gallery when a shopper picks this variation.', $max, 'bright-addons-for-woocommerce' ), $max );
		} else {
			$text = __( 'Bright Addons Gallery Slider shows these images when a shopper picks this variation.', 'bright-addons-for-woocommerce' );
		}
		echo '<p class="description bafw-vg-note" style="clear:both;margin:4px 0 8px">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Swap the WooCommerce Product Gallery block for the slider.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Block.
	 * @param WP_Block|null $instance Instance.
	 * @return string
	 */
	public function block( $content, $block, $instance = null ) {
		$id = ( $instance instanceof WP_Block && ! empty( $instance->context['postId'] ) ) ? absint( $instance->context['postId'] ) : get_the_ID();
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product instanceof WC_Product ) {
			return $content;
		}
		return '<div class="woocommerce-product-gallery-bafw">' . $this->html( $product ) . '</div>';
	}

	/**
	 * Use our gallery in place of single-product/product-image.php (classic themes, block themes and page builders).
	 *
	 * @param string $located  File.
	 * @param string $template Template name.
	 * @return string
	 */
	public function template( $located, $template ) {
		if ( 'single-product/product-image.php' === $template ) {
			return __DIR__ . '/template-product-image.php';
		}
		return $located;
	}

	/**
	 * Files on product pages.
	 */
	public function maybe_assets() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$this->assets();
		}
	}

	/**
	 * Files.
	 */
	public function assets() {
		wp_enqueue_style( 'bafw-gallery-slider', BAFW_URL . 'assets/css/modules/gallery-slider.css', array(), BAFW_VERSION );
		wp_enqueue_script( 'bafw-gallery-slider', BAFW_URL . 'assets/js/modules/gallery-slider.js', array(), BAFW_VERSION, true );
		wp_localize_script(
			'bafw-gallery-slider',
			'bafwGallery',
			array(
				'text' => array(
					'prev'  => __( 'Previous image', 'bright-addons-for-woocommerce' ),
					'next'  => __( 'Next image', 'bright-addons-for-woocommerce' ),
					'close' => __( 'Close', 'bright-addons-for-woocommerce' ),
					/* translators: %d: image number. */
					'show'  => __( 'Show image %d', 'bright-addons-for-woocommerce' ),
					/* translators: 1: image number, 2: number of images. */
					'of'    => __( 'Image %1$s of %2$s', 'bright-addons-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Saved accent color as CSS.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public function style_css( $css ) {
		return $css . bafw_style_css(
			get_option( $this->opt( 'style_accent' ), array() ),
			'.bafw-gs',
			'',
			array( 'active' => array( 'prop' => '--bafw-gs-accent' ) )
		);
	}

	/**
	 * "Where to find it" help.
	 */
	public function admin_howto() {
		echo '<p style="margin:0;max-width:680px">' . esc_html__( 'The slider replaces the product images on every product page, including block themes and page builder product templates. To place it on another page, use the shortcode [bafw_product_gallery id="123"] (the product ID). Variation images are added in Products > Edit product > Variations, in the "Variation gallery" box of each variation (on WooCommerce 11.1 and newer this is the WooCommerce box next to the variation image).', 'bright-addons-for-woocommerce' ) . '</p>';
	}

	/**
	 * Options of the slider. Pro can change them with the bafw_gallery_slider_options filter.
	 *
	 * @return array
	 */
	public function options() {
		$layout = (string) $this->get( 'layout' );
		$mode   = 'grid' === $this->get( 'thumbs_mode' ) ? 'grid' : 'slider';
		$free   = array(
			'layout'       => $layout,
			'mobile'       => 'same',
			'effect'       => 'fade',
			'ratio'        => 'auto',
			'fit'          => 'contain',
			'thumbs_mode'  => $mode,
			'thumbs'       => 'grid' === $mode ? 4 : 5,
			'thumbs_t'     => 0,
			'thumbs_m'     => 0,
			'thumb_rows'   => 1,
			'thumb_max'    => 0,
			'side_cols'    => 1,
			'side_width'   => 78,
			'thumb_shape'  => 'square',
			'thumb_gap'    => 8,
			'thumb_arrows' => true,
			'thumb_active' => 'grid' === $mode ? 'fade' : 'border',
			'arrows'       => 'no' !== $this->get( 'arrows' ),
			'arrows_show'  => 'hover',
			'arrow_style'  => 'circle',
			'arrow_icon'   => 'chevron',
			'arrow_prev'   => '',
			'arrow_next'   => '',
			'arrow_size'   => 40,
			'arrow_pos'    => 'sides',
			'dots_style'   => 'pill',
			'dots_pos'     => 'inside',
			'dots_thumbs'  => false,
			'zoom'         => false,
			'lightbox'     => 'no' !== $this->get( 'lightbox' ),
			'loop'         => true,
			'counter'      => false,
			'autoplay'     => 0,
		);
		$opts   = array_merge( $free, (array) apply_filters( 'bafw_gallery_slider_options', $free, $this ) );
		if ( ! isset( $this->layouts()[ $opts['layout'] ] ) ) {
			$opts['layout'] = 'bottom';
		}
		$pick = static function ( $value, $allowed, $fallback ) {
			return in_array( (string) $value, $allowed, true ) ? (string) $value : $fallback;
		};
		$opts['thumbs_mode']  = $pick( $opts['thumbs_mode'], array( 'slider', 'grid' ), 'slider' );
		$opts['thumb_active'] = $pick( $opts['thumb_active'], array( 'border', 'fade', 'both' ), 'border' );
		$opts['arrows_show']  = $pick( $opts['arrows_show'], array( 'hover', 'always' ), 'hover' );
		$opts['arrow_style']  = $pick( $opts['arrow_style'], array( 'circle', 'rounded', 'square', 'plain' ), 'circle' );
		$opts['arrow_icon']   = $pick( $opts['arrow_icon'], array_keys( self::arrow_icons() ), 'chevron' );
		$opts['arrow_pos']    = $pick( $opts['arrow_pos'], array( 'sides', 'br', 'bc' ), 'sides' );
		$opts['dots_style']   = $pick( $opts['dots_style'], array( 'pill', 'dots', 'lines', 'numbers', 'fraction' ), 'pill' );
		$opts['dots_pos']     = $pick( $opts['dots_pos'], array( 'inside', 'below' ), 'inside' );
		$opts['arrow_size']   = max( 24, min( 72, (int) $opts['arrow_size'] ) );
		$opts['thumb_gap']    = max( 0, min( 30, (int) $opts['thumb_gap'] ) );
		$opts['thumbs_t']     = (int) $opts['thumbs_t'] ? max( 2, min( 8, (int) $opts['thumbs_t'] ) ) : 0;
		$opts['thumbs_m']     = (int) $opts['thumbs_m'] ? max( 2, min( 8, (int) $opts['thumbs_m'] ) ) : 0;
		$opts['thumb_rows']   = max( 1, min( 4, (int) $opts['thumb_rows'] ) );
		$opts['thumb_max']    = max( 0, min( 10, (int) $opts['thumb_max'] ) );
		$opts['side_cols']    = 2 === (int) $opts['side_cols'] ? 2 : 1;
		$opts['side_width']   = max( 40, min( 200, (int) $opts['side_width'] ) );
		$opts['thumb_shape']  = $pick( $opts['thumb_shape'], array( 'square', 'image' ), 'square' );
		return $opts;
	}

	/**
	 * Arrow icon sets: name => array( previous path, next path, label ).
	 *
	 * @return array
	 */
	public static function arrow_icons() {
		return array(
			'chevron' => array( '<path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', '<path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', __( 'Chevron', 'bright-addons-for-woocommerce' ) ),
			'thin'    => array( '<path d="M15 4l-8 8 8 8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>', '<path d="M9 4l8 8-8 8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>', __( 'Thin chevron', 'bright-addons-for-woocommerce' ) ),
			'arrow'   => array( '<path d="M19 12H5m6-6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', '<path d="M5 12h14m-6-6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', __( 'Arrow', 'bright-addons-for-woocommerce' ) ),
			'double'  => array( '<path d="M12 5l-7 7 7 7M19 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', '<path d="M5 5l7 7-7 7M12 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>', __( 'Double', 'bright-addons-for-woocommerce' ) ),
			'caret'   => array( '<path d="M15 5.5v13L7 12z" fill="currentColor"/>', '<path d="M9 5.5v13l8-6.5z" fill="currentColor"/>', __( 'Triangle', 'bright-addons-for-woocommerce' ) ),
			'custom'  => array( '', '', __( 'My own icons', 'bright-addons-for-woocommerce' ) ),
		);
	}

	/**
	 * Arrow icon markup.
	 *
	 * @param array  $o   Options.
	 * @param string $dir prev or next.
	 * @return string
	 */
	protected function arrow_svg( $o, $dir ) {
		if ( 'custom' === $o['arrow_icon'] ) {
			$own  = 'prev' === $dir ? $o['arrow_prev'] : $o['arrow_next'];
			$flip = false;
			if ( 'next' === $dir && ( '' === (string) $own || 'none' === (string) $own ) ) {
				$own  = $o['arrow_prev'];
				$flip = true;
			}
			$svg = ( '' !== (string) $own && 'none' !== (string) $own ) ? bafw_icon( (string) $own ) : '';
			if ( '' !== $svg ) {
				return '<span class="bafw-gs__ico' . ( $flip ? ' is-flip' : '' ) . '">' . $svg . '</span>';
			}
		}
		$icons = self::arrow_icons();
		$set   = isset( $icons[ $o['arrow_icon'] ] ) && '' !== $icons[ $o['arrow_icon'] ][0] ? $icons[ $o['arrow_icon'] ] : $icons['chevron'];
		return '<svg class="bafw-gs__svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . ( 'prev' === $dir ? $set[0] : $set[1] ) . '</svg>';
	}

	/**
	 * [bafw_product_gallery id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'layout' => '',
			),
			$atts,
			'bafw_product_gallery'
		);
		$id   = absint( $atts['id'] );
		if ( ! $id ) {
			$current = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
			$id      = $current instanceof WC_Product ? $current->get_id() : (int) get_the_ID();
		}
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'edit_post', $id ) ) || post_password_required( $id ) ) {
			return '';
		}
		$layout = sanitize_key( (string) $atts['layout'] );
		return $this->html( $product, isset( $this->layouts()[ $layout ] ) ? $layout : '' );
	}

	/**
	 * Image ids of a product: main image first, then the gallery.
	 *
	 * @param WC_Product $product Product.
	 * @return int[]
	 */
	protected function image_ids( $product ) {
		$ids = array();
		if ( $product->get_image_id() ) {
			$ids[] = (int) $product->get_image_id();
		}
		foreach ( $product->get_gallery_image_ids() as $id ) {
			$ids[] = (int) $id;
		}
		// Variable products: every variation image and variation gallery too, so all images show before a choice.
		if ( $product->is_type( 'variable' ) && $this->on( 'variations' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				foreach ( $this->variation_list_ids( (int) $child_id, $product ) as $id ) {
					$ids[] = $id;
				}
			}
		}
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		return array_slice( $ids, 0, 80 );
	}

	/**
	 * Images of one variation: its own image first, then its gallery.
	 *
	 * @param int        $variation_id Variation.
	 * @param WC_Product $parent       Parent product.
	 * @return int[]
	 */
	protected function variation_list_ids( $variation_id, $parent ) {
		if ( isset( $this->variation_cache[ $variation_id ] ) ) {
			return $this->variation_cache[ $variation_id ];
		}
		$ids   = array();
		$image = (int) get_post_meta( $variation_id, '_thumbnail_id', true );
		if ( $image && wp_attachment_is_image( $image ) ) {
			$ids[] = $image;
		}
		foreach ( $this->variation_ids( $variation_id ) as $id ) {
			$ids[] = (int) $id;
		}
		$this->variation_cache[ $variation_id ] = array_values( array_unique( $ids ) );
		return $this->variation_cache[ $variation_id ];
	}

	/**
	 * Gallery markup.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $layout  Layout (empty = setting).
	 * @return string
	 */
	public function html( $product, $layout = '' ) {
		$this->assets();
		$o      = $this->options();
		$layout = '' !== $layout ? $layout : $o['layout'];
		$layout = isset( $this->layouts()[ $layout ] ) ? $layout : 'bottom';
		$ids    = $this->image_ids( $product );
		$ratio  = (string) $o['ratio'];
		if ( 'auto' === $ratio || '' === $ratio ) {
			$meta  = $ids ? wp_get_attachment_metadata( $ids[0] ) : array();
			$ratio = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? (int) $meta['width'] . '/' . (int) $meta['height'] : '1/1';
		}
		$ratio  = preg_match( '#^\d{1,5}/\d{1,5}$#', $ratio ) ? $ratio : '1/1';
		$thumbs = max( 3, min( 8, (int) $o['thumbs'] ) );
		$count  = count( $ids );
		$config = array(
			'effect'   => 'slide' === $o['effect'] ? 'slide' : 'fade',
			'loop'     => (bool) $o['loop'],
			'zoom'     => (bool) $o['zoom'],
			'lightbox' => (bool) $o['lightbox'],
			'arrows'   => (bool) $o['arrows'],
			'counter'  => (bool) $o['counter'],
			'autoplay' => (int) $o['autoplay'],
			'dots'     => $o['dots_style'],
			'maxRows'  => 'grid' === $o['thumbs_mode'] ? (int) $o['thumb_max'] : 0,
			'rows'     => 'slider' === $o['thumbs_mode'] ? (int) $o['thumb_rows'] : 1,
		);
		$classes = array(
			'bafw-gs',
			'bafw-gs--' . $layout,
			'bafw-gs--' . $config['effect'],
			'bafw-gs--tm-' . $o['thumbs_mode'],
			'bafw-gs--ta-' . $o['thumb_active'],
			'bafw-gs--ts-' . $o['thumb_shape'],
			'bafw-gs--as-' . $o['arrow_style'],
			'bafw-gs--ap-' . $o['arrow_pos'],
			'bafw-gs--ds-' . $o['dots_style'],
			'bafw-gs--dp-' . $o['dots_pos'],
			'images',
		);
		if ( 'always' === $o['arrows_show'] ) {
			$classes[] = 'bafw-gs--a-always';
		}
		if ( $o['dots_thumbs'] ) {
			$classes[] = 'bafw-gs--dt';
		}
		if ( $config['lightbox'] ) {
			$classes[] = 'bafw-gs--lb';
		}
		if ( $config['zoom'] ) {
			$classes[] = 'bafw-gs--zoom';
		}
		if ( in_array( $o['mobile'], array( 'dots', 'bottom' ), true ) ) {
			$classes[] = 'bafw-gs--m-' . $o['mobile'];
		}
		if ( 'cover' === $o['fit'] ) {
			$classes[] = 'bafw-gs--cover';
		}
		if ( $count < 2 ) {
			$classes[] = 'is-single';
		}

		$slides      = '';
		$thumbs_html = '';
		if ( ! $ids ) {
			$slides .= '<figure class="bafw-gs__slide is-active" data-index="0">' . wc_placeholder_img( 'woocommerce_single' ) . '</figure>';
		}
		foreach ( $ids as $i => $id ) {
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$img     = wp_get_attachment_image(
				$id,
				'woocommerce_single',
				false,
				array(
					'class'   => 'bafw-gs__img',
					'loading' => 0 === $i ? 'eager' : 'lazy',
					'alt'     => '' !== $alt ? $alt : $product->get_name(),
				)
			);
			$slides .= '<figure class="bafw-gs__slide' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . esc_attr( (string) $i ) . '" data-id="' . esc_attr( (string) $id ) . '" data-full="' . esc_url( $full ? $full[0] : '' ) . '">' . $img . '</figure>';
			/* translators: %d: image number. */
			$show         = sprintf( __( 'Show image %d', 'bright-addons-for-woocommerce' ), $i + 1 );
			$thumbs_html .= '<button type="button" class="bafw-gs__thumb' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . esc_attr( (string) $i ) . '" aria-label="' . esc_attr( $show ) . '">' . wp_get_attachment_image(
				$id,
				'woocommerce_gallery_thumbnail',
				false,
				array(
					'loading' => 'lazy',
					'alt'     => '',
				)
			) . '</button>';
		}

		$vars  = '--bafw-gs-ratio:' . $ratio . ';--bafw-gs-thumbs-d:' . $thumbs . ';--bafw-gs-tgap:' . (int) $o['thumb_gap'] . 'px;--bafw-gs-arrow:' . (int) $o['arrow_size'] . 'px';
		$vars .= ';--bafw-gs-trows:' . ( 'slider' === $o['thumbs_mode'] ? (int) $o['thumb_rows'] : 1 ) . ';--bafw-gs-scols:' . (int) $o['side_cols'] . ';--bafw-gs-sidew:' . (int) $o['side_width'] . 'px';
		if ( $o['thumbs_t'] ) {
			$vars .= ';--bafw-gs-thumbs-t:' . (int) $o['thumbs_t'];
		}
		if ( $o['thumbs_m'] ) {
			$vars .= ';--bafw-gs-thumbs-m:' . (int) $o['thumbs_m'];
		}
		$dots  = '<div class="bafw-gs__dots" aria-hidden="true"></div>';
		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-bafw-gs="' . esc_attr( (string) wp_json_encode( $config ) ) . '" data-product="' . esc_attr( (string) $product->get_id() ) . '" style="' . esc_attr( $vars ) . '">';
		$html .= '<div class="bafw-gs__main">';
		$html .= '<div class="bafw-gs__track" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Product images', 'bright-addons-for-woocommerce' ) . '" tabindex="0">' . $slides . '</div>';
		if ( $config['arrows'] ) {
			$html .= '<button type="button" class="bafw-gs__arrow is-prev" aria-label="' . esc_attr__( 'Previous image', 'bright-addons-for-woocommerce' ) . '">' . $this->arrow_svg( $o, 'prev' ) . '</button>';
			$html .= '<button type="button" class="bafw-gs__arrow is-next" aria-label="' . esc_attr__( 'Next image', 'bright-addons-for-woocommerce' ) . '">' . $this->arrow_svg( $o, 'next' ) . '</button>';
		}
		if ( $config['lightbox'] ) {
			$html .= '<button type="button" class="bafw-gs__expand" aria-label="' . esc_attr__( 'View full screen', 'bright-addons-for-woocommerce' ) . '"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		}
		if ( $config['counter'] ) {
			$html .= '<span class="bafw-gs__count" aria-hidden="true">1 / ' . esc_html( (string) max( 1, $count ) ) . '</span>';
		}
		if ( 'below' !== $o['dots_pos'] ) {
			$html .= $dots;
		}
		$html .= '</div>';
		if ( 'below' === $o['dots_pos'] ) {
			$html .= $dots;
		}
		$html .= '<div class="bafw-gs__thumbwrap">';
		if ( 'slider' === $o['thumbs_mode'] && $o['thumb_arrows'] ) {
			$html .= '<button type="button" class="bafw-gs__tarrow is-prev" tabindex="-1" aria-hidden="true">' . $this->arrow_svg( $o, 'prev' ) . '</button>';
		}
		$html .= '<div class="bafw-gs__thumbs">' . $thumbs_html . '</div>';
		if ( 'slider' === $o['thumbs_mode'] && $o['thumb_arrows'] ) {
			$html .= '<button type="button" class="bafw-gs__tarrow is-next" tabindex="-1" aria-hidden="true">' . $this->arrow_svg( $o, 'next' ) . '</button>';
		}
		$html .= '</div>';
		return $html . '</div>';
	}

	/**
	 * Image data for the front end.
	 *
	 * @param int    $id  Attachment.
	 * @param string $alt Fallback alt text.
	 * @return array|null
	 */
	protected function image_data( $id, $alt = '' ) {
		$src = wp_get_attachment_image_src( $id, 'woocommerce_single' );
		if ( ! $src ) {
			return null;
		}
		$full  = wp_get_attachment_image_src( $id, 'full' );
		$thumb = wp_get_attachment_image_src( $id, 'woocommerce_gallery_thumbnail' );
		$own   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		return array(
			'id'     => (int) $id,
			'src'    => $src[0],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ),
			'sizes'  => (string) wp_get_attachment_image_sizes( $id, 'woocommerce_single' ),
			'full'   => $full ? $full[0] : $src[0],
			'thumb'  => $thumb ? $thumb[0] : $src[0],
			'alt'    => '' !== $own ? $own : $alt,
		);
	}

	/**
	 * Saved variation gallery ids, within the limit.
	 *
	 * @param int $variation_id Variation.
	 * @return int[]
	 */
	public function variation_ids( $variation_id ) {
		$ids = get_post_meta( $variation_id, self::META, true );
		$ids = is_array( $ids ) ? $ids : array();
		if ( ! $ids && self::core_gallery() ) {
			$variation = wc_get_product( $variation_id );
			$ids       = $variation instanceof WC_Product_Variation ? (array) $variation->get_gallery_image_ids() : array();
		}
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ), 'wp_attachment_is_image' ) ) );
		$max = $this->variation_max();
		return $max ? array_slice( $ids, 0, $max ) : array_slice( $ids, 0, 50 );
	}

	/**
	 * Add the variation gallery to the variation data the product page uses.
	 *
	 * @param array                $data      Data.
	 * @param WC_Product           $product   Parent.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public function variation_data( $data, $product, $variation ) {
		$ids = $this->variation_list_ids( $variation->get_id(), $product );
		if ( ! $ids ) {
			return $data;
		}
		$list = array();
		foreach ( $ids as $id ) {
			$item = $this->image_data( $id, $variation->get_name() );
			if ( $item ) {
				$list[] = $item;
			}
		}
		if ( $list ) {
			$data['bafw_gallery'] = $list;
		}
		return $data;
	}

	/**
	 * "Variation gallery" box under each variation in the product editor.
	 *
	 * @param int     $loop           Index.
	 * @param array   $variation_data Data.
	 * @param WP_Post $variation      Variation post.
	 */
	public function variation_field( $loop, $variation_data, $variation ) {
		$ids = $this->variation_ids( $variation->ID );
		$max = $this->variation_max();
		echo '<div class="form-row form-row-full bafw-vg" data-max="' . esc_attr( (string) $max ) . '">';
		echo '<p class="bafw-vg__head"><strong>' . esc_html__( 'Variation gallery', 'bright-addons-for-woocommerce' ) . '</strong> ';
		if ( $max ) {
			/* translators: %d: number of images. */
			echo '<span class="description">' . esc_html( sprintf( _n( 'Up to %d image. They show when a shopper picks this variation.', 'Up to %d images. They show when a shopper picks this variation.', $max, 'bright-addons-for-woocommerce' ), $max ) ) . '</span>';
		} else {
			echo '<span class="description">' . esc_html__( 'The images show when a shopper picks this variation.', 'bright-addons-for-woocommerce' ) . '</span>';
		}
		echo '</p><ul class="bafw-vg__list">';
		foreach ( $ids as $id ) {
			echo '<li data-id="' . esc_attr( (string) $id ) . '">' . wp_get_attachment_image( $id, 'thumbnail' ) . '<button type="button" class="bafw-vg__remove" aria-label="' . esc_attr__( 'Remove image', 'bright-addons-for-woocommerce' ) . '">&times;</button></li>';
		}
		echo '</ul>';
		echo '<input type="hidden" class="bafw-vg__value" name="bafw_vgallery[' . esc_attr( (string) $loop ) . ']" value="' . esc_attr( implode( ',', $ids ) ) . '">';
		echo '<button type="button" class="button bafw-vg__add">' . esc_html__( 'Add images', 'bright-addons-for-woocommerce' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Save a variation gallery.
	 *
	 * @param int $variation_id Variation.
	 * @param int $i            Index in the form.
	 */
	public function save_variation( $variation_id, $i ) {
		$nonce_value = isset( $_POST['security'] ) ? sanitize_key( wp_unslash( $_POST['security'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'save-variations' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $variation_id ) ) {
			return;
		}
		$raw = isset( $_POST['bafw_vgallery'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['bafw_vgallery'][ $i ] ) ) : null;
		if ( null === $raw ) {
			return;
		}
		$ids = array();
		foreach ( explode( ',', $raw ) as $id ) {
			$id = absint( $id );
			if ( $id && wp_attachment_is_image( $id ) && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		$max = $this->variation_max();
		$ids = $max ? array_slice( $ids, 0, $max ) : array_slice( $ids, 0, 50 );
		if ( $ids ) {
			update_post_meta( $variation_id, self::META, $ids );
		} else {
			delete_post_meta( $variation_id, self::META );
		}
	}

	/**
	 * Image picker on the product edit screen.
	 *
	 * @param string $hook Screen.
	 */
	public function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_post_type() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'bafw-gallery-admin', BAFW_URL . 'assets/js/gallery-admin.js', array( 'jquery', 'jquery-ui-sortable' ), BAFW_VERSION, true );
		wp_localize_script(
			'bafw-gallery-admin',
			'bafwVGallery',
			array(
				'title'  => __( 'Variation gallery', 'bright-addons-for-woocommerce' ),
				'button' => __( 'Add to the gallery', 'bright-addons-for-woocommerce' ),
				'remove' => __( 'Remove image', 'bright-addons-for-woocommerce' ),
				/* translators: %d: number of images. */
				'full'   => __( 'This gallery is full (%d images).', 'bright-addons-for-woocommerce' ),
			)
		);
		wp_add_inline_style( 'woocommerce_admin_styles', '.bafw-vg{border-top:1px solid #eee;padding-top:8px !important}.bafw-vg__head{margin:0 0 6px}.bafw-vg__list{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 8px}.bafw-vg__list li{position:relative;width:64px;height:64px;margin:0;border:1px solid #dcdcde;border-radius:4px;overflow:hidden;cursor:move;background:#f6f7f7}.bafw-vg__list img{width:100%;height:100%;object-fit:cover;display:block}.bafw-vg__remove{position:absolute;top:2px;right:2px;width:18px;height:18px;padding:0;border:0;border-radius:50%;background:rgba(0,0,0,.65);color:#fff;font-size:13px;line-height:18px;cursor:pointer}.bafw-vg__msg{color:#b32d2e;margin-left:8px}' );
	}
}
