<?php
/**
 * Product images, replaced by the Bright Addons Product Gallery Slider.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

$bafw_gs_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
$bafw_gs_module  = class_exists( 'BAFW_Modules' ) ? BAFW_Modules::get( 'gallery_slider' ) : null;
if ( $bafw_gs_product instanceof WC_Product && $bafw_gs_module instanceof BAFW_Gallery_Slider ) {
	echo $bafw_gs_module->html( $bafw_gs_product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
}
