<?php
/**
 * 1.6.43 (SEO): filtered /places/ URLs (any filter or sort query: ?water=, ?acc=, ?glamp=, ?night=, ?species=, ?sort_by= ...)
 * are noindex,follow with the canonical on the clean list URL, the same rule ?acc= and ?sort_by= already had and the
 * same as /places/ pages 2+. Clean /places/, /location/ and venue URLs are unchanged. Tracking/paging keys don't count.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_s43_filter_query() {
	foreach ( array_keys( (array) $_GET ) as $k ) { // phpcs:ignore WordPress.Security.NonceVerification
		$k = strtolower( (string) $k );
		if ( in_array( $k, array( 'pg', 'paged', 'ecv', 'gclid', 'fbclid', 'msclkid', 'ref' ), true ) || 0 === strpos( $k, 'utm_' ) ) {
			continue;
		}
		return true;
	}
	return false;
}
function ukfd_s43_places_path() {
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
	$base = (string) wp_parse_url( function_exists( 'ukfd_places_url' ) ? ukfd_places_url() : home_url( '/places/' ), PHP_URL_PATH );
	return '' !== $base && 0 === strpos( trailingslashit( $path ), trailingslashit( $base ) );
}
add_filter( 'ukfd_listing_indexable', function ( $ok ) {
	return ( $ok && ukfd_s43_places_path() && ukfd_s43_filter_query() ) ? false : $ok;
}, 20 );
/* Tracking keys never end up in a canonical (e.g. /places/?utm_source=x -> /places/). */
function ukfd_s43_strip_tracking( $url ) {
	if ( ! is_string( $url ) || false === strpos( $url, '?' ) ) {
		return $url;
	}
	$q = array();
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
	$drop = array_filter( array_keys( $q ), function ( $k ) { return 0 === strpos( strtolower( $k ), 'utm_' ) || in_array( strtolower( $k ), array( 'gclid', 'fbclid', 'msclkid', 'ecv', 'ref' ), true ); } );
	return $drop ? remove_query_arg( $drop, $url ) : $url;
}
add_filter( 'wpseo_canonical', 'ukfd_s43_strip_tracking', 99 );
add_filter( 'ukfd_listing_canonical', 'ukfd_s43_strip_tracking', 99 );
