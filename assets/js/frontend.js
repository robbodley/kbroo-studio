/**
 * Kbroo Studio: front-end behaviour.
 *
 * - Entrance animations: elements with data-kbroo-animation stay hidden
 *   (see frontend.css) until they scroll into view, then play once.
 * - Nav menus (.kbroo-nav): the burger button opens and closes the menu
 *   (a drop-down, side panel or full-screen menu).
 * - Carousels (.kbroo-carousel): arrows, dots or a counter, autoplay and
 *   looping on top of a scroll-snap strip that works without this script.
 * - Forms (.kbroo-form): send without reloading and show field errors.
 * - Lightbox: links with data-kbroo-lightbox="<group>" open their image in
 *   a full-screen dialog, with previous/next through the group.
 * - Videos: an image overlay (.kbroo-video__overlay) is swapped for the
 *   player on click, so nothing loads from YouTube or Vimeo before then.
 *
 * - Background slideshows (data-kbroo-slideshow): fade through the images.
 * - Mouse effects (data-kbroo-mouse): follow or tilt towards the pointer.
 * - Scrolling effects (data-kbroo-scroll): move up, down or sideways as
 *   the page scrolls.
 * - Counters (data-kbroo-counter): count up when they scroll into view.
 * - Load more (data-kbroo-load-more): fetch the next page of a posts grid
 *   and add its posts below, on a click or when the button scrolls into
 *   view. Without this script the button is a link to that page.
 *
 * The editor calls KbrooStudio.initCarousels( canvas, { autoplay: false } )
 * after drawing the canvas.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* Entrance animations ------------------------------------------------ */

	function initAnimations() {
		if ( ! document.documentElement.classList.contains( 'kbroo-js' ) ) {
			return;
		}
		var elements = document.querySelectorAll( '[data-kbroo-animation]' );

		function play( element ) {
			var delay = parseInt( element.getAttribute( 'data-kbroo-delay' ), 10 ) || 0;
			setTimeout( function () {
				element.classList.add( 'kbroo-animated' );
			}, delay );
		}

		if ( ! ( 'IntersectionObserver' in window ) ) {
			Array.prototype.forEach.call( elements, play );
			return;
		}

		var observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						observer.unobserve( entry.target );
						play( entry.target );
					}
				} );
			},
			{ rootMargin: '0px 0px -10% 0px' }
		);
		Array.prototype.forEach.call( elements, function ( element ) {
			observer.observe( element );
		} );
	}

	/* Background slideshows ---------------------------------------------- */

	function initSlideshow( root ) {
		var slides = Array.prototype.slice.call( root.children );
		var options = {};
		try {
			options = JSON.parse( root.getAttribute( 'data-kbroo-slideshow' ) || '{}' );
		} catch ( e ) {}
		var duration = Math.max( 500, options.duration || 5000 );
		var fade = Math.max( 0, options.transition == null ? 500 : options.transition );
		root.style.setProperty( '--kbroo-slide-fade', fade / 1000 + 's' );
		root.style.setProperty( '--kbroo-slide-zoom', ( duration + fade ) / 1000 + 's' );
		if ( slides.length < 2 ) {
			return;
		}
		var at = 0;
		var timer = setInterval( function () {
			if ( at === slides.length - 1 && options.loop === false ) {
				clearInterval( timer );
				return;
			}
			var previous = slides[ at ];
			at = ( at + 1 ) % slides.length;
			slides.forEach( function ( slide ) {
				slide.classList.remove( 'was-active' );
			} );
			previous.classList.remove( 'is-active' );
			previous.classList.add( 'was-active' ); // Stays under the new one while it fades in.
			slides[ at ].classList.add( 'is-active' );
		}, duration );
	}

	/* Mouse and scrolling effects both move an element with the CSS
	 * translate property; each keeps its own part, added together here. */
	function applyTranslate( element ) {
		var track = element.kbrooTrack || [ 0, 0 ];
		var scroll = element.kbrooScroll || [ 0, 0 ];
		element.style.translate = ( track[ 0 ] + scroll[ 0 ] ).toFixed( 1 ) + 'px ' + ( track[ 1 ] + scroll[ 1 ] ).toFixed( 1 ) + 'px';
	}

	/* Scrolling effects -------------------------------------------------- */

	/* Elementor's vertical and horizontal scroll: as the element passes
	 * through the screen (0% entering at the bottom, 100% leaving at the
	 * top, held at the ends of its viewport range), it moves
	 * (50 - percent) * speed pixels, the other way when reversed. */
	function initScrollEffects() {
		var elements = Array.prototype.slice.call( document.querySelectorAll( '[data-kbroo-scroll]' ) );
		if ( ! elements.length || reduceMotion ) {
			return;
		}
		var items = elements.map( function ( element ) {
			var options = {};
			try {
				options = JSON.parse( element.getAttribute( 'data-kbroo-scroll' ) || '{}' );
			} catch ( e ) {}
			return { element: element, options: options };
		} );
		function device() {
			return window.innerWidth <= 767 ? 'mobile' : window.innerWidth <= 1024 ? 'tablet' : 'desktop';
		}
		function offset( effect, percent ) {
			if ( ! effect ) {
				return 0;
			}
			var range = effect.range || [ 0, 100 ];
			var at = Math.min( range[ 1 ], Math.max( range[ 0 ], percent ) );
			var value = ( 50 - at ) * ( Number( effect.speed ) || 0 );
			return effect.reverse ? -value : value;
		}
		var frame = 0;
		function update() {
			frame = 0;
			var now = device();
			var height = window.innerHeight;
			items.forEach( function ( item ) {
				var devices = item.options.devices || [ 'desktop', 'tablet' ];
				if ( devices.indexOf( now ) < 0 ) {
					if ( item.element.kbrooScroll ) {
						item.element.kbrooScroll = null;
						applyTranslate( item.element );
					}
					return;
				}
				// Measured without the scroll movement, so it does not chase itself.
				var moved = item.element.kbrooScroll || [ 0, 0 ];
				var box = item.element.getBoundingClientRect();
				var top = box.top - moved[ 1 ];
				var percent = ( ( height - top ) / ( height + box.height ) ) * 100;
				item.element.kbrooScroll = [ offset( item.options.x, percent ), offset( item.options.y, percent ) ];
				applyTranslate( item.element );
			} );
		}
		function schedule() {
			if ( ! frame ) {
				frame = requestAnimationFrame( update );
			}
		}
		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', schedule );
		update();
	}

	/* Mouse effects ------------------------------------------------------ */

	function initMouseEffects() {
		var elements = Array.prototype.slice.call( document.querySelectorAll( '[data-kbroo-mouse]' ) );
		if ( ! elements.length || reduceMotion || ! window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches ) {
			return;
		}
		var items = elements.map( function ( element ) {
			var options = {};
			try {
				options = JSON.parse( element.getAttribute( 'data-kbroo-mouse' ) || '{}' );
			} catch ( e ) {}
			// An entrance animation keeps its last frame's transform; let it go once played.
			element.addEventListener( 'animationend', function () {
				element.style.animationName = 'none';
			} );
			return { element: element, options: options };
		} );
		var frame = 0;
		var x = 0;
		var y = 0;
		document.addEventListener( 'mousemove', function ( e ) {
			// -1 to 1 across the window, from its centre.
			x = ( e.clientX / window.innerWidth ) * 2 - 1;
			y = ( e.clientY / window.innerHeight ) * 2 - 1;
			if ( frame ) {
				return;
			}
			frame = requestAnimationFrame( function () {
				frame = 0;
				items.forEach( function ( item ) {
					var track = item.options.track;
					var tilt = item.options.tilt;
					if ( track ) {
						var move = track.speed * 10 * ( track.reverse ? 1 : -1 );
						item.element.kbrooTrack = [ x * move, y * move ];
						applyTranslate( item.element );
					}
					if ( tilt ) {
						var turn = tilt.speed * 2.5 * ( tilt.reverse ? -1 : 1 );
						item.element.style.transform = 'perspective(1000px) rotateX(' + ( -y * turn ).toFixed( 2 ) + 'deg) rotateY(' + ( x * turn ).toFixed( 2 ) + 'deg)';
					}
				} );
			} );
		} );
	}

	/* Counters ----------------------------------------------------------- */

	function formatNumber( value, options ) {
		var parts = value.toFixed( options.decimals || 0 ).split( '.' );
		if ( options.separator ) {
			parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, options.separator );
		}
		return parts.join( options.separator === '.' ? ',' : '.' );
	}

	function initCounters() {
		var counters = document.querySelectorAll( '[data-kbroo-counter]' );
		function count( element ) {
			var options = {};
			try {
				options = JSON.parse( element.getAttribute( 'data-kbroo-counter' ) || '{}' );
			} catch ( e ) {}
			var from = Number( options.from ) || 0;
			var to = Number( options.to ) || 0;
			var duration = Math.max( 0, Number( options.duration ) || 0 );
			if ( reduceMotion || ! duration ) {
				element.textContent = formatNumber( to, options );
				return;
			}
			var start = null;
			element.textContent = formatNumber( from, options );
			function step( now ) {
				start = start || now;
				var progress = Math.min( 1, ( now - start ) / duration );
				var eased = 1 - Math.pow( 1 - progress, 3 );
				element.textContent = formatNumber( from + ( to - from ) * eased, options );
				if ( progress < 1 ) {
					requestAnimationFrame( step );
				}
			}
			requestAnimationFrame( step );
		}
		if ( ! ( 'IntersectionObserver' in window ) ) {
			return; // The final numbers are already showing.
		}
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					observer.unobserve( entry.target );
					count( entry.target );
				}
			} );
		} );
		Array.prototype.forEach.call( counters, function ( counter ) {
			observer.observe( counter );
		} );
	}

	/* Load more ---------------------------------------------------------- */

	function initLoadMore( box ) {
		var button = box.querySelector( '.kbroo-load-more__button' );
		var widget = box.closest( '[data-id]' );
		var grid = widget && widget.querySelector( '.kbroo-posts' );
		if ( ! button || ! grid ) {
			return;
		}
		var busy = false;
		var observer = null;

		function load() {
			if ( busy || ! button.getAttribute( 'href' ) ) {
				return;
			}
			busy = true;
			box.classList.add( 'is-loading' );
			button.setAttribute( 'aria-busy', 'true' );
			fetch( button.href, { credentials: 'same-origin' } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( response.status );
					}
					return response.text();
				} )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var same = doc.querySelector( '.kbroo-el-' + widget.getAttribute( 'data-id' ) );
					var posts = same && same.querySelector( '.kbroo-posts' );
					if ( ! posts ) {
						throw new Error( 'no posts' );
					}
					var first = null;
					Array.prototype.slice.call( posts.children ).forEach( function ( post ) {
						var added = document.importNode( post, true );
						grid.appendChild( added );
						first = first || added;
					} );
					var next = same.querySelector( '.kbroo-load-more__button' );
					if ( next ) {
						button.setAttribute( 'href', next.getAttribute( 'href' ) );
					} else {
						if ( observer ) {
							observer.disconnect();
						}
						box.remove();
					}
					// Keyboard users carry on from the first new post.
					var link = first && first.querySelector( 'a[href]:not([tabindex="-1"])' );
					if ( link && box.getAttribute( 'data-kbroo-load-more' ) === 'click' && document.activeElement === button ) {
						link.focus();
					}
				} )
				.catch( function () {
					window.location.href = button.href; // Fall back to the next page itself.
				} )
				.then( function () {
					busy = false;
					box.classList.remove( 'is-loading' );
					button.removeAttribute( 'aria-busy' );
				} );
		}

		button.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			load();
		} );
		if ( box.getAttribute( 'data-kbroo-load-more' ) === 'scroll' && 'IntersectionObserver' in window ) {
			observer = new IntersectionObserver(
				function ( entries ) {
					if ( entries[ 0 ].isIntersecting ) {
						load();
					}
				},
				{ rootMargin: '0px 0px 300px 0px' }
			);
			observer.observe( box );
		}
	}

	/* Carousels ---------------------------------------------------------- */

	function initCarousel( root, overrides ) {
		if ( root.kbrooCarousel ) {
			return;
		}
		var options = {};
		try {
			options = JSON.parse( root.getAttribute( 'data-kbroo-carousel' ) || '{}' );
		} catch ( e ) {}
		Object.assign( options, overrides || {} );

		var track = root.querySelector( '.kbroo-carousel__track' );
		var slides = Array.prototype.slice.call( track.children );
		var prev = root.querySelector( '.kbroo-carousel__arrow--prev' );
		var next = root.querySelector( '.kbroo-carousel__arrow--next' );
		var pagination = root.querySelector( '.kbroo-carousel__pagination' );
		var step = Math.max( 1, options.scroll || 1 );
		var timer = null;
		var paused = false;

		function perView() {
			if ( ! slides.length ) {
				return 1;
			}
			return Math.max( 1, Math.round( track.clientWidth / slides[ 0 ].getBoundingClientRect().width ) );
		}

		/** Index of the first slide in view. */
		function current() {
			var left = track.scrollLeft;
			var best = 0;
			slides.forEach( function ( slide, i ) {
				if ( Math.abs( slide.offsetLeft - track.offsetLeft - left ) < Math.abs( slides[ best ].offsetLeft - track.offsetLeft - left ) ) {
					best = i;
				}
			} );
			return best;
		}

		function lastStart() {
			return Math.max( 0, slides.length - perView() );
		}

		function go( index, instant ) {
			index = Math.max( 0, Math.min( index, lastStart() ) );
			track.scrollTo( {
				left: slides[ index ].offsetLeft - track.offsetLeft,
				behavior: instant || reduceMotion ? 'auto' : 'smooth',
			} );
		}

		function move( direction ) {
			var at = current();
			var target = at + direction * step;
			if ( options.loop ) {
				if ( direction > 0 && at >= lastStart() ) {
					target = 0;
				} else if ( direction < 0 && at <= 0 ) {
					target = lastStart();
				}
			}
			go( target );
		}

		function pages() {
			return lastStart() + 1;
		}

		function update() {
			var at = current();
			var count = pages();
			root.classList.toggle( 'is-static', count <= 1 );
			if ( prev && next && ! options.loop ) {
				prev.disabled = at <= 0;
				next.disabled = at >= lastStart();
			}
			if ( ! pagination ) {
				return;
			}
			if ( pagination.classList.contains( 'kbroo-carousel__pagination--fraction' ) ) {
				pagination.textContent = Math.min( at + 1, count ) + ' / ' + count;
				return;
			}
			if ( pagination.children.length !== count ) {
				pagination.textContent = '';
				for ( var i = 0; i < count; i++ ) {
					var dot = document.createElement( 'button' );
					dot.type = 'button';
					dot.className = 'kbroo-carousel__dot';
					dot.setAttribute( 'aria-label', 'Go to slide ' + ( i + 1 ) );
					dot.addEventListener( 'click', go.bind( null, i, false ) );
					pagination.appendChild( dot );
				}
			}
			Array.prototype.forEach.call( pagination.children, function ( dot, i ) {
				dot.setAttribute( 'aria-current', i === Math.min( at, count - 1 ) ? 'true' : 'false' );
			} );
		}

		function schedule() {
			clearInterval( timer );
			if ( options.autoplay && ! reduceMotion ) {
				timer = setInterval( function () {
					if ( ! paused && ! document.hidden ) {
						if ( ! options.loop && current() >= lastStart() ) {
							clearInterval( timer );
							return;
						}
						move( 1 );
					}
				}, options.autoplay );
			}
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				move( -1 );
				schedule();
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				move( 1 );
				schedule();
			} );
		}
		var scrollTimer;
		track.addEventListener( 'scroll', function () {
			clearTimeout( scrollTimer );
			scrollTimer = setTimeout( update, 60 );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' || e.key === 'ArrowLeft' ) {
				e.preventDefault();
				move( e.key === 'ArrowRight' ? 1 : -1 );
			}
		} );
		if ( options.pause ) {
			root.addEventListener( 'mouseenter', function () {
				paused = true;
			} );
			root.addEventListener( 'mouseleave', function () {
				paused = false;
			} );
		}
		// Keyboard users: stop while anything inside has focus.
		root.addEventListener( 'focusin', function () {
			paused = true;
		} );
		root.addEventListener( 'focusout', function () {
			paused = false;
		} );
		window.addEventListener( 'resize', update );

		root.kbrooCarousel = { go: go, move: move };
		root.classList.add( 'is-ready' );
		update();
		schedule();
	}

	function initCarousels( container, overrides ) {
		Array.prototype.forEach.call( ( container || document ).querySelectorAll( '.kbroo-carousel' ), function ( root ) {
			initCarousel( root, overrides );
		} );
	}

	/* Forms -------------------------------------------------------------- */

	// Google reCAPTCHA: its script is loaded once, the first time a form
	// with reCAPTCHA turned on is set up; callbacks wait until it is ready.
	var recaptchaWaiting = [];
	var recaptchaLoading = false;

	function withRecaptcha( captcha, callback ) {
		if ( window.grecaptcha && window.grecaptcha.ready && ! recaptchaWaiting.length && recaptchaLoading !== 'loading' ) {
			window.grecaptcha.ready( callback );
			return;
		}
		recaptchaWaiting.push( callback );
		if ( recaptchaLoading ) {
			return;
		}
		recaptchaLoading = 'loading';
		window.kbrooRecaptchaLoaded = function () {
			recaptchaLoading = 'done';
			var waiting = recaptchaWaiting;
			recaptchaWaiting = [];
			waiting.forEach( function ( fn ) {
				window.grecaptcha.ready( fn );
			} );
		};
		var script = document.createElement( 'script' );
		script.src = 'https://www.google.com/recaptcha/api.js?onload=kbrooRecaptchaLoaded&render=' + encodeURIComponent( captcha.version === 'v3' ? captcha.key : 'explicit' );
		script.async = true;
		script.defer = true;
		document.head.appendChild( script );
	}

	function initForm( form ) {
		if ( form.kbrooForm ) {
			return;
		}
		form.kbrooForm = true;
		var texts = {};
		try {
			texts = JSON.parse( form.getAttribute( 'data-kbroo-form' ) || '{}' );
		} catch ( e ) {}
		var message = form.querySelector( '.kbroo-form__message' );
		var button = form.querySelector( '[type=submit]' );
		var captchaBox = form.querySelector( '[data-kbroo-recaptcha]' );
		var captcha = null;
		var captchaId = null;
		if ( captchaBox ) {
			try {
				captcha = JSON.parse( captchaBox.getAttribute( 'data-kbroo-recaptcha' ) );
			} catch ( e ) {}
		}
		if ( captcha && window.KbrooStudio.editor ) {
			// No calls to Google from the editor: say where it will be instead.
			captchaBox.textContent = captchaBox.getAttribute( 'data-kbroo-recaptcha-note' ) || '';
			captchaBox.classList.add( 'is-placeholder' );
			captcha = null;
		} else if ( captcha ) {
			withRecaptcha( captcha, function () {
				if ( captcha.version === 'v2' && captchaId === null ) {
					captchaId = window.grecaptcha.render( captchaBox, { sitekey: captcha.key } );
				}
			} );
		}

		function resetCaptcha() {
			if ( captchaId !== null && window.grecaptcha ) {
				window.grecaptcha.reset( captchaId );
			}
		}

		function show( text, ok ) {
			message.textContent = text || '';
			message.classList.toggle( 'is-success', !! ok );
			message.classList.toggle( 'is-error', ! ok );
		}

		function clearErrors() {
			Array.prototype.forEach.call( form.querySelectorAll( '.kbroo-form__field.has-error' ), function ( field ) {
				field.classList.remove( 'has-error' );
				var error = field.querySelector( '.kbroo-form__error' );
				error.hidden = true;
				error.textContent = '';
				Array.prototype.forEach.call( field.querySelectorAll( 'input, select, textarea' ), function ( input ) {
					input.removeAttribute( 'aria-invalid' );
				} );
			} );
		}

		form.addEventListener( 'submit', function ( e ) {
			if ( window.KbrooStudio.editor ) {
				e.preventDefault(); // Never sent from the editor's preview.
				return;
			}
			if ( ! window.fetch || ! window.FormData ) {
				return; // Ordinary post and redirect.
			}
			e.preventDefault();
			clearErrors();
			var data = new FormData( form );
			data.append( 'kbroo_ajax', '1' );
			button.disabled = true;
			form.classList.add( 'is-sending' );
			if ( captcha && captcha.version === 'v3' ) {
				// A fresh token for each send: they only last two minutes.
				withRecaptcha( captcha, function () {
					window.grecaptcha.execute( captcha.key, { action: captcha.action } ).then( function ( token ) {
						data.set( 'g-recaptcha-response', token );
						send( data );
					}, function () {
						send( data );
					} );
				} );
				return;
			}
			send( data );
		} );

		function send( data ) {
			// form.action would be the hidden input named "action".
			fetch( form.getAttribute( 'action' ), { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					if ( result.success && result.redirect ) {
						window.location.href = result.redirect;
						return;
					}
					show( result.message, result.success );
					// A version 2 tick is used up once Google has checked it,
					// which happens after the fields pass.
					if ( result.success || ! Object.keys( result.errors || {} ).length ) {
						resetCaptcha();
					}
					if ( result.success ) {
						form.reset();
						return;
					}
					var first = null;
					Object.keys( result.errors || {} ).forEach( function ( name ) {
						var field = form.querySelector( '.kbroo-form__field[data-field="' + name.replace( /[^A-Za-z0-9_]/g, '' ) + '"]' );
						if ( ! field ) {
							return;
						}
						field.classList.add( 'has-error' );
						var error = field.querySelector( '.kbroo-form__error' );
						error.textContent = result.errors[ name ];
						error.hidden = false;
						var input = field.querySelector( 'input, select, textarea' );
						if ( input ) {
							input.setAttribute( 'aria-invalid', 'true' );
							first = first || input;
						}
					} );
					if ( first ) {
						first.focus();
					}
				} )
				.catch( function () {
					show( texts.error, false );
				} )
				.then( function () {
					button.disabled = false;
					form.classList.remove( 'is-sending' );
				} );
		}
	}

	/* Lightbox ----------------------------------------------------------- */

	var lightbox = null;

	function icon( path ) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + path + '" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
	}

	function openLightbox( link ) {
		var group = link.getAttribute( 'data-kbroo-lightbox' );
		var links = Array.prototype.filter.call( document.querySelectorAll( 'a[data-kbroo-lightbox]' ), function ( other ) {
			return other.getAttribute( 'data-kbroo-lightbox' ) === group;
		} );
		var index = Math.max( 0, links.indexOf( link ) );

		if ( ! lightbox ) {
			lightbox = document.createElement( 'dialog' );
			lightbox.className = 'kbroo-lightbox';
			lightbox.setAttribute( 'aria-label', 'Image viewer' );
			lightbox.innerHTML =
				'<figure class="kbroo-lightbox__figure"><img class="kbroo-lightbox__image" alt="" /><figcaption class="kbroo-lightbox__caption"></figcaption></figure>' +
				'<span class="kbroo-lightbox__counter" aria-live="polite"></span>' +
				'<button type="button" class="kbroo-lightbox__button kbroo-lightbox__prev" aria-label="Previous image">' + icon( 'M15 5l-7 7 7 7' ) + '</button>' +
				'<button type="button" class="kbroo-lightbox__button kbroo-lightbox__next" aria-label="Next image">' + icon( 'M9 5l7 7-7 7' ) + '</button>' +
				'<button type="button" class="kbroo-lightbox__button kbroo-lightbox__close" aria-label="Close">' + icon( 'M6 6l12 12M18 6L6 18' ) + '</button>';
			document.body.appendChild( lightbox );
			lightbox.querySelector( '.kbroo-lightbox__close' ).addEventListener( 'click', function () {
				lightbox.close();
			} );
			lightbox.addEventListener( 'click', function ( e ) {
				if ( e.target === lightbox || e.target.classList.contains( 'kbroo-lightbox__figure' ) ) {
					lightbox.close();
				}
			} );
			lightbox.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowRight' || e.key === 'ArrowLeft' ) {
					e.preventDefault();
					lightbox.kbrooStep( e.key === 'ArrowRight' ? 1 : -1 );
				}
			} );
			lightbox.querySelector( '.kbroo-lightbox__prev' ).addEventListener( 'click', function () {
				lightbox.kbrooStep( -1 );
			} );
			lightbox.querySelector( '.kbroo-lightbox__next' ).addEventListener( 'click', function () {
				lightbox.kbrooStep( 1 );
			} );
			lightbox.addEventListener( 'close', function () {
				if ( lightbox.kbrooOpener ) {
					lightbox.kbrooOpener.focus();
				}
			} );
		}

		function show() {
			var current = links[ index ];
			var image = lightbox.querySelector( '.kbroo-lightbox__image' );
			var inner = current.querySelector( 'img' );
			image.src = current.href;
			image.alt = inner ? inner.alt : '';
			lightbox.querySelector( '.kbroo-lightbox__caption' ).textContent = current.getAttribute( 'data-kbroo-caption' ) || '';
			lightbox.querySelector( '.kbroo-lightbox__counter' ).textContent = links.length > 1 ? index + 1 + ' / ' + links.length : '';
			lightbox.querySelector( '.kbroo-lightbox__prev' ).hidden = links.length < 2;
			lightbox.querySelector( '.kbroo-lightbox__next' ).hidden = links.length < 2;
		}

		lightbox.kbrooStep = function ( direction ) {
			index = ( index + direction + links.length ) % links.length;
			show();
		};
		lightbox.kbrooOpener = link;
		show();
		if ( typeof lightbox.showModal === 'function' ) {
			lightbox.showModal();
		} else {
			lightbox.setAttribute( 'open', '' );
		}
		lightbox.querySelector( '.kbroo-lightbox__close' ).focus();
	}

	/* Videos ------------------------------------------------------------- */

	function playVideo( overlay ) {
		var wrapper = document.createElement( 'div' );
		wrapper.innerHTML = overlay.getAttribute( 'data-kbroo-video' );
		var player = wrapper.firstElementChild;
		if ( ! player ) {
			return;
		}
		overlay.parentNode.replaceChild( player, overlay );
		if ( player.tagName === 'VIDEO' ) {
			player.play().catch( function () {} );
		}
		player.focus();
	}

	/** Phones: no autoplay where the widget says so (play_on_mobile off). */
	function stopMobileAutoplay() {
		if ( ! window.matchMedia || ! window.matchMedia( '(max-width: 767px)' ).matches ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '.kbroo-video--no-mobile-autoplay .kbroo-video__player' ), function ( player ) {
			if ( player.tagName === 'VIDEO' ) {
				player.autoplay = false;
				player.pause();
			} else if ( /[?&]autoplay=1/.test( player.src ) ) {
				player.src = player.src.replace( /([?&]autoplay=)1/, '$10' );
			}
		} );
	}

	function initClicks() {
		document.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return;
			}
			var link = e.target.closest && e.target.closest( 'a[data-kbroo-lightbox]' );
			if ( link ) {
				e.preventDefault();
				openLightbox( link );
				return;
			}
			var overlay = e.target.closest && e.target.closest( '.kbroo-video__overlay' );
			if ( overlay ) {
				playVideo( overlay );
				return;
			}
			var toggle = e.target.closest && e.target.closest( '.kbroo-nav__toggle' );
			if ( toggle ) {
				toggleNav( toggle.closest( '.kbroo-nav' ) );
				return;
			}
			var close = e.target.closest && e.target.closest( '.kbroo-nav__close' );
			if ( close ) {
				toggleNav( close.closest( '.kbroo-nav' ), false );
				return;
			}
			// A click on the shade beside a side panel lands on the nav itself.
			// On the live site a click on a link (often a #section on the same
			// page) or anywhere else closes an open burger menu too; in the
			// editor it stays open while its settings change.
			Array.prototype.forEach.call( document.querySelectorAll( '.kbroo-nav.is-open' ), function ( nav ) {
				var live = ! nav.closest( '.kb-canvas' );
				if ( e.target === nav || ( live && ( ! nav.contains( e.target ) || e.target.closest( 'a[href]' ) ) ) ) {
					toggleNav( nav, false );
				}
			} );
		} );
		// Grown past the burger size: close it. A full-width drop-down
		// follows the page's edges.
		window.addEventListener( 'resize', function () {
			Array.prototype.forEach.call( document.querySelectorAll( '.kbroo-nav.is-open' ), function ( nav ) {
				var toggle = nav.querySelector( '.kbroo-nav__toggle' );
				if ( ! toggle || ! toggle.offsetParent ) {
					toggleNav( nav, false );
				} else {
					stretchNav( nav );
				}
			} );
		} );
		// Esc closes an open menu and returns focus to its button.
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Escape' ) {
				return;
			}
			var open = document.querySelector( '.kbroo-nav.is-open' );
			if ( open ) {
				toggleNav( open, false );
				open.querySelector( '.kbroo-nav__toggle' ).focus();
			}
		} );
	}

	/** Open or close a nav menu's burger menu. */
	function toggleNav( nav, force ) {
		if ( ! nav ) {
			return;
		}
		var open = typeof force === 'boolean' ? force : ! nav.classList.contains( 'is-open' );
		var panel = nav.classList.contains( 'kbroo-nav--panel-side' ) || nav.classList.contains( 'kbroo-nav--panel-fullscreen' );
		nav.classList.toggle( 'is-open', open );
		nav.querySelector( '.kbroo-nav__toggle' ).setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			stretchNav( nav );
		}
		if ( panel && ! nav.closest( '.kb-canvas' ) ) {
			// The page stays put behind a side panel or full-screen menu.
			document.documentElement.classList.toggle( 'kbroo-nav-locked', open );
			var close = nav.querySelector( '.kbroo-nav__close' );
			if ( open && close ) {
				close.focus();
			} else if ( ! open && nav.contains( document.activeElement ) ) {
				nav.querySelector( '.kbroo-nav__toggle' ).focus();
			}
		}
	}

	/** A full-width drop-down spans the page, wherever the button is. */
	function stretchNav( nav ) {
		if ( ! nav.classList.contains( 'kbroo-nav--stretch' ) ) {
			return;
		}
		var page = nav.closest( '.kb-canvas' );
		var edge = page ? page.getBoundingClientRect() : { left: 0, width: document.documentElement.clientWidth };
		nav.style.setProperty( '--kbroo-nav-stretch-left', ( edge.left - nav.getBoundingClientRect().left ) + 'px' );
		nav.style.setProperty( '--kbroo-nav-stretch-width', edge.width + 'px' );
	}

	window.KbrooStudio = window.KbrooStudio || {};
	window.KbrooStudio.initCarousels = initCarousels;
	window.KbrooStudio.stretchNav = stretchNav;

	function ready() {
		initAnimations();
		if ( ! window.KbrooStudio.editor ) {
			initCarousels( document );
			initClicks();
			Array.prototype.forEach.call( document.querySelectorAll( '[data-kbroo-slideshow]' ), initSlideshow );
			initMouseEffects();
			initScrollEffects();
			initCounters();
			Array.prototype.forEach.call( document.querySelectorAll( '[data-kbroo-load-more]' ), initLoadMore );
			stopMobileAutoplay();
		}
		Array.prototype.forEach.call( document.querySelectorAll( '.kbroo-form' ), initForm );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
} )();
