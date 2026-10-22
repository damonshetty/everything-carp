<?php
/**
 * 1.6.25 NEARBY: "Near {Town}" on Location Manager town pages (/location/<country>/<county>/<town>/).
 * Damon 22 Oct 2026: /location/england/cheshire/warrington/ listed only the two venues whose address town is
 * "Warrington"; dozens more sit a few miles out under Lymm, Culcheth, Stockton Heath...
 *
 * - The exact-town list is unchanged (commercial fisheries first, then A–Z, paged by 10).
 * - Under it (page 1 only): other published venues within UKFD_NB_MILES of the town centre, nearest first, up to
 *   UKFD_NB_MAX, as the same listing cards (badges, prices, species) with "4.1 miles away". Then a link to the full
 *   distance search (/search/?snear=Town&sgeo_lat/lon&dist=10, sorted nearest).
 * - Town centre: gazetteer town (Wales / Scotland / NI) > postcodes.io town (GB, cached 30 days) nearest the Location
 *   Manager point > average of the town's own venues > the Location Manager point (which is the first venue's pin).
 * - Left out: venues in this town (already listed), password-protected or Yoast-noindex venues, rivers when "Show river
 *   venues" is off (theme SQL filter), and trout fisheries while "Trout fishery" is hidden in Settings > Filters.
 * - Cached per town in a transient keyed by the [venue_list] cache generation (ukfd_flush_cache: venue save / delete,
 *   filter and river settings) and ukfd_nb_gen (ukfd_venue_changed from scripts). 12 h.
 * - ItemList JSON-LD "Fishing venues near {Town}" with the nearby venues (no venue repeats the town ItemList).
 * - Noindex rules are NOT changed: thin pages still count exact-town venues only (inc/thin-1618.php, inc/location.php).
 * Filter ukfd_nb_on (bool, default true) switches it off.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'UKFD_NB_MILES' ) ) {
	define( 'UKFD_NB_MILES', 10 );
}
if ( ! defined( 'UKFD_NB_MAX' ) ) {
	define( 'UKFD_NB_MAX', 30 );
}
function ukfd_nb_on() {
	return (bool) apply_filters( 'ukfd_nb_on', true );
}
add_action( 'ukfd_venue_changed', function () {
	update_option( 'ukfd_nb_gen', time(), false );
}, 20 );

/** Town centre: array( lat, lon, source ) or null. */
function ukfd_nb_centre( $loc, $ids, $net = true, $avg = null ) {
	global $wpdb;
	$lm = function_exists( 'ukfd_near_lm' ) ? ukfd_near_lm( $loc['city'], $loc['region'], $loc['country'] ) : null;
	if ( null === $avg && $ids ) {
		$r = $wpdb->get_row( 'SELECT AVG(latitude) a, AVG(longitude) o, COUNT(*) n FROM ' . ukfd_table() . ' WHERE latitude <> \'\' AND longitude <> \'\' AND post_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')', ARRAY_A );
		if ( $r && (int) $r['n'] > 0 ) {
			$avg = array( (float) $r['a'], (float) $r['o'] );
		}
	}
	$ref = $lm ?: $avg;
	if ( function_exists( 'ukfd_near_gaz' ) && 'England' !== $loc['country'] ) {
		$g = ukfd_near_gaz( $loc['city'], $loc['country'], $ref );
		if ( $g ) {
			return array( $g[0], $g[1], 'gazetteer' );
		}
	}
	if ( $ref && function_exists( 'ukfd_near_pcio_towns' ) && 'Northern Ireland' !== $loc['country'] ) {
		$best = null;
		$bd   = 12;
		$pc = array();
		if ( $net ) {
			$pc = ukfd_near_pcio_towns( $loc['city'] );
		} else { // 1.6.26: search index build: only towns already looked up (no network calls for ~900 towns)
			static $gc = null;
			if ( null === $gc ) {
				$gc = (array) get_option( 'ukfd_geocode_cache', array() );
			}
			$pc = (array) ( $gc[ 'T|' . strtoupper( trim( (string) $loc['city'] ) ) ]['r'] ?? array() );
		}
		foreach ( $pc as $t ) {
			if ( ukfd_near_norm( $t[0] ) !== ukfd_near_norm( $loc['city'] ) ) {
				continue;
			}
			$d = ukfd_haversine( $ref[0], $ref[1], $t[1], $t[2] );
			if ( $d < $bd ) {
				$best = $t;
				$bd   = $d;
			}
		}
		if ( $best ) {
			return array( $best[1], $best[2], 'postcodes.io' );
		}
	}
	if ( $avg ) {
		return array( $avg[0], $avg[1], 'venue average' );
	}
	return $lm ? array( $lm[0], $lm[1], 'location manager' ) : null;
}

