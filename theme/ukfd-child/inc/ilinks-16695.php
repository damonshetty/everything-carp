<?php
/**
 * 1.6.69.5 INTERNAL LINKS (Damon 11 Nov 2026: t2812 plan yes + county lists sooner, t2814 sitemap /places/,
 * t2815 "resolve 1 2 3 4 5"; specs from Fishing Site Reviewer's review of 11 Nov). Theme code only, no DB writes.
 *
 *  A  page-sitemap.xml: real <lastmod> on the 48 guides and 4 quiz pages; /places/ + 6 top-level category archives
 *     listed in /ukfd-pages-sitemap.xml (their robots and canonical are not touched).
 *  B  County pages (page 1): "All N venues in {County}" A-Z list of plain links (only when more than 10 indexable venues).
 *  C  County ?pg=N (N > 1): "Page N of M" in title, meta description and H1; no intro text, no FAQ, no FAQPage.
 *     Canonical stays self, robots unchanged.
 *  D  County venue lists, titles and counts use indexable venues only (Yoast noindex venues left out). A county whose
 *     only venues are noindexed keeps its old list (no robots change; those 6 counties are left alone).
 *  E  County guides link their county page (intro + end); county pages link back to their guides.
 *  2  County pages: "Nearby counties" (hand map, max 6) and "Towns" (indexable town pages with 3+ indexable venues, max 6).
 *  3  Learn lessons + beginners page: a few hand-picked links where the lesson points somewhere.
 *  4  Breadcrumb "Venues" -> /venues/ (visible + BreadcrumbList), county in club trails, club anchor = club name,
 *     "Near:" towns linked only when the town page is indexable.
 *  5  Homepage "Popular counties" / "Popular venues" (GSC impressions 15 Oct-7 Nov 2026), above the county list.
 * Every new link goes to an indexable, self-canonical, non-parameter URL. Never into the 6 single-noindexed-venue counties.
 * Switch off: define( 'UKFD_IL_OFF', true ) or filter ukfd_il_on.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_IL_QUIZ_LM  = '2026-11-01T23:18:18+00:00'; // last quiz content change (quiz-data.php)
const UKFD_IL_GUIDE_LM = '2026-11-11T13:00:00+00:00'; // guide template change in this release (county links)

function ukfd_il_on() {
	return (bool) apply_filters( 'ukfd_il_on', ! defined( 'UKFD_IL_OFF' ) );
}

/** The 6 counties whose only venue is noindexed: no links in, no new blocks (FSR R-Risk 2, Damon decision pending). */
function ukfd_il_skip_counties() {
	return array( 'scotland/angus', 'scotland/moray', 'scotland/south-ayrshire', 'scotland/perth-and-kinross', 'scotland/falkirk', 'wales/conwy' );
}

/** Published venues that are noindex (Yoast) or password-protected: post_id => true. */
function ukfd_il_noindex_ids() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} ni ON ni.post_id = p.ID AND ni.meta_key = '_yoast_wpseo_meta-robots-noindex'
		WHERE p.post_type = 'gd_place' AND p.post_status = 'publish' AND ( ni.meta_value = '1' OR p.post_password <> '' )" );
	return $m = array_fill_keys( array_map( 'intval', (array) $ids ), true );
}

/** Public totals (1.6.69.5, Damon t2823u): SQL that drops noindexed / password venues. $a = posts alias. */
function ukfd_il_pub_sql( $a = 'p' ) {
	global $wpdb;
	return ukfd_il_on() ? " AND {$a}.post_password = '' AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} ilm WHERE ilm.post_id = {$a}.ID AND ilm.meta_key = '_yoast_wpseo_meta-robots-noindex' AND ilm.meta_value = '1' )" : '';
}
/** Public total for a list of venue IDs: indexable ones only (falls back to the full count when that would be 0). */
function ukfd_il_pub_count( $ids, $total = null ) {
	$total = null === $total ? count( (array) $ids ) : (int) $total;
	if ( ! ukfd_il_on() || ! $ids ) {
		return $total;
	}
	$ni = ukfd_il_noindex_ids();
	$n  = 0;
	foreach ( (array) $ids as $id ) {
		if ( ! isset( $ni[ (int) $id ] ) ) {
			$n++;
		}
	}
	return $n ? $n : $total;
}

