/**
 * Bright Addons: Product Add-ons builder in the product editor.
 *
 * Every card writes the same inputs as before (_bafw_addons[i][label], [type], [choices], ...),
 * so saved add-ons stay compatible.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.bafwAddonsBuilder || { hints: {}, choice: [], text: {} };
	var t = cfg.text || {};
	var uid = 0;

	function isChoice( type ) {
		return cfg.choice.indexOf( type ) !== -1;
	}

	function clean( value ) {
		return String( value || '' ).replace( /[,|]/g, ' ' ).replace( /\s+/g, ' ' ).trim();
	}

	/* "Small|0, Large|5|#hex" to rows. */
	function parseChoices( raw ) {
		var out = [];
		String( raw || '' ).split( ',' ).forEach( function ( part ) {
			var bits = part.split( '|' ).map( function ( b ) {
				return b.trim();
			} );
			if ( bits[ 0 ] ) {
				out.push( { name: bits[ 0 ], price: bits[ 1 ] || '', extra: bits.slice( 2 ).join( '|' ) } );
			}
		} );
		return out;
	}

	function cardType( $card ) {
		return $card.find( '.bafw-ab__type' ).val();
	}

	/* Choice rows. */
	function choiceRow( type, item ) {
		var $row = $( '<div class="bafw-ab__orow"><span class="bafw-ab__odrag" aria-hidden="true"></span></div>' );
		if ( 'color' === type ) {
			$row.append( $( '<input type="color" class="bafw-ab__ocolor">' ).val( /^#[0-9a-f]{6}$/i.test( item.extra ) ? item.extra : '#6a4dff' ).attr( 'aria-label', t.choiceName ) );
		}
		if ( 'images' === type ) {
			var $img = $( '<button type="button" class="bafw-ab__oimg"></button>' ).attr( 'aria-label', t.image ).attr( 'title', t.image );
			$img.data( 'url', item.extra || '' );
			if ( item.extra ) {
				$img.append( $( '<img alt="">' ).attr( 'src', item.extra ) );
			} else {
				$img.text( '+' );
			}
			$row.append( $img );
		}
		$row.append( $( '<input type="text" class="bafw-ab__oname">' ).val( item.name ).attr( 'placeholder', t.choiceName ).attr( 'aria-label', t.choiceName ) );
		$row.append(
			$( '<span class="bafw-ab__oprice"></span>' )
				.append( $( '<span class="bafw-ab__cur"></span>' ).text( '+' + ( t.currency || '' ) ) )
				.append( $( '<input type="number" step="any" min="0" class="bafw-ab__oval" placeholder="0">' ).val( item.price ).attr( 'aria-label', t.price ) )
		);
		$row.append( $( '<button type="button" class="bafw-ab__orem">&times;</button>' ).attr( 'aria-label', t.remove ) );
		return $row;
	}

	function drawChoices( $card ) {
		var type = cardType( $card );
		var $list = $card.find( '.bafw-ab__olist' ).empty();
		var raw = $card.find( '.bafw-ab__choices' ).val();
		if ( 'range' === type ) {
			var r = String( raw || '' ).split( '|' );
			$card.find( '.bafw-ab__rmin' ).val( r[ 0 ] !== undefined && r[ 0 ] !== '' ? r[ 0 ].trim() : '0' );
			$card.find( '.bafw-ab__rmax' ).val( r[ 1 ] !== undefined && r[ 1 ] !== '' ? r[ 1 ].trim() : '10' );
			$card.find( '.bafw-ab__rstep' ).val( r[ 2 ] !== undefined && r[ 2 ] !== '' ? r[ 2 ].trim() : '1' );
			return;
		}
		if ( ! isChoice( type ) ) {
			return;
		}
		var items = parseChoices( raw );
		if ( ! items.length ) {
			items = [ { name: '', price: '', extra: '' }, { name: '', price: '', extra: '' } ];
		}
		items.forEach( function ( item ) {
			$list.append( choiceRow( type, item ) );
		} );
		if ( $.fn.sortable ) {
			$list.sortable( { handle: '.bafw-ab__odrag', axis: 'y', update: function () {
				syncChoices( $card );
			} } );
		}
	}

	function syncChoices( $card ) {
		var type = cardType( $card );
		var $hidden = $card.find( '.bafw-ab__choices' );
		if ( 'range' === type ) {
			$hidden.val( [ $card.find( '.bafw-ab__rmin' ).val() || '0', $card.find( '.bafw-ab__rmax' ).val() || '10', $card.find( '.bafw-ab__rstep' ).val() || '1' ].join( '|' ) );
			return;
		}
		if ( ! isChoice( type ) ) {
			return;
		}
		var parts = [];
		$card.find( '.bafw-ab__orow' ).each( function () {
			var $r = $( this );
			var name = clean( $r.find( '.bafw-ab__oname' ).val() );
			if ( ! name ) {
				return;
			}
			var price = String( $r.find( '.bafw-ab__oval' ).val() || '' ).trim();
			var bits = [ name, price || '0' ];
			if ( 'color' === type ) {
				bits.push( $r.find( '.bafw-ab__ocolor' ).val() );
			}
			if ( 'images' === type && $r.find( '.bafw-ab__oimg' ).data( 'url' ) ) {
				bits.push( String( $r.find( '.bafw-ab__oimg' ).data( 'url' ) ).replace( /[,|]/g, encodeURIComponent ) );
			}
			if ( '0' === bits[ 1 ] && bits.length === 2 ) {
				bits.pop();
			}
			parts.push( bits.join( '|' ) );
		} );
		$hidden.val( parts.join( ', ' ) );
		summary( $card );
		refreshConditions();
	}

	/* Show the parts that fit the type. */
	function applyType( $card ) {
		var type = cardType( $card );
		$card.attr( 'data-type', type );
		$card.find( '.bafw-ab__ticon' ).attr( 'class', 'bafw-ab__ticon bafw-ab__ticon--' + type );
		$card.find( '[data-types]' ).each( function () {
			var list = String( $( this ).attr( 'data-types' ) ).split( ' ' );
			$( this ).prop( 'hidden', list.indexOf( type ) === -1 );
		} );
		$card.find( '[data-types-not]' ).each( function () {
			var list = String( $( this ).attr( 'data-types-not' ) ).split( ' ' );
			$( this ).prop( 'hidden', list.indexOf( type ) !== -1 );
		} );
		$card.find( '.bafw-ab__hint' ).text( cfg.hints[ type ] || '' );
		var $pt = $card.find( '.bafw-ab__ptypesel' );
		if ( $pt.length ) {
			$pt.find( 'option[value="unit"]' ).prop( 'hidden', [ 'number', 'range' ].indexOf( type ) === -1 );
			$pt.find( 'option[value="char"]' ).prop( 'hidden', [ 'text', 'textarea' ].indexOf( type ) === -1 );
			if ( $pt.find( 'option:selected' ).prop( 'hidden' ) ) {
				$pt.val( 'fixed' );
			}
		}
		priceHelp( $card );
		summary( $card );
	}

	function priceHelp( $card ) {
		var map = { fixed: t.priceFixed, percent: t.pricePct, unit: t.priceUnit, char: t.priceChar };
		var pt = $card.find( '.bafw-ab__ptypesel' ).val() || 'fixed';
		$card.find( '.bafw-ab__pricehelp' ).text( map[ pt ] || '' );
		$card.find( '.bafw-ab__cur' ).text( 'percent' === pt ? '+%' : '+' + ( t.currency || '' ) );
	}

	function summary( $card ) {
		var label = String( $card.find( '.bafw-ab__label' ).val() || '' ).trim();
		$card.find( '.bafw-ab__title' ).text( label || t.newField );
		var bits = [ $card.find( '.bafw-ab__type option:selected' ).text() ];
		var type = cardType( $card );
		if ( isChoice( type ) ) {
			bits.push( parseChoices( $card.find( '.bafw-ab__choices' ).val() ).length + ' ' + t.choices );
		} else {
			var price = parseFloat( $card.find( 'input[name$="[price]"]' ).val() );
			if ( price > 0 && 'heading' !== type ) {
				bits.push( '+' + ( 'percent' === $card.find( '.bafw-ab__ptypesel' ).val() ? price + '%' : ( t.currency || '' ) + price ) );
			}
		}
		if ( $card.find( 'input[name$="[required]"]' ).is( ':checked' ) && 'heading' !== type ) {
			bits.push( t.required );
		}
		$card.find( '.bafw-ab__meta' ).text( bits.join( ' · ' ) );
	}

	/* Conditions: pick another field and a value. */
	function fieldInfo() {
		var list = [];
		$( '.bafw-ab__list .bafw-ab__card' ).each( function () {
			var $c = $( this );
			var label = String( $c.find( '.bafw-ab__label' ).val() || '' ).trim();
			if ( label && 'heading' !== cardType( $c ) ) {
				list.push( { card: this, label: label, type: cardType( $c ), choices: parseChoices( $c.find( '.bafw-ab__choices' ).val() ) } );
			}
		} );
		return list;
	}

	function drawCondition( $card ) {
		var $cond = $card.find( '.bafw-ab__cond' );
		if ( ! $cond.length ) {
			return;
		}
		var raw = String( $card.find( '.bafw-ab__showif' ).val() || '' );
		var eq = raw.indexOf( '=' );
		var want = eq === -1 ? raw.trim() : raw.slice( 0, eq ).trim();
		var wantVal = eq === -1 ? '' : raw.slice( eq + 1 ).trim();
		var $field = $cond.find( '.bafw-ab__cfield' ).empty().append( $( '<option value="">' ).text( t.always ) );
		var found = null;
		fieldInfo().forEach( function ( f ) {
			if ( f.card === $card[ 0 ] ) {
				return;
			}
			$field.append( $( '<option>' ).val( f.label ).text( f.label ) );
			if ( want && f.label.toLowerCase() === want.toLowerCase() ) {
				found = f;
			}
		} );
		if ( want && ! found ) {
			$field.append( $( '<option>' ).val( want ).text( want ) );
		}
		$field.val( found ? found.label : want );
		var $val = $cond.find( '.bafw-ab__cval' ).empty();
		var $text = $cond.find( '.bafw-ab__ctext' );
		$cond.find( '.bafw-ab__cvalwrap' ).prop( 'hidden', ! want );
		if ( ! want ) {
			return;
		}
		var f = found || { type: 'text', choices: [] };
		if ( 'checkbox' === f.type ) {
			$val.append( $( '<option value="Yes">' ).text( t.ticked ) ).append( $( '<option value="No">' ).text( t.notTicked ) );
			$val.val( /^(no|0|off|unchecked)$/i.test( wantVal ) ? 'No' : 'Yes' );
			$val.prop( 'hidden', false );
			$text.prop( 'hidden', true );
			return;
		}
		$val.append( $( '<option value="">' ).text( t.anyValue ) );
		f.choices.forEach( function ( c ) {
			$val.append( $( '<option>' ).val( c.name ).text( c.name ) );
		} );
		if ( ! isChoice( f.type ) ) {
			$val.append( $( '<option value="__text">' ).text( t.equals ) );
		}
		var known = ! wantVal || $val.find( 'option' ).filter( function () {
			return this.value.toLowerCase() === wantVal.toLowerCase();
		} ).length;
		if ( known ) {
			$val.val( $val.find( 'option' ).filter( function () {
				return this.value.toLowerCase() === wantVal.toLowerCase();
			} ).val() || '' );
			$text.prop( 'hidden', true );
		} else if ( isChoice( f.type ) ) {
			$val.append( $( '<option>' ).val( wantVal ).text( wantVal ) ).val( wantVal );
			$text.prop( 'hidden', true );
		} else {
			$val.val( '__text' );
			$text.val( wantVal ).prop( 'hidden', false );
		}
	}

	function saveCondition( $card ) {
		var $cond = $card.find( '.bafw-ab__cond' );
		var field = $cond.find( '.bafw-ab__cfield' ).val();
		var val = $cond.find( '.bafw-ab__cval' ).val();
		if ( '__text' === val ) {
			val = clean( $cond.find( '.bafw-ab__ctext' ).val() ).replace( /=/g, ' ' );
		}
		$card.find( '.bafw-ab__showif' ).val( field ? field + ( val ? ' = ' + val : '' ) : '' );
		drawCondition( $card );
	}

	function refreshConditions() {
		$( '.bafw-ab__list .bafw-ab__card' ).each( function () {
			drawCondition( $( this ) );
		} );
	}

	function setupCard( $card ) {
		applyType( $card );
		drawChoices( $card );
		syncChoices( $card );
		drawCondition( $card );
	}

	function emptyState( $wrap ) {
		$wrap.find( '.bafw-ab__empty' ).prop( 'hidden', $wrap.find( '.bafw-ab__list .bafw-ab__card' ).length > 0 );
	}

	function newCard( $wrap, row ) {
		var tpl = $wrap.find( '.bafw-ab__tpl' )[ 0 ];
		var html = ( tpl ? tpl.innerHTML : '' ).replace( /__i__/g, 'n' + Date.now().toString( 36 ) + ( uid++ ) );
		var $card = $( $.parseHTML( html ) ).filter( '.bafw-ab__card' ).first();
		row = row || {};
		Object.keys( row ).forEach( function ( key ) {
			var $in = $card.find( '[name$="[' + key + ']"]' );
			if ( ! $in.length ) {
				return;
			}
			if ( $in.is( ':checkbox' ) ) {
				$in.prop( 'checked', 'yes' === row[ key ] );
			} else {
				$in.val( row[ key ] );
			}
		} );
		$wrap.find( '.bafw-ab__list .bafw-ab__card' ).removeClass( 'is-open' ).find( '.bafw-ab__toggle' ).attr( 'aria-expanded', 'false' );
		$wrap.find( '.bafw-ab__list' ).append( $card );
		setupCard( $card );
		refreshConditions();
		emptyState( $wrap );
		$card.find( '.bafw-ab__label' ).trigger( 'focus' );
		return $card;
	}

	function rename( $card, index ) {
		$card.find( '[name]' ).each( function () {
			this.name = this.name.replace( /^(_bafw_addons)\[[^\]]*\]/, '$1[' + index + ']' );
		} );
	}

	/* Events. */
	$( document ).on( 'click', '.bafw-ab__toggle', function () {
		var $card = $( this ).closest( '.bafw-ab__card' ).toggleClass( 'is-open' );
		$( this ).attr( 'aria-expanded', $card.hasClass( 'is-open' ) ? 'true' : 'false' );
	} );

	$( document ).on( 'change', '.bafw-ab__type', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		var before = $card.data( 'bafwType' );
		var now = cardType( $card );
		if ( ( 'range' === before ) !== ( 'range' === now ) ) {
			$card.find( '.bafw-ab__choices' ).val( '' );
		}
		$card.data( 'bafwType', now );
		applyType( $card );
		drawChoices( $card );
		syncChoices( $card );
	} );

	$( document ).on( 'focus', '.bafw-ab__type', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		$card.data( 'bafwType', cardType( $card ) );
	} );

	$( document ).on( 'input', '.bafw-ab__label', function () {
		summary( $( this ).closest( '.bafw-ab__card' ) );
	} );
	$( document ).on( 'change', '.bafw-ab__label', refreshConditions );

	$( document ).on( 'input change', '.bafw-ab__card input[name$="[price]"], .bafw-ab__card input[name$="[required]"]', function () {
		summary( $( this ).closest( '.bafw-ab__card' ) );
	} );

	$( document ).on( 'change', '.bafw-ab__ptypesel', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		priceHelp( $card );
		summary( $card );
	} );

	$( document ).on( 'input change', '.bafw-ab__oname, .bafw-ab__oval, .bafw-ab__ocolor, .bafw-ab__rmin, .bafw-ab__rmax, .bafw-ab__rstep', function () {
		syncChoices( $( this ).closest( '.bafw-ab__card' ) );
	} );

	$( document ).on( 'click', '.bafw-ab__oadd', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		var $row = choiceRow( cardType( $card ), { name: '', price: '', extra: '' } );
		$card.find( '.bafw-ab__olist' ).append( $row );
		$row.find( '.bafw-ab__oname' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '.bafw-ab__orem', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		$( this ).closest( '.bafw-ab__orow' ).remove();
		syncChoices( $card );
	} );

	$( document ).on( 'click', '.bafw-ab__oimg', function () {
		var $btn = $( this );
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		var frame = wp.media( { title: t.imageTitle, button: { text: t.useImage }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var url = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
			$btn.data( 'url', url ).empty().append( $( '<img alt="">' ).attr( 'src', url ) );
			syncChoices( $btn.closest( '.bafw-ab__card' ) );
		} );
		frame.open();
	} );

	$( document ).on( 'change', '.bafw-ab__cfield', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		$card.find( '.bafw-ab__showif' ).val( $( this ).val() );
		drawCondition( $card );
		if ( $( this ).val() ) {
			saveCondition( $card );
		}
	} );
	$( document ).on( 'change', '.bafw-ab__cval', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		if ( '__text' === $( this ).val() ) {
			$card.find( '.bafw-ab__ctext' ).prop( 'hidden', false ).trigger( 'focus' );
			return;
		}
		saveCondition( $card );
	} );
	$( document ).on( 'change', '.bafw-ab__ctext', function () {
		saveCondition( $( this ).closest( '.bafw-ab__card' ) );
	} );

	$( document ).on( 'click', '.bafw-ab__del', function () {
		var $wrap = $( this ).closest( '.bafw-ab' );
		var $card = $( this ).closest( '.bafw-ab__card' );
		// eslint-disable-next-line no-alert
		if ( String( $card.find( '.bafw-ab__label' ).val() || '' ).trim() && ! window.confirm( t.confirm ) ) {
			return;
		}
		$card.remove();
		refreshConditions();
		emptyState( $wrap );
	} );

	$( document ).on( 'click', '.bafw-ab__dup', function () {
		var $card = $( this ).closest( '.bafw-ab__card' );
		syncChoices( $card );
		var $copy = $card.clone( false );
		$copy.find( '.bafw-ab__olist' ).removeClass( 'ui-sortable' );
		$copy.find( '.bafw-ab__type' ).val( cardType( $card ) );
		$copy.find( 'select' ).each( function ( i ) {
			$( this ).val( $card.find( 'select' ).eq( i ).val() );
		} );
		rename( $copy, 'n' + Date.now().toString( 36 ) + ( uid++ ) );
		$copy.find( '.bafw-ab__label' ).val( String( $card.find( '.bafw-ab__label' ).val() || '' ).trim() + ' ' + t.copy );
		$card.after( $copy );
		setupCard( $copy );
		refreshConditions();
	} );

	$( document ).on( 'click', '.bafw-ab__new', function () {
		var $picker = $( this ).closest( '.bafw-ab__add' ).find( '.bafw-ab__picker' );
		var open = $picker.prop( 'hidden' );
		$picker.prop( 'hidden', ! open );
		$( this ).attr( 'aria-expanded', open ? 'true' : 'false' );
	} );

	$( document ).on( 'click', '.bafw-ab__ptype', function () {
		var $wrap = $( this ).closest( '.bafw-ab' );
		$wrap.find( '.bafw-ab__picker' ).prop( 'hidden', true );
		$wrap.find( '.bafw-ab__new' ).attr( 'aria-expanded', 'false' );
		var $card = newCard( $wrap, { type: $( this ).data( 'type' ) } );
		$card.addClass( 'is-open' ).find( '.bafw-ab__toggle' ).attr( 'aria-expanded', 'true' );
	} );

	$( document ).on( 'click', '.bafw-ab__preset', function () {
		var $wrap = $( this ).closest( '.bafw-ab' );
		var row = $( this ).data( 'row' ) || {};
		var $card = newCard( $wrap, row );
		$card.addClass( 'is-open' ).find( '.bafw-ab__toggle' ).attr( 'aria-expanded', 'true' );
	} );

	/* Keep the inputs in step right before the product is saved. */
	$( document ).on( 'submit', 'form#post', function () {
		$( '.bafw-ab__list .bafw-ab__card' ).each( function () {
			syncChoices( $( this ) );
		} );
	} );

	$( function () {
		$( '.bafw-ab' ).each( function () {
			var $wrap = $( this );
			$wrap.find( '.bafw-ab__list .bafw-ab__card' ).each( function () {
				setupCard( $( this ) );
			} );
			refreshConditions();
			if ( $.fn.sortable ) {
				$wrap.find( '.bafw-ab__list' ).sortable( { handle: '.bafw-ab__drag', axis: 'y', placeholder: 'bafw-ab__placeholder', forcePlaceholderSize: true } );
			}
			emptyState( $wrap );
		} );
	} );
}( jQuery ) );
