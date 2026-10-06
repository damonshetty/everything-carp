/* Everything Carp: as-you-type venue suggestions for the search boxes (ARIA 1.2 combobox + listbox).
   The index (/wp-json/ukfd/v1/search-index) is fetched on first use (1.5.31: kept in memory only; the browser's HTTP cache
   keeps the versioned file, so nothing is written to localStorage).
   Typing and pressing Enter still submits the normal search (postcodes, towns, keywords); a suggestion is only
   followed when it is picked with the arrow keys + Enter, or clicked. */
( function () {
	var C = window.UKFDS || {}, F = window.UKFDFuzzy;
	if ( ! F || ! C.url ) { return; }
	var KEY = 'ukfd-sidx', MIN = 2, P = null, loading = null;
	var POSTCODE = /^[A-Z]{1,2}[0-9][A-Z0-9]?(\s*[0-9][A-Z]{0,2})?$/i;

	function load() {
		if ( loading ) { return loading; }
		try { window.localStorage.removeItem( KEY ); } catch ( e ) { /* tidy up the copy older versions stored */ }
		loading = fetch( C.url, { credentials: 'same-origin' } ).then( function ( r ) { if ( ! r.ok ) { throw new Error( 'index ' + r.status ); } return r.json(); } ).then( function ( d ) {
			P = F.prepare( d ); return P;
		} ).catch( function () { loading = null; return null; } );
		return loading;
	}
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
	/* Bold the words of the name that match a typed word (exact or prefix only; fuzzy matches are shown plain). */
	function mark( name, q ) {
		var qt = F.tokens( q, true );
		return name.split( /(\s+)/ ).map( function ( w ) {
			var n = F.norm( w ).replace( / /g, '' );
			var hit = n && qt.some( function ( t ) { return t.length >= 2 && n.lastIndexOf( t, 0 ) === 0; } );
			return hit ? '<mark>' + esc( w ) + '</mark>' : esc( w );
		} ).join( '' );
	}

	var n = 0;
	document.querySelectorAll( 'form[data-uf-search]' ).forEach( function ( form ) {
		var input = form.querySelector( 'input[name="s"]' );
		if ( ! input ) { return; }
		n++;
		var lid = 'uf-sugg-' + n, sid = 'uf-sugg-st-' + n;
		var list = document.createElement( 'ul' );
		list.id = lid; list.className = 'uf-sugg'; list.setAttribute( 'role', 'listbox' ); list.setAttribute( 'aria-label', 'Suggested clubs and venues' ); list.hidden = true;
		var status = document.createElement( 'p' );
		status.id = sid; status.className = 'uf-sr'; status.setAttribute( 'role', 'status' ); status.setAttribute( 'aria-live', 'polite' );
		form.classList.add( 'has-sugg' );
		form.appendChild( list ); form.appendChild( status );
		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', lid );
		var hint = document.createElement( 'span' );
		hint.id = 'uf-sugg-h-' + n; hint.className = 'uf-sr'; hint.textContent = 'Suggestions appear as you type. Use the up and down arrows to choose one.';
		form.appendChild( hint );
		input.setAttribute( 'aria-describedby', ( input.getAttribute( 'aria-describedby' ) ? input.getAttribute( 'aria-describedby' ) + ' ' : '' ) + hint.id );

		var items = [], active = -1, lastQ = '', timer = 0, seq = 0;
		function setActive( i ) {
			active = i;
			items.forEach( function ( li, k ) { li.setAttribute( 'aria-selected', k === i ? 'true' : 'false' ); li.classList.toggle( 'is-active', k === i ); } );
			if ( i >= 0 && items[ i ] ) {
				input.setAttribute( 'aria-activedescendant', items[ i ].id );
				var li = items[ i ], top = li.offsetTop, bot = top + li.offsetHeight;
				if ( top < list.scrollTop ) { list.scrollTop = top; } else if ( bot > list.scrollTop + list.clientHeight ) { list.scrollTop = bot - list.clientHeight; }
			} else { input.removeAttribute( 'aria-activedescendant' ); }
		}
		function close() {
			list.hidden = true; input.setAttribute( 'aria-expanded', 'false' ); setActive( -1 );
		}
		/* The list is position:fixed under the box, so the hero's overflow:hidden cannot clip it. */
		function place() {
			if ( list.hidden ) { return; }
			var r = form.getBoundingClientRect(), vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
			list.style.left = Math.max( 8, r.left ) + 'px';
			list.style.width = Math.min( r.width, document.documentElement.clientWidth - 16 ) + 'px';
			list.style.top = ( r.bottom + 8 ) + 'px';
			list.style.maxHeight = Math.max( 150, Math.min( 440, vh - r.bottom - 16 ) ) + 'px';
		}
		var raf = 0;
		function schedule() { if ( ! raf ) { raf = window.requestAnimationFrame( function () { raf = 0; place(); } ); } }
		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', schedule );
		if ( window.visualViewport ) { window.visualViewport.addEventListener( 'resize', schedule ); }
		function open() { if ( items.length ) { list.hidden = false; input.setAttribute( 'aria-expanded', 'true' ); place(); } }
		function render( q, res, clubs ) {
			list.innerHTML = ''; items = []; active = -1; input.removeAttribute( 'aria-activedescendant' );
			var idx = P.idx;
			/* 1.5.47: matching club hubs first, tagged "Club" */
			( clubs || [] ).forEach( function ( r ) {
				var e = r.club, k = items.length, li = document.createElement( 'li' );
				li.id = lid + '-' + k; li.className = 'is-club'; li.setAttribute( 'role', 'option' ); li.setAttribute( 'aria-selected', 'false' );
				li.setAttribute( 'data-href', e[ 3 ] );
				li.innerHTML = '<span class="nm">' + mark( e[ 1 ], q ) + '</span><span class="mt">' + esc( 'Club page · ' + ( e[ 2 ] === 2 ? 'both waters' : 'all ' + e[ 2 ] + ' waters' ) + ( e[ 9 ] ? ' · ' + e[ 9 ] : '' ) ) + '<span class="ty club">Club</span></span>';
				li.addEventListener( 'mousedown', function ( ev ) { ev.preventDefault(); } );
				li.addEventListener( 'click', function () { go( k ); } );
				li.addEventListener( 'mousemove', function () { if ( active !== k ) { setActive( k ); } } );
				list.appendChild( li ); items.push( li );
			} );
			var nclub = items.length;
			res.forEach( function ( r, k0 ) {
				var k = k0 + nclub;
				var row = r.row, li = document.createElement( 'li' ), meta = [];
				if ( row[ 2 ] ) { meta.push( row[ 2 ] ); }
				if ( row[ 3 ] >= 0 && idx.c[ row[ 3 ] ] !== row[ 2 ] ) { meta.push( idx.c[ row[ 3 ] ] ); }
				var type = row[ 5 ] >= 0 ? idx.t[ row[ 5 ] ] : '';
				li.id = lid + '-' + k; li.setAttribute( 'role', 'option' ); li.setAttribute( 'aria-selected', 'false' );
				li.setAttribute( 'data-href', row[ 6 ] ? idx.b + encodeURIComponent( row[ 6 ] ) + '/' : '/?p=' + row[ 0 ] );
				li.innerHTML = '<span class="nm">' + mark( row[ 1 ], q ) + '</span><span class="mt">' + esc( meta.join( ', ' ) ) + ( type ? '<span class="ty">' + esc( type ) + '</span>' : '' ) + '</span>';
				li.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } ); /* keep focus in the box */
				li.addEventListener( 'click', function () { go( k ); } );
				li.addEventListener( 'mousemove', function () { if ( active !== k ) { setActive( k ); } } );
				list.appendChild( li ); items.push( li );
			} );
			status.textContent = ( nclub ? nclub + ( nclub === 1 ? ' club' : ' clubs' ) + ( res.length ? ' and ' : ' ' ) : '' ) + ( res.length ? res.length + ( res.length === 1 ? ' venue suggestion' : ' venue suggestions' ) + ' available.' : ( nclub ? 'suggested.' : ( q.length >= MIN ? 'No venue suggestions.' : '' ) ) );
			if ( items.length ) { open(); } else { close(); }
		}
		function go( k ) {
			var li = items[ k ]; if ( ! li ) { return; }
			close();
			/* 1.5.32 stats: the typed words ride along in the #fragment (never sent to the server, not stored); the daily counter
			   on the venue page reads them, adds 1 to that search term's daily total, and removes the fragment. */
			var q = input.value.trim().slice( 0, 80 );
			if ( li.classList.contains( 'is-club' ) ) { window.location.href = li.getAttribute( 'data-href' ); return; } /* club hub: no venue stats fragment */
			window.location.href = li.getAttribute( 'data-href' ) + ( q ? '#uf-q=' + encodeURIComponent( q ) : '' );
		}
		function update() {
			var q = input.value.trim();
			if ( q === lastQ ) { return; }
			lastQ = q;
			if ( q.length < MIN || ( POSTCODE.test( q ) && /\d/.test( q ) ) ) { items = []; list.innerHTML = ''; status.textContent = ''; close(); return; } /* postcodes: normal postcode search */
			var my = ++seq;
			load().then( function ( p ) {
				if ( ! p || my !== seq ) { return; }
				var res = F.search( p, q, 8, q.length < 4 ? 0.8 : 0.5 ), top = res.length ? res[ 0 ].score : 0;
				var clubs = F.clubSearch ? F.clubSearch( p.idx.k, q, true ) : [];
				res = res.filter( function ( r ) { return r.score >= top - 0.15; } ); /* drop weak tail matches */
				render( q, clubs.length ? res.slice( 0, 8 - clubs.length ) : res, clubs );
			} );
		}
		input.addEventListener( 'focus', function () { load(); } );
		input.addEventListener( 'input', function () { clearTimeout( timer ); timer = setTimeout( update, 60 ); } );
		input.addEventListener( 'keydown', function ( e ) {
			var k = e.key;
			if ( k === 'ArrowDown' || k === 'Down' ) {
				if ( list.hidden ) { lastQ = ''; update(); open(); if ( items.length ) { setActive( 0 ); } } else { setActive( active + 1 >= items.length ? 0 : active + 1 ); }
				e.preventDefault();
			} else if ( k === 'ArrowUp' || k === 'Up' ) {
				if ( ! list.hidden ) { setActive( active <= 0 ? items.length - 1 : active - 1 ); e.preventDefault(); }
			} else if ( k === 'Enter' ) {
				if ( ! list.hidden && active >= 0 ) { e.preventDefault(); go( active ); } else { close(); }
			} else if ( k === 'Escape' || k === 'Esc' ) {
				if ( ! list.hidden ) { e.preventDefault(); e.stopPropagation(); close(); } else if ( input.value ) { input.value = ''; lastQ = ''; }
			} else if ( k === 'Tab' ) { close(); }
		} );
		input.addEventListener( 'blur', function () { setTimeout( close, 120 ); } );
		document.addEventListener( 'click', function ( e ) { if ( ! form.contains( e.target ) ) { close(); } } );
	} );
} )();
