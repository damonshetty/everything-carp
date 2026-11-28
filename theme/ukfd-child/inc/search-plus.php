<?php
/**
 * 1.5.48 SEARCH-UPGRADE (six search improvements approved by Damon, 6 Oct 2026).
 *
 * 1. Lake names: a query naming one lake listed on a venue page ("Oxlease", "Brasenose") finds that venue, with a
 *    "Has a lake called …" note on the result card and in the suggestions. Only distinctive lake names are indexed
 *    (generic words such as "Main Lake", "Pool 2" or "Specimen" are ignored, and a name shared by more than 4 venues
 *    is left out), and a query that would match more than 6 venues through lake names adds none.
 * 2. Postcodes: full, partial ("OX29 7", "OX29 7XX") or outward ("OX29") postcodes are placed with a local table of
 *    postcode sector / district centres (inc/data/uk-postcode-centroids.php, ONS-derived, OGL), so a postcode search
 *    sends nothing to any outside service. Results sort by distance with "X miles away" on each card. "Near me" asks
 *    for the browser location only when tapped (assets/js/ukfd.js).
 * 3. Typos: when a typed word is not a word in any venue name, town, county or lake name, close spellings of venue
 *    names are added ("lineer" -> Linear Fisheries, "packinton" -> Packington); at most 3 venues, only those within
 *    0.08 of the best score, and only if every unknown word is close to a word in that venue's name.
 * 4. Quick filter chips (Night fishing, Day ticket, Walk-up, £10 or less day ticket) under the search box and on results.
 *    "£10 or less" (1.5.49, was "Under £10") = the lowest adult day-ticket price we hold (day_per_angler, day_1rod..3rod) is £10 or less, on a
 *    walk-up or pre-book venue (same rule as the "Cheapest day ticket" sort and the "Day from £N" line).
 * 5. No results: "Did you mean …?", the closest county and town pages, and the nearest (location search) or most
 *    viewed venues, plus links to clear filters / browse, so a search never ends at a dead end.
 * 6. Town and county pages in the suggestions ("Area" tag), after any club match.
 * Indexes ride in the cached search index (inc/search.php: l = lakes, lg = ignored lake words, a = areas) and the
 * word list used to spot typos is cached with the same version.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- 2. Postcodes (local table) ---------- */

/** array( outward, sector digit or '', label ) for a full, partial or outward UK postcode; null otherwise. */
function ukfd_pc_parse( $q ) {
	$z = strtoupper( trim( preg_replace( '/\s+/', ' ', (string) $q ) ) );
	if ( preg_match( '/^([A-Z]{1,2}\d[A-Z\d]?)$/', $z, $m ) ) {
		return array( $m[1], '', $m[1] );
	}
	if ( preg_match( '/^([A-Z]{1,2}\d[A-Z\d]?) (\d)([A-Z]{0,2})$/', $z, $m ) ) {
		return array( $m[1], $m[2], $z );
	}
	if ( preg_match( '/^([A-Z]{1,2}\d[A-Z\d]?)(\d)([A-Z]{2})$/', $z, $m ) ) {
		return array( $m[1], $m[2], $m[1] . ' ' . $m[2] . $m[3] );
	}
	return null;
}

/** array( lat, lon, label ) from the postcode sector (or district) centre; null when the postcode is unknown. */
function ukfd_pc_locate( $q ) {
	$p = ukfd_pc_parse( $q );
	if ( ! $p ) {
		return null;
	}
	static $T = null;
	if ( null === $T ) {
		$T = include UKFD_DIR . '/inc/data/uk-postcode-centroids.php';
	}
	if ( '' !== $p[1] && isset( $T['s'][ $p[0] . $p[1] ] ) ) {
		$ll = $T['s'][ $p[0] . $p[1] ];
	} elseif ( isset( $T['d'][ $p[0] ] ) ) {
		$ll = $T['d'][ $p[0] ];
	} else {
		return null;
	}
	return array( (float) $ll[0], (float) $ll[1], $p[2] );
}

/** "0.4 miles away", "1 mile away", "12 miles away". */
function ukfd_miles_away( $mi ) {
	if ( $mi < 0.05 ) {
		return 'Under 0.1 miles away'; // 1.5.50: not "0.0 miles"
	}
	$v = $mi < 10 ? round( $mi, 1 ) : round( $mi );
	$s = $mi < 10 ? number_format( $v, 1 ) : number_format( $v );
	return ( '1.0' === $s || '1' === $s ? '1 mile' : $s . ' miles' ) . ' away';
}

/* ---------- index parts (built inside ukfd_search_index()) ---------- */

/** Words ignored in lake names (generic parts). Typed on their own they never match a lake. */
function ukfd_sp_lake_generic() {
	return array( 'lake', 'lakes', 'pond', 'ponds', 'pool', 'pools', 'pit', 'pits', 'water', 'waters', 'reservoir', 'res', 'fishery', 'fisheries', 'complex', 'main', 'big', 'little', 'small', 'large', 'top', 'bottom', 'upper', 'lower', 'middle', 'mid', 'old', 'new', 'north', 'south', 'east', 'west', 'front', 'back', 'near', 'far', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'no', 'number', 'match', 'matches', 'specimen', 'carp', 'coarse', 'silver', 'silverfish', 'pleasure', 'canal', 'river', 'stretch', 'island', 'bay', 'first', 'second', 'third', 'junior', 'juniors', 'kids', 'day', 'ticket', 'syndicate', 'members', 'club', 'fishing', 'angling', 'side', 'end', 'arm', 'section', 'peg', 'pegs', 'saint', 'trout', 'fly', 'stock', 'stocked', 'tench', 'pike', 'bream', 'mixed', 'general', 'training', 'disabled', 'house', 'farm', 'park', 'hall', 'manor', 'mill', 'wood', 'woods', 'meadow', 'meadows', 'green', 'grove', 'field', 'fields', 'lane', 'cottage', 'lodge', 'brook', 'stream' );
}

/** Lake entries for the index: [venue row index, lake name, distinctive words, part of a combined name]; names shared by more than 4 venues are left out. */
function ukfd_sp_lake_rows( $rows ) {
	$G    = array_flip( ukfd_sp_lake_generic() );
	$cand = array();
	$df   = array();
	foreach ( $rows as $ri => $row ) {
		$seen = array();
		foreach ( array_filter( array_map( 'trim', explode( ';', (string) ( $row['lake_names'] ?? '' ) ) ) ) as $name ) {
			$name = html_entity_decode( preg_replace( '/\s*\([^)]*\)\s*/', ' ', $name ), ENT_QUOTES, 'UTF-8' );
			$name = trim( preg_replace( '/\s+/', ' ', $name ) );
			if ( '' === $name || mb_strlen( $name ) > 60 ) {
				continue;
			}
			// "Hardwick Lake and Smiths Pool" holds two lakes: each part matches on its own (the full name is shown).
			foreach ( preg_split( '/\s+(?:and|&)\s+|\s*[\/,+]\s*/i', $name ) as $part ) {
			$core = array();
			foreach ( ukfd_fz_tokens( $part ) as $w ) {
				if ( ! isset( $G[ $w ] ) && strlen( $w ) >= 3 && ! preg_match( '/\d/', $w ) ) {
					$core[ $w ] = 1;
				}
			}
			$core = array_keys( $core );
			if ( ! $core || ! array_filter( $core, function ( $w ) { return strlen( $w ) >= 4; } ) ) {
				continue;
			}
			sort( $core );
			$key = implode( ' ', $core );
			if ( ! isset( $seen[ $key ] ) ) { // "Brasenose One" and "Brasenose Two" count once for this venue
				$seen[ $key ] = 1;
				$df[ $key ]   = ( $df[ $key ] ?? 0 ) + 1;
			}
			$cand[] = array( $ri, $name, $key, $part );
			}
		}
	}
	return array_values( array_filter( $cand, function ( $e ) use ( $df ) { return $df[ $e[2] ] <= 4; } ) );
}

/**
 * Areas: [0 name, 1 county ('' for a county or country; for a place, its council area / county), 2 path ('' for a place),
 * 3 venues (for a place without a page: the search radius in miles), 4 kind, 5 country, 6 lat, 7 lon, 8 canonical name and
 * 9 target row (alias rows only)].
 * Kinds: 0 county / council area page, 1 town page, 2 country page (1.5.55), 3 place without a page (1.5.55 gazetteer:
 * inc/data/uk-places-nations.php; searched within 25 miles of its centre). An alias row ("Ynys Môn", "Co. Fermanagh",
 * "Caerdydd") is a copy of its target row with the alias as the name, the target's name in [8] and its row in [9].
 */
function ukfd_sp_area_rows() {
	global $wpdb;
	$J   = ukfd_join();
	$cnt = array();
	$cc  = array();
	$nc  = array();
	foreach ( $wpdb->get_results( "SELECT d.country, d.region, d.city, COUNT(*) AS n FROM $J GROUP BY d.country, d.region, d.city", ARRAY_A ) as $r ) {
		$rk = strtolower( $r['country'] . '|' . $r['region'] );
		$cnt[ $rk . '|' . strtolower( $r['city'] ) ] = (int) $r['n'];
		$cc[ $rk ] = ( $cc[ $rk ] ?? 0 ) + (int) $r['n'];
		$nc[ strtolower( $r['country'] ) ] = ( $nc[ strtolower( $r['country'] ) ] ?? 0 ) + (int) $r['n'];
	}
	$rel  = function ( $p ) { return wp_make_link_relative( home_url( user_trailingslashit( 'location/' . $p ) ) ); };
	$out  = array();
	$done = array();
	foreach ( ukfd_countries() as $slug => $name ) {
		if ( ! empty( $nc[ strtolower( $name ) ] ) ) {
			$out[] = array( $name, '', $rel( $slug ), $nc[ strtolower( $name ) ], 2, $name );
		}
	}
	$locs = $wpdb->get_results( "SELECT country, country_slug, region, region_slug, city, city_slug FROM {$wpdb->prefix}geodir_post_locations WHERE country_slug IN ('england','wales','scotland','northern-ireland') ORDER BY FIELD(country_slug,'england','wales','scotland','northern-ireland'), region, city", ARRAY_A );
	foreach ( $locs as $l ) {
		$rk = strtolower( $l['country'] . '|' . $l['region'] );
		if ( ! isset( $done[ $rk ] ) && ! empty( $cc[ $rk ] ) && '' !== $l['region_slug'] ) {
			$done[ $rk ] = 1;
			$out[]       = array( $l['region'], '', $rel( $l['country_slug'] . '/' . $l['region_slug'] ), $cc[ $rk ], 0, $l['country'] );
		}
	}
	foreach ( $locs as $l ) {
		$n = $cnt[ strtolower( $l['country'] . '|' . $l['region'] . '|' . $l['city'] ) ] ?? 0;
		if ( $n && '' !== $l['city_slug'] ) {
			$out[] = array( $l['city'], $l['region'], $rel( $l['country_slug'] . '/' . $l['region_slug'] . '/' . $l['city_slug'] ), $n, 1, $l['country'] );
		}
	}
	// 1.5.55: places in Wales, Scotland and Northern Ireland without a page of their own, and the aliases.
	$key = function ( $name, $country ) { return implode( ' ', ukfd_fz_tokens( $name, true ) ) . '|' . $country; };
	$at  = array(); // name|country => row index (pages win; then towns, then council areas)
	foreach ( $out as $i => $a ) {
		$k = $key( $a[0], $a[5] );
		if ( ! isset( $at[ $k ] ) ) {
			$at[ $k ] = $i;
		}
	}
	$alias = array();
	$gz    = function_exists( 'ukfd_uk_places' ) ? ukfd_uk_places() : array();
	usort( $gz, function ( $x, $y ) { return ( 'town' === $y[1] ) <=> ( 'town' === $x[1] ); } );
	foreach ( $gz as $g ) { // [name, kind, parent, country, lat, lon, aliases]
		$k = $key( $g[0], $g[3] );
		if ( ! isset( $at[ $k ] ) ) {
			$at[ $k ] = count( $out );
			$out[]    = array( $g[0], (string) $g[2], '', (int) ( $g[7] ?? 25 ), 3, $g[3], (float) $g[4], (float) $g[5] );
		} elseif ( 'town' === $g[1] && function_exists( 'ukfd_near_mi' ) ) {
			// 1.5.71: a second town of the same name in the same nation (Richmond, Greater London and Richmond, North
			// Yorkshire; Newport, Shropshire beside the Newport, Isle of Wight town page) is its own row, so it can be offered.
			$ex = $out[ $at[ $k ] ];
			$ep = 3 === (int) $ex[4] ? array( (float) $ex[6], (float) $ex[7] ) : ( 1 === (int) $ex[4] && function_exists( 'ukfd_near_lm' ) ? ukfd_near_lm( $ex[0], $ex[1], $ex[5] ) : null );
			if ( $ep && in_array( (int) $ex[4], array( 1, 3 ), true ) && ukfd_near_mi( $ep[0], $ep[1], (float) $g[4], (float) $g[5] ) > 15 ) {
				$out[] = array( $g[0], (string) $g[2], '', (int) ( $g[7] ?? 25 ), 3, $g[3], (float) $g[4], (float) $g[5] );
			}
		}
		foreach ( (array) ( $g[6] ?? array() ) as $al ) {
			$alias[] = array( $al, $at[ $k ], $g[3] );
		}
	}
	foreach ( ukfd_sp_area_aliases() as $al => $to ) { // countries and NI counties ("NI", "Cymru", "Co. Fermanagh")
		$alias[] = array( $al, $at[ $key( $to[0], $to[1] ) ] ?? null, $to[1] );
	}
	foreach ( $alias as $al ) {
		$k = $key( $al[0], $al[2] );
		if ( null === $al[1] ) {
			continue; // no target (no venues there yet)
		}
		$t = $out[ $al[1] ];
		// 1.5.59: NI short county aliases beat a same-named town/place row ("Antrim" town vs County Antrim).
		if ( isset( $at[ $k ] ) ) {
			$exist = $out[ $at[ $k ] ];
			if ( ukfd_sp_area_rank( $t ) >= ukfd_sp_area_rank( $exist ) ) {
				continue; // existing row is equal or better (country/county/town page)
			}
			// Replace the weaker row's slot in the name map with an alias pointing at the county.
			$at[ $k ] = count( $out );
			$out[]    = array( $al[0], $t[1], $t[2], $t[3], $t[4], $t[5], $t[6] ?? null, $t[7] ?? null, $t[0], $al[1] );
			continue;
		}
		$at[ $k ] = count( $out );
		$out[]    = array( $al[0], $t[1], $t[2], $t[3], $t[4], $t[5], $t[6] ?? null, $t[7] ?? null, $t[0], $al[1] );
	}
	return $out;
}
/** 1.5.57: alias => array( target name, country ). Country typos, Ireland→NI, NI county forms, Welsh names. "Derry"/"Londonderry" alone stay the city (gazetteer). */

