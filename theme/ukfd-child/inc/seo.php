<?php
/** Homepage title, meta description and WebSite + SearchAction JSON-LD. */
defined( 'ABSPATH' ) || exit;

function ukfd_home_description() {
	$d = ukfd_home_data();
	return sprintf( 'Find fishing venues across the UK: %s lakes, rivers, canals and trout fisheries in England, Wales, Scotland and Northern Ireland. See day ticket prices, night fishing rules and contact details where each venue publishes them.', number_format_i18n( $d['total'] ) ); // 1.5.55 (was "across England")
}

/** 1.5.88 DAN-REDESIGN: the homepage is now the magazine front; the venue finder (old homepage) is /venues/. */
function ukfd_front_description() {
	return 'Everything Carp covers all aspects of carp fishing: the latest news, catch reports, rigs and methods, product and bait reviews, specimen hunting, help for beginners and a finder for UK carp venues.';
}
function ukfd_home_title() {
	return ukfd_site_name() . ' – covering all aspects of carp fishing';
}
function ukfd_venues_title() {
	return 'Find a carp fishing venue – UK lakes, day tickets and night fishing | ' . ukfd_site_name();
}
add_filter( 'pre_get_document_title', function ( $t ) {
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
	if ( ukfd_is_venues_page() ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_home_description() ) );
		return;
	}
	if ( ! is_front_page() ) {
		return;
	}
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_front_description() ) );
	$ld = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => ukfd_site_name(),
		'url'             => home_url( '/' ),
		'description'     => ukfd_front_description(), // 1.5.88
		'inLanguage'      => 'en-GB', // 1.5.67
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
	if ( is_front_page() || ukfd_is_venues_page() ) {
		remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	}
} );

/* Plain pages (e.g. Terms and Conditions): use the page excerpt as the meta description instead of BlockStrap's empty tagline. */
add_action( 'wp', function () {
	if ( is_front_page() || ukfd_is_venues_page() || ! is_page() ) {
		return;
	}
	$desc = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', get_queried_object_id() ) ) );
	if ( '' === $desc ) {
		return;
	}
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () use ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	}, 5 );
} );
