/**
 * Bright Addons for WooCommerce: admin.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.bafwAdmin || {};

	// Module switches on the dashboard.
	$( document ).on( 'change', '.bafw-dash .bafw-switch input', function () {
		var $input = $( this );
		var $card = $input.closest( '.bafw-card' );
		var on = $input.is( ':checked' );

		$input.prop( 'disabled', true );
		$.post( cfg.ajaxUrl, {
			action: 'bafw_toggle_module',
			nonce: cfg.nonce,
			module: $input.data( 'module' ),
			on: on ? '1' : '0',
		} )
			.done( function ( res ) {
				if ( res && res.success ) {
					$card.toggleClass( 'is-on', on );
				} else {
					$input.prop( 'checked', ! on );
					window.alert( cfg.i18n.error );
				}
			} )
			.fail( function () {
				$input.prop( 'checked', ! on );
				window.alert( cfg.i18n.error );
			} )
			.always( function () {
				$input.prop( 'disabled', false );
			} );
	} );

	// Repeater tables.
	var uid = Date.now();
	function initRow( $row ) {
		if ( $.fn.wpColorPicker ) {
			$row.find( '.bafw-color-field' ).wpColorPicker();
		}
		$( document.body ).trigger( 'wc-enhanced-select-init' );
	}
	$( document ).on( 'click', '.bafw-repeater__add', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.bafw-repeater' );
		var tpl = $wrap.find( '> .bafw-repeater__tpl' )[ 0 ];
		var html = ( tpl ? tpl.innerHTML : '' ).replace( /__i__/g, 'n' + ( uid++ ) );
		var $row = $( $.parseHTML( html ) ).find( 'tr.bafw-repeater__row' ).first();
		$wrap.find( '> .bafw-repeater__table > tbody' ).append( $row );
		initRow( $row );
		$row.find( 'input, textarea, select' ).first().trigger( 'focus' );
		$wrap.closest( 'form' ).find( '.woocommerce-save-button' ).prop( 'disabled', false );
	} );
	$( document ).on( 'click', '.bafw-repeater__remove', function ( e ) {
		e.preventDefault();
		var $form = $( this ).closest( 'form' );
		$( this ).closest( 'tr' ).remove();
		$form.find( '.woocommerce-save-button' ).prop( 'disabled', false );
	} );
	$( function () {
		if ( $.fn.sortable ) {
			$( '.bafw-repeater__table > tbody' ).sortable( { handle: '.bafw-repeater__sort', axis: 'y' } );
		}
	} );

	// Color pickers on attribute term screens.
	$( function () {
		if ( $.fn.wpColorPicker ) {
			$( '.bafw-color-field' ).wpColorPicker();
		}
	} );

	// Clear the color field after a term is added with AJAX.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings && typeof settings.data === 'string' && settings.data.indexOf( 'action=add-tag' ) !== -1 ) {
			var $field = $( '.bafw-color-field' );
			if ( $field.length && $.fn.wpColorPicker ) {
				$field.wpColorPicker( 'color', '' );
				$field.val( '' );
			}
		}
	} );

	// Image picker (used by Pro image swatches).
	$( document ).on( 'click', '.bafw-image-pick', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.bafw-image-field' );
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var frame = window.wp.media( {
			title: cfg.i18n.chooseImage,
			button: { text: cfg.i18n.useImage },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var url = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
			$wrap.find( 'input[type=hidden]' ).val( file.id );
			$wrap.find( '.bafw-image-preview' ).html( $( '<img>', { src: url, alt: '' } ) );
			$wrap.find( '.bafw-image-remove' ).show();
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.bafw-image-remove', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.bafw-image-field' );
		$wrap.find( 'input[type=hidden]' ).val( '' );
		$wrap.find( '.bafw-image-preview' ).empty();
		$( this ).hide();
	} );
} )( jQuery );

/* Settings screen (1.0.2): wrap each section in a card, image picker. */
( function ( $ ) {
	'use strict';
	$( function () {
		var $form = $( 'body.bafw-settings-screen #mainform' );
		if ( ! $form.length ) {
			return;
		}
		$form.children( 'h2' ).each( function () {
			var $h = $( this );
			var $parts = $h.nextUntil( 'h2, p.submit' );
			var $card = $( '<div class="bafw-set-card"></div>' );
			if ( /\bpro\b/i.test( $h.text() ) && $parts.filter( 'table' ).length ) {
				$card.addClass( 'is-pro' );
			}
			$h.before( $card );
			$card.append( $h ).append( $parts );
		} );
		$form.on( 'click', '.bafw-media__pick', function ( e ) {
			e.preventDefault();
			var $box = $( this ).closest( '.bafw-media' );
			if ( ! window.wp || ! wp.media ) {
				return;
			}
			var frame = wp.media( {
				title: ( window.bafwAdmin && bafwAdmin.i18n.chooseImage ) || 'Choose an image',
				button: { text: ( window.bafwAdmin && bafwAdmin.i18n.useImage ) || 'Use this image' },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				var url = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
				$box.find( 'input[type=hidden]' ).val( att.id ).trigger( 'change' );
				$box.find( '.bafw-media__preview' ).empty().append( $( '<img class="bafw-media__img" alt="">' ).attr( 'src', url ) );
				$box.addClass( 'has-image' );
			} );
			frame.open();
		} );
		$form.on( 'click', '.bafw-media__clear', function ( e ) {
			e.preventDefault();
			var $box = $( this ).closest( '.bafw-media' );
			$box.find( 'input[type=hidden]' ).val( '' ).trigger( 'change' );
			$box.find( '.bafw-media__preview' ).empty();
			$box.removeClass( 'has-image' );
		} );
	} );
}( jQuery ) );

