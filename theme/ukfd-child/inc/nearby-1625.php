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
function ukfd_nb_centre( $loc, $ids ) {
	global $wpdb;
	$lm = function_exists( 'ukfd_near_lm' ) ? ukfd_near_lm( $loc['city'], $loc['region'], $loc['country'] ) : null;
	$avg = null;
	if ( $ids ) {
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
		foreach ( ukfd_near_pcio_towns( $loc['city'] ) as $t ) {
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
	global $wpdb;
	$d = array( 'c' => ukfd_nb_centre( $loc, $ids ), 'list' => array(), 'total' => 0 );
	if ( $d['c'] ) {
		list( $la, $lo ) = $d['c'];
		$dla  = UKFD_NB_MILES / 69.0;
		$dlo  = UKFD_NB_MILES / max( 1, 69.17 * cos( deg2rad( $la ) ) );
		$trout = function_exists( 'ukfd_fs_hidden' ) && ukfd_fs_hidden( 'type', 'trout' ) ? " AND d.venue_type <> 'trout_fishery'" : '';
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT d.post_id, d.latitude, d.longitude FROM ' . ukfd_join() . " LEFT JOIN {$wpdb->postmeta} ni ON ni.post_id = d.post_id AND ni.meta_key = '_yoast_wpseo_meta-robots-noindex'
			 WHERE d.post_status = 'publish' AND p.post_password = '' AND ( ni.meta_value IS NULL OR ni.meta_value <> '1' ){$trout}
			 AND d.latitude <> '' AND d.longitude <> '' AND NOT ( d.country = %s AND d.region = %s AND d.city = %s )
			 AND d.latitude BETWEEN %f AND %f AND d.longitude BETWEEN %f AND %f",
			$loc['country'], $loc['region'], $loc['city'], $la - $dla, $la + $dla, $lo - $dlo, $lo + $dlo
		), ARRAY_A );
		$own = array_flip( $ids );
		$all = array();
		foreach ( (array) $rows as $r ) {
			$id = (int) $r['post_id'];
			if ( isset( $own[ $id ] ) ) {
				continue;
			}
			$mi = ukfd_haversine( $la, $lo, (float) $r['latitude'], (float) $r['longitude'] );
			if ( $mi <= UKFD_NB_MILES ) {
				$all[] = array( $id, round( $mi, 2 ) );
			}
		}
		usort( $all, function ( $a, $b ) {
			return $a[1] <=> $b[1] ?: $a[0] <=> $b[0];
		} );
		$d['total'] = count( $all );
		$d['list']  = array_slice( $all, 0, UKFD_NB_MAX );
	}
	set_transient( $key, $d, 12 * HOUR_IN_SECONDS );
	return $d;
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
