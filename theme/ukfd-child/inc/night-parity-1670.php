<?php
/**
 * 1.6.70 NIGHT-PARITY: one rule for "night fishing", everywhere.
 *
 * The site has two night lists that disagree:
 *   - the filter (?night=yes, homepage tile, county "Night fishing" chips, guides) uses the venue field night_fishing_filter = Yes
 *     (not Membership closed / Syndicate / Residents only; ukfd_night_where() in inc/data.php);
 *   - the GeoDirectory tag page /places/tags/night-fishing/ lists whoever carries the "Night fishing" TAG.
 * On the 26 Nov 2026 export the tag page lists 406 venues and the filter 434 ("Night fishing: 406 venues" vs "434 venues"): 40 venues
 * whose field says Yes were never tagged (4 of Wales's 7, so Welsh night waters were missing from the tag page), and 3 tagged
 * venues are field = No. Anyone arriving on the tag page (venue-page tag links, old links, shared links) saw a different list.
 *
 * Fix, theme only, no data change: the tag page 301-redirects to the filter list /places/?night=yes, keeping every other filter,
 * keyword and location in the query string, and the page number ( /page/2/ -> /page/2/ of /places/ ). The tag stays in the
 * database untouched; scripts/maintenance/night-tag-sync-1670.php (dry run by default) can re-sync it later if wanted.
 * Kill switch: define( 'UKFD_NIGHT_PARITY_OFF', true ) or add_filter( 'ukfd_night_parity_on', '__return_false' ).
 */
defined( 'ABSPATH' ) || exit;

function ukfd_night_parity_on() {
	return ! ( defined( 'UKFD_NIGHT_PARITY_OFF' ) && UKFD_NIGHT_PARITY_OFF ) && (bool) apply_filters( 'ukfd_night_parity_on', true );
}

/** Destination for the night-fishing tag page, or '' when this request is not that page. */
function ukfd_night_parity_target() {
	if ( is_admin() || ! ukfd_night_parity_on() || ! function_exists( 'is_tax' ) || ! is_tax( 'gd_place_tags', 'night-fishing' ) ) {
		return '';
	}
	$args = array();
	foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $k, array( 'night', 'paged' ), true ) ) {
			continue;
		}
		$args[ $k ] = is_array( $v ) ? array_map( 'sanitize_text_field', wp_unslash( $v ) ) : sanitize_text_field( wp_unslash( $v ) );
	}
	$args  = array( 'night' => 'yes' ) + $args;
	$base  = function_exists( 'ukfd_places_url' ) ? ukfd_places_url() : home_url( '/places/' );
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( $paged > 1 ) {
		$base = trailingslashit( $base ) . 'page/' . $paged . '/';
	}
	return $base . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
}

add_action(
	'template_redirect',
	function () {
		$to = ukfd_night_parity_target();
		if ( '' !== $to ) {
			wp_safe_redirect( $to, 301, 'UKFD' );
			exit;
		}
	},
	2
);

/** Rewrite the night-fishing tag archive URL to the filter list, so menus, chips and get_term_link() do not keep pointing at the old page. */
function ukfd_night_parity_filter_url() {
	return function_exists( 'ukfd_places_url' ) ? ukfd_places_url( array( 'night' => 'yes' ) ) : home_url( '/places/?night=yes' );
}
function ukfd_night_parity_rewrite_href( $url ) {
	if ( ! $url || ! ukfd_night_parity_on() ) {
		return $url;
	}
	$path = wp_parse_url( $url, PHP_URL_PATH );
	if ( is_string( $path ) && preg_match( '#/places/tags/night-fishing(?:/page/(\d+))?/?$#', $path, $m ) ) {
		$to = ukfd_night_parity_filter_url();
		if ( ! empty( $m[1] ) && (int) $m[1] > 1 ) {
			$to = trailingslashit( function_exists( 'ukfd_places_url' ) ? ukfd_places_url() : home_url( '/places/' ) ) . 'page/' . (int) $m[1] . '/?night=yes';
		}
		$q = wp_parse_url( $url, PHP_URL_QUERY );
		if ( $q ) {
			$to .= ( false === strpos( $to, '?' ) ? '?' : '&' ) . $q;
		}
		return $to;
	}
	return $url;
}
add_filter( 'term_link', function ( $url, $term ) {
	if ( $term && 'night-fishing' === ( $term->slug ?? '' ) && 'gd_place_tags' === ( $term->taxonomy ?? '' ) ) {
		return ukfd_night_parity_filter_url();
	}
	return $url;
}, 10, 2 );
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	foreach ( (array) $items as $it ) {
		if ( ! empty( $it->url ) ) {
			$it->url = ukfd_night_parity_rewrite_href( $it->url );
		}
	}
	return $items;
} );