/** Nearby venues for a town: array( 'c' => centre, 'list' => array( array( id, miles ) ), 'more' => int ). Cached. */
function ukfd_nb_data( $loc, $ids ) {
	$key = 'ukfd_nb_' . md5( strtolower( $loc['country'] . '|' . $loc['region'] . '|' . $loc['city'] ) . '|' . get_option( 'ukfd_vl_gen', 0 ) . '|' . get_option( 'ukfd_nb_gen', 0 ) . '|' . UKFD_NB_MILES . '|' . UKFD_NB_MAX );
	$d   = get_transient( $key );
	if ( is_array( $d ) ) {
		return $d;
	}
	$d = array( 'c' => ukfd_nb_centre( $loc, $ids ), 'list' => array(), 'total' => 0 );
	// 1.6.26: the search index counts with cached town centres only. When this page found a centre the index did not
	// have yet (first postcodes.io look-up for the town), rebuild the index so its count matches this page.
	$off = ukfd_nb_centre( $loc, $ids, false );
	if ( $d['c'] && ( ! $off || $off[2] !== $d['c'][2] ) ) {
		update_option( 'ukfd_nb_cgen', time(), false );
		if ( function_exists( 'ukfd_sidx_flush' ) ) {
			ukfd_sidx_flush();
		}
	}
	if ( $d['c'] ) {
		$all = ukfd_nb_within( $d['c'], strtolower( $loc['country'] . '|' . $loc['region'] . '|' . $loc['city'] ), array_flip( $ids ) );
		$d['total'] = count( $all );
		$d['list']  = array_slice( $all, 0, UKFD_NB_MAX );
	}
	set_transient( $key, $d, 12 * HOUR_IN_SECONDS );
	return $d;
}

/**
 * Venues the "Near" lists may show (same rules everywhere, 1.6.26 shared with the search index): published, with a pin,
 * not password-protected, not Yoast-noindex, rivers left out by the theme SQL filter when hidden, trout fisheries left out
 * while "Trout fishery" is hidden in Settings > Filters. List of array( id, lat, lon, "country|region|city" ). Per request.
 */
function ukfd_nb_candidates() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	global $wpdb;
	$trout = function_exists( 'ukfd_fs_hidden' ) && ukfd_fs_hidden( 'type', 'trout' ) ? ' AND NOT ' . ukfd_trout_only_sql( 'd' ) : ''; // 1.6.29
	$m     = array();
	foreach ( (array) $wpdb->get_results( 'SELECT d.post_id, d.latitude, d.longitude, d.country, d.region, d.city FROM ' . ukfd_join() . " LEFT JOIN {$wpdb->postmeta} ni ON ni.post_id = d.post_id AND ni.meta_key = '_yoast_wpseo_meta-robots-noindex'
		 WHERE d.post_status = 'publish' AND p.post_password = '' AND ( ni.meta_value IS NULL OR ni.meta_value <> '1' ){$trout}
		 AND d.latitude <> '' AND d.longitude <> ''", ARRAY_A ) as $r ) {
		$m[] = array( (int) $r['post_id'], (float) $r['latitude'], (float) $r['longitude'], strtolower( $r['country'] . '|' . $r['region'] . '|' . $r['city'] ) );
	}
	return $m;
}

/** Candidates within UKFD_NB_MILES of $c that are not in town $tk (nor in $own ids): array( array( id, miles ) ), nearest first. */
function ukfd_nb_within( $c, $tk, $own = array() ) {
	list( $la, $lo ) = $c;
	$dla = UKFD_NB_MILES / 69.0;
	$dlo = UKFD_NB_MILES / max( 1, 69.17 * cos( deg2rad( $la ) ) );
	$all = array();
	foreach ( ukfd_nb_candidates() as $v ) {
		if ( $v[3] === $tk || isset( $own[ $v[0] ] ) || abs( $v[1] - $la ) > $dla || abs( $v[2] - $lo ) > $dlo ) {
			continue;
		}
		$mi = ukfd_haversine( $la, $lo, $v[1], $v[2] );
		if ( $mi <= UKFD_NB_MILES ) {
			$all[] = array( $v[0], round( $mi, 2 ) );
		}
	}
	usort( $all, function ( $a, $b ) {
		return $a[1] <=> $b[1] ?: $a[0] <=> $b[0];
	} );
	return $all;
}

