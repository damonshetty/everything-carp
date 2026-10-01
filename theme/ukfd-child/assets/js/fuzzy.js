/* Everything Carp: typo-tolerant venue matcher (no library). Same rules as ukfd_fuzzy_suggest() in inc/search.php.
   Words are lower-cased, accents and apostrophes removed, "&" = "and", "St" = "Saint", word order ignored. */
( function ( root ) {
	var STOP = { and: 1, the: 1, of: 1 };
	function norm( s ) {
		s = String( s || '' );
		if ( s.normalize ) { s = s.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ); }
		return s.toLowerCase().replace( /['\u2019\u2018`\u00b4]/g, '' ).replace( /&/g, ' and ' ).replace( /[^a-z0-9]+/g, ' ' ).trim();
	}
	function tokens( s, keepStop ) {
		var out = [], w = norm( s ).split( ' ' );
		for ( var i = 0; i < w.length; i++ ) {
			var t = w[ i ];
			if ( ! t ) { continue; }
			if ( t === 'st' ) { t = 'saint'; }
			if ( ! keepStop && STOP[ t ] ) { continue; }
			out.push( t );
		}
		return out;
	}
	function osa( a, b, max ) {
		var la = a.length, lb = b.length, i, j;
		if ( Math.abs( la - lb ) > max ) { return max + 1; }
		var pp = [], p = [], c;
		for ( j = 0; j <= lb; j++ ) { p[ j ] = j; }
		for ( i = 1; i <= la; i++ ) {
			c = [ i ]; var min = i;
			for ( j = 1; j <= lb; j++ ) {
				var cost = a.charCodeAt( i - 1 ) === b.charCodeAt( j - 1 ) ? 0 : 1;
				var v = Math.min( p[ j ] + 1, c[ j - 1 ] + 1, p[ j - 1 ] + cost );
				if ( i > 1 && j > 1 && a[ i - 1 ] === b[ j - 2 ] && a[ i - 2 ] === b[ j - 1 ] ) { v = Math.min( v, pp[ j - 2 ] + 1 ); }
				c[ j ] = v; if ( v < min ) { min = v; }
			}
			if ( min > max ) { return max + 1; }
			pp = p; p = c;
		}
		return p[ lb ];
	}
	function maxEd( n ) { return n <= 3 ? 0 : ( n <= 5 ? 1 : ( n <= 8 ? 2 : 3 ) ); }
	var DIGIT = /\d/;
	function subseq( q, t ) {
		if ( q.length >= t.length ) { return false; }
		for ( var i = 0, j = 0; j < t.length && i < q.length; j++ ) { if ( q[ i ] === t[ j ] ) { i++; } }
		return i === q.length;
	}
	function sameLetters( q, t ) { return q.length === t.length && q.split( '' ).sort().join( '' ) === t.split( '' ).sort().join( '' ); }
	function sim( q, t ) {
		if ( q === t ) { return 1; }
		var lq = q.length, lt = t.length;
		if ( lq >= 2 && lt > lq && t.lastIndexOf( q, 0 ) === 0 ) { return 0.9 - Math.min( 0.1, ( lt - lq ) * 0.01 ); }
		if ( lq < 4 || DIGIT.test( q + t ) ) { return 0; }
		var m = maxEd( lq ), best = 0, d;
		if ( Math.abs( lt - lq ) <= m ) { d = osa( q, t, m ); if ( d <= m ) { best = 0.85 - 0.12 * d; } }
		if ( lt > lq ) {
			for ( var L = lq - 1; L <= lq + 1; L++ ) {
				if ( L < 3 || L >= lt ) { continue; }
				d = osa( q, t.slice( 0, L ), m );
				if ( d <= m ) { best = Math.max( best, 0.8 - 0.12 * d ); }
			}
		}
		if ( best > 0 ) {
			if ( q[ 0 ] !== t[ 0 ] ) { best -= 0.05; }
			/* ties: a dropped letter ("orchrd" -> orchard) or swapped letters ("lakse" -> lakes) beat a changed letter */
			if ( subseq( q, t ) || subseq( t, q ) || sameLetters( q, t ) ) { best += 0.02; }
		}
		return best;
	}
	/* idx = { c: [counties], t: [types], r: [[id, name, town, county#, outward, type#, slug]] } */
	function prepare( idx ) {
		var vocab = Object.create( null ), keys = [], nlen = [];
		function add( tok, ri, w, pos ) { if ( ! vocab[ tok ] ) { vocab[ tok ] = []; keys.push( tok ); } vocab[ tok ].push( [ ri, w, pos ] ); }
		idx.r.forEach( function ( row, ri ) {
			var nt = tokens( row[ 1 ] ), i;
			for ( i = 0; i < nt.length; i++ ) { add( nt[ i ], ri, 1, i ); if ( i + 1 < nt.length ) { add( nt[ i ] + nt[ i + 1 ], ri, 1, i ); } }
			tokens( row[ 2 ] ).forEach( function ( w ) { add( w, ri, 0.85, -1 ); } );
			if ( row[ 3 ] >= 0 ) { tokens( idx.c[ row[ 3 ] ] ).forEach( function ( w ) { add( w, ri, 0.7, -1 ); } ); }
			if ( row[ 4 ] ) { add( row[ 4 ].toLowerCase(), ri, 0.9, -1 ); }
			if ( row[ 5 ] >= 0 ) { tokens( idx.t[ row[ 5 ] ] ).forEach( function ( w ) { add( w, ri, 0.5, -1 ); } ); }
			nlen[ ri ] = Math.max( 1, nt.length );
		} );
		return { idx: idx, vocab: vocab, keys: keys, nlen: nlen, cache: Object.create( null ) };
	}
	function hitsFor( P, w ) {
		if ( P.cache[ w ] ) { return P.cache[ w ]; }
		var hits = Object.create( null );
		for ( var k = 0; k < P.keys.length; k++ ) {
			var tok = P.keys[ k ], s = sim( w, tok );
			if ( s <= 0 ) { continue; }
			var posts = P.vocab[ tok ];
			for ( var j = 0; j < posts.length; j++ ) {
				var p = posts[ j ], sc = s * p[ 1 ], h = hits[ p[ 0 ] ];
				if ( ! h || sc > h[ 0 ] ) { hits[ p[ 0 ] ] = [ sc, p[ 2 ] ]; }
			}
		}
		var n = 0; for ( var x in P.cache ) { n++; } if ( n > 200 ) { P.cache = Object.create( null ); }
		return ( P.cache[ w ] = hits );
	}
	/* Returns [{ row, score }], best first. */
	function search( P, q, limit, min ) {
		limit = limit || 8; min = min == null ? 0.5 : min;
		var qt = tokens( q ); if ( ! qt.length ) { qt = tokens( q, true ); }
		qt = qt.slice( 0, 6 );
		if ( ! qt.length ) { return []; }
		var variants = [ qt ], i;
		for ( i = 0; i + 1 < qt.length; i++ ) { var v = qt.slice(); v.splice( i, 2, qt[ i ] + qt[ i + 1 ] ); variants.push( v ); }
		var score = Object.create( null );
		variants.forEach( function ( vt ) {
			var nq = vt.length, per = Object.create( null );
			vt.forEach( function ( w, k ) {
				var hits = hitsFor( P, w );
				for ( var ri in hits ) {
					var h = hits[ ri ], p = per[ ri ] || ( per[ ri ] = [ 0, 0, {}, 0, false ] );
					p[ 0 ] += h[ 0 ]; p[ 1 ]++;
					if ( h[ 1 ] >= 0 ) { if ( ! p[ 2 ][ h[ 1 ] ] ) { p[ 2 ][ h[ 1 ] ] = 1; p[ 3 ]++; } if ( k === 0 && h[ 1 ] === 0 ) { p[ 4 ] = true; } }
				}
			} );
			for ( var ri in per ) {
				var p = per[ ri ], miss = nq - p[ 1 ];
				if ( miss > ( nq >= 3 ? 1 : 0 ) ) { continue; }
				var s = p[ 0 ] / nq * ( miss ? 0.85 : 1 ) + 0.05 * Math.min( 1, p[ 3 ] / P.nlen[ ri ] ) + ( p[ 4 ] ? 0.02 : 0 );
				if ( ! ( ri in score ) || s > score[ ri ] ) { score[ ri ] = s; }
			}
		} );
		var R = P.idx.r, ids = [];
		for ( var r in score ) { if ( score[ r ] >= min ) { ids.push( +r ); } }
		ids.sort( function ( a, b ) {
			var d = score[ b ] - score[ a ];
			if ( Math.abs( d ) > 1e-9 ) { return d; }
			var la = R[ a ][ 1 ].length, lb = R[ b ][ 1 ].length;
			return la !== lb ? la - lb : ( R[ a ][ 1 ] < R[ b ][ 1 ] ? -1 : ( R[ a ][ 1 ] > R[ b ][ 1 ] ? 1 : 0 ) );
		} );
		return ids.slice( 0, limit ).map( function ( ri ) { return { row: R[ ri ], score: Math.round( score[ ri ] * 1000 ) / 1000 }; } );
	}
	var api = { norm: norm, tokens: tokens, osa: osa, sim: sim, prepare: prepare, search: search };
	if ( typeof module === 'object' && module.exports ) { module.exports = api; } else { root.UKFDFuzzy = api; }
} )( this );
