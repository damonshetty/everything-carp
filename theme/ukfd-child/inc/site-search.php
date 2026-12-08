<?php
/**
 * 1.5.92 SITE-SEARCH: the standard WordPress search (/?s=, core Search blocks, get_search_form()) becomes one site search.
 *
 * - Venues first (gd_place, published; Trout fisheries left out unless the words ask for trout, like the filter panel),
 *   matched with the venue search's own helpers: exact name / lake name, close spellings (ukfd_fuzzy_suggest,
 *   ukfd_kw_extra_ids), towns, counties, nations, postcodes and aliases (ukfd_sp_intent: "Londonderry" = Derry),
 *   and words with a filter ("hot tub", "night fishing").
 * - Shown as the normal venue cards, with "See all on the map" (/search/ with the same words) and, when the words are a
 *   place or postcode, a "venues near …" link to the located results.
 * - Matching pages and posts below, in their own section (the main query: posts + pages only, paginated).
 * - Nothing found: the venue search's helpful empty state (did you mean, similar places, popular venues).
 * Every plain search form posts to /?s= (one place for every search box); the /search/ venue finder is unchanged.
 * Search results are always noindex. Read-only: no database writes.
 */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/city-search.php'; // CITY-SEARCH trial

/** A plain site search (not GeoDirectory's /search/ venue finder). */
function ukfd_ws_is() {
	return is_search() && ! isset( $_GET['geodir_search'] ) && ! ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'search' ) );
}

function ukfd_ws_query() {
	$q = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) get_search_query( false ) ) ) );
	$q = preg_replace( '/\b(?:host\s+tub|hottub)(s?)\b/i', 'hot tub$1', $q ); // same typo fix as the venue search
	return mb_substr( $q, 0, 80 );
}

