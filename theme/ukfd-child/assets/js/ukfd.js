/* Everything Carp: mobile menu, Near me, lazy venue map. No dependencies. (Postcodes: server side since 1.5.48.) */
( function () {
	var C = window.UKFD || {};

	/* 1.5.32: tidy the address bar if a suggestion's #uf-q= fragment is still there (stats off, signed in) */
	if ( /^#uf-q=/.test( location.hash ) && window.history && history.replaceState ) { window.UKFDQ = location.hash; history.replaceState( null, '', location.pathname + location.search ); } /* UKFDQ: kept in memory for the counter */

	/* Mobile menu */
	document.querySelectorAll( '.uf-burger' ).forEach( function ( b ) {
		var panel = document.getElementById( b.getAttribute( 'aria-controls' ) );
		if ( ! panel ) { return; }
		function set( open ) { b.setAttribute( 'aria-expanded', open ? 'true' : 'false' ); b.setAttribute( 'aria-label', open ? 'Close menu' : 'Open menu' ); panel.hidden = ! open; }
		b.addEventListener( 'click', function () { set( panel.hidden ); } );
		document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' && ! panel.hidden ) { set( false ); b.focus(); } } );
		document.addEventListener( 'click', function ( e ) { if ( ! panel.hidden && ! panel.contains( e.target ) && ! b.contains( e.target ) ) { set( false ); } } );
	} );

	/* 1.5.31 Privacy page: switch visitor statistics off/on in this browser (key read by mu-plugins/ukfd-iawp-privacy.php) */
	document.querySelectorAll( '[data-uf-stats-optout]' ).forEach( function ( b ) {
		var K = 'ukfd-stats-optout', out = document.getElementById( b.getAttribute( 'aria-describedby' ) );
		function off() { try { return window.localStorage.getItem( K ) === '1'; } catch ( e ) { return false; } }
		function show() {
			b.textContent = off() ? 'Turn visitor statistics back on' : 'Turn off visitor statistics in this browser';
			if ( out ) { out.textContent = off() ? 'Visitor statistics are off in this browser.' : 'Visitor statistics are on in this browser.'; }
		}
		b.hidden = false;
		b.addEventListener( 'click', function () {
			try { if ( off() ) { window.localStorage.removeItem( K ); } else { window.localStorage.setItem( K, '1' ); } } catch ( e ) { if ( out ) { out.textContent = 'Your browser is blocking site storage, so statistics cannot be switched off here. Turning on Do Not Track or Global Privacy Control also works.'; } return; }
			show();
		} );
		show();
	} );

	/* GeoDirectory search URL with coordinates (GD core reads sgeo_lat / sgeo_lon; dist = radius in miles).
	   1.5.31: rounded to 3 decimals (about 100 m) so the address bar and server logs never hold a precise location. */
	function nearUrl( lat, lon, label, keep ) {
		var p = new URLSearchParams( { geodir_search: '1', stype: 'gd_place', s: '', snear: label || '', sgeo_lat: lat.toFixed( 3 ), sgeo_lon: lon.toFixed( 3 ), dist: '25' } );
		/* keep the page's filters (species, ticket type, night, venue type) so results are sorted by distance within them */
		if ( keep ) { new URLSearchParams( keep ).forEach( function ( v, k ) { p.set( k, v ); } ); }
		return ( C.searchUrl || '/search/' ).split( '?' )[ 0 ] + '?' + p.toString();
	}
	function say( msg ) {
		var m = document.querySelector( '.uf-msg' );
		if ( m ) { m.textContent = msg; m.hidden = ! msg; }
	}

	/* Near me */
	document.querySelectorAll( '[data-uf-near]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			if ( ! navigator.geolocation ) { say( 'Your browser cannot share your location. Search by town or postcode instead.' ); return; }
			say( 'Finding your location…' );
			navigator.geolocation.getCurrentPosition( function ( pos ) {
				window.location.href = nearUrl( pos.coords.latitude, pos.coords.longitude, '', b.getAttribute( 'data-uf-keep' ) || '' );
			}, function () {
				say( 'Location not available. Search by town or postcode instead.' );
			}, { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 } );
		} );
	} );
	/* 1.5.50: a typed "… near me" search asks for the location once, straight away (the visitor asked for it); nothing else does. */
	var nauto = document.querySelector( '[data-uf-near-auto]' );
	if ( nauto && ! /[?&]sgeo_lat=-?\d/.test( location.search ) ) { nauto.click(); }

	/* 1.5.48 SEARCH-UPGRADE: a postcode typed in the search box is no longer looked up from the browser (postcodes.io);
	   the form submits as normal and the server places it with its own postcode table (inc/search-plus.php), so the
	   postcode and the visitor's IP address go to no outside service. */

	/* Venue map: Leaflet + markercluster loaded only when the map is near the viewport */
	var box = document.querySelector( '[data-uf-map]' );
	if ( ! box ) { return; }
	function css( h ) { var l = document.createElement( 'link' ); l.rel = 'stylesheet'; l.href = h; document.head.appendChild( l ); }
	function js( s ) { return new Promise( function ( ok, bad ) { var t = document.createElement( 'script' ); t.src = s; t.onload = ok; t.onerror = bad; document.head.appendChild( t ); } ); }
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
	var started = false;
	function start() {
		if ( started ) { return; } started = true;
		var v = C.vendor, q = '?ver=' + C.ver;
		css( v + 'leaflet.css' + q ); css( v + 'MarkerCluster.css' + q );
		var pts = fetch( C.pointsUrl ).then( function ( r ) { return r.json(); } );
		js( v + 'leaflet.js' + q ).then( function () { return js( v + 'leaflet.markercluster.js' + q ); } ).then( function () { return pts; } ).then( function ( data ) {
			box.innerHTML = '';
			L.Marker.mergeOptions( { keyboard: false } ); /* pins and clusters are not tab stops; the venue list is the keyboard route */
			var map = L.map( box, { scrollWheelZoom: false, zoomSnap: 0.25 } );
			L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>' } ).addTo( map );
			var group = L.markerClusterGroup( { showCoverageOnHover: false, maxClusterRadius: 60, iconCreateFunction: function ( c ) {
				var n = c.getChildCount(), col = n < 40 ? '#f2b632' : ( n < 100 ? '#ff9a6b' : '#ff6b4a' ), s = n < 40 ? 34 : ( n < 100 ? 42 : 50 );
				return L.divIcon( { html: '<div class="uf-clu" style="width:' + s + 'px;height:' + s + 'px;background:' + col + '">' + n + '</div>', className: '', iconSize: [ s, s ] } );
			} } );
			var dot = L.divIcon( { html: '<div class="uf-dot"></div>', className: '', iconSize: [ 14, 14 ] } );
			data.forEach( function ( p ) {
				group.addLayer( L.marker( [ p[ 0 ], p[ 1 ] ], { icon: dot, title: p[ 2 ], alt: p[ 2 ] } ).bindPopup( '<a href="' + esc( p[ 3 ] ) + '">' + esc( p[ 2 ] ) + '</a>' + ( p[ 4 ] ? '<br>' + esc( p[ 4 ] ) : '' ) ) );
			} );
			map.addLayer( group );
			map.fitBounds( group.getBounds(), { padding: [ 16, 16 ] } );
		} ).catch( function () {
			box.querySelector( '.uf-map-ph' ) && ( box.querySelector( '.uf-map-ph' ).firstChild.textContent = 'The map could not load. ' );
		} );
	}
	if ( 'IntersectionObserver' in window ) {
		var io = new IntersectionObserver( function ( en ) { if ( en.some( function ( x ) { return x.isIntersecting; } ) ) { io.disconnect(); start(); } }, { rootMargin: '400px' } );
		io.observe( box );
	} else { start(); }
} )();

