<?php
/**
 * 1.6.18 SEO audit fixes (seo-audit-2026-10, MUST/SHOULD). Theme code only: no database writes, nothing typed in
 * Yoast by Dan is changed. Every hook here only removes a duplicate or adds a missing tag.
 *  M1 Guides: Yoast printed a second canonical (and og:url) of /blog/; ours is the only one now. Guides are listed in
 *     Yoast's page sitemap.
 *  M2 Listings (category / tag archives and their county/town combos): one meta description. A description Dan typed
 *     in Yoast for the plain category or tag wins there (ours is dropped); on county/town combos and untyped terms ours
 *     (place-specific counts) is the one and Yoast's copy is dropped. Noindex listings use wp_robots, so one robots tag.
 *  M3 Pages set to noindex (Yoast "Allow search engines" = No) are left out of Yoast's page sitemap.
 *  S1 One JSON-LD graph: on venue, listing and guide pages the theme prints a full graph (WebPage, BreadcrumbList,
 *     SportsActivityLocation / ItemList), so Yoast's duplicate graph is dropped there.
 *  S2 Default og:image (the 1200x630 share card) where Yoast has none (hub, county, category and plain pages).
 *  S3 Listing titles that would be cut with "…": the shorter form keeps the place name.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_s18_is_guide() {
	return function_exists( 'ukfd_guide_current' ) && '' !== (string) get_query_var( 'ukfd_guide' ) && '' !== ukfd_guide_current();
}
function ukfd_s18_is_listing() {
	return function_exists( 'ukfd_is_listing' ) && ukfd_is_listing();
}
function ukfd_s18_is_venue() {
	return is_singular( 'gd_place' );
}

/** Dan's Yoast description for the plain term archive of this listing ('' when none, or when on a place combo). */
function ukfd_s18_term_own_desc() {
	if ( ! ukfd_s18_is_listing() || ! function_exists( 'ukfd_listing_ctx' ) ) {
		return '';
	}
	$c = ukfd_listing_ctx();
	if ( empty( $c['term'] ) || array_intersect( array_keys( (array) $c['f'] ), array( 'town', 'county', 'nation', 'country' ) ) || ! empty( $c['loc'] ) || '' !== (string) $c['kw'] || '' !== (string) get_query_var( 'country' ) || '' !== (string) get_query_var( 'region' ) || '' !== (string) get_query_var( 'city' ) ) { // 1.6.36: category x location pages get their own description (place + count), not the category's
		return '';
	}
	$m = get_option( 'wpseo_taxonomy_meta' );
	$d = $m[ $c['term']->taxonomy ][ $c['term']->term_id ]['wpseo_desc'] ?? '';
	return trim( (string) $d );
}

add_action( 'wp', function () {
	if ( is_admin() ) {
		return;
	}
	if ( ukfd_s18_is_guide() ) { // M1
		add_filter( 'wpseo_canonical', '__return_false', 100 );
		add_filter( 'wpseo_opengraph_url', function () {
			$cur = ukfd_guide_current();
			return 'index' === $cur ? ukfd_guides_url() : ukfd_guides_url( $cur );
		}, 100 );
		add_filter( 'wpseo_metadesc', '__return_false', 100 );
	}
	if ( ukfd_s18_is_listing() ) { // M2
		if ( defined( 'WPSEO_VERSION' ) && '' !== ukfd_s18_term_own_desc() ) {
			add_filter( 'ukfd_listing_print_desc', '__return_false' );
		} else {
			add_filter( 'wpseo_metadesc', '__return_false', 100 );
		}
	}
	if ( ukfd_s18_is_guide() || ukfd_s18_is_listing() || ukfd_s18_is_venue() ) { // S1
		add_filter( 'wpseo_json_ld_output', '__return_false', 100 );
	}
}, 20 );

/* M1: guides in Yoast's page sitemap. */
add_filter( 'wpseo_sitemap_page_content', function ( $xml ) {
	if ( ! function_exists( 'ukfd_guides' ) ) {
		return $xml;
	}
	$urls = array( ukfd_guides_url() );
	foreach ( array_keys( (array) ukfd_guides() ) as $slug ) {
		$urls[] = ukfd_guides_url( $slug );
	}
	foreach ( array_unique( $urls ) as $u ) {
		if ( false === strpos( $xml, '<loc>' . esc_url( $u ) . '</loc>' ) ) {
			$xml .= "\t<url>\n\t\t<loc>" . esc_url( $u ) . "</loc>\n\t</url>\n";
		}
	}
	return $xml;
} );

/* M3: noindex pages out of the page sitemap (the noindex itself is Dan's Yoast setting and is not changed). */
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$q = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => 200, 'meta_key' => '_yoast_wpseo_meta-robots-noindex', 'meta_value' => '1' ) );
	return array_values( array_unique( array_map( 'intval', array_merge( (array) $ids, $q ) ) ) );
}, 20 );

/* S2: default share image where Yoast has none. */
add_action( 'wpseo_add_opengraph_images', function ( $images ) {
	if ( is_object( $images ) && method_exists( $images, 'has_images' ) && ! $images->has_images() ) {
		$images->add_image( array( 'url' => UKFD_URI . '/assets/img/social-share-1200x630.jpg', 'width' => 1200, 'height' => 630, 'alt' => 'Everything Carp' ) );
	}
} );

/** S3: shorten "Fishing venues with walk-up day tickets in Norton Disney | Everything Carp" so the place survives the 60 cap. */
function ukfd_s18_short_title( $t ) {
	$max = 60;
	if ( mb_strlen( $t ) <= $max ) {
		return $t;
	}
	$suffix = ' | ' . ukfd_site_name();
	$body   = preg_replace( '/' . preg_quote( $suffix, '/' ) . '$/u', '', $t );
	$short  = preg_replace( '/^Fishing venues with /u', '', $body );
	$short  = preg_replace( '/^Fishing venues (?=in |near )/u', 'Fishing ', $short );
	$short  = mb_strtoupper( mb_substr( $short, 0, 1 ) ) . mb_substr( $short, 1 );
	foreach ( array( $short . $suffix, $body, $short ) as $cand ) {
		if ( mb_strlen( $cand ) <= $max ) {
			return $cand;
		}
	}
	return $t; // the 60 cap in seo-caps.php still applies
}

/*
 * 1.6.67 (5 Nov 2026): Learn, Games, Quizzes and Trip planner are virtual pages, so Yoast's og:url (share link)
 * fell back to /blog/. Point it at the page itself, like guides. Trip planner plans all share /trip-planner/.
 */
add_action( 'wp', function () {
	if ( is_admin() ) {
		return;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! preg_match( '#^/(learn|games|quizzes|trip-planner)(/|$)#', $path, $m ) ) {
		return;
	}
	$self = 'trip-planner' === $m[1] ? home_url( '/trip-planner/' ) : home_url( user_trailingslashit( untrailingslashit( $path ) ) );
	add_filter( 'wpseo_opengraph_url', function () use ( $self ) { return $self; }, 200 );
} );
