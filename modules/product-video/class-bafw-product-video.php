<?php
/**
 * Product Video module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * A video (YouTube, Vimeo or MP4) on the product image.
 */
class BAFW_Product_Video extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'product_video';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Product Video', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'A play button on the product image opens your YouTube, Vimeo or MP4 video. The video loads only when clicked.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'play';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Play button on shop pages', 'bright-addons-for-woocommerce' ),
			__( 'MP4 that plays muted in place of the main image', 'bright-addons-for-woocommerce' ),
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
				'title'   => __( 'Button text', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'text' ),
				'type'    => 'text',
				'default' => __( 'Watch video', 'bright-addons-for-woocommerce' ),
			),
			array(
				'type'     => 'bafw_html',
				'id'       => $this->opt( 'help' ),
				'callback' => static function () {
					echo '<p>' . esc_html__( 'Add the video link in Product data > Bright Addons. YouTube videos use youtube-nocookie.com and load only after the shopper clicks play.', 'bright-addons-for-woocommerce' ) . '</p>';
				},
			),
		);
	}

	/**
	 * Start.
	 */
	public function init() {
		add_action( 'wp_footer', array( $this, 'button' ) );
	}

	/**
	 * Embed URL or file data for a video link.
	 *
	 * @param string $url Link.
	 * @return array|null [ type => iframe|file, src ]
	 */
	public function parse( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}
		if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~', $url, $m ) ) {
			return array(
				'type' => 'iframe',
				'src'  => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0',
			);
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d{5,12})~', $url, $m ) ) {
			return array(
				'type' => 'iframe',
				'src'  => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1',
			);
		}
		if ( preg_match( '~\.(mp4|webm|ogg)(\?.*)?$~i', $url ) && wp_http_validate_url( $url ) ) {
			return array(
				'type' => 'file',
				'src'  => $url,
			);
		}
		return null;
	}

	/**
	 * Video of a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array|null
	 */
	public function video( $product ) {
		return $product instanceof WC_Product ? $this->parse( $product->get_meta( '_bafw_video' ) ) : null;
	}

	/**
	 * Play button (moved onto the gallery by the script).
	 */
	/**
	 * All videos of a product: the main video first (Pro adds more).
	 *
	 * @param WC_Product $product Product.
	 * @return array List of type, src, title.
	 */
	public function videos( $product ) {
		$list = array();
		$main = $this->video( $product );
		if ( $main ) {
			$main['title'] = (string) $this->get( 'text' );
			$list[]        = $main;
		}
		/**
		 * Videos of a product (Pro: more videos).
		 *
		 * @param array      $list    Videos.
		 * @param WC_Product $product Product.
		 */
		return $product instanceof WC_Product ? (array) apply_filters( 'bafw_product_videos', $list, $product ) : $list;
	}

	/**
	 * A play button for one video.
	 *
	 * @param array  $video Video.
	 * @param string $class Extra class.
	 * @param string $inner Inner HTML.
	 * @return string
	 */
	public function play_button( $video, $class, $inner ) {
		return '<button type="button" class="' . esc_attr( $class ) . '" data-type="' . esc_attr( $video['type'] ) . '" data-src="' . esc_url( $video['src'] ) . '" aria-label="' . esc_attr( isset( $video['title'] ) && '' !== $video['title'] ? $video['title'] : (string) $this->get( 'text' ) ) . '">' . $inner . '</button>';
	}

	public function button() {
		if ( ! is_product() ) {
			return;
		}
		$videos = $this->videos( wc_get_product( get_queried_object_id() ) );
		if ( ! $videos ) {
			return;
		}
		$this->enqueue( array( 'title' => $this->get( 'text' ) ), 'bafwVideo' );
		$first = $videos[0];
		echo '<div class="bafw-video-ui" hidden>';
		echo wp_kses( $this->play_button( $first, 'bafw-video-btn bafw-video-btn--main', '<span class="bafw-video-btn__circle" aria-hidden="true">' . wp_kses( bafw_icon( 'play' ), bafw_svg_kses() ) . '</span>' ), bafw_ui_kses() );
		echo wp_kses( $this->play_button( $first, 'bafw-video-badge', wp_kses( bafw_icon( 'video' ), bafw_svg_kses() ) . '<span>' . esc_html( $this->get( 'text' ) ) . '</span>' ), bafw_ui_kses() );
		if ( count( $videos ) > 1 ) {
			echo '<div class="bafw-video-list">';
			foreach ( $videos as $i => $video ) {
				$title = isset( $video['title'] ) && '' !== $video['title'] ? $video['title'] : (string) $this->get( 'text' );
				echo wp_kses( $this->play_button( $video, 'bafw-video-chip', wp_kses( bafw_icon( 'play' ), bafw_svg_kses() ) . '<span>' . esc_html( $title ) . '</span>' ), bafw_ui_kses() );
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public function product_fields( $product ) {
		woocommerce_wp_text_input(
			array(
				'id'          => '_bafw_video',
				'label'       => __( 'Video link', 'bright-addons-for-woocommerce' ),
				'type'        => 'url',
				'value'       => (string) $product->get_meta( '_bafw_video' ),
				'placeholder' => 'https://www.youtube.com/watch?v=...',
				'desc_tip'    => true,
				'description' => __( 'YouTube, Vimeo or a link to an MP4 file.', 'bright-addons-for-woocommerce' ),
			)
		);
		/**
		 * More product video fields (Pro: more videos).
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'bafw_product_video_product_fields', $product );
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
		$url = isset( $_POST['_bafw_video'] ) ? esc_url_raw( wp_unslash( $_POST['_bafw_video'] ) ) : '';
		$product->update_meta_data( '_bafw_video', $url );
		/**
		 * Save more product video fields (Pro).
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'bafw_product_video_save_product', $product );
	}
}
