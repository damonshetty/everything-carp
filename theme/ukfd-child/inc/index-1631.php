<?php
/**
 * 1.6.31 INDEX (Damon 22 Oct 2026: "Do all of them", after the Search Console "Crawled - currently not indexed" audit).
 * Theme code only: no DB writes, never edits Dan's Yoast entries, meta descriptions or homepage settings.
 *  1. /location/<country>[/<county>[/<town>]]/ (the rich page: intro, Near {Town}, map) is canonical to itself and is the
 *     copy in the sitemaps (gd_location_*). Its /places/<country>/... twin points its canonical (and og:url) at the
 *     /location/ page and is out of the sitemaps (gd_place_location_*). Under-2-venue towns stay noindex (1.6.18), and a
 *     /location/ page with no visible venue (same count as the page itself) is noindex.
 *  2. Category / tag combo lists: noindex,follow and out of the sitemaps, except plain (UK-wide) category pages and
 *     category + nation / category + county lists with at least UKFD_COMBO_MIN (5) visible venues. Tag pages (plain and
 *     combos) and category + town combos are always noindex.
 *  4. Homepage: "Carp fishing by county" block (every county with a visible venue, by nation, linking to /location/).
 *  6. Empty topic pages (noindex while they have no posts, inc/redesign.php) are left out of the page sitemap.
 * 7. WP Super Cache now caches /location/ town/county/nation pages (deploy narrows the rejected URI to /location/near/ and
 *    the bare /location/ base). Their counts, intros and Near {Town} lists depend on other venues, so every venue change
 *    or settings change that runs ukfd_flush_cache() also empties the whole page cache (once per request, at shutdown).
 * Filter ukfd_ix31_on (bool, default true) turns 2 and the homepage block off.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'UKFD_COMBO_MIN' ) ) {
	define( 'UKFD_COMBO_MIN', 5 );
}
function ukfd_ix31_on() {
	return (bool) apply_filters( 'ukfd_ix31_on', true );
}

/** Area slugs (1-3) of a /location/ or /places/ area path that exists in the locations table, else null. */
function ukfd_ix31_area_slugs( $base ) {
	$parts = function_exists( 'ukfd_ix_path_parts' ) ? ukfd_ix_path_parts() : array();
	if ( ! $parts || $base !== $parts[0] || ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return null;
	}
	$s = array_slice( $parts, 1 );
	$p = array_search( 'page', $s, true );
	if ( false !== $p ) {
		$s = array_slice( $s, 0, $p );
	}
	$s = array_map( 'sanitize_title', $s );
	if ( ! $s || count( $s ) > 3 || in_array( $s[0], array( 'category', 'tags', 'near', 'me' ), true ) ) {
		return null;
	}
	global $wpdb;
	$cols = array( 'country_slug', 'region_slug', 'city_slug' );
	$w    = array();
	foreach ( $s as $i => $v ) {
		$w[] = $wpdb->prepare( "{$cols[ $i ]} = %s", $v );
	}
	return $wpdb->get_var( 'SELECT 1 FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE ' . implode( ' AND ', $w ) . ' LIMIT 1' ) ? $s : null;
}

/** On a /location/ area page: its own URL (page 1), else ''. */
function ukfd_ix31_location_self() {
	static $m = null;
	if ( null === $m ) {
		$s = is_admin() ? null : ukfd_ix31_area_slugs( 'location' );
		$m = $s ? home_url( user_trailingslashit( 'location/' . implode( '/', $s ) ) ) : '';
	}
	return $m;
}

/** On a plain /places/ area list (no category/tag, not search, not a venue): the /location/ URL of the same area, else ''. */
function ukfd_ix31_places_twin_loc() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	$m = '';
	if ( is_admin() || is_singular() || ! is_post_type_archive( 'gd_place' ) || is_tax() || ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'search' ) ) ) {
		return $m;
	}
	$s = ukfd_ix31_area_slugs( 'places' );
	if ( $s ) {
		$m = home_url( user_trailingslashit( 'location/' . implode( '/', $s ) ) );
	}
	return $m;
}

add_filter( 'ukfd_listing_canonical', function ( $u ) {
	$t = ukfd_ix31_places_twin_loc();
	return '' !== $t ? $t : $u;
} );

