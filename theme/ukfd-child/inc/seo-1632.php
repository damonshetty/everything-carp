<?php
/**
 * 1.6.32 SEO (Damon 22 Oct 2026, after the 1.6.31 live SEO check). Theme code only: no DB writes, Dan's Yoast
 * entries, meta descriptions, menu and homepage settings untouched.
 *  2b. Town pages with the same name as their county (Swansea, Cardiff, Wrexham, Newport, Merthyr Tydfil: GeoDirectory
 *      made /location/wales/swansea/swansea-1/ beside the county page /location/wales/swansea/) had the same title as the
 *      county page and list a subset of its venues. The county page is the one indexed; the town twin is
 *      noindex,follow, out of the sitemaps, and titled "Fishing in Swansea town | Everything Carp".
 *  5.  /venues/: "Browse by venue type" block linking the plain UK-wide category pages that have at least
 *      UKFD_COMBO_MIN (5) visible venues (trout-only / rivers hidden by the settings are not counted, and the Trout
 *      fishery category is not offered while trout-only fisheries are hidden). Category pages under that number are
 *      left out of the sitemap.
 * (2a guide / venue titles: inc/guides.php, inc/venue.php. 3 trout leaks: inc/trout-1629.php.)
 * Filter ukfd_seo32_on (bool, default true) switches 2b and 5 off.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_seo32_on() {
	return (bool) apply_filters( 'ukfd_seo32_on', true );
}

/* ---------- 2b. Same-name town twins ---------- */
/** Is this a town whose name is its county's name? ($loc from ukfd_location_ctx(), or a sitemap row.) */
function ukfd_seo32_is_twin_town( $city, $region ) {
	$c = strtolower( trim( (string) $city ) );
	return ukfd_seo32_on() && '' !== $c && $c === strtolower( trim( (string) $region ) );
}
function ukfd_seo32_twin_here() {
	static $r = null;
	if ( null === $r ) {
		$r = false;
		if ( ! is_admin() && function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && function_exists( 'ukfd_location_ctx' ) ) {
			$loc = ukfd_location_ctx();
			$r   = $loc && 'city' === $loc['type'] && ukfd_seo32_is_twin_town( $loc['city'], $loc['region'] );
		}
	}
	return $r;
}
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_seo32_twin_here() ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 102 );
add_filter( 'wpseo_robots', function ( $s ) {
	return ukfd_seo32_twin_here() ? 'noindex, follow' : $s;
}, 102 );
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( ! ukfd_seo32_twin_here() ) {
		return $t;
	}
	$loc = ukfd_location_ctx();
	return sprintf( 'Fishing in %s town | %s', $loc['city'], ukfd_site_name() );
}, 2001 );
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $row = null ) {
	if ( is_array( $url ) && false !== strpos( (string) $type, '_location_' ) && is_object( $row ) && ! empty( $row->city ) && ukfd_seo32_is_twin_town( $row->city, $row->region ?? '' ) ) {
		return false;
	}
	return $url;
}, 99, 3 );

