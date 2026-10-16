<?php
/** Homepage title, meta description and WebSite + SearchAction JSON-LD. */
defined( 'ABSPATH' ) || exit;

function ukfd_home_description() {
	$d = ukfd_home_data();
	return sprintf( 'Find fishing venues across the UK: %s lakes, rivers, canals and trout fisheries in England, Wales, Scotland and Northern Ireland. See day ticket prices, night fishing rules and contact details where each venue publishes them.', number_format_i18n( $d['total'] ) ); // 1.5.55 (was "across England")
}

/** 1.5.88 DAN-REDESIGN: the homepage is now the magazine front; the venue finder (old homepage) is /venues/. */
function ukfd_front_description() {
	$own = function_exists( 'ukfd_home_opt' ) ? ukfd_home_opt( 'seo_desc' ) : ''; // 1.5.91 Settings > Homepage (no SEO plugin)
	if ( '' !== $own ) {
		return $own;
	}
	// 1.5.90 (REVIEW-1589 MUST-4): lead with what exists today (the venue finder and lodges), not Coming soon sections.
	return sprintf( 'Find carp fishing venues across the UK: %s lakes and fisheries, including %s venues with lodges and cabins. Day ticket prices, night fishing rules and contact details from each venue\'s official website.', number_format_i18n( ukfd_home_data()['total'] ), number_format_i18n( (int) ukfd_home_stay_links()['roof'][1] ) );
}
function ukfd_home_title() {
	$own = function_exists( 'ukfd_home_opt' ) ? ukfd_home_opt( 'seo_title' ) : ''; // 1.5.91
	if ( '' !== $own ) {
		return $own;
	}
	return ukfd_site_name() . ' – covering all aspects of carp fishing';
}
function ukfd_venues_title() {
	return 'Find a carp fishing venue – UK lakes, day tickets and night fishing | ' . ukfd_site_name();
}
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( ukfd_seo_yield() ) { // 1.5.91: an SEO plugin owns the title; never override it
		return $t;
	}
	if ( is_front_page() ) {
		return ukfd_home_title();
	}
	return ukfd_is_venues_page() ? ukfd_venues_title() : $t;
}, 99 );

/*
 * 1.5.45 (REVIEW-1544 NICE-8): a title set through pre_get_document_title skips core's escaping, so venue / listing /
 * location titles printed a raw "&" while club hubs printed "&amp;". Escape every one the same way, once.
 */
add_filter( 'pre_get_document_title', function ( $t ) {
	return '' === (string) $t ? $t : esc_html( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) );
}, PHP_INT_MAX );

add_action( 'wp_head', function () {
	if ( ukfd_seo_yield() ) { // 1.5.91: the SEO plugin prints title, canonical, OG and schema; ours is only a fallback description
		$pid = is_front_page() ? (int) get_option( 'page_on_front' ) : get_queried_object_id();
		if ( ! ukfd_seo_plugin_has_desc( $pid ) ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( is_front_page() ? ukfd_front_description() : ukfd_home_description() ) );
		}
		return;
	}
	if ( ukfd_is_venues_page() ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_home_description() ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( get_permalink( get_queried_object_id() ) ) ); // 1.5.90 (REVIEW-1589 SHOULD-7)
		return;
	}
	if ( ! is_front_page() ) {
		return;
	}
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_front_description() ) );
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( home_url( '/' ) ) ); // 1.5.90 (REVIEW-1589 SHOULD-7)
	$ld = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => ukfd_site_name(),
		'url'             => home_url( '/' ),
		'description'     => ukfd_front_description(), // 1.5.88
		'inLanguage'      => 'en-GB', // 1.5.67
		'email'           => ukfd_site_email(), // 1.6.5 (only printed when no SEO plugin handles schema)
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => add_query_arg( array( 'geodir_search' => '1', 'stype' => 'gd_place' ), ukfd_search_url() ) . '&s={search_term_string}',
			),
			'query-input' => 'required name=search_term_string',
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 5 );

/* BlockStrap prints the (empty) site tagline as a meta description; on the homepage ours replaces it. */
add_action( 'wp', function () {
	if ( ( is_front_page() || ukfd_is_venues_page() ) && ! ukfd_seo_yield() ) {
		remove_action( 'wp_head', 'blockstrap_default_meta_description' );
		remove_action( 'wp_head', 'rel_canonical' ); // ours above (core skips the front page; avoid a double tag on /venues/)
	}
} );

/* Plain pages (e.g. Terms and Conditions): use the page excerpt as the meta description instead of BlockStrap's empty tagline. */
add_action( 'wp', function () {
	if ( is_front_page() || ukfd_is_venues_page() || ! is_page() ) {
		return;
	}
	$desc = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', get_queried_object_id() ) ) );
	if ( '' === $desc ) { // 1.5.90 (REVIEW-1589 SHOULD-11): coded defaults for the fixed pages (an excerpt still wins)
		$defs = array(
			'contact'        => 'Contact Everything Carp: report a change to a venue listing, suggest a venue or ask a question. We reply by email.',
			'disclaimer'     => 'How Everything Carp checks venue information, and why you should confirm prices, rules and licences with the venue and the right UK authority before you fish.',
			'about'          => 'About Everything Carp: an independent directory of UK carp fishing venues, built only from facts published by each venue or its official source.',
			'privacy-policy' => 'What personal data Everything Carp collects, why, how long we keep it and your rights under UK GDPR.',
		);
		$desc = $defs[ get_post_field( 'post_name', get_queried_object_id() ) ] ?? '';
	}
	if ( '' === $desc || ( ukfd_seo_plugin_active() && ukfd_seo_plugin_has_desc( get_queried_object_id() ) ) ) { // 1.5.91
		return;
	}
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () use ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	}, 5 );
} );

/** 1.5.91: does the SEO plugin hold its own meta description for this post? */
function ukfd_seo_plugin_has_desc( $id ) {
	foreach ( array( '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ) as $k ) {
		if ( '' !== trim( (string) get_post_meta( $id, $k, true ) ) ) {
			return true;
		}
	}
	return false;
}