/* Main query: pages and posts only (venues are listed above them by the block), 10 a page; utility pages left out. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || isset( $_GET['geodir_search'] ) ) {
		return;
	}
	$q->set( 'post_type', array( 'post', 'page' ) );
	$q->set( 'posts_per_page', 10 );
	$skip = array();
	foreach ( array( 'account', 'sign-in', 'register', 'saved', 'compare', 'add-listing', 'search', 'location', 'report-a-change' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			$skip[] = (int) $p->ID;
		}
	}
	if ( $skip ) {
		$q->set( 'post__not_in', $skip );
	}
}, 20 );

/* Always noindex, follow (Yoast does the same; this covers the theme without it). */
add_filter( 'wp_robots', function ( $r ) {
	if ( is_search() ) {
		unset( $r['index'], $r['max-image-preview'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 99 );

/* 1.6.8: same rule as an HTTP header on every search page (/?s= and /search/?s=), whatever prints the head. */
add_action( 'template_redirect', function () {
	if ( is_search() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, follow', true );
	}
}, 1 );

/*
 * 1.6.8: venue search titles hold the visitor's own words, and WordPress core prints a pre_get_document_title value as
 * it is. Escape it last (after the 60-character cap); esc_html does not double-encode, so Yoast's own escaping and the
 * og:title / twitter:title copies (which decode first) are unchanged.
 */
add_filter( 'pre_get_document_title', function ( $t ) {
	return '' !== (string) $t && is_search() ? esc_html( $t ) : $t;
}, PHP_INT_MAX );

/* Lean page (theme JS/CSS only, like the venue finder). */
add_filter( 'ukfd_lean_js', function ( $lean ) {
	return $lean || ukfd_ws_is();
} );

/* Search page title: "Chester Lakes – search – Everything Carp" (Yoast's own title wins when it sets one). */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( '' === $t && ukfd_ws_is() ) {
		$q = ukfd_ws_query();
		return ( '' !== $q ? '“' . $q . '” – ' : '' ) . 'Search – ' . get_bloginfo( 'name' );
	}
	return $t;
}, 2000 );

/* Every core search form (Search block, get_search_form()) goes to the site search with one field, s. */
add_filter( 'get_search_form', function ( $form ) {
	return ukfd_ws_form( get_search_query(), 'uf-ws-form-w' );
}, 20 );
add_filter( 'render_block_core/search', function ( $html ) {
	return preg_replace( '/action="[^"]*"/', 'action="' . esc_url( home_url( '/' ) ) . '"', $html, 1 );
} );

function ukfd_ws_form( $val = '', $cls = '' ) {
	static $n = 0;
	$id = 'uf-ws-' . ( ++$n );
	return '<form class="uf-search uf-search-sm uf-ws-form ' . esc_attr( $cls ) . '" role="search" action="' . esc_url( home_url( '/' ) ) . '" method="get">'
		. '<label class="uf-sr" for="' . $id . '">Search venues, towns, postcodes and articles</label>' . ukfd_icon( 'search' )
		. '<input id="' . $id . '" type="search" name="s" value="' . esc_attr( $val ) . '" placeholder="Venue, town, postcode or topic" autocomplete="off" enterkeyhint="search">'
		. '<button type="submit">Search</button></form>';
}

/** /search/ venue-finder URL for $args (same shape as every other link to it). */
function ukfd_ws_finder_url( $args ) {
	return add_query_arg( array_map( function ( $v ) { return is_array( $v ) ? array_map( 'rawurlencode', $v ) : rawurlencode( $v ); }, array_merge( array( 'geodir_search' => '1', 'stype' => 'gd_place' ), $args ) ), ukfd_search_url() ); // 1.6.70: facility lists (fac[]) pass through
}

/**
 * Venue matches for $q (memoised): ids (best first, at most $max), total, map (all-results URL), near (label, url),
 * fix (a close spelling of a place that was used, e.g. Londonderry → Derry).
 */
function ukfd_ws_venues( $q, $max = 6 ) {
	static $memo = array();
	if ( isset( $memo[ $q ] ) ) {
		return $memo[ $q ];
	}
	global $wpdb;
	$T     = ukfd_table();
	$J     = ukfd_join();
	$n     = ukfd_fz_norm( $q );
	$trout = (bool) preg_match( '/\b(trout|fly|game)\b/', $n );
	$nt    = $trout ? '' : ' AND NOT ' . ukfd_trout_only_sql( 'd' ); // 1.6.29: carp + trout venues stay
	$out   = array( 'ids' => array(), 'total' => 0, 'map' => ukfd_ws_finder_url( array( 's' => $q ) ), 'near' => null, 'fix' => '' );
	if ( '' === $n ) {
		return $memo[ $q ] = $out;
	}
	$dist_sql = function ( $lat, $lon ) {
		global $wpdb;
		return $wpdb->prepare( '( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) )', $lat, $lat, $lon );
	};
	$sql_ids = function ( $where, $order, $lim ) use ( $J, $nt ) {
		global $wpdb;
		$ids   = array_map( 'intval', (array) $wpdb->get_col( "SELECT p.ID FROM $J WHERE 1=1 $nt $where ORDER BY $order LIMIT " . (int) $lim ) );
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE 1=1 $nt $where" );
		// 1.6.17 (review S8): trout fisheries are left out here, so the area card ("28 venues in Lincolnshire county",
		// every venue) and this count (25) differ; remember that, so the heading can say "carp & coarse".
		$GLOBALS['ukfd_ws_trout_left'] = '' !== $nt ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE 1=1 AND " . ukfd_trout_only_sql( 'd' ) . " $where" ) : 0;
		return array( $ids, $total );
	};

	// 1. A postcode ("CW12", "CW12 4", "CW12 4AB"): nearest venues, within 15 miles.
	$x = null;
	if ( ukfd_pc_parse( $q ) ) {
		$g = ukfd_pc_locate( $q );
		if ( $g ) {
			$d = $dist_sql( $g[0], $g[1] );
			list( $out['ids'], $out['total'] ) = $sql_ids( " AND d.latitude <> '' AND $d <= 15", "$d ASC", $max );
			$args       = array( 's' => '', 'snear' => $g[2], 'sgeo_lat' => (string) round( $g[0], 5 ), 'sgeo_lon' => (string) round( $g[1], 5 ), 'dist' => '15' );
			$out['map'] = ukfd_ws_finder_url( $args );
			$out['near'] = array( 'label' => strtoupper( $g[2] ), 'url' => $out['map'], 'dist' => 15 );
			return $memo[ $q ] = $out;
		}
	} elseif ( function_exists( 'ukfd_city_match' ) && ( $cm = ukfd_city_match( $q ) ) ) {
		// CITY-SEARCH: a city is always "near X": 20 miles (London 15), commercial first then nearest; widen 25/30/35 until 15+ venues, then 50 if under 5.
		list( $cname, $clat, $clon, $ctypo ) = $cm;
		$d    = $dist_sql( $clat, $clon );
		$base = 'London' === $cname ? 15 : 20;
		$want = ukfd_city_radius_req();
		$rad  = $want ?: $base;
		$cnt  = function ( $r ) use ( $J, $nt, $d ) {
			global $wpdb;
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $J WHERE 1=1 $nt AND d.latitude <> '' AND $d <= " . (int) $r );
		};
		$widened = 0;
		if ( ! $want ) {
			// CITY-LABELS v2 rule, same for every city: start at 20 miles (London 15); while fewer than 15 venues, widen
			// 25 -> 30 -> 35 miles; if still fewer than 5 (rural Scotland / NI), one last step to 50.
			foreach ( array( 25, 30, 35 ) as $wr ) {
				if ( $cnt( $rad ) >= 15 ) {
					break;
				}
				$widened = $base;
				$rad     = $wr;
			}
			if ( $cnt( $rad ) < 5 ) {
				$widened = $base;
				$rad     = 50;
			}
		}
		$cr    = function_exists( 'ukfd_commercial_rank_sql' ) ? ukfd_commercial_rank_sql( 'p.ID' ) : '';
		$order = ( '' !== $cr ? "{$cr} ASC, " : '' ) . "$d ASC";
		list( $out['ids'], $out['total'] ) = $sql_ids( " AND d.latitude <> '' AND $d <= $rad", $order, $max );
		$args        = array( 's' => '', 'snear' => $cname, 'sgeo_lat' => (string) round( $clat, 5 ), 'sgeo_lon' => (string) round( $clon, 5 ), 'dist' => (string) $rad );
		$out['map']  = ukfd_ws_finder_url( $args );
		$town        = function_exists( 'ukfd_sp_intent' ) ? ukfd_sp_intent( $cname ) : null;
		$turl        = ( $town && ! empty( $town['place']['area'] ) && 'county' !== ( $town['place']['type'] ?? '' ) && function_exists( 'ukfd_sp_area_url' ) ) ? ukfd_sp_area_url( $town['place']['area'] ) : '';
		$out['near'] = array( 'label' => $cname, 'url' => $out['map'], 'dist' => $rad );
		// Venues named after the city ("Stoke-on-Trent AS", "Manchester Ship Canal"), wherever they are: an extra strip.
		$named = array();
		$cw    = ukfd_fz_norm( preg_replace( '/[-]/', ' ', $cname ) );
		foreach ( ukfd_search_index()['r'] as $row ) {
			if ( false !== strpos( ' ' . ukfd_fz_norm( str_replace( '-', ' ', $row[1] ) ) . ' ', ' ' . $cw . ' ' ) && ! in_array( (int) $row[0], $out['ids'], true ) ) {
				$named[] = (int) $row[0];
			}
		}
		if ( $named ) {
			$named = array_map( 'intval', (array) $wpdb->get_col( "SELECT p.ID FROM $J WHERE p.ID IN (" . implode( ',', $named ) . ") $nt ORDER BY p.post_title LIMIT 8" ) );
		}
		$out['city'] = array( 'name' => $cname, 'q' => $q, 'typo' => $ctypo, 'dist' => $rad, 'base' => $base, 'widened' => $widened, 'chosen' => (bool) $want, 'town' => $turl, 'named' => $named );
		return $memo[ $q ] = $out;
	} else {
		$x = ukfd_sp_intent( $q );
	}

	// 2. Words with a place and/or filters ("Londonderry", "carp Witney", "hot tub", "night fishing Kent").
	if ( $x && ! empty( $x['ambig_only'] ) ) {
		return $memo[ $q ] = $out; // two places of that name: the area cards say which
	}
	ukfd_ws_name_scores( $q, $n, $trout );
	$names  = $GLOBALS['ukfd_ws_raw'][ $q ] ?? array(); // 1.6.0: name matches only; a town in the address / nearby_towns must not turn a place search into a name search
	arsort( $names );
	$strong = array_keys( array_filter( $names, function ( $s ) { return $s >= 0.86; } ) );
	if ( $names && reset( $names ) >= 3 ) {
		if ( $x && ! empty( $x['place']['area'] ) && function_exists( 'ukfd_sp_area_url' ) ) { // still offer the place ("Fishing near Chester")
			$out['near'] = array( 'label' => $x['place']['label'], 'url' => ukfd_sp_area_url( $x['place']['area'] ), 'dist' => isset( $x['place']['lat'] ) ? (int) ( $x['place']['dist'] ?? 25 ) : 0 );
		}
		$x = null; // the words are in a venue's name ("Chester Lakes"): a name search, not "lakes near Chester"
	}
	if ( $x && ( $x['place'] || $x['f'] ) ) {
		$where = $x['f'] ? ukfd_filter_sql( $x['f'], 'd' ) : '';
		if ( '' !== $x['kw'] ) {
			$like   = '%' . $wpdb->esc_like( $x['kw'] ) . '%';
			$where .= $wpdb->prepare( ' AND ( p.post_title LIKE %s OR p.post_content LIKE %s )', $like, $like );
		}
		$p     = $x['place'];
		$order = 'p.post_title ASC';
		$fargs = array();
		foreach ( $x['f'] as $k => $v ) {
			$fargs[ $k ] = ( is_array( $v ) && 'fac' !== $k ) ? implode( ',', $v ) : $v; // 1.6.70: keep fac[] so the map link lists the same venues as the count
		}
		$out['intent'] = $x; // 1.6.70 PLAIN-SEARCH: chips and "Didn't understand" under the search box
		if ( $p && isset( $p['lat'] ) ) { // town or place: within its radius, the town itself first
			$dist   = (int) ( $p['dist'] ?? 25 ) ?: 25;
			$d      = $dist_sql( $p['lat'], $p['lon'] );
			$where .= " AND d.latitude <> '' AND $d <= $dist";
			$ntn    = function_exists( 'ukfd_nt_ids' ) ? ukfd_nt_ids( $p['label'] )['near'] : array(); // 1.6.0: address town, then nearby towns
			$order  = $wpdb->prepare( 'CASE WHEN d.city = %s THEN 0', $p['label'] ) . ( $ntn ? ' WHEN d.post_id IN (' . implode( ',', array_map( 'intval', $ntn ) ) . ') THEN 1' : '' ) . " ELSE 2 END, $d ASC";
			$args   = array( 's' => $x['kw'], 'snear' => $p['label'], 'sgeo_lat' => (string) round( $p['lat'], 5 ), 'sgeo_lon' => (string) round( $p['lon'], 5 ), 'dist' => (string) $dist ) + $fargs;
			$near   = ! empty( $p['area'] ) && function_exists( 'ukfd_sp_area_url' ) ? ukfd_sp_area_url( $p['area'] ) : ukfd_ws_finder_url( $args );
			$out['near'] = array( 'label' => $p['label'], 'url' => $near, 'dist' => $dist );
			$out['map']  = ukfd_ws_finder_url( $args );
		} elseif ( $p && 'county' === $p['type'] ) {
			$where .= $wpdb->prepare( ' AND d.county = %s', $p['label'] );
			$out['near'] = array( 'label' => $p['label'], 'url' => ! empty( $p['area'] ) ? ukfd_sp_area_url( $p['area'] ) : ukfd_ws_finder_url( array( 's' => '', 'county' => $p['label'] ) + $fargs ), 'dist' => 0 );
			$out['map']  = ukfd_ws_finder_url( array( 's' => $x['kw'], 'county' => $p['label'] ) + $fargs );
		} elseif ( $p && 'country' === $p['type'] ) {
			$where .= $wpdb->prepare( ' AND d.country = %s', $p['label'] );
			$out['near'] = array( 'label' => $p['label'], 'url' => function_exists( 'ukfd_country_url' ) ? ukfd_country_url( $p['label'] ) : ukfd_ws_finder_url( array( 's' => '', 'nation' => ukfd_country_slug( $p['label'] ) ) ), 'dist' => 0 );
			$out['map']  = ukfd_ws_finder_url( array( 's' => $x['kw'], 'nation' => ukfd_country_slug( $p['label'] ) ) + $fargs );
		} else {
			$out['map'] = ukfd_ws_finder_url( array( 's' => $x['kw'] ) + $fargs );
		}
		if ( ! empty( $x['place_fix'] ) && ! $strong ) {
			$out['fix'] = $x['place_fix']['to'];
		}
		$cr = function_exists( 'ukfd_commercial_rank_sql' ) ? ukfd_commercial_rank_sql( 'p.ID' ) : ''; // 1.6.8 COMMERCIAL-PRIORITY
		if ( '' !== $cr ) {
			$order = "{$cr} ASC, {$order}";
		}
		list( $out['ids'], $out['total'] ) = $sql_ids( $where, $order, $max );
		if ( $strong && ! $x['f'] ) { // a close spelling of a venue name goes first ("chestr lakes" → Chester Lakes)
			$top          = array_slice( array_map( 'intval', $strong ), 0, 3 );
			$out['ids']   = array_slice( array_values( array_unique( array_merge( $top, $out['ids'] ) ) ), 0, $max );
			$out['total'] = max( $out['total'], count( $out['ids'] ) );
		}
		if ( $out['ids'] ) {
			return $memo[ $q ] = $out;
		}
	}

	$score = ukfd_ws_name_scores( $q, $n, $trout );
	arsort( $score );
	// Keep the close ones: a clear name hit is not padded out with weak fuzzy guesses.
	$top   = $score ? reset( $score ) : 0;
	$score = array_filter( $score, function ( $s ) use ( $top ) { return $s >= min( $top - 0.2, 2 ); } );
	// 1.6.8 COMMERCIAL-PRIORITY: an exact venue name (score 4+) stays on top, then commercial fisheries, then the others;
	// best score first inside each group (stable sort keeps arsort's order for equal keys).
	$cm  = function_exists( 'ukfd_commercial_ids' ) ? array_flip( array_map( 'intval', (array) ukfd_commercial_ids() ) ) : array();
	$ord = array_keys( $score );
	$pos = array_flip( $ord );
	usort( $ord, function ( $a, $b ) use ( $score, $cm, $pos ) {
		$ga = ( $score[ $a ] >= 4 ? 0 : ( isset( $cm[ (int) $a ] ) ? 1 : 2 ) );
		$gb = ( $score[ $b ] >= 4 ? 0 : ( isset( $cm[ (int) $b ] ) ? 1 : 2 ) );
		return $ga <=> $gb ?: $pos[ $a ] <=> $pos[ $b ];
	} );
	$score = array_replace( array_flip( $ord ), $score );
	$out['ids']   = array_slice( array_map( 'intval', array_keys( $score ) ), 0, $max );
	$out['total'] = count( $score );
	return $memo[ $q ] = $out;
}

/** Venue-name scores for $q: id => score (3+ = the words are in the venue name, 2 = lake name / close spelling, <1 fuzzy). */
function ukfd_ws_name_scores( $q, $n, $trout ) {
	static $memo = array();
	if ( isset( $memo[ $q ] ) ) {
		return $memo[ $q ];
	}
	global $wpdb;
	$T  = ukfd_table();
	$J  = ukfd_join();
	$nt = $trout ? '' : ' AND NOT ' . ukfd_trout_only_sql( 'd' );
	// Names: whole words in a venue name first, then lake names / close spellings / synonyms, then fuzzy matches.
	$idx   = ukfd_search_index();
	$score = array();
	$pad   = ' ' . $n . ' ';
	foreach ( $idx['r'] as $row ) {
		$tn = ' ' . ukfd_fz_norm( $row[1] ) . ' ';
		if ( false !== strpos( $tn, $pad ) ) {
			$score[ $row[0] ] = 3 + ( 0 === strpos( $tn, $pad ) ? 0.5 : 0 ) + ( trim( $tn ) === $n ? 1 : 0 );
		}
	}
	foreach ( ukfd_kw_extra_ids( $q ) as $id ) {
		$score[ $id ] = max( $score[ $id ] ?? 0, 2 );
	}
	// 1.6.0 NEARBY-TOWNS: the words are a town: venues with it in the address (3.6), then venues near it (3.2), above
	// venues that only carry the town in their name ("… Warrington AA", 3–3.5); an exact venue name (4+) stays first.
	$GLOBALS['ukfd_ws_raw'][ $q ] = $score; // name-only scores (before the town boosts) for the place-or-name decision
	$xt = ukfd_kw_extra( $q );
	foreach ( array_keys( $xt['addr'] ?? array() ) as $id ) {
		$score[ $id ] = max( $score[ $id ] ?? 0, 3.6 );
	}
	$nn = array_keys( $xt['near'] ?? array() ); // commercial fisheries first (as the venue finder), then nearest to the town
	$cm = function_exists( 'ukfd_commercial_ids' ) ? array_flip( array_map( 'intval', (array) ukfd_commercial_ids() ) ) : array();
	foreach ( $nn as $i => $id ) {
		$score[ $id ] = max( $score[ $id ] ?? 0, 3.2 + ( isset( $cm[ (int) $id ] ) ? 0.2 : 0 ) + 0.1 * ( 1 - $i / max( 1, count( $nn ) ) ) );
	}
	foreach ( ukfd_fuzzy_suggest( $q, 30, 0.72 ) as $s ) {
		$score[ $s[0][0] ] = max( $score[ $s[0][0] ] ?? 0, (float) $s[1] );
	}
	if ( ! $score && mb_strlen( $n ) >= 4 ) { // last resort: the words in a venue's description
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM $J WHERE p.post_content LIKE %s $nt LIMIT 60", $like ) ) as $id ) {
			$score[ (int) $id ] = 0.5;
		}
	}
	if ( $score && ! $trout ) {
		$ids  = implode( ',', array_map( 'intval', array_keys( $score ) ) );
		$keep = array_flip( array_map( 'intval', (array) $wpdb->get_col( "SELECT post_id FROM $T WHERE post_id IN ($ids) AND NOT " . ukfd_trout_only_sql( $T ) ) ) );
		$score = array_intersect_key( $score, $keep );
	}
	if ( $score && ! $trout ) {
		$ids   = implode( ',', array_map( 'intval', array_keys( $score ) ) );
		$keep  = array_flip( array_map( 'intval', (array) $wpdb->get_col( "SELECT post_id FROM $T WHERE post_id IN ($ids) AND NOT " . ukfd_trout_only_sql( $T ) ) ) );
		$score = array_intersect_key( $score, $keep );
	}
	$GLOBALS['ukfd_ws_raw'][ $q ] = array_intersect_key( $GLOBALS['ukfd_ws_raw'][ $q ] ?? array(), $score ); // same trout rule
	arsort( $score );
	return $memo[ $q ] = $score;
}

/** Venue rows for cards, in $ids order. */
function ukfd_ws_rows( $ids ) {
	if ( ! $ids ) {
		return array();
	}
	global $wpdb;
	$by = array();
	foreach ( $wpdb->get_results( 'SELECT d.*, p.ID, p.post_title, p.post_content, p.post_modified FROM ' . ukfd_join() . ' WHERE p.ID IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')', ARRAY_A ) as $r ) {
		$by[ (int) $r['ID'] ] = $r;
	}
	return array_values( array_filter( array_map( function ( $id ) use ( $by ) { return $by[ $id ] ?? null; }, $ids ) ) );
}

add_action( 'init', function () {
	register_block_type( 'ukfd/site-search', array(
		'render_callback' => 'ukfd_render_site_search',
		'supports'        => array( 'html' => false ),
	) );
} );

function ukfd_render_site_search() {
	global $wp_query;
	$q     = ukfd_ws_query();
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$v     = ( '' !== $q && 1 === $paged ) ? ukfd_ws_venues( $q, 30 ) : array( 'ids' => array(), 'total' => 0 );
	if ( '' !== $q && 1 === $paged && function_exists( 'ukfd_kw_extra' ) ) { // 1.6.42 (REVIEW-1641 SHOULD-7): venues on a named river first
		$rv = array_map( 'intval', array_keys( ukfd_kw_extra( $q )['river'] ?? array() ) );
		if ( $rv ) {
			$v['ids']   = array_slice( ukfd_sp_canals_last( array_values( array_unique( array_merge( $rv, array_map( 'intval', (array) $v['ids'] ) ) ) ), $rv ), 0, max( 30, count( (array) $v['ids'] ) ) ); // 1.6.43 (REVIEW-1642 #2, #4): all venues up to 30; canal stretches after real river matches
			$v['total'] = max( (int) $v['total'], count( array_unique( array_merge( $rv, array_map( 'intval', (array) $v['ids'] ) ) ) ) );
			if ( empty( $v['map'] ) ) {
				$v['map'] = ukfd_ws_finder_url( array( 's' => $q ) );
			}
		}
	}
	$nv    = (int) $v['total'];
	$np    = (int) $wp_query->found_posts;
	ob_start();
	?>
<div class="uf uf-ws"><div class="uf-wrap">
	<h1 class="uf-ws-h"><?php echo '' !== $q ? 'Search results' : 'Search Everything Carp'; /* 1.6.70 review: the query stays in the box and the chips */ ?></h1>
	<?php echo ukfd_ws_form( $q ); // phpcs:ignore ?>
	<?php if ( '' !== $q && 1 === $paged ) : ?>
		<?php if ( ! empty( $v['city'] ) ) { echo ukfd_city_block( $v ); } // phpcs:ignore -- CITY-SEARCH ?>
		<?php echo ( empty( $v['city'] ) && ! empty( $v['intent'] ) && function_exists( 'ukfd_ps_chips_html' ) ) ? ukfd_ps_chips_html( $q, $v['intent'] ) : ''; // phpcs:ignore -- PLAIN-SEARCH: escaped inside ?>
		<?php if ( empty( $v['city'] ) && ! empty( $v['fix'] ) && ukfd_fz_norm( $v['fix'] ) !== ukfd_fz_norm( $q ) ) : ?>
			<p class="uf-ws-fix">Showing venues in and around <b><?php echo esc_html( $v['fix'] ); ?></b>.</p>
		<?php endif; ?>
		<?php
		$cards = empty( $v['city'] ) && function_exists( 'ukfd_sp_area_cards' ) && ! ukfd_pc_parse( $q ) ? ukfd_sp_area_cards( $q ) : ''; // CITY-SEARCH: the city block replaces the cards
		echo $cards; // phpcs:ignore -- town / county / country cards ("Londonderry" → Derry)
		?>
		<?php if ( $v['ids'] ) : ?>
		<section class="uf-ws-sec" aria-labelledby="uf-ws-v">
			<div class="uf-ws-sh"><h2 id="uf-ws-v">Venues <span class="uf-ws-n"><?php echo esc_html( ( $nv > count( $v['ids'] ) ? 'top ' . count( $v['ids'] ) . ' of ' : '' ) . ( ! empty( $GLOBALS['ukfd_ws_trout_left'] ) ? number_format_i18n( $nv ) . ' carp & coarse ' . ( 1 === $nv ? 'venue' : 'venues' ) : ukfd_venues( $nv ) ) ); // 1.6.17; 1.6.42: "top 6 of 10 venues" so the count matches the cards (REVIEW-1641 SHOULD-7) ?></span></h2>
				<a class="uf-ws-all" href="<?php echo esc_url( $v['map'] ); ?>"><?php echo ukfd_icon( 'pin' ); // phpcs:ignore ?><?php echo $nv > count( $v['ids'] ) ? 'See them all on the map' : 'See all on the map'; // 1.6.42: no number here; the map search can match a few more (close spellings, lake names) ?></a></div>
			<?php if ( ! empty( $v['near'] ) && empty( $v['city'] ) ) : ?>
				<p class="uf-ws-near"><?php echo ukfd_icon( 'pin' ); // phpcs:ignore ?><a href="<?php echo esc_url( $v['near']['url'] ); ?>">Fishing <?php echo $v['near']['dist'] ? 'near ' : 'in '; ?><?php echo esc_html( $v['near']['label'] ); ?></a><?php echo $v['near']['dist'] ? ' <span>within ' . (int) $v['near']['dist'] . ' miles, nearest first</span>' : ''; ?></p>
			<?php endif; ?>
			<div class="uf-cards"><?php foreach ( ukfd_ws_rows( $v['ids'] ) as $r ) { echo ukfd_card( $r ); } // phpcs:ignore ?></div>
		</section>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<section class="uf-ws-sec" aria-labelledby="uf-ws-p">
			<div class="uf-ws-sh"><h2 id="uf-ws-p">Articles &amp; pages <span class="uf-ws-n"><?php echo esc_html( ukfd_num( $np ) ); ?></span></h2></div>
			<ul class="uf-ws-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				$type = 'post' === get_post_type() ? implode( ', ', wp_list_pluck( array_slice( get_the_category(), 0, 1 ), 'name' ) ) : 'Page';
				$ex   = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_excerpt() ) ), 26 );
				?>
				<li><a href="<?php the_permalink(); ?>"><span class="uf-ws-k"><?php echo esc_html( $type ?: 'Article' ); ?><?php echo 'post' === get_post_type() ? ' · ' . esc_html( get_the_date( 'j M Y' ) ) : ''; ?></span><b><?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?></b><?php echo '' !== $ex ? '<span class="uf-ws-ex">' . esc_html( $ex ) . '</span>' : ''; ?></a></li>
			<?php endwhile; ?>
			</ul>
			<?php
			$pl = paginate_links( array( 'total' => $wp_query->max_num_pages, 'current' => $paged, 'mid_size' => 1, 'prev_text' => '‹ Newer', 'next_text' => 'Older ›' ) );
			echo $pl ? '<nav class="uf-ws-pg" aria-label="More results">' . $pl . '</nav>' : ''; // phpcs:ignore
			?>
		</section>
	<?php endif; ?>
	<?php if ( '' !== $q && ! $v['ids'] && empty( $v['city'] ) && ! have_posts() && '' === ( $cards ?? '' ) ) : ?>
		<?php echo str_replace( 'No bites here. Try a different spelling or widen your filters.', 'No bites for that one. Check the spelling, or try a venue name, town, county or postcode.', ukfd_no_results( $q ) ); // phpcs:ignore -- did you mean, similar places, popular venues ?>
	<?php elseif ( '' === $q ) : ?>
		<p class="uf-ws-tip">Type a venue name, town, county or postcode, or a topic such as “hot tub” or “night fishing”.</p>
	<?php endif; ?>
</div></div>
	<?php
	wp_reset_postdata();
	return ob_get_clean();
}
