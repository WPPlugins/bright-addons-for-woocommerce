<?php
/**
 * WooCommerce > Settings > Bright Addons tab.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab with a section per module.
 */
class BAFW_Settings_Page extends WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'bright_addons';
		$this->label = __( 'Bright Addons', 'bright-addons-for-woocommerce' );
		parent::__construct();
		add_action( 'woocommerce_settings_' . $this->id, array( $this, 'header' ), 5 );
		add_action( 'woocommerce_after_settings_' . $this->id, array( $this, 'pro_preview' ) );
	}

	/**
	 * Sections: Modules first, then one per module.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		$sections = array( '' => __( 'Modules', 'bright-addons-for-woocommerce' ) );
		foreach ( BAFW_Modules::all() as $id => $module ) {
			$sections[ $id ] = $module->title();
		}
		return (array) apply_filters( 'bafw_settings_sections', $sections );
	}

	/**
	 * Modules section: an on/off switch per module.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$fields = array(
			array(
				'title' => __( 'Modules', 'bright-addons-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Turn each module on or off. A module that is off loads no code on your store. The same switches are on the WooCommerce > Bright Addons screen.', 'bright-addons-for-woocommerce' ),
				'id'    => 'bafw_modules_options',
			),
		);

		foreach ( BAFW_Modules::all() as $id => $module ) {
			$fields[] = array(
				'title'   => $module->title(),
				'desc'    => $module->description(),
				'id'      => 'bafw_module_' . $id,
				'type'    => 'checkbox',
				'default' => 'yes',
			);
		}

		$fields[] = array(
			'type' => 'sectionend',
			'id'   => 'bafw_modules_options',
		);

		return $fields;
	}

	/**
	 * Fields for a module section.
	 *
	 * @param string $section_id Section.
	 * @return array
	 */
	protected function get_settings_for_section_core( $section_id ) {
		if ( '' === $section_id ) {
			return $this->get_settings_for_default_section();
		}

		$module = BAFW_Modules::get( $section_id );
		if ( ! $module ) {
			return (array) apply_filters( 'bafw_settings_section_' . sanitize_key( $section_id ), array() );
		}

		return $module->settings();
	}

	/**
	 * Small header with a notice when the module is off.
	 */
	public function header() {
		global $current_section;

		echo '<div class="bafw-settings-head"><img src="' . esc_url( BAFW_URL . 'assets/img/icon.svg' ) . '" width="28" height="28" alt=""> <strong>' . esc_html__( 'Bright Addons for WooCommerce', 'bright-addons-for-woocommerce' ) . '</strong>';
		if ( ! bafw_is_pro() ) {
			echo ' <a class="bafw-settings-pro" href="' . esc_url( BAFW_PRICING_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'More options in Pro', 'bright-addons-for-woocommerce' ) . '</a>';
		}
		echo '</div>';

		if ( $current_section && BAFW_Modules::get( $current_section ) && ! bafw_module_enabled( $current_section ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This module is off. Its settings are saved but have no effect until you turn it on in the Modules section.', 'bright-addons-for-woocommerce' ) . '</p></div>';
		}
	}

	/**
	 * Free version: what Pro adds to this module, with a screenshot, under the settings.
	 */
	public function pro_preview() {
		global $current_section;
		if ( bafw_is_pro() || ! $current_section ) {
			return;
		}
		$module = BAFW_Modules::get( $current_section );
		if ( ! $module ) {
			return;
		}
		$file     = 'assets/img/upgrade/' . str_replace( '_', '-', sanitize_key( $current_section ) ) . '.jpg';
		$features = $module->pro_features();
		if ( ! $features && ! file_exists( BAFW_PATH . $file ) ) {
			return;
		}
		echo '<div class="bafw-pro-preview"><div class="bafw-pro-preview__text">';
		echo '<span class="bafw-pro-preview__badge">PRO</span>';
		/* translators: %s: module name */
		echo '<h2>' . esc_html( sprintf( __( 'Do more with %s in Pro', 'bright-addons-for-woocommerce' ), $module->title() ) ) . '</h2>';
		if ( $features ) {
			echo '<ul>';
			foreach ( $features as $feature ) {
				echo '<li>' . esc_html( $feature ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p><a class="button button-primary bafw-pro-preview__btn" href="' . esc_url( BAFW_PRICING_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'See Pro plans', 'bright-addons-for-woocommerce' ) . '</a></p>';
		echo '<p class="bafw-pro-preview__note">' . esc_html__( 'Pro is a separate plugin from brightaddons.com. Everything in this free plugin keeps working without it.', 'bright-addons-for-woocommerce' ) . '</p>';
		echo '</div>';
		if ( file_exists( BAFW_PATH . $file ) ) {
			/* translators: %s: module name */
			echo '<figure class="bafw-pro-preview__shot"><img src="' . esc_url( BAFW_URL . $file ) . '" loading="lazy" alt="' . esc_attr( sprintf( __( '%s Pro options', 'bright-addons-for-woocommerce' ), $module->title() ) ) . '"></figure>';
		}
		echo '</div>';
	}
}
