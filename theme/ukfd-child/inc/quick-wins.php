<?php
/**
 * Quick wins (fix/quick-wins): one title separator site-wide.
 * Yoast's %%sep%% is output as "|" so core pages read "Contact us | Everything Carp" like venue pages.
 * Output-only filter: Dan's Yoast settings are not changed.
 */
defined( 'ABSPATH' ) || exit;
add_filter( 'wpseo_replacements', function ( $r ) {
	if ( isset( $r['%%sep%%'] ) ) {
		$r['%%sep%%'] = '|';
	}
	return $r;
} );
add_filter( 'document_title_separator', function () { return '|'; } );
