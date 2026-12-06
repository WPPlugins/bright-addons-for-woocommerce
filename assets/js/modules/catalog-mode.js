/**
 * Request a quote.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwQuote || {};

	function openForm( product, name, image ) {
		var tpl = document.getElementById( 'bafw-quote-form' );
		if ( ! tpl || ! window.bafwModal ) {
			return;
		}
		var $m = window.bafwModal.open( 'quote', cfg.title );
		var $body = window.bafwModal.body();
		$body.html( tpl.innerHTML );
		$body.find( 'input[name=product]' ).val( product );
		$body.find( '.bafw-quote-form__product' ).text( name || '' );
		if ( image && /^https?:\/\//.test( image ) ) {
			$body.find( '.bafw-quote-form__img' ).append( $( '<img alt="">' ).attr( 'src', image ) );
		} else {
			$body.find( '.bafw-quote-form__aside' ).addClass( 'no-image' );
		}
		var qty = $( 'form.cart input.qty' ).first().val();
		if ( qty ) {
			$body.find( 'input[name=qty]' ).val( qty );
		}
		$body.find( 'input[name=name]' ).trigger( 'focus' );
		return $m;
	}

	$( document ).on( 'click', '.bafw-quote-btn', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		openForm( $( this ).data( 'product' ), $( this ).data( 'name' ), $( this ).data( 'image' ) );
	} );

	$( document ).on( 'submit', '.bafw-quote-form', function ( e ) {
		e.preventDefault();
		var $f = $( this );
		var $err = $f.find( '.bafw-quote-form__error' );
		var data = $f.serializeArray();
		data.push( { name: 'nonce', value: cfg.nonce } );
		var extra = $f.data( 'items' );
		if ( extra ) {
			data.push( { name: 'items', value: JSON.stringify( extra ) } );
		}
		if ( ! $f.find( 'input[name=name]' ).val() || ! $f.find( 'input[name=email]' ).val() ) {
			$err.text( $f.find( 'input[name=email]' ).attr( 'required' ) ? ( window.bafwData.i18n.error ) : '' ).removeAttr( 'hidden' );
		}
		$f.find( 'button[type=submit]' ).prop( 'disabled', true );
		$.post( cfg.endpoint, $.param( data ) )
			.done( function ( res ) {
				if ( res && res.success ) {
					$f.replaceWith( '<div class="bafw-quote-done"><p>' + $( '<div>' ).text( res.data.message ).html() + '</p></div>' );
					$( document.body ).trigger( 'bafw:quote-sent' );
				}
			} )
			.fail( function ( xhr ) {
				var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				$err.text( msg || window.bafwData.i18n.error ).removeAttr( 'hidden' );
				$f.find( 'button[type=submit]' ).prop( 'disabled', false );
			} );
	} );

	window.bafwQuoteOpen = openForm;
} )( jQuery );
