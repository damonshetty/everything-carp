<?php
/**
 * 1.6.6 Pre-indexing clean-up (Damon, 16 Oct 2026). Theme code only, no DB settings, fully reversible.
 *  1. Trout: venues in the "Trout fishery" category (unless carp is listed in their species) and the
 *     trout-fishery category archive (incl. its /location/ combos) are noindex,follow and left out of every sitemap.
 *     Pages and data stay as they are.
 *  2. Utility pages (sign-in, register, account, saved, compare, search, add-listing, report-a-change, the GD
 *     location base page and the page-sections-sample test page): noindex,follow and out of the page sitemap.
 *  4. Duplicate town/county pages: GeoDirectory serves /location/<country>/<region>/<city>/ and
 *     /places/<country>/<region>/<city>/ with the same venues. /places/ is canonical; /location/ points its canonical
 *     at the /places/ twin when that page has venues, otherwise it is noindex,follow. gd_location_* sitemaps are
 *     dropped, and Location Manager's "-sitemap1.xml" index entries (a 301 to "-sitemap.xml") are listed directly.
 *  5. robots.txt lists only the Yoast sitemap index.
 * The empty topic pages (latest-news, catch-reports, ...) are deliberately left indexable (Damon: content coming).
 * Filter ukfd_noindex_trout (bool, default true) turns the trout part off.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_ix_trout_on() {
	return (bool) apply_filters( 'ukfd_noindex_trout', true );
}

/** IDs of published venues hidden as trout fisheries (in trout-fishery, species not mentioning carp). */
function ukfd_ix_trout_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = get_transient( 'ukfd_ix_trout_ids' );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	global $wpdb;
	$term = get_term_by( 'slug', 'trout-fishery', 'gd_placecategory' );
	$ids  = array();
	if ( $term ) {
		$table = $wpdb->prefix . 'geodir_gd_place_detail';
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT p.ID FROM {$wpdb->posts} p
			 JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			 LEFT JOIN {$table} d ON d.post_id = p.ID
			 WHERE tt.term_id = %d AND p.post_type = 'gd_place' AND p.post_status = 'publish'
			 AND ( d.species IS NULL OR d.species NOT LIKE %s )",
			(int) $term->term_id, '%carp%'
		) ) );
	}
	set_transient( 'ukfd_ix_trout_ids', $ids, HOUR_IN_SECONDS );
	return $ids;
}
add_action( 'save_post_gd_place', function () {
	delete_transient( 'ukfd_ix_trout_ids' );
} );

function ukfd_ix_utility_slugs() {
	return apply_filters( 'ukfd_ix_utility_slugs', array( 'add-listing', 'account', 'search', 'register', 'sign-in', 'saved', 'compare', 'report-a-change', 'page-sections-sample', 'location' ) );
}
function ukfd_ix_utility_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array();
		foreach ( ukfd_ix_utility_slugs() as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p ) {
				$ids[] = (int) $p->ID;
			}
		}
		if ( function_exists( 'geodir_location_page_id' ) && geodir_location_page_id() ) {
			$ids[] = (int) geodir_location_page_id();
		}
		$ids = array_values( array_unique( $ids ) );
	}
	return $ids;
}

/** Request path parts, e.g. array( 'location', 'england', 'lancashire' ). */
function ukfd_ix_path_parts() {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}
	return '' === $path ? array() : explode( '/', $path );
}

/**
 * On a /location/<country>[/<region>[/<city>]]/ page: the /places/ twin URL if it lists at least one published
 * venue, '' if it has none, null if this is not such a page.
 */
function ukfd_ix_location_twin() {
	static $memo = false;
	if ( false !== $memo ) {
		return $memo;
	}
	$memo  = null;
	$parts = ukfd_ix_path_parts();
	if ( is_admin() || count( $parts ) < 2 || count( $parts ) > 4 || 'location' !== $parts[0] || ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return $memo;
	}
	$slugs = array_map( 'sanitize_title', array_slice( $parts, 1 ) );
	if ( in_array( $slugs[0], array( 'near', 'me', 'page' ), true ) || in_array( 'page', $slugs, true ) || count( $slugs ) > 3 ) {
		return $memo;
	}
	global $wpdb;
	$cols  = array( 'country_slug', 'region_slug', 'city_slug' );
	$names = array( 'country', 'region', 'city' );
	$where = array();
	foreach ( $slugs as $i => $s ) {
		$where[] = $wpdb->prepare( "{$cols[ $i ]} = %s", $s );
	}
	$row = $wpdb->get_row( 'SELECT country, region, city FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE ' . implode( ' AND ', $where ) . ' LIMIT 1', ARRAY_A );
	$memo = '';
	if ( ! $row ) {
		return $memo;
	}
	$table = $wpdb->prefix . 'geodir_gd_place_detail';
	$dw    = array( "post_status = 'publish'" );
	foreach ( $slugs as $i => $s ) {
		$dw[] = $wpdb->prepare( "{$names[ $i ]} = %s", $row[ $names[ $i ] ] );
	}
	$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $dw ) );
	if ( $n > 0 ) {
		// Not get_post_type_archive_link(): GeoDirectory adds the current location to it on these pages.
		$pto  = get_post_type_object( 'gd_place' );
		$base = ( $pto && ! empty( $pto->rewrite['slug'] ) ) ? $pto->rewrite['slug'] : 'places';
		$memo = home_url( user_trailingslashit( $base . '/' . implode( '/', $slugs ) ) );
	}
	return $memo;
}

