/**
 * Frequently bought together.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwFbt || {};
	var f = cfg.format || {};

	function money( n ) {
		var fixed = Number( n ).toFixed( f.decimals );
		var parts = fixed.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.thousand );
		var num = parts.length > 1 && f.decimals > 0 ? parts[ 0 ] + f.decimal + parts[ 1 ] : parts[ 0 ];
		return ( f.format || '%1$s%2$s' ).replace( '%1$s', f.symbol || '' ).replace( '%2$s', num );
	}

	function update( $box ) {
		var sum = 0;
		var count = 0;
		$box.find( '.bafw-fbt__check:checked' ).each( function () {
			sum += parseFloat( $( this ).data( 'price' ) ) || 0;
			count++;
		} );
		$box.find( '.bafw-fbt__sum' ).text( money( sum ) );
		$box.find( '.bafw-fbt__add' ).prop( 'disabled', ! count );
		$box.find( '.bafw-fbt__card' ).each( function () {
			var $c = $( this ).find( '.bafw-fbt__check' );
			$( this ).toggleClass( 'is-off', $c.length > 0 && ! $c.is( ':checked' ) );
		} );
	}

	$( function () {
		$( '.bafw-fbt' ).each( function () {
			update( $( this ) );
		} );
	} );

	$( document ).on( 'change', '.bafw-fbt__check', function () {
		update( $( this ).closest( '.bafw-fbt' ) );
	} );

	$( document ).on( 'click', '.bafw-fbt__add', function ( e ) {
		e.preventDefault();
		var $btn = $( this );
		var $box = $btn.closest( '.bafw-fbt' );
		var ids = $box.find( '.bafw-fbt__check:checked' ).map( function () {
			return this.value;
		} ).get();
		if ( ! ids.length ) {
			window.bafwUtil && window.bafwUtil.toast( cfg.i18n.none );
			return;
		}
		$btn.prop( 'disabled', true ).addClass( 'loading' );
		$.post( cfg.endpoint, { ids: ids.join( ',' ), nonce: cfg.nonce } )
			.done( function ( res ) {
				if ( res && res.fragments ) {
					$.each( res.fragments, function ( key, value ) {
						$( key ).replaceWith( value );
					} );
					$( document.body ).trigger( 'added_to_cart', [ res.fragments, res.cart_hash, $btn ] );
					window.bafwUtil && window.bafwUtil.toast( cfg.i18n.added, cfg.i18n.cart, cfg.cartUrl );
				} else {
					window.bafwUtil && window.bafwUtil.toast( ( res && res.data && res.data.message ) || '' );
				}
			} )
			.fail( function ( xhr ) {
				var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				window.bafwUtil && window.bafwUtil.toast( msg || ( window.bafwData && window.bafwData.i18n.error ) );
			} )
			.always( function () {
				$btn.prop( 'disabled', false ).removeClass( 'loading' );
			} );
	} );
} )( jQuery );
