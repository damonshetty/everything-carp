<?php
/**
 * 1.5.70 NEAR-NI: a town typed into the location box (?snear= without coordinates: shared links, no-JS forms, links from
 * other sites, or a place typed with its nation such as "Bangor NI") is placed from our own table first: Location Manager
 * town pages, the Wales / Scotland / Northern Ireland gazetteer (inc/data/uk-places-nations.php, © OpenStreetMap
 * contributors, ODbL) and the aliases, for every nation. postcodes.io (OS Open Names, GB only) stays the fallback, and for
 * towns in England, Scotland and Wales its centre is still used whenever it agrees with ours, so GB results do not move.
 *
 * Order: postcode (unchanged) > exact name in our table (with a nation / county hint: "Bangor, County Down", "Newport
 * Wales", "Omagh NI") > postcodes.io exact name (unchanged) > close spelling in our table (same rules as
 * ukfd_sp_area_resolve). A name that is more than one place (Bangor, Newport, Newcastle) is never guessed: the visitor gets
 * "did you mean" cards for each, with the county and nation.
 */
defined( 'ABSPATH' ) || exit;

/** Miles between two points. */
function ukfd_near_mi( $la1, $lo1, $la2, $lo2 ) {
	$r = M_PI / 180;
	$a = pow( sin( ( $la2 - $la1 ) * $r / 2 ), 2 ) + cos( $la1 * $r ) * cos( $la2 * $r ) * pow( sin( ( $lo2 - $lo1 ) * $r / 2 ), 2 );
	return 3958.8 * 2 * asin( min( 1, sqrt( $a ) ) );
}

/** Normalised name (same tokens as the search index). */
function ukfd_near_norm( $s ) {
	return implode( ' ', ukfd_fz_tokens( (string) $s, true ) );
}

/** Normalised name => list of area rows (every row, aliases included), from the search index. */
function ukfd_near_rows() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m   = array();
	$idx = ukfd_search_index();
	$AN  = ukfd_sp_vdata()['an'];
	foreach ( $idx['a'] ?? array() as $i => $a ) {
		$n = $AN[ $i ] ?? ukfd_near_norm( $a[0] );
		if ( '' !== $n ) {
			$m[ $n ][] = $a;
		}
	}
	// 1.5.71: a gazetteer town hidden behind a county of the same name (Durham the city, Durham the county) is still a
	// place for the location box, so "Durham" stays a search around the city, as it was before.
	foreach ( function_exists( 'ukfd_uk_places' ) ? ukfd_uk_places() : array() as $g ) {
		if ( 'town' !== $g[1] ) {
			continue;
		}
		$n    = ukfd_near_norm( $g[0] );
		$town = false;
		foreach ( $m[ $n ] ?? array() as $a ) {
			if ( $a[5] === $g[3] && in_array( (int) $a[4], array( 1, 3 ), true ) ) {
				$town = true;
				break;
			}
		}
		if ( ! $town && isset( $m[ $n ] ) ) {
			$m[ $n ][] = array( $g[0], (string) $g[2], '', (int) ( $g[7] ?? 25 ), 3, $g[3], (float) $g[4], (float) $g[5] );
		}
	}
	return $m;
}

/**
 * Gazetteer town centre for a name (or alias) in a nation: array( lat, lon, radius, parent ) or null. 1.5.71: with $ref
 * (array( lat, lon )) the nearest town of that name within 15 miles, as one nation can have two (Richmond).
 */
function ukfd_near_gaz( $name, $nation, $ref = null ) {
	static $m = null;
	if ( null === $m ) {
		$m = array();
		foreach ( function_exists( 'ukfd_uk_places' ) ? ukfd_uk_places() : array() as $g ) { // [name, kind, parent, country, lat, lon, aliases, radius]
			if ( 'town' !== $g[1] ) {
				continue;
			}
			foreach ( array_unique( array_merge( array( $g[0] ), (array) ( $g[6] ?? array() ) ) ) as $nm ) {
				$m[ ukfd_near_norm( $nm ) . '|' . $g[3] ][] = array( (float) $g[4], (float) $g[5], (int) ( $g[7] ?? 25 ), (string) $g[2] );
			}
		}
	}
	$c = $m[ ukfd_near_norm( $name ) . '|' . $nation ] ?? array();
	if ( ! $c ) {
		return null;
	}
	if ( null === $ref ) {
		return $c[0];
	}
	$best = null;
	$bd   = 15;
	foreach ( $c as $g ) {
		$d = ukfd_near_mi( $ref[0], $ref[1], $g[0], $g[1] );
		if ( $d <= $bd ) {
			$best = $g;
			$bd   = $d;
		}
	}
	return $best;
}

