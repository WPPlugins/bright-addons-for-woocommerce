/**
 * Discount Rules: highlight the price tier for the chosen quantity.
 */
( function () {
	'use strict';
	function update( form ) {
		var input = form.querySelector( 'input.qty, input[name=quantity]' );
		var qty = input ? parseInt( input.value, 10 ) || 1 : 1;
		var scope = form.closest( '.product, .wp-block-woocommerce-single-product, main' ) || document;
		scope.querySelectorAll( '.bafw-tiers__row' ).forEach( function ( row ) {
			var min = parseInt( row.getAttribute( 'data-min' ), 10 ) || 0;
			var max = parseInt( row.getAttribute( 'data-max' ), 10 ) || 0;
			row.classList.toggle( 'is-active', qty >= min && ( ! max || qty <= max ) );
		} );
	}
	function init() {
		document.querySelectorAll( 'form.cart' ).forEach( function ( form ) {
			update( form );
			form.addEventListener( 'input', function () {
				update( form );
			} );
			form.addEventListener( 'change', function () {
				update( form );
			} );
			form.addEventListener( 'click', function () {
				window.setTimeout( function () {
					update( form );
				}, 30 );
			} );
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
