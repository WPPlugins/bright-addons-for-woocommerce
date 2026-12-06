/**
 * Buy now: follow the variation form state and make sure the form posts as a normal add to cart.
 */
( function ( $ ) {
	'use strict';
	$( document ).on( 'show_variation', '.variations_form', function () {
		$( this ).find( '.bafw-buy-now' ).removeClass( 'disabled' );
	} );
	$( document ).on( 'hide_variation reset_data', '.variations_form', function () {
		$( this ).find( '.bafw-buy-now' ).addClass( 'disabled' );
	} );
	// Pro "Before Add to cart" position.
	$( function () {
		$( '.bafw-buy-now--first' ).each( function () {
			var $add = $( this ).closest( 'form' ).find( '.single_add_to_cart_button' ).first();
			if ( $add.length ) {
				$( this ).insertBefore( $add ).addClass( 'is-first' );
			}
		} );
	} );
	$( document ).on( 'click', '.bafw-buy-now', function ( e ) {
		var $b = $( this );
		if ( $b.hasClass( 'disabled' ) ) {
			e.preventDefault();
			var $form = $b.closest( 'form' );
			if ( window.wc_add_to_cart_variation_params && $form.hasClass( 'variations_form' ) ) {
				window.alert( window.wc_add_to_cart_variation_params.i18n_make_a_selection_text );
			}
			return;
		}
		// Simple products: the main button carries the product id; send it with our button too.
		$b.closest( 'form' ).find( '.bafw-buy-now-id' ).prop( 'disabled', ! $b.closest( 'form' ).find( 'button[name=add-to-cart]' ).length );
	} );
} )( jQuery );
