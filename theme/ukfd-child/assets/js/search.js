/* Everything Carp: as-you-type venue suggestions for the search boxes (ARIA 1.2 combobox + listbox).
   The index (/wp-json/ukfd/v1/search-index) is fetched on first use (1.5.31: kept in memory only; the browser's HTTP cache
   keeps the versioned file, so nothing is written to localStorage).
   Typing and pressing Enter still submits the normal search (postcodes, towns, keywords); a suggestion is only
   followed when it is picked with the arrow keys + Enter, or clicked. */
( function () {
	var C = window.UKFDS || {}, F = window.UKFDFuzzy;
	if ( ! F || ! C.url ) { return; }
	var KEY = 'ukfd-sidx', MIN = 2, P = null, loading = null;
	var POSTCODE = /^[A-Z]{1,2}[0-9][A-Z0-9]?(\s+[0-9][A-Z]{0,2}|[0-9][A-Z]{2})?$/i; /* full, partial ("OX29 7") or outward; same shapes as ukfd_pc_parse() */

	function load() {
		if ( loading ) { return loading; }
		try { window.localStorage.removeItem( KEY ); } catch ( e ) { /* tidy up the copy older versions stored */ }
		loading = fetch( C.url, { credentials: 'same-origin' } ).then( function ( r ) { if ( ! r.ok ) { throw new Error( 'index ' + r.status ); } return r.json(); } ).then( function ( d ) {
			P = F.prepare( d ); return P;
		} ).catch( function () { loading = null; return null; } );
		return loading;
	}
	/* 1.5.50: query intent for the suggestion row ("Carp venues near Newton-le-Willows"). The server does the real work
	   (ukfd_sp_intent() in inc/search-plus.php); this is the same word table, cut down to what the row needs to say. */
	var IW = ( function () {
		var t = {}, add = function ( k, v, l, words ) { words.split( ',' ).forEach( function ( w ) { t[ w ] = [ k, v, l ]; } ); };
		add( 'fill', '', '', 'fishing,fish,fishery,fisheries,lakes,lake,venues,venue,places,place,spots,spot,best,good,top,uk,united kingdom,britain,great britain,english,where,where to fish,to,for,with,in,near,around,at,a,an,the,and,of,angling,on,some,any,or,kids,kid,children,child,family,families,junior,juniors,bivvy,bivvies,silvers,silver,predator,predators,pole,pole fishing,float,float fishing,lure,lures,lure fishing,barbless,bbq,bbqs,barbecue,barbecues,free,free fishing' );
		add( 'nm', '', '', 'near me,nearby,near by,close to me,close by,around me,local' );
		'carp,tench,bream,roach,perch,pike,rudd,chub,barbel,crucian,catfish,zander,trout,grayling'.split( ',' ).forEach( function ( sp ) { add( 'sp', sp, sp.charAt( 0 ).toUpperCase() + sp.slice( 1 ), sp ); } );
		add( 'sp', 'crucian', 'Crucian', 'crucians,crucian carp' ); add( 'sp', 'catfish', 'Catfish', 'cats,cat,cat fish,wels' );
		add( 'spc', 'carp', 'Carp', 'specimen,specimens,specimen carp,big carp,20lb,30lb,40lb,20lb carp,30lb carp,40lb carp' );
		add( 'q', 'spec', 'with specimen fish', 'big,specimen waters' ); add( 'q', 'book', 'you can book online', 'book online,online booking,book,booking online' );
		add( 'q', 'river', 'on rivers', 'river,rivers' ); add( 'q', 'canal', 'on canals', 'canal,canals' ); add( 'q', 'res', 'on reservoirs', 'reservoir,reservoirs' ); add( 'q', 'pond', 'on ponds', 'pond,ponds' );
		add( 'ty', 'club', 'Club waters', 'club,clubs,club water,club waters,syndicate,syndicates,membership,memberships,season ticket,season tickets,season permit' );
		add( 'ty', 'commercial', 'Coarse fisheries', 'coarse,commercial,commercials' );
		add( 'ty', 'trout', 'Trout fisheries', 'game,fly,fly fishing,game fishing' );
		add( 'q', 'day', 'with day tickets', 'day ticket,day tickets,dayticket,daytickets,day permit' );
		add( 'q', 'walk', 'with walk-up tickets', 'walk up,walkup,walk on,no booking,no need to book,turn up' );
		add( 'q', 'mem', 'members only', 'members,members only,member' );
		add( 'q', 'night', 'with night fishing', 'night,nights,overnight,overnighter,24 hour,24 hours,24hr,24h,night fishing' );
		add( 'q', 'match', 'with matches', 'match,matches,competition,competitions,comp,comps' );
		add( 'q', 'stay', 'with places to stay', 'stay,stays,stay over,staying,places to stay,place to stay,somewhere to stay,where to stay,overnight stay,overnight stays,accommodation,accommodations,accomodation,accomodations,acommodation,acommodations,accommadation,accomadation,accomidation,acomodation,accommodaton,accomodaton,accommodation on site,on site accommodation,onsite accommodation,holiday,holidays,holliday,hollidays,holiday park,holiday parks,holiday let,holiday lets,holiday home,holiday homes,fishing holiday,fishing holidays,break,breaks,short break,short breaks,fishing break,fishing breaks,weekend break,weekend breaks,weekend away,getaway,getaways,hostel,hostels,b and b,bed and breakfast,glamping,chalet,chalets' );
		add( 'q', 'le10', '£10 or less', 'cheap,cheapest,budget,under 10,under 10 pounds,10 or less,less than 10,10 or under' );
		add( 'q', 'wc', 'with toilets', 'toilets,toilet,loo,loos,wc' );
		add( 'q', 'cafe', 'with a café', 'cafe,cafes,food,restaurant,refreshments,breakfast' );
		add( 'q', 'shop', 'with a tackle shop', 'tackle shop,tackle shops,tackle,shop' );
		add( 'q', 'bait', 'with bait on site', 'bait,bait shop,bait on site' );
		add( 'q', 'hire', 'with tackle hire', 'tackle hire,rod hire,hire,beginners,beginner' );
		add( 'q', 'park', 'with parking', 'parking,car park' );
		add( 'q', 'dis', 'with disabled access', 'disabled,disabled access,wheelchair,wheelchair access,accessible' );
		add( 'q', 'shw', 'with showers', 'showers,shower' );
		add( 'q', 'dog', 'dogs allowed', 'dogs,dog,dog friendly,dogs allowed' );
		add( 'q', 'camp', 'with camping', 'camping,camp,tent,tents,bivvy camping' );
		add( 'q', 'car', 'with caravans', 'caravan,caravans,campervan,campervans,motorhome,motorhomes' );
		add( 'q', 'hook', 'with electric hook-ups', 'hook up,hook ups,hookup,hookups,electric,electric hook up,electric hook ups' );
		add( 'q', 'lodge', 'with lodges', 'lodge,lodges,cabin,cabins' );
		add( 'q', 'cott', 'with cottages', 'cottage,cottages' );
		add( 'q', 'tub', 'with a hot tub', 'hot tub,hot tubs,hottub,hottubs,host tub,host tubs,jacuzzi,jacuzzis,spa bath,spa baths' ); /* 1.5.77 (?acc=hottub) */
		if ( C.lx ) { add( 'q', 'lx', 'with lake exclusive bookings', 'lake exclusive,lake exclusives,exclusive lake,exclusive lakes,exclusive,exclusives,exclusive hire,exclusive lake hire,exclusive use,exclusive booking,exclusive bookings,whole lake,whole lake hire,whole lake hires,whole lake booking,lake hire,sole use,hire whole lake,hire the whole lake,hire a whole lake,book whole lake,book the whole lake,book a whole lake,rent whole lake,rent the whole lake,rent a whole lake' ); } /* 1.6.13 LX-SEARCH (?lx=yes), same list as ukfd_lx_phrases() */
		/* 1.5.72: species / venue types hidden on the Filters settings page are not suggested as filters (UKFDS.hide). */
		var H = C.hide || {}, hs = H.sp || [], ht = H.ty || [], ha = H.acc || [];
		Object.keys( t ).forEach( function ( w ) {
			if ( ( t[ w ][ 0 ] === 'sp' && hs.indexOf( t[ w ][ 1 ] ) > -1 ) || ( t[ w ][ 0 ] === 'ty' && ht.indexOf( t[ w ][ 1 ] ) > -1 ) || ( t[ w ][ 0 ] === 'q' && t[ w ][ 1 ] === 'tub' && ha.indexOf( 'hottub' ) > -1 ) ) { delete t[ w ]; }
		} );
		return t;
	} )();
	var SYN = { 'game': 1, 'game fishing': 1, 'fly fishing': 1, 'trout': 1 };
	function intent( p, q ) {
		var n = F.norm( q ), tk = n ? n.split( ' ' ) : [];
		if ( ! tk.length || tk.length > 10 || SYN[ n ] || POSTCODE.test( q.trim() ) ) { return null; }
		if ( ! p.areaNames ) { /* 1.5.55: normalised name => [label, near (town / place), ambiguous]; country, county, town, place */
			p.areaNames = {}; var by = {};
			( F.areaList ? F.areaList( p ) : [] ).forEach( function ( a ) { var k = F.norm( a[ 0 ] ); ( by[ k ] = by[ k ] || [] ).push( a ); } );
			Object.keys( by ).forEach( function ( k ) {
				var rows = by[ k ].slice().sort( function ( x, y ) { return ( F.areaRank( x ) - F.areaRank( y ) ) || ( y[ 3 ] - x[ 3 ] ); } ), b = rows[ 0 ], nat = {};
				rows.forEach( function ( a ) { nat[ a[ 5 ] ] = 1; } );
				var amb = Object.keys( nat ).length > 1 && ! rows.some( function ( a ) { return a[ 4 ] === 0 || a[ 4 ] === 2; } ); /* "Bangor": Wales and NI */
				p.areaNames[ k ] = [ b[ 8 ] || b[ 0 ], b[ 4 ] === 1 || b[ 4 ] === 3, amb ];
			} );
		}
		var place = null, nm = false, sp = '', ty = '', quals = [], seen = {}, kw = [], nf = 0, nint = 0, amb = false;
		for ( var i = 0; i < tk.length; ) {
			if ( ! place && /^[a-z]{1,2}\d[a-z\d]?$/.test( tk[ i ] ) ) {
				var two = i + 1 < tk.length && /^\d[a-z]{0,2}$/.test( tk[ i + 1 ] );
				place = 'near ' + ( two ? tk[ i ] + ' ' + tk[ i + 1 ] : tk[ i ] ).toUpperCase(); i += two ? 2 : 1; continue;
			}
			var best = 0, hit = null, isA = false;
			for ( var l = Math.min( 4, tk.length - i ); l >= 1; l-- ) {
				var ph = tk.slice( i, i + l ).join( ' ' );
				if ( IW[ ph ] ) { best = l; hit = IW[ ph ]; break; }
				if ( ! place && p.areaNames[ ph ] ) { best = l; hit = p.areaNames[ ph ]; isA = true; break; }
			}
			if ( ! best ) { kw.push( tk[ i ] ); i++; continue; }
			i += best;
			if ( isA && hit[ 2 ] ) { amb = true; kw.push( tk.slice( i - best, i ).join( ' ' ) ); continue; } /* both Bangors are shown as Area rows */
			if ( isA ) { place = ( hit[ 1 ] ? 'near ' : 'in ' ) + hit[ 0 ]; continue; }
			if ( hit[ 0 ] === 'fill' ) { nf++; continue; }
			nint++;
			if ( hit[ 0 ] === 'nm' ) { nm = true; } else if ( hit[ 0 ] === 'sp' || hit[ 0 ] === 'spc' ) { sp = sp || hit[ 2 ]; if ( hit[ 0 ] === 'spc' && ! seen.spec ) { seen.spec = 1; quals.push( 'with specimen fish' ); } } else if ( hit[ 0 ] === 'ty' ) { ty = ty || hit[ 2 ]; } else if ( ! seen[ hit[ 1 ] ] ) { seen[ hit[ 1 ] ] = 1; quals.push( hit[ 2 ] ); }
		}
		if ( place ) { nm = false; }
		var has = sp || ty || quals.length;
		if ( tk.length === 1 && ( sp || ty === 'Trout fisheries' ) ) { return null; }
		if ( ! place && ! nm && ! has ) { return null; } /* plain keyword (or only filler: no row needed) */
		if ( place && ! has && ! nm && ! kw.length && ! nf ) { return null; } /* a place on its own: the Area row covers it */
		if ( kw.length ) {
			var pad = ' ' + n + ' ';
			p.rn = p.rn || p.idx.r.map( function ( row ) { return ' ' + F.norm( row[ 1 ] ) + ' '; } );
			for ( var r = 0; r < p.rn.length; r++ ) { if ( p.rn[ r ].indexOf( pad ) >= 0 ) { return null; } }
		}
		var noun = sp ? sp + ' venues' : ( ty || 'Venues' );
		if ( sp && ty ) { quals.unshift( '(' + ty.toLowerCase() + ')' ); }
		var qs = quals.map( function ( x, k ) { return k && /^with /.test( x ) && /^(with|and) /.test( quals[ k - 1 ] ) ? 'and ' + x.slice( 5 ) : x; } );
		return { label: [ noun ].concat( qs, place ? [ place ] : [], nm ? [ 'near you' ] : [] ).join( ' ' ) + ( kw.length ? ' matching “' + kw.join( ' ' ) + '”' : '' ), kw: kw.length, amb: amb };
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
		list.id = lid; list.className = 'uf-sugg'; list.setAttribute( 'role', 'listbox' ); list.setAttribute( 'aria-label', 'Suggested clubs, places and venues' ); list.hidden = true;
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

		var items = [], active = -1, lastQ = '', timer = 0, seq = 0, held = false, heldT = 0;
		/* 1.5.48: touch the box's attributes only when they really change (rewriting them on every keystroke could make
		   the browser / phone keyboard restart its key handling, which ended a held Backspace after one character). */
		function attr( a, v ) { if ( input.getAttribute( a ) !== v ) { input.setAttribute( a, v ); } }
		function unattr( a ) { if ( input.hasAttribute( a ) ) { input.removeAttribute( a ); } }
		function setActive( i ) {
			active = i;
			items.forEach( function ( li, k ) { li.setAttribute( 'aria-selected', k === i ? 'true' : 'false' ); li.classList.toggle( 'is-active', k === i ); } );
			if ( i >= 0 && items[ i ] ) {
				attr( 'aria-activedescendant', items[ i ].id );
				var li = items[ i ], top = li.offsetTop, bot = top + li.offsetHeight;
				if ( top < list.scrollTop ) { list.scrollTop = top; } else if ( bot > list.scrollTop + list.clientHeight ) { list.scrollTop = bot - list.clientHeight; }
			} else { unattr( 'aria-activedescendant' ); }
		}
		function close() {
			if ( ! list.hidden ) { list.hidden = true; } attr( 'aria-expanded', 'false' ); if ( active !== -1 || input.hasAttribute( 'aria-activedescendant' ) ) { setActive( -1 ); }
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
		function open() { if ( items.length ) { list.hidden = false; attr( 'aria-expanded', 'true' ); place(); } }
		function addRow( cls, href, html ) {
			var k = items.length, li = document.createElement( 'li' );
			li.id = lid + '-' + k; li.setAttribute( 'role', 'option' ); li.setAttribute( 'aria-selected', 'false' );
			if ( cls ) { li.className = cls; }
			li.setAttribute( 'data-href', href );
			li.innerHTML = html;
			li.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } ); /* keep focus in the box */
			li.addEventListener( 'click', function () { go( k ); } );
			li.addEventListener( 'mousemove', function () { if ( active !== k ) { setActive( k ); } } );
			list.appendChild( li ); items.push( li );
		}
		/* CITY-LABELS mockup: "Manchester · City · 123 venues nearby" (idx.cy: [name, keys, venues, miles, official]).
		   Whole name / alias, a name being typed (4+ letters), or one close spelling that fits only one city (Dery: no guess). */
		function lev( a, b ) { var m = a.length, n2 = b.length, d = [], i, j; for ( i = 0; i <= m; i++ ) { d[ i ] = [ i ]; } for ( j = 0; j <= n2; j++ ) { d[ 0 ][ j ] = j; } for ( i = 1; i <= m; i++ ) { for ( j = 1; j <= n2; j++ ) { d[ i ][ j ] = Math.min( d[ i - 1 ][ j ] + 1, d[ i ][ j - 1 ] + 1, d[ i - 1 ][ j - 1 ] + ( a[ i - 1 ] === b[ j - 1 ] ? 0 : 1 ) ); } } return d[ m ][ n2 ]; }
		function cityMatch( cy, q ) {
			var nq = String( q ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9&\/]+/g, ' ' ).trim(), out = [], fuzzy = {};
			if ( ! cy || nq.length < 3 || /\b(county|co|shire)\b/.test( nq ) ) { return out; }
			cy.forEach( function ( c ) { if ( c[ 1 ].indexOf( nq ) >= 0 ) { out.push( c ); } } );
			if ( ! out.length && nq.length >= 4 ) { cy.forEach( function ( c ) { if ( c[ 1 ].some( function ( k ) { return k.indexOf( nq ) === 0; } ) ) { out.push( c ); } } ); }
			if ( ! out.length && nq.length >= 5 && ! /\d/.test( nq ) ) {
				var mx = nq.length >= 8 ? 2 : 1;
				cy.forEach( function ( c ) { c[ 1 ].forEach( function ( k ) { if ( Math.abs( k.length - nq.length ) <= mx && lev( nq, k ) <= mx ) { fuzzy[ c[ 0 ] ] = c; } } ); } );
				var ks = Object.keys( fuzzy ); if ( ks.length === 1 ) { out.push( fuzzy[ ks[ 0 ] ] ); }
			}
			return out.slice( 0, 2 );
		}
		function plural( n, one, many ) { return n + ' ' + ( n === 1 ? one : many ); }
		/* 1.5.48: clubs first ("Club"), then town / county pages ("Area"), then venues (a lake-name match says "Has a lake called …") */
		function render( q, venues, clubs, areas, lakeById, it, cities ) {
			list.innerHTML = ''; items = []; active = -1; unattr( 'aria-activedescendant' );
			var idx = P.idx, nq = F.norm( q );
			( cities || [] ).forEach( function ( c ) { /* CITY-LABELS: city first; runs the 1.6.54 city search (/?s=<name>) */
				var lab = c[ 4 ] ? 'City' : 'Town';
				addRow( 'is-area is-city', '/?s=' + encodeURIComponent( c[ 0 ] ), '<span class="nm">' + mark( c[ 0 ], q ) + '</span><span class="mt">' + esc( lab + ' · ' + plural( c[ 2 ], 'venue', 'venues' ) + ' nearby · within ' + c[ 3 ] + ' miles, nearest first' ) + '<span class="ty city">' + lab + '</span></span>' );
			} );
			/* 1.5.50: "carp newton-le-willows" => one row that runs the search as place + filters */
			if ( it ) { addRow( 'is-pc is-intent', '', '<span class="nm">' + esc( it.label ) + '</span><span class="mt">Search with these filters<span class="ty pc">Search</span></span>' ); }
			/* 1.5.48: search synonyms ("game", "fly fishing" ... => Trout fisheries), first */
			( idx.sy || [] ).forEach( function ( s ) {
				if ( s[ 0 ].indexOf( nq ) >= 0 ) { addRow( 'is-area is-type', s[ 2 ], '<span class="nm">' + esc( s[ 1 ] ) + '</span><span class="mt">' + esc( 'Game and fly fishing · ' + plural( s[ 3 ], 'venue', 'venues' ) ) + '<span class="ty area">Type</span></span>' ); }
			} );
			( clubs || [] ).forEach( function ( r ) {
				var e = r.club;
				addRow( 'is-club', e[ 3 ], '<span class="nm">' + mark( e[ 1 ], q ) + '</span><span class="mt">' + esc( 'Club page · ' + ( e[ 2 ] === 2 ? 'both waters' : 'all ' + e[ 2 ] + ' waters' ) + ( e[ 9 ] ? ' · ' + e[ 9 ] : '' ) ) + '<span class="ty club">Club</span></span>' );
			} );
			( areas || [] ).forEach( function ( r ) {
				/* 1.5.55: every nation. "Town page · 3 venues · Gwynedd, Wales"; a place without a page searches within 25 miles */
				var a = r.area, where = [], nm = a[ 8 ] ? a[ 8 ] + ' (' + a[ 0 ] + ')' : a[ 0 ], href = a[ 2 ], kind;
				if ( a[ 4 ] !== 2 && a[ 1 ] ) { where.push( a[ 1 ] ); }
				if ( a[ 4 ] !== 2 && a[ 5 ] && a[ 5 ] !== 'England' ) { where.push( a[ 5 ] ); }
				if ( a[ 4 ] === 3 ) {
					var su = idx.su || '/';
					href = su + ( su.indexOf( '?' ) >= 0 ? '&' : '?' ) + 'geodir_search=1&stype=gd_place&s=&snear=' + encodeURIComponent( ( a[ 8 ] || a[ 0 ] ) + ( a[ 1 ] ? ', ' + a[ 1 ] : '' ) ) + '&sgeo_lat=' + a[ 6 ] + '&sgeo_lon=' + a[ 7 ] + '&dist=' + ( a[ 3 ] || 25 );
					kind = 'Search within ' + ( a[ 3 ] || 25 ) + ' miles';
				} else {
					kind = ( a[ 4 ] === 2 ? 'Country page' : ( a[ 4 ] === 1 ? 'Town page' : ( a[ 5 ] === 'Scotland' ? 'Council area page' : 'County page' ) ) ) + ' · ' + ( a[ 4 ] === 1 && a[ 10 ] ? a[ 3 ] + ' in town, plus ' + a[ 10 ] + ' more within ' + ( idx.nbm || 10 ) + ' miles' : plural( a[ 3 ], 'venue', 'venues' ) ); /* 1.6.26: "2 in town, 48 within 10 miles" (town page lists both) */
				}
				addRow( 'is-area', href, '<span class="nm">' + mark( nm, q ) + '</span><span class="mt">' + esc( kind + ( where.length ? ' · ' + where.join( ', ' ) : '' ) ) + '<span class="ty area">Area</span></span>' );
			} );
			venues.forEach( function ( row ) {
				var meta = [], lk = lakeById[ row[ 0 ] ];
				if ( row[ 2 ] ) { meta.push( row[ 2 ] ); }
				if ( row[ 3 ] >= 0 && idx.c[ row[ 3 ] ] !== row[ 2 ] ) { meta.push( idx.c[ row[ 3 ] ] ); }
				var type = row[ 5 ] >= 0 ? idx.t[ row[ 5 ] ] : '';
				var note = lk ? '<span class="lk">' + esc( ( lk.length > 1 ? 'Has waters called ' + lk.slice( 0, 2 ).join( ' and ' ) : 'Has a water called ' + lk[ 0 ] ) ) + '</span>' : '';
				addRow( lk ? 'is-lake' : '', row[ 6 ] ? idx.b + encodeURIComponent( row[ 6 ] ) + '/' : '/?p=' + row[ 0 ], '<span class="nm">' + mark( row[ 1 ], q ) + '</span>' + note + '<span class="mt">' + esc( meta.join( ', ' ) ) + ( type ? '<span class="ty">' + esc( type ) + '</span>' : '' ) + '</span>' );
			} );
			var bits = it ? [ 'a search with filters' ] : [], ncy = ( cities || [] ).length, nc = ( clubs || [] ).length, na = ( areas || [] ).length;
			if ( ncy ) { bits.push( plural( ncy, 'city search', 'city searches' ) ); }
			if ( nc ) { bits.push( plural( nc, 'club', 'clubs' ) ); }
			if ( na ) { bits.push( plural( na, 'area page', 'area pages' ) ); }
			if ( venues.length ) { bits.push( plural( venues.length, 'venue suggestion', 'venue suggestions' ) ); }
			status.textContent = bits.length ? bits.join( ', ' ) + ' available.' : ( q.length >= MIN ? 'No suggestions.' : '' );
			if ( items.length ) { open(); } else { close(); }
		}
		/* 1.5.48: a postcode gets one row that runs the distance search (the server places it; nothing is sent elsewhere) */
		function renderPostcode( q ) {
			list.innerHTML = ''; items = []; active = -1; unattr( 'aria-activedescendant' );
			addRow( 'is-pc', '', '<span class="nm">Venues near ' + esc( q.toUpperCase() ) + '</span><span class="mt">Nearest first, with the distance on each venue<span class="ty pc">Postcode</span></span>' );
			status.textContent = 'Search near this postcode available.';
			open();
		}
		function go( k ) {
			var li = items[ k ]; if ( ! li ) { return; }
			close();
			if ( li.classList.contains( 'is-pc' ) ) { if ( form.requestSubmit ) { form.requestSubmit(); } else { form.submit(); } return; }
			/* 1.5.32 stats: the typed words ride along in the #fragment (never sent to the server, not stored); the daily counter
			   on the venue page reads them, adds 1 to that search term's daily total, and removes the fragment. */
			var q = input.value.trim().slice( 0, 80 );
			if ( li.classList.contains( 'is-club' ) || li.classList.contains( 'is-area' ) ) { window.location.href = li.getAttribute( 'data-href' ); return; } /* club hub / area page: no venue stats fragment */
			window.location.href = li.getAttribute( 'data-href' ) + ( q ? '#uf-q=' + encodeURIComponent( q ) : '' );
		}
		function update() {
			var q = input.value.trim();
			if ( q === lastQ ) { return; }
			lastQ = q;
			if ( q.length < MIN ) { items = []; list.innerHTML = ''; status.textContent = ''; close(); return; }
			if ( POSTCODE.test( q ) && /\d/.test( q ) ) { ++seq; renderPostcode( q ); return; } /* postcodes: distance search */
			var my = ++seq;
			load().then( function ( p ) {
				if ( ! p || my !== seq ) { return; }
				var res = F.search( p, q, 8, q.length < 4 ? 0.8 : 0.5 ), top = res.length ? res[ 0 ].score : 0;
				var clubs = F.clubSearch ? F.clubSearch( p.idx.k, q, true ) : [];
				var areas = F.areaSearch ? F.areaSearch( p, q, true, 3 ) : [], aseen = {};
				areas = areas.filter( function ( r ) { var a = r.area, k = ( a[ 8 ] || a[ 0 ] ) + '|' + a[ 2 ] + '|' + a[ 6 ]; if ( aseen[ k ] ) { return false; } aseen[ k ] = 1; return true; } ).slice( 0, 2 ); /* an alias and its place once */

				var lakes = F.lakeSearch ? F.lakeSearch( p, q, true ) : {};
				res = res.filter( function ( r ) { return r.score >= top - 0.15; } ); /* drop weak tail matches */
				var lakeById = {}, seen = {}, venues = [];
				function add( row ) { if ( ! seen[ row[ 0 ] ] ) { seen[ row[ 0 ] ] = 1; venues.push( row ); } }
				res.forEach( function ( r ) { if ( r.score >= 0.7 ) { add( r.row ); } } ); /* good venue-name matches first, then lake names */
				Object.keys( lakes ).forEach( function ( ri ) { var row = p.idx.r[ ri ]; lakeById[ row[ 0 ] ] = lakes[ ri ]; add( row ); } );
				res.forEach( function ( r ) { add( r.row ); } );
				var it = intent( p, q );
				if ( it && it.kw && clubs.length ) { it = null; } /* "telford aa": a club, not a place + keyword */
				if ( it && ! it.amb ) { areas = []; } /* the row already names the place (1.5.55: not when it could be either Bangor) */
				var cities = it && it.kw ? [] : cityMatch( p.idx.cy, q );
				if ( cities.length ) { /* CITY-LABELS v2: one row per city. Its town/area page of the same name is dropped here;
				   the city results page links to it ("Manchester area page"). */
					var ck = {}; cities.forEach( function ( c ) { c[ 1 ].forEach( function ( k ) { ck[ k ] = 1; } ); } );
					areas = areas.filter( function ( r ) { var a = r.area, nm = String( a[ 8 ] || a[ 0 ] ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9&\/]+/g, ' ' ).trim(); return ! ck[ nm ] && ! ck[ String( a[ 0 ] ).toLowerCase().replace( /[^a-z0-9&\/]+/g, ' ' ).trim() ]; } );
				}
				if ( cities.length ) { /* review-1658 SHOULD 3: venues inside the city's radius (idx.cy[5]) first, far-off name matches after */
					var inr = {}; cities.forEach( function ( c ) { ( c[ 5 ] || [] ).forEach( function ( id ) { inr[ id ] = 1; } ); } );
					venues = venues.filter( function ( r ) { return inr[ r[ 0 ] ]; } ).concat( venues.filter( function ( r ) { return ! inr[ r[ 0 ] ]; } ) );
				}
				render( q, venues.slice( 0, Math.max( 0, 8 - cities.length - clubs.length - areas.length - ( it ? 1 : 0 ) ) ), clubs, areas, lakeById, it, cities );
			} );
		}
		input.addEventListener( 'focus', function () { load(); } );
		/* 1.5.48: holding Backspace / Delete deletes continuously. The list is not rebuilt between key repeats (only once
		   the key is let go), and deleting on a phone keyboard waits a little longer before refreshing it. */
		function release() { if ( ! held ) { return; } held = false; clearTimeout( heldT ); clearTimeout( timer ); timer = setTimeout( update, 60 ); }
		input.addEventListener( 'input', function ( e ) {
			clearTimeout( timer );
			if ( held ) { return; }
			timer = setTimeout( update, e && e.inputType && e.inputType.indexOf( 'delete' ) === 0 ? 250 : 60 );
		} );
		input.addEventListener( 'keyup', function ( e ) { if ( held && ( e.key === 'Backspace' || e.key === 'Delete' || e.key === 'Del' ) ) { release(); } } );
		input.addEventListener( 'keydown', function ( e ) {
			var k = e.key;
			if ( k === 'Backspace' || k === 'Delete' || k === 'Del' ) {
				held = true; clearTimeout( heldT ); heldT = setTimeout( release, 3000 ); /* in case the key-up is never seen */
				return;
			}
			if ( held ) { release(); }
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
		input.addEventListener( 'blur', function () { if ( held ) { held = false; clearTimeout( heldT ); } setTimeout( close, 120 ); } );
		document.addEventListener( 'click', function ( e ) { if ( ! form.contains( e.target ) ) { close(); } } );
	} );
} )();