/* /location/ page with no visible venue (trout-only / rivers hidden, same list the page shows): noindex,follow. */
function ukfd_ix31_location_empty() {
	static $r = null;
	if ( null === $r ) {
		$r = false;
		if ( function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && function_exists( 'ukfd_location_ctx' ) && ( $loc = ukfd_location_ctx() ) ) {
			$r = 0 === count( ukfd_location_venue_ids( $loc, false ) );
		}
	}
	return $r;
}

/** Category / tag combo rule: true when this list must stay out of Google. */
function ukfd_ix31_combo_noindex( $c = null ) {
	if ( ! ukfd_ix31_on() || ! is_tax( array( 'gd_placecategory', 'gd_place_tags' ) ) ) {
		return false;
	}
	if ( is_tax( 'gd_place_tags' ) ) {
		return true;
	}
	$city    = (string) get_query_var( 'city' );
	$region  = (string) get_query_var( 'region' );
	$country = (string) get_query_var( 'country' );
	if ( '' !== $city || '' !== (string) get_query_var( 'neighbourhood' ) ) {
		return true;
	}
	if ( '' === $region && '' === $country ) {
		return false; // plain UK-wide category page
	}
	$c = $c ? $c : ( function_exists( 'ukfd_listing_ctx' ) ? ukfd_listing_ctx() : array( 'total' => 0 ) );
	return (int) $c['total'] < UKFD_COMBO_MIN;
}
add_filter( 'ukfd_listing_indexable', function ( $ok, $c ) {
	return $ok && ! ukfd_ix31_combo_noindex( $c );
}, 10, 2 );

function ukfd_ix31_noindex() {
	return ukfd_ix31_location_empty() || ( function_exists( 'ukfd_is_listing' ) && ukfd_is_listing() && ukfd_ix31_combo_noindex() );
}
add_filter( 'wp_robots', function ( $r ) {
	if ( ! is_admin() && ukfd_ix31_noindex() ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 101 );
add_filter( 'wpseo_robots', function ( $s ) {
	return ( ! is_admin() && ukfd_ix31_noindex() ) ? 'noindex, follow' : $s;
}, 101 );

/* Sitemaps. */
add_filter( 'wpseo_sitemap_exclude_taxonomy', function ( $ex, $tax ) {
	return ( ukfd_ix31_on() && 'gd_place_tags' === $tax ) ? true : $ex;
}, 20, 2 );

/** Visible venues per category + nation and category + county ("term|country" / "term|country|region", lower case). */
function ukfd_ix31_combo_counts() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	global $wpdb;
	$t  = $wpdb->prefix . 'geodir_gd_place_detail';
	$tn = function_exists( 'ukfd_trout_and_not' ) ? ukfd_trout_and_not( 'd' ) : '';
	$m  = array();
	$rows = (array) $wpdb->get_results( "SELECT tt.term_id, d.country, d.region, COUNT(DISTINCT d.post_id) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id JOIN {$wpdb->term_relationships} tr ON tr.object_id = d.post_id JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'gd_placecategory' WHERE d.post_status = 'publish' AND p.post_status = 'publish'{$tn} GROUP BY tt.term_id, d.country, d.region" );
	foreach ( $rows as $x ) {
		$kc = strtolower( $x->term_id . '|' . $x->country );
		$m[ $kc ] = ( $m[ $kc ] ?? 0 ) + (int) $x->n;
		$m[ $kc . '|' . strtolower( $x->region ) ] = (int) $x->n;
	}
	return $m;
}
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $row = null ) {
	if ( ! is_array( $url ) || ! ukfd_ix31_on() ) {
		return $url;
	}
	$type = (string) $type;
	if ( 0 === strpos( $type, 'gd_place_tags' ) || 0 === strpos( $type, 'gd_place_location_' ) || 0 === strpos( $type, 'gd_placecategory_location_full' ) ) {
		return false;
	}
	if ( 0 === strpos( $type, 'gd_placecategory_location_' ) ) {
		if ( ! is_object( $row ) || empty( $row->term_id ) || ! empty( $row->city ) ) {
			return false;
		}
		$k = strtolower( $row->term_id . '|' . ( $row->country ?? '' ) . ( empty( $row->region ) ? '' : '|' . $row->region ) );
		return ( ukfd_ix31_combo_counts()[ $k ] ?? 0 ) >= UKFD_COMBO_MIN ? $url : false;
	}
	if ( ! empty( $url['loc'] ) && ( false !== strpos( $url['loc'], '/places/tags/' ) || preg_match( '#/places/(?:england|wales|scotland|northern-ireland)(?:/|$)#', $url['loc'] ) ) ) {
		return false; // belt and braces: no tag pages, no /places/ area twins anywhere
	}
	return $url;
}, 97, 3 );