/**
 * 1.6.26: "within 10 miles" counts for every town page, for the search suggestions. "country|region|city" => count.
 * Same centre and rules as the town page, except that postcodes.io is only read from its cache (no network here).
 */
function ukfd_nb_town_counts() {
	global $wpdb;
	$avg = array();
	foreach ( (array) $wpdb->get_results( 'SELECT d.country, d.region, d.city, AVG(d.latitude) a, AVG(d.longitude) o FROM ' . ukfd_join() . " WHERE d.latitude <> '' AND d.longitude <> '' GROUP BY d.country, d.region, d.city", ARRAY_A ) as $r ) {
		$avg[ strtolower( $r['country'] . '|' . $r['region'] . '|' . $r['city'] ) ] = array( (float) $r['a'], (float) $r['o'] );
	}
	$out = array();
	foreach ( (array) $wpdb->get_results( "SELECT DISTINCT country, region, city FROM {$wpdb->prefix}geodir_post_locations WHERE city <> ''", ARRAY_A ) as $l ) {
		$tk = strtolower( $l['country'] . '|' . $l['region'] . '|' . $l['city'] );
		if ( ! isset( $avg[ $tk ] ) ) {
			continue; // no venues: no town page in the suggestions
		}
		$c = ukfd_nb_centre( $l, array(), false, $avg[ $tk ] );
		$out[ $tk ] = $c ? count( ukfd_nb_within( $c, $tk ) ) : 0;
	}
	return $out;
}

/** Full distance search for the town ("See all N within 10 miles"). */
function ukfd_nb_search_url( $loc, $c ) {
	return add_query_arg( array(
		'geodir_search' => 1,
		'stype'         => 'gd_place',
		's'             => '',
		'snear'         => rawurlencode( $loc['city'] ),
		'sgeo_lat'      => round( $c[0], 5 ),
		'sgeo_lon'      => round( $c[1], 5 ),
		'dist'          => UKFD_NB_MILES,
		'sort_by'       => 'distance_asc',
	), ukfd_search_url() );
}

/** Is the "Near {Town}" block shown on this request? Returns the data or null. */
function ukfd_nb_for_page( $loc, $ids ) {
	if ( ! ukfd_nb_on() || ! $loc || 'city' !== $loc['type'] || '' === (string) $loc['city'] || max( 1, (int) ( $_GET['pg'] ?? 1 ) ) > 1 ) {
		return null;
	}
	$d = ukfd_nb_data( $loc, $ids );
	return $d['c'] ? $d : null;
}

/** HTML for the section (also the "none nearby" line). $start = number of the first card. */
function ukfd_nb_html( $loc, $ids ) {
	$d = ukfd_nb_for_page( $loc, $ids );
	if ( ! $d ) {
		return '';
	}
	$town = $loc['city'];
	$h    = 'Near ' . $town;
	if ( ! $d['list'] ) {
		return '<section class="uf-loc-list uf-nb" aria-labelledby="uf-nb-h"><h2 id="uf-nb-h">' . esc_html( $h ) . '</h2><p class="uf-nb-none">No other venues listed within ' . (int) UKFD_NB_MILES . ' miles of ' . esc_html( $town ) . '. <a href="' . esc_url( add_query_arg( 'dist', 25, remove_query_arg( 'dist', ukfd_nb_search_url( $loc, $d['c'] ) ) ) ) . '">Search within 25 miles</a></p></section>';
	}
	global $wpdb;
	$pids = array_map( function ( $x ) { return (int) $x[0]; }, $d['list'] );
	$rows = array();
	foreach ( (array) $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content, p.post_modified FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', $pids ) . ')', ARRAY_A ) as $r ) {
		$rows[ (int) $r['post_id'] ] = $r;
	}
	$ctx   = array( 'f' => array(), 'loc' => true, 'lat' => $d['c'][0], 'lon' => $d['c'][1], 'dist' => UKFD_NB_MILES );
	$cards = '';
	$n     = count( $ids );
	foreach ( $pids as $pid ) {
		if ( isset( $rows[ $pid ] ) ) {
			$cards .= ukfd_result_card( $rows[ $pid ], ++$n, $ctx );
		}
	}
	$cards = str_replace( '<li class="uf-row" id="v-', '<li class="uf-row uf-nb-row" id="nb-', $cards ); // ids stay unique; map stays the town's own venues
	$shown = count( $pids );
	$cnt   = $d['total'] > $shown
		? sprintf( 'The nearest %s of %s other venues within %d miles of %s centre, nearest first.', number_format_i18n( $shown ), number_format_i18n( $d['total'] ), UKFD_NB_MILES, $town )
		: sprintf( '%s within %d miles of %s centre, nearest first.', ukfd_ucfirst( ukfd_venues( $d['total'] ) ), UKFD_NB_MILES, $town );
	$more  = sprintf( '<p class="uf-nb-more"><a class="uf-btn green" href="%s">%s</a></p>', esc_url( ukfd_nb_search_url( $loc, $d['c'] ) ), esc_html( $d['total'] > $shown ? 'See all ' . number_format_i18n( $d['total'] ) . ' within ' . UKFD_NB_MILES . ' miles' : 'Search near ' . $town ) );
	return '<section class="uf-loc-list uf-nb" aria-labelledby="uf-nb-h"><h2 id="uf-nb-h">' . esc_html( $h ) . '</h2><p class="uf-nb-cnt">' . esc_html( $cnt ) . '</p><ol class="uf-list uf-nb-list" aria-labelledby="uf-nb-h">' . $cards . '</ol>' . $more . '</section>';
}

