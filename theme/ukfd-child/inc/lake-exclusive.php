<?php
/**
 * 1.6.11 LAKE-EXCLUSIVE (Damon, 17 Oct 2026): venues whose own official website offers a whole lake (or the whole
 * fishery) to book for your own group of anglers. Fact check: /workspace/lake-exclusive/ (summary.md, confirmed.csv).
 * Match-only lake hire and club/organisation-only hire are never tagged.
 *
 * Data (written by the one-off data runner, venue data only, same pattern as hot_tub in 1.5.77):
 *   lake_exclusive          'yes' or blank. Unknown stays blank and is never labelled.
 *   lake_exclusive_notes    short facts from the official site, parts separated by "; " (lakes; anglers; price; terms).
 *   lake_exclusive_source   official URL + " (read YYYY-MM-DD)" (admin field).
 *   GD tag "Lake exclusive" (slug lake-exclusive), the 9th tag. The ?lx=yes filter, its quick chip, the tag page and
 *   the tag + location pages all use the tag, so they always agree with each other.
 * Venue page: "Lake exclusive: Bramley Lake, up to 8 anglers, from £320 per 24 hours (official site, checked 17 Oct 2026)"
 * in the Tickets box. 1.5.98 £0 guard: a part that shows a £0 price is dropped (a zero is never a price).
 * SEO: /places/tags/lake-exclusive/ is indexable with a short intro. Tag + location combinations
 * (/places/tags/lake-exclusive/<country>/<county>[/<town>]/) are noindex,follow and left out of the sitemap until they
 * list UKFD_LX_LOC_MIN venues (no thin pages).
 */
defined( 'ABSPATH' ) || exit;

const UKFD_LX_TAG     = 'lake-exclusive';
const UKFD_LX_LABEL   = 'Lake exclusive';
const UKFD_LX_LOC_MIN = 3;

/** SQL condition: the venue carries the Lake exclusive tag ($t = detail table name). Tags are stored by name in post_tags. */
function ukfd_lx_sql( $t ) {
	return "FIND_IN_SET('lakeexclusive', REPLACE(LOWER(IFNULL({$t}.post_tags, '')), ' ', '')) > 0";
}

/** Published venues with the tag (cached a day; cleared by ukfd_flush_cache). */
function ukfd_lx_count() {
	$n = get_transient( 'ukfd_lx_n_v1' );
	if ( false === $n ) {
		global $wpdb;
		$t = ukfd_table();
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} JOIN {$wpdb->posts} p ON p.ID = {$t}.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND " . ukfd_lx_sql( $t ) ); // phpcs:ignore -- code-only SQL
		set_transient( 'ukfd_lx_n_v1', $n, DAY_IN_SECONDS );
	}
	return (int) $n;
}