/* Account page: ask once more before deleting an account */
( function () {
	document.querySelectorAll( 'form[data-uf-confirm]' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) { if ( ! window.confirm( f.getAttribute( 'data-uf-confirm' ) ) ) { e.preventDefault(); } } );
	} );
} )();

/* Desktop only: cursor in the homepage hero search box (same rules as /places/; listings.js handles /places/). */
( function () {
	var i = document.querySelector( '.uf-hc #uf-s[data-uf-af]' ), a = document.activeElement;
	if ( ! i || i.value || location.search || innerWidth < 900 || ! matchMedia( '(hover: hover) and (pointer: fine)' ).matches || ( a && a !== document.body && a !== document.documentElement ) ) { return; }
	i.focus( { preventScroll: true } );
} )();

/* 1.5.51 VENUE-FEATURES: Save (heart) and Compare lists, kept ONLY in this browser (localStorage "ukfd-saved" /
   "ukfd-compare": venue IDs, no cookie, no account, nothing sent anywhere). Share (native Share… button where supported, plus WhatsApp /
   email / copy links). Directions open Apple Maps on Apple devices. */
( function () {
	var C = window.UKFD || {}, KS = 'ukfd-saved', KC = 'ukfd-compare', MAXC = 3, D = document;
	function get( k ) { try { var v = JSON.parse( localStorage.getItem( k ) || '[]' ); return Array.isArray( v ) ? v.map( Number ).filter( function ( x ) { return x > 0; } ) : []; } catch ( e ) { return []; } }
	function put( k, a ) { try { if ( a.length ) { localStorage.setItem( k, JSON.stringify( a ) ); } else { localStorage.removeItem( k ); } return true; } catch ( e ) { return false; } }
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
	var live, tt;
	function toast( t ) {
		var el = D.getElementById( 'uf-toast' );
		if ( ! el ) { el = D.createElement( 'div' ); el.id = 'uf-toast'; el.className = 'uf-toast'; el.setAttribute( 'role', 'status' ); D.body.appendChild( el ); }
		el.textContent = t; el.classList.add( 'on' );
		clearTimeout( tt ); tt = setTimeout( function () { el.classList.remove( 'on' ); }, 3200 );
	}
	var ok = null; /* can this browser keep the lists? tested only when the visitor first presses a button (nothing is written on page load) */
	function store() { if ( ok === null ) { ok = put( 'ukfd-t', [ 1 ] ) && put( 'ukfd-t', [] ); } return ok; }
	function cmpUrl( ids ) {
		var u = ( C.compare || '/compare/' ) + ( ids.length ? '?v=' + ids.join( ',' ) : '' );
		var m = /[?&]sgeo_lat=(-?\d+\.?\d*)&?.*?sgeo_lon=(-?\d+\.?\d*)/.exec( location.search ) || /[?&]from=(-?\d+\.\d+),(-?\d+\.\d+)/.exec( location.search );
		return ids.length && m ? u + '&from=' + ( +m[ 1 ] ).toFixed( 3 ) + ',' + ( +m[ 2 ] ).toFixed( 3 ) : u; /* distance on the compare page when the visitor searched near a place */
	}
	var onCompare = !! D.querySelector( '.uf-tool.is-compare' );
	function bar( c ) {
		var b = D.getElementById( 'uf-cbar' );
		if ( ! c.length || onCompare ) { if ( b ) { b.hidden = true; } D.body.classList.remove( 'uf-hascbar' ); return; }
		if ( ! b ) {
			b = D.createElement( 'div' ); b.id = 'uf-cbar'; b.className = 'uf-cbar'; b.setAttribute( 'role', 'region' ); b.setAttribute( 'aria-label', 'Compare venues' );
			b.innerHTML = '<a class="uf-cbar-go"></a><span class="uf-cbar-h"></span><button type="button" class="uf-cbar-x" data-uf-cmp-clear>Clear<span class="uf-sr"> comparison</span></button>';
			D.body.appendChild( b );
		}
		b.hidden = false; D.body.classList.add( 'uf-hascbar' );
		var a = b.querySelector( '.uf-cbar-go' );
		a.href = cmpUrl( c ); a.textContent = 'Compare (' + c.length + ')';
		b.querySelector( '.uf-cbar-h' ).textContent = c.length < MAXC ? 'Tick up to ' + MAXC : 'Up to ' + MAXC + ' chosen';
	}
	/* 1.6.37 SAVE: account saves (GeoDirectory favourites) for signed-in visitors; pages stay cacheable */
	var SV = window.UKFDSV || {}, AC = { in: false };
	function svAjax( d ) {
		var f = new FormData(); Object.keys( d ).forEach( function ( k ) { f.append( k, d[ k ] ); } );
		return fetch( SV.ajax, { method: 'POST', body: f, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}
	function svPost( ids, on ) {
		return svAjax( { action: 'ukfd_sv_set', n: AC.n, ids: ids.join( ',' ), on: on ? 1 : '' } ).then( function ( x ) { if ( x && x.ids ) { svUse( x.ids ); } } ).catch( function () { toast( 'That didn’t save to your account. Please try again.' ); } );
	}
	function svUse( ids ) { var l = get( KS ).filter( function ( x ) { return ids.indexOf( x ) > -1; } ); ids.forEach( function ( x ) { if ( l.indexOf( x ) < 0 ) { l.push( x ); } } ); put( KS, l ); sync(); }
	var pop, popB;
	function svClose() { if ( pop ) { pop.remove(); pop = null; } }
	function svPrompt( b, id, nm ) {
		svClose();
		var back = encodeURIComponent( location.href.split( '#' )[ 0 ] ), j = SV.in.indexOf( '?' ) > -1 ? '&' : '?';
		pop = D.createElement( 'div' ); pop.className = 'uf-svpop'; pop.setAttribute( 'role', 'dialog' ); pop.setAttribute( 'aria-labelledby', 'uf-svpop-h' );
		pop.innerHTML = '<button type="button" class="uf-svpop-x" aria-label="Close">×</button><p class="uf-svpop-h" id="uf-svpop-h">Create a free account to save lakes</p>'
			+ '<p class="uf-svpop-t">Your saved lakes stay on your account, on your phone and computer.</p>'
			+ '<p class="uf-svpop-b"><a class="uf-btn green" href="' + esc( SV.reg + ( SV.reg.indexOf( '?' ) > -1 ? '&' : '?' ) + 'redirect_to=' + back ) + '">Create free account</a><a class="uf-btn" href="' + esc( SV.in + j + 'redirect_to=' + back ) + '">Sign in</a></p>'
			+ '<p class="uf-svpop-age">Accounts are for adults (18+).</p>'
			+ '<button type="button" class="uf-svpop-l" data-uf-save="' + id + '" data-uf-local data-name="' + esc( nm ) + '">Or save on this device only</button>';
		D.body.appendChild( pop ); popB = b;
		if ( window.innerWidth > 760 ) { /* computers: under the button; phones: a sheet at the bottom of the screen (CSS) */
			var r = b.getBoundingClientRect(), w = pop.offsetWidth;
			pop.style.top = ( r.bottom + window.scrollY + 8 ) + 'px';
			pop.style.left = Math.max( 16, Math.min( r.left + window.scrollX, D.documentElement.clientWidth - w - 16 ) ) + 'px';
		}
		pop.querySelector( '.uf-svpop-x' ).addEventListener( 'click', function () { svClose(); b.focus(); } );
		pop.querySelector( 'a' ).focus( { preventScroll: true } );
	}
	D.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' && pop ) { svClose(); if ( popB ) { popB.focus(); } } } );
	D.addEventListener( 'click', function ( e ) { if ( pop && ! pop.contains( e.target ) && ! ( e.target.closest && e.target.closest( '[data-uf-save]' ) ) ) { svClose(); } } );
	function sync() {
		var s = get( KS ), c = get( KC );
		D.querySelectorAll( '[data-uf-save]' ).forEach( function ( b ) {
			var on = s.indexOf( +b.getAttribute( 'data-uf-save' ) ) > -1, l = b.querySelector( '.uf-tl' );
			if ( b.getAttribute( 'aria-pressed' ) !== String( on ) ) { b.setAttribute( 'aria-pressed', String( on ) ); }
			if ( l ) { l.textContent = on ? 'Saved' : 'Save'; }
		} );
		D.querySelectorAll( '[data-uf-cmp]' ).forEach( function ( b ) {
			var on = c.indexOf( +b.getAttribute( 'data-uf-cmp' ) ) > -1;
			if ( b.getAttribute( 'aria-pressed' ) !== String( on ) ) { b.setAttribute( 'aria-pressed', String( on ) ); }
		} );
		D.querySelectorAll( '[data-uf-savedn]' ).forEach( function ( n ) { n.textContent = s.length > 99 ? '99+' : String( s.length ); n.hidden = ! s.length; } );
		D.querySelectorAll( '[data-uf-savedlink] .uf-sr' ).forEach( function ( n ) { n.textContent = 'My saved lakes' + ( s.length ? ' (' + s.length + ' saved)' : '' ); } );
		bar( c );
	}
	D.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target.closest( '[data-uf-save],[data-uf-cmp],[data-uf-cmp-rm],[data-uf-cmp-clear],[data-uf-copy]' ) : null;
		if ( ! t ) { return; }
		if ( t.hasAttribute( 'data-uf-copy' ) ) { copy( t ); return; }
		if ( ! store() && ! t.hasAttribute( 'data-uf-cmp-rm' ) ) { toast( 'Your browser is blocking site storage, so this can’t be kept. Private browsing can do this.' ); return; }
		var id, a, i, nm = t.getAttribute( 'data-name' ) || 'Venue';
		if ( t.hasAttribute( 'data-uf-save' ) ) {
			id = +t.getAttribute( 'data-uf-save' ); a = get( KS ); i = a.indexOf( id );
			/* 1.6.37 SAVE: signed out, a new save opens the "free account" prompt (device-only save is still offered) */
			if ( i < 0 && ! AC.in && SV.reg && ! t.hasAttribute( 'data-uf-local' ) ) { svPrompt( t, id, nm ); return; }
			svClose();
			if ( AC.in ) { svPost( [ id ], i < 0 ); }
			if ( i > -1 ) { a.splice( i, 1 ); toast( 'Removed from your saved lakes' ); } else { a.unshift( id ); toast( AC.in ? 'Saved to your account. Find it under the heart at the top.' : 'Saved on this device. Find it under the heart at the top.' ); }
			put( KS, a.slice( 0, 500 ) ); sync();
			if ( D.querySelector( '[data-uf-saved]' ) && i > -1 ) { var li = t.closest( 'li' ); if ( li ) { var nx = li.nextElementSibling || li.previousElementSibling; li.remove(); var f = nx && nx.querySelector( '[data-uf-save]' ); ( f || D.querySelector( 'h1' ) ).focus && ( f || D.querySelector( 'h1' ) ).focus(); } savedEmpty(); }
		} else if ( t.hasAttribute( 'data-uf-cmp' ) ) {
			id = +t.getAttribute( 'data-uf-cmp' ); a = get( KC ); i = a.indexOf( id );
			if ( i > -1 ) { a.splice( i, 1 ); toast( 'Removed from compare' ); }
			else if ( a.length >= MAXC ) { toast( 'You can compare up to ' + MAXC + ' venues. Untick one first.' ); return; }
			else { a.push( id ); toast( a.length > 1 ? 'Added. Compare (' + a.length + ') is at the bottom of the screen.' : 'Added to compare. Tick one or two more.' ); }
			put( KC, a ); sync();
		} else if ( t.hasAttribute( 'data-uf-cmp-rm' ) ) {
			id = +t.getAttribute( 'data-uf-cmp-rm' ); a = get( KC ).filter( function ( x ) { return x !== id; } ); put( KC, a );
			var shown = ( new URLSearchParams( location.search ).get( 'v' ) || '' ).split( ',' ).map( Number ).filter( function ( x ) { return x > 0 && x !== id; } );
			location.href = cmpUrl( shown );
		} else if ( t.hasAttribute( 'data-uf-cmp-clear' ) ) {
			put( KC, [] ); sync(); toast( 'Comparison cleared' );
			if ( onCompare ) { location.href = C.compare || '/compare/'; }
		}
	} );
	window.addEventListener( 'storage', function ( e ) { if ( e.key === KS || e.key === KC ) { sync(); } } );
	window.addEventListener( 'pageshow', function ( e ) { if ( e.persisted ) { sync(); } } );

	/* Compare page: no ?v= yet, so show the venues ticked in this browser */
	if ( D.querySelector( '[data-uf-compare-empty]' ) && get( KC ).length ) { location.replace( cmpUrl( get( KC ) ) ); }

	/* Saved page: names and places from the venue search list (the same cached file the search box uses) */
	var sv = D.querySelector( '[data-uf-saved]' );
	function savedEmpty() {
		if ( ! sv || sv.querySelector( 'li' ) ) { return; }
		sv.querySelector( '.uf-savedmsg' ).innerHTML = ok !== false ? 'You haven’t saved any lakes yet. Tap <b>Save</b> (the heart) on a venue page or in search results and it will appear here.' : 'Your browser is blocking site storage (private browsing can do this), so lakes can’t be saved here.';
	}
	function renderSaved() {
		if ( ! sv ) { return; }
		var ids = get( KS ), msg = sv.querySelector( '.uf-savedmsg' );
		if ( ! ids.length ) { savedEmpty(); }
		else {
			var url = ( window.UKFDS && window.UKFDS.url ) || '';
			( url ? fetch( url ).then( function ( r ) { return r.json(); } ) : Promise.reject() ).then( function ( x ) {
				var by = {}, h = '';
				x.r.forEach( function ( r ) { by[ r[ 0 ] ] = r; } );
				var keep = ids.filter( function ( id ) { return by[ id ]; } );
				keep.forEach( function ( id ) {
					var r = by[ id ], place = [ r[ 2 ], x.c[ r[ 3 ] ] ].filter( Boolean ).join( ', ' ), ty = x.t[ r[ 5 ] ] || '';
					h += '<li class="uf-svc"><div class="uf-svt"><a class="uf-svn" href="' + esc( x.b + r[ 6 ] + '/' ) + '">' + esc( r[ 1 ] ) + '</a><span class="uf-svl">' + esc( place ) + ( ty ? ' · ' + esc( ty ) : '' ) + '</span></div>'
						+ '<span class="uf-ctools"><button type="button" class="uf-tbtn uf-save" data-uf-save="' + id + '" data-name="' + esc( r[ 1 ] ) + '" aria-pressed="true">' + heart + '<span class="uf-tl">Saved</span><span class="uf-sr"> ' + esc( r[ 1 ] ) + ' (press to remove)</span></button>'
						+ '<button type="button" class="uf-tbtn uf-cmp" data-uf-cmp="' + id + '" data-name="' + esc( r[ 1 ] ) + '" aria-pressed="false">' + cmpi + '<span class="uf-tl">Compare</span><span class="uf-sr"> ' + esc( r[ 1 ] ) + '</span></button></span></li>';
				} );
				if ( keep.length !== ids.length ) { put( KS, keep ); } /* venues no longer listed drop out */
				sv.querySelector( '.uf-savedl' ).innerHTML = h;
				msg.textContent = keep.length ? keep.length + ' saved lake' + ( keep.length === 1 ? '' : 's' ) + ', newest first.' : '';
				sync(); savedEmpty();
			} ).catch( function () { msg.textContent = 'Your saved lakes could not load. Please refresh the page.'; } );
		}
	}
	/* 1.6.37: signed in (WordPress's own body class; such pages are never cached) - load the account list, add any device-only saves to it */
	if ( SV.ajax && D.body.classList.contains( 'logged-in' ) ) {
		svAjax( { action: 'ukfd_sv_state' } ).then( function ( x ) {
			if ( ! x || ! x.in ) { renderSaved(); return; }
			AC = x; var add = get( KS ).filter( function ( v ) { return x.ids.indexOf( v ) < 0; } );
			svUse( x.ids );
			( add.length ? svPost( add, true ) : Promise.resolve() ).then( renderSaved );
		} ).catch( renderSaved );
	} else { renderSaved(); }
	var hb = D.querySelector( '.uf-svd svg' ), heart = hb ? hb.outerHTML : '', cb = D.querySelector( '.uf-cmp svg' ), cmpi = cb ? cb.outerHTML : '';
	if ( ! cmpi && sv ) { cmpi = '<svg aria-hidden="true" focusable="false" class="fi" viewBox="0 0 48 48" fill="none" stroke="#3a2a12" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"><rect class="cf" x="5" y="9" width="16" height="30" rx="4" fill="#fff"/><rect class="cf" x="27" y="9" width="16" height="30" rx="4" fill="#fff"/><path class="ck" d="M9 24 l4 4 l6 -8" stroke-width="3"/><path d="M31 18 H39 M31 24 H39 M31 30 H36"/></svg>'; }

	/* Share: the phone's own share sheet; on computers the WhatsApp / email / copy links in the box */
	function copy( b ) {
		var u = b.getAttribute( 'data-uf-copy' ), m = b.closest( '.uf-sharepop' ), out = m && m.querySelector( '.uf-sharemsg' );
		function done( okc ) { if ( out ) { out.textContent = okc ? 'Link copied.' : 'Press and hold to copy: ' + u; } }
		if ( navigator.clipboard && window.isSecureContext ) { navigator.clipboard.writeText( u ).then( function () { done( true ); }, function () { done( fallback( u ) ); } ); } else { done( fallback( u ) ); }
	}
	function fallback( u ) {
		var t = D.createElement( 'textarea' ); t.value = u; t.setAttribute( 'readonly', '' ); t.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
		D.body.appendChild( t ); t.select(); var r = false; try { r = D.execCommand( 'copy' ); } catch ( e ) {} t.remove(); return r;
	}
	/* 1.6.2: native "Share…" button (Web Share API), shown only when the browser supports it; WhatsApp / Email / Copy link stay as they are */
	var canShare = typeof navigator.share === 'function';
	D.querySelectorAll( '[data-uf-share]' ).forEach( function ( d ) {
		var s = d.querySelector( 'summary' ), nb = d.querySelector( '[data-uf-native]' );
		s.setAttribute( 'aria-haspopup', 'true' );
		if ( nb && canShare ) {
			nb.parentNode.hidden = false;
			nb.addEventListener( 'click', function () {
				var out = d.querySelector( '.uf-sharemsg' );
				navigator.share( { title: d.getAttribute( 'data-title' ), url: d.getAttribute( 'data-url' ) } ).then( function () { d.open = false; } ).catch( function ( er ) { if ( er && er.name !== 'AbortError' && out ) { out.textContent = 'Sharing did not work here. Try WhatsApp, Email or Copy link.'; } } );
			} );
		}
		d.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' && d.open ) { d.open = false; s.focus(); } } );
	} );
	D.addEventListener( 'click', function ( e ) { D.querySelectorAll( '[data-uf-share][open]' ).forEach( function ( d ) { if ( ! d.contains( e.target ) ) { d.open = false; } } ); } );

	/* Directions: Apple Maps on iPhone, iPad and Mac (the server link is Google Maps with the pin's lat,lng) */
	if ( /iPhone|iPad|iPod|Macintosh/.test( navigator.userAgent ) ) {
		D.querySelectorAll( 'a[href^="https://www.google.com/maps/dir/"]' ).forEach( function ( a ) {
			var d = new URL( a.href ).searchParams.get( 'destination' );
			if ( ! d || ! /^-?\d+\.?\d*,-?\d+\.?\d*$/.test( d ) ) { return; }
			a.href = 'https://maps.apple.com/?daddr=' + d + '&dirflg=d';
			var sr = a.querySelector( '.uf-sr' ); if ( sr ) { sr.textContent = sr.textContent.replace( 'Google Maps', 'Apple Maps' ); }
		} );
	}
	sync();
} )();