/**
 * 1.6.26: the "Near {Town}" venues for the page map, as the points endpoint's rows plus the card number:
 * array( lat, lon, name, url, place line, id, number ). Page 1 only (same as the section).
 */
function ukfd_nb_map_points( $loc, $ids ) {
	$d = ukfd_nb_for_page( $loc, $ids );
	if ( ! $d || ! $d['list'] ) {
		return array();
	}
	global $wpdb;
	$pids = array_map( function ( $x ) { return (int) $x[0]; }, $d['list'] );
	$rows = array();
	foreach ( (array) $wpdb->get_results( 'SELECT d.* , p.post_title FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', $pids ) . ')', ARRAY_A ) as $r ) {
		$rows[ (int) $r['post_id'] ] = $r;
	}
	$out = array();
	$n   = count( $ids );
	foreach ( $pids as $pid ) {
		if ( ! isset( $rows[ $pid ] ) ) {
			continue;
		}
		$r     = $rows[ $pid ];
		$out[] = array( round( (float) $r['latitude'], 5 ), round( (float) $r['longitude'], 5 ), html_entity_decode( $r['post_title'], ENT_QUOTES ), get_permalink( $pid ), ukfd_place_line( $r ), $pid, ++$n );
	}
	return $out;
}

/** ItemList JSON-LD for the nearby venues (page 1 only; none of them is in the town's own ItemList). */
function ukfd_nb_ld( $loc, $ids ) {
	$d = ukfd_nb_for_page( $loc, $ids );
	if ( ! $d || ! $d['list'] ) {
		return '';
	}
	$own   = array_flip( $ids );
	$items = array();
	foreach ( $d['list'] as $x ) {
		if ( isset( $own[ $x[0] ] ) ) {
			continue;
		}
		$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'url' => get_permalink( $x[0] ), 'name' => html_entity_decode( get_the_title( $x[0] ), ENT_QUOTES ) );
	}
	if ( ! $items ) {
		return '';
	}
	return '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'        => 'https://schema.org',
		'@type'           => 'ItemList',
		'name'            => 'Fishing venues near ' . $loc['city'],
		'itemListOrder'   => 'https://schema.org/ItemListOrderAscending',
		'numberOfItems'   => count( $items ),
		'itemListElement' => $items,
	), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
}

/*
 * 1.6.27 TOWN-INTRO (Damon 22 Oct 2026): the town counts people read say the nearby venues too, everywhere a town or
 * postcode is shown with a count: "2 venues in Warrington, plus 48 more within 10 miles". The "more" number is the same
 * ukfd_nb_data() total as the "Near {Town}" section and the 1.6.26 search suggestions. Counties and countries unchanged.
 * Meta / OG descriptions are NOT changed (Dan's Yoast entries and our generated ones stay as they were).
 */

/** Other venues within UKFD_NB_MILES of the town (not in it), or null when the nearby lists are off / no centre. */
function ukfd_nb_count( $loc, $ids = null ) {
	if ( ! ukfd_nb_on() || ! $loc || '' === (string) ( $loc['city'] ?? '' ) ) {
		return null;
	}
	if ( null === $ids ) {
		$ids = ukfd_location_venue_ids( array_merge( $loc, array( 'type' => 'city' ) ) );
	}
	$d = ukfd_nb_data( $loc, $ids );
	return $d['c'] ? (int) $d['total'] : null;
}

