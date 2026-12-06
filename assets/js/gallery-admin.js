/**
 * Product Gallery Slider: variation gallery picker in the product editor.
 */
( function ( $ ) {
	'use strict';
	var L = window.bafwVGallery || {};

	function sync( box ) {
		var ids = box.find( '.bafw-vg__list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		box.find( '.bafw-vg__value' ).val( ids.join( ',' ) );
		var max = parseInt( box.data( 'max' ), 10 ) || 0;
		box.find( '.bafw-vg__add' ).prop( 'disabled', max > 0 && ids.length >= max );
		box.closest( '.woocommerce_variation' ).addClass( 'variation-needs-update' );
		$( 'button.cancel-variation-changes, button.save-variation-changes' ).prop( 'disabled', false );
		$( '#variable_product_options' ).trigger( 'woocommerce_variations_input_changed' );
	}

	function sortable( box ) {
		box.find( '.bafw-vg__list' ).sortable( {
			items: 'li',
			cursor: 'move',
			update: function () {
				sync( box );
			}
		} );
		var max = parseInt( box.data( 'max' ), 10 ) || 0;
		box.find( '.bafw-vg__add' ).prop( 'disabled', max > 0 && box.find( '.bafw-vg__list li' ).length >= max );
	}

	$( document ).on( 'woocommerce_variations_loaded woocommerce_variations_added', function () {
		$( '.bafw-vg' ).each( function () {
			sortable( $( this ) );
		} );
	} );

	$( document ).on( 'click', '.bafw-vg__remove', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.bafw-vg' );
		$( this ).closest( 'li' ).remove();
		sync( box );
	} );

	$( document ).on( 'click', '.bafw-vg__add', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.bafw-vg' );
		var max = parseInt( box.data( 'max' ), 10 ) || 0;
		var frame = window.wp.media( {
			title: L.title,
			button: { text: L.button },
			library: { type: 'image' },
			multiple: true
		} );
		frame.on( 'select', function () {
			var list = box.find( '.bafw-vg__list' );
			var have = list.find( 'li' ).map( function () {
				return String( $( this ).data( 'id' ) );
			} ).get();
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				if ( have.indexOf( String( a.id ) ) !== -1 ) {
					return;
				}
				if ( max > 0 && list.find( 'li' ).length >= max ) {
					box.find( '.bafw-vg__msg' ).remove();
					box.find( '.bafw-vg__add' ).after( $( '<span class="bafw-vg__msg">' ).text( ( L.full || '' ).replace( '%d', max ) ) );
					return;
				}
				var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				var li = $( '<li>' ).attr( 'data-id', a.id ).data( 'id', a.id );
				li.append( $( '<img alt="">' ).attr( 'src', url ) );
				li.append( $( '<button type="button" class="bafw-vg__remove">&times;</button>' ).attr( 'aria-label', L.remove ) );
				list.append( li );
				have.push( String( a.id ) );
			} );
			sync( box );
		} );
		frame.open();
	} );
}( jQuery ) );
