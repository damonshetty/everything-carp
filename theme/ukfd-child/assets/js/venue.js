/* Venue page: lazy Leaflet map (main venue pin + numbered nearby venues). */
( function () {
	var box = document.querySelector( '[data-uf-vmap]' ), dataEl = document.getElementById( 'uf-vmapdata' );
	if ( ! box || ! dataEl || ! window.UKFD ) { return; }
	var D = JSON.parse( dataEl.textContent ), C = window.UKFD, started = false;
	function js( s ) { return new Promise( function ( ok, bad ) { var t = document.createElement( 'script' ); t.src = s; t.onload = ok; t.onerror = bad; document.head.appendChild( t ); } ); }
	function css( h ) { var l = document.createElement( 'link' ); l.rel = 'stylesheet'; l.href = h; document.head.appendChild( l ); }
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
	function start() {
		if ( started ) { return; } started = true;
		var q = '?ver=' + C.ver;
		css( C.vendor + 'leaflet.css' + q );
		( window.L && L.map ? Promise.resolve() : js( C.vendor + 'leaflet.js' + q ) ).then( build ).catch( function () {
			var ph = box.querySelector( '.uf-map-ph' ); if ( ph ) { ph.textContent = 'The map could not load.'; }
		} );
	}
	function build() {
		box.innerHTML = '';
		var main = L.latLng( D.main[ 0 ], D.main[ 1 ] );
		L.Marker.mergeOptions( { keyboard: false } ); /* pins are not tab stops; the nearby list below is the keyboard route */
		var map = L.map( box, { scrollWheelZoom: false, zoomSnap: 0.25 } );
		L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>' } ).addTo( map );
		var pts = [ main ].concat( D.near.map( function ( n ) { return L.latLng( n[ 0 ], n[ 1 ] ); } ) );
		map.fitBounds( L.latLngBounds( pts ), { paddingTopLeft: [ 64, 60 ], paddingBottomRight: [ 40, 30 ], maxZoom: 14 } ); // 1.5.45 (REVIEW-1544 NICE-5): clear of the zoom buttons (top left)
		/* main venue: large green pin with a fish, drawn above the nearby pins */
		var mainIcon = L.divIcon( { className: '', html: '<div class="uf-vpin"><svg viewBox="-22 -58 44 60" aria-hidden="true"><path d="M0 0 C0 0 -19 -21 -19 -34 A19 19 0 0 1 19 -34 C19 -21 0 0 0 0Z" fill="#2f7a4a" stroke="#3a2a12" stroke-width="2.4"/><circle cx="0" cy="-34" r="13" fill="#fff" stroke="#3a2a12" stroke-width="1.4"/><path d="M-8 -34 C-4 -40 5 -40 9 -34 C5 -28 -4 -28 -8 -34Z M-8 -34 L-12 -38 L-12 -30Z" fill="#f2b632" stroke="#3a2a12" stroke-width="1.2"/></svg></div>', iconSize: [ 58, 78 ], iconAnchor: [ 29, 76 ] } );
		L.marker( main, { icon: mainIcon, zIndexOffset: 3000, keyboard: false, title: D.main[ 2 ] } ).addTo( map );
		var layer = L.layerGroup().addTo( map );
		function drawNear() {
			layer.clearLayers();
			var mp = map.latLngToLayerPoint( main );
			D.near.forEach( function ( n ) {
				var ll = L.latLng( n[ 0 ], n[ 1 ] ), p = map.latLngToLayerPoint( ll ), at = ll;
				/* too close to the main pin body (about 58 x 78 px above its point): move it sideways with a leader line */
				if ( Math.abs( p.x - mp.x ) < 42 && p.y > mp.y - 90 && p.y < mp.y + 18 ) {
					var side = p.x >= mp.x ? 1 : -1, tp = L.point( mp.x + side * ( 54 + n[ 4 ] * 4 ), Math.min( Math.max( p.y, mp.y - 60 ), mp.y + 4 ) - ( n[ 4 ] % 2 ) * 22 );
					at = map.layerPointToLatLng( tp );
					L.polyline( [ ll, at ], { color: '#3a2a12', weight: 2, interactive: false } ).addTo( layer );
					L.circleMarker( ll, { radius: 3.5, color: '#3a2a12', fillColor: '#3a2a12', fillOpacity: 1, interactive: false } ).addTo( layer );
				}
				L.marker( at, { icon: L.divIcon( { className: '', html: '<div class="uf-npin">' + n[ 4 ] + '</div>', iconSize: [ 28, 28 ], iconAnchor: [ 14, 14 ] } ), title: n[ 4 ] + '. ' + n[ 2 ], alt: n[ 4 ] + '. ' + n[ 2 ], riseOnHover: true } )
					.bindPopup( '<a href="' + esc( n[ 3 ] ) + '">' + n[ 4 ] + '. ' + esc( n[ 2 ] ) + '</a>' ).addTo( layer );
			} );
		}
		drawNear();
		map.on( 'zoomend', drawNear );
	}
	if ( 'IntersectionObserver' in window ) {
		var io = new IntersectionObserver( function ( es ) { if ( es.some( function ( e ) { return e.isIntersecting; } ) ) { io.disconnect(); start(); } }, { rootMargin: '300px' } );
		io.observe( box );
	} else { start(); }
} )();