/** "2 venues in Warrington, plus 48 more within 10 miles" (no ", plus" part when none nearby). Plain text. */
function ukfd_nb_in_plus( $n, $town, $m ) {
	$s = ukfd_venues( $n ) . ' in ' . $town;
	return $m ? $s . ', plus ' . number_format_i18n( $m ) . ' more within ' . UKFD_NB_MILES . ' miles' : $s;
}

/** Town row (country, region, city + slugs) for a typed name, nearest to the point when several share it. */
function ukfd_nb_town_by_name( $name, $lat = null, $lon = null ) {
	global $wpdb;
	$name = trim( (string) $name );
	if ( '' === $name || mb_strlen( $name ) > 60 ) {
		return null;
	}
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT country, region, city, country_slug, region_slug, city_slug, latitude, longitude FROM {$wpdb->prefix}geodir_post_locations WHERE city = %s", $name ), ARRAY_A );
	$best = null;
	$bd   = INF;
	foreach ( $rows as $r ) {
		$d = ( null !== $lat && null !== $lon ) ? ukfd_haversine( $lat, $lon, (float) $r['latitude'], (float) $r['longitude'] ) : 0;
		if ( $d < $bd ) {
			$best = $r;
			$bd   = $d;
		}
	}
	if ( ! $best || ( null !== $lat && $bd > 15 ) ) {
		return null;
	}
	return $best + array( 'label' => $best['city'], 'type' => 'city' );
}

/**
 * Town for a postcode search: the town whose centre (same centre as its town page, cached look-ups only) is nearest the
 * point, within 4 miles. Towns whose venues' average is more than 8 miles off are not tried.
 */
function ukfd_nb_town_near_point( $lat, $lon ) {
	global $wpdb;
	$best = null;
	$bd   = 4;
	foreach ( (array) $wpdb->get_results( 'SELECT d.country, d.region, d.city, AVG(d.latitude) a, AVG(d.longitude) o FROM ' . ukfd_join() . " WHERE d.latitude <> '' AND d.longitude <> '' AND d.city <> '' GROUP BY d.country, d.region, d.city", ARRAY_A ) as $r ) {
		if ( ukfd_haversine( $lat, $lon, (float) $r['a'], (float) $r['o'] ) > 8 ) {
			continue;
		}
		$c = ukfd_nb_centre( $r, array(), false, array( (float) $r['a'], (float) $r['o'] ) );
		$d = $c ? ukfd_haversine( $lat, $lon, $c[0], $c[1] ) : INF;
		if ( $d < $bd ) {
			$best = $r;
			$bd   = $d;
		}
	}
	if ( ! $best ) {
		return null;
	}
	$t = ukfd_nb_town_by_name( $best['city'], $lat, $lon );
	return ( $t && $t['region'] === $best['region'] ) ? $t : null;
}

/** Search results: "Warrington town page: 2 venues in Warrington, plus 48 more within 10 miles." ('' when no town page). */
function ukfd_nb_search_line( $c ) {
	if ( ! ukfd_nb_on() || ! empty( $c['term'] ) || array_diff( array_keys( (array) $c['f'] ), array( 'sort' ) ) ) {
		return ''; // only plain place searches: with filters the counts would not match the page
	}
	$t = null;
	if ( '' !== $c['kw'] && ! $c['loc'] && function_exists( 'ukfd_nt_ids' ) && '' !== (string) ( ukfd_nt_ids( $c['kw'] )['town'] ?? '' ) ) {
		$t = ukfd_nb_town_by_name( ukfd_nt_ids( $c['kw'] )['town'] );
	} elseif ( $c['loc'] && '' === $c['kw'] && null !== $c['lat'] ) {
		$pc = function_exists( 'ukfd_pc_parse' ) && ukfd_pc_parse( $c['near'] );
		$t  = $pc ? ukfd_nb_town_near_point( $c['lat'], $c['lon'] ) : ukfd_nb_town_by_name( preg_replace( '/,.*$/', '', $c['near'] ), $c['lat'], $c['lon'] );
	}
	if ( ! $t ) {
		return '';
	}
	$ids = ukfd_location_venue_ids( $t );
	if ( ! $ids ) {
		return '';
	}
	$m   = ukfd_nb_count( $t, $ids );
	$url = home_url( user_trailingslashit( 'location/' . $t['country_slug'] . '/' . $t['region_slug'] . '/' . $t['city_slug'] ) );
	return sprintf( '<a href="%s">%s town page</a>: %s.', esc_url( $url ), esc_html( $t['city'] ), esc_html( ukfd_nb_in_plus( count( $ids ), $t['city'], $m ) ) );
}
