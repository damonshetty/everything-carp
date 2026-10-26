<?php
/**
 * 1.6.42 SEO (GSC audit 26 Oct 2026).
 *  1. Paging: one set of rel prev/next (Yoast's dropped on venue lists; ours never carries ?pg). /location/ pages 2+
 *     (?pg=N) are canonical to themselves and get their own prev/next. /places/ area twins page 2+ are
 *     noindex,follow with no canonical (page 1 still points at /location/). /location/.../page/N/ (404 before) 301s to
 *     the same /location/ page ?pg=N (inside /location/; no /places/ <-> /location/ redirects).
 *  2. Town links on venue pages only when the town page is indexable; otherwise the county page.
 *  3. Near-duplicate towns (inc/data/neardup-1642.php, made by scripts/seo-1642/neardup.php): noindex,follow + out of
 *     the sitemap.
 *  4. Non-indexable /places/ area lists (sort, filters): canonical = the /location/ page.
 *  5. Utility links (saved, register, add a venue, report a change): rel="nofollow"; /add-listing/places/ is its own
 *     canonical (GeoDirectory 302s /add-listing/ to it, so linking /add-listing/ would add a redirect hop).
 * Filter ukfd_s42_on (bool, default true) switches it all off.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_s42_on() {
	return (bool) apply_filters( 'ukfd_s42_on', true );
}

/* ---------- 3. near-duplicate towns ---------- */
function ukfd_s42_neardup() {
	static $m = null;
	if ( null === $m ) {
		$f = UKFD_DIR . '/inc/data/neardup-1642.php';
		$m = is_readable( $f ) ? (array) include $f : array();
		$m = array_flip( array_map( 'strtolower', array_keys( $m ) ) );
	}
	return $m;
}
function ukfd_s42_is_neardup( $country, $region, $city ) {
	return ukfd_s42_on() && isset( ukfd_s42_neardup()[ strtolower( $country . '|' . $region . '|' . $city ) ] );
}
function ukfd_s42_neardup_here() {
	static $r = null;
	if ( null === $r ) {
		$r = false;
		if ( ! is_admin() && function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && ( $loc = ukfd_location_ctx() ) && 'city' === $loc['type'] ) {
			$r = ukfd_s42_is_neardup( $loc['country'], $loc['region'], $loc['city'] );
		}
	}
	return $r;
}

/* ---------- 2. is a town page indexable? (same rules as the page itself) ---------- */
function ukfd_s42_town_ok( $country, $region, $city ) {
	$country = '' !== trim( (string) $country ) ? $country : 'England';
	if ( '' === trim( (string) $city ) || '' === trim( (string) $region ) ) {
		return false;
	}
	if ( function_exists( 'ukfd_seo32_is_twin_town' ) && ukfd_seo32_is_twin_town( $city, $region ) ) {
		return false;
	}
	if ( ukfd_s42_is_neardup( $country, $region, $city ) ) {
		return false;
	}
	$n = count( ukfd_location_venue_ids( array( 'type' => 'city', 'country' => $country, 'region' => $region, 'city' => $city ) ) );
	return $n >= ( defined( 'UKFD_THIN_MIN' ) ? UKFD_THIN_MIN : 2 );
}
/** Town page URL when indexable, else ''. Names as stored on the venue (city, region/county, country). */
function ukfd_s42_town_url( $country, $region, $city ) {
	if ( ! ukfd_s42_on() ) {
		return ukfd_town_url( $city, $region );
	}
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT country, region, city FROM ' . $wpdb->prefix . 'geodir_post_locations WHERE region = %s AND city = %s LIMIT 1', $region, $city ) );
	if ( ! $row || ! ukfd_s42_town_ok( $row->country, $row->region, $row->city ) ) {
		return '';
	}
	$u = ukfd_town_url( $row->city, $row->region );
	return false !== strpos( (string) $u, '/location/' ) ? $u : '';
}

/* ---------- robots / canonical ---------- */
function ukfd_s42_places_twin_paged() {
	return function_exists( 'ukfd_ix31_places_twin_loc' ) && '' !== ukfd_ix31_places_twin_loc() && max( 1, (int) get_query_var( 'paged' ) ) > 1;
}
function ukfd_s42_noindex() {
	return ukfd_s42_on() && ! is_admin() && ( ukfd_s42_neardup_here() || ukfd_s42_places_twin_paged() );
}
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_s42_noindex() ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 103 );
add_filter( 'wpseo_robots', function ( $s ) {
	return ukfd_s42_noindex() ? 'noindex, follow' : $s;
}, 103 );
add_filter( 'ukfd_listing_indexable', function ( $ok ) {
	return ukfd_s42_places_twin_paged() ? false : $ok;
}, 20 );
add_filter( 'wpseo_canonical', function ( $url ) {
	if ( ! ukfd_s42_on() ) {
		return $url;
	}
	if ( ukfd_s42_places_twin_paged() ) {
		return false; // noindex page 2+ of a /places/ twin: no canonical (no mixed signal)
	}
	if ( false !== $url && function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() && function_exists( 'ukfd_ix31_places_twin_loc' ) && '' !== ukfd_ix31_places_twin_loc() && ! ukfd_listing_indexable( ukfd_listing_ctx() ) ) {
		return ukfd_ix31_places_twin_loc(); // 4. sort / filter variants of a /places/ area list -> the /location/ page
	}
	if ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'add-listing' ) ) {
		return strtok( home_url( add_query_arg( array() ) ), '?' ); // 5. self (GeoDirectory said /add-listing/, which 302s here)
	}
	return $url;
}, 120 );

/* 1. Yoast's rel prev/next off on venue lists and location hubs (the theme prints one set). */
add_filter( 'wpseo_adjacent_rel_url', function ( $u ) {
	if ( ! ukfd_s42_on() ) {
		return $u;
	}
	if ( ( function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() ) || ( function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() ) ) {
		return '';
	}
	return $u;
}, 20 );

/* 1. /location/<area>/page/N/ -> /location/<area>/?pg=N (was a 404). */
add_action( 'template_redirect', function () {
	if ( ! ukfd_s42_on() || ! is_404() ) {
		return;
	}
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( ! preg_match( '#^/location/((?:[a-z0-9-]+/){1,3})page/(\d+)/?$#', $path, $m ) ) {
		return;
	}
	$base = home_url( '/location/' . $m[1] );
	$n    = (int) $m[2];
	wp_safe_redirect( $n > 1 ? add_query_arg( 'pg', $n, $base ) : $base, 301, 'UKFD' );
	exit;
}, 1 );

/* 3. near-duplicate towns out of the Location Manager sitemap. */
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $row = null ) {
	if ( is_array( $url ) && ukfd_s42_on() && false !== strpos( (string) $type, '_location_' ) && is_object( $row ) && ! empty( $row->city ) && ukfd_s42_is_neardup( $row->country ?? 'England', $row->region ?? '', $row->city ) ) {
		return false;
	}
	return $url;
}, 100, 3 );

/* 5. /add-listing/places/ is its own canonical (core/GeoDirectory said /add-listing/, which 302s back here). */
add_filter( 'get_canonical_url', function ( $url ) {
	if ( ukfd_s42_on() && function_exists( 'geodir_is_page' ) && geodir_is_page( 'add-listing' ) ) {
		return strtok( home_url( add_query_arg( array() ) ), '?' );
	}
	return $url;
}, 120 );

/* 1. Page links in venue lists never carry ?pg (the /location/ page number). */
add_filter( 'paginate_links', function ( $link ) {
	return ukfd_s42_on() ? remove_query_arg( 'pg', $link ) : $link;
}, 20 );
