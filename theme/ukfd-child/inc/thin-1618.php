<?php
/**
 * 1.6.18 THIN-PAGES (Damon 21 Oct 2026). Theme code only, no database writes.
 * Town pages and category/tag + town combo pages that list fewer than UKFD_THIN_MIN (2) venues are noindex,follow
 * and are left out of the Yoast / Location Manager sitemaps. They still work for visitors and still link on.
 * County, nation and venue pages are never touched (only town-level URLs are checked), nor plain category/tag pages.
 * Counts use the same rule as the town pages: published venues in that town (and with that category/tag).
 * Filter ukfd_thin_on (bool, default true) switches it all off.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'UKFD_THIN_MIN' ) ) {
	define( 'UKFD_THIN_MIN', 2 );
}
function ukfd_thin_on() {
	return (bool) apply_filters( 'ukfd_thin_on', true );
}

/** Is the current request a thin town / town combo page? */
function ukfd_thin_noindex() {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$r = false;
	if ( is_admin() || ! ukfd_thin_on() || is_singular() ) {
		return $r;
	}
	// Town hub (/places/<country>/<county>/<town>/).
	if ( function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && function_exists( 'ukfd_location_ctx' ) ) {
		$loc = ukfd_location_ctx();
		if ( $loc && 'city' === $loc['type'] && '' !== (string) $loc['city'] ) {
			return $r = count( ukfd_location_venue_ids( $loc ) ) < UKFD_THIN_MIN;
		}
		return $r;
	}
	// Category / tag list narrowed to a town.
	if ( function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() && function_exists( 'ukfd_listing_ctx' ) ) {
		$c = ukfd_listing_ctx();
		if ( ukfd_thin_is_town_list( $c ) ) {
			return $r = (int) $c['total'] < UKFD_THIN_MIN;
		}
	}
	return $r;
}

/** A venue list for one town: /places/<country>/<county>/<town>/ or a category/tag + town URL (or ?town=). */
function ukfd_thin_is_town_list( $c ) {
	if ( ! empty( $c['search'] ) || ! empty( $c['loc'] ) ) {
		return false;
	}
	return isset( $c['f']['town'] ) || ( '' !== (string) get_query_var( 'city' ) && '' === (string) get_query_var( 'neighbourhood' ) );
}

/**
 * Venue counts per town and per (term, town), keyed "country|region|city" and "term_id|country|region|city"
 * (lower case). One query each, cached for an hour (cleared when a venue is saved).
 */
function ukfd_thin_counts() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m = get_transient( 'ukfd_thin_counts_v2' );
	if ( is_array( $m ) ) {
		return $m;
	}
	global $wpdb;
	$t = $wpdb->prefix . 'geodir_gd_place_detail';
	$m = array( 'town' => array(), 'term' => array() );
	foreach ( (array) $wpdb->get_results( "SELECT d.country, d.region, d.city, COUNT(*) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_status = 'publish' AND p.post_status = 'publish' GROUP BY d.country, d.region, d.city" ) as $x ) {
		$m['town'][ strtolower( $x->country . '|' . $x->region . '|' . $x->city ) ] = (int) $x->n;
	}
	foreach ( (array) $wpdb->get_results( "SELECT tt.term_id, d.country, d.region, d.city, COUNT(DISTINCT d.post_id) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id JOIN {$wpdb->term_relationships} tr ON tr.object_id = d.post_id JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy IN ('gd_placecategory','gd_place_tags') WHERE d.post_status = 'publish' AND p.post_status = 'publish' GROUP BY tt.term_id, d.country, d.region, d.city" ) as $x ) {
		$m['term'][ strtolower( $x->term_id . '|' . $x->country . '|' . $x->region . '|' . $x->city ) ] = (int) $x->n;
	}
	set_transient( 'ukfd_thin_counts_v2', $m, HOUR_IN_SECONDS );
	return $m;
}
add_action( 'save_post_gd_place', function () {
	delete_transient( 'ukfd_thin_counts_v2' );
} );

/** Is this Location Manager sitemap row a thin town URL? (Rows above town level are never thin.) */
function ukfd_thin_row( $row ) {
	if ( ! ukfd_thin_on() || ! is_object( $row ) || empty( $row->city ) || ! empty( $row->neighbourhood ) ) {
		return false;
	}
	$m   = ukfd_thin_counts();
	$loc = strtolower( ( $row->country ?? '' ) . '|' . ( $row->region ?? '' ) . '|' . $row->city );
	if ( ! empty( $row->term_id ) ) {
		return ( $m['term'][ (int) $row->term_id . '|' . $loc ] ?? 0 ) < UKFD_THIN_MIN;
	}
	return ( $m['town'][ $loc ] ?? 0 ) < UKFD_THIN_MIN;
}
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $row = null ) {
	if ( is_array( $url ) && false !== strpos( (string) $type, '_location_' ) && ukfd_thin_row( $row ) ) {
		return false;
	}
	return $url;
}, 98, 3 );