/** Location Manager town centre (venue-derived): array( lat, lon ) or null. */
function ukfd_near_lm( $city, $region, $country ) {
	static $m = null;
	if ( null === $m ) {
		global $wpdb;
		$m = array();
		foreach ( $wpdb->get_results( "SELECT city, region, country, latitude, longitude FROM {$wpdb->prefix}geodir_post_locations WHERE latitude <> '' AND longitude <> ''", ARRAY_N ) as $r ) {
			$k = strtolower( $r[0] . '|' . $r[1] . '|' . $r[2] );
			if ( ! isset( $m[ $k ] ) ) {
				$m[ $k ] = array( (float) $r[3], (float) $r[4] );
			}
		}
	}
	return $m[ strtolower( $city . '|' . $region . '|' . $country ) ] ?? null;
}

/**
 * Our centre for a town / place row: the gazetteer (OSM) town centre when there is one for that name and nation, else the
 * row's own point (gazetteer places) or the Location Manager point. array( lat, lon, radius ) or null.
 */
function ukfd_near_point( $a ) {
	$name = $a[8] ?? $a[0];
	if ( 3 === (int) $a[4] && isset( $a[6], $a[7] ) ) {
		return array( (float) $a[6], (float) $a[7], (int) $a[3] ?: 25 ); // a gazetteer place: its own centre
	}
	if ( 1 === (int) $a[4] ) {
		$l = ukfd_near_lm( $name, $a[1], $a[5] );
		$g = $l ? ( ukfd_near_gaz( $name, $a[5], $l ) ?: ukfd_near_gaz( $a[0], $a[5], $l ) ) : ( ukfd_near_gaz( $name, $a[5] ) ?: null );
		if ( $g ) {
			return array( $g[0], $g[1], 25 ); // the town centre (OSM) rather than the venue-based Location Manager point
		}
		return $l ? array( $l[0], $l[1], 25 ) : null;
	}
	return null;
}

/** Hint words => nation ("NI", "N Ireland", "Cymru", "Scotland"; the country typos in ukfd_sp_area_aliases too). */
function ukfd_near_nation_words() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m = array( 'uk' => '', 'gb' => '', 'united kingdom' => '', 'great britain' => '', 'n i' => 'Northern Ireland', 'ulster' => 'Northern Ireland', 'northern ireland uk' => 'Northern Ireland' );
	foreach ( ukfd_countries() as $c ) {
		$m[ ukfd_near_norm( $c ) ] = $c;
	}
	foreach ( ukfd_sp_area_aliases() as $al => $to ) {
		if ( $to[0] === $to[1] ) {
			$m[ ukfd_near_norm( $al ) ] = $to[1];
		}
	}
	return $m;
}

/**
 * A nation or county hint: array( 'nation' => name|'' , 'county' => normalised county|'' , 'ni_cty' => bool ) or null.
 * Counties: any county / council-area row or county alias in our table ("County Down", "Co Down", "Gwynedd", "Kent").
 */
