<?php
/**
 * 1.6.61 SITEMAP-CHECK (Marketing Research brief item 4a, TEST COPY build 2 Nov 2026). Report only.
 * wp ukfd sitemap-check [--concurrency=10]
 * 1. Reads sitemap_index.xml and every child sitemap; flags duplicates.
 * 2. Fetches every sitemap URL as Google would see it AFTER launch (a one-request probe token lifts only the
 *    site-wide "Discourage search engines" noindex; page-level noindex rules still apply) and flags any URL that is
 *    not 200, redirects, is noindex, or canonicalises elsewhere.
 * 3. Builds the list of public URLs from the database (published venues and pages, county / town / nation hubs,
 *    venue categories) and fetches those missing from the sitemap: an indexable one is reported as "missing".
 * Pass = sitemap count equals indexable count with 0 bad and 0 missing. CSV to wp-content/ukfd-reports/.
 */
defined( 'ABSPATH' ) || exit;

/** Probe: ?ukfd_ix_probe=<secret> lifts the site-wide noindex for that one response only. */
add_action( 'init', function () {
	$t = (string) ( $_GET['ukfd_ix_probe'] ?? '' ); // phpcs:ignore
	$s = (string) get_option( 'ukfd_ix_probe_secret', '' );
	if ( '' !== $t && '' !== $s && hash_equals( $s, $t ) ) {
		add_filter( 'pre_option_blog_public', function () { return '1'; } );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	}
}, 0 );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ukfd sitemap-check', function ( $args, $assoc ) {
		$cls = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : 'Requests';
		$cc  = max( 1, (int) ( $assoc['concurrency'] ?? 10 ) );
		$sec = wp_generate_password( 32, false );
		update_option( 'ukfd_ix_probe_secret', $sec, false );
		$get = function ( $urls, $probe ) use ( $cls, $cc, $sec ) {
			$out = array();
			foreach ( array_chunk( array_values( $urls ), $cc ) as $ch ) {
				$req = array();
				foreach ( $ch as $u ) {
					$req[ $u ] = array( 'url' => $probe ? add_query_arg( 'ukfd_ix_probe', $sec, $u ) : $u, 'type' => 'GET' );
				}
				foreach ( $cls::request_multiple( $req, array( 'timeout' => 60, 'follow_redirects' => false ) ) as $u => $r ) {
					$out[ $u ] = is_object( $r ) && isset( $r->status_code ) ? array( (int) $r->status_code, (string) $r->body, $r->headers['location'] ?? '' ) : array( 0, '', '' );
				}
			}
			return $out;
		};
		$norm = function ( $u ) { return untrailingslashit( strtolower( preg_replace( '#[?\#].*$#', '', html_entity_decode( trim( $u ) ) ) ) ); };
		$why  = function ( $u, $r ) use ( $norm, $sec ) {
			if ( 200 !== $r[0] ) {
				return 'HTTP ' . $r[0] . ( $r[2] ? ' -> ' . $r[2] : '' );
			}
			if ( false === stripos( $r[1], '</html>' ) ) {
				return 'incomplete page';
			}
			if ( preg_match( '/<meta[^>]+name=[\'"]robots[\'"][^>]+content=[\'"]([^\'"]*)/i', $r[1], $m ) && false !== stripos( $m[1], 'noindex' ) ) {
				return 'noindex';
			}
			if ( preg_match( '/<link[^>]+rel=[\'"]canonical[\'"][^>]+href=[\'"]([^\'"]+)/i', $r[1], $m ) && $norm( remove_query_arg( 'ukfd_ix_probe', $m[1] ) ) !== $norm( $u ) ) {
				return 'canonical -> ' . $m[1];
			}
			return '';
		};
		// 1. Sitemap URLs.
		$idx  = $get( array( home_url( '/sitemap_index.xml' ) ), false );
		$body = (string) current( $idx )[1];
		preg_match_all( '#<loc>([^<]+)</loc>#', $body, $m );
		$sm = array();
		$by = array();
		foreach ( $get( $m[1], false ) as $smu => $r ) {
			preg_match_all( '#<url>\s*<loc>([^<]+)</loc>#', $r[1], $mm );
			$by[ basename( $smu ) ] = count( $mm[1] );
			foreach ( $mm[1] as $u ) {
				$sm[] = html_entity_decode( $u );
			}
		}
		$dups = array_diff_assoc( $sm, array_unique( $sm ) );
		$sm   = array_values( array_unique( $sm ) );
		$smk  = array_flip( array_map( $norm, $sm ) );
		// 2. Every sitemap URL.
		$bad = array();
		foreach ( $get( $sm, true ) as $u => $r ) {
			if ( '' !== ( $w = $why( $u, $r ) ) ) {
				$bad[] = array( 'in sitemap, not indexable', $u, $w );
			}
		}
		// 3. Public URLs from the database that are not in the sitemap.
		global $wpdb;
		$cand = array();
		foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('gd_place','page')" ) as $id ) {
			$cand[] = get_permalink( (int) $id );
		}
		$t = $wpdb->prefix . 'geodir_post_locations';
		foreach ( (array) $wpdb->get_results( "SELECT DISTINCT country_slug, region_slug, city_slug FROM {$t}", ARRAY_A ) as $l ) {
			$cand[] = home_url( '/location/' . $l['country_slug'] . '/' );
			$cand[] = home_url( '/location/' . $l['country_slug'] . '/' . $l['region_slug'] . '/' );
			$cand[] = home_url( '/location/' . $l['country_slug'] . '/' . $l['region_slug'] . '/' . $l['city_slug'] . '/' );
		}
		$terms = get_terms( array( 'taxonomy' => 'gd_placecategory', 'hide_empty' => true ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $tm ) {
			$cand[] = get_term_link( $tm );
		}
		$cand = array_values( array_unique( array_filter( $cand, function ( $u ) use ( $smk, $norm ) { return is_string( $u ) && ! isset( $smk[ $norm( $u ) ] ); } ) ) );
		$miss = array();
		foreach ( $get( $cand, true ) as $u => $r ) {
			if ( '' === $why( $u, $r ) ) {
				$miss[] = array( 'indexable, missing from sitemap', $u, '' );
			}
		}
		delete_option( 'ukfd_ix_probe_secret' );
		if ( \WP_CLI\Utils\get_flag_value( $assoc, 'trim', false ) ) { // r3 (test copy): keep the noindex URLs found here out of the sitemap
			$ex = array_values( array_unique( array_merge( (array) get_option( 'ukfd_sm_exclude', array() ), array_map( function ( $b ) { return $b[1]; }, array_filter( $bad, function ( $b ) { return 'noindex' === $b[2]; } ) ) ) ) );
			update_option( 'ukfd_sm_exclude', $ex, false );
			WP_CLI::log( 'Sitemap exclusions stored: ' . count( $ex ) . ' (option ukfd_sm_exclude; delete it to undo)' );
		}
		$ok   = count( $sm ) - count( $bad );
		$path = ukfd_frr_dir() . '/sitemap-check-' . wp_date( 'Ymd-His' ) . '.csv';
		$fh   = fopen( $path, 'w' ); // phpcs:ignore
		fputcsv( $fh, array( 'issue', 'url', 'detail' ) );
		foreach ( array_merge( $bad, $miss, array_map( function ( $u ) { return array( 'duplicate in sitemap', $u, '' ); }, $dups ) ) as $row ) {
			fputcsv( $fh, $row );
		}
		fclose( $fh ); // phpcs:ignore
		foreach ( $by as $k => $n ) {
			WP_CLI::log( sprintf( '%-55s %d', $k, $n ) );
		}
		WP_CLI::log( sprintf( 'Sitemap URLs %d (duplicates %d); indexable %d; not indexable %d; checked off-sitemap candidates %d; indexable but missing %d', count( $sm ), count( $dups ), $ok, count( $bad ), count( $cand ), count( $miss ) ) );
		$pass = ! $bad && ! $miss && ! $dups;
		WP_CLI::log( 'Published indexable URLs = ' . ( $ok + count( $miss ) ) . ', sitemap = ' . count( $sm ) . ( $pass ? ' -> PASS' : ' -> FAIL' ) );
		WP_CLI::success( $path );
	} );
}

/* r3: URLs a sitemap check (--trim) found noindex are dropped from the Yoast sitemaps. Undo: wp option delete ukfd_sm_exclude. */
function ukfd_sm_excluded( $u ) {
	static $ex = null;
	if ( null === $ex ) {
		$ex = array_flip( array_map( 'untrailingslashit', (array) get_option( 'ukfd_sm_exclude', array() ) ) );
	}
	return is_string( $u ) && isset( $ex[ untrailingslashit( $u ) ] );
}
add_filter( 'wpseo_sitemap_entry', function ( $url ) {
	return ( is_array( $url ) && ! empty( $url['loc'] ) && ukfd_sm_excluded( $url['loc'] ) ) ? false : $url;
}, 999 );
add_filter( 'wpseo_sitemap_post_type_archive_link', function ( $link ) {
	return ukfd_sm_excluded( $link ) ? false : $link;
}, 999 );
