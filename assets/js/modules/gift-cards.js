/**
 * Gift card balance check.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwGc || {};
	$( document ).on( 'submit', '.bafw-gc-balance', function ( e ) {
		e.preventDefault();
		var $f = $( this );
		var $out = $f.find( '.bafw-gc-balance__out' );
		$out.removeClass( 'is-error' ).text( '…' );
		$.post( cfg.endpoint, { code: $f.find( 'input[name=code]' ).val(), nonce: cfg.nonce } )
			.done( function ( res ) {
				$out.text( res && res.data ? res.data.message : '' );
			} )
			.fail( function ( xhr ) {
				var m = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				$out.addClass( 'is-error' ).text( m || '' );
			} );
	} );
} )( jQuery );

/* 1.0.3: live card preview, Custom amount button, designs and delivery choice */
( function ( $ ) {
	'use strict';
	function amountText( $gc ) {
		var $custom = $gc.find( 'input[name=bafw_gc_custom]' );
		var $picked = $gc.find( 'input[name=bafw_gc_amount]:checked' );
		if ( $picked.length && 'custom' === $picked.val() ) {
			var v = parseFloat( $custom.val() );
			return isNaN( v ) ? '' : ( $gc.data( 'symbol' ) || '' ) + v.toFixed( 2 );
		}
		return $picked.length ? $picked.next( 'span' ).text() : $gc.find( '.bafw-gc-card__amount' ).text();
	}
	function sync( $gc ) {
		var custom = 'custom' === $gc.find( 'input[name=bafw_gc_amount]:checked' ).val();
		$gc.find( '.bafw-gc__custom' ).prop( 'hidden', ! custom );
		$gc.find( 'input[name=bafw_gc_custom]' ).prop( 'required', custom );
		$gc.find( '.bafw-gc-card__amount' ).text( amountText( $gc ) );
		var toMe = 'me' === $gc.find( 'input[name=bafw_gc_delivery]:checked' ).val();
		$gc.find( '.bafw-gc__who .bafw-gc__to, .bafw-gc__who .bafw-gc__half' ).prop( 'hidden', toMe );
		$gc.find( 'input[name=bafw_gc_to]' ).prop( 'required', ! toMe );
		var $d = $gc.find( 'input[name=bafw_gc_design]:checked' );
		if ( $d.length ) {
			var $card = $gc.find( '.bafw-gc-card' );
			$card.attr( 'style', 'background:' + $d.data( 'bg' ) ).attr( 'data-design', $d.val() );
			$card.find( '.bafw-gc-card__label' ).text( $d.data( 'label' ) );
		}
	}
	$( document ).on( 'change input', '.bafw-gc input', function () {
		sync( $( this ).closest( '.bafw-gc' ) );
	} );
	$( function () {
		$( '.bafw-gc' ).each( function () {
			sync( $( this ) );
		} );
	} );
} )( jQuery );