/** 1.5.59: bare NI county tokens that must resolve to the county hub (not a same-named town). */
function ukfd_sp_ni_short_counties() {
	return array(
		'down' => 'County Down',
		'antrim' => 'County Antrim',
		'armagh' => 'County Armagh',
		'tyrone' => 'County Tyrone',
		'fermanagh' => 'County Fermanagh',
	);
}
function ukfd_sp_area_aliases() {
	$ni = 'Northern Ireland';
	$derry = 'County Derry / Londonderry';
	$w = 'Wales';
	$s = 'Scotland';
	$e = 'England';
	return array(
		'NI'                  => array( $ni, $ni ),
		'N Ireland'           => array( $ni, $ni ),
		'N. Ireland'          => array( $ni, $ni ),
		'Norn Iron'           => array( $ni, $ni ),
		'Ireland'             => array( $ni, $ni ),
		'Northern Irland'     => array( $ni, $ni ),
		'Nothern Ireland'     => array( $ni, $ni ),
		'Northen Ireland'     => array( $ni, $ni ),
		'Nortern Ireland'     => array( $ni, $ni ),
		'Northern Ireleand'   => array( $ni, $ni ),
		'Northern Irelands'   => array( $ni, $ni ),
		'Nothren Ireland'     => array( $ni, $ni ),
		'Scottland'           => array( $s, $s ),
		'Scotalnd'            => array( $s, $s ),
		'Scotand'             => array( $s, $s ),
		'Scotladn'            => array( $s, $s ),
		'Walse'               => array( $w, $w ),
		'Walesa'              => array( $w, $w ),
		'Waels'               => array( $w, $w ),
		'Engand'              => array( $e, $e ),
		'Englnd'              => array( $e, $e ),
		'Engalnd'             => array( $e, $e ),
		'Enlgand'             => array( $e, $e ),
		'Cymru'               => array( $w, $w ),
		'Alba'                => array( $s, $s ),
		'Antrim'              => array( 'County Antrim', $ni ),
		'Co Antrim'           => array( 'County Antrim', $ni ),
		'Co. Antrim'          => array( 'County Antrim', $ni ),
		'Antrimm'             => array( 'County Antrim', $ni ),
		'Armagh'              => array( 'County Armagh', $ni ),
		'Co Armagh'           => array( 'County Armagh', $ni ),
		'Co. Armagh'          => array( 'County Armagh', $ni ),
		'Down'                => array( 'County Down', $ni ),
		'Co Down'             => array( 'County Down', $ni ),
		'Co. Down'            => array( 'County Down', $ni ),
		'Fermanagh'           => array( 'County Fermanagh', $ni ),
		'Co Fermanagh'        => array( 'County Fermanagh', $ni ),
		'Co. Fermanagh'       => array( 'County Fermanagh', $ni ),
		'Fermanaugh'          => array( 'County Fermanagh', $ni ),
		'Tyrone'              => array( 'County Tyrone', $ni ),
		'Co Tyrone'           => array( 'County Tyrone', $ni ),
		'Co. Tyrone'          => array( 'County Tyrone', $ni ),
		'County Londonderry'  => array( $derry, $ni ),
		'Co Londonderry'      => array( $derry, $ni ),
		'Co. Londonderry'     => array( $derry, $ni ),
		'County Derry'        => array( $derry, $ni ),
		'Co Derry'            => array( $derry, $ni ),
		'Co. Derry'           => array( $derry, $ni ),
		'Ynys Mon'            => array( 'Isle of Anglesey', $w ),
		'Ynys Môn'            => array( 'Isle of Anglesey', $w ),
		'Anglesey'            => array( 'Isle of Anglesey', $w ),
		'Caerdydd'            => array( 'Cardiff', $w ),
		'Abertawe'            => array( 'Swansea', $w ),
		'Gwwynedd'            => array( 'Gwynedd', $w ),
		'Gwyned'              => array( 'Gwynedd', $w ),
		'Highlands'           => array( 'Highland', $s ),
	);
}
/** 1.5.55: gazetteer rows [name, kind, parent, country, lat, lon, aliases] (inc/data/uk-places-nations.php). */
function ukfd_uk_places() {
	static $d = null;
	if ( null === $d ) {
		$f = UKFD_DIR . '/inc/data/uk-places-nations.php';
		$d = is_file( $f ) ? (array) include $f : array();
	}
	return $d;
}
/** 1.5.55: rank for sorting areas: country, county, town page, place without a page. */
function ukfd_sp_area_rank( $a ) {
	return array( 1, 2, 0, 3 )[ (int) $a[4] ] ?? 4;
}
/** 1.5.55: where an area row leads: its page, or for a place without one a search within 25 miles of it (with $args). */
function ukfd_sp_area_url( $a, $args = array() ) {
	if ( '' !== (string) $a[2] ) {
		return home_url( $a[2] );
	}
	return add_query_arg( array_merge( array( 'geodir_search' => 1, 'stype' => 'gd_place', 's' => '', 'snear' => rawurlencode( ( $a[8] ?? $a[0] ) . ( '' !== (string) $a[1] ? ', ' . $a[1] : '' ) ), 'sgeo_lat' => round( (float) $a[6], 4 ), 'sgeo_lon' => round( (float) $a[7], 4 ), 'dist' => (int) $a[3] ?: 25 ), $args ), ukfd_search_url() );
}
/** 1.5.55: "Gwynedd, Wales" style context for an area row (county / parent and the nation outside England). */
function ukfd_sp_area_where( $a ) {
	$bits = array();
	if ( 2 !== (int) $a[4] && '' !== (string) $a[1] ) {
		$bits[] = $a[1];
	}
	if ( 2 !== (int) $a[4] && 'England' !== $a[5] ) {
		$bits[] = $a[5];
	}
	return implode( ', ', $bits );
}
/** 1.5.55: what kind of page / search an area row is, in words. */
function ukfd_sp_area_kind( $a ) {
	switch ( (int) $a[4] ) {
		case 2:
			return 'Country';
		case 0:
			return ucfirst( ukfd_area_word( $a[5], false ) );
		case 1:
			return 'Town';
		default:
			return 'Place';
	}
}

/**
 * The index as sent to the browser: lakes without their word lists (fuzzy.js rebuilds them from the name and lg), and
 * areas as [name, county row index or -1, slug (0 = the name in lower case with hyphens), venues] with the path base in ab.
 */
function ukfd_sp_js_index( $idx ) {
	if ( empty( $idx['l'] ) && empty( $idx['a'] ) ) {
		return $idx;
	}
	$idx['l'] = array_map( function ( $e ) { return array( $e[0], $e[1], ( $e[3] ?? $e[1] ) === $e[1] ? 0 : $e[3] ); }, $idx['l'] ?? array() );
	// 1.5.55: all four nations. Countries [name, -2, slug|0, venues]; counties [name, -1, slug|0, venues(, country row
	// when not England)]; towns [name, county row, slug|0, venues]; places without a page [name, -3, parent, 0, lat, lon,
	// country row] (venues = the search radius); aliases [alias, -4, target row]. Paths are ab + country / county / town slugs.
	$base = trailingslashit( wp_make_link_relative( home_url( user_trailingslashit( 'location' ) ) ) );
	$a    = array();
	$map  = array(); // server row => browser row
	$crow = array(); // country name => row
	$krow = array(); // country|county => row
	$sl   = function ( $name, $slug ) { return str_replace( ' ', '-', ukfd_fz_norm( $name ) ) === $slug ? 0 : $slug; };
	foreach ( $idx['a'] ?? array() as $i => $e ) {
		if ( isset( $e[8] ) ) {
			continue; // aliases last
		}
		$parts = explode( '/', trim( substr( untrailingslashit( (string) $e[2] ), strlen( $base ) - 1 ), '/' ) );
		if ( 2 === $e[4] ) {
			$crow[ $e[0] ] = $map[ $i ] = count( $a );
			$a[]           = array( $e[0], -2, $sl( $e[0], $parts[0] ), $e[3] );
		} elseif ( 0 === $e[4] && isset( $crow[ $e[5] ] ) ) {
			$krow[ $e[5] . '|' . $e[0] ] = $map[ $i ] = count( $a );
			$row = array( $e[0], -1, $sl( $e[0], $parts[1] ?? '' ), $e[3] );
			if ( 'England' !== $e[5] ) {
				$row[] = $crow[ $e[5] ];
			}
			$a[] = $row;
		} elseif ( 1 === $e[4] && isset( $krow[ $e[5] . '|' . $e[1] ] ) ) {
			$map[ $i ] = count( $a );
			$a[]       = array( $e[0], $krow[ $e[5] . '|' . $e[1] ], $sl( $e[0], $parts[2] ?? '' ), $e[3], (int) ( $idx['an'][ $i ] ?? 0 ) ); // 1.6.26: [4] = other venues within 10 miles
		} elseif ( 3 === $e[4] ) {
			$map[ $i ] = count( $a );
			$a[]       = array( $e[0], -3, $e[1], $e[3], round( $e[6], 3 ), round( $e[7], 3 ), $crow[ $e[5] ] ?? -1 );
		}
	}
	foreach ( $idx['a'] ?? array() as $e ) {
		if ( isset( $e[8], $map[ $e[9] ] ) ) {
			$a[] = array( $e[0], -4, $map[ $e[9] ] );
		}
	}
	$idx['a']  = $a;
	unset( $idx['an'] );
	$idx['nbm'] = defined( 'UKFD_NB_MILES' ) ? UKFD_NB_MILES : 10;
	$idx['ab'] = $base;
	$idx['su'] = wp_make_link_relative( ukfd_search_url() );
	// Search synonyms for the suggestions: [[queries], label, type page path, venues].
	$sy = array();
	foreach ( array_unique( ukfd_sp_synonyms() ) as $type ) {
		$ti = array_search( $type, $idx['t'], true );
		if ( false === $ti || 'Trout fishery' !== $type ) {
			continue;
		}
		$n = 0;
		foreach ( $idx['r'] as $row ) {
			$n += $row[5] === $ti ? 1 : 0;
		}
		$sy[] = array( array_keys( ukfd_sp_synonyms(), $type, true ), 'Trout fisheries', wp_make_link_relative( ukfd_links()['trout'] ), $n );
	}
	$idx['sy'] = $sy;
	return $idx;
}

/* ---------- 1. Lake-name matching (same rules as lakeSearch() in assets/js/fuzzy.js) ---------- */

/** Word match for lake names: exact, prefix of the last typed word (suggestions), or one slip in a word of 6+ letters. */
function ukfd_sp_wmatch( $t, $w, $prefix ) {
	if ( $t === $w ) {
		return true;
	}
	$lt = strlen( $t );
	$lw = strlen( $w );
	if ( $prefix && $lt >= 3 && $lw > $lt && 0 === strncmp( $w, $t, $lt ) ) {
		return true;
	}
	return $lt >= 6 && $t[0] === $w[0] && abs( $lt - $lw ) <= 1 && ukfd_fz_osa( $t, $w, 1 ) <= 1;
}

/** Venues with a lake named by the query: row index => [lake names]. Empty when more than 6 venues would match. */
function ukfd_sp_lake_match( $q, $suggest = false ) {
	$idx = ukfd_search_index();
	if ( empty( $idx['l'] ) ) {
		return array();
	}
	$G  = array_flip( $idx['lg'] );
	$qt = ukfd_fz_tokens( $q );
	$qc = array_values( array_filter( $qt, function ( $t ) use ( $G ) { return ! isset( $G[ $t ] ); } ) );
	$nq = count( $qc );
	$suggest = $suggest && $qc && end( $qt ) === end( $qc ); // a prefix only for the word still being typed
	if ( ! $nq || $nq > 4 || ! array_filter( $qc, function ( $t ) use ( $suggest ) { return strlen( $t ) >= ( $suggest ? 3 : 4 ); } ) ) {
		return array();
	}
	$L = $idx['l'];
	if ( ! $suggest ) { // only lakes with a word the query can match (same rule as ukfd_sp_wmatch without prefixes)
		$VD = ukfd_sp_vdata();
		$ci = array();
		foreach ( $qc as $t ) {
			foreach ( $VD['lw'][ $t ] ?? array() as $i ) {
				$ci[ $i ] = 1;
			}
			if ( strlen( $t ) >= 6 ) {
				foreach ( $VD['ll'][ $t[0] ] ?? array() as $w ) {
					$w = (string) $w;
					if ( $w !== $t && ukfd_sp_wmatch( $t, $w, false ) ) {
						foreach ( $VD['lw'][ $w ] as $i ) {
							$ci[ $i ] = 1;
						}
					}
				}
			}
		}
		ksort( $ci );
		$L = array_intersect_key( $L, $ci );
	}
	$out = array();
	foreach ( $L as $e ) {
		$lc = explode( ' ', $e[2] );
		$ok = true;
		foreach ( $lc as $w ) { // every distinctive word of the lake name is typed
			$hit = false;
			foreach ( $qc as $i => $t ) {
				if ( ukfd_sp_wmatch( $t, $w, $suggest && $i === $nq - 1 ) ) {
					$hit = true;
					break;
				}
			}
			if ( ! $hit ) {
				$ok = false;
				break;
			}
		}
		if ( ! $ok ) {
			continue;
		}
		$vt = null;
		foreach ( $qc as $i => $t ) { // and every typed word is in the lake name, the venue name or its town
			$p   = $suggest && $i === $nq - 1;
			$hit = false;
			foreach ( $lc as $w ) {
				if ( ukfd_sp_wmatch( $t, $w, $p ) ) {
					$hit = true;
					break;
				}
			}
			if ( ! $hit ) {
				if ( null === $vt ) {
					$row = $idx['r'][ $e[0] ];
					$vt  = array_merge( ukfd_fz_tokens( $row[1] ), ukfd_fz_tokens( $row[2] ) );
				}
				foreach ( $vt as $w ) {
					if ( $t === $w || ( $p && strlen( $t ) >= 2 && 0 === strpos( $w, $t ) ) ) {
						$hit = true;
						break;
					}
				}
			}
			if ( ! $hit ) {
				$ok = false;
				break;
			}
		}
		if ( $ok ) {
			$out[ $e[0] ][] = $e[1];
		}
	}
	if ( count( $out ) > 6 ) {
		return array();
	}
	// "brasenose two": of Brasenose One / Brasenose Two, keep the names that contain every typed word.
	foreach ( $out as $ri => $names ) {
		$full = array_values( array_filter( $names, function ( $n ) use ( $qt ) { return ! array_diff( $qt, ukfd_fz_tokens( $n ) ); } ) );
		if ( $full ) {
			$out[ $ri ] = $full;
		}
	}
	return $out;
}

/* ---------- 3. Typo-forgiving venue names ---------- */

/** Every word the matcher knows (venue names, towns, counties, outward codes, types, lake names, common search words). Cached per index version. */
function ukfd_sp_vocab() {
	return ukfd_sp_vdata()['t'];
}
/**
 * The cached word tables (once per request): t = known words, n = venue-name word => rows, nl / tl = those words by
 * first and by second letter (so a close-spelling check skips most words), an = area names normalised, lw = lake
 * word => lake entries, ll = lake words by first letter.
 */