/* 1.0.3: per product swatches. Picking a color ticks "own color"; the type select dims unused columns. */
( function ( $ ) {
	$( document ).on( 'input change', '.bafw-psw__color input[type=color]', function () {
		$( this ).siblings( 'input[type=checkbox]' ).prop( 'checked', true );
	} );
	$( document ).on( 'change', '.bafw-psw__type', function () {
		$( this ).closest( '.bafw-psw__attr' ).attr( 'data-type', $( this ).val() );
	} );
} )( jQuery );

/* 1.0.5: icon picker, rich text editor in repeaters */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwAdmin || {};
	var i18n = cfg.i18n || {};
	var $modal = null;
	var $target = null;

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function setIcon( $pick, value, svg ) {
		$pick.find( 'input[type=hidden]' ).val( value ).trigger( 'change' );
		$pick.find( '.bafw-iconpick__preview' ).html( svg || '' );
		$pick.toggleClass( 'has-icon', !! svg );
		$pick.find( '.bafw-iconpick__text' ).text( svg ? i18n.iconChange : i18n.iconChoose );
		$pick.closest( 'form' ).find( '.woocommerce-save-button' ).prop( 'disabled', false );
	}

	function buildModal() {
		var icons = cfg.icons || {};
		var html = '<div class="bafw-iconmodal" role="dialog" aria-modal="true" aria-label="' + esc( i18n.iconTitle ) + '"><div class="bafw-iconmodal__box">';
		html += '<div class="bafw-iconmodal__head"><strong>' + esc( i18n.iconTitle ) + '</strong><button type="button" class="bafw-iconmodal__close" aria-label="Close">&times;</button></div>';
		html += '<div class="bafw-iconmodal__tools"><input type="search" class="bafw-iconmodal__search" placeholder="' + esc( i18n.iconSearch ) + '">';
		if ( cfg.customIcons ) {
			html += '<button type="button" class="button bafw-iconmodal__upload">' + esc( i18n.iconUpload ) + '</button>';
		}
		html += '</div><div class="bafw-iconmodal__grid">';
		html += '<button type="button" class="bafw-iconmodal__item is-none" data-icon="none" title="' + esc( i18n.iconNone ) + '"><span class="bafw-iconmodal__svg">&#8856;</span><span class="bafw-iconmodal__name">' + esc( i18n.iconNone ) + '</span></button>';
		Object.keys( icons ).forEach( function ( name ) {
			html += '<button type="button" class="bafw-iconmodal__item" data-icon="' + esc( name ) + '" title="' + esc( name ) + '"><span class="bafw-iconmodal__svg">' + icons[ name ] + '</span><span class="bafw-iconmodal__name">' + esc( name.replace( /-/g, ' ' ) ) + '</span></button>';
		} );
		html += '</div>';
		if ( ! cfg.customIcons ) {
			html += '<p class="bafw-iconmodal__note">' + esc( i18n.iconProNote ) + '</p>';
		}
		html += '</div></div>';
		$modal = $( html ).appendTo( document.body );
	}

	function open( $pick ) {
		if ( ! $modal ) {
			buildModal();
		}
		$target = $pick;
		var cur = $pick.find( 'input[type=hidden]' ).val() || 'none';
		$modal.find( '.bafw-iconmodal__item' ).removeClass( 'is-current' ).filter( '[data-icon="' + cur + '"]' ).addClass( 'is-current' );
		$modal.find( '.bafw-iconmodal__search' ).val( '' ).trigger( 'input' );
		$modal.addClass( 'is-open' );
		$modal.find( '.bafw-iconmodal__search' ).trigger( 'focus' );
	}

	function close() {
		if ( $modal ) {
			$modal.removeClass( 'is-open' );
		}
		if ( $target ) {
			$target.find( '.bafw-iconpick__btn' ).trigger( 'focus' );
		}
	}

	$( document ).on( 'click', '.bafw-iconpick__btn', function ( e ) {
		e.preventDefault();
		open( $( this ).closest( '.bafw-iconpick' ) );
	} );
	$( document ).on( 'click', '.bafw-iconmodal__close', close );
	$( document ).on( 'click', '.bafw-iconmodal', function ( e ) {
		if ( $( e.target ).is( '.bafw-iconmodal' ) ) {
			close();
		}
	} );
	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && $modal && $modal.hasClass( 'is-open' ) ) {
			close();
		}
	} );
	$( document ).on( 'input', '.bafw-iconmodal__search', function () {
		var q = $( this ).val().toLowerCase();
		$modal.find( '.bafw-iconmodal__item' ).each( function () {
			$( this ).toggle( ! q || String( $( this ).data( 'icon' ) ).indexOf( q ) !== -1 );
		} );
	} );
	$( document ).on( 'click', '.bafw-iconmodal__item', function () {
		var name = String( $( this ).data( 'icon' ) );
		if ( $target ) {
			setIcon( $target, name, 'none' === name ? '' : $( this ).find( '.bafw-iconmodal__svg' ).html() );
		}
		close();
	} );
	$( document ).on( 'click', '.bafw-iconmodal__upload', function () {
		if ( ! window.wp || ! window.wp.media || ! $target ) {
			return;
		}
		var $pick = $target;
		$modal.removeClass( 'is-open' );
		var frame = window.wp.media( { title: i18n.iconUpload, button: { text: i18n.iconUse }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var url = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
			setIcon( $pick, 'custom-' + file.id, '<svg class="bafw-icon bafw-icon--custom" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><image href="' + esc( url ) + '" width="24" height="24" preserveAspectRatio="xMidYMid meet"></image></svg>' );
		} );
		frame.open();
	} );

	/* Rich text editor for "editor" repeater cells. */
	var edUid = 0;
	function initEditors( $scope ) {
		if ( ! window.wp || ! window.wp.editor || ! window.wp.editor.initialize ) {
			return;
		}
		$scope.find( 'textarea.bafw-editor' ).each( function () {
			var $ta = $( this );
			if ( $ta.closest( '.bafw-repeater__tpl' ).length || $ta.data( 'bafwEditor' ) ) {
				return;
			}
			if ( ! this.id ) {
				this.id = 'bafw-editor-' + ( ++edUid ) + '-' + Date.now();
			}
			$ta.data( 'bafwEditor', 1 );
			window.wp.editor.initialize( this.id, {
				tinymce: { wpautop: true, height: 180, toolbar1: 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,link,unlink,undo,redo', plugins: 'lists,link,wordpress,wplink,paste,tabfocus' },
				quicktags: true,
				mediaButtons: true,
			} );
		} );
	}
	function removeEditors( $scope ) {
		if ( ! window.wp || ! window.wp.editor ) {
			return;
		}
		$scope.find( 'textarea.bafw-editor' ).each( function () {
			if ( this.id && $( this ).data( 'bafwEditor' ) ) {
				if ( window.tinymce && window.tinymce.get( this.id ) ) {
					window.tinymce.get( this.id ).save();
				}
				window.wp.editor.remove( this.id );
				$( this ).removeData( 'bafwEditor' );
			}
		} );
	}
	function saveEditors() {
		if ( window.tinymce ) {
			window.tinymce.triggerSave();
		}
	}
	$( function () {
		initEditors( $( '.bafw-repeater' ) );
		$( '.bafw-repeater__table > tbody' ).on( 'sortstart', function ( e, ui ) {
			removeEditors( ui.item );
		} ).on( 'sortstop', function ( e, ui ) {
			initEditors( ui.item );
		} );
		$( 'form#post, form#mainform' ).on( 'submit', saveEditors );
		$( document ).on( 'click', '#publish, #save-post, .woocommerce-save-button', saveEditors );
	} );
	$( document ).on( 'click', '.bafw-repeater__add', function () {
		var $wrap = $( this ).closest( '.bafw-repeater' );
		setTimeout( function () {
			initEditors( $wrap.find( '> .bafw-repeater__table > tbody > tr' ).last() );
		}, 0 );
	} );
	$( document ).on( 'mousedown', '.bafw-repeater__remove', function () {
		removeEditors( $( this ).closest( 'tr' ) );
	} );
	/* WooCommerce opens product data panels hidden: refresh editors when a panel opens. */
	$( document ).on( 'click', '.product_data_tabs a', function () {
		setTimeout( function () {
			if ( window.tinymce ) {
				window.tinymce.editors.forEach( function ( ed ) {
					if ( ed.id && 0 === ed.id.indexOf( 'bafw-editor-' ) && ed.theme && ed.theme.resizeTo ) {
						ed.fire( 'ResizeEditor' );
					}
				} );
			}
		}, 50 );
	} );
} )( jQuery );