/** 1.6.69.6: drop rows (each with an 'id') whose venue is noindexed or password-protected; order kept. */
function ukfd_il_public_rows( $rows ) {
	if ( ! ukfd_il_on() || ! is_array( $rows ) ) {
		return $rows;
	}
	$ni = ukfd_il_noindex_ids();
	return array_values( array_filter( $rows, function ( $r ) use ( $ni ) {
		return ! isset( $ni[ (int) ( $r['id'] ?? 0 ) ] );
	} ) );
}
/** Plain text instead of a link when an <a> in editor text points at a noindexed or non-public venue. */
function ukfd_il_unlink_noindex( $html ) {
	if ( ! ukfd_il_on() || false === strpos( $html, '/places/' ) ) {
		return $html;
	}
	$ni = ukfd_il_noindex_ids();
	return preg_replace_callback( '#<a\s+href="([^"]*)"\s*>(.*?)</a>#is', function ( $m ) use ( $ni ) {
		$path = trim( (string) wp_parse_url( html_entity_decode( $m[1] ), PHP_URL_PATH ), '/' );
		if ( ! preg_match( '#^places/([a-z0-9-]+)$#', $path, $s ) ) {
			return $m[0];
		}
		$p = get_page_by_path( $s[1], OBJECT, 'gd_place' );
		if ( ! $p ) {
			return $m[0];
		}
		return ( 'publish' !== $p->post_status || isset( $ni[ (int) $p->ID ] ) ) ? $m[2] : $m[0];
	}, $html );
}
/** True for the 6 single-noindexed-venue counties this release leaves untouched. */
function ukfd_il_county_skip( $loc ) {
	return ! empty( $loc['region_slug'] ) && in_array( ( $loc['country_slug'] ?? '' ) . '/' . $loc['region_slug'], (array) ukfd_il_skip_counties(), true );
}

/** D: county venue IDs without noindexed venues; unchanged when that would leave none. */
function ukfd_il_region_ids( $ids ) {
	if ( ! ukfd_il_on() || ! $ids ) {
		return $ids;
	}
	$ni = ukfd_il_noindex_ids();
	$k  = array_values( array_filter( $ids, function ( $id ) use ( $ni ) { return ! isset( $ni[ (int) $id ] ); } ) );
	return $k ? $k : $ids;
}

/** Is this venue linkable (published, indexable, not a hidden trout-only / river venue)? */
function ukfd_il_venue_ok( $id ) {
	$id = (int) $id;
	if ( ! $id || 'gd_place' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || isset( ukfd_il_noindex_ids()[ $id ] ) ) {
		return false;
	}
	if ( function_exists( 'ukfd_trout_hidden_front' ) && ukfd_trout_hidden_front() && in_array( $id, ukfd_trout_only_ids(), true ) ) {
		return false;
	}
	if ( function_exists( 'ukfd_rivers_hidden_front' ) && ukfd_rivers_hidden_front() && function_exists( 'ukfd_river_ids' ) && in_array( $id, array_map( 'intval', (array) ukfd_river_ids() ), true ) ) {
		return false;
	}
	return true;
}

/** Venue page Nearby list without noindexed venues: unchanged when none; else refilled from a longer list ($more). */
function ukfd_il_drop_noindex( $near, $more, $n ) {
	if ( ! ukfd_il_on() ) {
		return $near;
	}
	$ni  = ukfd_il_noindex_ids();
	$has = false;
	foreach ( (array) $near as $x ) {
		if ( isset( $ni[ (int) $x['post_id'] ] ) ) {
			$has = true;
		}
	}
	if ( ! $has ) {
		return $near;
	}
	$o = array_values( array_filter( (array) $more(), function ( $x ) use ( $ni ) { return ! isset( $ni[ (int) $x['post_id'] ] ); } ) );
	$d = array_map( function ( $x ) { return (float) ( $x['mi'] ?? 0 ); }, $o );
	asort( $d );
	$keep = array_flip( array_slice( array_keys( $d ), 0, $n, true ) ); // the $n nearest, kept in the list's own order (commercial first)
	return array_values( array_intersect_key( $o, $keep ) );
}

/**
 * Every county: 'country/slug' => [ name, country, n (visible venues), x (noindexed among them), url ].
 * Venue counts use the same visibility filters as the rest of the site (trout-only and hidden rivers left out).
 */