function ukfd_sp_vdata() {
	static $mem = null;
	$idx = ukfd_search_index();
	if ( null !== $mem && $mem['v'] === $idx['v'] ) {
		return $mem;
	}
	$fc = ukfd_fc_get( 'spv', $idx['v'] . 'k5' );
	if ( $fc && ( $fc['v'] ?? '' ) === $idx['v'] && 5 === ( $fc['k'] ?? 0 ) ) {
		return $mem = $fc;
	}
	$c = get_transient( 'ukfd_sp_vocab' );
	if ( ! is_array( $c ) || ( $c['v'] ?? '' ) !== $idx['v'] || 5 !== ( $c['k'] ?? 0 ) ) {
		$set = array();
		$add = function ( $s ) use ( &$set ) {
			foreach ( ukfd_fz_tokens( $s, true ) as $w ) {
				$set[ $w ] = 1;
			}
		};
		$np = array(); // venue-name word => row indices (typo matching)
		foreach ( $idx['r'] as $ri => $row ) {
			foreach ( ukfd_fz_tokens( $row[1] ) as $w ) {
				$np[ $w ][] = $ri;
			}
			$add( $row[1] );
			$add( $row[2] );
			if ( '' !== $row[4] ) {
				$set[ strtolower( $row[4] ) ] = 1;
			}
		}
		array_map( $add, $idx['c'] );
		array_map( $add, $idx['t'] );
		foreach ( $idx['l'] ?? array() as $e ) {
			$add( $e[1] );
		}
		foreach ( $idx['a'] ?? array() as $a ) {
			$add( $a[0] );
		}
		$add( implode( ' ', array_keys( ukfd_species_options() ) ) . ' ' . implode( ' ', ukfd_species_options() ) );
		$add( 'night fishing fishery fisheries day ticket tickets walk up prebook pre book members club clubs association coarse match matches lake lakes pond ponds pool pools river rivers canal canals reservoir reservoirs near me cheap free venue venues swim swims peg pegs disabled access parking toilets toilet cafe shop tackle camping holiday holidays lodge lodges accommodation accomodation hostel hostels glamping break breaks dog dogs kids junior juniors family syndicate stay specimen pleasure fly game trout' );
		$by = function ( $words ) {
			$o = array( array(), array() );
			foreach ( $words as $w ) {
				$w = (string) $w;
				if ( isset( $w[1] ) ) {
					$o[0][ $w[0] ][] = $w;
					$o[1][ $w[1] ][] = $w;
				}
			}
			return $o;
		};
		$an = array();
		foreach ( $idx['a'] ?? array() as $i => $a ) {
			$an[ $i ] = implode( ' ', ukfd_fz_tokens( $a[0], true ) );
		}
		$lw = array();
		$ll = array();
		foreach ( $idx['l'] ?? array() as $i => $e ) {
			foreach ( array_unique( explode( ' ', (string) $e[2] ) ) as $w ) {
				if ( '' !== $w ) {
					$lw[ $w ][] = $i;
					$ll[ $w[0] ][ $w ] = 1;
				}
			}
		}
		$c = array( 'v' => $idx['v'], 'k' => 5, 't' => $set, 'n' => $np, 'nl' => $by( array_keys( $np ) ), 'tl' => $by( array_keys( $set ) ), 'an' => $an, 'lw' => $lw, 'll' => array_map( 'array_keys', $ll ), 'rn' => array_map( function ( $row ) { return ' ' . ukfd_fz_norm( $row[1] ) . ' '; }, $idx['r'] ) );
		set_transient( 'ukfd_sp_vocab', $c, DAY_IN_SECONDS );
	}
	ukfd_fc_put( 'spv', $idx['v'] . 'k5', $c );
	return $mem = $c;
}
/** Venue-name word => row indices (loaded with ukfd_sp_vocab()). */
function ukfd_sp_name_postings() {
	return ukfd_sp_vdata()['n'];
}
/** Words from a ukfd_sp_vdata() letter table that could be close to $t (same first or second letter). */
function ukfd_sp_cands( $tab, $t ) {
	if ( ! isset( $t[1] ) ) {
		return array();
	}
	return array_unique( array_merge( $tab[0][ $t[0] ] ?? array(), $tab[1][ $t[1] ] ?? array() ) );
}
/** Cheap pre-check before the edit distance: similar length and the same first or second letter. */
function ukfd_sp_near( $t, $w ) {
	return abs( strlen( $t ) - strlen( $w ) ) <= 2 && isset( $w[1] ) && ( $t[0] === $w[0] || $t[1] === $w[1] );
}

/**
 * Close spellings of venue names: array( array( post ID => score ), corrected query or '' ).
 * Each unknown word must be close (ukfd_fz_sim >= 0.6) to a word in the venue name; every known word must be in the
 * venue's name or town. A correction that is a county or town name adds no venues (the no-results page offers it).
 */
function ukfd_sp_typo_match( $q ) {
	$none = array( array(), '' );
	$qt   = ukfd_fz_tokens( $q );
	if ( ! $qt || count( $qt ) > 5 ) {
		return $none;
	}
	$V   = ukfd_sp_vocab();
	$unk = array_values( array_unique( array_filter( $qt, function ( $t ) use ( $V ) { return ! isset( $V[ $t ] ); } ) ) );
	if ( ! $unk ) {
		return $none; // every word is known: the normal search handles it
	}
	foreach ( $unk as $t ) {
		if ( strlen( $t ) < 4 || preg_match( '/\d/', $t ) ) {
			return $none;
		}
	}
	$VD   = ukfd_sp_vdata();
	$NP   = $VD['n'];
	$idx  = ukfd_search_index();
	$cand = null;
	$bestw = array();
	foreach ( $unk as $t ) {
		$hit = array(); // row => [sim, word]
		foreach ( ukfd_sp_cands( $VD['nl'], $t ) as $w ) {
			if ( ! ukfd_sp_near( $t, $w ) ) {
				continue;
			}
			$s = ukfd_fz_sim( $t, $w );
			if ( $s < 0.6 ) {
				continue;
			}
			foreach ( $NP[ $w ] as $ri ) {
				if ( ! isset( $hit[ $ri ] ) || $s > $hit[ $ri ][0] ) {
					$hit[ $ri ] = array( $s, $w );
				}
			}
		}
		$bestw[ $t ] = $hit;
		$cand        = null === $cand ? array_keys( $hit ) : array_values( array_intersect( $cand, array_keys( $hit ) ) );
		if ( ! $cand ) {
			return $none;
		}
	}
	$known = array_values( array_diff( $qt, $unk ) );
	$score = array();
	foreach ( $cand as $ri ) {
		$row = $idx['r'][ $ri ];
		$vt  = array_flip( array_merge( ukfd_fz_tokens( $row[1] ), ukfd_fz_tokens( $row[2] ) ) );
		$sum = 0.0;
		foreach ( $known as $t ) {
			if ( ! isset( $vt[ $t ] ) ) {
				continue 2;
			}
			$sum += 1;
		}
		foreach ( $unk as $t ) {
			$sum += $bestw[ $t ][ $ri ][0];
		}
		$score[ $ri ] = round( $sum / count( $qt ), 3 );
	}
	if ( ! $score ) {
		return $none;
	}
	arsort( $score );
	$top = reset( $score );
	$out = array();
	$fix = array();
	foreach ( $score as $ri => $sc ) {
		if ( $sc < $top - 0.08 || count( $out ) >= 3 ) {
			break;
		}
		$out[ (int) $idx['r'][ $ri ][0] ] = $sc;
		foreach ( $unk as $t ) {
			$fix[ $t ] = $fix[ $t ] ?? $bestw[ $t ][ $ri ][1];
		}
	}
	$fixq = implode( ' ', array_map( function ( $t ) use ( $fix ) { return $fix[ $t ] ?? $t; }, $qt ) );
	if ( ukfd_sp_area_match( $fixq, false, 1 ) && 1 === ukfd_sp_area_match( $fixq, false, 1 )[0][1] ) {
		return $none; // "essexx" -> Essex: a place, not a venue name
	}
	return array( $out, $fixq );
}

/** Spelling correction for any query (no-results page): each unknown word -> the closest known word; '' when nothing changes. */
function ukfd_sp_spell( $q ) {
	$qt = ukfd_fz_tokens( $q, true );
	if ( ! $qt || count( $qt ) > 6 ) {
		return '';
	}
	$V   = ukfd_sp_vocab();
	$out = array();
	$chg = false;
	foreach ( $qt as $t ) {
		if ( isset( $V[ $t ] ) || strlen( $t ) < 4 || preg_match( '/\d/', $t ) ) {
			$out[] = $t;
			continue;
		}
		$best = 0.0;
		$bw   = '';
		foreach ( ukfd_sp_cands( ukfd_sp_vdata()['tl'], $t ) as $w ) {
			$w = (string) $w;
			if ( ! ukfd_sp_near( $t, $w ) ) {
				continue;
			}
			$s = ukfd_fz_sim( $t, $w );
			if ( $s > $best || ( $s === $best && '' !== $bw && strlen( $w ) < strlen( $bw ) ) ) {
				$best = $s;
				$bw   = $w;
			}
		}
		if ( $best >= 0.6 ) {
			$out[] = $bw;
			$chg   = true;
		} else {
			$out[] = $t;
		}
	}
	return $chg ? implode( ' ', $out ) : '';
}

/**
 * Search synonyms (search only; no labels change): these whole queries also find every venue of a type.
 * 'game', 'game fishing', 'fly fishing' and 'trout' => the Trout fishery venues (the same set as the Trout menu link).
 */
function ukfd_sp_synonyms() {
	return array(
		'game'         => 'Trout fishery',
		'game fishing' => 'Trout fishery',
		'fly fishing'  => 'Trout fishery',
		'trout'        => 'Trout fishery',
	);
}
/** Venue IDs for a synonym query (from the cached index: no extra database query), else empty. */
function ukfd_sp_synonym_ids( $kw ) {
	$type = ukfd_sp_synonyms()[ implode( ' ', ukfd_fz_tokens( $kw, true ) ) ] ?? '';
	if ( '' === $type ) {
		return array();
	}
	$idx = ukfd_search_index();
	$ti  = array_search( $type, $idx['t'], true );
	if ( false === $ti ) {
		return array();
	}
	$ids = array();
	foreach ( $idx['r'] as $row ) {
		if ( $row[5] === $ti ) {
			$ids[ (int) $row[0] ] = 1;
		}
	}
	return $ids;
}

/** Extra venues for a keyword search: lake-name, typo and synonym matches (memoised per request). */
function ukfd_kw_extra( $kw ) {
	static $memo = array();
	$kw = trim( preg_replace( '/\s+/', ' ', (string) $kw ) );
	if ( isset( $memo[ $kw ] ) ) {
		return $memo[ $kw ];
	}
	$r = array( 'lake' => array(), 'river' => array(), 'typo' => array(), 'fix' => '', 'syn' => array(), 'addr' => array(), 'near' => array() );
	if ( '' !== $kw && mb_strlen( $kw ) <= 60 && ! ukfd_pc_parse( $kw ) ) {
		if ( function_exists( 'ukfd_nt_ids' ) ) { // 1.6.0 NEARBY-TOWNS: town in the address, then in nearby_towns
			$nt        = ukfd_nt_ids( $kw );
			$r['addr'] = array_fill_keys( $nt['addr'], 1 );
			$r['near'] = array_fill_keys( $nt['near'], 1 );
		}
		$r['syn'] = ukfd_sp_synonym_ids( $kw );
		$idx      = ukfd_search_index();
		foreach ( ukfd_sp_lake_match( $kw ) as $ri => $names ) {
			$r['lake'][ (int) $idx['r'][ $ri ][0] ] = $names;
		}
		$r['river'] = ukfd_sp_river_match( $kw, $idx ); // 1.6.40 RIVERS
		$rfix       = ukfd_sp_river_fix( $kw );
		if ( $r['river'] && '' !== $rfix ) { // 1.6.42 (REVIEW-1641 SHOULD-7): a close spelling of a river is the river, not "Frant Lakes"
			$r['typo'] = array_fill_keys( array_keys( $r['river'] ), 1 );
			$r['fix']  = $rfix;
		} elseif ( ! $r['syn'] ) { // a synonym is not a misspelling ("game" is not "gate")
			list( $r['typo'], $r['fix'] ) = ukfd_sp_typo_match( $kw );
		}
	}
	return $memo[ $kw ] = $r;
}
/**
 * 1.6.40 RIVERS: venues on a named river ("Trent", "river severn", "trent carp"): every distinctive word of the
 * search (not river / fishing / carp ...) must be a word of the venue's river_name (search index idx.rv). id => river.
 */
function ukfd_sp_river_match( $kw, $idx ) {
	if ( empty( $idx['rv'] ) ) {
		return array();
	}
	$skip = array_flip( array( 'river', 'rivers', 'the', 'fishing', 'fish', 'carp', 'stretch', 'stretches', 'on', 'of', 'in', 'near', 'day', 'ticket', 'tickets', 'and' ) );
	$q    = array_values( array_filter( ukfd_fz_tokens( $kw ), function ( $w ) use ( $skip ) { return ! isset( $skip[ $w ] ) && strlen( $w ) >= 3; } ) );
	if ( ! $q ) {
		return array();
	}
	$q   = array_map( function ( $w ) { return ukfd_sp_river_fuzzy( $w ) ?: $w; }, $q ); // 1.6.42: "Trant" -> trent, "Tems" -> thames
	$hit = array();
	foreach ( $idx['rv'] as $i => $name ) {
		$t = array_flip( ukfd_fz_tokens( $name ) );
		if ( ! array_diff( $q, array_keys( $t ) ) ) {
			$hit[ $i ] = $name;
		}
	}
	$out = array();
	if ( $hit ) {
		foreach ( $idx['r'] as $row ) {
			if ( isset( $row[7], $hit[ $row[7] ] ) ) {
				$out[ (int) $row[0] ] = $hit[ $row[7] ];
			}
		}
	}
	return $out;
}
/**
 * 1.6.42 (REVIEW-1641 SHOULD-7): close spelling of a river name word ("trant" -> "trent", "tems" -> "thames",
 * "seven" -> "severn") or '' . Compares consonant skeletons (th = t, doubled letters once) and allows one edit on
 * words of 5+ letters. Only words that are not themselves a venue, town or county word are corrected.
 */
function ukfd_sp_river_words() {
	static $w = null;
	if ( null === $w ) {
		$w    = array();
		$idx  = ukfd_search_index();
		$skip = array_flip( array( 'river', 'navigation', 'canal', 'brook', 'water', 'channel', 'flood', 'relief', 'great', 'little', 'and', 'the', 'drain', 'cut' ) );
		foreach ( array_unique( (array) ( $idx['rv'] ?? array() ) ) as $name ) {
			foreach ( ukfd_fz_tokens( $name ) as $t ) {
				if ( strlen( $t ) >= 3 && ! isset( $skip[ $t ] ) ) {
					$w[ $t ] = true;
				}
			}
		}
	}
	return $w;
}
function ukfd_sp_skel( $t ) {
	$t = str_replace( array( 'th', 'ph', 'ck' ), array( 't', 'f', 'k' ), strtolower( $t ) );
	$t = preg_replace( '/[aeiouy]/', '', $t );
	return preg_replace( '/(.)\\1+/', '$1', $t );
}
function ukfd_sp_river_fuzzy( $t ) {
	static $memo = array();
	$t = strtolower( (string) $t );
	if ( isset( $memo[ $t ] ) ) {
		return $memo[ $t ];
	}
	$R = ukfd_sp_river_words();
	if ( strlen( $t ) < 4 || isset( $R[ $t ] ) || preg_match( '/[^a-z]/', $t ) ) {
		return $memo[ $t ] = '';
	}
	$V = ukfd_sp_vocab();
	if ( isset( $V[ $t ] ) || isset( ukfd_sp_area_names()[ $t ] ) ) { // a real venue / place word is not a typo
		return $memo[ $t ] = '';
	}
	$best = '';
	$bd   = 9;
	foreach ( array_keys( $R ) as $w ) {
		if ( $t[0] !== $w[0] ) {
			continue;
		}
		$d = levenshtein( $t, $w );
		if ( ukfd_sp_skel( $t ) === ukfd_sp_skel( $w ) && strlen( ukfd_sp_skel( $w ) ) >= 3 ) {
			$d = min( $d, 1 );
		} elseif ( strlen( $t ) < 5 || $d > 1 ) {
			continue;
		}
		if ( $d < $bd ) {
			$bd   = $d;
			$best = $w;
		}
	}
	return $memo[ $t ] = $best;
}
/** The query with its river words corrected ("trant" -> "River Trent"), or '' when nothing was corrected. */
function ukfd_sp_river_fix( $kw ) {
	$hit = false;
	$out = array();
	foreach ( ukfd_fz_tokens( $kw ) as $t ) {
		$f = ukfd_sp_river_fuzzy( $t );
		$hit = $hit || '' !== $f;
		$out[] = '' !== $f ? $f : $t;
	}
	if ( ! $hit ) {
		return '';
	}
	$fix = ucwords( implode( ' ', $out ) );
	return 0 === stripos( $fix, 'river ' ) ? $fix : 'River ' . $fix;
}
/* 1.6.42 (REVIEW-1641 SHOULD-7): a search that names a river lists the venues on that river first ("River Trent" put
   two Trent & Mersey Canal venues above the river). Relevance only: a chosen sort (name, price ...) is left alone.
   Attached after GeoDirectory's pre_get_posts (it removes every posts_orderby filter); runs last, so within the river
   venues the commercial-first order still applies. */
