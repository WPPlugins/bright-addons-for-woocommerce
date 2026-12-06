/**
 * Min / Max quantity: plus and minus buttons and a live message under the quantity box.
 */
( function ( $ ) {
	'use strict';

	function rulesFor( $input ) {
		var $form = $input.closest( 'form.cart' );
		var $rules = $form.find( '.bafw-qty-rules' ).first();
		if ( ! $rules.length ) {
			$rules = $form.prevAll( '.bafw-qty-rules' ).first();
		}
		if ( ! $rules.length ) {
			$rules = $( '.bafw-qty-rules' ).first();
		}
		return $rules;
	}

	function num( v, d ) {
		var n = parseFloat( v );
		return isNaN( n ) ? d : n;
	}

	function check( $input ) {
		var $rules = rulesFor( $input );
		if ( ! $rules.length ) {
			return;
		}
		var $box = $input.closest( '.quantity' );
		var $msg = $box.next( '.bafw-qty-msg' );
		if ( ! $msg.length ) {
			$msg = $( '<p class="bafw-qty-msg" role="alert" hidden></p>' ).insertAfter( $box );
		}
		var val = num( $input.val(), 0 );
		var min = num( $input.attr( 'min' ), 0 );
		var max = num( $input.attr( 'max' ), 0 );
		var step = num( $input.attr( 'step' ), 1 );
		var text = '';
		if ( min && val < min ) {
			text = String( $rules.data( 'msg-min' ) || '' ).replace( '{qty}', min );
		} else if ( max > 0 && val > max ) {
			text = String( $rules.data( 'msg-max' ) || '' ).replace( '{qty}', max );
		} else if ( step > 1 && ( val - ( min || 0 ) ) % step !== 0 && val % step !== 0 ) {
			text = String( $rules.data( 'msg-step' ) || '' ).replace( '{qty}', step );
		}
		$msg.text( text ).prop( 'hidden', ! text );
		$box.toggleClass( 'is-invalid', !! text );
		$input.attr( 'aria-invalid', text ? 'true' : 'false' );
	}

	function addButtons() {
		$( '.bafw-qty-rules' ).each( function () {
			var $scope = $( this ).closest( 'form.cart' );
			if ( ! $scope.length ) {
				$scope = $( this ).parent();
			}
			$scope.find( '.quantity' ).add( $( this ).nextAll( 'form.cart' ).find( '.quantity' ) ).each( function () {
				var $q = $( this );
				var $input = $q.find( 'input.qty' );
				if ( $q.hasClass( 'bafw-qty' ) || ! $input.length || 'hidden' === $input.attr( 'type' ) || $q.find( '.plus, .minus, button' ).length ) {
					return;
				}
				$q.addClass( 'bafw-qty' );
				$input.before( '<button type="button" class="bafw-qty__btn bafw-qty__minus" aria-label="-">&minus;</button>' );
				$input.after( '<button type="button" class="bafw-qty__btn bafw-qty__plus" aria-label="+">+</button>' );
			} );
		} );
	}

	$( document ).on( 'click', '.bafw-qty__btn', function () {
		var $input = $( this ).siblings( 'input.qty' );
		var step = num( $input.attr( 'step' ), 1 ) || 1;
		var min = num( $input.attr( 'min' ), 0 );
		var max = num( $input.attr( 'max' ), 0 );
		var val = num( $input.val(), min || 0 );
		val = $( this ).hasClass( 'bafw-qty__plus' ) ? val + step : val - step;
		if ( min && val < min ) {
			val = min;
		}
		if ( max > 0 && val > max ) {
			val = max;
		}
		$input.val( val ).trigger( 'change' );
	} );

	$( document ).on( 'input change', 'form.cart input.qty', function () {
		check( $( this ) );
	} );

	$( function () {
		addButtons();
	} );
	$( document ).on( 'found_variation show_variation', 'form.variations_form', addButtons );
	$( document.body ).on( 'bafw:quick-view-loaded', addButtons );
} )( jQuery );