function ukfd_near_hint( $h ) {
	$n = ukfd_near_norm( $h );
	if ( '' === $n ) {
		return null;
	}
	$NW = ukfd_near_nation_words();
	if ( isset( $NW[ $n ] ) ) {
		return array( 'nation' => $NW[ $n ], 'county' => '', 'ni_cty' => false );
	}
	foreach ( ukfd_near_rows()[ $n ] ?? array() as $a ) {
		$k = (int) $a[4];
		if ( 2 === $k ) {
			return array( 'nation' => (string) $a[5], 'county' => '', 'ni_cty' => false );
		}
		if ( 0 === $k || ( 3 === $k && '' === (string) $a[1] ) ) { // county page, or a gazetteer council area / district
			return array( 'nation' => (string) $a[5], 'county' => ukfd_near_cty( $a[8] ?? $a[0] ), 'ni_cty' => 'Northern Ireland' === $a[5] && 0 === $k );
		}
	}
	return null;
}
/** County name without "County"/"Co", normalised ("County Derry / Londonderry" => "derry londonderry"). */
function ukfd_near_cty( $s ) {
	return trim( preg_replace( '/^(county|co) /', '', ukfd_near_norm( $s ) ) );
}
/** Does a row sit in the hinted county? */
function ukfd_near_in_cty( $a, $cty ) {
	if ( '' === $cty ) {
		return true;
	}
	$p = ukfd_near_cty( (string) $a[1] );
	if ( '' === $p ) {
		$p = ukfd_near_cty( $a[8] ?? $a[0] ); // a county row itself
	}
	if ( $p === $cty ) {
		return true;
	}
	$pt = explode( ' ', $p );
	$ct = explode( ' ', $cty );
	return ! array_diff( $ct, $pt ) || ! array_diff( $pt, $ct ); // "londonderry" in "derry londonderry"
}

/**
 * Distinct places for a list of rows: within one nation and name a town / place beats the county or country of the same
 * name ("Cardiff" the town, not the county); rows within 10 miles of each other are one place.
 * Returns list of array( row, point|null ).
 */
function ukfd_near_places( $rows ) {
	$by = array();
	foreach ( $rows as $a ) {
		$by[ ukfd_near_norm( $a[8] ?? $a[0] ) . '|' . $a[5] ][] = $a;
	}
	$out = array();
	foreach ( $by as $grp ) {
		$towns = array_values( array_filter( $grp, function ( $a ) { return in_array( (int) $a[4], array( 1, 3 ), true ); } ) );
		if ( ! $towns ) {
			usort( $grp, function ( $x, $y ) { return ukfd_sp_area_rank( $x ) <=> ukfd_sp_area_rank( $y ); } );
			$out[] = array( $grp[0], null );
			continue;
		}
		usort( $towns, function ( $x, $y ) { return (int) $x[4] <=> (int) $y[4] ?: $y[3] <=> $x[3]; } ); // town pages first
		foreach ( $towns as $a ) {
			$pt = ukfd_near_point( $a );
			foreach ( $out as $o ) {
				if ( $pt && $o[1] && $o[0][5] === $a[5] && ukfd_near_mi( $pt[0], $pt[1], $o[1][0], $o[1][1] ) < 10 ) {
					continue 2;
				}
			}
			$out[] = array( $a, $pt );
		}
	}
	// A county / country only counts when no town of that name is left in the same nation ("Newport": the Welsh city).
	$tn = array();
	foreach ( $out as $o ) {
		if ( $o[1] ) {
			$tn[ ukfd_near_norm( $o[0][8] ?? $o[0][0] ) . '|' . $o[0][5] ] = 1;
		}
	}
	return array_values( array_filter( $out, function ( $o ) use ( $tn ) {
		return $o[1] || ! isset( $tn[ ukfd_near_norm( $o[0][8] ?? $o[0][0] ) . '|' . $o[0][5] ] );
	} ) );
}

/**
 * postcodes.io places with this name (exact, or the name followed by more words: "Newcastle" => "Newcastle upon Tyne"),
 * cities and towns only (GB). Cached 30 days in the geocode cache. List of array( name, lat, lon, county, country ).
 */