add_action( 'geodir_after_pre_get_posts', function () {
	if ( ! has_filter( 'posts_orderby', 'ukfd_sp_river_first' ) ) {
		add_filter( 'posts_orderby', 'ukfd_sp_river_first', 999, 2 );
	}
} );
function ukfd_sp_river_first( $orderby, $q ) {
	if ( is_admin() || ! $q instanceof WP_Query || ! $q->is_main_query() || ! ( $q->get( 'geodir_search' ) || isset( $_GET['geodir_search'] ) ) ) {
		return $orderby;
	}
	if ( ! in_array( $_REQUEST['sort_by'] ?? '', array( '', 'distance_asc' ), true ) ) {
		return $orderby;
	}
	$ids = array_keys( ukfd_kw_extra( get_search_query( false ) )['river'] ?? array() );
	if ( ! $ids ) {
		return $orderby;
	}
	global $wpdb; // 1.6.43 (REVIEW-1642 #4): real river matches, then other venues, then canal stretches (Trent & Mersey Canal)
	return "CASE WHEN {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ") THEN 0 WHEN {$wpdb->posts}.post_title LIKE '%canal%' THEN 2 ELSE 1 END ASC" . ( '' !== trim( $orderby ) ? ', ' . $orderby : '' );
}
/** 1.6.43 (REVIEW-1642 #4): keep $ids order but move canal stretches (not in $keep, the real river matches) to the end. */
function ukfd_sp_canals_last( $ids, $keep = array() ) {
	if ( ! $ids ) {
		return $ids;
	}
	global $wpdb;
	$canal = array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ") AND post_title LIKE '%canal%'" ) );
	$canal = array_diff( $canal, array_map( 'intval', $keep ) );
	return array_values( array_merge( array_diff( $ids, $canal ), array_intersect( $ids, $canal ) ) );
}
function ukfd_kw_extra_ids( $kw ) {
	$x = ukfd_kw_extra( $kw );
	return array_values( array_unique( array_merge( array_keys( $x['lake'] ), array_keys( $x['river'] ?? array() ), array_keys( $x['typo'] ), array_keys( $x['syn'] ), array_keys( $x['addr'] ?? array() ), array_keys( $x['near'] ?? array() ) ) ) );
}

/* GeoDirectory keyword search: OR the lake / typo venues into the keyword clause (filters, radius and status still apply). */
add_filter( 'geodir_search_better_search_terms_parts', function ( $terms, $s ) {
	if ( is_admin() || ! isset( $_GET['geodir_search'] ) ) {
		return $terms;
	}
	global $wpdb;
	$req = ukfd_kw_required_sql( get_search_query( false ) ); // 1.6.3: every distinctive word must match
	if ( '' !== $req ) {
		$terms = ' OR ' . $req . ' ';
	}
	$ids = ukfd_kw_extra_ids( get_search_query( false ) );
	if ( $ids ) {
		$terms .= " OR {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ';
	}
	return $terms;
}, 10, 2 );


/**
 * 1.6.3 (Damon, 16 Oct 2026): "sandwell council" also listed Walsall, Wandsworth, Northumberland … council waters, because
 * GeoDirectory ORs every word into the name match. Generic words (council, lake, fishery, AA …) are ranking boosts only:
 * a multi-word query needs ALL its distinctive words in the venue name. Only-generic or one-word queries are unchanged.
 * Close spellings, lake names, synonyms and the address / nearby-town venues are still ORed in (ukfd_kw_extra_ids), and
 * GeoDirectory's whole-phrase description and category matches stay.
 */
function ukfd_kw_generic_words() {
	return apply_filters( 'ukfd_kw_generic_words', array( 'council', 'county', 'fishery', 'fisheries', 'lake', 'lakes', 'pool', 'pools', 'pond', 'ponds', 'park', 'angling', 'anglers', 'club', 'ac', 'aa', 'carp', 'the', 'and', 'of', 'at' ) );
}
function ukfd_kw_distinct_words( $kw ) {
	$w = array_values( array_unique( array_filter( preg_split( '/[^\p{L}\p{N}\']+/u', mb_strtolower( (string) $kw ) ), 'strlen' ) ) );
	if ( count( $w ) < 2 ) {
		return array();
	}
	$d = array_values( array_diff( $w, ukfd_kw_generic_words() ) );
	return ( $d && count( $d ) < count( $w ) ) || count( $d ) >= 2 ? $d : array();
}
function ukfd_kw_required_sql( $kw ) {
	$kw = trim( (string) $kw );
	if ( '' === $kw || false !== strpos( $kw, '"' ) || ukfd_pc_parse( $kw ) ) {
		return '';
	}
	$d = ukfd_kw_distinct_words( $kw );
	if ( ! $d ) {
		return '';
	}
	global $wpdb;
	$T   = ukfd_table();
	$and = array();
	foreach ( $d as $w ) {
		$e     = $wpdb->esc_like( $w );
		$and[] = $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_title LIKE %s OR `{$T}`.`_search_title` LIKE %s OR `{$T}`.`_search_title` LIKE %s)", $e . '%', '% ' . $e . '%', '%(' . $e . '%', $e . '%', '% ' . $e . '%' );
	}
	return '(' . implode( ' AND ', $and ) . ')';
}

/** Result card note: "Has a lake called Oxlease Lake". */
function ukfd_sp_lake_note( $pid, $c ) {
	if ( empty( $c['search'] ) || '' === (string) ( $c['kw'] ?? '' ) ) { // cards on venue / location pages have no search context
		return '';
	}
	$names = ukfd_kw_extra( $c['kw'] )['lake'][ (int) $pid ] ?? array();
	if ( ! $names ) {
		return '';
	}
	$names = array_slice( $names, 0, 2 );
	return '<p class="uf-lakehit">' . ukfd_icon( 'lake' ) . '<span>' . ( 1 === count( $names ) ? 'Has a water called ' : 'Has waters called ' ) . '<b>' . implode( '</b> and <b>', array_map( 'esc_html', $names ) ) . '</b></span></p>';
}

/** Above the results: place typo note, synonym note, or venue-name close spellings. */
function ukfd_sp_fix_note( $c ) {
	if ( 1 !== (int) ( $c['paged'] ?? 1 ) ) {
		return '';
	}
	if ( ! empty( $GLOBALS['ukfd_near_fix'] ) ) { // 1.5.70: a close spelling typed in the location box ("Enniskilen")
		return '<p class="uf-fixq">Showing venues near <b>' . esc_html( $GLOBALS['ukfd_near_fix']['to'] ) . '</b> (closest match to “' . esc_html( $GLOBALS['ukfd_near_fix']['from'] ) . '”).</p>';
	}
	$ix = $GLOBALS['ukfd_intent'] ?? null;
	if ( ! empty( $ix['place_fix'] ) ) {
		$from = $ix['place_fix']['from'];
		$to   = $ix['place_fix']['to'];
		if ( ukfd_fz_norm( $from ) !== ukfd_fz_norm( $to ) ) {
			return '<p class="uf-fixq">Showing results for <b>' . esc_html( $to ) . '</b> (from “' . esc_html( $from ) . '”).</p>';
		}
	}
	if ( empty( $c['search'] ) || '' === (string) ( $c['kw'] ?? '' ) ) {
		return '';
	}
	$x = ukfd_kw_extra( $c['kw'] );
	if ( $x['syn'] && 'trout' !== ukfd_fz_norm( $c['kw'] ) ) {
		return '<p class="uf-fixq">Including all ' . esc_html( number_format_i18n( count( $x['syn'] ) ) ) . ' <a href="' . esc_url( ukfd_links()['trout'] ) . '">trout fisheries</a> for “' . esc_html( $c['kw'] ) . '”.</p>';
	}
	if ( ! $x['typo'] || '' === $x['fix'] || ukfd_fz_norm( $x['fix'] ) === ukfd_fz_norm( $c['kw'] ) ) {
		return '';
	}
	return '<p class="uf-fixq">Including close spellings of “' . esc_html( $c['kw'] ) . '”, such as <a href="' . esc_url( add_query_arg( array( 'geodir_search' => 1, 'stype' => 'gd_place', 's' => rawurlencode( $x['fix'] ) ), ukfd_search_url() ) ) . '">' . esc_html( $x['fix'] ) . '</a>.</p>';
}

/* ---------- 6. Areas (towns and counties) ---------- */

/** Areas named by the query: list of [area entry, score], best first. */
function ukfd_sp_area_match( $q, $suggest = false, $max = 3 ) {
	static $memo = array();
	$mk = $q . '|' . (int) $suggest . '|' . $max;
	if ( isset( $memo[ $mk ] ) ) {
		return $memo[ $mk ];
	}
	return $memo[ $mk ] = ukfd_sp_area_match_run( $q, $suggest, $max );
}
function ukfd_sp_area_match_run( $q, $suggest, $max ) {
	$idx = ukfd_search_index();
	$n   = implode( ' ', ukfd_fz_tokens( $q, true ) );
	if ( strlen( $n ) < 3 || empty( $idx['a'] ) ) {
		return array();
	}
	$AN  = ukfd_sp_vdata()['an'];
	$ln  = strlen( $n );
	$out = array();
	foreach ( $idx['a'] as $i => $a ) {
		$an = $AN[ $i ] ?? implode( ' ', ukfd_fz_tokens( $a[0], true ) );
		if ( '' === $an ) {
			continue;
		}
		$s  = 0;
		if ( $an === $n ) {
			$s = 1;
		} elseif ( $suggest && $ln >= 4 && strlen( $an ) > $ln && 0 === strncmp( $an, $n, $ln ) ) {
			$s = 0.9;
		} elseif ( $ln >= 5 && ( $an[0] === $n[0] || ( isset( $an[1], $n[1] ) && $an[1] === $n[1] ) ) && ukfd_fz_osa( $n, $an, $ln >= 7 ? 2 : 1 ) <= ( $ln >= 7 ? 2 : 1 ) ) {
			$s = 0.8;
		}
		if ( $s ) {
			$out[] = array( $a, $s );
		}
	}
	if ( array_filter( $out, function ( $x ) { return 1 === $x[1]; } ) ) {
		$out = array_filter( $out, function ( $x ) { return 1 === $x[1]; } );
	}
	usort( $out, function ( $x, $y ) {
		return $y[1] <=> $x[1] ?: ( ukfd_sp_area_rank( $x[0] ) <=> ukfd_sp_area_rank( $y[0] ) ?: $y[0][3] <=> $x[0][3] ); // 1.5.55: country, county, town, place
	} );
	return array_slice( array_values( $out ), 0, $max );
}

/**
 * Results page, page 1: a card for a country, county or town page whose name is the whole query ("Kent", "Witney", "Wales"),
 * after any club card. 1.5.55: places without a page ("Bangor") get a card that searches within 25 miles of them, with the
 * nation named, so the two Bangors (Gwynedd, Wales and County Down, Northern Ireland) stay apart. $args ride along on those.
 */
function ukfd_sp_area_cards( $kw, $args = array(), $skip = '' ) {
	$hits = array_filter( ukfd_sp_area_match( $kw, false, 3 ), function ( $x ) { return 1 === $x[1]; } );
	if ( ! $hits ) {
		$amb = ukfd_sp_area_ambig();
		foreach ( ukfd_fz_tokens( $kw, true ) as $t ) {
			foreach ( $amb[ $t ] ?? array() as $a ) {
				$hits[] = array( $a, 1 );
			}
		}
	}
	$kn = implode( ' ', ukfd_fz_tokens( $kw, true ) );
	// 1.5.71: no close-spelling card for a real place we do not list ("Brimpton" is not Brampton).
	if ( ! $hits && strlen( $kn ) >= 4 && preg_match( '/^[a-z][a-z \'-]{3,}$/', $kn ) && ! isset( ukfd_sp_area_names()[ $kn ] ) && function_exists( 'ukfd_geocode' ) && ukfd_sp_area_resolve( $kn ) && ukfd_geocode( $kn ) ) {
		return '';
	}
	if ( ! $hits ) { // 1.5.57: unique or ambiguous close spellings ("Enniskilen", "Bangorr")
		$a = ukfd_sp_area_resolve( $kn );
		if ( $a ) {
			$hits[] = array( $a, 0.8 );
		} elseif ( ! empty( $GLOBALS['ukfd_area_fuzzy_ambig'] ) ) {
			foreach ( $GLOBALS['ukfd_area_fuzzy_ambig'] as $row ) {
				$hits[] = array( $row, 0.8 );
			}
		}
	}
	if ( ! $hits ) {
		return '';
	}
	$li = '';
	foreach ( $hits as $h ) {
		$a     = $h[0];
		$where = ukfd_sp_area_where( $a );
		$name  = $a[8] ?? $a[0];
		if ( '' !== $skip && $skip === ukfd_sp_area_url( $a ) ) {
			continue; // the page already shows this place's search
		}
		if ( 3 === (int) $a[4] ) {
			$title = $name . ( '' !== $where ? ', ' . $where : '' ) . ': venues within ' . ( (int) $a[3] ?: 25 ) . ' miles';
			$sub   = 'Search within ' . ( (int) $a[3] ?: 25 ) . ' miles of ' . $name . ( '' !== $where ? ' (' . $where . ')' : '' );
			$cta   = 'Search here ›';
		} else {
			// 1.6.3 (REVIEW-162 S3): "2 venues in Warrington town" (was "Warrington: town page with all 2 venues").
			$title = ( 1 === (int) $a[3] ? '1 venue' : number_format_i18n( $a[3] ) . ' venues' ) . ' in ' . $name . ( 2 === (int) $a[4] ? '' : ' ' . strtolower( ukfd_sp_area_kind( $a ) ) );
			$sub   = 2 === (int) $a[4] ? 'Every venue in ' . $name . ', UK, by ' . ukfd_area_word( $a[5], false ) . ', with a map'
				: ( 1 === (int) $a[4] ? $name . ', ' . $where . ': venues, map and nearby towns' : 'Every venue in ' . $name . ( 'England' !== $a[5] ? ', ' . $a[5] : '' ) . ', by town, with a map' );
			$cta   = 'View area ›';
		}
		$li .= sprintf(
			'<li class="uf-row uf-clubhit uf-areahit"><div class="uf-rh"><span class="uf-ticon" aria-hidden="true">%1$s</span><div class="uf-tt"><div class="uf-top"><h2><a class="uf-rlink" href="%2$s">%3$s</a></h2></div><p class="uf-rloc">%4$s</p></div></div><div class="uf-tags"><span class="uf-chip g">Area</span></div><div class="uf-rf"><span class="uf-vlink" aria-hidden="true">%5$s</span></div></li>',
			ukfd_icon( 'pin' ),
			esc_url( 3 === (int) $a[4] ? ukfd_sp_area_url( $a, $args ) : ukfd_sp_area_url( $a ) ),
			esc_html( $title ),
			esc_html( $sub ),
			esc_html( $cta )
		);
	}
	if ( '' === $li ) {
		return '';
	}
	return '<section class="uf-clubhits uf-areahits" aria-label="Matching ' . ( count( $hits ) > 1 ? 'places' : 'place' ) . '"><ul class="uf-list">' . $li . '</ul></section>';
}

/* ---------- 5. No-results helpers ---------- */

/** Nearest venues to a point (no filters): rows [ID, title, city, county, miles]. */
function ukfd_sp_nearest( $lat, $lon, $n = 4 ) {
	global $wpdb;
	$J = ukfd_join();
	return $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title, d.city, d.county, ( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) ) AS mi FROM $J WHERE d.latitude <> '' AND d.longitude <> '' ORDER BY mi ASC LIMIT %d", $lat, $lat, $lon, $n ), ARRAY_A );
}

