<?php
/**
 * 1.6.45 (REVIEW-1644 #3): /places/category/river-fishing/ is noindex,follow with its canonical on the river carp
 * guide (/guides/river-carp-fishing/). No redirect: the category list still works for visitors.
 */
defined( 'ABSPATH' ) || exit;

/** [url, count] of the river carp guide, or null when it is not published. */
function ukfd_s45_river_guide() {
	if ( ! function_exists( 'ukfd_guides' ) ) {
		return null;
	}
	$g = ukfd_guides();
	return isset( $g['river-carp-fishing'] ) ? array( ukfd_guides_url( 'river-carp-fishing' ), count( $g['river-carp-fishing']['ids'] ) ) : null;
}
function ukfd_s45_is_river_cat() {
	if ( ! function_exists( 'ukfd_is_listing' ) || ! ukfd_is_listing() ) {
		return false;
	}
	$c = ukfd_listing_ctx();
	return ! empty( $c['term'] ) && 'river-fishing' === $c['term']->slug && 'gd_placecategory' === $c['term']->taxonomy;
}
add_filter( 'ukfd_listing_indexable', function ( $ok ) {
	return ( $ok && ukfd_s45_is_river_cat() && ukfd_s45_river_guide() ) ? false : $ok;
}, 30 );
add_filter( 'wpseo_canonical', function ( $url ) {
	if ( ukfd_s45_is_river_cat() && ( $rg = ukfd_s45_river_guide() ) ) {
		return $rg[0];
	}
	return $url;
}, 100 );
/* The noindex river category (and its area pages) is not in the sitemaps. */
add_filter( 'wpseo_sitemap_entry', function ( $url ) {
	if ( is_array( $url ) && ! empty( $url['loc'] ) && false !== strpos( $url['loc'], '/category/river-fishing/' ) && ukfd_s45_river_guide() ) {
		return false;
	}
	return $url;
}, 20 );
