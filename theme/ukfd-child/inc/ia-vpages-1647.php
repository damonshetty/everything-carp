<?php
/**
 * 1.6.47 IA: theme-made pages (/guides/..., /quizzes/..., /club/...) are rendered from template_redirect with no post,
 * so WordPress leaves the main query as the posts index and Independent Analytics (free 2.15.5) files every view under
 * its "home" resource, i.e. the Blog page (page_for_posts). IA has no hook for custom virtual pages, so each such URL
 * gets one hidden record (post type ukfd_vpage: not public, no UI, not in search/sitemaps) and, only while IA builds
 * its tracking payload in wp_footer, the query briefly points at that record (singular). IA then lists the page under
 * its own title and real URL. Nothing else (Yoast, canonical, title, body) changes; the query is restored straight after.
 * 1.6.51: /learn/, /learn/{level}/ and /learn/{level}/{lesson}/ added (they were showing as Blog in IA).
 * One small row is created the first time a given URL is viewed (status 200 only).
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'ukfd_vpage', array(
		'label'               => 'Site page',
		'labels'              => array( 'name' => 'Site pages', 'singular_name' => 'Site page' ),
		'public'              => false,
		'publicly_queryable'  => false,
		'show_ui'             => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'query_var'           => false,
		'supports'            => array( 'title' ),
	) );
} );

/** IA reads the URL with get_permalink(): give the record its real path. */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'ukfd_vpage' === $post->post_type ) {
		$p = (string) get_post_meta( $post->ID, '_ukfd_path', true );
		if ( '' !== $p ) {
			return home_url( $p );
		}
	}
	return $link;
}, 10, 2 );

function ukfd_vp_current_path() {
	foreach ( array( 'ukfd_guide', 'ukfd_quiz', 'ukfd_club', 'ukfd_game', 'ukfd_learn' ) as $qv ) {
		if ( '' !== (string) get_query_var( $qv ) ) {
			if ( is_404() || 200 !== http_response_code() ) {
				return '';
			}
			$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore
			$path = '/' . trim( strtolower( $path ), '/' ) . '/';
			return preg_match( '#^/(?:(?:guides|quizzes|club|games)(?:/[a-z0-9-]+)?|learn(?:/[a-z]+(?:/[a-z0-9-]+)?)?)/$#', $path ) ? $path : '';
		}
	}
	return '';
}

function ukfd_vp_post_for( $path, $title ) {
	$cache = get_option( 'ukfd_vpages', array() );
	$id    = isset( $cache[ $path ] ) ? (int) $cache[ $path ] : 0;
	$post  = $id ? get_post( $id ) : null;
	if ( ! $post || 'ukfd_vpage' !== $post->post_type ) {
		$id = wp_insert_post( array(
			'post_type'   => 'ukfd_vpage',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => sanitize_title( trim( $path, '/' ) ),
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return null;
		}
		update_post_meta( $id, '_ukfd_path', $path );
		$cache[ $path ] = $id;
		update_option( 'ukfd_vpages', $cache, false );
		$post = get_post( $id );
	} elseif ( '' !== $title && $post->post_title !== $title ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => $title ) );
		$post = get_post( $id );
	}
	return $post;
}

$GLOBALS['ukfd_vp_saved'] = null;
add_action( 'wp_footer', function () {
	$path = ukfd_vp_current_path();
	if ( '' === $path ) {
		return;
	}
	$title = wp_get_document_title();
	$title = trim( preg_replace( '/\s*[|\-–]\s*' . preg_quote( get_bloginfo( 'name' ), '/' ) . '\s*$/u', '', html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) );
	$post  = ukfd_vp_post_for( $path, $title );
	if ( ! $post ) {
		return;
	}
	global $wp_query;
	$GLOBALS['ukfd_vp_saved'] = array( clone $wp_query, isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null );
	$wp_query->is_home           = false;
	$wp_query->is_singular       = true;
	$wp_query->is_single         = true;
	$wp_query->queried_object    = $post;
	$wp_query->queried_object_id = $post->ID;
	$GLOBALS['post']             = $post; // phpcs:ignore
}, 1 );
add_action( 'wp_footer', function () {
	if ( is_array( $GLOBALS['ukfd_vp_saved'] ) ) {
		$GLOBALS['wp_query'] = $GLOBALS['ukfd_vp_saved'][0]; // phpcs:ignore
		$GLOBALS['post']     = $GLOBALS['ukfd_vp_saved'][1]; // phpcs:ignore
		$GLOBALS['ukfd_vp_saved'] = null;
	}
}, 11 );