function ukfd_il_counties() {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}
	global $wpdb;
	$c    = array();
	$slug = array();
	foreach ( (array) $wpdb->get_results( 'SELECT country, region, country_slug, region_slug FROM ' . $wpdb->prefix . "geodir_post_locations WHERE region <> '' AND region_slug <> '' GROUP BY country, region, country_slug, region_slug", ARRAY_A ) as $r ) {
		$slug[ strtolower( $r['country'] . '|' . $r['region'] ) ] = $r['country_slug'] . '/' . $r['region_slug'];
	}
	$ni = ukfd_il_noindex_ids();
	$rows = $wpdb->get_results( 'SELECT d.post_id, d.country, d.region FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.region <> ''", ARRAY_A );
	foreach ( (array) $rows as $r ) {
		$k = strtolower( $r['country'] . '|' . $r['region'] );
		if ( ! isset( $slug[ $k ] ) ) {
			continue;
		}
		$s = $slug[ $k ];
		if ( ! isset( $c[ $s ] ) ) {
			$c[ $s ] = array( 'name' => $r['region'], 'country' => $r['country'], 'n' => 0, 'x' => 0, 'url' => home_url( user_trailingslashit( 'location/' . $s ) ) );
		}
		$c[ $s ]['n']++;
		if ( isset( $ni[ (int) $r['post_id'] ] ) ) {
			$c[ $s ]['x']++;
		}
	}
	return $c;
}

/** 'country/slug' for a county name (+ country), or ''. */
function ukfd_il_county_key( $region, $country = '' ) {
	foreach ( ukfd_il_counties() as $k => $c ) {
		if ( 0 === strcasecmp( $c['name'], trim( (string) $region ) ) && ( '' === $country || 0 === strcasecmp( $c['country'], $country ) ) ) {
			return $k;
		}
	}
	return '';
}

/** County page we may link: has an indexable venue and is not one of the 6 left alone. */
function ukfd_il_county_ok( $key ) {
	$c = ukfd_il_counties()[ $key ] ?? null;
	return $c && ( $c['n'] - $c['x'] ) > 0 && ! in_array( $key, ukfd_il_skip_counties(), true );
}

/** D: indexable venue count for a county row in ukfd_location_counties() (old count when all are noindexed). */
function ukfd_il_county_count( $region, $country, $n ) {
	if ( ! ukfd_il_on() ) {
		return $n;
	}
	$k = ukfd_il_county_key( $region, $country );
	$c = $k ? ukfd_il_counties()[ $k ] : null;
	if ( ! $c || $c['x'] < 1 || $c['n'] - $c['x'] < 1 ) {
		return $n;
	}
	return max( 1, (int) $n - $c['x'] );
}

function ukfd_il_loc_key( $loc ) {
	return ( $loc['country_slug'] ?? '' ) . '/' . ( $loc['region_slug'] ?? '' );
}

function ukfd_il_pg( $loc, $total ) {
	$pg = max( 1, (int) ( $_GET['pg'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$m  = max( 1, (int) ceil( max( 1, (int) $total ) / 10 ) );
	return array( $pg > $m ? 1 : $pg, $m );
}

/** C: " – Page N of M" on county page 2+, else ''. */
function ukfd_il_pg_suffix( $loc, $total ) {
	if ( ! ukfd_il_on() || 'region' !== ( $loc['type'] ?? '' ) ) {
		return '';
	}
	list( $pg, $m ) = ukfd_il_pg( $loc, $total );
	return $pg > 1 ? sprintf( ' – Page %d of %d', $pg, $m ) : '';
}

/* C: title (after the 60-character cap, so the page number always survives). */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( '' === (string) $t || ! function_exists( 'ukfd_is_location_hub' ) || ! ukfd_is_location_hub() || ! ( $loc = ukfd_location_ctx() ) ) {
		return $t;
	}
	$sfx = ukfd_il_pg_suffix( $loc, count( ukfd_location_venue_ids( $loc ) ) );
	if ( '' === $sfx ) {
		return $t;
	}
	$max  = defined( 'UKFD_TITLE_MAX' ) ? UKFD_TITLE_MAX : 60;
	$site = ' | ' . ukfd_site_name();
	$base = preg_replace( '/' . preg_quote( $site, '/' ) . '$/u', '', (string) $t );
	foreach ( array( $base . $sfx . $site, $base . $sfx, preg_replace( '/:.*$/u', '', $base ) . $sfx ) as $x ) {
		if ( mb_strlen( html_entity_decode( $x, ENT_QUOTES, 'UTF-8' ) ) <= $max ) {
			return $x;
		}
	}
	return ( function_exists( 'ukfd_cap_words' ) ? ukfd_cap_words( preg_replace( '/:.*$/u', '', $base ), $max - mb_strlen( $sfx ) ) : mb_substr( $base, 0, $max - mb_strlen( $sfx ) ) ) . $sfx;
}, PHP_INT_MAX );

/** C: meta description with the page suffix kept inside the 150 cap. */
function ukfd_il_pg_desc( $d, $loc, $total ) {
	$sfx = ukfd_il_pg_suffix( $loc, $total );
	if ( '' === $sfx ) {
		return $d;
	}
	$sfx = ' Page ' . trim( str_replace( ' – Page ', '', $sfx ) ) . '.';
	$max = ( defined( 'UKFD_DESC_MAX' ) ? UKFD_DESC_MAX : 150 ) - mb_strlen( $sfx );
	$d   = function_exists( 'ukfd_cap_desc' ) ? ukfd_cap_desc( $d, $max ) : mb_substr( $d, 0, $max );
	return rtrim( $d ) . $sfx;
}

/* ---------- county page blocks ---------- */

const UKFD_IL_CSS = '<style>.uf-il{margin:1.5rem 0}.uf-il h2{margin:0 0 .5rem}.uf-il-az ul{list-style:none;margin:0;padding:0}.uf-il-az li{break-inside:avoid}.uf-il-az li a{display:block;min-height:44px;box-sizing:border-box;padding:11px 0;line-height:22px}.uf-il-line{margin:.5rem 0;line-height:2.2}.uf-il-line a{display:inline-block;min-height:44px;line-height:44px;padding:0 2px}@media(min-width:600px){.uf-il-az ul{columns:2;column-gap:2rem}}@media(min-width:1024px){.uf-il-az ul{columns:3}}.ec-pop{max-width:1200px;margin:2.5rem auto 0;padding:0 1rem}.ec-pop h2{margin:0 0 .5rem}.ec-pop h3{font-size:1.1rem;margin:.75rem 0 .25rem}.ec-pop ul{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:0 1.25rem}.ec-pop li a{display:inline-block;min-height:44px;line-height:44px}.ec-pop .ec-pop-c{color:#666;font-size:.85em}.uf-il a,.ec-pop li a{text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}.uf-il a:hover,.ec-pop li a:hover{text-decoration-thickness:2px}</style>';

function ukfd_il_css() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return UKFD_IL_CSS;
}