/* ---------- 5. Plain category pages ---------- */
/** Visible venues per plain category: term_id => n (same filters as the lists: trout-only / rivers when hidden). */
function ukfd_seo32_cat_counts() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	global $wpdb;
	$t  = $wpdb->prefix . 'geodir_gd_place_detail';
	$tn = function_exists( 'ukfd_trout_and_not' ) ? ukfd_trout_and_not( 'd' ) : '';
	$m  = array();
	foreach ( (array) $wpdb->get_results( "SELECT tt.term_id, COUNT(DISTINCT d.post_id) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id JOIN {$wpdb->term_relationships} tr ON tr.object_id = d.post_id JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'gd_placecategory' WHERE d.post_status = 'publish' AND p.post_status = 'publish'{$tn} GROUP BY tt.term_id" ) as $x ) {
		$m[ (int) $x->term_id ] = (int) $x->n;
	}
	if ( function_exists( 'ukfd_trout_hidden_front' ) && ukfd_trout_hidden_front() && function_exists( 'ukfd_trout_term_id' ) ) {
		unset( $m[ ukfd_trout_term_id() ] );
	}
	return $m;
}
/** Plain category pages to link: array of [name, url, n], biggest first. */
function ukfd_seo32_cat_links() {
	$out = array();
	$cc  = ukfd_seo32_cat_counts();
	$terms = get_terms( array( 'taxonomy' => 'gd_placecategory', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return $out;
	}
	foreach ( $terms as $term ) {
		$n = $cc[ (int) $term->term_id ] ?? 0;
		$u = get_term_link( $term );
		if ( 'river-fishing' === $term->slug && function_exists( 'ukfd_s45_river_guide' ) && ( $rg = ukfd_s45_river_guide() ) ) { // 1.6.45: the river guide, not the noindex category
			$out[] = array( 'River carp fishing', $rg[0], $rg[1] );
			continue;
		}
		if ( $n >= UKFD_COMBO_MIN && ! is_wp_error( $u ) ) {
			$out[] = array( html_entity_decode( $term->name, ENT_QUOTES ), $u, $n );
		}
	}
	usort( $out, function ( $a, $b ) {
		return $b[2] <=> $a[2];
	} );
	return $out;
}
function ukfd_seo32_venue_types_html() {
	$li = '';
	foreach ( ukfd_seo32_cat_links() as $c ) {
		$li .= sprintf( '<li><a href="%s">%s</a> <span class="ec-vt-n">%s</span></li>', esc_url( $c[1] ), esc_html( $c[0] ), esc_html( ukfd_venues( $c[2] ) ) );
	}
	if ( '' === $li ) {
		return '';
	}
	return '<section class="ec-vtypes" aria-labelledby="ec-vt-h"><h2 id="ec-vt-h">Browse by venue type</h2><ul>' . $li . '</ul></section>'
		. '<style>.ec-vtypes{max-width:1200px;margin:2rem auto;padding:0 1rem}.ec-vtypes h2{margin:0 0 .75rem}.ec-vtypes ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.5rem 1.5rem}.ec-vtypes li{line-height:1.6}.ec-vt-n{color:#666;font-size:.88em}@media(max-width:480px){.ec-vtypes ul{grid-template-columns:1fr 1fr}}</style>';
}
add_filter( 'render_block', function ( $html, $block ) {
	static $done = false;
	if ( $done || ! ukfd_seo32_on() || 'core/post-content' !== ( $block['blockName'] ?? '' ) || ! function_exists( 'ukfd_is_venues_page' ) || ! ukfd_is_venues_page() ) {
		return $html;
	}
	$done = true;
	// Damon 22 Oct: a clear way from /venues/ to the plain all-venues list with the Filters panel.
	$btn = sprintf( '<p class="ec-allv"><a class="ec-allv-btn" href="%s">Browse all venues with filters</a></p><style>.ec-allv{max-width:1200px;margin:1.5rem auto 0;padding:0 1rem;text-align:center}.ec-allv-btn{display:inline-block;background:#1f5d45;color:#fff;font-weight:700;padding:.8rem 1.6rem;border-radius:8px;text-decoration:none;font-size:1.05rem}.ec-allv-btn:hover,.ec-allv-btn:focus{background:#174634;color:#fff}@media(max-width:480px){.ec-allv-btn{display:block}}</style>', esc_url( home_url( '/places/' ) ) );
	return $html . ukfd_seo32_venue_types_html(); // 1.6.42 (REVIEW-1641 SHOULD-6): the hero's "Search all venues with filters" is the one button; $btn kept unused
}, 21, 2 );
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $term = null ) {
	if ( ! is_array( $url ) || 'term' !== $type || ! ukfd_seo32_on() || ! is_object( $term ) || 'gd_placecategory' !== ( $term->taxonomy ?? '' ) ) {
		return $url;
	}
	return ( ukfd_seo32_cat_counts()[ (int) $term->term_id ] ?? 0 ) >= UKFD_COMBO_MIN ? $url : false;
}, 99, 3 );
