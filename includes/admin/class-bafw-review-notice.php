<?php
/**
 * A polite, dismissible review request, shown once the plugin has been in use
 * for two weeks, only to administrators and only on the Dashboard, Plugins
 * and WooCommerce > Bright Addons screens.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review notice.
 */
final class BAFW_Review_Notice {

	/**
	 * Option that stores when the plugin was first used on this site (Unix time).
	 */
	const INSTALLED_OPTION = 'bafw_installed';

	/**
	 * Option that stores the notice state: "dismissed", or a Unix time before which the notice stays hidden.
	 */
	const STATE_OPTION = 'bafw_review_notice';

	/**
	 * Admin post action and nonce action.
	 */
	const ACTION = 'bafw_review';

	/**
	 * Days of use before the notice appears.
	 */
	const DELAY_DAYS = 14;

	/**
	 * Days to wait after "Maybe later".
	 */
	const SNOOZE_DAYS = 30;

	/**
	 * Where reviews are written.
	 */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/bright-addons-for-woocommerce/reviews/#new-post';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'remember_install_time' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Remember when the plugin first ran in the admin, so the two weeks count from real use.
	 *
	 * @return void
	 */
	public function remember_install_time() {
		if ( false === get_option( self::INSTALLED_OPTION, false ) ) {
			add_option( self::INSTALLED_OPTION, time(), '', false );
		}
	}

	/**
	 * Whether to show the notice now.
	 *
	 * @return bool
	 */
	private function should_show() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'woocommerce_page_bafw-dashboard' ), true ) ) {
			return false;
		}

		$installed = (int) get_option( self::INSTALLED_OPTION, 0 );
		if ( $installed <= 0 || ( time() - $installed ) < self::DELAY_DAYS * DAY_IN_SECONDS ) {
			return false;
		}

		$state = get_option( self::STATE_OPTION, '' );
		if ( 'dismissed' === $state ) {
			return false;
		}

		return ! ( is_numeric( $state ) && time() < (int) $state );
	}

	/**
	 * Signed link for one of the notice choices.
	 *
	 * @param string $choice review, later or done.
	 * @return string
	 */
	private function choice_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * Print the notice.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}
		?>
		<div class="notice notice-info bafw-review-notice">
			<p>
				<strong><?php esc_html_e( 'Enjoying Bright Addons for WooCommerce?', 'bright-addons-for-woocommerce' ); ?></strong>
				<?php esc_html_e( 'A quick review on WordPress.org helps other store owners find the plugin and keeps the free modules coming. Thank you!', 'bright-addons-for-woocommerce' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $this->choice_url( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'bright-addons-for-woocommerce' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->choice_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'bright-addons-for-woocommerce' ); ?></a>
				<a class="button button-link" href="<?php echo esc_url( $this->choice_url( 'done' ) ); ?>"><?php esc_html_e( 'I already did, hide this', 'bright-addons-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the choice and send the user on.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'bright-addons-for-woocommerce' ), 403 );
		}
		check_admin_referer( self::ACTION );

		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';

		if ( 'later' === $choice ) {
			update_option( self::STATE_OPTION, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS, false );
		} elseif ( 'review' === $choice || 'done' === $choice ) {
			update_option( self::STATE_OPTION, 'dismissed', false );
		}

		if ( 'review' === $choice ) {
			// A fixed, trusted address on wordpress.org.
			wp_redirect( self::REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