/** B: A-Z list of every indexable venue (page 1, more than 10 venues). */
function ukfd_il_az_html( $loc, $ids ) {
	if ( count( $ids ) <= 10 ) {
		return '';
	}
	$named = array();
	foreach ( $ids as $id ) {
		if ( ukfd_il_venue_ok( $id ) ) {
			$named[ (int) $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( count( $named ) <= 10 ) {
		return '';
	}
	uasort( $named, function ( $a, $b ) { return strnatcasecmp( $a, $b ); } );
	$li = '';
	foreach ( $named as $id => $name ) {
		$li .= '<li><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $name ) . '</a></li>';
	}
	return '<section class="uf-il uf-il-az" aria-labelledby="uf-il-az-h"><h2 id="uf-il-az-h">' . esc_html( sprintf( 'All %s venues in %s', number_format_i18n( count( $named ) ), $loc['label'] ) ) . '</h2><ul>' . $li . '</ul></section>';
}

/** E: published single-county guides for a county: slug => title. */
function ukfd_il_county_guides( $region ) {
	$o = array();
	if ( ! function_exists( 'ukfd_guides' ) ) {
		return $o;
	}
	foreach ( ukfd_guides() as $s => $g ) {
		if ( in_array( $g['group'] ?? '', array( 'county-day', 'county-night', 'county-le10' ), true ) && empty( $g['counties'] ) && empty( $g['geo'] ) && 0 === strcasecmp( (string) ( $g['area'] ?? '' ), (string) $region ) ) {
			$o[ $s ] = $g['title'];
		}
	}
	return $o;
}

/** 2: indexable town pages in a county with 3+ indexable venues (max 6, A-Z): [ [name, url], ... ]. */
function ukfd_il_county_towns( $loc ) {
	global $wpdb;
	if ( ! function_exists( 'ukfd_s42_town_url' ) ) {
		return array();
	}
	$ni   = ukfd_il_noindex_ids();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT d.post_id, d.city FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.country = %s AND d.region = %s AND d.city <> ''", $loc['country'], $loc['region'] ), ARRAY_A );
	$n    = array();
	foreach ( (array) $rows as $r ) {
		if ( ! isset( $ni[ (int) $r['post_id'] ] ) ) {
			$n[ $r['city'] ] = ( $n[ $r['city'] ] ?? 0 ) + 1;
		}
	}
	arsort( $n );
	$o = array();
	foreach ( $n as $city => $k ) {
		if ( $k < 3 || count( $o ) >= 6 ) {
			continue;
		}
		$u = ukfd_s42_town_url( $loc['country'], $loc['region'], $city );
		if ( $u && ! ( function_exists( 'ukfd_sm_excluded' ) && ukfd_sm_excluded( $u ) ) && false === strpos( $u, '?' ) ) {
			$o[ $city ] = array( $city, $u );
		}
	}
	uksort( $o, 'strnatcasecmp' );
	return array_values( $o );
}

function ukfd_il_neighbours( $key ) {
	static $m = null;
	if ( null === $m ) {
		$f = UKFD_DIR . '/inc/data/neighbours-16695.php';
		$m = is_readable( $f ) ? (array) include $f : array();
	}
	$o = array();
	foreach ( (array) ( $m[ $key ] ?? array() ) as $nk ) {
		if ( ukfd_il_county_ok( $nk ) && count( $o ) < 6 ) {
			$c        = ukfd_il_counties()[ $nk ];
			$o[ $nk ] = array( $c['name'], $c['url'] );
		}
	}
	uasort( $o, function ( $a, $b ) { return strnatcasecmp( $a[0], $b[0] ); } );
	return array_values( $o );
}

/** All county-page link blocks for page 1 (below the venue cards, above the type tiles and FAQ). */
function ukfd_il_county_blocks( $loc, $ids ) {
	if ( ! ukfd_il_on() || 'region' !== ( $loc['type'] ?? '' ) ) {
		return '';
	}
	list( $pg ) = ukfd_il_pg( $loc, count( $ids ) );
	$key = ukfd_il_loc_key( $loc );
	if ( $pg > 1 || in_array( $key, ukfd_il_skip_counties(), true ) ) {
		return '';
	}
	$h = ukfd_il_az_html( $loc, $ids );
	$g = ukfd_il_county_guides( $loc['region'] );
	if ( $g ) {
		$a = array();
		foreach ( $g as $s => $t ) {
			$a[] = '<a href="' . esc_url( ukfd_guides_url( $s ) ) . '">' . esc_html( $t ) . '</a>';
		}
		$h .= '<p class="uf-il uf-il-line uf-il-guides"><b>' . esc_html( 1 === count( $a ) ? 'Our guide:' : 'Our guides:' ) . '</b> ' . implode( ' · ', $a ) . '</p>';
	}
	$t = ukfd_il_county_towns( $loc );
	if ( $t ) {
		$h .= '<p class="uf-il uf-il-line uf-il-towns"><b>Towns:</b> ' . implode( ' · ', array_map( function ( $x ) { return '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>'; }, $t ) ) . '</p>';
	}
	$n = ukfd_il_neighbours( $key );
	if ( $n ) {
		$h .= '<p class="uf-il uf-il-line uf-il-near"><b>Nearby counties:</b> ' . implode( ' · ', array_map( function ( $x ) { return '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>'; }, $n ) ) . '</p>';
	}
	return '' !== $h ? ukfd_il_css() . $h : '';
}

/* ---------- E: guides -> county ---------- */

/** County page key for a single-county guide, or '' (multi-county, city or feature guides, or a county we do not link). */
function ukfd_il_guide_county( $g ) {
	if ( ! ukfd_il_on() || ! in_array( $g['group'] ?? '', array( 'county-day', 'county-night', 'county-le10' ), true ) || ! empty( $g['counties'] ) || ! empty( $g['geo'] ) ) {
		return '';
	}
	$k = ukfd_il_county_key( (string) ( $g['area'] ?? '' ) );
	return ( $k && ukfd_il_county_ok( $k ) ) ? $k : '';
}
function ukfd_il_guide_intro_link( $g ) {
	$k = ukfd_il_guide_county( $g );
	if ( ! $k ) {
		return '';
	}
	$c = ukfd_il_counties()[ $k ];
	return ' ' . sprintf( 'Every venue we list in %1$s, including members-only and club waters, is on our <a href="%2$s">%1$s venues page</a>.', esc_html( $c['name'] ), esc_url( $c['url'] ) );
}
add_action( 'ukfd_guide_after_list', function ( $slug, $g ) {
	$k = ukfd_il_guide_county( $g );
	if ( $k ) {
		$c = ukfd_il_counties()[ $k ];
		echo '<p class="uf-il-gcty"><a class="uf-btn green" href="' . esc_url( $c['url'] ) . '">' . esc_html( 'All venues in ' . $c['name'] ) . '</a></p>'; // phpcs:ignore
	}
}, 5, 2 );

/* ---------- A: sitemap lastmod ---------- */

/** Unix time of the newest change to these venues (post_modified_gmt). */
function ukfd_il_venues_lm( $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	if ( ! $ids ) {
		return 0;
	}
	$v = $wpdb->get_var( "SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', $ids ) . ')' );
	return $v ? (int) strtotime( $v . ' UTC' ) : 0;
}
/** url => unix lastmod for guides (newest listed venue change or this template change) and quizzes. */
function ukfd_il_page_lastmods() {
	$o = array();
	if ( function_exists( 'ukfd_guides' ) ) {
		$tpl = (int) strtotime( UKFD_IL_GUIDE_LM );
		$all = $tpl;
		foreach ( ukfd_guides() as $s => $g ) {
			$lm                         = max( $tpl, ukfd_il_venues_lm( $g['ids'] ?? array() ) );
			$o[ ukfd_guides_url( $s ) ] = $lm;
			$all                        = max( $all, $lm );
		}
		$o[ ukfd_guides_url() ] = $all;
	}
	if ( function_exists( 'ukfd_quiz_url' ) ) {
		foreach ( array( '', 'easy', 'medium', 'hard' ) as $q ) {
			$o[ ukfd_quiz_url( $q ) ] = (int) strtotime( UKFD_IL_QUIZ_LM );
		}
	}
	return $o;
}
add_filter( 'wpseo_sitemap_page_content', function ( $xml ) {
	if ( ! ukfd_il_on() ) {
		return $xml;
	}
	$now = time();
	foreach ( ukfd_il_page_lastmods() as $u => $lm ) {
		if ( ! $lm ) {
			continue;
		}
		$lm  = min( $lm, $now ); // never in the future
		$loc = '<loc>' . esc_url( $u ) . '</loc>';
		$xml = preg_replace( '#(' . preg_quote( $loc, '#' ) . ')(\s*</url>)#', '$1' . "\n\t\t<lastmod>" . gmdate( 'c', $lm ) . '</lastmod>$2', $xml, 1 );
	}
	return $xml;
}, 50 );

/** t2814: /places/ and the 6 top-level category archives, for /ukfd-pages-sitemap.xml: [ [url, unix lastmod], ... ]. */
function ukfd_il_places_urls() {
	global $wpdb;
	$o  = array();
	$lm = $wpdb->get_var( 'SELECT MAX(p.post_modified_gmt) FROM ' . ukfd_join() );
	$o[] = array( home_url( '/places/' ), $lm ? (int) strtotime( $lm . ' UTC' ) : 0 );
	foreach ( array( 'coarse-fishery', 'club-water', 'day-ticket-carp', 'council-water', 'canal-river-trust', 'group-booking' ) as $s ) {
		$t = get_term_by( 'slug', $s, 'gd_placecategory' );
		if ( ! $t || is_wp_error( $t ) ) {
			continue;
		}
		$u = get_term_link( $t );
		if ( is_wp_error( $u ) ) {
			continue;
		}
		$v = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(p.post_modified_gmt) FROM ' . ukfd_join() . " JOIN {$wpdb->term_relationships} tr ON tr.object_id = d.post_id WHERE tr.term_taxonomy_id = %d", (int) $t->term_taxonomy_id ) );
		if ( $v ) {
			$o[] = array( $u, (int) strtotime( $v . ' UTC' ) );
		}
	}
	return $o;
}

/* ---------- 3: Learn + beginners ---------- */

/** Lesson slug => [ sentence with %s for links, [ [anchor, path], ... ] ]. Written per lesson; no shared block. */
function ukfd_il_learn_map() {
	return array(
		'tackle-basics'         => array( 'Ready for a first trip? Try one of our %s.', array( array( 'first carp lakes for £10 or less', '/first-carp-lake-under-10/' ) ) ),
		'carp-baits'            => array( 'Each venue sets its own bait rules. Check the venue page before you go: %s.', array( array( 'find a place to fish', '/venues/' ) ) ),
		'finding-carp'          => array( 'Practise your watercraft on a day-ticket lake: %s.', array( array( 'find a carp water near you', '/venues/' ) ) ),
		'spodding-and-baiting'  => array( 'Baiting rules differ from lake to lake, so check the venue page first: %s.', array( array( 'search our venues', '/venues/' ) ) ),
		'reading-the-weather'   => array( 'Every venue page shows a short local forecast: %s.', array( array( 'find your venue', '/venues/' ) ) ),
		'night-fishing-safety'  => array( 'Only night fish where the venue allows it. See %s.', array( array( 'carp waters that allow night fishing', '/guides/carp-night-fishing/' ) ) ),
		'specimen-tactics'      => array( 'Looking for a big-fish water? Start with our %s.', array( array( 'specimen lakes list', '/specimen-hunters/' ) ) ),
		'seasonal-carp-tactics' => array( 'For winter sessions, see %s.', array( array( 'carp waters open all year', '/guides/carp-waters-open-all-year/' ) ) ),
	);
}
/** Path we may link: /venues/, a published guide, or a published indexable page. */
function ukfd_il_path_url( $path ) {
	$path = '/' . trim( (string) $path, '/' ) . '/';
	if ( '/guides/' === $path ) {
		return function_exists( 'ukfd_guides_url' ) ? ukfd_guides_url() : '';
	}
	if ( '/venues/' === $path ) {
		return function_exists( 'ukfd_venues_url' ) ? ukfd_venues_url() : '';
	}
	if ( preg_match( '#^/guides/([a-z0-9-]+)/$#', $path, $m ) ) {
		return ( function_exists( 'ukfd_guides' ) && isset( ukfd_guides()[ $m[1] ] ) ) ? ukfd_guides_url( $m[1] ) : '';
	}
	$p = get_page_by_path( trim( $path, '/' ) );
	if ( ! $p || 'publish' !== $p->post_status || '1' === (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
		return '';
	}
	return get_permalink( $p );
}
function ukfd_il_learn_html( $ls ) {
	$m = ukfd_il_learn_map()[ $ls ] ?? null;
	if ( ! ukfd_il_on() || ! $m ) {
		return '';
	}
	$a = array();
	foreach ( $m[1] as $x ) {
		$u = ukfd_il_path_url( $x[1] );
		if ( ! $u ) {
			return '';
		}
		$a[] = '<a href="' . esc_url( $u ) . '">' . esc_html( $x[0] ) . '</a>';
	}
	return '<p class="uf-ln-more uf-il-learn">' . vsprintf( esc_html( $m[0] ), $a ) . '</p>';
}

/* Beginners page: one short "where to go" paragraph at the end (hand-written, a few links only). */
add_filter( 'the_content', function ( $c ) {
	if ( ! ukfd_il_on() || is_admin() || ! in_the_loop() || ! is_main_query() || ! is_page( 'carp-fishing-for-beginners' ) ) {
		return $c;
	}
	$v = ukfd_il_path_url( '/venues/' );
	$f = ukfd_il_path_url( '/first-carp-lake-under-10/' );
	$g = ukfd_il_path_url( '/guides/' );
	if ( ! $v ) {
		return $c;
	}
	$cty = array();
	foreach ( array( 'england/essex', 'england/kent', 'england/cheshire' ) as $k ) {
		if ( ukfd_il_county_ok( $k ) ) {
			$cty[] = '<a href="' . esc_url( ukfd_il_counties()[ $k ]['url'] ) . '">' . esc_html( ukfd_il_counties()[ $k ]['name'] ) . '</a>';
		}
	}
	$s  = '<aside class="uf-ln-promo uf-il-beg"><b>Ready for your first session?</b> <a href="' . esc_url( $v ) . '">Find a day-ticket water in your county</a>';
	$s .= $f ? ', or start with one of our <a href="' . esc_url( $f ) . '">first carp lakes for £10 or less</a>' : '';
	$s .= '.';
	$s .= count( $cty ) >= 2 ? ' We list the most venues in ' . implode( ', ', array_slice( $cty, 0, -1 ) ) . ' and ' . end( $cty ) . '.' : '';
	$s .= $g ? ' Our <a href="' . esc_url( $g ) . '">county guides</a> pick out the day-ticket waters.' : '';
	return $c . $s . '</aside>';
}, 25 );

/* ---------- 4: breadcrumbs, clubs, Near ---------- */

/** "Venues" crumb target: the /venues/ hub (falls back to /places/ if that page is not published). */
function ukfd_il_venues_crumb_url() {
	if ( ukfd_il_on() && function_exists( 'ukfd_venues_url' ) ) {
		return ukfd_venues_url();
	}
	return home_url( '/places/' );
}

/** Club trail county: [name, url] when every water is in one linkable county, else null. */
function ukfd_il_club_county( $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	if ( ! ukfd_il_on() || ! $ids ) {
		return null;
	}
	$r = $wpdb->get_results( 'SELECT DISTINCT country, region FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', $ids ) . ')', ARRAY_A );
	if ( 1 !== count( (array) $r ) || '' === trim( (string) $r[0]['region'] ) ) {
		return null;
	}
	$k = ukfd_il_county_key( $r[0]['region'], $r[0]['country'] );
	return ( $k && ukfd_il_county_ok( $k ) ) ? array( ukfd_il_counties()[ $k ]['name'], ukfd_il_counties()[ $k ]['url'] ) : null;
}

/** "Near:" town link: indexable town page in the venue's country, or ''. */
function ukfd_il_near_town_url( $r, $town ) {
	global $wpdb;
	if ( ! ukfd_il_on() || ! function_exists( 'ukfd_s42_town_url' ) ) {
		return '';
	}
	$country = '' !== trim( (string) ( $r['country'] ?? '' ) ) ? $r['country'] : 'England';
	$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT country, region, city FROM ' . $wpdb->prefix . 'geodir_post_locations WHERE city = %s AND country = %s', $town, $country ), ARRAY_A );
	$pick    = null;
	foreach ( (array) $rows as $x ) {
		if ( 0 === strcasecmp( $x['region'], (string) ( $r['county'] ?? $r['region'] ?? '' ) ) ) {
			$pick = $x;
		}
	}
	if ( ! $pick && 1 === count( (array) $rows ) ) {
		$pick = $rows[0];
	}
	if ( ! $pick ) {
		return '';
	}
	$k = ukfd_il_county_key( $pick['region'], $pick['country'] );
	if ( $k && in_array( $k, ukfd_il_skip_counties(), true ) ) {
		return '';
	}
	$u = ukfd_s42_town_url( $pick['country'], $pick['region'], $pick['city'] );
	return ( $u && false === strpos( $u, '?' ) && ! ( function_exists( 'ukfd_sm_excluded' ) && ukfd_sm_excluded( $u ) ) ) ? $u : '';
}

/* ---------- 5: homepage popular block ---------- */

/** GSC Pages export 15 Oct-7 Nov 2026 (z2642), indexable pages only, by impressions (counties: /location/ + /places/ twin). */
function ukfd_il_popular() {
	return array(
		'counties' => array( 'england/cumbria', 'scotland/dumfries-and-galloway', 'england/derbyshire', 'england/cambridgeshire', 'england/essex', 'england/oxfordshire', 'england/greater-manchester', 'england/isle-of-wight', 'england/durham', 'england/west-yorkshire', 'england/hampshire', 'england/shropshire', 'england/kent', 'england/cheshire' ),
		'venues'   => array( 'float-fish-farm', 'the-cheshire-fishery', 'office-lake-fishery', 'oak-spring-lake', 'north-view-lakes', 'danson-park-lake-bexley-council', 'bradshaw-hall-fisheries', 'renny-lake', 'kennington-park-lakes-kpac', 'ardleigh-reservoir-anglian-water' ),
	);
}
function ukfd_il_home_html() {
	$p  = ukfd_il_popular();
	$cs = array();
	foreach ( $p['counties'] as $k ) {
		if ( count( $cs ) < 8 && ukfd_il_county_ok( $k ) && ( ukfd_il_counties()[ $k ]['n'] - ukfd_il_counties()[ $k ]['x'] ) > 10 ) {
			$c    = ukfd_il_counties()[ $k ];
			$cs[] = '<li><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['name'] ) . '</a></li>';
		}
	}
	$vs = array();
	foreach ( $p['venues'] as $s ) {
		if ( count( $vs ) >= 8 ) {
			break;
		}
		$po = get_page_by_path( $s, OBJECT, 'gd_place' );
		if ( $po && ukfd_il_venue_ok( $po->ID ) ) {
			$vs[] = '<li><a href="' . esc_url( get_permalink( $po ) ) . '">' . esc_html( html_entity_decode( get_the_title( $po ), ENT_QUOTES, 'UTF-8' ) ) . '</a></li>';
		}
	}
	if ( ! $cs && ! $vs ) {
		return '';
	}
	return ukfd_il_css() . '<section class="ec-pop" aria-labelledby="ec-pop-h"><h2 id="ec-pop-h">Popular on Everything Carp</h2><p class="ec-cn-sub">The county and venue pages that appear most often in Google searches.</p>'
		. ( $cs ? '<h3>Popular counties</h3><ul>' . implode( '', $cs ) . '</ul>' : '' )
		. ( $vs ? '<h3>Popular venues</h3><ul>' . implode( '', $vs ) . '</ul>' : '' ) . '</section>';
}
add_filter( 'render_block', function ( $html, $block ) {
	static $done = false;
	if ( $done || ! ukfd_il_on() || 'core/post-content' !== ( $block['blockName'] ?? '' ) || ! is_front_page() ) {
		return $html;
	}
	$done = true;
	return $html . ukfd_il_home_html();
}, 19, 2 );