/* On site: on phones, rows after the first 5 sit behind "More facilities" and notes clamp to 2 lines until opened (all rows show without JS and on wider screens). */
( function () {
	var btn = document.querySelector( '.uf-osfold' ), box = btn && btn.closest( '.uf-onsite' );
	if ( ! btn || ! box ) { return; }
	var less = btn.textContent, more = btn.getAttribute( 'data-more' );
	function set( open ) {
		box.classList.toggle( 'uf-osc', ! open );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		btn.textContent = open ? less : more;
	}
	btn.hidden = false;
	set( false );
	btn.addEventListener( 'click', function () {
		var open = btn.getAttribute( 'aria-expanded' ) !== 'true';
		set( open );
	} );
} )();

/* On site, desktop: a stay note clamped to 2 lines (it sits beside type tags) gets a "Show more" toggle. */
( function () {
	var mq = window.matchMedia( '(min-width: 1024px)' );
	document.querySelectorAll( '.uf-os-i .uf-ostags' ).forEach( function ( tags ) {
		var li = tags.closest( '.uf-os-i' ), sm = li && li.querySelector( '.uf-os-t small' );
		if ( ! sm ) { return; }
		var btn = null;
		var check = function () {
			if ( btn || ! mq.matches || sm.scrollHeight <= sm.clientHeight + 1 ) { return; }
			btn = document.createElement( 'button' );
			btn.type = 'button'; btn.className = 'uf-osnm'; btn.setAttribute( 'aria-expanded', 'false' );
			btn.textContent = 'Show more';
			btn.addEventListener( 'click', function () {
				var open = li.classList.toggle( 'uf-osfull' );
				btn.textContent = open ? 'Show less' : 'Show more'; btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			( li.querySelector( '.uf-os-t b' ) || sm ).insertAdjacentElement( 'afterend', btn ); // beside the heading: no extra line
		};
		check();
		( mq.addEventListener ? mq.addEventListener( 'change', check ) : mq.addListener( check ) );
	} );
} )();

/* Mobile About: phones (<= 760px) clamp only the remainder in .uf-abody (summary + first paragraph stay
   visible in .uf-about-lead). PHP omits the button when the write-up is under ~80 words or there is no
   remainder. JS still hides the button if the remainder does not overflow. Full text is in the HTML. */
( function () {
	var sec = document.querySelector( '.uf-about' ), body = sec && sec.querySelector( '.uf-abody' ), btn = sec && sec.querySelector( '.uf-amore' );
	if ( ! body || ! btn ) { return; }
	var mq = window.matchMedia( '(max-width: 760px)' ), lab = btn.innerHTML, open = false;
	function apply() {
		sec.classList.remove( 'uf-aclamp' );
		if ( ! mq.matches || open ) { btn.hidden = ! ( mq.matches && open ); return; }
		sec.classList.add( 'uf-aclamp' );
		var over = body.scrollHeight > body.clientHeight + 4;
		if ( ! over ) { sec.classList.remove( 'uf-aclamp' ); }
		btn.hidden = ! over;
	}
	btn.addEventListener( 'click', function () {
		open = ! open;
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		btn.innerHTML = open ? lab.replace( 'Read more', 'Show less' ) : lab;
		apply();
		if ( ! open ) { sec.scrollIntoView( { block: 'nearest' } ); }
	} );
	( mq.addEventListener ? mq.addEventListener( 'change', apply ) : mq.addListener( apply ) );
	apply();
} )();
