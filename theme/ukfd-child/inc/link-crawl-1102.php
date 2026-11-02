<?php
/**
 * 1.6.61 LINK-CRAWL (Marketing Research brief item 4b, TEST COPY build 2 Nov 2026). REPORT ONLY: never edits anything.
 * Weekly (wp-cron) + WP-CLI: wp ukfd link-crawl [--pages=N] [--start=url,url] [--ids=1,2] [--no-internal] [--no-outbound]
 * - Internal: every page in the sitemap is fetched (bot user agent, so visitor stats ignore it); every same-site link
 *   on it is checked once without following redirects -> 404s and redirects, with the page the link is on.
 * - Outbound: each published venue's website, booking link and first source URL (the same checker as the 1 Nov
 *   link-check-20261101.csv and the freshness report) -> ok / redirect / redirect_same / dead_4xx / server_5xx / error.
 * CSV: wp-content/ukfd-reports/link-crawl-YYYYMMDD-HHMMSS.csv (columns: kind, status, http_code, url, final_url, found_on).
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_LC_UA', 'Mozilla/5.0 (compatible; ukfd-linkcrawl-bot/1.0)' );

function ukfd_lc_status( $code, $u, $final ) {
	if ( 0 === $code ) { return 'error'; }
	if ( ukfd_frr_handcheck( $code ) ) { return 'check_by_hand'; } // r3: likely bot block, not counted as broken
	if ( $code >= 500 ) { return 'server_5xx'; }
	if ( $code >= 400 ) { return 'dead_4xx'; }
	if ( $final && untrailingslashit( $final ) !== untrailingslashit( $u ) ) {
		$a = wp_parse_url( $u );
		$b = wp_parse_url( $final );
		$h = function ( $x ) { return preg_replace( '/^www\./', '', strtolower( (string) ( $x['host'] ?? '' ) ) ); };
		return $h( $a ) === $h( $b ) ? 'redirect_same' : 'redirect';
	}
	return 'ok';
}

function ukfd_lc_fetch_local( $urls, $cc = 8 ) {
	$cls = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : 'Requests';
	$out = array();
	foreach ( array_chunk( array_values( $urls ), $cc ) as $ch ) {
		$req = array();
		foreach ( $ch as $u ) {
			$req[ $u ] = array( 'url' => $u, 'type' => 'GET', 'headers' => array( 'User-Agent' => UKFD_LC_UA ) );
		}
		foreach ( $cls::request_multiple( $req, array( 'timeout' => 60, 'follow_redirects' => false ) ) as $u => $r ) {
			$out[ $u ] = is_object( $r ) && isset( $r->status_code ) ? array( (int) $r->status_code, (string) $r->body, (string) ( $r->headers['location'] ?? '' ) ) : array( 0, '', '' );
		}
	}
	return $out;
}

function ukfd_lc_sitemap_urls() {
	$idx = ukfd_lc_fetch_local( array( home_url( '/sitemap_index.xml' ) ) );
	preg_match_all( '#<loc>([^<]+)</loc>#', (string) current( $idx )[1], $m );
	$out = array();
	foreach ( ukfd_lc_fetch_local( $m[1] ) as $r ) {
		preg_match_all( '#<url>\s*<loc>([^<]+)</loc>#', $r[1], $mm );
		foreach ( $mm[1] as $u ) {
			$out[] = html_entity_decode( $u );
		}
	}
	return array_values( array_unique( $out ) );
}

function ukfd_lc_run( $o = array() ) {
	$o    = wp_parse_args( $o, array( 'pages' => 0, 'start' => array(), 'ids' => array(), 'internal' => true, 'outbound' => true ) );
	$rows = array();
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $o['internal'] ) {
		$pages = $o['start'] ? $o['start'] : ukfd_lc_sitemap_urls();
		if ( $o['pages'] > 0 ) {
			$pages = array_slice( $pages, 0, (int) $o['pages'] );
		}
		$links = array(); // target => first page it was found on
		foreach ( ukfd_lc_fetch_local( $pages ) as $pu => $r ) {
			if ( 200 !== $r[0] ) {
				$rows[] = array( 'internal page', ukfd_lc_status( $r[0], $pu, $r[2] ), $r[0], $pu, $r[2], 'sitemap' );
				continue;
			}
			preg_match_all( '#<a\s[^>]*href=["\']([^"\'\#]+)#i', $r[1], $m );
			foreach ( $m[1] as $h ) {
				$h = html_entity_decode( trim( $h ) );
				if ( 0 === strpos( $h, '/' ) && 0 !== strpos( $h, '//' ) ) {
					$h = home_url( $h );
				}
				if ( wp_parse_url( $h, PHP_URL_HOST ) !== $home || preg_match( '#/wp-(?:admin|login|json)|\?(?:.*&)?(?:action|_wpnonce|replytocom)=|/feed/?$#', $h ) ) {
					continue;
				}
				if ( ! isset( $links[ $h ] ) ) {
					$links[ $h ] = $pu;
				}
			}
		}
		foreach ( ukfd_lc_fetch_local( array_keys( $links ) ) as $u => $r ) {
			$fin = $r[2] ? ( 0 === strpos( $r[2], '/' ) ? home_url( $r[2] ) : $r[2] ) : '';
			$st  = ukfd_lc_status( $r[0], $u, $fin );
			if ( 'ok' !== $st && ! ( $r[0] >= 300 && $r[0] < 400 && untrailingslashit( $fin ) === untrailingslashit( $u ) ) ) {
				$rows[] = array( 'internal link', $st, $r[0], $u, $fin, $links[ $u ] );
			}
		}
	}
	if ( $o['outbound'] ) {
		global $wpdb;
		$sql = 'SELECT d.post_id, d.website, d.booking_url, d.source_urls FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'";
		if ( $o['ids'] ) {
			$sql .= ' AND d.post_id IN (' . implode( ',', array_map( 'intval', $o['ids'] ) ) . ')';
		}
		$on = array();
		foreach ( (array) $wpdb->get_results( $sql, ARRAY_A ) as $v ) { // phpcs:ignore
			$src = rtrim( trim( (string) strtok( (string) $v['source_urls'], " \n,|;" ) ), '.;,' );
			foreach ( array( $v['website'], $v['booking_url'], $src ) as $u ) {
				$u = trim( (string) $u );
				if ( '' !== $u && ! isset( $on[ $u ] ) ) {
					$on[ $u ] = get_permalink( (int) $v['post_id'] );
				}
			}
		}
		$bad = array();
		foreach ( $on as $u => $pl ) {
			if ( ! ukfd_url_ok( $u ) ) {
				$rows[] = array( 'outbound', 'error', 0, $u, '', $pl );
				$bad[ $u ] = 1;
			}
		}
		$res = ukfd_frr_check_urls( array_keys( array_diff_key( $on, $bad ) ) );
		foreach ( $res as $u => $r ) {
			$st = ukfd_lc_status( $r[0], $u, $r[2] ?? '' );
			if ( 'ok' !== $st ) {
				$rows[] = array( 'outbound', $st, $r[0] ?: $r[1], $u, $r[2] ?? '', $on[ $u ] ?? '' );
			}
		}
	}
	$path = ukfd_frr_dir() . '/link-crawl-' . wp_date( 'Ymd-His' ) . '.csv';
	$fh   = fopen( $path, 'w' ); // phpcs:ignore
	fputcsv( $fh, array( 'kind', 'status', 'http_code', 'url', 'final_url', 'found_on' ) );
	foreach ( $rows as $r ) {
		fputcsv( $fh, $r );
	}
	fclose( $fh ); // phpcs:ignore
	update_option( 'ukfd_lc_last', array( 'path' => basename( $path ), 'rows' => count( $rows ), 'at' => time() ), false );
	return array( $path, $rows );
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ukfd_lc_weekly' ) ) {
		wp_schedule_event( strtotime( 'next sunday 04:00' ), 'weekly', 'ukfd_lc_weekly' );
	}
} );
add_action( 'ukfd_lc_weekly', function () {
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 0 ); } // phpcs:ignore
	ukfd_lc_run();
} );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ukfd link-crawl', function ( $args, $a ) {
		list( $p, $rows ) = ukfd_lc_run( array(
			'pages'    => (int) ( $a['pages'] ?? 0 ),
			'start'    => ! empty( $a['start'] ) ? array_map( 'trim', explode( ',', $a['start'] ) ) : array(),
			'ids'      => ! empty( $a['ids'] ) ? array_map( 'intval', explode( ',', $a['ids'] ) ) : array(),
			'internal' => (bool) \WP_CLI\Utils\get_flag_value( $a, 'internal', true ),
			'outbound' => (bool) \WP_CLI\Utils\get_flag_value( $a, 'outbound', true ),
		) );
		$c = array_count_values( array_map( function ( $r ) { return $r[0] . ':' . $r[1]; }, $rows ) );
		foreach ( $c as $k => $n ) { WP_CLI::log( "$k $n" ); }
		WP_CLI::success( count( $rows ) . ' issues. ' . $p );
	} );
}