/** Most viewed venues in the last 60 days (visitor statistics), topped up with recently updated venues; cached 12 hours. */
function ukfd_sp_popular( $n = 4 ) {
	$c = get_transient( 'ukfd_sp_popular' );
	if ( is_array( $c ) ) {
		return array_slice( $c, 0, $n );
	}
	global $wpdb;
	$J   = ukfd_join();
	$ids = array();
	$vt  = $wpdb->prefix . 'independent_analytics_views';
	$rt  = $wpdb->prefix . 'independent_analytics_resources';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $vt ) ) === $vt ) {
		$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT r.singular_id FROM $vt v JOIN $rt r ON r.id = v.resource_id JOIN {$wpdb->posts} p ON p.ID = r.singular_id AND p.post_type = 'gd_place' AND p.post_status = 'publish' WHERE v.viewed_at >= %s GROUP BY r.singular_id ORDER BY COUNT(*) DESC LIMIT 8", gmdate( 'Y-m-d H:i:s', time() - 60 * DAY_IN_SECONDS ) ) ) );
	}
	if ( count( $ids ) < 8 ) {
		$more = array_map( 'intval', (array) $wpdb->get_col( "SELECT p.ID FROM $J ORDER BY p.post_modified DESC LIMIT 12" ) );
		$ids  = array_slice( array_values( array_unique( array_merge( $ids, $more ) ) ), 0, 8 );
	}
	$rows = array();
	if ( $ids ) {
		$by = array();
		foreach ( $wpdb->get_results( "SELECT p.ID, p.post_title, d.city, d.county FROM $J WHERE p.ID IN (" . implode( ',', $ids ) . ')', ARRAY_A ) as $r ) {
			$by[ (int) $r['ID'] ] = $r;
		}
		foreach ( $ids as $id ) {
			if ( isset( $by[ $id ] ) ) {
				$rows[] = $by[ $id ];
			}
		}
	}
	set_transient( 'ukfd_sp_popular', $rows, 12 * HOUR_IN_SECONDS );
	return array_slice( $rows, 0, $n );
}

/** Empty results: never a dead end. */
function ukfd_sp_no_results( $kw, $c = null ) {
	$kw   = trim( (string) $kw );
	$im   = UKFD_URI . '/assets/img/';
	$secs = '';
	$ambig = ! empty( $GLOBALS['ukfd_intent']['ambig_only'] );
	$surl = function ( $s ) { return add_query_arg( array( 'geodir_search' => 1, 'stype' => 'gd_place', 's' => rawurlencode( $s ) ), ukfd_search_url() ); };
	$li   = function ( $url, $name, $meta ) { return '<li><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' . ( '' !== $meta ? ' <span>' . esc_html( $meta ) . '</span>' : '' ) . '</li>'; };
	if ( '' !== $kw && ! $ambig ) {
		$fix = ukfd_sp_spell( $kw );
		if ( '' !== $fix ) {
			$secs .= '<p class="uf-dymq">Did you mean <a href="' . esc_url( $surl( $fix ) ) . '">' . esc_html( $fix ) . '</a>?</p>';
		}
		$secs .= str_replace( '<h2>Did you mean…?</h2>', '<h2>Venues with a similar name</h2>', ukfd_did_you_mean( $kw ) );
		$areas = ukfd_sp_area_match( $kw, false, 3 );
		if ( ! $areas && '' !== $fix ) {
			$areas = ukfd_sp_area_match( $fix, false, 3 );
		}
		if ( ! $areas ) {
			foreach ( ukfd_fz_tokens( $kw ) as $t ) {
				if ( strlen( $t ) >= 4 ) {
					$areas = array_merge( $areas, ukfd_sp_area_match( $t, false, 2 ) );
				}
			}
			$areas = array_slice( $areas, 0, 3 );
		}
		if ( $areas ) {
			$l = '';
			foreach ( $areas as $a ) {
				$a  = $a[0];
				$w  = ukfd_sp_area_where( $a ); // 1.5.55: every nation; places without a page search within 25 miles
				$l .= $li( ukfd_sp_area_url( $a ), $a[8] ?? $a[0], 3 === (int) $a[4] ? 'Within ' . ( (int) $a[3] ?: 25 ) . ' miles' . ( '' !== $w ? ' · ' . $w : '' ) : ukfd_sp_area_kind( $a ) . ( '' !== $w ? ' in ' . $w : '' ) . ' · ' . ukfd_venues( $a[3] ) );
			}
			$secs .= '<div class="uf-dym"><h2>Places with a similar name</h2><ul>' . $l . '</ul></div>';
		}
	}
	$loc = $c && ! empty( $c['loc'] );
	$vs  = $loc ? ukfd_sp_nearest( $c['lat'], $c['lon'], 4 ) : ukfd_sp_popular( 4 );
	if ( $vs ) {
		$l = '';
		foreach ( $vs as $r ) {
			$meta = implode( ', ', array_filter( array( $r['city'], $r['county'] ) ) );
			if ( $loc ) {
				$meta = ukfd_miles_away( (float) $r['mi'] ) . ( '' !== $meta ? ' · ' . $meta : '' );
			}
			$l .= $li( get_permalink( $r['ID'] ), html_entity_decode( $r['post_title'], ENT_QUOTES ), $meta );
		}
		$h = $loc ? ( '' !== ( $c['near'] ?? '' ) ? 'Nearest venues to ' . $c['near'] : 'Nearest venues to you' ) : 'Popular venues';
		$secs .= '<div class="uf-dym"><h2>' . esc_html( $h ) . '</h2><ul>' . $l . '</ul></div>';
	}
	$links = array();
	if ( $c && ! empty( $c['f'] ) && array_intersect( array_keys( $c['f'] ), array( 'species', 'ticket', 'water', 'night', 'match', 'stay', 'fac', 'acc', 'type', 'le10', 'maxp', 'spec', 'lx', 'book' ) ) ) {
		$links[] = '<a class="uf-btn green" href="' . esc_url( ukfd_listing_url( array( 'species' => null, 'ticket' => null, 'water' => null, 'night' => null, 'match' => null, 'stay' => null, 'fac' => null, 'acc' => null, 'type' => null, 'le10' => null, 'maxp' => null, 'spec' => null, 'lx' => null, 'book' => null ) ) ) . '">Clear filters</a>';
	}
	if ( $loc && isset( $c['dist'] ) && $c['dist'] < 50 ) {
		$links[] = '<a class="uf-btn" href="' . esc_url( ukfd_listing_url( array( 'dist' => 50 ) ) ) . '">Search within 50 miles</a>';
	}
	$links[] = '<a class="uf-btn" href="' . esc_url( ukfd_places_url() ) . '">See all venues</a>';
	$nat = array(); // 1.5.55: browse by area in all four nations
	foreach ( ukfd_countries() as $slug => $name ) {
		if ( ukfd_country_counts()[ $name ] ?? 0 ) {
			$nat[] = '<a href="' . esc_url( ukfd_country_url( $name ) ) . '">' . esc_html( $name ) . '</a>';
		}
	}
	$empty_h = $ambig ? 'Pick one of the places above to see its venues.' : 'No bites here. Try a different spelling or widen your filters.';
	return '<div class="uf-empty uf-nores">'
		. '<img class="uf-mascot" src="' . esc_url( $im . 'mascot-noresults.webp' ) . '" srcset="' . esc_url( $im . 'mascot-noresults.webp' ) . ' 280w, ' . esc_url( $im . 'mascot-noresults-400.webp' ) . ' 400w, ' . esc_url( $im . 'mascot-noresults-2x.webp' ) . ' 560w" sizes="(max-width: 600px) 170px, 200px" width="280" height="316" alt="" decoding="async">'
		. '<div class="uf-nores-t"><p class="uf-nores-h">' . esc_html( $empty_h ) . '</p>'
		. $secs
		. '<p class="uf-nores-links">' . implode( ' ', $links ) . '</p>'
		. ( $nat ? '<p class="uf-nores-nat">Browse by county or council area: ' . implode( ' · ', $nat ) . '</p>' : '' ) . '</div></div>';
}

/* ---------- 4. Quick filter chips ---------- */

/** Toggle links: Night fishing, Day ticket, Walk-up, £10 or less day ticket ($c = listing context; null = plain links to /places/). */
function ukfd_quick_chips( $c = null ) {
	// 1.6.70 review SHOULD-6: while a typed search phrase is in play, hide this row (the "We understood" chips and the filter checkboxes stay).
	if ( $c && ( '' !== ( $c['kw'] ?? '' ) || ! empty( $GLOBALS['ukfd_intent']['orig'] ) ) ) {
		return '';
	}
	$f  = $c ? ( $c['f'] ?? array() ) : array();
	$nt = $c && ! empty( $c['term'] ) && 'night-fishing' === $c['term']->slug;
	$tk = $f['ticket'] ?? '';
	$it = array(
		array( 'night', 'Night fishing', $nt || isset( $f['night'] ), $c ? ( $nt ? ukfd_listing_url( array( 'night' => 'any' ) ) : ukfd_listing_url( array( 'night' => isset( $f['night'] ) ? null : 'yes' ) ) ) : ukfd_places_url( array( 'night' => 'yes' ) ) ),
		array( 'ticket', 'Day ticket', 'day' === $tk, $c ? ukfd_listing_url( array( 'ticket' => 'day' === $tk ? null : 'day' ) ) : ukfd_places_url( array( 'ticket' => 'day' ) ) ),
		array( 'walk', 'Walk-up', 'walk_up' === $tk, $c ? ukfd_listing_url( array( 'ticket' => 'walk_up' === $tk ? null : 'walk_up' ) ) : ukfd_places_url( array( 'ticket' => 'walk_up' ) ) ),
		array( 'card', '£10 or less day ticket', isset( $f['le10'] ), $c ? ukfd_listing_url( array( 'le10' => isset( $f['le10'] ) ? null : 'yes' ) ) : ukfd_places_url( array( 'le10' => 'yes' ) ) ),
	);
	// 1.5.79 (Damon 12 Oct 2026: "If I click near me we then do not have the option to click accommodation"): stay chips.
	// Same filters as the panel and the guides (stay = Accommodation guide rule, roof = Lodges & cabins guide rule,
	// acc=hottub = verified hot_tub field). ukfd_listing_url keeps every other parameter, so a Near me / postcode search
	// keeps its coordinates, radius and distance order.
	$acc = $f['acc'] ?? array();
	// 1.5.80: each stay chip shows how many of the current results match (same location, radius, keyword and filters,
	// because it counts within $c['ids']); a chip with 0 is hidden unless it is already on (so it can be removed).
	$n   = ukfd_stay_chip_counts( $c );
	$stay_items = array();
	if ( isset( $f['stay'] ) ) { // 1.6.16 STAY-SPLIT: "any" only shown to switch an old ?stay=yes link off
		$stay_items[] = array( 'stay', 'bed', 'Any place to stay', isset( $f['stay'] ), $c ? ukfd_listing_url( array( 'stay' => isset( $f['stay'] ) ? null : 'yes' ) ) : ukfd_places_url( array( 'stay' => 'yes' ) ) );
	}
	$stay_items[] = array( 'roof', 'cabin', ukfd_stay_group_label( 'roof' ), isset( $f['roof'] ), $c ? ukfd_listing_url( array( 'roof' => isset( $f['roof'] ) ? null : 'yes' ) ) : ukfd_places_url( array( 'roof' => 'yes' ) ) );
	$stay_items[] = array( 'camp', 'bed', ukfd_stay_group_label( 'camp' ), isset( $f['camp'] ), $c ? ukfd_listing_url( array( 'camp' => isset( $f['camp'] ) ? null : 'yes' ) ) : ukfd_places_url( array( 'camp' => 'yes' ) ) );
	$stay_items[] = array( 'glamp', 'pod', ukfd_stay_group_label( 'glamp' ), isset( $f['glamp'] ), $c ? ukfd_listing_url( array( 'glamp' => isset( $f['glamp'] ) ? null : 'yes' ) ) : ukfd_places_url( array( 'glamp' => 'yes' ) ) ); // 1.6.17 GLAMP
	if ( isset( ukfd_fs_visible( 'acc', ukfd_acc_map(), $acc )['hottub'] ) ) {
		$on   = in_array( 'hottub', $acc, true );
		$na   = $on ? array_diff( $acc, array( 'hottub' ) ) : array_merge( $acc, array( 'hottub' ) );
		$stay_items[] = array( 'tub', 'tub', ukfd_acc_map()['hottub'][0], $on, $c ? ukfd_listing_url( array( 'acc' => $na ? implode( ',', $na ) : null ) ) : ukfd_places_url( array( 'acc' => 'hottub' ) ) );
	}
	// 1.6.17 (review S7): when one stay group is on, the other stay chips count venues with BOTH, so they read "+ …".
	$stay_on = isset( $f['roof'] ) || isset( $f['camp'] ) || isset( $f['glamp'] );
	foreach ( $stay_items as $y ) {
		if ( $stay_on && ! $y[3] && in_array( $y[0], array( 'roof', 'camp', 'glamp' ), true ) ) {
			$y[2] = '+ ' . $y[2];
		}
		if ( null === $n ) { // no result set (e.g. homepage use): plain chip
			$it[] = array( $y[1], $y[2], $y[3], $y[4] );
		} elseif ( $y[3] || $n[ $y[0] ] > 0 ) {
			$it[] = array( $y[1], $y[2] . ' (' . number_format_i18n( $n[ $y[0] ] ) . ')', $y[3], $y[4] );
		}
	}
	// 1.6.40 RIVERS: "River (n)" (water_type river, the same rule as ?water=river and the River option in the filter
	// panel) only when the current results include a river (or the filter is on). Plain chip where there is no result set.
	if ( isset( ukfd_water_options()['river'] ) && ! ( $c && ! empty( $c['term'] ) && 'river-fishing' === $c['term']->slug ) ) { // not on the River category itself
		$rvon = 'river' === ( $f['water'] ?? '' );
		$rvn  = ukfd_river_chip_count( $c );
		if ( null === $rvn ) {
			$it[] = array( 'river', 'River', false, ukfd_places_url( array( 'water' => 'river' ) ) );
		} elseif ( $rvon || $rvn > 0 ) {
			$it[] = array( 'river', 'River (' . number_format_i18n( $rvn ) . ')', $rvon, ukfd_listing_url( array( 'water' => $rvon ? null : 'river' ) ) );
		}
	}
	// 1.6.11 LAKE-EXCLUSIVE: "Lake exclusive (n)" only when the current results include one (or the filter is on);
	// not on the Lake exclusive tag page itself, and not where there is no result set (homepage use).
	if ( $c && function_exists( 'ukfd_lx_chip_count' ) && ! ukfd_lx_is_term( $c ) ) {
		$lxon = isset( $f['lx'] );
		$lxn  = ukfd_lx_chip_count( $c );
		if ( null !== $lxn && ( $lxon || $lxn > 0 ) ) {
			$it[] = array( 'lake', UKFD_LX_LABEL . ' (' . number_format_i18n( $lxn ) . ')', $lxon, ukfd_listing_url( array( 'lx' => $lxon ? null : 'yes' ) ) );
		}
	}
	$h = '';
	foreach ( $it as $x ) {
		$h .= '<a class="uf-qchip' . ( $x[2] ? ' on' : '' ) . '" href="' . esc_url( $x[3] ) . '"' . ( $x[2] ? ' aria-current="true"' : '' ) . '>' . ukfd_icon( $x[0] ) . '<span>' . esc_html( $x[1] ) . '</span>' . ( $x[2] ? '<span class="uf-sr"> (on, select to turn off)</span><span class="x" aria-hidden="true">✓</span>' : '' ) . '</a>';
	}
	// 1.6.17 (review S6): bivvy anglers belong under Night fishing, not Camping.
	// 1.6.70 review SHOULD-5: hide the hint when Night fishing is already on, and no space before the full stop.
	$hint = ( $c && ! $nt && ! isset( $f['night'] ) ) ? '<p class="uf-stayhint">Fishing overnight in your bivvy? Use <a href="' . esc_url( ukfd_listing_url( array( 'night' => 'yes' ) ) ) . '">Night fishing</a>.</p>' : '';
	return '<nav class="uf-qchips" aria-label="Quick filters">' . $h . '</nav>' . $hint;
}

/**
 * 1.5.80: counts for the Accommodation / Lodges & cabins / Hot tub chips within the current result ids (one SUM query,
 * same rules as ukfd_filter_sql; cached 10 minutes by the id list). Null when there is no result set.
 */
