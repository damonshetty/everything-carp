/* 1.6.38 QUIZ: one question at a time, shuffled options (answer matched by text), instant feedback + source,
   sticky progress, score + carp rank, copy score, try again. GA4 events via the consent-gated gtag queue. */
( function () {
	'use strict';
	var D = document, root = D.querySelector( '[data-uf-quiz]' ), dj = D.getElementById( 'uf-qz-data' );
	var Q = dj ? JSON.parse( dj.textContent ) : { id: ( location.pathname.match( /quizzes\/([a-z0-9-]+)/ ) || [ 0, 'hub' ] )[ 1 ], qs: [] }, C = window.UKFDQZ || {}, N = Q.qs.length;
	function ga( n, p ) { if ( typeof window.gtag === 'function' ) { window.gtag( 'event', n, Object.assign( { quiz_id: Q.id }, p || {} ) ); } }
	D.addEventListener( 'click', function ( e ) { var a = e.target.closest && e.target.closest( '[data-qz-signup]' ); if ( a ) { ga( 'quiz_signup_click', { quiz_level: Q.id, link: /register/.test( a.href ) ? 'register' : 'signin' } ); } } );
	if ( ! root || ! dj ) { return; }
	function post( d ) {
		if ( ! C.ajax ) { return Promise.resolve( {} ); }
		chain = chain.then( function () { return send( d ); } ); return chain;
	}
	function send( d ) {
		var f = new FormData(); f.append( 'action', 'ukfd_quiz' ); f.append( 'quiz', Q.id ); Object.keys( d ).forEach( function ( k ) { f.append( k, d[ k ] ); } );
		return fetch( C.ajax, { method: 'POST', body: f, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } ).catch( function () { return {}; } );
	}
	function el( t, a, txt ) { var e = D.createElement( t ); for ( var k in a || {} ) { e.setAttribute( k, a[ k ] ); } if ( txt != null ) { e.textContent = txt; } return e; }
	function shuffle( a ) { a = a.slice(); for ( var i = a.length - 1; i > 0; i-- ) { var j = Math.floor( Math.random() * ( i + 1 ) ); var t = a[ i ]; a[ i ] = a[ j ]; a[ j ] = t; } return a; }
	function rank( s ) { var p = s / N; return p >= 1 ? 'Record breaker' : p >= 0.8 ? 'Forty-pounder' : p >= 0.6 ? 'Big double' : p >= 0.4 ? 'Skimmer' : 'Tiddler'; }
	var RK = { 'Record breaker': 'Perfect! Every answer right.', 'Forty-pounder': 'A proper specimen. Nearly flawless.', 'Big double': 'Solid knowledge, room to grow.', 'Skimmer': 'A decent start. Have another cast.', 'Tiddler': 'Everyone starts somewhere. Try again!' };
	var i, score, started, order, chain = Promise.resolve();
	function start() {
		i = 0; score = 0; started = false; order = Q.qs.map( function ( q ) { return { q: q, o: shuffle( [ q.a ].concat( q.w ) ) }; } );
		root.innerHTML = '';
		var bar = el( 'div', { class: 'uf-qz-bar' } ), lab = el( 'span', { class: 'uf-qz-prog' } ), tr = el( 'span', { class: 'uf-qz-track', 'aria-hidden': 'true' } ), fill = el( 'span' );
		tr.appendChild( fill ); bar.appendChild( lab ); bar.appendChild( tr ); root.appendChild( bar );
		root._p = { lab: lab, fill: fill };
		root.appendChild( el( 'div', { class: 'uf-qz-stage' } ) );
		show();
	}
	function prog( done ) { root._p.lab.textContent = 'Question ' + Math.min( i + 1, N ) + ' of ' + N + ' · Score ' + score; root._p.fill.style.width = ( 100 * done / N ) + '%'; }
	function show() {
		var it = order[ i ], q = it.q, st = root.querySelector( '.uf-qz-stage' ); st.innerHTML = ''; prog( i );
		var fs = el( 'fieldset', { class: 'uf-qz-q' } ), lg = el( 'legend', { tabindex: '-1' }, q.q ); fs.appendChild( lg );
		var ops = el( 'div', { class: 'uf-qz-opts' } ), fb = el( 'div', { class: 'uf-qz-fb', role: 'status', 'aria-live': 'polite' } );
		it.o.forEach( function ( o, k ) {
			var b = el( 'button', { type: 'button', class: 'uf-qz-opt' } ); b.appendChild( el( 'span', { class: 'uf-qz-k', 'aria-hidden': 'true' }, 'ABCD'[ k ] ) ); b.appendChild( el( 'span', {}, o ) );
			b.addEventListener( 'click', function () { answer( it, o, b, ops, fb ); } ); ops.appendChild( b );
		} );
		fs.appendChild( ops ); fs.appendChild( fb ); st.appendChild( fs );
		if ( i > 0 ) { lg.focus( { preventScroll: true } ); }
	}
	function answer( it, o, b, ops, fb ) {
		if ( ops.dataset.done ) { return; } ops.dataset.done = '1';
		if ( ! started ) { started = true; ga( 'quiz_start', { quiz_level: Q.id } ); post( { ev: 'start' } ); }
		var ok = o === it.q.a; if ( ok ) { score++; }
		ops.querySelectorAll( 'button' ).forEach( function ( x ) {
			x.disabled = true; var t = x.lastChild.textContent;
			if ( t === it.q.a ) { x.classList.add( 'is-right' ); x.appendChild( el( 'span', { class: 'uf-sr' }, ' (correct answer)' ) ); }
		} );
		if ( ! ok ) { b.classList.add( 'is-wrong' ); b.appendChild( el( 'span', { class: 'uf-sr' }, ' (your answer)' ) ); }
		ga( 'quiz_answer', { question_id: it.q.id, correct: ok } ); post( { ev: 'answer', q: it.q.id, ok: ok ? 1 : '' } );
		fb.className = 'uf-qz-fb ' + ( ok ? 'is-right' : 'is-wrong' );
		fb.appendChild( el( 'strong', {}, ok ? 'Correct! ' : 'Not quite. The answer is: ' + it.q.a + '. ' ) );
		fb.appendChild( D.createTextNode( it.q.e + ' ' ) );
		var a = el( 'a', { href: it.q.s, rel: 'noopener', target: '_blank' }, 'Source: ' + it.q.sl ); fb.appendChild( a );
		var nx = el( 'button', { type: 'button', class: 'uf-btn green uf-qz-next' }, i + 1 < N ? 'Next question' : 'See my score' );
		nx.addEventListener( 'click', function () { i++; if ( i < N ) { show(); } else { finish(); } } );
		fb.appendChild( nx ); prog( i + 1 ); nx.focus( { preventScroll: true } ); nx.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
	}
	function finish() {
		var r = rank( score ), st = root.querySelector( '.uf-qz-stage' ); st.innerHTML = ''; root.firstChild.classList.add( 'is-done' ); root._p.lab.textContent = 'Finished · Score ' + score + ' of ' + N; root._p.fill.style.width = '100%';
		ga( 'quiz_complete', { quiz_level: Q.id, score: score, total: N } );
		var res = el( 'section', { class: 'uf-qz-res', 'aria-labelledby': 'uf-qz-rh' } ), h = el( 'h2', { id: 'uf-qz-rh', tabindex: '-1' }, 'You scored ' + score + ' out of ' + N );
		res.appendChild( h ); res.appendChild( el( 'p', { class: 'uf-qz-rank' }, 'Your carp rank: ' + r ) ); res.appendChild( el( 'p', { class: 'uf-qz-rk' }, RK[ r ] ) );
		var bst = el( 'p', { class: 'uf-qz-bst', role: 'status' } ); res.appendChild( bst );
		var share = 'I scored ' + score + '/' + N + ' on the Everything Carp ' + Q.title + ' (' + r + '). Can you beat it? ' + location.href.split( /[?#]/ )[ 0 ];
		var row = el( 'p', { class: 'uf-qz-btns' } ), cp = el( 'button', { type: 'button', class: 'uf-btn-gold' }, 'Copy my score' ), ag = el( 'button', { type: 'button', class: 'uf-btn' }, 'Try again' );
		cp.addEventListener( 'click', function () {
			ga( 'quiz_share', { quiz_level: Q.id, score: score, method: 'copy' } );
			var done = function () { cp.textContent = 'Copied! Paste it anywhere'; };
			if ( navigator.clipboard && window.isSecureContext ) { navigator.clipboard.writeText( share ).then( done, function () { prompt( 'Copy your score:', share ); } ); } else { prompt( 'Copy your score:', share ); }
		} );
		ag.addEventListener( 'click', function () { start(); root.scrollIntoView( { behavior: 'smooth' } ); } );
		row.appendChild( cp ); row.appendChild( ag ); res.appendChild( row );
		var nv = el( 'p', { class: 'uf-qz-nv' } ), va = el( 'a', { class: 'uf-btn green', href: C.venues || '/places/', 'data-qz-venue': '' }, 'Find a carp venue near you ›' ); nv.appendChild( va ); res.appendChild( nv );
		va.addEventListener( 'click', function () { ga( 'quiz_next_venue_click', { quiz_level: Q.id } ); } );
		var more = el( 'p', { class: 'uf-qz-more' } ), ma = el( 'a', { href: ( location.pathname.replace( /[^/]+\/?$/, '' ) ) }, 'All quizzes' ); more.appendChild( ma ); res.appendChild( more );
		var ts = D.getElementById( 'uf-qz-safe' ); if ( ts && ts.content ) { res.appendChild( ts.content.cloneNode( true ) ); }
		var tj = D.getElementById( 'uf-qz-join' ); if ( tj && tj.content && tj.content.childElementCount ) { res.appendChild( tj.content.cloneNode( true ) ); }
		st.appendChild( res ); h.focus( { preventScroll: true } ); res.scrollIntoView( { block: 'start', behavior: 'smooth' } );
		post( { ev: 'complete', score: score } ).then( function ( x ) {
			if ( Q.in && x && x.best != null ) { bst.textContent = x.newbest ? 'New best score saved to your account!' : 'Your best score: ' + x.best + '/' + N + ' (saved on your account).'; }
		} );
	}
	start();
}() );