function ukfd_near_pcio_towns( $name ) {
	$q = trim( (string) $name );
	if ( ! preg_match( '/^[\p{L} .\'’-]{2,40}$/u', $q ) ) {
		return array();
	}
	$key   = 'T|' . strtoupper( $q );
	$cache = get_option( 'ukfd_geocode_cache', array() );
	if ( isset( $cache[ $key ] ) && ( time() - $cache[ $key ]['t'] ) < 30 * DAY_IN_SECONDS ) {
		return (array) $cache[ $key ]['r'];
	}
	$res = wp_remote_get( 'https://api.postcodes.io/places?limit=50&q=' . rawurlencode( $q ), array( 'timeout' => 5, 'user-agent' => 'EverythingCarp/1.0 (' . home_url( '/' ) . ')' ) );
	if ( is_wp_error( $res ) ) {
		return array(); // network error: not cached
	}
	$j   = json_decode( wp_remote_retrieve_body( $res ), true );
	$out = array();
	$nq  = ukfd_near_norm( $q );
	foreach ( (array) ( $j['result'] ?? array() ) as $p ) {
		if ( ! in_array( $p['local_type'] ?? '', array( 'City', 'Town' ), true ) ) {
			continue;
		}
		$pn = ukfd_near_norm( $p['name_1'] ?? '' );
		if ( $pn !== $nq && 0 !== strpos( $pn, $nq . ' ' ) ) {
			continue;
		}
		$out[] = array( (string) $p['name_1'], (float) $p['latitude'], (float) $p['longitude'], (string) ( $p['county_unitary'] ?: ( $p['district_borough'] ?: ( $p['region'] ?? '' ) ) ), (string) ( $p['country'] ?? 'England' ) );
	}
	$out           = array_slice( $out, 0, 4 );
	$cache[ $key ] = array( 't' => time(), 'r' => $out );
	if ( count( $cache ) > 2000 ) {
		$cache = array_slice( $cache, -1500, null, true );
	}
	update_option( 'ukfd_geocode_cache', $cache, false );
	return $out;
}

/** A "did you mean" option: array( label, where, lat, lon, radius, nation ). */
function ukfd_near_opt( $a, $pt ) {
	$name = $a[8] ?? $a[0];
	if ( ukfd_near_norm( (string) $a[1] ) === ukfd_near_norm( $name ) ) {
		$a[1] = ''; // "Newport, Wales", not "Newport, Newport, Wales"
	}
	return array( $name, ukfd_sp_area_where( $a ), round( $pt[0], 4 ), round( $pt[1], 4 ), (int) $pt[2] ?: 25, (string) $a[5] );
}
/** A postcodes.io town as an option: "Newcastle upon Tyne" (no repeat), "Newcastle Emlyn, Carmarthenshire, Wales". */
function ukfd_near_pcio_opt( $t ) {
	$cty = preg_replace( '/^.* - /', '', (string) $t[3] ); // "Sir Gaerfyrddin - Carmarthenshire"
	$w   = array();
	if ( '' !== $cty && ukfd_near_norm( $cty ) !== ukfd_near_norm( $t[0] ) ) {
		$w[] = $cty;
	}
	if ( 'England' !== $t[4] && '' !== $t[4] ) {
		$w[] = $t[4];
	}
	return array( $t[0], implode( ', ', $w ), round( $t[1], 4 ), round( $t[2], 4 ), 25, $t[4] );
}

/** Split "Name, hint" / "Name hint" into name and hint (the hint must be a nation or county). array( name, hint|null ). */
function ukfd_near_split( $q ) {
	if ( false !== strpos( $q, ',' ) ) {
		$parts = array_map( 'trim', explode( ',', $q ) );
		$name  = array_shift( $parts );
		$hint  = null;
		foreach ( array_reverse( $parts ) as $p ) { // "Bangor, County Down, Northern Ireland": the most specific one that is known
			$h = ukfd_near_hint( $p );
			if ( $h && ( ! $hint || '' !== $h['county'] ) ) {
				$hint = $h;
			}
		}
		return array( $name, $hint );
	}
	$tk = ukfd_fz_tokens( $q, true );
	for ( $l = min( 3, count( $tk ) - 1 ); $l >= 1; $l-- ) {
		$h = ukfd_near_hint( implode( ' ', array_slice( $tk, -$l ) ) );
		if ( $h ) {
			return array( implode( ' ', array_slice( $tk, 0, count( $tk ) - $l ) ), $h );
		}
	}
	return array( $q, null );
}