/* 6. Empty topic pages (noindex while empty, inc/redesign.php) out of the page sitemap. */
function ukfd_ix31_empty_section_ids() {
	$ids = array();
	if ( ! function_exists( 'ukfd_sections' ) ) {
		return $ids;
	}
	foreach ( ukfd_sections() as $k => $s ) {
		if ( empty( $s[2] ) || 0 !== ukfd_section_count( $k ) || ukfd_section_has_content( $k ) ) {
			continue;
		}
		if ( 'specimen' === $k && function_exists( 'ukfd_specimen_has_list' ) && ukfd_specimen_has_list() ) {
			continue;
		}
		$p = get_page_by_path( $s[1] );
		if ( $p ) {
			$ids[] = (int) $p->ID;
		}
	}
	return $ids;
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return array_values( array_unique( array_map( 'intval', array_merge( (array) $ids, ukfd_ix31_empty_section_ids() ) ) ) );
}, 30 );

/* 4. Homepage: every county with a visible venue, grouped by nation, linking to its /location/ page. */
function ukfd_ix31_home_counties_html() {
	if ( ! function_exists( 'ukfd_location_counties' ) ) {
		return '';
	}
	$h = '';
	foreach ( array( 'England', 'Wales', 'Scotland', 'Northern Ireland' ) as $nat ) {
		$rows = array_filter( (array) ukfd_location_counties( array( 'country' => $nat, 'type' => 'country' ) ), function ( $r ) {
			return $r['count'] > 0 && false !== strpos( (string) $r['url'], '/location/' );
		} );
		if ( ! $rows ) {
			continue;
		}
		usort( $rows, function ( $a, $b ) {
			return strcasecmp( $a['name'], $b['name'] );
		} );
		$li = '';
		foreach ( $rows as $r ) {
			$li .= sprintf( '<li><a href="%s">%s</a> <span class="ec-cn-n">%s</span></li>', esc_url( $r['url'] ), esc_html( $r['name'] ), esc_html( number_format_i18n( $r['count'] ) ) );
		}
		$h .= sprintf( '<div class="ec-cn-nat"><h3><a href="%s">%s</a></h3><ul>%s</ul></div>', esc_url( ukfd_country_url( $nat ) ), esc_html( $nat ), $li );
	}
	if ( '' === $h ) {
		return '';
	}
	return '<section class="ec-counties" aria-labelledby="ec-cn-h"><h2 id="ec-cn-h">Carp fishing by county</h2><p class="ec-cn-sub">Every county and council area with a listed venue, with the number of venues.</p><div class="ec-cn-grid">' . $h . '</div></section>'
		. '<style>.ec-counties{max-width:1200px;margin:2.5rem auto;padding:0 1rem}.ec-counties h2{margin:0 0 .25rem}.ec-cn-sub{margin:0 0 1rem;color:#555}.ec-cn-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem 2rem}.ec-cn-nat h3{font-size:1.1rem;margin:.5rem 0}.ec-cn-nat ul{list-style:none;margin:0;padding:0;columns:170px;column-gap:1.25rem;font-size:.92rem;line-height:1.7}.ec-cn-nat:first-child{grid-column:1/-1}.ec-cn-nat li{break-inside:avoid}.ec-cn-n{color:#666;font-size:.85em}@media(max-width:480px){.ec-cn-nat ul{columns:2}}.ec-cn-nat li a{white-space:normal}</style>';
}
add_filter( 'render_block', function ( $html, $block ) {
	static $done = false;
	if ( $done || ! ukfd_ix31_on() || 'core/post-content' !== ( $block['blockName'] ?? '' ) || ! is_front_page() ) {
		return $html;
	}
	$done = true;
	return $html . ukfd_ix31_home_counties_html();
}, 20, 2 );

/* 7. Page cache: whole WP Super Cache emptied after any venue / settings change (ukfd_flush_cache), once per request. */
add_action( 'ukfd_cache_flushed', function () {
	static $queued = false;
	if ( $queued ) {
		return;
	}
	$queued = true;
	add_action( 'shutdown', function () {
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}, 5 );
} );
