<?php
/**
 * WooCommerce > Bright Addons screen.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Module dashboard with on/off switches.
 */
class BAFW_Dashboard {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_bafw_toggle_module', array( $this, 'ajax_toggle' ) );
	}

	/**
	 * Register the page under WooCommerce.
	 */
	public function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Bright Addons', 'bright-addons-for-woocommerce' ),
			__( 'Bright Addons', 'bright-addons-for-woocommerce' ),
			'manage_woocommerce',
			'bafw-dashboard',
			array( $this, 'render' )
		);
	}

	/**
	 * Admin CSS and JS on our screens.
	 *
	 * @param string $hook Screen hook.
	 */
	public function settings_body_class( $classes ) {
		return $classes . ' bafw-settings-screen';
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Screen hook.
	 */
	public function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = false !== strpos( $hook, 'bafw-dashboard' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
		if ( 'woocommerce_page_wc-settings' === $hook && isset( $_GET['tab'] ) && 'bright_addons' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
			$ours = true;
		}
		if ( $screen && ( 0 === strpos( (string) $screen->post_type, 'bafw_' ) || 'product' === $screen->id || 'shop_coupon' === $screen->id || 'product_page_product_attributes' === $screen->id || ( 'edit-tags' === $screen->base || 'term' === $screen->base ) && taxonomy_is_product_attribute( $screen->taxonomy ) ) ) {
			$ours = true;
		}

		if ( ! $ours ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		if ( 'woocommerce_page_wc-settings' === $hook ) {
			add_filter( 'admin_body_class', array( $this, 'settings_body_class' ) );
		}
		wp_enqueue_style( 'bafw-admin', BAFW_URL . 'assets/css/admin.css', array(), BAFW_VERSION );
		wp_enqueue_script( 'bafw-admin', BAFW_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), BAFW_VERSION, true );
		wp_localize_script(
			'bafw-admin',
			'bafwAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'bafw-admin' ),
				'icons'   => bafw_icon_list(),
				/**
				 * Whether the icon picker offers uploading your own icon (Pro).
				 *
				 * @param bool $custom Custom icons.
				 */
				'customIcons' => (bool) apply_filters( 'bafw_custom_icons', false ),
				'i18n'    => array(
					'on'          => __( 'On', 'bright-addons-for-woocommerce' ),
					'off'         => __( 'Off', 'bright-addons-for-woocommerce' ),
					'saved'       => __( 'Saved', 'bright-addons-for-woocommerce' ),
					'error'       => __( 'Could not save. Please reload the page and try again.', 'bright-addons-for-woocommerce' ),
					'chooseImage' => __( 'Choose an image', 'bright-addons-for-woocommerce' ),
					'iconTitle'   => __( 'Choose an icon', 'bright-addons-for-woocommerce' ),
					'iconSearch'  => __( 'Search icons', 'bright-addons-for-woocommerce' ),
					'iconNone'    => __( 'No icon', 'bright-addons-for-woocommerce' ),
					'iconUpload'  => __( 'Upload your own icon', 'bright-addons-for-woocommerce' ),
					'iconChoose'  => __( 'Choose icon', 'bright-addons-for-woocommerce' ),
					'iconChange'  => __( 'Change icon', 'bright-addons-for-woocommerce' ),
					'iconUse'     => __( 'Use this icon', 'bright-addons-for-woocommerce' ),
					'iconProNote' => __( 'More icons and your own icons are in Pro.', 'bright-addons-for-woocommerce' ),
					'useImage'    => __( 'Use this image', 'bright-addons-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Save a module switch.
	 */
	public function ajax_toggle() {
		check_ajax_referer( 'bafw-admin', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$id = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		$on = isset( $_POST['on'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['on'] ) );

		if ( ! BAFW_Modules::get( $id ) ) {
			wp_send_json_error( array( 'message' => 'unknown module' ), 400 );
		}

		update_option( 'bafw_module_' . $id, $on ? 'yes' : 'no' );
		update_option( 'bafw_flush_rewrite', 'yes' );

		wp_send_json_success( array( 'on' => $on ) );
	}

	/**
	 * Our other free plugins.
	 *
	 * @return array
	 */
	protected function sister_plugins() {
		return array(
			array(
				'name' => __( 'Bright Addons for Elementor', 'bright-addons-for-woocommerce' ),
				'desc' => __( 'Free Elementor widgets, Header & Footer Builder, Nav Menu with mega menus and a Form Builder.', 'bright-addons-for-woocommerce' ),
				'slug' => 'bright-addons-for-elementor',
			),
			array(
				'name' => __( 'Bright Addons Blocks Library', 'bright-addons-for-woocommerce' ),
				'desc' => __( 'Free blocks for the block editor (Gutenberg), with a nav menu, mega menus, a form block and a header and footer builder.', 'bright-addons-for-woocommerce' ),
				'slug' => 'bright-addons-blocks-library',
			),
		);
	}

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$is_pro = bafw_is_pro();
		?>
		<div class="wrap bafw-dash">
			<div class="bafw-dash__head">
				<img src="<?php echo esc_url( BAFW_URL . 'assets/img/icon.svg' ); ?>" width="48" height="48" alt="">
				<div>
					<h1><?php esc_html_e( 'Bright Addons for WooCommerce', 'bright-addons-for-woocommerce' ); ?>
						<?php if ( $is_pro ) : ?>
							<span class="bafw-tag bafw-tag--pro"><?php esc_html_e( 'Pro', 'bright-addons-for-woocommerce' ); ?></span>
						<?php else : ?>
							<span class="bafw-tag bafw-tag--free"><?php esc_html_e( 'Free', 'bright-addons-for-woocommerce' ); ?></span>
						<?php endif; ?>
					</h1>
					<p><?php esc_html_e( 'Turn modules on or off. Each module has its own settings in WooCommerce > Settings > Bright Addons.', 'bright-addons-for-woocommerce' ); ?></p>
				</div>
				<span class="bafw-dash__version"><?php echo esc_html( 'v' . BAFW_VERSION ); ?></span>
			</div>

			<?php
			$all     = BAFW_Modules::all();
			$on_list = array_filter( array_keys( $all ), 'bafw_module_enabled' );
			?>
			<p class="bafw-dash__count">
				<?php
				/* translators: 1: modules on, 2: all modules */
				echo esc_html( sprintf( __( '%1$d of %2$d modules are on.', 'bright-addons-for-woocommerce' ), count( $on_list ), count( $all ) ) );
				?>
				<?php esc_html_e( 'New modules start switched off, so turning one on never surprises your shoppers.', 'bright-addons-for-woocommerce' ); ?>
			</p>

			<?php foreach ( BAFW_Modules::groups() as $group => $group_label ) : ?>
				<?php
				$in_group = array();
				foreach ( $all as $id => $module ) {
					if ( BAFW_Modules::group_of( $id ) === $group ) {
						$in_group[ $id ] = $module;
					}
				}
				if ( ! $in_group ) {
					continue;
				}
				?>
				<h2 class="bafw-group-title"><?php echo esc_html( $group_label ); ?></h2>
				<div class="bafw-grid">
					<?php foreach ( $in_group as $id => $module ) : ?>
						<?php
						$on       = bafw_module_enabled( $id );
						$settings = admin_url( 'admin.php?page=wc-settings&tab=bright_addons&section=' . $id );
						?>
						<div class="bafw-card<?php echo $on ? ' is-on' : ''; ?>">
							<div class="bafw-card__top">
								<span class="bafw-card__icon"><?php echo wp_kses( bafw_icon( $module->icon() ), bafw_svg_kses() ); ?></span>
								<label class="bafw-switch">
									<input type="checkbox" data-module="<?php echo esc_attr( $id ); ?>" <?php checked( $on ); ?>>
									<span class="bafw-switch__slider" aria-hidden="true"></span>
									<span class="screen-reader-text"><?php echo esc_html( $module->title() ); ?></span>
								</label>
							</div>
							<h3><?php echo esc_html( $module->title() ); ?></h3>
							<p><?php echo esc_html( $module->description() ); ?></p>
							<?php if ( ! $is_pro && $module->pro_features() ) : ?>
								<details class="bafw-card__pro">
									<summary><?php esc_html_e( 'Pro adds', 'bright-addons-for-woocommerce' ); ?></summary>
									<ul>
										<?php foreach ( $module->pro_features() as $feature ) : ?>
											<li><?php echo esc_html( $feature ); ?></li>
										<?php endforeach; ?>
									</ul>
								</details>
							<?php endif; ?>
							<a class="button" href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Settings', 'bright-addons-for-woocommerce' ); ?></a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( ! $is_pro ) : ?>
				<div class="bafw-panel bafw-panel--pro bafw-dash__pro">
					<div>
						<h2><?php esc_html_e( 'Get more with Pro', 'bright-addons-for-woocommerce' ); ?></h2>
						<p><?php esc_html_e( 'Every module gets more options in Pro: conditional checkout fields, BOGO and category discounts, automatic currency by country, quote lists, coupon emails for abandoned carts, packing slips, subscription trials and much more.', 'bright-addons-for-woocommerce' ); ?></p>
						<p><?php esc_html_e( 'Using Elementor? Get Bright Addons Pro for Elementor and WooCommerce together in one bundle.', 'bright-addons-for-woocommerce' ); ?></p>
					</div>
					<a class="button button-primary bafw-btn-pro" href="<?php echo esc_url( BAFW_PRICING_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro plans', 'bright-addons-for-woocommerce' ); ?></a>
				</div>
			<?php endif; ?>

			<div class="bafw-panel bafw-more">
				<h2><?php esc_html_e( 'More free plugins from Bright Addons', 'bright-addons-for-woocommerce' ); ?></h2>
				<div class="bafw-more__grid">
					<?php foreach ( $this->sister_plugins() as $plugin ) : ?>
						<?php
						$installed = is_dir( WP_PLUGIN_DIR . '/' . $plugin['slug'] );
						$install   = admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $plugin['slug'] );
						$wporg     = 'https://wordpress.org/plugins/' . $plugin['slug'] . '/';
						?>
						<div class="bafw-more__item">
							<h3><?php echo esc_html( $plugin['name'] ); ?> <span class="bafw-tag bafw-tag--free-dark"><?php esc_html_e( 'Free', 'bright-addons-for-woocommerce' ); ?></span></h3>
							<p><?php echo esc_html( $plugin['desc'] ); ?></p>
							<p class="bafw-more__links">
								<?php if ( $installed ) : ?>
									<span class="bafw-more__installed"><?php esc_html_e( 'Installed', 'bright-addons-for-woocommerce' ); ?></span>
								<?php elseif ( current_user_can( 'install_plugins' ) ) : ?>
									<a class="button" href="<?php echo esc_url( $install ); ?>"><?php esc_html_e( 'Install free', 'bright-addons-for-woocommerce' ); ?></a>
								<?php endif; ?>
								<a href="<?php echo esc_url( $wporg ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View on WordPress.org', 'bright-addons-for-woocommerce' ); ?></a>
							</p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