/* 1.0.5: PDF invoice live preview */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwAdmin || {};
	var $live = $( '.bafw-pdf-live' );
	if ( ! $live.length ) {
		return;
	}
	$( document.body ).addClass( 'bafw-has-live' );
	$live.closest( 'tr' ).addClass( 'bafw-pdf-live-row' );
	var type = 'invoice';
	var timer = null;
	var url = null;
	var busy = 0;
	function collect() {
		var data = {};
		$( '#mainform' ).find( 'input, select, textarea' ).each( function () {
			var name = this.name || '';
			if ( 0 !== name.indexOf( 'bafw_pdf_invoices_' ) || name.indexOf( '[' ) !== -1 ) {
				return;
			}
			if ( 'checkbox' === this.type ) {
				data[ name ] = this.checked ? 'yes' : 'no';
			} else if ( 'radio' === this.type ) {
				if ( this.checked ) {
					data[ name ] = this.value;
				}
			} else {
				data[ name ] = $( this ).val();
			}
		} );
		return data;
	}
	function render() {
		var id = ++busy;
		var $status = $live.find( '.bafw-pdf-live__status' ).text( '…' );
		$.post( cfg.ajaxUrl, { action: 'bafw_pdf_preview', nonce: $live.data( 'nonce' ), type: type, settings: collect() } )
			.done( function ( res ) {
				if ( id !== busy ) {
					return;
				}
				if ( ! res || ! res.success ) {
					return;
				}
				var bin = window.atob( res.data.pdf );
				var bytes = new Uint8Array( bin.length );
				for ( var i = 0; i < bin.length; i++ ) {
					bytes[ i ] = bin.charCodeAt( i );
				}
				if ( url ) {
					URL.revokeObjectURL( url );
				}
				url = URL.createObjectURL( new Blob( [ bytes ], { type: 'application/pdf' } ) );
				$live.find( 'iframe' ).attr( 'src', url + '#toolbar=0&navpanes=0&view=FitH' ).show();
				$live.find( '.bafw-pdf-live__empty' ).prop( 'hidden', true );
				$status.text( '' );
			} )
			.fail( function ( xhr ) {
				var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				$live.find( 'iframe' ).hide();
				$live.find( '.bafw-pdf-live__empty' ).text( msg || ( cfg.i18n && cfg.i18n.error ) || '' ).prop( 'hidden', false );
				$status.text( '' );
			} );
	}
	function later() {
		clearTimeout( timer );
		timer = setTimeout( render, 600 );
	}
	$( '#mainform' ).on( 'input change', 'input, select, textarea', function () {
		if ( 0 === ( this.name || '' ).indexOf( 'bafw_pdf_invoices_' ) ) {
			later();
		}
	} );
	$( document ).on( 'click', '.wp-picker-container .iris-palette, .wp-picker-clear', later );
	$( document ).on( 'irischange', '#mainform .bafw-color-field, #mainform input[type=text]', later );
	function place() {
		if ( window.innerWidth < 1280 ) {
			$live.css( 'top', '' );
			return;
		}
		var $anchor = $( '#mainform .bafw-set-card, #mainform h2' ).first();
		var top = $anchor.length ? $anchor.offset().top - window.scrollY : 110;
		$live.css( 'top', Math.max( 48, top ) + 'px' );
	}
	$( window ).on( 'scroll resize', place );
	setTimeout( place, 300 );
	$live.on( 'click', '.bafw-pdf-live__type', function () {
		type = $( this ).data( 'type' );
		$live.find( '.bafw-pdf-live__type' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		render();
	} );
	render();
} )( jQuery );

/* 1.0.6: drag-to-order lists */
( function ( $ ) {
	'use strict';
	$( function () {
		if ( $.fn.sortable ) {
			$( '[data-bafw-order]' ).sortable( {
				axis: 'y',
				update: function () {
					$( this ).closest( 'form' ).find( '.woocommerce-save-button' ).prop( 'disabled', false );
				},
			} );
		}
	} );
} )( jQuery );
