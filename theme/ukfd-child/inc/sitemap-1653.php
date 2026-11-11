<?php
/**
 * 1.6.53 (Damon 30 Oct 2026): theme-built pages in their own Yoast sitemap, /ukfd-pages-sitemap.xml, listed in
 * sitemap_index.xml. Indexable pages only: /learn/ hub, levels and written lessons (outlines are noindex), /games/ hub
 * and live games. Not /trip-planner/ (noindex) and not empty section pages (catch-reports etc., excluded in 1.6.31).
 * Guides, the lodges guide and quizzes are already in page-sitemap.xml. lastmod = when the page's source files last changed.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_sm53_mtime( $files ) {
	$t = 0;
	foreach ( (array) $files as $f ) {
		$p = UKFD_DIR . '/' . $f;
		if ( is_readable( $p ) ) { $t = max( $t, (int) filemtime( $p ) ); }
	}
	return $t ? $t : time();
}

/** [ [ url, unix lastmod ], ... ] */
function ukfd_sm53_urls() {
	$o = array();
	if ( function_exists( 'ukfd_learn_levels' ) && function_exists( 'ukfd_learn_url' ) ) {
		$lm = ukfd_sm53_mtime( array( 'inc/learn-1650.php', 'inc/learn-data-1650.php', 'inc/learn-lessons-1651.php' ) );
		$o[] = array( ukfd_learn_url(), $lm );
		foreach ( ukfd_learn_levels() as $lk => $l ) {
			$o[] = array( ukfd_learn_url( $lk ), $lm );
			foreach ( $l['lessons'] as $s => $x ) {
				if ( ! empty( $x['built'] ) ) { $o[] = array( ukfd_learn_url( $lk, $s ), $lm ); }
			}
		}
	}
	if ( function_exists( 'ukfd_games_list' ) ) {
		$lm  = ukfd_sm53_mtime( array( 'inc/games-1648.php' ) );
		$js  = array( 'weigh-in' => array( 'assets/js/weighin.js' ), 'guess-the-species' => array( 'assets/js/gts.js' ) );
		$o[] = array( home_url( '/games/' ), $lm );
		foreach ( ukfd_games_list() as $s => $g ) {
			if ( ! empty( $g['live'] ) ) {
				$o[] = array( home_url( '/games/' . $s . '/' ), max( $lm, ukfd_sm53_mtime( $js[ $s ] ?? array() ) ) );
			}
		}
	}
	// 1.6.67: club hubs (/club/{slug}/), same list the router serves.
	if ( function_exists( 'ukfd_club_hub_index' ) ) {
		$lm = ukfd_sm53_mtime( array( 'inc/clubs.php' ) );
		foreach ( array_keys( ukfd_club_hub_index() ) as $cs ) {
			$o[] = array( home_url( user_trailingslashit( 'club/' . $cs ) ), $lm );
		}
	}
	// 1.6.69.5 (Damon t2814): /places/ and the 6 top-level category archives (indexable, self-canonical; robots untouched).
	if ( function_exists( 'ukfd_il_on' ) && ukfd_il_on() && function_exists( 'ukfd_il_places_urls' ) ) {
		foreach ( ukfd_il_places_urls() as $u ) {
			if ( $u[1] ) { $o[] = $u; }
		}
	}
	return $o;
}

add_action( 'init', function () {
	global $wpseo_sitemaps;
	if ( ! is_object( $wpseo_sitemaps ) || ! method_exists( $wpseo_sitemaps, 'register_sitemap' ) ) { return; }
	$wpseo_sitemaps->register_sitemap( 'ukfd-pages', function () {
		global $wpseo_sitemaps;
		$x = '<urlset xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( ukfd_sm53_urls() as $u ) {
			$x .= "\t<url>\n\t\t<loc>" . esc_url( $u[0] ) . "</loc>\n\t\t<lastmod>" . gmdate( 'c', $u[1] ) . "</lastmod>\n\t</url>\n";
		}
		$x .= '</urlset>';
		$wpseo_sitemaps->set_sitemap( $x );
	} );
}, 20 );

add_filter( 'wpseo_sitemap_index', function ( $xml ) {
	$lm = 0;
	foreach ( ukfd_sm53_urls() as $u ) { $lm = max( $lm, $u[1] ); }
	return $xml . "<sitemap>\n<loc>" . esc_url( home_url( '/ukfd-pages-sitemap.xml' ) ) . "</loc>\n<lastmod>" . gmdate( 'c', $lm ? $lm : time() ) . "</lastmod>\n</sitemap>\n";
}, 100 );