/** Quick chip count within the current result ids (same rule as the filter). Null when there is no result set. */
function ukfd_lx_chip_count( $c ) {
	if ( ! $c || ! isset( $c['ids'] ) ) {
		return null;
	}
	$ids = array_map( 'intval', (array) $c['ids'] );
	if ( ! $ids ) {
		return 0;
	}
	sort( $ids );
	$key = 'ukfd_lxc_' . md5( implode( ',', $ids ) );
	$n   = get_transient( $key );
	if ( false !== $n ) {
		return (int) $n;
	}
	global $wpdb;
	$t = ukfd_table();
	$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE post_id IN (" . implode( ',', $ids ) . ') AND ' . ukfd_lx_sql( $t ) ); // phpcs:ignore -- ints only
	set_transient( $key, $n, 10 * MINUTE_IN_SECONDS );
	return $n;
}

/** Is this the Lake exclusive tag page (with or without a location)? */
function ukfd_lx_is_term( $c ) {
	return $c && ! empty( $c['term'] ) && UKFD_LX_TAG === $c['term']->slug;
}

/** Notes split into display parts; a part with a £0 price is dropped (1.5.98). */
function ukfd_lx_parts( $notes ) {
	$out = array();
	foreach ( preg_split( '/\s*;\s*/', wp_strip_all_tags( (string) $notes ) ) as $p ) {
		$p = trim( $p );
		if ( '' === $p || preg_match( '/£\s*0+(?:\.0+)?(?!\d)/u', $p ) ) {
			continue;
		}
		$out[] = $p;
	}
	return $out;
}

/** array( official URL, 'j M Y' date read ) from lake_exclusive_source. */
function ukfd_lx_source( $r ) {
	$s = (string) ( $r['lake_exclusive_source'] ?? '' );
	$u = '';
	$d = '';
	if ( preg_match( '#https?://[^\s()]+#', $s, $m ) ) {
		$u = rtrim( $m[0], '.,;' );
	}
	if ( preg_match( '/\b(20\d\d-\d\d-\d\d)\b/', $s, $m ) && ( $ts = strtotime( $m[1] . ' 12:00:00' ) ) ) {
		$d = date_i18n( 'j M Y', $ts );
	}
	return array( $u, $d );
}

/** Venue page text (escaped HTML) or '' when the venue is not confirmed as lake exclusive. */
function ukfd_lx_line_html( $r ) {
	if ( 'yes' !== strtolower( trim( (string) ( $r['lake_exclusive'] ?? '' ) ) ) ) {
		return '';
	}
	$parts = ukfd_lx_parts( $r['lake_exclusive_notes'] ?? '' );
	$txt   = $parts ? implode( ', ', $parts ) : 'the whole lake can be booked for your own group';
	$txt   = function_exists( 'ukfd_ucfirst' ) ? ukfd_ucfirst( $txt ) : ucfirst( $txt );
	list( $u, $d ) = ukfd_lx_source( $r );
	$src = ( $u && ukfd_url_ok( $u ) )
		? '<a href="' . esc_url( $u ) . '" rel="noopener nofollow" target="_blank">official site<span class="uf-sr"> (opens in a new tab)</span></a>'
		: 'official site';
	return esc_html( $txt ) . ' <span class="uf-lx-src">(' . $src . ( $d ? ', checked ' . esc_html( $d ) : '' ) . ')</span>';
}

/** One plain sentence for the tag page and the ?lx=yes list intro. */
function ukfd_lx_intro( $c ) {
	if ( ! ukfd_lx_is_term( $c ) && ! isset( $c['f']['lx'] ) ) {
		return '';
	}
	return 'Lake exclusive means the venue’s own website offers the whole lake (or the whole fishery) for your group to book. Lakes, numbers of anglers and prices are on each venue page, with the date we checked.';
}

/* ---------- Thin tag + location pages ---------- */

/** Published tagged venues in a location given as slugs ( country[, region[, city]] ). Null if the location is unknown. */
function ukfd_lx_loc_count( $slugs ) {
	$slugs = array_values( array_filter( array_map( 'sanitize_title', (array) $slugs ) ) );
	if ( ! $slugs || count( $slugs ) > 3 || ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return null;
	}
	$key = 'ukfd_lxl_' . md5( implode( '/', $slugs ) );
	$n   = get_transient( $key );
	if ( false !== $n ) {
		return '' === $n ? null : (int) $n;
	}
	global $wpdb;
	$cols  = array( 'country_slug', 'region_slug', 'city_slug' );
	$names = array( 'country', 'region', 'city' );
	$where = array();
	foreach ( $slugs as $i => $s ) {
		$where[] = $wpdb->prepare( "{$cols[ $i ]} = %s", $s ); // phpcs:ignore -- fixed column names
	}
	$row = $wpdb->get_row( 'SELECT country, region, city FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE ' . implode( ' AND ', $where ) . ' LIMIT 1', ARRAY_A ); // phpcs:ignore
	if ( ! $row ) {
		set_transient( $key, '', HOUR_IN_SECONDS );
		return null;
	}
	$t  = ukfd_table();
	$dw = array( "p.post_type = 'gd_place'", "p.post_status = 'publish'", ukfd_lx_sql( $t ) );
	foreach ( $slugs as $i => $s ) {
		$dw[] = $wpdb->prepare( "{$t}.{$names[ $i ]} = %s", $row[ $names[ $i ] ] ); // phpcs:ignore
	}
	$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} JOIN {$wpdb->posts} p ON p.ID = {$t}.post_id WHERE " . implode( ' AND ', $dw ) ); // phpcs:ignore
	set_transient( $key, $n, HOUR_IN_SECONDS );
	return $n;
}

