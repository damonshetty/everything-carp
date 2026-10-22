<?php
/**
 * 1.6.22 EDITOR-TITLE (Damon 22 Oct 2026). In the venue editor, a read-only box under the title shows the page title
 * the venue page really sends to Google. Our theme builds venue titles in code ("Name, Town: carp fishing & prices"),
 * so Yoast's own SEO title box and snippet preview still show Yoast's default template; that is expected.
 * If a Yoast SEO title has been typed for the venue, the page uses it, and the box says so. Nothing is saved or changed.
 */
defined( 'ABSPATH' ) || exit;

/** [ title the page sends, 'yoast' | 'theme' ] for a venue. */
function ukfd_et_live_title( $id ) {
	$typed = trim( (string) get_post_meta( $id, '_yoast_wpseo_title', true ) );
	if ( '' !== $typed ) {
		$t = function_exists( 'wpseo_replace_vars' ) ? wpseo_replace_vars( $typed, get_post( $id ) ) : $typed;
		return array( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ), 'yoast' );
	}
	$r = function_exists( 'ukfd_venue_row' ) ? ukfd_venue_row( $id ) : null;
	$t = $r ? ukfd_venue_title_for( $r ) : get_the_title( $id );
	return array( function_exists( 'ukfd_cap_title' ) ? ukfd_cap_title( $t ) : $t, 'theme' );
}

add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'gd_place' !== $post->post_type || 'auto-draft' === $post->post_status ) {
		return;
	}
	list( $t, $src ) = ukfd_et_live_title( $post->ID );
	$len = mb_strlen( $t );
	$r   = function_exists( 'ukfd_venue_row' ) ? ukfd_venue_row( $post->ID ) : null;
	$soc = '';
	if ( $r && function_exists( 'ukfd_venue_titles_for' ) ) {
		$soc = trim( (string) get_post_meta( $post->ID, '_yoast_wpseo_opengraph-title', true ) );
		$soc = '' !== $soc ? $soc : ( 'yoast' === $src ? $t : ukfd_venue_titles_for( $r )['social'] );
	}
	echo '<div class="notice notice-info inline" id="ukfd-live-title" style="margin:12px 0 4px;padding:8px 12px">';
	echo '<p style="margin:0 0 4px"><strong>Page title Google sees:</strong> <span style="font-size:15px">' . esc_html( $t ) . '</span> <span style="color:#646970">(' . (int) $len . ' of 60 characters)</span></p>';
	if ( '' !== $soc ) {
		echo '<p style="margin:0 0 4px"><strong>Title when shared (Facebook, WhatsApp, X):</strong> ' . esc_html( html_entity_decode( $soc, ENT_QUOTES, 'UTF-8' ) ) . '</p>';
	}
	echo '<p style="margin:0;color:#646970">' . esc_html( 'yoast' === $src
		? 'This is the SEO title typed in the Yoast box below, so the page uses it. Clear that box to go back to the automatic title.'
		: 'Set automatically by the theme from the venue name, town and status, and updated when those change. The Yoast box below shows Yoast\'s default template instead; that is expected. Type an SEO title there only if you want to replace this one.' );
	echo '</p></div>';
} );