/* 1.5.90: main menu drop-down (Magazine). Opens on hover/focus via CSS; click toggles for touch and keyboard, Esc closes. */
(function(){document.querySelectorAll('.ec-tabs .ec-dd>button').forEach(function(b){var li=b.parentNode;b.addEventListener('click',function(){var o=!li.classList.contains('is-open');li.classList.toggle('is-open',o);b.setAttribute('aria-expanded',o?'true':'false')});li.addEventListener('keydown',function(e){if(e.key==='Escape'){li.classList.remove('is-open');b.setAttribute('aria-expanded','false');b.focus()}});document.addEventListener('click',function(e){if(!li.contains(e.target)){li.classList.remove('is-open');b.setAttribute('aria-expanded','false')}})})})();

/* 1.6.58: when the cookie box is reopened from the footer "Cookie settings" link, say the visitor's current choice
   above Accept and Decline. Runs after the consent script's own click handler (mu-plugins/ukfd-iawp-privacy.php),
   which fills .ukfd-cc-st only when a choice exists, so nothing shows on a first visit. */
(function () {
	document.querySelectorAll('[data-ukfd-cc-open]').forEach(function (l) {
		l.addEventListener('click', function () {
			var st = document.querySelector('#ukfd-cc .ukfd-cc-st');
			if (!st || st.hidden) { return; }
			var on = / are on\./.test(st.textContent), off = / are off\./.test(st.textContent);
			if (on) { st.textContent = 'You currently allow analytics cookies (visitor stats and Google Analytics). Press Decline to turn them off.'; }
			else if (off) { st.textContent = 'You currently decline analytics cookies (visitor stats and Google Analytics). Press Accept to turn them on.'; }
		});
	});
})();
