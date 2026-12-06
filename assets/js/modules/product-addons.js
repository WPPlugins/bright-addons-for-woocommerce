/**
 * Product add-ons total.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwAddons || {};
	var f = cfg.format || {};

	function money( n ) {
		var fixed = Number( n ).toFixed( f.decimals );
		var parts = fixed.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.thousand );
		var num = parts.length > 1 && f.decimals > 0 ? parts[ 0 ] + f.decimal + parts[ 1 ] : parts[ 0 ];
		return ( f.format || '%1$s%2$s' ).replace( '%1$s', f.symbol || '' ).replace( '%2$s', num );
	}

	function update( $box ) {
		if ( '1' !== String( $box.data( 'total' ) ) ) {
			return;
		}
		var base = parseFloat( $box.data( 'base' ) ) || 0;
		var extra = 0;
		$box.find( 'input[type=checkbox]:checked:enabled, input[type=radio]:checked:enabled' ).each( function () {
			extra += parseFloat( $( this ).data( 'price' ) ) || 0;
		} );
		$box.find( 'select:enabled' ).each( function () {
			extra += parseFloat( $( this ).find( 'option:selected' ).data( 'price' ) ) || 0;
		} );
		$box.find( '.bafw-addon__input' ).find( 'input:enabled, textarea:enabled' ).not( '[type=checkbox], [type=radio]' ).each( function () {
			var val = String( $( this ).val() || '' );
			var price = parseFloat( $( this ).data( 'price' ) ) || 0;
			var per = $( this ).closest( '.bafw-addon' ).attr( 'data-per' );
			if ( per === 'unit' ) {
				extra += price * ( parseFloat( val ) || 0 );
			} else if ( per === 'char' ) {
				extra += price * val.replace( /\s+/g, '' ).length;
			} else if ( val ) {
				extra += price;
			}
		} );
		var qty = parseFloat( $box.closest( 'form' ).find( 'input.qty' ).val() ) || 1;
		$box.find( '.bafw-addons__total strong' ).text( money( ( base + extra ) * qty ) );
	}

	$( function () {
		$( '.bafw-addons' ).each( function () {
			update( $( this ) );
		} );
	} );
	$( document.body ).on( 'bafw:quick-view-loaded', function ( e, $body ) {
		$( $body ).find( '.bafw-addons' ).each( function () {
			update( $( this ) );
		} );
	} );
	$( document ).on( 'input', '.bafw-addon__input input, .bafw-addon__input textarea', function () {
		var max = parseInt( $( this ).attr( 'maxlength' ), 10 ) || 0;
		$( this ).siblings( '.bafw-addon__count' ).text( String( $( this ).val() ).length + ' / ' + max );
	} );
	$( document ).on( 'change input', '.bafw-addons :input, form.cart input.qty', function () {
		update( $( this ).closest( 'form' ).find( '.bafw-addons' ) );
	} );
	$( document ).on( 'found_variation', '.variations_form', function ( e, variation ) {
		var $box = $( this ).find( '.bafw-addons' );
		if ( variation && variation.display_price !== undefined ) {
			$box.data( 'base', variation.display_price );
			update( $box );
		}
	} );
} )( jQuery );