/** Rows for a normalised name, filtered by a hint. */
function ukfd_near_cands( $norm, $hint ) {
	$rows = ukfd_near_rows()[ $norm ] ?? array();
	if ( $hint ) {
		$rows = array_values( array_filter( $rows, function ( $a ) use ( $hint ) {
			return ( '' === $hint['nation'] || $hint['nation'] === $a[5] ) && ( 2 === (int) $a[4] || ukfd_near_in_cty( $a, $hint['county'] ) );
		} ) );
	}
	return $rows;
}

/**
 * Place a typed location. Returns null to leave it to ukfd_geocode() (postcodes, names we do not have), or one of:
 *   array( 'type' => 'point',  'lat', 'lon', 'label', 'dist', 'fix' => typed text when a close spelling was used )
 *   array( 'type' => 'county', 'label' ) / array( 'type' => 'nation', 'label' )
 *   array( 'type' => 'ambig',  'opts' => list of ukfd_near_opt() )
 *   array( 'type' => 'fail' )
 * 'hinted' => a nation / county hint was used; 'multi' => the name alone is more than one place.
 */
function ukfd_near_resolve( $q ) {
	static $memo = array();
	$q = trim( preg_replace( '/\s+/', ' ', (string) $q ) );
	if ( isset( $memo[ $q ] ) ) {
		return $memo[ $q ];
	}
	$memo[ $q ] = null;
	if ( '' === $q || mb_strlen( $q ) > 60 || ( function_exists( 'ukfd_pc_parse' ) && ukfd_pc_parse( $q ) ) ) {
		return null;
	}
	$full = ukfd_near_norm( $q );
	if ( strlen( $full ) < 2 ) {
		return null;
	}
	$hint = null;
	$name = $q;
	$rows = ukfd_near_cands( $full, null );
	if ( ! $rows ) {
		list( $name, $hint ) = ukfd_near_split( $q );
		if ( $hint && '' !== ukfd_near_norm( $name ) ) {
			$rows = ukfd_near_cands( ukfd_near_norm( $name ), $hint );
		} else {
			$hint = null;
			$name = $q;
		}
	}
	$norm = ukfd_near_norm( $name );
	$fix  = '';
	// A bare Northern Ireland county ("Antrim", "Armagh", "Down") is the county, as in the search box (1.5.59).
	$ni_short = ukfd_sp_ni_short_counties();
	if ( ! $hint && isset( $ni_short[ $norm ] ) ) {
		return $memo[ $q ] = array( 'type' => 'county', 'label' => $ni_short[ $norm ], 'hinted' => false, 'multi' => false );
	}
	if ( ! $rows ) {
		// Not in our table: postcodes.io exact name first (exactly as before 1.5.70), then a close spelling of one of ours.
		if ( ! $hint && function_exists( 'ukfd_geocode' ) ) {
			$g = ukfd_geocode( $q );
			if ( $g ) {
				return $memo[ $q ] = array( 'type' => 'point', 'lat' => $g[0], 'lon' => $g[1], 'label' => $g[2], 'dist' => 25, 'fix' => '', 'hinted' => false, 'multi' => false, 'src' => 'pcio' );
			}
		}
		if ( strlen( $norm ) < 5 && false === strpos( $norm, ' ' ) ) {
			return null;
		}
		unset( $GLOBALS['ukfd_area_fuzzy'], $GLOBALS['ukfd_area_fuzzy_ambig'] );
		$a = ukfd_sp_area_resolve( $norm );
		if ( $a ) {
			$rows = ukfd_near_cands( ukfd_near_norm( $a[8] ?? $a[0] ), $hint );
			$fix  = $q;
		} elseif ( ! empty( $GLOBALS['ukfd_area_fuzzy_ambig'] ) ) {
			$rows = array_values( array_filter( $GLOBALS['ukfd_area_fuzzy_ambig'], function ( $a ) use ( $hint ) {
				return ! $hint || ( ( '' === $hint['nation'] || $hint['nation'] === $a[5] ) && ukfd_near_in_cty( $a, $hint['county'] ) );
			} ) );
			$fix  = $q;
		}
		unset( $GLOBALS['ukfd_area_fuzzy'], $GLOBALS['ukfd_area_fuzzy_ambig'] );
		if ( ! $rows ) {
			return null;
		}
	}
	$places = ukfd_near_places( $rows );
	$multi  = false;
	if ( $hint ) {
		$multi = count( ukfd_near_places( ukfd_near_cands( $norm, null ) ) ) > 1;
	}
	if ( count( $places ) > 1 ) {
		$opts = array();
		foreach ( $places as $p ) {
			if ( $p[1] ) {
				$opts[] = ukfd_near_opt( $p[0], $p[1] );
			}
		}
		return $memo[ $q ] = array( 'type' => 'ambig', 'opts' => $opts, 'hinted' => (bool) $hint, 'multi' => true, 'fix' => $fix );
	}
	list( $a, $pt ) = $places[0];
	$label = $a[8] ?? $a[0];
	if ( ! $pt ) {
		$k = (int) $a[4];
		if ( 2 === $k ) {
			return $memo[ $q ] = array( 'type' => 'nation', 'label' => (string) $a[5], 'hinted' => (bool) $hint, 'multi' => $multi, 'fix' => $fix );
		}
		if ( 0 === $k ) {
			return $memo[ $q ] = array( 'type' => 'county', 'label' => $label, 'hinted' => (bool) $hint, 'multi' => $multi, 'fix' => $fix );
		}
		if ( 1 === $k && '' !== (string) $a[1] ) {
			return $memo[ $q ] = array( 'type' => 'county', 'label' => (string) $a[1], 'hinted' => (bool) $hint, 'multi' => $multi, 'fix' => $fix ); // town without a centre: its county
		}
		return null;
	}
	$res = array( 'type' => 'point', 'lat' => $pt[0], 'lon' => $pt[1], 'label' => $label, 'dist' => $pt[2], 'fix' => $fix, 'hinted' => (bool) $hint, 'multi' => $multi, 'nation' => (string) $a[5], 'src' => 'table' );
	if ( 'Northern Ireland' !== $a[5] ) {
		// England / Scotland / Wales: keep postcodes.io's centre when it is the same place (results as before 1.5.70);
		// if its only place of that name is somewhere else, ask rather than guess.
		$g = function_exists( 'ukfd_geocode' ) ? ukfd_geocode( $label ) : null;
		if ( $g && ukfd_near_mi( $g[0], $g[1], $pt[0], $pt[1] ) <= 15 ) {
			$res['lat']   = $g[0];
			$res['lon']   = $g[1];
			$res['label'] = $g[2];
			$res['src']   = 'pcio';
		} elseif ( $g && ! $hint && '' === $fix ) {
			// postcodes.io's pick is somewhere else. 1.5.71: only a city or town of exactly that name elsewhere makes it a
			// question; a village or hamlet does not ("Brighton" is Brighton and Hove, not the hamlet in Cornwall).
			$opts = array();
			foreach ( ukfd_near_pcio_towns( $label ) as $t ) {
				if ( ukfd_near_norm( $t[0] ) === ukfd_near_norm( $label ) && ukfd_near_mi( $t[1], $t[2], $pt[0], $pt[1] ) > 15 ) {
					$opts[] = ukfd_near_pcio_opt( $t );
				}
			}
			if ( $opts ) {
				array_unshift( $opts, ukfd_near_opt( $a, $pt ) );
				return $memo[ $q ] = array( 'type' => 'ambig', 'opts' => array_slice( $opts, 0, 4 ), 'hinted' => false, 'multi' => true, 'fix' => '' );
			}
		}
		return $memo[ $q ] = $res;
	}
	// Northern Ireland, no hint: a GB city or town of that name, or starting with it ("Newcastle" => Newcastle upon Tyne),
	// makes it a question rather than a silent pick.
	if ( ! $hint ) {
		$opts = array();
		foreach ( ukfd_near_pcio_towns( $label ) as $t ) {
			if ( ukfd_near_mi( $t[1], $t[2], $pt[0], $pt[1] ) > 15 ) {
				$opts[] = ukfd_near_pcio_opt( $t );
			}
		}
		if ( $opts ) {
			array_unshift( $opts, ukfd_near_opt( $a, $pt ) );
			return $memo[ $q ] = array( 'type' => 'ambig', 'opts' => array_slice( $opts, 0, 4 ), 'hinted' => false, 'multi' => true, 'fix' => $fix );
		}
	}
	return $memo[ $q ] = $res;
}