/** Location slugs after ".../tags/lake-exclusive/" in a path or URL; null if it is not a tag + location address. */
function ukfd_lx_loc_slugs( $path ) {
	$parts = array_values( array_filter( explode( '/', trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' ) ), 'strlen' ) );
	$i     = array_search( UKFD_LX_TAG, $parts, true );
	if ( false === $i || $i < 1 || ! in_array( $parts[ $i - 1 ], array( 'tags', 'tag' ), true ) ) {
		return null;
	}
	$rest = array_slice( $parts, $i + 1 );
	$p    = array_search( 'page', $rest, true ); // /page/2/
	if ( false !== $p ) {
		$rest = array_slice( $rest, 0, $p );
	}
	return $rest ? $rest : null;
}

/** Noindex this request? (a Lake exclusive tag + location page with fewer than UKFD_LX_LOC_MIN venues) */
function ukfd_lx_noindex() {
	if ( is_admin() || ! function_exists( 'ukfd_ix_path_parts' ) ) {
		return false;
	}
	$slugs = ukfd_lx_loc_slugs( '/' . implode( '/', ukfd_ix_path_parts() ) . '/' );
	if ( null === $slugs ) {
		return false;
	}
	$n = ukfd_lx_loc_count( $slugs );
	return null === $n || $n < UKFD_LX_LOC_MIN;
}

/* Sitemaps (Location Manager tag + location entries pass through Yoast's entry filter). */
add_filter( 'wpseo_sitemap_entry', function ( $url ) {
	if ( is_array( $url ) && ! empty( $url['loc'] ) && false !== strpos( $url['loc'], '/' . UKFD_LX_TAG . '/' ) ) {
		$slugs = ukfd_lx_loc_slugs( $url['loc'] );
		if ( null !== $slugs ) {
			$n = ukfd_lx_loc_count( $slugs );
			if ( null === $n || $n < UKFD_LX_LOC_MIN ) {
				return false;
			}
		}
	}
	return $url;
}, 98 );

/**
 * 1.6.13 LX-SEARCH: typed words that ask for a lake you can book for your group alone (search box, site search, as-you-type
 * row). They set ?lx=yes like the filter chip (ukfd_sp_intent_words() in inc/search-plus.php; same list in assets/js/search.js
 * IW 'lx'). Normalised (ukfd_fz_norm), longest phrase wins, max 4 words, so "exclusive hire" beats "hire" (= tackle hire) and
 * "book the whole lake" beats "book" (= book online). Only while at least one venue is tagged; otherwise the words stay a
 * plain keyword search.
 */
function ukfd_lx_phrases() {
	return array(
		'lake exclusive', 'lake exclusives', 'exclusive lake', 'exclusive lakes', 'exclusive', 'exclusives',
		'exclusive hire', 'exclusive lake hire', 'exclusive use', 'exclusive booking', 'exclusive bookings',
		'whole lake', 'whole lake hire', 'whole lake hires', 'whole lake booking', 'lake hire', 'sole use',
		'hire whole lake', 'hire the whole lake', 'hire a whole lake', 'book whole lake', 'book the whole lake', 'book a whole lake',
		'rent whole lake', 'rent the whole lake', 'rent a whole lake',
	);
}
/** True when typed lake-exclusive words should become the filter (tag has venues). */
function ukfd_lx_search_on() {
	return function_exists( 'ukfd_lx_count' ) && ukfd_lx_count() > 0;
}
