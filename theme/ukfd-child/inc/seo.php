<?php
/** Homepage title, meta description and WebSite + SearchAction JSON-LD. */
defined( 'ABSPATH' ) || exit;

function ukfd_home_description() {
	$d = ukfd_home_data();
	return sprintf( 'Find fishing venues across the UK: %s lakes, rivers, canals and trout fisheries in England, Wales, Scotland and Northern Ireland. See day ticket prices, night fishing rules and contact details where each venue publishes them.', number_format_i18n( $d['total'] ) ); // 1.5.55 (was "across England")
}

add_filter( 'pre_get_document_title', function ( $t ) {
	return is_front_page() ? ukfd_site_name() . ' – find fishing venues, lakes and day tickets' : $t;
}, 99 );

/*
 * 1.5.45 (REVIEW-1544 NICE-8): a title set through pre_get_document_title skips core's escaping, so venue / listing /
 * location titles printed a raw "&" while club hubs printed "&amp;". Escape every one the same way, once.
 */
add_filter( 'pre_get_document_title', function ( $t ) {
	return '' === (string) $t ? $t : esc_html( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) );
}, PHP_INT_MAX );

add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_home_description() ) );
	$ld = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => ukfd_site_name(),
		'url'             => home_url( '/' ),
		'description'     => ukfd_home_description(), // 1.5.55: says UK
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
	if ( is_front_page() ) {
		remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	}
} );

/* Plain pages (e.g. Terms and Conditions): use the page excerpt as the meta description instead of BlockStrap's empty tagline. */
add_action( 'wp', function () {
	if ( is_front_page() || ! is_page() ) {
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
