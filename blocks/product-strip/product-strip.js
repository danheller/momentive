/**
 * momentive/product-strip — front-end behaviour.
 * Drifting seamless loop, drag on touch, floating cursor on hover devices, and a
 * lightbox (FLIP open/close, arrows, swipe, focus trap). One instance per strip.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia( '(prefers-reduced-motion:reduce)' ).matches;
	var canHover = window.matchMedia( '(hover:hover)' ).matches;
	var SPEED = 38;
	var ARROW_L = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>';
	var ARROW_R = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>';
	var X = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';

	function init( strip ) {
		var track = strip.querySelector( '.ps-track' );
		var set1 = strip.querySelector( '.ps-set' );
		if ( ! track || ! set1 || ! set1.children.length ) { return; }

		// ---- seamless loop: aria-hidden duplicate of the set ----
		var clone = set1.cloneNode( true );
		clone.classList.add( 'is-clone' );
		clone.setAttribute( 'aria-hidden', 'true' );
		[].forEach.call( clone.querySelectorAll( '[tabindex]' ), function ( e ) { e.removeAttribute( 'tabindex' ); } );
		[].forEach.call( clone.querySelectorAll( '[aria-label],[role]' ), function ( e ) { e.removeAttribute( 'aria-label' ); e.removeAttribute( 'role' ); } );
		[].forEach.call( clone.querySelectorAll( 'img' ), function ( i ) { i.loading = 'eager'; } );
		track.appendChild( clone );
		strip.classList.add( 'is-ready' );

		var A = [].slice.call( set1.children );
		var B = [].slice.call( clone.children );
		var N = A.length;
		var all = A.concat( B );

		var scrollMode = reduce;
		var visible = true, hovering = false, touching = false, drag = null, dragged = false;
		var x = 0, v = 0, holdUntil = 0, last = performance.now();
		var hot = -1;
		var lbOpen = false, lbClosing = false, lbIdx = 0, lastFocus = null;
		var cx = 0, cy = 0, tx = 0, ty = 0, cOn = false;

		function em() { return parseFloat( getComputedStyle( strip ).fontSize ); }

		if ( scrollMode ) {
			strip.classList.add( 'is-scroll' );
		} else {
			x = Math.max( 0, set1.offsetWidth - 10 * em() );
		}
		window.addEventListener( 'resize', function () {
			if ( ! scrollMode ) { var W = set1.offsetWidth; x = ( ( x % W ) + W ) % W; }
		} );

		// of the two copies of slide k, the one nearer the middle of the window
		function visibleCopy( k ) {
			var vw = strip.clientWidth;
			function d( el ) { return Math.abs( el.offsetLeft + el.firstElementChild.offsetWidth / 2 - x - vw / 2 ); }
			return d( A[ k ] ) <= d( B[ k ] ) ? A[ k ] : B[ k ];
		}
		function setHot( k ) {
			if ( k === hot ) { return; }
			hot = k;
			for ( var i = 0; i < N; i++ ) {
				A[ i ].classList.toggle( 'hot', i === k );
				B[ i ].classList.toggle( 'hot', i === k );
			}
		}

		// ---- floating cursor (hover devices) ----
		var cursor = null, lbl = null;
		if ( canHover ) {
			strip.classList.add( 'has-cursor' );
			cursor = document.createElement( 'div' );
			cursor.className = 'ps-cursor';
			cursor.setAttribute( 'aria-hidden', 'true' );
			cursor.innerHTML = '<div class="dot"></div><div class="lbl"></div>';
			lbl = cursor.querySelector( '.lbl' );
			document.body.appendChild( cursor );
		}
		function hideCursor() { hovering = false; cOn = false; if ( cursor ) { cursor.classList.remove( 'on', 'big' ); } setHot( -1 ); }

		strip.addEventListener( 'pointermove', function ( e ) {
			if ( e.pointerType === 'touch' || ! canHover || lbOpen ) { return; }
			hovering = true; tx = e.clientX; ty = e.clientY;
			if ( ! cOn ) { cx = tx; cy = ty; cOn = true; cursor.classList.add( 'on' ); }
			var it = e.target.closest && e.target.closest( '.ps-item' );
			var k = it && ! ( drag && dragged ) ? all.indexOf( it ) % N : -1;
			setHot( k );
			cursor.classList.toggle( 'big', k >= 0 );
			if ( k >= 0 ) { lbl.textContent = A[ k ].dataset.cta || 'Learn more'; }
		} );
		strip.addEventListener( 'pointerleave', function ( e ) { if ( e.pointerType !== 'touch' ) { hideCursor(); } } );

		strip.addEventListener( 'click', function ( e ) {
			if ( dragged ) { dragged = false; return; }
			var it = e.target.closest && e.target.closest( '.ps-item' );
			if ( it ) { openLB( all.indexOf( it ) % N ); }
		} );
		A.forEach( function ( it, k ) {
			it.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); openLB( k ); }
			} );
		} );

		// ---- lightbox (built once per strip, appended to <body>) ----
		var lb = document.createElement( 'div' );
		lb.className = 'ps-lb';
		lb.setAttribute( 'role', 'dialog' );
		lb.setAttribute( 'aria-modal', 'true' );
		lb.hidden = true;
		lb.innerHTML =
			'<div class="ps-lb-count" aria-live="polite"></div>' +
			'<button class="ps-lb-btn ps-lb-close" type="button" aria-label="Close">' + X + '</button>' +
			'<button class="ps-lb-btn ps-lb-prev" type="button" aria-label="Previous screen">' + ARROW_L + '</button>' +
			'<button class="ps-lb-btn ps-lb-next" type="button" aria-label="Next screen">' + ARROW_R + '</button>' +
			'<div class="ps-lb-scroll"><div class="ps-lb-body"><div class="ps-lb-fig"></div>' +
			'<div class="ps-lb-text"><p class="ps-lb-k"></p><h3 class="ps-lb-title"></h3><ul class="ps-lb-list"></ul><div class="ps-lb-cta"></div></div></div></div>';
		document.body.appendChild( lb );
		var $ = function ( s ) { return lb.querySelector( s ); };
		var lbBody = $( '.ps-lb-body' ), lbFig = $( '.ps-lb-fig' ), lbK = $( '.ps-lb-k' ), lbTitle = $( '.ps-lb-title' ),
			lbList = $( '.ps-lb-list' ), lbCta = $( '.ps-lb-cta' ), lbCount = $( '.ps-lb-count' ), lbClose = $( '.ps-lb-close' ),
			lbPrev = $( '.ps-lb-prev' ), lbNext = $( '.ps-lb-next' );
		var titleId = 'ps-lb-title-' + Math.random().toString( 36 ).slice( 2, 8 );
		lbTitle.id = titleId;
		lb.setAttribute( 'aria-labelledby', titleId );

		function onScreen( r ) {
			var s = strip.getBoundingClientRect();
			return r.right > s.left + 40 && r.left < s.right - 40 && r.bottom > s.top && r.top < s.bottom;
		}
		function setSrc( k ) {
			all.forEach( function ( el ) { el.classList.remove( 'lb-src' ); } );
			if ( k >= 0 ) { A[ k ].classList.add( 'lb-src' ); B[ k ].classList.add( 'lb-src' ); }
		}
		function renderLB( k, dir, still ) {
			lbIdx = k;
			var it = A[ k ], note = it.querySelector( '.ps-note' );
			lbFig.innerHTML = '';
			var s = it.querySelector( '.ps-shot-in' ).cloneNode( true );
			[].forEach.call( s.querySelectorAll( 'img' ), function ( i ) { i.loading = 'eager'; i.removeAttribute( 'sizes' ); } );
			lbFig.appendChild( s );
			lbK.textContent = note.querySelector( '.ps-k' ).textContent;
			lbTitle.textContent = note.querySelector( '.ps-title' ).textContent;
			lbList.innerHTML = note.querySelector( '.ps-list' ).innerHTML;
			var srcBtn = note.querySelector( '.ps-btn' );
			lbCta.innerHTML = '';
			if ( srcBtn ) { lbCta.appendChild( srcBtn.cloneNode( true ) ); }
			lbCount.textContent = ( k + 1 ) + ' / ' + N;
			setSrc( k );
			lbBody.classList.remove( 'in' );
			if ( ! still ) {
				lbBody.style.setProperty( '--dx', ( ( dir || 0 ) * 2.5 ) + 'rem' );
				void lbBody.offsetWidth;
				lbBody.classList.add( 'in' );
			}
		}
		// FLIP: the lightbox image travels between the slide's on-screen box and its place in the lightbox
		function boxes( k ) {
			var dst = lbFig.firstElementChild;
			if ( ! dst || ! dst.animate || reduce ) { return null; }
			var src = visibleCopy( k ).querySelector( '.ps-shot-in' ), a = src.getBoundingClientRect(), b = dst.getBoundingClientRect();
			if ( ! onScreen( a ) || ! b.width || ! b.height ) { return null; }
			return {
				dst: dst,
				tf: 'translate(' + ( a.left - b.left ) + 'px,' + ( a.top - b.top ) + 'px) scale(' + ( a.width / b.width ) + ',' + ( a.height / b.height ) + ')',
				op: parseFloat( getComputedStyle( src ).opacity ) || 1,
			};
		}
		function openLB( k ) {
			if ( lbOpen || lbClosing ) { return; }
			lbOpen = true;
			lastFocus = document.activeElement;
			hideCursor();
			var gutter = window.innerWidth - document.documentElement.clientWidth;
			document.documentElement.style.overflow = 'hidden';
			if ( gutter > 0 ) { document.body.style.paddingRight = gutter + 'px'; }
			lb.hidden = false;
			renderLB( k, 0, true );
			void lb.offsetWidth;
			lb.classList.add( 'open' );
			var f = boxes( k );
			if ( f ) {
				f.dst.style.transformOrigin = '0 0';
				f.dst.animate( [ { transform: f.tf, opacity: f.op }, { transform: 'none', opacity: 1 } ], { duration: 480, easing: 'cubic-bezier(.2,.7,.2,1)' } );
			}
			lbClose.focus( { preventScroll: true } );
		}
		function closeLB() {
			if ( ! lbOpen ) { return; }
			lbOpen = false; lbClosing = true;
			lb.classList.remove( 'open' );
			document.documentElement.style.overflow = '';
			document.body.style.paddingRight = '';
			var done = false, k = lbIdx;
			function finish() {
				if ( done ) { return; }
				done = true;
				lb.hidden = true; lbClosing = false; setSrc( -1 );
				if ( lastFocus && lastFocus.focus ) { lastFocus.focus( { preventScroll: true } ); }
			}
			var f = boxes( k );
			if ( ! f ) {
				var d = lbFig.firstElementChild;
				if ( ! reduce && d && d.animate ) { d.animate( [ { opacity: 1 }, { opacity: 0 } ], { duration: 250, fill: 'forwards' } ); setTimeout( finish, 300 ); }
				else { finish(); }
				return;
			}
			f.dst.style.transformOrigin = '0 0';
			var an = f.dst.animate( [ { transform: 'none', opacity: 1 }, { transform: f.tf, opacity: f.op } ], { duration: 380, easing: 'cubic-bezier(.3,.1,.2,1)', fill: 'forwards' } );
			an.onfinish = finish;
			setTimeout( finish, 700 );
		}
		function stepLB( d ) { if ( lbOpen ) { renderLB( ( lbIdx + d + N ) % N, d ); } }

		lbClose.addEventListener( 'click', closeLB );
		lbPrev.addEventListener( 'click', function () { stepLB( -1 ); } );
		lbNext.addEventListener( 'click', function () { stepLB( 1 ); } );
		lb.addEventListener( 'click', function ( e ) {
			if ( ! ( e.target.closest && e.target.closest( '.ps-lb-fig,.ps-lb-text,.ps-lb-btn' ) ) ) { closeLB(); }
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( ! lbOpen ) { return; }
			if ( e.key === 'Escape' ) { e.preventDefault(); closeLB(); }
			else if ( e.key === 'ArrowRight' ) { stepLB( 1 ); }
			else if ( e.key === 'ArrowLeft' ) { stepLB( -1 ); }
			else if ( e.key === 'Tab' ) { // keep focus inside the dialog
				var f = [ lbClose, lbPrev, lbNext ], cb = lbCta.querySelector( '.ps-btn' ), i = f.indexOf( document.activeElement );
				if ( cb ) { f.splice( 1, 0, cb ); } // reading order: close, CTA, prev, next
				i = f.indexOf( document.activeElement );
				e.preventDefault();
				f[ i < 0 ? 0 : ( i + ( e.shiftKey ? -1 : 1 ) + f.length ) % f.length ].focus();
			}
		} );
		var sx = 0, sy = 0;
		lb.addEventListener( 'touchstart', function ( e ) { sx = e.touches[ 0 ].clientX; sy = e.touches[ 0 ].clientY; }, { passive: true } );
		lb.addEventListener( 'touchend', function ( e ) {
			var dx = e.changedTouches[ 0 ].clientX - sx, dy = e.changedTouches[ 0 ].clientY - sy;
			if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) * 1.5 ) { stepLB( dx < 0 ? 1 : -1 ); }
		}, { passive: true } );

		// ---- drag sideways with any pointer: mouse, touch, pen (vertical touch swipes still scroll the page via touch-action:pan-y) ----
		// Stop the browser's native image/link drag ghost so a mouse drag moves the strip instead.
		strip.addEventListener( 'dragstart', function ( e ) { e.preventDefault(); } );
		strip.addEventListener( 'pointerdown', function ( e ) {
			if ( scrollMode || lbOpen || drag ) { return; }
			if ( e.pointerType === 'mouse' && e.button !== 0 ) { return; }
			drag = { id: e.pointerId, start: e.clientX, last: e.clientX, t: e.timeStamp, vx: 0 };
			dragged = false; touching = true;
		} );
		strip.addEventListener( 'pointermove', function ( e ) {
			if ( ! drag || e.pointerId !== drag.id ) { return; }
			var dx = e.clientX - drag.last, dt = Math.max( 1, e.timeStamp - drag.t );
			if ( ! dragged && Math.abs( e.clientX - drag.start ) > 8 ) {
				dragged = true;
				strip.classList.add( 'is-dragging' );
				// keep receiving moves if the mouse leaves the strip mid-drag; only once it is a real
				// drag, since capturing on press would retarget the click away from the slide
				try { strip.setPointerCapture( e.pointerId ); } catch ( err ) {}
			}
			if ( dragged ) { x -= dx; drag.vx = 0.75 * drag.vx + 0.25 * ( -dx / dt * 1000 ); }
			drag.last = e.clientX; drag.t = e.timeStamp;
		} );
		function endDrag( e ) {
			if ( ! drag || e.pointerId !== drag.id ) { return; }
			if ( dragged ) { v = Math.max( -1800, Math.min( 1800, drag.vx ) ); }
			strip.classList.remove( 'is-dragging' );
			drag = null; touching = false; holdUntil = performance.now() + 2000;
			setTimeout( function () { dragged = false; }, 50 );
		}
		strip.addEventListener( 'pointerup', endDrag );
		strip.addEventListener( 'pointercancel', endDrag );

		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( en ) { visible = en[ 0 ].isIntersecting; }, { threshold: 0 } ).observe( strip );
		}

		function frame( t ) {
			requestAnimationFrame( frame );
			var dt = Math.min( ( t - last ) / 1000, 0.05 );
			last = t;
			if ( cOn && cursor ) {
				var f = reduce ? 1 : Math.min( 1, dt * 16 );
				cx += ( tx - cx ) * f; cy += ( ty - cy ) * f;
				cursor.style.transform = 'translate3d(' + cx.toFixed( 1 ) + 'px,' + cy.toFixed( 1 ) + 'px,0)';
			}
			if ( scrollMode || ! visible ) { return; }
			var W = set1.offsetWidth;
			v += ( ( ( hovering || touching || performance.now() < holdUntil || lbOpen || lbClosing ) ? 0 : SPEED ) - v ) * Math.min( 1, dt * 3 );
			x += v * dt;
			while ( x >= W ) { x -= W; }
			while ( x < 0 ) { x += W; }
			track.style.transform = 'translate3d(' + ( -x ).toFixed( 2 ) + 'px,0,0)';
		}
		requestAnimationFrame( frame );
	}

	function boot() { [].forEach.call( document.querySelectorAll( '.ps-strip' ), init ); }
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', boot ); } else { boot(); }
} )();