/** 1.6.40 RIVERS: how many of the current results are rivers (water_type river); null without a result set. */
function ukfd_river_chip_count( $c ) {
	if ( ! $c || ! isset( $c['ids'] ) ) {
		return null;
	}
	$ids = array_map( 'intval', (array) $c['ids'] );
	if ( ! $ids ) {
		return 0;
	}
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_table() . " WHERE water_type = 'river' AND post_id IN (" . implode( ',', $ids ) . ')' );
}
function ukfd_stay_chip_counts( $c ) {
	if ( ! $c || ! isset( $c['ids'] ) ) {
		return null;
	}
	$ids = array_map( 'intval', (array) $c['ids'] );
	if ( ! $ids ) {
		return array( 'stay' => 0, 'roof' => 0, 'camp' => 0, 'glamp' => 0, 'tub' => 0 );
	}
	sort( $ids );
	$key = 'ukfd_scc3_' . md5( implode( ',', $ids ) );
	$n   = get_transient( $key );
	if ( is_array( $n ) ) {
		return $n;
	}
	global $wpdb;
	$t   = ukfd_table();
	$a   = "REPLACE(LOWER(accommodation_types), ' ', '')";
	$row = $wpdb->get_row( "SELECT SUM(accommodation_types IS NOT NULL AND accommodation_types <> '') AS stay, SUM(" . ukfd_stay_group_sql( '', 'roof' ) . ") AS roof, SUM(" . ukfd_stay_group_sql( '', 'camp' ) . ") AS camp, SUM(" . ukfd_stay_group_sql( '', 'glamp' ) . ") AS glamp, SUM(LOWER(IFNULL(hot_tub, '')) = 'yes') AS tub FROM {$t} WHERE post_id IN (" . implode( ',', $ids ) . ')', ARRAY_A ); // phpcs:ignore -- ints only
	$n   = array( 'stay' => (int) ( $row['stay'] ?? 0 ), 'roof' => (int) ( $row['roof'] ?? 0 ), 'camp' => (int) ( $row['camp'] ?? 0 ), 'glamp' => (int) ( $row['glamp'] ?? 0 ), 'tub' => (int) ( $row['tub'] ?? 0 ) );
	set_transient( $key, $n, 10 * MINUTE_IN_SECONDS );
	return $n;
}

/* ---------- 7b. Places to stay wording + accommodation guide link (1.5.74, Damon 11 Oct 2026) ---------- */

/**
 * Normalised phrases (ukfd_fz_norm) that mean "somewhere to stay on site": the Places to stay filter (?stay=yes, the
 * venue's own source records accommodation types). Damon searched "carp fishing with accomodation" (one m) and got 0.
 * Lodges / camping / caravans / cottages / hook-ups keep their own type filters (?acc=) in ukfd_sp_intent_words(). Hot
 * tubs are NOT here: we hold no checked hot-tub field yet, so "hot tub" stays a plain keyword (text match on the venue
 * page) and only gets the guide link. Add a 'fac' / 'acc' entry for it once a verified field exists.
 * 1.5.77: the verified field exists (hot_tub); ukfd_sp_hottub_phrases() now map to ?acc=hottub in ukfd_sp_intent_words().
 */
function ukfd_sp_stay_phrases() {
	return array(
		'stay', 'stays', 'stay over', 'staying', 'places to stay', 'place to stay', 'somewhere to stay', 'where to stay', 'overnight stay', 'overnight stays',
		'accommodation', 'accommodations', 'accomodation', 'accomodations', 'acommodation', 'acommodations', 'accommadation', 'accomadation', 'accomidation', 'acomodation', 'accommodaton', 'accomodaton', 'accommodation on site', 'on site accommodation', 'onsite accommodation',
		'holiday', 'holidays', 'holliday', 'hollidays', 'holiday park', 'holiday parks', 'holiday let', 'holiday lets', 'holiday home', 'holiday homes', 'fishing holiday', 'fishing holidays',
		'break', 'breaks', 'short break', 'short breaks', 'fishing break', 'fishing breaks', 'weekend break', 'weekend breaks', 'weekend away', 'getaway', 'getaways',
		'hostel', 'hostels', 'b and b', 'bed and breakfast', 'glamping', 'chalet', 'chalets',
	);
}

/** Normalised phrases that ask for a hot tub (1.5.77: the Hot tub filter, ?acc=hottub). "host tub" = Damon's typo. */
function ukfd_sp_hottub_phrases() {
	return array( 'hot tub', 'hot tubs', 'hottub', 'hottubs', 'host tub', 'host tubs', 'jacuzzi', 'jacuzzis', 'spa bath', 'spa baths' );
}

/**
 * Under the search box: link the carp accommodation guide when the typed words (or the filters) ask for somewhere to
 * stay, a holiday, lodges, camping, caravans or a hot tub. Carp or no species only (the guides are carp guides). When one
 * stay type is asked for and its own guide is published (carp-fishing-with-lodges / -camping), that is linked as well.
 */
function ukfd_sp_stay_guide_note( $c ) {
	if ( ! function_exists( 'ukfd_guides' ) ) {
		return '';
	}
	$G = ukfd_guides();
	if ( ! isset( $G['carp-fishing-with-accommodation'] ) ) {
		return '';
	}
	$f = $c['f'] ?? array();
	if ( isset( $f['species'] ) && 'carp' !== $f['species'] ) {
		return '';
	}
	$x    = $GLOBALS['ukfd_intent'] ?? null;
	$orig = $x ? (string) $x['orig'] : ( isset( $_GET['s'] ) ? (string) wp_unslash( $_GET['s'] ) : '' );
	$norm = ukfd_fz_norm( $orig );
	$pad  = ' ' . $norm . ' ';
	$hit  = function ( $list ) use ( $pad ) {
		foreach ( $list as $p ) {
			if ( false !== strpos( $pad, ' ' . $p . ' ' ) ) {
				return true;
			}
		}
		return false;
	};
	$tub  = '' !== $norm && $hit( ukfd_sp_hottub_phrases() );
	$stay = isset( $f['stay'] ) || ! empty( $f['acc'] ) || ( '' !== $norm && $hit( ukfd_sp_stay_phrases() ) );
	if ( ! $tub && ! $stay ) {
		return '';
	}
	$links = array( '<a href="' . esc_url( ukfd_guides_url( 'carp-fishing-with-accommodation' ) ) . '">' . esc_html( $G['carp-fishing-with-accommodation']['title'] ) . '</a>' );
	$acc   = array_values( is_array( $f['acc'] ?? null ) ? $f['acc'] : array_filter( explode( ',', (string) ( $f['acc'] ?? '' ) ) ) );
	if ( 1 === count( $acc ) && isset( $G[ 'carp-fishing-with-' . $acc[0] ] ) ) {
		$links[] = '<a href="' . esc_url( ukfd_guides_url( 'carp-fishing-with-' . $acc[0] ) ) . '">' . esc_html( $G[ 'carp-fishing-with-' . $acc[0] ]['title'] ) . '</a>';
	}
	// 1.5.75: lodges / cottages asked for, or cabin / winter typed: also link the lodges, cabins or cottages guide.
	if ( isset( $G['carp-fishing-lodges-cabins-cottages'] ) && ( array_intersect( $acc, array( 'lodges', 'cottages' ) ) || ( '' !== $norm && $hit( array( 'cabin', 'cabins', 'log cabin', 'log cabins', 'winter', 'winter break', 'winter breaks' ) ) ) ) ) {
		$links[] = '<a href="' . esc_url( ukfd_guides_url( 'carp-fishing-lodges-cabins-cottages' ) ) . '">' . esc_html( $G['carp-fishing-lodges-cabins-cottages']['title'] ) . '</a>';
	}
	$h = '<p class="uf-nudge uf-guide-note">Planning a carp fishing holiday? See our guide: ' . implode( ' or ', $links ) . '.';
	// 1.6.3 (REVIEW-162 S7): label the two lodge figures (this list: lodges, cabins or pods, any species; the guide: carp
	// venues with lodges, cabins or pods OR holiday cottages) so 47 and 61 do not look like a contradiction.
	if ( array( 'lodges' ) === $acc && isset( $G['carp-fishing-lodges-cabins-cottages'] ) && empty( $f['species'] ) ) {
		$h .= ' <span class="uf-meta">This list counts venues of any species with lodges, cabins or pods (' . esc_html( number_format_i18n( (int) ( $c['total'] ?? 0 ) ) ) . '). The lodges guide counts ' . esc_html( number_format_i18n( count( $G['carp-fishing-lodges-cabins-cottages']['ids'] ) ) ) . ' carp venues with lodges, cabins, pods or holiday cottages.</span>';
	}
	if ( $tub && in_array( 'hottub', $acc, true ) ) { // 1.5.77
		$h .= ' <span class="uf-meta">Hot tub means the venue’s own website says at least one place to stay on site has one. Often not every unit, so check when you book.</span>';
	} elseif ( $tub ) {
		$h .= ' <span class="uf-meta">We are still checking hot tubs, so these results are venues whose page mentions one. Our guide lists every carp venue with somewhere to stay on site; ask the venue about a hot tub.</span>';
	}
	return $h . '</p>';
}

/* ---------- 7. Query intent (1.5.50): "carp newton-le-willows", "cheap carp fishing", "fishing with toilets" ---------- */

/**
 * Words anglers type, as normalised phrases (ukfd_fz_norm) => array( kind, value ).
 * Kinds: fill (dropped), ign (dropped: no verified field for it), nm (near me), sp (species), ty (venue type), tk (ticket),
 * yes (a yes/no filter: night, match, stay, le10), fac (facility, a confirmed 'yes' only), acc (accommodation type).
 * The same table, cut down to the words, is in assets/js/search.js (UKFD_INTENT) for the suggestion row.
 */
function ukfd_sp_intent_words() {
	static $w = null;
	if ( null !== $w ) {
		return $w;
	}
	$w   = array();
	$set = function ( $kind, $value, $phrases ) use ( &$w ) {
		foreach ( $phrases as $p ) {
			$w[ $p ] = array( $kind, $value );
		}
	};
	$set( 'fill', '', array( 'fishing', 'fish', 'fishery', 'fisheries', 'lakes', 'lake', 'venues', 'venue', 'places', 'place', 'spots', 'spot', 'best', 'good', 'top', 'uk', 'united kingdom', 'britain', 'great britain', 'english', 'where', 'where to fish', 'to', 'for', 'with', 'in', 'near', 'around', 'at', 'a', 'an', 'the', 'and', 'of', 'angling', 'on', 'some', 'any', 'or' ) );
	// No verified field to filter on (1.5.50): dropped, never guessed.
	$set( 'ign', '', array( 'kids', 'kid', 'children', 'child', 'family', 'families', 'junior', 'juniors', 'bivvy', 'bivvies', 'silvers', 'silver', 'predator', 'predators', 'pole', 'pole fishing', 'float', 'float fishing', 'lure', 'lures', 'lure fishing', 'barbless', 'bbq', 'bbqs', 'barbecue', 'barbecues', 'free', 'free fishing' ) );
	$set( 'nm', '', array( 'near me', 'nearby', 'near by', 'close to me', 'close by', 'around me', 'local' ) );
	foreach ( array_keys( ukfd_species_options() ) as $sp ) {
		$set( 'sp', $sp, array( $sp ) );
	}
	$set( 'sp', 'crucian', array( 'crucians', 'crucian carp' ) );
	$set( 'sp', 'catfish', array( 'cats', 'cat', 'cat fish', 'wels' ) );
	$set( 'sp', 'carp', array( 'carping', 'carps' ) );
	$set( 'sp', 'pike', array( 'piking' ) );
	$set( 'spc', 'carp', array( 'specimen', 'specimens', 'specimen carp', 'big carp', '20lb', '30lb', '40lb', '20lb carp', '30lb carp', '40lb carp' ) ); // carp + Specimen waters
	$set( 'yes', 'spec', array( 'big', 'specimen waters' ) );
	$set( 'yes', 'book', array( 'book online', 'online booking', 'book', 'booking online' ) );
	$set( 'wt', 'river', array( 'river', 'rivers' ) );
	$set( 'wt', 'canal', array( 'canal', 'canals' ) );
	$set( 'wt', 'reservoir', array( 'reservoir', 'reservoirs' ) );
	$set( 'wt', 'pond', array( 'pond', 'ponds' ) );
	$set( 'ty', 'club', array( 'club', 'clubs', 'club water', 'club waters', 'syndicate', 'syndicates', 'membership', 'memberships', 'season ticket', 'season tickets', 'season permit' ) );
	$set( 'ty', 'commercial', array( 'coarse', 'commercial', 'commercials' ) );
	$set( 'ty', 'trout', array( 'game', 'fly', 'fly fishing', 'game fishing' ) );
	$set( 'tk', 'day', array( 'day ticket', 'day tickets', 'dayticket', 'daytickets', 'day permit' ) );
	$set( 'tk', 'walk_up', array( 'walk up', 'walkup', 'walk on', 'no booking', 'no need to book', 'turn up' ) );
	$set( 'tk', 'members', array( 'members', 'members only', 'member' ) );
	$set( 'yes', 'night', array( 'night', 'nights', 'overnight', 'overnighter', '24 hour', '24 hours', '24hr', '24h', 'night fishing' ) );
	$set( 'yes', 'match', array( 'match', 'matches', 'competition', 'competitions', 'comp', 'comps' ) );
	$set( 'yes', 'stay', ukfd_sp_stay_phrases() ); // 1.5.74: + misspellings ("accomodation"), holiday / break / hostel wording
	$set( 'yes', 'le10', array( 'cheap', 'cheapest', 'budget', 'under 10', 'under 10 pounds', 'under ten', '10 or less', 'less than 10', '10 or under', '£10 or less', 'under £10' ) );
	$set( 'fac', 'toilets', array( 'toilets', 'toilet', 'loo', 'loos', 'wc' ) );
	$set( 'fac', 'cafe', array( 'cafe', 'cafes', 'food', 'restaurant', 'refreshments', 'breakfast' ) );
	$set( 'fac', 'tackle_shop', array( 'tackle shop', 'tackle shops', 'tackle', 'shop' ) );
	$set( 'fac', 'bait_on_site', array( 'bait', 'bait shop', 'bait on site' ) );
	$set( 'fac', 'tackle_hire', array( 'tackle hire', 'rod hire', 'hire', 'beginners', 'beginner' ) );
	$set( 'fac', 'parking', array( 'parking', 'car park' ) );
	$set( 'fac', 'disabled_access', array( 'disabled', 'disabled access', 'wheelchair', 'wheelchair access', 'accessible' ) );
	$set( 'fac', 'showers', array( 'showers', 'shower' ) );
	$set( 'fac', 'dogs', array( 'dogs', 'dog', 'dog friendly', 'dogs allowed' ) );
	$set( 'acc', 'camping', array( 'camping', 'camp', 'tent', 'tents', 'bivvy camping' ) );
	$set( 'acc', 'caravans', array( 'caravan', 'caravans', 'campervan', 'campervans', 'motorhome', 'motorhomes' ) );
	$set( 'acc', 'hookups', array( 'hook up', 'hook ups', 'hookup', 'hookups', 'electric', 'electric hook up', 'electric hook ups' ) );
	$set( 'acc', 'lodges', array( 'lodge', 'lodges', 'cabin', 'cabins' ) );
	$set( 'acc', 'cottages', array( 'cottage', 'cottages' ) );
	if ( function_exists( 'ukfd_lx_search_on' ) && ukfd_lx_search_on() ) {
		$set( 'yes', 'lx', ukfd_lx_phrases() ); // 1.6.13 LX-SEARCH: 'exclusive lake', 'whole lake hire' ... => ?lx=yes (inc/lake-exclusive.php)
	}
	$set( 'acc', 'hottub', ukfd_sp_hottub_phrases() ); // 1.5.77: Hot tub filter (hot_tub = yes); a hidden / held-back filter leaves the words as a keyword
	// 1.5.72 FILTER-SETTINGS: species added on the Filters page, by their word ("ide"); hidden filters are not applied
	// from typed words (the word stays a plain keyword, so "trout" still finds trout venues by text).
	if ( function_exists( 'ukfd_fs_custom_species' ) ) {
		foreach ( ukfd_fs_custom_species() as $k => $c ) {
			$set( 'sp', $k, array( ukfd_fz_norm( $c[1] ) ) );
		}
		foreach ( $w as $p => $x ) {
			if ( ukfd_fs_intent_hidden( $x[0], $x[1] ) ) {
				unset( $w[ $p ] );
			}
		}
	}
	return $w;
}

