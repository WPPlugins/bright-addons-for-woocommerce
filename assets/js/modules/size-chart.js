/**
 * Size chart popup.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwSizeChart || {};
	$( document ).on( 'click', '.bafw-size-link', function ( e ) {
		e.preventDefault();
		var tpl = document.getElementById( 'bafw-size-chart-' + $( this ).data( 'chart' ) );
		if ( ! tpl || ! window.bafwModal ) {
			return;
		}
		window.bafwModal.open( 'size-chart', cfg.title );
		window.bafwModal.body().html( tpl.innerHTML );
	} );
} )( jQuery );

/* 1.0.3: Size chart / How to measure tabs */
( function ( $ ) {
	'use strict';
	$( document ).on( 'click', '.bafw-size-tab', function () {
		var $chart = $( this ).closest( '.bafw-size-chart' );
		var tab = String( $( this ).data( 'tab' ) );
		$chart.find( '.bafw-size-tab' ).removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
		$( this ).addClass( 'is-active' ).attr( 'aria-selected', 'true' );
		$chart.find( '.bafw-size-pane' ).each( function () {
			var on = String( $( this ).data( 'pane' ) ) === tab;
			$( this ).toggleClass( 'is-active', on ).prop( 'hidden', ! on );
		} );
	} );
} )( jQuery );
