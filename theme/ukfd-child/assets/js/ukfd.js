/* Everything Carp: mobile menu, Near me, postcode search, lazy venue map. No dependencies. */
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

	/* Postcode in the search box: look up its centre (postcodes.io) and search near it; anything else is a normal keyword search */
	var form = document.querySelector( '[data-uf-search]' );
	if ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var q = ( form.elements.s.value || '' ).trim();
			var full = /^[A-Z]{1,2}[0-9][A-Z0-9]?\s*[0-9][A-Z]{2}$/i.test( q ), outward = /^[A-Z]{1,2}[0-9][A-Z0-9]?$/i.test( q );
			if ( ! full && ! outward ) { return; }
			e.preventDefault();
			var api = 'https://api.postcodes.io/' + ( full ? 'postcodes/' : 'outcodes/' ) + encodeURIComponent( q.replace( /\s+/g, '' ) );
			fetch( api ).then( function ( r ) { return r.ok ? r.json() : null; } ).then( function ( j ) {
				if ( j && j.result && j.result.latitude ) { window.location.href = nearUrl( j.result.latitude, j.result.longitude, q.toUpperCase() ); } else { form.submit(); }
			} ).catch( function () { form.submit(); } );
		} );
	}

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
