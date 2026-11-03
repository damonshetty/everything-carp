<?php
/**
 * release 1.6.62 (REVIEW M2): pre-live placeholder check. `wp ukfd prelive-check [--no-fetch] [--max=N]`
 * Fails (exit 1) if "TBC" appears in:
 *  1. the content or title of any published post, page or venue (database);
 *  1b. any field of a published venue (GeoDirectory detail table: price notes, rules, etc.);
 *  2. any theme template or template part (templates/*.html, parts/*.html);
 *  3. the rendered HTML of every published page, plus a sample venue with ?claim=1 when claims are on (unless --no-fetch);
 *  4. PHP strings in a feature that is switched on (claims.php while ukfd_claims_on(), venue-growth.php while ukfd_fv_live()).
 * Code strings in features that are off are listed as "off, not shown" and do not fail, but must be fixed before switching on.
 */
defined( 'ABSPATH' ) || exit;

/** 1.6.62: the scan itself, also used by the deploy runner's verify step. Returns array( fail rows, warn rows, URLs fetched ). */
function ukfd_prelive_scan( $fetch = true, $max = 500 ) {
	global $wpdb;
	$n    = 0;
	$re   = '/\bTBC\b/';
	$fail = array();
	$warn = array();
	foreach ( $wpdb->get_results( "SELECT ID, post_type, post_title, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND ( post_title REGEXP '[[:<:]]TBC[[:>:]]' OR post_content REGEXP '[[:<:]]TBC[[:>:]]' )" ) as $p ) {
		$fail[] = array( 'db', $p->post_type . ' ' . $p->ID, get_permalink( $p->ID ) );
	}
	if ( function_exists( 'ukfd_table' ) ) {
		foreach ( $wpdb->get_results( 'SELECT d.* FROM ' . ukfd_table() . " d WHERE d.post_status = 'publish'", ARRAY_A ) as $r ) {
			foreach ( $r as $k => $v ) {
				if ( is_string( $v ) && preg_match( $re, $v ) ) {
					$fail[] = array( 'venue', $r['post_id'] . ' ' . $r['post_title'] . ' [' . $k . ']', mb_substr( $v, 0, 80 ) );
				}
			}
		}
	}
	$dir = get_stylesheet_directory();
	foreach ( array_merge( (array) glob( $dir . '/templates/*.html' ), (array) glob( $dir . '/parts/*.html' ) ) as $f ) {
		if ( preg_match( $re, (string) file_get_contents( $f ) ) ) {
			$fail[] = array( 'template', str_replace( $dir . '/', '', $f ), '' );
		}
	}
	$on = array(
		'inc/claims.php'       => function_exists( 'ukfd_claims_on' ) && ukfd_claims_on(),
		'inc/venue-growth.php' => function_exists( 'ukfd_fv_live' ) && ukfd_fv_live(),
	);
	foreach ( (array) glob( $dir . '/inc/*.php' ) as $f ) {
		$rel = str_replace( $dir . '/', '', $f );
		foreach ( file( $f ) as $i => $line ) {
			if ( $rel === 'inc/prelive-check.php' || ! preg_match( '/\[[^\]]*\bTBC\]/', $line ) ) { continue; }
			$row = array( 'code', $rel . ':' . ( $i + 1 ), trim( substr( preg_replace( '/^.*?(.{0,40}\[[^\]]*TBC\]).*$/s', '$1', $line ), 0, 80 ) ) );
			if ( ! isset( $on[ $rel ] ) || $on[ $rel ] ) { $fail[] = $row; } else { $warn[] = $row; }
		}
	}
	if ( $fetch ) {
		$urls = array_map( 'get_permalink', get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => (int) $max, 'fields' => 'ids' ) ) );
		if ( function_exists( 'ukfd_guides' ) ) {
			foreach ( array_keys( ukfd_guides() ) as $s ) { $urls[] = ukfd_guides_url( $s ); }
		}
		if ( $on['inc/claims.php'] ) {
			$v = get_posts( array( 'post_type' => 'gd_place', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( $v ) { $urls[] = add_query_arg( 'claim', 1, get_permalink( $v[0] ) ); }
		}
		foreach ( array_unique( $urls ) as $u ) {
			$r = wp_remote_get( $u, array( 'timeout' => 30, 'sslverify' => false ) );
			$c = wp_remote_retrieve_response_code( $r );
			if ( 200 === $c && preg_match( $re, wp_strip_all_tags( preg_replace( '#<(script|style)\b.*?</\1>#is', '', wp_remote_retrieve_body( $r ) ) ) ) ) {
				$fail[] = array( 'page', $u, 'rendered text contains TBC' );
			}
		}
		$n = count( $urls );
	}
	return array( $fail, $warn, $n );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ukfd prelive-check', function ( $args, $assoc ) {
		list( $fail, $warn, $n ) = ukfd_prelive_scan( \WP_CLI\Utils\get_flag_value( $assoc, 'fetch', true ), (int) ( $assoc['max'] ?? 500 ) );
		if ( $n ) { WP_CLI::log( $n . ' URLs fetched.' ); }
		foreach ( $warn as $w ) { WP_CLI::warning( 'off, not shown: ' . implode( '  ', $w ) ); }
		foreach ( $fail as $w ) { WP_CLI::log( 'FAIL ' . implode( '  ', $w ) ); }
		if ( $fail ) { WP_CLI::error( count( $fail ) . ' TBC placeholder(s) would be shown. Not ready for live.' ); }
		WP_CLI::success( 'No TBC shown (' . count( $warn ) . ' in features that are off).' );
	} );
}