/**
 * Area by normalised name: name => area row. 1.5.55: country first, then county, then the town page with most venues, then
 * a place without a page. ukfd_sp_area_ambig() lists names that are towns / places in more than one nation ("Bangor").
 */
function ukfd_sp_area_names() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m   = array();
	$idx = ukfd_search_index();
	$AN  = ukfd_sp_vdata()['an'];
	foreach ( $idx['a'] ?? array() as $i => $a ) {
		$n = $AN[ $i ] ?? '';
		if ( '' === $n ) {
			continue;
		}
		if ( ! isset( $m[ $n ] ) || ukfd_sp_area_rank( $a ) < ukfd_sp_area_rank( $m[ $n ] ) || ( ukfd_sp_area_rank( $a ) === ukfd_sp_area_rank( $m[ $n ] ) && $a[3] > $m[ $n ][3] ) ) {
			$m[ $n ] = $a;
		}
	}
	return $m;
}
/** 1.5.55: normalised name => rows, for names that are a town or place (no county / country of that name) in more than one nation. */
function ukfd_sp_area_ambig() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$all = array();
	$idx = ukfd_search_index();
	$AN  = ukfd_sp_vdata()['an'];
	foreach ( $idx['a'] ?? array() as $i => $a ) {
		if ( '' !== ( $AN[ $i ] ?? '' ) ) {
			$all[ $AN[ $i ] ][] = $a;
		}
	}
	$m = array();
	foreach ( $all as $n => $rows ) {
		$nations = array_unique( array_column( $rows, 5 ) );
		$top     = array_filter( $rows, function ( $a ) { return in_array( (int) $a[4], array( 0, 2 ), true ); } );
		if ( count( $nations ) > 1 && ! $top ) {
			$m[ $n ] = $rows;
		} elseif ( ! $top && count( $rows ) > 1 && function_exists( 'ukfd_near_places' ) && count( ukfd_near_places( $rows ) ) > 1 ) {
			$m[ $n ] = $rows; // 1.5.71: two places of that name in one nation, more than 10 miles apart (Richmond, St Ives, Ashford)
		}
	}
	return $m;
}

/**
 * Split a typed query into place, filters and leftover words. Returns null when the query should stay a plain keyword
 * search: a single species or venue word ("carp", "oxlease"), a town on its own ("witney"), a postcode on its own, a search
 * synonym ("game"), or a name search ("telford aa", "deardens carp": the whole query is in a venue or club name or a lake).
 * Otherwise array( 'orig', 'kw', 'f' => GET filters, 'place' => array( type town|county|pc, label, lat, lon, area ) | null,
 * 'nm' => near me, 'only_fill' ).
 */

/**
 * 1.5.57: resolve a normalised place phrase to one area row.
 * Exact name first; else a unique high-confidence fuzzy hit (score >= 0.8).
 * Returns null when ambiguous (e.g. two Bangors). Sets $GLOBALS['ukfd_area_fuzzy'] when corrected.
 */
function ukfd_sp_area_resolve( $norm ) {
	$norm = trim( (string) $norm );
	if ( '' === $norm || strlen( $norm ) < 3 ) {
		return null;
	}
	$A = ukfd_sp_area_names();
	// 1.5.59: bare NI county token always prefers the county hub row.
	$ni_short = ukfd_sp_ni_short_counties();
	if ( isset( $ni_short[ $norm ] ) ) {
		$want = implode( ' ', ukfd_fz_tokens( $ni_short[ $norm ], true ) );
		if ( isset( $A[ $want ] ) ) {
			$a = $A[ $want ];
			if ( $want !== $norm ) {
				$GLOBALS['ukfd_area_fuzzy'] = array( $norm, $a[8] ?? $a[0] );
			}
			return $a;
		}
	}
	if ( isset( $A[ $norm ] ) ) {
		$a   = $A[ $norm ];
		$can = implode( ' ', ukfd_fz_tokens( $a[8] ?? $a[0], true ) );
		if ( $can !== $norm ) {
			$GLOBALS['ukfd_area_fuzzy'] = array( $norm, $a[8] ?? $a[0] );
		}
		return $a;
	}
	if ( strlen( $norm ) < 5 && false === strpos( $norm, ' ' ) ) {
		return null;
	}
	$hits = array_values( array_filter( ukfd_sp_area_match( $norm, false, 6 ), function ( $x ) {
		return $x[1] >= 0.8;
	} ) );
	if ( ! $hits ) {
		return null;
	}
	$top  = $hits[0][1];
	$tops = array_values( array_filter( $hits, function ( $x ) use ( $top ) {
		return abs( $x[1] - $top ) < 0.01;
	} ) );
	// 1.5.71: among equal-score close spellings, the fewest edits wins ("Manchster" is one letter from Manchester, two from
	// Lancaster). Equal edits stay a tie (the two Bangors).
	if ( count( $tops ) > 1 && $top < 1 ) {
		$ed = array();
		foreach ( $tops as $i => $h ) {
			$ed[ $i ] = ukfd_fz_osa( $norm, implode( ' ', ukfd_fz_tokens( $h[0][0], true ) ), 3 );
		}
		$min  = min( $ed );
		$tops = array_values( array_filter( $tops, function ( $h, $i ) use ( $ed, $min ) {
			return $ed[ $i ] === $min;
		}, ARRAY_FILTER_USE_BOTH ) );
	}
	$by = array();
	foreach ( $tops as $h ) {
		$a          = $h[0];
		$key        = ( $a[8] ?? $a[0] ) . '|' . $a[5] . '|' . (int) $a[4];
		$by[ $key ] = $a;
	}
	if ( 1 === count( $by ) ) {
		$a = reset( $by );
		$GLOBALS['ukfd_area_fuzzy'] = array( $norm, $a[8] ?? $a[0] );
		return $a;
	}
	// 1.5.65 (ported from the golf starter 0.1.1): one name, one nation, two rows (Cardiff the county and Cardiff the
	// town, likewise Swansea and Wrexham) tied, so "Cardif" / "Carddiff" gave 0 venues. Resolve exactly as typing the
	// name correctly would. Names shared across nations (the two Bangors) stay ambiguous below.
	$shown = array_unique( array_map( function ( $a ) {
		return implode( ' ', ukfd_fz_tokens( $a[0], true ) );
	}, array_values( $by ) ) );
	$nats  = array_unique( array_map( function ( $a ) {
		return (string) $a[5];
	}, array_values( $by ) ) );
	if ( 1 === count( $shown ) && 1 === count( $nats ) && isset( $A[ reset( $shown ) ] ) && ! isset( ukfd_sp_area_ambig()[ reset( $shown ) ] ) ) {
		$a = $A[ reset( $shown ) ];
		$GLOBALS['ukfd_area_fuzzy'] = array( $norm, $a[8] ?? $a[0] );
		return $a;
	}
	$names = array_unique( array_map( function ( $a ) {
		return implode( ' ', ukfd_fz_tokens( $a[8] ?? $a[0], true ) );
	}, array_values( $by ) ) );
	if ( 1 === count( $names ) ) {
		$GLOBALS['ukfd_area_fuzzy_ambig'] = array_values( $by );
		$GLOBALS['ukfd_area_fuzzy']         = array( $norm, reset( $names ) );
	}
	return null;
}

function ukfd_sp_intent( $q ) {
	static $memo = array();
	$q = trim( preg_replace( '/\s+/', ' ', (string) $q ) );
	if ( isset( $memo[ $q ] ) ) {
		return $memo[ $q ];
	}
	$memo[ $q ] = null;
	unset( $GLOBALS['ukfd_area_fuzzy'], $GLOBALS['ukfd_area_fuzzy_ambig'] );
	$n = ukfd_fz_norm( $q );
	$ps = function_exists( 'ukfd_ps_on' ) && ukfd_ps_on(); // 1.6.70 PLAIN-SEARCH (inc/plain-search-1670.php)
	if ( '' === $n || mb_strlen( $q ) > ( $ps ? 140 : 80 ) || ukfd_pc_parse( $q ) || isset( ukfd_sp_synonyms()[ $n ] ) ) {
		return null;
	}
	$tk = explode( ' ', $n );
	if ( count( $tk ) > ( $ps ? 18 : 10 ) ) {
		return null;
	}
	$px = $ps ? ukfd_ps_extract( $tk ) : array( 'tk' => $tk, 'maxp' => null, 'le10' => false, 'dist' => null, 'chips' => array() );
	$tk = $px['tk'];
	if ( ! $tk && ! $px['maxp'] && ! $px['le10'] ) {
		return null;
	}
	$chips = $px['chips'];
	$pdrop = array();
	$dnu   = array();
	$W     = ukfd_sp_intent_words();
	$A     = ukfd_sp_area_names();
	$AMB   = ukfd_sp_area_ambig(); // 1.5.55: "Bangor" (Gwynedd, Wales and County Down, NI) stays a word; both are offered as cards
	if ( $ps ) { // 1.6.70: "St Albans" => the stored "saint albans" when that is a place we list
		foreach ( $tk as $ti => $tw ) {
			if ( 'st' === $tw && isset( $tk[ $ti + 1 ] ) ) {
				for ( $l = 1; $l <= 2 && isset( $tk[ $ti + $l ] ); $l++ ) {
					if ( isset( $A[ 'saint ' . implode( ' ', array_slice( $tk, $ti + 1, $l ) ) ] ) ) {
						$tk[ $ti ] = 'saint';
						break;
					}
				}
			}
		}
	}
	$f     = array();
	$kw    = array();
	$place = null;
	$nm    = false;
	$nfill = 0;
	$nign  = 0;
	$spc   = '';
	$nint  = 0;
	$amb_p = false;
	$nt    = count( $tk );
	for ( $i = 0; $i < $nt; ) {
		// Postcode: "OX29", "OX29 7", "OX29 7XX" (only when the postcode table knows it).
		if ( ! $place && preg_match( '/^[a-z]{1,2}\d[a-z\d]?$/', $tk[ $i ] ) ) {
			$two = $i + 1 < $nt ? $tk[ $i ] . ' ' . $tk[ $i + 1 ] : '';
			$use = ( '' !== $two && preg_match( '/^\d[a-z]{0,2}$/', $tk[ $i + 1 ] ) && ukfd_pc_locate( $two ) ) ? $two : ( ukfd_pc_locate( $tk[ $i ] ) ? $tk[ $i ] : '' );
			if ( '' !== $use ) {
				$g     = ukfd_pc_locate( $use );
				$place = array( 'type' => 'pc', 'label' => $g[2], 'lat' => $g[0], 'lon' => $g[1] );
				$pdrop = array( $use );
				$i    += substr_count( $use, ' ' ) + 1;
				continue;
			}
		}
		// Longest phrase (up to 4 words) that is a place or a known word; a known word wins a tie ("hook up" over Hook).
		$best = 0;
		$kind = '';
		for ( $l = min( 4, $nt - $i ); $l >= 1; $l-- ) {
			$p = implode( ' ', array_slice( $tk, $i, $l ) );
			if ( isset( $W[ $p ] ) ) {
				$best = $l;
				$kind = 'w';
				break;
			}
			if ( ! $place && isset( $A[ $p ] ) ) {
				$best = $l;
				$kind = 'a';
				break;
			}
			// 1.5.57: close spelling of a country / county / town (or ambiguous Bangor-style hits).
			// 1.5.59: also exact short NI county tokens ("Down", "Antrim") — strlen 4–7 singles.
			if ( 1 === $l && ! isset( $A[ $p ] ) && ( isset( ukfd_sp_river_words()[ $p ] ) || '' !== ukfd_sp_river_fuzzy( $p ) ) ) { // 1.6.42: "Trant" is the Trent (not Frant), "Thames" is not Thame
				break;
			}
			if ( ! $place && ( $l > 1 || strlen( $p ) >= 5 || isset( ukfd_sp_ni_short_counties()[ $p ] ) || ( 1 === $l && strlen( $p ) >= 4 && isset( $A[ $p ] ) ) ) ) {
				$ra = ukfd_sp_area_resolve( $p );
				// 1.5.71: never swap a real place we do not list for a close spelling of one we do ("Brimpton" is not
				// Brompton): an exact postcodes.io place name (GB) stays a word. Only asked when a close spelling was found.
				if ( ( $ra || ! empty( $GLOBALS['ukfd_area_fuzzy_ambig'] ) ) && ! isset( $A[ $p ] ) && ! isset( ukfd_sp_ni_short_counties()[ $p ] ) && function_exists( 'ukfd_geocode' ) && preg_match( '/^[a-z][a-z \'-]{3,}$/', $p ) && ukfd_geocode( $p ) ) {
					$ra = null;
					unset( $GLOBALS['ukfd_area_fuzzy'], $GLOBALS['ukfd_area_fuzzy_ambig'] );
				}
				if ( $ra || ! empty( $GLOBALS['ukfd_area_fuzzy_ambig'] ) ) {
					$best = $l;
					$kind = 'af';
					break;
				}
			}
		}
		if ( ! $best ) {
			$kw[] = $tk[ $i ];
			++$i;
			continue;
		}
		$p  = implode( ' ', array_slice( $tk, $i, $best ) );
		$i += $best;
		if ( 'a' === $kind || 'af' === $kind ) {
			if ( isset( $AMB[ $p ] ) ) {
				$kw[]  = $p;
				$amb_p = true;
				continue;
			}
			$a = ( 'af' === $kind ) ? ukfd_sp_area_resolve( $p ) : ( $A[ $p ] ?? null );
			if ( ! $a ) {
				if ( ! empty( $GLOBALS['ukfd_area_fuzzy_ambig'] ) ) {
					$kw[]  = $p;
					$amb_p = true;
					continue;
				}
				$kw[] = $p;
				continue;
			}
			$label = $a[8] ?? $a[0];
			if ( implode( ' ', ukfd_fz_tokens( $label, true ) ) !== $p && ! ( $ps && in_array( $p, array( 'londonderry', 'derry londonderry', 'derry city', 'stroke city' ), true ) ) ) { // 1.6.70: Londonderry is the city's other name, not a misspelling
				$GLOBALS['ukfd_area_fuzzy'] = array( $p, $label );
			}
			// 1.5.55/1.5.57: county / town / country / place
			$place = array( 'type' => array( 'county', 'town', 'country', 'place' )[ (int) $a[4] ], 'label' => $label, 'area' => $a );
			$pdrop = array( $p );
			if ( 'place' === $place['type'] ) {
				$place['lat']  = (float) $a[6];
				$place['lon']  = (float) $a[7];
				$place['dist'] = (int) $a[3] ?: 25;
			}
			continue;
		}
		list( $k, $v ) = $W[ $p ];
		if ( 'fill' === $k || 'ign' === $k ) {
			++$nfill;
			$nign += 'ign' === $k ? 1 : 0;
			continue;
		}
		++$nint;
		if ( $ps ) {
			ukfd_ps_chip_add( $chips, ukfd_ps_chip( $k, $v, $p ) );
		}
		switch ( $k ) {
			case 'nm':
				$nm = true;
				break;
			case 'sp':
				$f['species'] = $f['species'] ?? $v;
				break;
			case 'spc': // carp only when no other species is named ("specimen pike" = pike + specimen)
				$spc       = $v;
				$f['spec'] = 'yes';
				break;
			case 'wt':
				$f['water'] = $f['water'] ?? $v;
				break;
			case 'ty':
				$f['type'][ $v ] = $v;
				break;
			case 'tk':
				if ( ! isset( $f['ticket'] ) || 'walk_up' === $v ) {
					$f['ticket'] = $v;
				}
				break;
			case 'yes':
				$f[ $v ] = 'yes';
				break;
			case 'fac':
				$f['fac'][ $v ] = $v;
				break;
			case 'acc':
				$f['acc'][ $v ] = $v;
				break;
		}
	}
	if ( $nm && $place ) {
		$nm = false; // "carp near me witney": the town wins
	}
	if ( $ps ) {
		// 1.6.70 PLAIN-SEARCH: a price cap is a filter of its own.
		if ( $px['maxp'] ) {
			$f['maxp'] = (int) $px['maxp'];
			++$nint;
		}
		if ( $px['le10'] ) {
			$f['le10'] = 'yes';
			++$nint;
		}
		// Two or more things understood (a place, a filter, a price ...) make it a sentence: the other words are reported as
		// "not understood". One thing alone ("mirror carp", "pre book carp") keeps the old keyword search.
		$signals = count( $chips ) + ( $place ? 1 : 0 ) + ( $nm ? 1 : 0 ) + ( $px['maxp'] || $px['le10'] ? 1 : 0 );
		if ( ! $amb_p && ( $place || $f || $nm ) && $kw && $signals >= 2 ) {
			// A close spelling of a city on its own ("manchestor") when no place was found.
			if ( ! $place && function_exists( 'ukfd_city_match' ) ) {
				foreach ( $kw as $ki => $kwd ) {
					$cm = strlen( $kwd ) >= 5 && ! ukfd_ps_in_names( $kwd ) ? ukfd_city_match( $kwd ) : null;
					if ( $cm ) {
						$place = array( 'type' => 'place', 'label' => $cm[0], 'lat' => (float) $cm[1], 'lon' => (float) $cm[2], 'dist' => 25 );
						$pdrop = array( $kwd );
						if ( $cm[3] ) {
							$GLOBALS['ukfd_area_fuzzy'] = array( $kwd, $cm[0] );
						}
						unset( $kw[ $ki ] );
						break;
					}
				}
			}
			list( $kw, $dnu ) = ukfd_ps_leftover( array_values( $kw ) );
		}
	}
	if ( '' !== $spc && ! isset( $f['species'] ) ) {
		$f['species'] = $spc;
	}
	$kws = implode( ' ', $kw );
	// Keep plain keyword searches as they are.
	if ( 1 === $nt && isset( $f['species'] ) && ( $n === $f['species'] || isset( ukfd_species_options()[ $n ] ) ) ) {
		return null; // "carp" alone stays keyword; "carping" keeps the carp filter
	}
	if ( 1 === $nt && isset( $f['type']['trout'] ) && in_array( $n, array( 'trout', 'fly', 'game' ), true ) ) {
		return null;
	}
	// 1.5.59: keep intent for ambiguous place names ("Bangor") so ambig_only can suppress fuzzy free-text.
	if ( ! $place && ! $nm && ! $f && ( '' !== $kws || $nign ) && ! $amb_p ) {
		return null; // only filler dropped ("linear fisheries", "oxlease lake"), or words we have no field for ("pole fishing", "silvers"): plain text search
	}
	// A nation name is always the nation ("England", not "Forestry England"). 1.5.65 (golf starter 0.1.1, NI only here): a
	// Northern Ireland county typed on its own is always that county too ("Armagh", "Down", "County Tyrone"), even if a
	// venue is later named after it; the venue still appears in the county. GB counties keep the venue-name rule below
	// ("Essex", "Cornwall" with same-named venues stay name searches) until Damon decides otherwise.
	$ni_cty = $place && 'county' === $place['type'] && ! empty( $place['area'] ) && 'Northern Ireland' === (string) ( $place['area'][5] ?? '' );
	if ( $place && ! $f && ! $nm && '' === $kws && ! $nfill && 'country' !== $place['type'] && ! $ni_cty ) {
		// 1.5.55 NATIONS: a place on its own ("Fife", "Wales", "Kent", "Belfast") runs the place search (country / county
		// filter, or within 25 miles of a town), with the area card on top, unless the words are a venue, club or lake name.
		$pad = ' ' . $n . ' ';
		foreach ( ukfd_sp_vdata()['rn'] as $rn ) {
			if ( false !== strpos( $rn, $pad ) ) {
				return null;
			}
		}
		if ( ( function_exists( 'ukfd_club_search_match' ) && ukfd_club_search_match( $q ) ) || ukfd_sp_lake_match( $q ) ) {
			return null;
		}
	}
	if ( '' !== $kws ) {
		$pad = ' ' . $n . ' ';
		foreach ( ukfd_sp_vdata()['rn'] as $rn ) {
			if ( false !== strpos( $rn, $pad ) ) {
				return null; // the whole query is in a venue name ("telford aa", "deardens carp")
			}
		}
		if ( ! $amb_p && ( ( function_exists( 'ukfd_club_search_match' ) && ukfd_club_search_match( $q ) ) || ukfd_sp_lake_match( $q ) ) ) {
			return null; // 1.5.55: not for "carp bangor" (a close lake name must not hide the two Bangor cards)
		}
	}
	if ( $place && 'town' === $place['type'] ) {
		global $wpdb;
		$ll = $wpdb->get_row( $wpdb->prepare( "SELECT latitude, longitude FROM {$wpdb->prefix}geodir_post_locations WHERE city = %s AND region = %s AND country = %s AND latitude <> '' LIMIT 1", $place['area'][8] ?? $place['area'][0], $place['area'][1], $place['area'][5] ), ARRAY_N );
		// 1.5.70: Northern Ireland town pages use the gazetteer town centre (OSM) when there is one; GB unchanged.
		$gz = ( $ll && 'Northern Ireland' === $place['area'][5] && function_exists( 'ukfd_near_gaz' ) ) ? ukfd_near_gaz( $place['area'][8] ?? $place['area'][0], 'Northern Ireland', array( (float) $ll[0], (float) $ll[1] ) ) : null;
		if ( $gz ) {
			$ll = array( $gz[0], $gz[1] );
		}
		if ( ! $ll ) {
			$place = array( 'type' => 'county', 'label' => $place['area'][1], 'area' => null ); // no town centre: use its county
		} else {
			$place['lat'] = (float) $ll[0];
			$place['lon'] = (float) $ll[1];
		}
	}
	if ( $ps && $px['dist'] ) { // 1.6.70: "within 10 miles of Leeds"
		if ( $place && isset( $place['lat'] ) ) {
			$place['dist'] = (int) $px['dist'];
		} elseif ( $place ) {
			$dnu[] = $px['dist'] . ' miles (a distance only works with a town or postcode)';
		} else {
			$dnu[] = $px['dist'] . ' miles (add a town or postcode to use a distance)';
		}
	}
	foreach ( array( 'type', 'fac', 'acc' ) as $k ) {
		if ( isset( $f[ $k ] ) ) {
			$f[ $k ] = array_values( $f[ $k ] );
		}
	}
	$fuzzy = $GLOBALS['ukfd_area_fuzzy'] ?? null;
	// 1.5.59: whole query is an ambiguous place name (two Bangors) — show area cards only, no fuzzy free-text venues.
	$ambig_only = $amb_p && ! $place && ! $nm && ! $f && '' !== $kws && ! $nint;
	$kws        = implode( ' ', $kw ); // 1.6.70: the keyword is what is left after the not-understood words are taken out
	return $memo[ $q ] = array(
		'chips'      => $chips,
		'dnu'        => $dnu,
		'place_drop' => $pdrop,
		'orig'       => $q,
		'kw'         => $kws,
		'f'          => $f,
		'place'      => $place,
		'nm'         => $nm,
		'only_fill'  => ! $place && ! $nm && ! $f && '' === $kws,
		'card'       => $place && ! empty( $place['area'] ) && in_array( $place['type'], array( 'county', 'town', 'country' ), true ) ? $place['label'] : '',
		'place_fix' => ( $fuzzy && $place ) ? array( 'from' => $q, 'to' => $place['label'] ) : null,
		'ambig_only' => $ambig_only,
	);
}

