/**
 * Bright Addons for WooCommerce: front end.
 */
( function ( $ ) {
	'use strict';

	var data = window.bafwData || {};
	var i18n = data.i18n || {};

	/* --------------------------------------------------------------- */
	/* Helpers                                                          */
	/* --------------------------------------------------------------- */

	var Util = {
		getCookieIds: function ( name ) {
			var match = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
			if ( ! match ) {
				return [];
			}
			return decodeURIComponent( match[ 1 ] )
				.split( ',' )
				.map( function ( v ) {
					return parseInt( v, 10 );
				} )
				.filter( function ( v ) {
					return v > 0;
				} );
		},

		setCookieIds: function ( name, ids ) {
			var value = ids.join( ',' );
			var expires = new Date( Date.now() + ( value ? 30 : -1 ) * 864e5 ).toUTCString();
			var secure = 'https:' === window.location.protocol ? '; Secure' : '';
			document.cookie = name + '=' + encodeURIComponent( value ) + '; expires=' + expires + '; path=/; SameSite=Lax' + secure;
		},

		escape: function ( text ) {
			return $( '<div>' ).text( String( text ) ).html();
		},

		toastTimer: null,

		toast: function ( message, linkText, linkUrl, onLink ) {
			var $toast = $( '.bafw-toast' );
			if ( ! $toast.length ) {
				$toast = $( '<div class="bafw-toast" role="status" aria-live="polite"></div>' ).appendTo( document.body );
			}
			var html = '<span>' + Util.escape( message ) + '</span>';
			if ( linkText ) {
				html += ' <a href="' + Util.escape( linkUrl || '#' ) + '" class="bafw-toast__link">' + Util.escape( linkText ) + '</a>';
			}
			$toast.html( html ).addClass( 'is-visible' );
			if ( onLink ) {
				$toast.find( '.bafw-toast__link' ).one( 'click', function ( e ) {
					e.preventDefault();
					$toast.removeClass( 'is-visible' );
					onLink();
				} );
			}
			clearTimeout( Util.toastTimer );
			Util.toastTimer = setTimeout( function () {
				$toast.removeClass( 'is-visible' );
			}, 4000 );
		},
	};

	/* --------------------------------------------------------------- */
	/* Modal                                                            */
	/* --------------------------------------------------------------- */

	var Modal = {
		$el: null,
		lastFocus: null,

		open: function ( type, label ) {
			Modal.lastFocus = document.activeElement;
			if ( ! Modal.$el ) {
				Modal.$el = $(
					'<div class="bafw-modal" role="dialog" aria-modal="true" hidden>' +
						'<div class="bafw-modal__overlay" data-bafw-close></div>' +
						'<div class="bafw-modal__box" tabindex="-1">' +
						'<button type="button" class="bafw-modal__close" data-bafw-close aria-label="' + Util.escape( i18n.close || 'Close' ) + '">&times;</button>' +
						'<div class="bafw-modal__body"></div>' +
						'</div>' +
						'</div>'
				).appendTo( document.body );

				Modal.$el.on( 'click', '[data-bafw-close]', function ( e ) {
					e.preventDefault();
					Modal.close();
				} );
				$( document ).on( 'keydown.bafwModal', function ( e ) {
					if ( ! Modal.isOpen() ) {
						return;
					}
					if ( 'Escape' === e.key ) {
						Modal.close();
					} else if ( 'Tab' === e.key ) {
						Modal.trap( e );
					}
				} );
			}

			Modal.$el
				.attr( 'aria-label', label || '' )
				.attr( 'data-type', type )
				.removeAttr( 'hidden' );
			Modal.loading();
			$( 'html' ).addClass( 'bafw-modal-open' );
			Modal.$el.find( '.bafw-modal__box' ).trigger( 'focus' );
			return Modal.$el;
		},

		loading: function () {
			Modal.body().html( '<div class="bafw-loading"><span class="bafw-spinner" aria-hidden="true"></span><span>' + Util.escape( i18n.loading || '' ) + '</span></div>' );
		},

		body: function () {
			return Modal.$el.find( '.bafw-modal__body' );
		},

		isOpen: function () {
			return Modal.$el && ! Modal.$el.is( '[hidden]' );
		},

		trap: function ( e ) {
			var $f = Modal.$el.find( 'a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea, [tabindex]:not([tabindex="-1"])' ).filter( ':visible' );
			if ( ! $f.length ) {
				return;
			}
			var first = $f.get( 0 );
			var last = $f.get( $f.length - 1 );
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		},

		close: function () {
			if ( ! Modal.$el ) {
				return;
			}
			Modal.$el.attr( 'hidden', 'hidden' );
			Modal.body().empty();
			$( 'html' ).removeClass( 'bafw-modal-open' );
			$( document.body ).trigger( 'bafw:modal-closed' );
			if ( Modal.lastFocus && Modal.lastFocus.focus ) {
				Modal.lastFocus.focus();
			}
		},
	};

	window.bafwModal = Modal;
	window.bafwUtil = Util;

	/* --------------------------------------------------------------- */
	/* Wishlist                                                         */
	/* --------------------------------------------------------------- */

	var Wishlist = {
		cfg: data.wishlist,
		ids: [],

		init: function () {
			if ( ! Wishlist.cfg ) {
				return;
			}
			Wishlist.ids = Wishlist.cfg.loggedIn ? ( Wishlist.cfg.ids || [] ).map( Number ) : Util.getCookieIds( Wishlist.cfg.cookie );
			Wishlist.mark();

			$( document ).on( 'click', 'button.bafw-wishlist-btn', Wishlist.toggle );
			$( document ).on( 'click', '.bafw-wishlist-table .bafw-remove', Wishlist.removeRow );
			$( document.body ).on( 'added_to_cart', function ( e, fragments, hash, $button ) {
				if ( Wishlist.cfg.removeOnCart && $button && $button.closest( '.bafw-wishlist-table' ).length ) {
					var id = parseInt( $button.data( 'product_id' ), 10 );
					Wishlist.ids = Wishlist.ids.filter( function ( v ) {
						return v !== id;
					} );
					Wishlist.dropRow( $button.closest( 'tr' ) );
					Wishlist.mark();
				}
			} );
		},

		mark: function () {
			$( 'button.bafw-wishlist-btn' ).each( function () {
				var $b = $( this );
				var on = Wishlist.ids.indexOf( parseInt( $b.data( 'product' ), 10 ) ) !== -1;
				$b.toggleClass( 'is-active', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
				$b.find( '.bafw-btn__text' ).text( on ? $b.data( 'text-added' ) : $b.data( 'text-add' ) );
			} );
			$( '[data-bafw-count="wishlist"]' ).text( Wishlist.ids.length );
		},

		send: function ( id ) {
			var body = new window.FormData();
			body.append( 'product', id );
			body.append( 'nonce', Wishlist.cfg.nonce || '' );
			return window
				.fetch( Wishlist.cfg.endpoint, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} );
		},

		toggle: function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			var $b = $( this );
			if ( $b.hasClass( 'is-loading' ) ) {
				return;
			}
			$b.addClass( 'is-loading' );
			Wishlist.send( parseInt( $b.data( 'product' ), 10 ) )
				.then( function ( res ) {
					$b.removeClass( 'is-loading' );
					if ( ! res || ! res.success ) {
						Util.toast( ( res && res.data && res.data.message ) || i18n.error );
						return;
					}
					Wishlist.ids = ( res.data.ids || [] ).map( Number );
					Wishlist.mark();
					Util.toast(
						res.data.added ? Wishlist.cfg.i18n.added : Wishlist.cfg.i18n.removed,
						res.data.added && Wishlist.cfg.pageUrl ? Wishlist.cfg.i18n.view : '',
						Wishlist.cfg.pageUrl
					);
					$( document.body ).trigger( 'bafw:wishlist-changed', [ Wishlist.ids ] );
				} )
				.catch( function () {
					$b.removeClass( 'is-loading' );
					Util.toast( i18n.error );
				} );
		},

		removeRow: function ( e ) {
			e.preventDefault();
			var $a = $( this );
			var $row = $a.closest( 'tr' );
			$row.addClass( 'is-removing' );
			Wishlist.send( parseInt( $a.data( 'product' ), 10 ) )
				.then( function ( res ) {
					if ( res && res.success ) {
						Wishlist.ids = ( res.data.ids || [] ).map( Number );
						Wishlist.mark();
						Wishlist.dropRow( $row );
					} else {
						window.location.href = $a.attr( 'href' );
					}
				} )
				.catch( function () {
					window.location.href = $a.attr( 'href' );
				} );
		},

		dropRow: function ( $row ) {
			var $table = $row.closest( 'table' );
			$row.fadeOut( 200, function () {
				$row.remove();
				if ( ! $table.find( 'tbody tr' ).length ) {
					window.location.reload();
				}
			} );
		},
	};

	/* --------------------------------------------------------------- */
	/* Quick view                                                       */
	/* --------------------------------------------------------------- */

	var QuickView = {
		cfg: data.quickView,
		current: 0,

		init: function () {
			if ( ! QuickView.cfg ) {
				return;
			}
			$( document ).on( 'click', '.bafw-qv-btn', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				QuickView.open( parseInt( $( this ).data( 'product' ), 10 ) );
			} );
			$( document ).on( 'click', '.bafw-qv-nav', function ( e ) {
				e.preventDefault();
				QuickView.open( parseInt( $( this ).data( 'product' ), 10 ) );
			} );
			$( document ).on( 'submit', '.bafw-modal .bafw-qv form.cart', QuickView.addToCart );
			$( document ).on( 'found_variation', '.bafw-modal .variations_form', function ( e, variation ) {
				QuickView.swapImage( variation && variation.image ? variation.image : null );
			} );
			$( document ).on( 'reset_image', '.bafw-modal .variations_form', function () {
				QuickView.swapImage( null );
			} );
		},

		ids: function () {
			var seen = [];
			$( '.bafw-qv-btn' ).each( function () {
				var id = parseInt( $( this ).data( 'product' ), 10 );
				if ( seen.indexOf( id ) === -1 ) {
					seen.push( id );
				}
			} );
			return seen;
		},

		open: function ( id ) {
			QuickView.current = id;
			Modal.open( 'quick-view', QuickView.cfg.i18n.title );
			window
				.fetch( QuickView.cfg.endpoint + ( QuickView.cfg.endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'product=' + id, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					if ( QuickView.current !== id || ! Modal.isOpen() ) {
						return;
					}
					if ( ! res || ! res.success ) {
						Modal.body().html( '<p class="bafw-error">' + Util.escape( ( res && res.data && res.data.message ) || i18n.error ) + '</p>' );
						return;
					}
					var $body = Modal.body();
					$body.html( res.data.html );
					QuickView.nav( $body, id );
					var $form = $body.find( '.variations_form' );
					if ( $form.length && $.fn.wc_variation_form ) {
						$form.wc_variation_form();
						$form.trigger( 'check_variations' );
					}
					$( document.body ).trigger( 'bafw:quick-view-loaded', [ $body, id ] );
				} )
				.catch( function () {
					Modal.body().html( '<p class="bafw-error">' + Util.escape( i18n.error ) + '</p>' );
				} );
		},

		nav: function ( $body, id ) {
			if ( ! QuickView.cfg.nav ) {
				return;
			}
			var ids = QuickView.ids();
			var index = ids.indexOf( id );
			if ( index === -1 || ids.length < 2 ) {
				return;
			}
			var prev = ids[ ( index - 1 + ids.length ) % ids.length ];
			var next = ids[ ( index + 1 ) % ids.length ];
			$body.prepend(
				'<div class="bafw-qv-navs">' +
					'<button type="button" class="bafw-qv-nav bafw-qv-nav--prev" data-product="' + prev + '" aria-label="' + Util.escape( QuickView.cfg.i18n.prev ) + '">&lsaquo;</button>' +
					'<button type="button" class="bafw-qv-nav bafw-qv-nav--next" data-product="' + next + '" aria-label="' + Util.escape( QuickView.cfg.i18n.next ) + '">&rsaquo;</button>' +
					'</div>'
			);
		},

		swapImage: function ( image ) {
			var $img = Modal.$el ? Modal.$el.find( '.bafw-qv__main img' ).first() : $();
			if ( ! $img.length ) {
				return;
			}
			if ( ! $img.data( 'bafw-original' ) ) {
				$img.data( 'bafw-original', { src: $img.attr( 'src' ), srcset: $img.attr( 'srcset' ) || '' } );
			}
			var original = $img.data( 'bafw-original' );
			if ( image && image.src ) {
				$img.attr( 'src', image.src ).attr( 'srcset', image.srcset || '' );
			} else {
				$img.attr( 'src', original.src ).attr( 'srcset', original.srcset );
			}
		},

		addToCart: function ( e ) {
			var $form = $( this );
			var $qv = $form.closest( '.bafw-qv' );
			if ( $form.hasClass( 'grouped_form' ) || $form.attr( 'enctype' ) === 'multipart/form-data' && $form.find( 'input[type=file]' ).length ) {
				return;
			}
			e.preventDefault();

			var $button = $form.find( '.single_add_to_cart_button' );
			if ( $button.is( '.disabled' ) ) {
				return;
			}
			var body = new window.FormData( this );
			body.append( 'product_id', $qv.data( 'product' ) );
			body.append( 'bafw_qv_nonce', $qv.data( 'nonce' ) || '' );
			body.delete( 'add-to-cart' );

			$button.addClass( 'loading' ).prop( 'disabled', true );

			window
				.fetch( QuickView.cfg.cartUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					$button.removeClass( 'loading' ).prop( 'disabled', false );
					if ( res && res.fragments ) {
						$.each( res.fragments, function ( key, value ) {
							$( key ).replaceWith( value );
						} );
						$( document.body ).trigger( 'added_to_cart', [ res.fragments, res.cart_hash, $button ] );
						Util.toast( QuickView.cfg.i18n.added, QuickView.cfg.i18n.cart, QuickView.cfg.cartPage );
						Modal.close();
						return;
					}
					Util.toast( ( res && res.data && res.data.message ) || i18n.error );
				} )
				.catch( function () {
					$button.removeClass( 'loading' ).prop( 'disabled', false );
					Util.toast( i18n.error );
				} );
		},
	};

	/* --------------------------------------------------------------- */
	/* Compare                                                          */
	/* --------------------------------------------------------------- */

	var Compare = {
		cfg: data.compare,
		ids: [],

		init: function () {
			if ( ! Compare.cfg ) {
				return;
			}
			Compare.ids = Util.getCookieIds( Compare.cfg.cookie ).slice( 0, Compare.cfg.max );
			Compare.mark();

			$( document ).on( 'click', 'button.bafw-compare-btn', Compare.toggle );
			$( document ).on( 'click', '.bafw-compare-remove', Compare.remove );
			$( document ).on( 'click', '[data-bafw-compare-open]', function ( e ) {
				e.preventDefault();
				Compare.openPopup();
			} );
			$( document ).on( 'click', '[data-bafw-compare-clear]', function ( e ) {
				e.preventDefault();
				Compare.save( [] );
				Compare.refresh();
			} );
		},

		save: function ( ids ) {
			Compare.ids = ids;
			Util.setCookieIds( Compare.cfg.cookie, ids );
			Compare.mark();
			$( document.body ).trigger( 'bafw:compare-changed', [ ids ] );
		},

		mark: function () {
			$( 'button.bafw-compare-btn' ).each( function () {
				var $b = $( this );
				var on = Compare.ids.indexOf( parseInt( $b.data( 'product' ), 10 ) ) !== -1;
				$b.toggleClass( 'is-active', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
				$b.find( '.bafw-btn__text' ).text( on ? $b.data( 'text-added' ) : $b.data( 'text-add' ) );
			} );
			$( '[data-bafw-count="compare"]' ).text( Compare.ids.length );
			$( '.bafw-compare-count' ).prop( 'hidden', ! Compare.ids.length );
		},

		toggle: function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			var id = parseInt( $( this ).data( 'product' ), 10 );
			var ids = Compare.ids.slice();
			var index = ids.indexOf( id );

			if ( index !== -1 ) {
				ids.splice( index, 1 );
				Compare.save( ids );
				Util.toast( Compare.cfg.i18n.removed );
				return;
			}

			ids.push( id );
			var full = false;
			while ( ids.length > Compare.cfg.max ) {
				ids.shift();
				full = true;
			}
			Compare.save( ids );

			if ( 'popup' === Compare.cfg.afterAdd ) {
				Compare.openPopup();
				if ( full ) {
					Util.toast( Compare.cfg.i18n.full.replace( '%d', Compare.cfg.max ) );
				}
			} else {
				Util.toast( full ? Compare.cfg.i18n.full.replace( '%d', Compare.cfg.max ) : Compare.cfg.i18n.added, Compare.cfg.i18n.now, Compare.cfg.pageUrl || '#', Compare.cfg.pageUrl ? null : Compare.openPopup );
			}
		},

		load: function () {
			return window
				.fetch( Compare.cfg.endpoint + ( Compare.cfg.endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ids=' + Compare.ids.join( ',' ), { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} );
		},

		openPopup: function () {
			Modal.open( 'compare', Compare.cfg.i18n.title );
			Compare.fill( Modal.body() );
		},

		fill: function ( $target ) {
			Compare.load()
				.then( function ( res ) {
					if ( res && res.success ) {
						$target.html( res.data.html );
						$( document.body ).trigger( 'bafw:compare-loaded', [ $target ] );
					} else {
						$target.html( '<p class="bafw-error">' + Util.escape( i18n.error ) + '</p>' );
					}
				} )
				.catch( function () {
					$target.html( '<p class="bafw-error">' + Util.escape( i18n.error ) + '</p>' );
				} );
		},

		refresh: function () {
			var $page = $( '[data-bafw-compare-page]' );
			if ( $page.length ) {
				Compare.fill( $page );
			}
			if ( Modal.isOpen() && 'compare' === Modal.$el.attr( 'data-type' ) ) {
				Compare.fill( Modal.body() );
			}
		},

		remove: function ( e ) {
			e.preventDefault();
			var id = parseInt( $( this ).data( 'product' ), 10 );
			Compare.save(
				Compare.ids.filter( function ( v ) {
					return v !== id;
				} )
			);
			Compare.refresh();
		},
	};

	window.bafwCompare = Compare;

	/* --------------------------------------------------------------- */
	/* Swatches                                                         */
	/* --------------------------------------------------------------- */

	var Swatches = {
		cfg: data.swatches,

		init: function () {
			if ( ! Swatches.cfg ) {
				return;
			}
			$( document ).on( 'click', '.bafw-swatches-wrap .bafw-swatch', Swatches.pick );
			$( document ).on( 'change', '.bafw-swatches-wrap select', function () {
				Swatches.sync( $( this ).closest( '.bafw-swatches-wrap' ) );
			} );
			$( document ).on( 'woocommerce_update_variation_values reset_data wc_variation_form', '.variations_form', function () {
				var $form = $( this );
				setTimeout( function () {
					$form.find( '.bafw-swatches-wrap' ).each( function () {
						Swatches.sync( $( this ) );
					} );
				}, 0 );
			} );
			$( '.bafw-swatches-wrap' ).each( function () {
				Swatches.sync( $( this ) );
			} );
			$( document.body ).on( 'bafw:quick-view-loaded', function ( e, $body ) {
				$body.find( '.bafw-swatches-wrap' ).each( function () {
					Swatches.sync( $( this ) );
				} );
			} );
		},

		pick: function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			var $wrap = $btn.closest( '.bafw-swatches-wrap' );
			var $select = $wrap.find( 'select' ).first();
			if ( $btn.hasClass( 'is-disabled' ) ) {
				return;
			}
			var value = String( $btn.data( 'value' ) );
			$select.val( $select.val() === value ? '' : value ).trigger( 'change' );
		},

		sync: function ( $wrap ) {
			var $select = $wrap.find( 'select' ).first();
			if ( ! $select.length ) {
				return;
			}
			var current = $select.val() || '';
			var currentName = '';

			$wrap.find( '.bafw-swatch' ).each( function () {
				var $btn = $( this );
				var value = String( $btn.data( 'value' ) );
				var $option = $select.find( 'option' ).filter( function () {
					return this.value === value;
				} );
				var available = $option.length > 0 && ! $option.prop( 'disabled' );
				var selected = value === current;
				if ( selected ) {
					currentName = $btn.data( 'name' );
				}
				$btn.toggleClass( 'is-disabled', ! available )
					.toggleClass( 'is-selected', selected )
					.attr( 'aria-pressed', selected ? 'true' : 'false' )
					.attr( 'aria-disabled', available ? 'false' : 'true' );
			} );

			if ( Swatches.cfg.showSelected ) {
				var $label = $wrap.closest( 'tr' ).find( 'th label, .label label' ).first();
				if ( $label.length ) {
					var $chosen = $label.find( '.bafw-selected' );
					if ( ! $chosen.length ) {
						$chosen = $( '<span class="bafw-selected"></span>' ).appendTo( $label );
					}
					$chosen.text( currentName ? ': ' + currentName : '' );
				}
			}
		},
	};

	$( function () {
		Wishlist.init();
		QuickView.init();
		Compare.init();
		Swatches.init();
	} );
} )( jQuery );