/** Is this request one we keep out of search? */
function ukfd_ix_noindex() {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$r = false;
	if ( is_admin() ) {
		return $r;
	}
	if ( ukfd_ix_trout_on() ) {
		if ( is_singular( 'gd_place' ) && in_array( (int) get_queried_object_id(), ukfd_ix_trout_ids(), true ) ) {
			return $r = true;
		}
		if ( 'trout-fishery' === get_query_var( 'gd_placecategory' ) ) {
			return $r = true;
		}
		$parts = ukfd_ix_path_parts();
		if ( false !== array_search( 'trout-fishery', $parts, true ) && in_array( 'category', $parts, true ) ) {
			return $r = true;
		}
	}
	if ( is_page() && in_array( (int) get_queried_object_id(), ukfd_ix_utility_ids(), true ) && ! is_front_page() ) {
		$twin = ukfd_ix_location_twin();
		if ( null === $twin ) { // the location page itself serves /location/... towns; those are handled below
			return $r = true;
		}
	}
	if ( '' === ukfd_ix_location_twin() ) {
		return $r = true;
	}
	if ( function_exists( 'ukfd_thin_noindex' ) && ukfd_thin_noindex() ) { // 1.6.18 THIN-PAGES: town / town combo under 2 venues
		return $r = true;
	}
	if ( function_exists( 'ukfd_lx_noindex' ) && ukfd_lx_noindex() ) { // 1.6.11: Lake exclusive tag + location page under UKFD_LX_LOC_MIN venues
		return $r = true;
	}
	return $r;
}

add_filter( 'wpseo_robots', function ( $robots ) {
	return ukfd_ix_noindex() ? 'noindex, follow' : $robots;
}, 99 );
add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( ukfd_ix_noindex() ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
}, 99 );
add_filter( 'wp_robots', function ( $robots ) {
	if ( ukfd_ix_noindex() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}, 99 );

/*
 * /location/ town or county with venues: canonical (and og:url) = its /places/ twin. The theme prints the one
 * canonical on location hubs (inc/location.php, ukfd_location_canonical) and on indexable /places/ lists
 * (inc/listings.php), so Yoast's second copy is dropped there.
 */
function ukfd_ix_canonical( $url ) {
	// 1.6.31 INDEX: a /location/ area page is its own canonical; a /places/ area twin points at the /location/ page.
	if ( null !== ukfd_ix_location_twin() && function_exists( 'ukfd_ix31_location_self' ) && '' !== ukfd_ix31_location_self() ) {
		return ukfd_ix31_location_self();
	}
	$t = function_exists( 'ukfd_ix31_places_twin_loc' ) ? ukfd_ix31_places_twin_loc() : '';
	return '' !== $t ? $t : $url;
}
add_filter( 'wpseo_opengraph_url', 'ukfd_ix_canonical', 99 );
add_filter( 'get_canonical_url', 'ukfd_ix_canonical', 99 );
add_filter( 'wpseo_canonical', function ( $url ) {
	if ( null !== ukfd_ix_location_twin() ) {
		return false;
	}
	if ( function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() && function_exists( 'ukfd_listing_ctx' ) && ukfd_listing_indexable( ukfd_listing_ctx() ) ) {
		return false;
	}
	return $url;
}, 99 );

/* Sitemaps (Yoast + Location Manager). */
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$ids = array_merge( (array) $ids, ukfd_ix_utility_ids() );
	if ( ukfd_ix_trout_on() ) {
		$ids = array_merge( $ids, ukfd_ix_trout_ids() );
	}
	return array_values( array_unique( array_map( 'intval', $ids ) ) );
} );
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', function ( $ids ) {
	if ( ukfd_ix_trout_on() && ( $t = get_term_by( 'slug', 'trout-fishery', 'gd_placecategory' ) ) ) {
		$ids[] = (int) $t->term_id;
	}
	return $ids;
} );
add_filter( 'wpseo_sitemap_entry', function ( $url ) {
	if ( ukfd_ix_trout_on() && ! empty( $url['loc'] ) && false !== strpos( $url['loc'], '/category/trout-fishery/' ) ) {
		return false;
	}
	return $url;
}, 99 );
add_filter( 'wpseo_sitemap_index', function ( $xml ) {
	// 1.6.31 INDEX: keep the /location/ area sitemaps (gd_location_*); drop the /places/ area twins (gd_place_location_*),
	// every tag combo (gd_place_tags_location_*) and category + town combos (gd_placecategory_location_full*). List page 1 by its real address.
	$xml = preg_replace( '#\s*<sitemap>\s*<loc>[^<]*/(?:gd_place_location_|gd_place_tags_location_|gd_placecategory_location_full)[^<]*</loc>.*?</sitemap>#s', '', $xml );
	return preg_replace( '#(-sitemap)1\.xml</loc>#', '$1.xml</loc>', $xml );
}, 99 );

/* robots.txt: one Sitemap line, the Yoast index. */
add_filter( 'robots_txt', function ( $out ) {
	$line = 'Sitemap: ' . home_url( '/sitemap_index.xml' );
	$out  = preg_replace( '#^Sitemap:.*$\n?#mi', '', $out );
	$out  = preg_replace( "#\n{3,}#", "\n\n", $out );
	return rtrim( $out ) . "\n\n" . $line . "\n";
}, PHP_INT_MAX );