/**
 * parse_request (inc/filters.php, before the postcode / near handling): apply ukfd_sp_intent() to ?s= as if the visitor had
 * used the filters and location box. Filters already in the URL win. The original words stay in the search box.
 */
function ukfd_sp_apply_intent( $wp ) {
	if ( ! empty( $_REQUEST['snear'] ) || ! empty( $_REQUEST['sgeo_lat'] ) || ! isset( $_REQUEST['s'] ) ) {
		return;
	}
	// 1.5.74: "host tub" / "hottub" (typos) search as "hot tub", so the text match finds venue pages that mention one.
	if ( isset( $_REQUEST['s'] ) && is_string( $_REQUEST['s'] ) && preg_match( '/\b(?:host\s+tub|hottub)(s?)\b/i', $_REQUEST['s'] ) ) {
		$fx            = preg_replace( '/\b(?:host\s+tub|hottub)(s?)\b/i', 'hot tub$1', (string) $_REQUEST['s'] );
		$_GET['s']     = $fx;
		$_REQUEST['s'] = $fx;
		$wp->query_vars['s'] = $fx;
	}
	// 1.5.70: a place with its nation or NI county typed in the search box ("Bangor NI", "Omagh NI", "Newport Wales",
	// "Bangor, County Down") is placed like the location box, when the name alone is more than one place or is in NI.
	$sq = trim( (string) wp_unslash( $_REQUEST['s'] ) );
	$sp = ( function_exists( 'ukfd_near_resolve' ) && '' !== $sq && mb_strlen( $sq ) <= 60 && ! ukfd_pc_parse( $sq ) && ! isset( ukfd_near_rows()[ ukfd_near_norm( $sq ) ] ) ) ? ukfd_near_split( $sq ) : null;
	if ( $sp && $sp[1] && '' !== ukfd_near_norm( $sp[0] ) && ukfd_near_cands( ukfd_near_norm( $sp[0] ), $sp[1] ) ) { // exact names only here
		$nr = ukfd_near_resolve( $sq );
		if ( $nr && ! empty( $nr['hinted'] ) && 'ambig' !== $nr['type'] && ( ! empty( $nr['multi'] ) || 'Northern Ireland' === ( $nr['nation'] ?? '' ) || ( 'county' === $nr['type'] && 0 === strpos( (string) $nr['label'], 'County ' ) ) ) ) {
			$_GET['snear'] = $_REQUEST['snear'] = $sq;
			$_GET['s']     = $_REQUEST['s'] = '';
			$wp->query_vars['s'] = '';
			return; // parse_request places it (inc/filters.php)
		}
	}
	$x = ukfd_sp_intent( wp_unslash( (string) $_REQUEST['s'] ) );
	if ( ! $x ) {
		return;
	}
	$set = function ( $k, $v ) {
		$_GET[ $k ]     = $v;
		$_REQUEST[ $k ] = $v;
	};
	foreach ( $x['f'] as $k => $v ) {
		if ( 'type' === $k || 'acc' === $k ) {
			$cur = isset( $_GET[ $k ] ) ? ( is_array( $_GET[ $k ] ) ? $_GET[ $k ] : explode( ',', (string) $_GET[ $k ] ) ) : array();
			$set( $k, implode( ',', array_unique( array_filter( array_merge( $cur, $v ) ) ) ) );
		} elseif ( 'fac' === $k ) {
			$cur = isset( $_GET['fac'] ) && is_array( $_GET['fac'] ) ? $_GET['fac'] : array();
			$set( 'fac', array_values( array_unique( array_merge( $cur, $v ) ) ) );
		} elseif ( empty( $_GET[ $k ] ) ) {
			$set( $k, $v );
		}
	}
	$p = $x['place'];
	if ( $p && 'country' === $p['type'] ) { // 1.5.55: "Wales", "NI", "carp Scotland" => ?nation=
		if ( empty( $_GET['nation'] ) ) {
			$set( 'nation', ukfd_country_slug( $p['label'] ) );
		}
	} elseif ( $p && 'county' === $p['type'] ) {
		if ( empty( $_GET['county'] ) ) {
			$set( 'county', $p['label'] );
		}
	} elseif ( $p ) {
		$set( 'snear', $p['label'] );
		$set( 'sgeo_lat', (string) round( $p['lat'], 5 ) );
		$set( 'sgeo_lon', (string) round( $p['lon'], 5 ) );
		if ( empty( $_GET['dist'] ) ) {
			$set( 'dist', (string) ( $p['dist'] ?? 25 ) );
		}
		foreach ( array( 'sgeo_lat', 'sgeo_lon', 'snear', 'dist' ) as $qv ) {
			$wp->query_vars[ $qv ] = $_REQUEST[ $qv ];
		}
	}
	$set( 's', $x['kw'] );
	$wp->query_vars['s'] = $x['kw'];
	$GLOBALS['ukfd_intent'] = $x;
}

/** A located search from a typed town: venues in the town itself first, then by distance. */
add_action( 'geodir_after_pre_get_posts', function () {
	if ( ! has_filter( 'posts_orderby', 'ukfd_sp_town_first' ) ) {
		add_filter( 'posts_orderby', 'ukfd_sp_town_first', 30, 2 );
	}
} );
/** 1.5.59: ambiguous place name only (two Bangors) — show area cards, suppress fuzzy free-text venue list. */
add_filter( 'the_posts', function ( $posts, $q ) {
	$x = $GLOBALS['ukfd_intent'] ?? null;
	if ( ! $x || empty( $x['ambig_only'] ) || ! $q instanceof WP_Query ) {
		return $posts;
	}
	if ( ! $q->get( 'geodir_search' ) && empty( $_GET['geodir_search'] ) ) {
		return $posts;
	}
	$q->found_posts   = 0;
	$q->post_count    = 0;
	$q->max_num_pages = 0;
	return array();
}, 50, 2 );
function ukfd_sp_town_first( $orderby, $q ) {
	$x = $GLOBALS['ukfd_intent'] ?? null;
	if ( ! $x || ! $q->is_main_query() || empty( $x['place'] ) || ! in_array( $x['place']['type'], array( 'town', 'place' ), true ) || ! in_array( $_REQUEST['sort_by'] ?? 'distance_asc', array( '', 'distance_asc' ), true ) ) {
		return $orderby;
	}
	global $wpdb;
	$near = function_exists( 'ukfd_nt_ids' ) ? ukfd_nt_ids( $x['place']['label'] )['near'] : array(); // 1.6.0: then venues near the town
	return $wpdb->prepare( 'CASE WHEN ' . ukfd_table() . '.city = %s THEN 0', $x['place']['label'] ) . ( $near ? ' WHEN ' . ukfd_table() . '.post_id IN (' . implode( ',', array_map( 'intval', $near ) ) . ') THEN 1' : '' ) . ' ELSE 2 END ASC' . ( '' !== trim( $orderby ) ? ', ' . $orderby : '' );
}

/** Under the search box: "Add a town or postcode" (no place given) or the Near me prompt ("fishing near me"). */
function ukfd_sp_intent_note( $c, $keep ) {
	$x = $GLOBALS['ukfd_intent'] ?? null;
	if ( ! $x || ! empty( $c['loc'] ) || ! empty( $x['place'] ) ) {
		return '';
	}
	if ( ! empty( $x['ambig_only'] ) ) {
		return '<p class="uf-nudge">More than one place matches that name — pick one of the areas above to see its venues.</p>';
	}
	if ( $x['nm'] ) {
		return '<div class="uf-nearp uf-intentp"><p><b>Venues near you?</b> Tap Near me to sort these by distance. Your browser asks first, and your location is only used for this search.</p><button type="button" class="uf-btn green" data-uf-near data-uf-near-auto data-uf-keep="' . esc_attr( $keep ) . '">' . ukfd_icon( 'pin' ) . 'Near me</button></div>';
	}
	$sp = isset( $c['f']['species'] ) ? strtolower( ukfd_species_options()[ $c['f']['species'] ] ) . ' ' : '';
	return '<p class="uf-nudge">Add a town or postcode to see the nearest first, for example “' . esc_html( $sp ) . 'Witney” or “' . esc_html( $sp ) . 'OX29”.</p>';
}