/** The current page's filters, to keep on the "did you mean" links (species, ticket, type...). */
function ukfd_near_keep_args() {
	$skip = array( 'geodir_search', 'stype', 's', 'snear', 'sgeo_lat', 'sgeo_lon', 'dist', 'paged', 'sort_by' );
	$out  = array();
	foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $k, $skip, true ) || ! preg_match( '/^[a-z_]{2,20}$/', (string) $k ) ) {
			continue;
		}
		$out[ $k ] = is_array( $v ) ? array_map( 'sanitize_text_field', wp_unslash( $v ) ) : sanitize_text_field( wp_unslash( $v ) );
	}
	return $out;
}

/** "Did you mean" cards for an ambiguous typed place (same look as the search Area cards). */
function ukfd_near_cards() {
	$x = $GLOBALS['ukfd_near_ambig'] ?? null;
	if ( ! $x || empty( $x['opts'] ) ) {
		return '';
	}
	$keep = ukfd_near_keep_args();
	$li   = '';
	foreach ( $x['opts'] as $o ) {
		list( $name, $where, $lat, $lon, $dist ) = $o;
		$url = add_query_arg( array_merge( array( 'geodir_search' => 1, 'stype' => 'gd_place', 's' => '', 'snear' => rawurlencode( $name . ( '' !== $where ? ', ' . $where : '' ) ), 'sgeo_lat' => $lat, 'sgeo_lon' => $lon, 'dist' => $dist ), array_map( function ( $v ) { return is_array( $v ) ? $v : rawurlencode( $v ); }, $keep ) ), ukfd_search_url() );
		$li .= sprintf(
			'<li class="uf-row uf-clubhit uf-areahit"><div class="uf-rh"><span class="uf-ticon" aria-hidden="true">%1$s</span><div class="uf-tt"><div class="uf-top"><h2><a class="uf-rlink" href="%2$s">%3$s</a></h2></div><p class="uf-rloc">%4$s</p></div></div><div class="uf-tags"><span class="uf-chip g">Area</span></div><div class="uf-rf"><span class="uf-vlink" aria-hidden="true">Search here ›</span></div></li>',
			ukfd_icon( 'pin' ),
			esc_url( $url ),
			esc_html( $name . ( '' !== $where ? ', ' . $where : '' ) . ': venues within ' . $dist . ' miles' ),
			esc_html( 'Search within ' . $dist . ' miles of ' . $name . ( '' !== $where ? ' (' . $where . ')' : '' ) )
		);
	}
	return '<section class="uf-clubhits uf-areahits" aria-label="Places called ' . esc_attr( $x['q'] ) . '"><ul class="uf-list">' . $li . '</ul></section>';
}

/** The message under the search box for an ambiguous typed place. */
function ukfd_near_ambig_msg() {
	$x = $GLOBALS['ukfd_near_ambig'] ?? null;
	if ( ! $x ) {
		return '';
	}
	$eg = $x['opts'][0] ?? null;
	$ex = $eg && '' !== $eg[1] ? ' or add the county, for example “' . $eg[0] . ', ' . $eg[1] . '”' : '';
	$names = array_unique( array_map( function ( $o ) { return $o[0]; }, $x['opts'] ) );
	if ( '' !== (string) ( $x['fix'] ?? '' ) && 1 === count( $names ) ) { // "Bangorr": both Bangors
		return sprintf( 'Closest match to “%s”: there is more than one “%s”. Choose a place below%s. Showing all venues until then.', $x['q'], reset( $names ), $ex );
	}
	return sprintf( 'There is more than one “%s”. Choose a place below%s. Showing all venues until then.', $x['q'], $ex );
}
