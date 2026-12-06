/**
 * Product Gallery Slider.
 */
( function () {
	'use strict';
	var L = window.bafwGallery || { text: {} };
	var T = L.text || {};
	var mqDesk = window.matchMedia( '(min-width: 768px)' );
	var mqHover = window.matchMedia( '(hover: hover) and (pointer: fine)' );

	function el( tag, cls, html ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( html ) {
			n.innerHTML = html;
		}
		return n;
	}

	var ICON_PREV = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var ICON_NEXT = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var ICON_CLOSE = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';

	function Gallery( root ) {
		var self = this;
		this.root = root;
		try {
			this.cfg = JSON.parse( root.getAttribute( 'data-bafw-gs' ) || '{}' );
		} catch ( e ) {
			this.cfg = {};
		}
		this.track = root.querySelector( '.bafw-gs__track' );
		this.slides = [].slice.call( root.querySelectorAll( '.bafw-gs__slide' ) );
		this.thumbs = [].slice.call( root.querySelectorAll( '.bafw-gs__thumb' ) );
		this.thumbBox = root.querySelector( '.bafw-gs__thumbs' );
		this.dotBox = root.querySelector( '.bafw-gs__dots' );
		this.counter = root.querySelector( '.bafw-gs__count' );
		this.fade = this.cfg.effect === 'fade';
		this.index = 0;
		this.dots = [];
		this.fraction = null;
		if ( this.dotBox ) {
			this.dotBox.innerHTML = '';
			if ( this.cfg.dots === 'fraction' ) {
				this.fraction = el( 'span', 'bafw-gs__fraction' );
				this.fraction.textContent = '1 / ' + this.slides.length;
				this.dotBox.appendChild( this.fraction );
			} else {
				this.slides.forEach( function ( s, i ) {
					var d = el( 'button', 'bafw-gs__dot' + ( i === 0 ? ' is-active' : '' ) );
					d.type = 'button';
					d.tabIndex = -1;
					if ( self.cfg.dots === 'numbers' ) {
						d.textContent = String( i + 1 );
					}
					d.addEventListener( 'click', function () {
						self.stop();
						self.go( i );
					} );
					self.dotBox.appendChild( d );
					self.dots.push( d );
				} );
			}
		}
		this.thumbWrap = root.querySelector( '.bafw-gs__thumbwrap' );
		this.bind();
		this.thumbNav();
		this.moreTile();
		this.pages();
		if ( this.cfg.autoplay && this.slides.length > 1 ) {
			this.play();
		}
	}

	Gallery.prototype.grid = function () {
		return this.root.classList.contains( 'bafw-gs--grid' ) && mqDesk.matches;
	};

	Gallery.prototype.go = function ( i, instant ) {
		var n = this.slides.length;
		if ( ! n ) {
			return;
		}
		if ( this.cfg.loop ) {
			i = ( i + n ) % n;
		} else {
			i = Math.max( 0, Math.min( n - 1, i ) );
		}
		this.index = i;
		if ( this.grid() ) {
			this.mark();
			return;
		}
		if ( ! this.fade ) {
			this.lock = true;
			this.track.scrollTo( { left: this.slides[ i ].offsetLeft - this.slides[ 0 ].offsetLeft, behavior: instant ? 'auto' : 'smooth' } );
			var self = this;
			clearTimeout( this.lockTimer );
			this.lockTimer = setTimeout( function () {
				self.lock = false;
			}, instant ? 50 : 600 );
		}
		this.mark();
	};

	Gallery.prototype.mark = function () {
		var i = this.index;
		var self = this;
		this.slides.forEach( function ( s, k ) {
			s.classList.toggle( 'is-active', k === i );
			s.setAttribute( 'aria-hidden', ( ! self.grid() && k !== i ) ? 'true' : 'false' );
		} );
		this.thumbs.forEach( function ( t, k ) {
			t.classList.toggle( 'is-active', k === i );
			t.setAttribute( 'aria-current', k === i ? 'true' : 'false' );
		} );
		this.dots.forEach( function ( d, k ) {
			d.classList.toggle( 'is-active', k === i );
		} );
		if ( this.counter ) {
			this.counter.textContent = ( i + 1 ) + ' / ' + this.slides.length;
		}
		if ( this.fraction ) {
			this.fraction.textContent = ( i + 1 ) + ' / ' + this.slides.length;
		}
		var t = this.thumbs[ i ];
		if ( t && this.thumbBox ) {
			var box = this.thumbBox;
			if ( box.scrollWidth > box.clientWidth + 2 ) {
				box.scrollTo( { left: t.offsetLeft - box.offsetLeft - ( box.clientWidth - t.offsetWidth ) / 2, behavior: 'smooth' } );
			} else if ( box.scrollHeight > box.clientHeight + 2 ) {
				box.scrollTo( { top: t.offsetTop - box.offsetTop - ( box.clientHeight - t.offsetHeight ) / 2, behavior: 'smooth' } );
			}
		}
	};

	/* Arrows on the thumbnail slider. */
	Gallery.prototype.thumbNav = function () {
		var self = this;
		var wrap = this.thumbWrap;
		var box = this.thumbBox;
		if ( ! wrap || ! box ) {
			return;
		}
		var prev = wrap.querySelector( '.bafw-gs__tarrow.is-prev' );
		var next = wrap.querySelector( '.bafw-gs__tarrow.is-next' );
		if ( ! prev || ! next ) {
			return;
		}
		function vertical() {
			return box.scrollHeight > box.clientHeight + 2 && box.scrollWidth <= box.clientWidth + 2;
		}
		function update() {
			var v = vertical();
			var over = v || box.scrollWidth > box.clientWidth + 2;
			wrap.classList.toggle( 'has-overflow', over );
			wrap.classList.toggle( 'is-vertical', v );
			var pos = v ? box.scrollTop : box.scrollLeft;
			var max = v ? box.scrollHeight - box.clientHeight : box.scrollWidth - box.clientWidth;
			prev.disabled = pos <= 2;
			next.disabled = pos >= max - 2;
		}
		function move( d ) {
			if ( vertical() ) {
				box.scrollBy( { top: d * box.clientHeight * 0.8, behavior: 'smooth' } );
			} else {
				box.scrollBy( { left: d * box.clientWidth * 0.8, behavior: 'smooth' } );
			}
		}
		prev.addEventListener( 'click', function () {
			move( -1 );
		} );
		next.addEventListener( 'click', function () {
			move( 1 );
		} );
		box.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		[].forEach.call( box.querySelectorAll( 'img' ), function ( im ) {
			im.addEventListener( 'load', update );
		} );
		update();
		setTimeout( update, 300 );
		self.thumbUpdate = update;
	};

	/* Thumbnail slider with 2 or more rows: fill each page row by row (1 2 3 4 / 5 6 7 8), then slide. */
	Gallery.prototype.pages = function () {
		var self = this;
		var rows = parseInt( this.cfg.rows, 10 ) || 1;
		var box = this.thumbBox;
		if ( rows < 2 || ! box || ! this.thumbs.length ) {
			return;
		}
		function update() {
			var side = getComputedStyle( box ).gridAutoFlow.indexOf( 'row' ) === 0;
			var cols = parseInt( getComputedStyle( self.root ).getPropertyValue( '--bafw-gs-thumbs' ), 10 ) || 5;
			self.thumbs.forEach( function ( t, k ) {
				if ( side ) {
					t.style.gridRow = '';
					t.style.gridColumn = '';
					return;
				}
				var per = rows * cols;
				var page = Math.floor( k / per );
				var m = k % per;
				t.style.gridRow = String( Math.floor( m / cols ) + 1 );
				t.style.gridColumn = String( page * cols + ( m % cols ) + 1 );
			} );
			if ( self.thumbUpdate ) {
				self.thumbUpdate();
			}
		}
		window.addEventListener( 'resize', update );
		update();
	};

	/* "All thumbnails" with a row limit: hide the rest and show "+5" on the last tile. */
	Gallery.prototype.moreTile = function () {
		var self = this;
		var rows = parseInt( this.cfg.maxRows, 10 ) || 0;
		var box = this.thumbBox;
		if ( ! rows || ! box || ! this.thumbs.length ) {
			return;
		}
		function update() {
			if ( self.expanded ) {
				return;
			}
			var cols = getComputedStyle( box ).gridTemplateColumns.split( ' ' ).filter( Boolean ).length || 1;
			var show = rows * cols;
			var extra = self.thumbs.length - show;
			self.thumbs.forEach( function ( t, k ) {
				t.classList.toggle( 'is-hidden', extra > 0 && k >= show );
				t.classList.toggle( 'is-more', extra > 0 && k === show - 1 );
				if ( extra > 0 && k === show - 1 ) {
					t.setAttribute( 'data-more', '+' + ( extra + 1 ) );
				} else {
					t.removeAttribute( 'data-more' );
				}
			} );
		}
		box.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '.bafw-gs__thumb.is-more' );
			if ( ! t ) {
				return;
			}
			e.stopImmediatePropagation();
			var k = parseInt( t.getAttribute( 'data-index' ), 10 ) || 0;
			if ( self.cfg.lightbox ) {
				self.go( k );
				Lightbox.open( self, k );
				return;
			}
			self.expanded = true;
			self.thumbs.forEach( function ( x ) {
				x.classList.remove( 'is-hidden', 'is-more' );
				x.removeAttribute( 'data-more' );
			} );
		}, true );
		window.addEventListener( 'resize', update );
		update();
	};

	Gallery.prototype.nearest = function () {
		var left = this.track.scrollLeft;
		var base = this.slides[ 0 ].offsetLeft;
		var best = 0;
		var diff = Infinity;
		this.slides.forEach( function ( s, k ) {
			var d = Math.abs( s.offsetLeft - base - left );
			if ( d < diff ) {
				diff = d;
				best = k;
			}
		} );
		return best;
	};

	Gallery.prototype.play = function () {
		var self = this;
		this.stop();
		this.timer = setInterval( function () {
			if ( document.hidden || self.hover ) {
				return;
			}
			if ( ! self.cfg.loop && self.index >= self.slides.length - 1 ) {
				self.go( 0 );
				return;
			}
			self.go( self.index + 1 );
		}, this.cfg.autoplay );
	};

	Gallery.prototype.stop = function () {
		clearInterval( this.timer );
		this.timer = null;
	};

	Gallery.prototype.bind = function () {
		var self = this;
		var root = this.root;
		var prev = root.querySelector( '.bafw-gs__arrow.is-prev' );
		var next = root.querySelector( '.bafw-gs__arrow.is-next' );
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				self.stop();
				self.go( self.index - 1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				self.stop();
				self.go( self.index + 1 );
			} );
		}
		this.thumbs.forEach( function ( t, k ) {
			t.addEventListener( 'click', function () {
				self.stop();
				self.go( k );
			} );
		} );
		this.track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) {
				e.preventDefault();
				self.stop();
				self.go( self.index + ( e.key === 'ArrowLeft' ? -1 : 1 ) );
			}
		} );
		this.track.addEventListener( 'scroll', function () {
			if ( self.fade || self.lock || self.grid() ) {
				return;
			}
			clearTimeout( self.scrollTimer );
			self.scrollTimer = setTimeout( function () {
				var k = self.nearest();
				if ( k !== self.index ) {
					self.index = k;
					self.mark();
				}
			}, 80 );
		}, { passive: true } );
		this.track.addEventListener( 'pointerdown', function () {
			self.stop();
		} );
		root.addEventListener( 'mouseenter', function () {
			self.hover = true;
		} );
		root.addEventListener( 'mouseleave', function () {
			self.hover = false;
		} );
		if ( this.fade ) {
			var x0 = null;
			this.track.addEventListener( 'touchstart', function ( e ) {
				x0 = e.touches[ 0 ].clientX;
			}, { passive: true } );
			this.track.addEventListener( 'touchend', function ( e ) {
				if ( x0 === null ) {
					return;
				}
				var dx = e.changedTouches[ 0 ].clientX - x0;
				x0 = null;
				if ( Math.abs( dx ) > 40 ) {
					self.stop();
					self.go( self.index + ( dx < 0 ? 1 : -1 ) );
				}
			}, { passive: true } );
		}
		window.addEventListener( 'resize', function () {
			if ( ! self.fade && ! self.grid() ) {
				self.go( self.index, true );
			}
		} );
		if ( this.cfg.zoom ) {
			this.slides.forEach( function ( s ) {
				s.addEventListener( 'mouseenter', function () {
					if ( ! mqHover.matches || ! s.getAttribute( 'data-full' ) ) {
						return;
					}
					var z = el( 'span', 'bafw-gs__zoom' );
					z.style.backgroundImage = 'url("' + s.getAttribute( 'data-full' ).replace( /"/g, '%22' ) + '")';
					s.appendChild( z );
					s.bafwZoom = z;
				} );
				s.addEventListener( 'mousemove', function ( e ) {
					if ( ! s.bafwZoom ) {
						return;
					}
					var r = s.getBoundingClientRect();
					s.bafwZoom.style.backgroundPosition = ( ( e.clientX - r.left ) / r.width * 100 ) + '% ' + ( ( e.clientY - r.top ) / r.height * 100 ) + '%';
				} );
				s.addEventListener( 'mouseleave', function () {
					if ( s.bafwZoom ) {
						s.bafwZoom.remove();
						s.bafwZoom = null;
					}
				} );
			} );
		}
		if ( this.cfg.lightbox ) {
			this.slides.forEach( function ( s, k ) {
				s.addEventListener( 'click', function () {
					self.stop();
					Lightbox.open( self, k );
				} );
			} );
			var exp = root.querySelector( '.bafw-gs__expand' );
			if ( exp ) {
				exp.addEventListener( 'click', function () {
					self.stop();
					Lightbox.open( self, self.index );
				} );
			}
		}
	};

	Gallery.prototype.full = function ( k ) {
		var s = this.slides[ k ];
		var img = s && s.querySelector( 'img' );
		return ( s && s.getAttribute( 'data-full' ) ) || ( img ? ( img.currentSrc || img.src ) : '' );
	};

	/* Variation images */
	Gallery.prototype.variation = function ( v ) {
		var first = this.slides[ 0 ];
		var img = first && first.querySelector( 'img' );
		if ( ! v || ! v.image || ! v.image.src || ! img ) {
			this.reset();
			return;
		}
		var id = String( v.image_id || '' );
		for ( var k = 0; k < this.slides.length; k++ ) {
			if ( id && this.slides[ k ].getAttribute( 'data-id' ) === id ) {
				this.reset();
				this.go( k );
				return;
			}
		}
		if ( ! this.orig ) {
			this.orig = { src: img.getAttribute( 'src' ), srcset: img.getAttribute( 'srcset' ) || '', sizes: img.getAttribute( 'sizes' ) || '', alt: img.getAttribute( 'alt' ) || '', full: first.getAttribute( 'data-full' ) || '' };
		}
		img.setAttribute( 'src', v.image.src );
		img.setAttribute( 'srcset', v.image.srcset || '' );
		img.setAttribute( 'sizes', v.image.sizes || '' );
		if ( v.image.alt ) {
			img.setAttribute( 'alt', v.image.alt );
		}
		first.setAttribute( 'data-full', v.image.full_src || v.image.src );
		var th = this.thumbs[ 0 ] && this.thumbs[ 0 ].querySelector( 'img' );
		if ( th && v.image.gallery_thumbnail_src ) {
			if ( ! this.origThumb ) {
				this.origThumb = { src: th.getAttribute( 'src' ), srcset: th.getAttribute( 'srcset' ) || '' };
			}
			th.setAttribute( 'src', v.image.gallery_thumbnail_src );
			th.setAttribute( 'srcset', '' );
		}
		this.go( 0 );
	};

	Gallery.prototype.reset = function () {
		var first = this.slides[ 0 ];
		var img = first && first.querySelector( 'img' );
		if ( this.orig && img ) {
			img.setAttribute( 'src', this.orig.src );
			img.setAttribute( 'srcset', this.orig.srcset );
			img.setAttribute( 'sizes', this.orig.sizes );
			img.setAttribute( 'alt', this.orig.alt );
			first.setAttribute( 'data-full', this.orig.full );
			this.orig = null;
		}
		var th = this.thumbs[ 0 ] && this.thumbs[ 0 ].querySelector( 'img' );
		if ( this.origThumb && th ) {
			th.setAttribute( 'src', this.origThumb.src );
			th.setAttribute( 'srcset', this.origThumb.srcset );
			this.origThumb = null;
		}
	};

	/* Lightbox */
	var Lightbox = {
		box: null,
		open: function ( g, k ) {
			if ( ! this.box ) {
				this.build();
			}
			this.g = g;
			this.k = k;
			this.last = document.activeElement;
			this.show();
			this.box.hidden = false;
			document.documentElement.classList.add( 'bafw-gs-lock' );
			this.box.querySelector( '.bafw-gs-lb__close' ).focus();
		},
		build: function () {
			var self = this;
			var b = el( 'div', 'bafw-gs-lb' );
			b.hidden = true;
			b.setAttribute( 'role', 'dialog' );
			b.setAttribute( 'aria-modal', 'true' );
			b.innerHTML = '<button type="button" class="bafw-gs-lb__close">' + ICON_CLOSE + '</button>' +
				'<button type="button" class="bafw-gs-lb__nav is-prev">' + ICON_PREV + '</button>' +
				'<figure class="bafw-gs-lb__fig"><img alt=""></figure>' +
				'<button type="button" class="bafw-gs-lb__nav is-next">' + ICON_NEXT + '</button>' +
				'<span class="bafw-gs-lb__count"></span>';
			b.querySelector( '.bafw-gs-lb__close' ).setAttribute( 'aria-label', T.close || 'Close' );
			b.querySelector( '.is-prev' ).setAttribute( 'aria-label', T.prev || 'Previous' );
			b.querySelector( '.is-next' ).setAttribute( 'aria-label', T.next || 'Next' );
			b.addEventListener( 'click', function ( e ) {
				if ( e.target === b || e.target.classList.contains( 'bafw-gs-lb__fig' ) ) {
					self.close();
				}
			} );
			b.querySelector( '.bafw-gs-lb__close' ).addEventListener( 'click', function () {
				self.close();
			} );
			b.querySelector( '.is-prev' ).addEventListener( 'click', function () {
				self.step( -1 );
			} );
			b.querySelector( '.is-next' ).addEventListener( 'click', function () {
				self.step( 1 );
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( b.hidden ) {
					return;
				}
				if ( e.key === 'Escape' ) {
					self.close();
				} else if ( e.key === 'ArrowLeft' ) {
					self.step( -1 );
				} else if ( e.key === 'ArrowRight' ) {
					self.step( 1 );
				} else if ( e.key === 'Tab' ) {
					var f = [].slice.call( b.querySelectorAll( 'button' ) ).filter( function ( x ) {
						return x.offsetParent !== null;
					} );
					var i = f.indexOf( document.activeElement );
					if ( e.shiftKey && i <= 0 ) {
						e.preventDefault();
						f[ f.length - 1 ].focus();
					} else if ( ! e.shiftKey && i === f.length - 1 ) {
						e.preventDefault();
						f[ 0 ].focus();
					}
				}
			} );
			var x0 = null;
			b.addEventListener( 'touchstart', function ( e ) {
				x0 = e.touches[ 0 ].clientX;
			}, { passive: true } );
			b.addEventListener( 'touchend', function ( e ) {
				if ( x0 === null ) {
					return;
				}
				var dx = e.changedTouches[ 0 ].clientX - x0;
				x0 = null;
				if ( Math.abs( dx ) > 40 ) {
					self.step( dx < 0 ? 1 : -1 );
				}
			}, { passive: true } );
			document.body.appendChild( b );
			this.box = b;
		},
		step: function ( d ) {
			var n = this.g.slides.length;
			this.k = ( this.k + d + n ) % n;
			this.show();
		},
		show: function () {
			var n = this.g.slides.length;
			var img = this.box.querySelector( 'img' );
			var s = this.g.slides[ this.k ];
			var si = s.querySelector( 'img' );
			img.src = this.g.full( this.k );
			img.alt = si ? si.alt : '';
			this.box.querySelector( '.bafw-gs-lb__count' ).textContent = n > 1 ? ( this.k + 1 ) + ' / ' + n : '';
			this.box.setAttribute( 'aria-label', ( T.of || '%1$s / %2$s' ).replace( '%1$s', this.k + 1 ).replace( '%2$s', n ) );
			[].forEach.call( this.box.querySelectorAll( '.bafw-gs-lb__nav' ), function ( b ) {
				b.hidden = n < 2;
			} );
		},
		close: function () {
			this.box.hidden = true;
			document.documentElement.classList.remove( 'bafw-gs-lock' );
			if ( this.g ) {
				this.g.go( this.k, true );
			}
			if ( this.last && this.last.focus ) {
				this.last.focus();
			}
		}
	};

	/* Variation galleries: swap all slides, then restore. */
	function rebuild( root, list, vid ) {
		var original = root.bafwOriginal || root.innerHTML;
		var origClass = root.bafwOrigClass || root.className;
		var fresh = root.cloneNode( false );
		fresh.className = origClass;
		fresh.innerHTML = original;
		fresh.bafwOriginal = original;
		fresh.bafwOrigClass = origClass;
		if ( list ) {
			var track = fresh.querySelector( '.bafw-gs__track' );
			var thumbs = fresh.querySelector( '.bafw-gs__thumbs' );
			var count = fresh.querySelector( '.bafw-gs__count' );
			track.innerHTML = '';
			if ( thumbs ) {
				thumbs.innerHTML = '';
			}
			list.forEach( function ( im, i ) {
				var fig = el( 'figure', 'bafw-gs__slide' + ( i === 0 ? ' is-active' : '' ) );
				fig.setAttribute( 'data-index', i );
				fig.setAttribute( 'data-id', im.id );
				fig.setAttribute( 'data-full', im.full || im.src );
				var img = el( 'img', 'bafw-gs__img' );
				img.src = im.src;
				if ( im.srcset ) {
					img.setAttribute( 'srcset', im.srcset );
				}
				if ( im.sizes ) {
					img.setAttribute( 'sizes', im.sizes );
				}
				img.alt = im.alt || '';
				img.decoding = 'async';
				fig.appendChild( img );
				track.appendChild( fig );
				if ( thumbs ) {
					var b = el( 'button', 'bafw-gs__thumb' + ( i === 0 ? ' is-active' : '' ) );
					b.type = 'button';
					b.setAttribute( 'data-index', i );
					b.setAttribute( 'aria-label', ( T.show || 'Show image %d' ).replace( '%d', i + 1 ) );
					var t = el( 'img' );
					t.src = im.thumb || im.src;
					t.alt = '';
					t.loading = 'lazy';
					b.appendChild( t );
					thumbs.appendChild( b );
				}
			} );
			fresh.classList.toggle( 'is-single', list.length < 2 );
			if ( count ) {
				count.textContent = '1 / ' + list.length;
			}
			fresh.bafwVariation = vid || true;
		}
		root.parentNode.replaceChild( fresh, root );
		fresh.bafwGallery = new Gallery( fresh );
		return fresh;
	}

	function rootFor( form ) {
		var scope = form.closest( '.product' ) || document;
		return scope.querySelector( '[data-bafw-gs]' ) || document.querySelector( '[data-bafw-gs]' );
	}

	function start() {
		[].forEach.call( document.querySelectorAll( '[data-bafw-gs]' ), function ( root ) {
			if ( root.bafwGallery ) {
				return;
			}
			root.bafwOriginal = root.innerHTML;
			root.bafwOrigClass = root.className;
			root.bafwGallery = new Gallery( root );
		} );
		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'found_variation', 'form.variations_form', function ( e, v ) {
				var root = rootFor( this );
				if ( ! root ) {
					return;
				}
				if ( v && v.bafw_gallery && v.bafw_gallery.length ) {
					if ( root.bafwVariation === v.variation_id ) {
						root.bafwGallery.go( 0 );
						return;
					}
					rebuild( root, v.bafw_gallery, v.variation_id );
					return;
				}
				if ( root.bafwVariation ) {
					root = rebuild( root, null );
				}
				root.bafwGallery.variation( v );
			} ).on( 'reset_image', 'form.variations_form', function () {
				var root = rootFor( this );
				if ( ! root ) {
					return;
				}
				if ( root.bafwVariation ) {
					root = rebuild( root, null );
				}
				root.bafwGallery.reset();
				root.bafwGallery.go( 0, true );
			} );
		}
	}


	/*
	 * Themes that print their own product gallery (not the WooCommerce template): put the slider
	 * from the footer template in its place, before the theme slider starts.
	 */
	function fallback() {
		var tpl = document.getElementById( 'bafw-gs-fallback' );
		if ( ! tpl ) {
			return;
		}
		var pid = tpl.getAttribute( 'data-product' );
		var ready = document.querySelector( '[data-bafw-gs][data-product="' + pid + '"]' );
		var node = tpl.content ? tpl.content.querySelector( '[data-bafw-gs]' ) : null;
		if ( ready || ! node ) {
			tpl.parentNode.removeChild( tpl );
			return;
		}
		var scope = document.getElementById( 'product-' + pid ) || document.querySelector( '.product.post-' + pid ) || document;
		var target = scope.querySelector( '.woocommerce-product-gallery' ) || scope.querySelector( 'div.images' );
		if ( ! target ) {
			return;
		}
		node = document.importNode( node, true );
		target.parentNode.replaceChild( node, target );
		tpl.parentNode.removeChild( tpl );
	}

	fallback();
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			fallback();
			start();
		} );
	} else {
		start();
	}
}() );
