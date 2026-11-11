<?php
/**
 * 1.6.0 NEARBY-TOWNS: anglers search by the town they think a venue is in ("Warrington"), which is often not the postal
 * town (Partridge Lakes is "Culcheth", Meadow View is "Lymm").
 *
 * - GeoDirectory field nearby_towns (Text, admin-only; wp-admin > Places > edit venue > "Nearby towns"): comma list,
 *   most relevant first. Pre-filled from each venue's map pin (scripts/nearby-towns/, GeoNames cities5000, CC BY 4.0);
 *   Dan can correct it by hand. The town in the address is left out.
 * - Search: a word or phrase that is a town in the address (city) or in nearby_towns adds those venues to the keyword
 *   search (/search/ and the /?s= site search), including a close spelling of a town we know ("Warington"). Address
 *   matches rank above nearby-town matches; a venue NAME containing the words still ranks first.
 * - Venue page: "Near: Warrington, Newton-le-Willows" small line under the address.
 * Read-only: no database writes (the field is filled by the setup script, not by page views).
 */
defined( 'ABSPATH' ) || exit;

/** "Warrington, Lymm" => array( 'Warrington', 'Lymm' ) (trimmed, de-duplicated, at most 6). */
function ukfd_nt_list( $v ) {
	$out = array();
	foreach ( preg_split( '/\s*[,;\n]\s*/', (string) $v ) as $t ) {
		$t = trim( wp_strip_all_tags( $t ) );
		if ( '' !== $t && ! in_array( mb_strtolower( $t ), array_map( 'mb_strtolower', $out ), true ) ) {
			$out[] = $t;
		}
	}
	return array_slice( $out, 0, 6 );
}

/** Normalised town => array( 'addr' => ids, 'near' => ids ) for published venues (memoised per request). */
function ukfd_nt_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	global $wpdb;
	$map = array();
	$T   = ukfd_table();
	if ( ! $wpdb->get_var( "SHOW COLUMNS FROM $T LIKE 'nearby_towns'" ) ) {
		$rows = $wpdb->get_results( 'SELECT d.post_id, d.city, d.latitude, d.longitude, NULL AS nearby_towns FROM ' . ukfd_join(), ARRAY_A );
	} else {
		$rows = $wpdb->get_results( 'SELECT d.post_id, d.city, d.latitude, d.longitude, d.nearby_towns FROM ' . ukfd_join(), ARRAY_A );
	}
	$GLOBALS['ukfd_nt_ll'] = array();
	foreach ( (array) $rows as $r ) {
		$id = (int) $r['post_id'];
		$c  = ukfd_fz_norm( $r['city'] );
		$GLOBALS['ukfd_nt_ll'][ $id ] = array( (float) $r['latitude'], (float) $r['longitude'] );
		if ( '' !== $c ) {
			$map[ $c ]['addr'][] = $id;
		}
		foreach ( ukfd_nt_list( $r['nearby_towns'] ) as $t ) {
			$t = ukfd_fz_norm( $t );
			if ( '' !== $t && $t !== $c ) {
				$map[ $t ]['near'][] = $id;
			}
		}
	}
	return $map;
}

/**
 * Venues for a typed town: array( 'addr' => ids, 'near' => ids, 'town' => label used ). Exact town name first; then a
 * close spelling or alias of a town in our place table ("Warington", "Londonderry"), never a county or nation.
 */
function ukfd_nt_ids( $kw ) {
	static $memo = array();
	$n = ukfd_fz_norm( $kw );
	if ( isset( $memo[ $n ] ) ) {
		return $memo[ $n ];
	}
	$out = array( 'addr' => array(), 'near' => array(), 'town' => '' );
	if ( strlen( $n ) < 3 || mb_strlen( $n ) > 40 || substr_count( $n, ' ' ) > 3 || ( function_exists( 'ukfd_pc_parse' ) && ukfd_pc_parse( $kw ) ) ) {
		return $memo[ $n ] = $out;
	}
	$map = ukfd_nt_map();
	$key = isset( $map[ $n ] ) ? $n : '';
	if ( '' === $key && strlen( $n ) >= 5 && function_exists( 'ukfd_sp_area_resolve' ) ) {
		$keep = array( $GLOBALS['ukfd_area_fuzzy'] ?? null, $GLOBALS['ukfd_area_fuzzy_ambig'] ?? null );
		$a    = ukfd_sp_area_resolve( $n );
		$GLOBALS['ukfd_area_fuzzy']       = $keep[0];
		$GLOBALS['ukfd_area_fuzzy_ambig'] = $keep[1];
		if ( null === $keep[0] ) {
			unset( $GLOBALS['ukfd_area_fuzzy'] );
		}
		if ( null === $keep[1] ) {
			unset( $GLOBALS['ukfd_area_fuzzy_ambig'] );
		}
		if ( $a && in_array( (int) $a[4], array( 1, 3 ), true ) ) { // town or place rows only
			$t = ukfd_fz_norm( $a[8] ?? $a[0] );
			if ( isset( $map[ $t ] ) ) {
				$key = $t;
			}
		}
	}
	if ( '' === $key ) {
		return $memo[ $n ] = $out;
	}
	$out['addr'] = array_values( array_unique( $map[ $key ]['addr'] ?? array() ) );
	$out['near'] = array_values( array_diff( array_unique( $map[ $key ]['near'] ?? array() ), $out['addr'] ) );
	$out['town'] = $key;
	// Nearest first: distance from the town centre (our place table), else from the middle of its address venues.
	$A  = function_exists( 'ukfd_sp_area_names' ) ? ukfd_sp_area_names() : array();
	$ll = $GLOBALS['ukfd_nt_ll'] ?? array();
	$c  = ( isset( $A[ $key ] ) && in_array( (int) $A[ $key ][4], array( 1, 3 ), true ) && ! empty( $A[ $key ][6] ) ) ? array( (float) $A[ $key ][6], (float) $A[ $key ][7] ) : null;
	if ( ! $c && $out['addr'] ) {
		$la = $lo = 0;
		foreach ( $out['addr'] as $id ) {
			$la += $ll[ $id ][0] ?? 0;
			$lo += $ll[ $id ][1] ?? 0;
		}
		$c = array( $la / count( $out['addr'] ), $lo / count( $out['addr'] ) );
	}
	if ( $c ) {
		$d = array();
		foreach ( $out['near'] as $id ) {
			$p        = $ll[ $id ] ?? array( 0, 0 );
			$d[ $id ] = ( $p[0] - $c[0] ) ** 2 + ( ( $p[1] - $c[1] ) * cos( deg2rad( $c[0] ) ) ) ** 2;
		}
		asort( $d );
		$out['near'] = array_map( 'intval', array_keys( $d ) );
	}
	return $memo[ $n ] = $out;
}

/** Venue page line under the address: "Near: Warrington, Newton-le-Willows" (empty when the field is blank). */
function ukfd_nt_line( $r ) {
	$t = ukfd_nt_list( $r['nearby_towns'] ?? '' );
	if ( ! $t ) {
		return '';
	}
	$o = array();
	foreach ( $t as $x ) { // 1.6.69.5: link a town only when its page is indexable
		$u   = function_exists( 'ukfd_il_near_town_url' ) ? ukfd_il_near_town_url( $r, $x ) : '';
		$o[] = $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( $x ) . '</a>' : esc_html( $x );
	}
	return '<p class="uf-neart">Near: ' . implode( ', ', $o ) . '</p>';
}
