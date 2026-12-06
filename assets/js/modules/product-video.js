/**
 * Product video.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwVideo || {};

	function play( type, src ) {
		if ( ! window.bafwModal ) {
			return;
		}
		window.bafwModal.open( 'video', cfg.title );
		var $wrap = $( '<div class="bafw-video-frame"></div>' );
		if ( 'file' === type ) {
			$wrap.append( $( '<video controls autoplay playsinline></video>' ).attr( 'src', src ) );
		} else {
			$wrap.append( $( '<iframe allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>' ).attr( 'src', src ).attr( 'title', cfg.title ) );
		}
		window.bafwModal.body().empty().append( $wrap );
	}

	$( function () {
		var $ui = $( '.bafw-video-ui' ).first();
		var $gallery = $( '.woocommerce-product-gallery' ).first();
		if ( $ui.length ) {
			var $list = $ui.find( '.bafw-video-list' );
			if ( $gallery.length ) {
				var $stage = $gallery.find( '.woocommerce-product-gallery__wrapper, .flex-viewport' ).first();
				$gallery.css( 'position', 'relative' );
				$ui.children( '.bafw-video-btn--main, .bafw-video-badge' ).appendTo( $gallery );
				var $main = $gallery.children( '.bafw-video-btn--main' );
				// The gallery slider builds its markup after load: center the play button on the
				// main image and keep the video list last.
				var place = function () {
					var $vp = $gallery.find( '.flex-viewport' ).first();
					if ( $vp.length ) {
						$main.appendTo( $vp );
					}
					if ( $list.length ) {
						$list.appendTo( $gallery );
					}
				};
				if ( $list.length ) {
					$list.appendTo( $gallery );
				}
				$( window ).on( 'load', place );
				window.setTimeout( place, 1200 );
				$ui.remove();
				if ( ! $stage.length ) {
					$gallery.addClass( 'bafw-has-video' );
				}
			} else {
				$ui.addClass( 'is-inline' ).removeAttr( 'hidden' );
			}
		}
	} );

	$( document ).on( 'click', '.bafw-video-btn, .bafw-video-badge, .bafw-video-chip, .bafw-video-card', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		play( $( this ).data( 'type' ), $( this ).data( 'src' ) );
	} );
	$( document.body ).on( 'bafw:modal-closed', function () {
		$( '.bafw-video-frame' ).remove();
	} );
	window.bafwVideoPlay = play;
} )( jQuery );
