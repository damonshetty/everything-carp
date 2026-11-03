<?php
/**
 * 1.6.61 FRESH-REPORT (Marketing Research brief item 2, TEST COPY build 2 Nov 2026). REPORT ONLY: never edits a listing.
 * Nightly (wp-cron) it writes wp-content/ukfd-reports/freshness-YYYYMMDD.csv listing every published venue whose
 * "last checked" date is older than the threshold (or missing), or whose website / first source URL fails
 * (HTTP 4xx/5xx, no answer, or not a valid URL).
 * Threshold: Settings > Everything Carp > "Freshness report: days" (default 180, a placeholder for Damon to set).
 * WP-CLI: wp ukfd freshness-report [--ids=1,2,3] [--no-urls]
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_FR_DAYS_OPTION', 'ukfd_fresh_days' );

function ukfd_frr_days() {
	$d = (int) get_option( UKFD_FR_DAYS_OPTION, 180 );
	return $d > 0 ? $d : 180;
}
function ukfd_frr_dir() {
	$d = WP_CONTENT_DIR . '/ukfd-reports';
	if ( ! is_dir( $d ) ) {
		wp_mkdir_p( $d );
		@file_put_contents( $d . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
		@file_put_contents( $d . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	return $d;
}

/** Check a batch of URLs in parallel (HEAD, then GET when HEAD is refused). Returns url => array( code, error ). */
/** r3: answers that usually mean the site blocks automated checks (Cloudflare 52x, 403, 429, 999), not a dead page: check by hand. */
function ukfd_frr_handcheck( $code ) {
	$code = (int) $code;
	return in_array( $code, array( 403, 429, 999 ), true ) || ( $code >= 520 && $code <= 530 );
}
function ukfd_frr_check_urls( $urls ) {
	$out  = array();
	$urls = array_values( array_unique( array_filter( $urls ) ) );
	$cls  = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : 'Requests';
	$opt  = array( 'timeout' => 12, 'connect_timeout' => 8, 'follow_redirects' => true, 'redirects' => 5, 'verify' => false );
	$hdr  = array( 'User-Agent' => 'Mozilla/5.0 (compatible; EverythingCarpLinkCheck/1.0; +https://everythingcarp.co.uk/)' );
	foreach ( array_chunk( $urls, 20 ) as $chunk ) {
		foreach ( array( 'HEAD', 'GET' ) as $method ) {
			$reqs = array();
			foreach ( $chunk as $u ) {
				if ( 'GET' === $method && isset( $out[ $u ] ) && $out[ $u ][0] > 0 && $out[ $u ][0] < 400 ) {
					continue; // HEAD was fine
				}
				$reqs[ $u ] = array( 'url' => $u, 'type' => $method, 'headers' => $hdr );
			}
			if ( ! $reqs ) {
				continue;
			}
			$res = $cls::request_multiple( $reqs, $opt );
			foreach ( $res as $u => $r ) {
				if ( is_object( $r ) && isset( $r->status_code ) ) {
					$out[ $u ] = array( (int) $r->status_code, '', (string) ( $r->url ?? $u ) ); // [2] final URL after redirects
				} else {
					$out[ $u ] = array( 0, is_object( $r ) && method_exists( $r, 'getMessage' ) ? substr( $r->getMessage(), 0, 120 ) : 'no answer', '' );
				}
			}
		}
	}
	return $out;
}

/** Build the report. Read-only on the database. Returns array( path, rows ). */
function ukfd_frr_run( $only_ids = array(), $urls = true ) {
	global $wpdb;
	$t   = ukfd_table();
	$sql = "SELECT d.post_id, p.post_title, d.website, d.source_urls FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'";
	if ( $only_ids ) {
		$sql .= ' AND d.post_id IN (' . implode( ',', array_map( 'intval', $only_ids ) ) . ')';
	}
	remove_filter( 'query', 'ukfd_trout_query_filter', 11 ); // report every published venue, hidden or not
	if ( function_exists( 'ukfd_rivers_query_filter' ) ) { remove_filter( 'query', 'ukfd_rivers_query_filter' ); }
	$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore
	$days = ukfd_frr_days();
	$cut  = gmdate( 'Y-m-d', strtotime( '-' . $days . ' days' ) );
	$chk  = array();
	$chk_rows = array();
	foreach ( $rows as $r ) {
		$src = rtrim( trim( (string) strtok( (string) $r['source_urls'], " \n,|;" ) ), '.;,' );
		$r['_urls'] = array_values( array_unique( array_filter( array( trim( (string) $r['website'] ), $src ) ) ) );
		foreach ( $r['_urls'] as $u ) {
			if ( ukfd_url_ok( $u ) ) { $chk[] = $u; }
		}
		$r['_d'] = ukfd_checked_date( (int) $r['post_id'] );
		$chk_rows[] = $r;
	}
	$res = $urls ? ukfd_frr_check_urls( $chk ) : array();
	$out = array();
	foreach ( $chk_rows as $r ) {
		$why = array();
		if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $r['_d'] ) ) {
			$why[] = 'no last-checked date';
		} elseif ( $r['_d'] < $cut ) {
			$why[] = 'last checked over ' . $days . ' days ago';
		}
		$bad  = array();
		$hand = array();
		foreach ( $r['_urls'] as $u ) {
			if ( ! ukfd_url_ok( $u ) ) {
				$bad[] = $u . ' (not a valid URL)';
			} elseif ( $urls && isset( $res[ $u ] ) && ukfd_frr_handcheck( $res[ $u ][0] ) ) {
				$hand[] = $u . ' (' . $res[ $u ][0] . ')'; // not stale: likely a bot block
			} elseif ( $urls && isset( $res[ $u ] ) && ( $res[ $u ][0] >= 400 || 0 === $res[ $u ][0] ) ) {
				$bad[] = $u . ' (' . ( $res[ $u ][0] ?: $res[ $u ][1] ) . ')';
			}
		}
		if ( $bad ) {
			$why[] = 'source URL fails';
		}
		if ( $hand ) {
			$why[] = 'check by hand (site may block automated checks)';
			$bad   = array_merge( $bad, $hand );
		}
		if ( $why ) {
			$out[] = array( (int) $r['post_id'], html_entity_decode( $r['post_title'], ENT_QUOTES ), $r['_d'], implode( '; ', $why ), implode( ' | ', $bad ), get_edit_post_link( (int) $r['post_id'], 'raw' ) ?: admin_url( 'post.php?post=' . (int) $r['post_id'] . '&action=edit' ) );
		}
	}
	$path = ukfd_frr_dir() . '/freshness-' . wp_date( 'Ymd-His' ) . '.csv';
	$fh   = fopen( $path, 'w' ); // phpcs:ignore
	fputcsv( $fh, array( 'post_id', 'venue', 'last_checked', 'reason', 'failing_urls', 'edit_link' ) );
	foreach ( $out as $o ) {
		fputcsv( $fh, $o );
	}
	fclose( $fh ); // phpcs:ignore
	update_option( 'ukfd_frr_last', array( 'path' => basename( $path ), 'rows' => count( $out ), 'checked' => count( $chk_rows ), 'hand' => count( array_filter( $out, function ( $o ) { return false !== strpos( $o[3], 'check by hand' ); } ) ), 'at' => time() ), false );
	return array( $path, $out );
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ukfd_frr_nightly' ) ) {
		$t = strtotime( 'tomorrow 03:30', current_time( 'timestamp' ) ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		wp_schedule_event( $t, 'daily', 'ukfd_frr_nightly' );
	}
} );
add_action( 'ukfd_frr_nightly', function () {
	ukfd_frr_run();
} );

add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_FR_DAYS_OPTION, array(
		'type'              => 'integer',
		'default'           => 180,
		'sanitize_callback' => function ( $v ) { $v = (int) $v; return $v >= 7 && $v <= 3650 ? $v : 180; },
	) );
} );
add_action( 'ukfd_settings_rows', function () {
	$l = (array) get_option( 'ukfd_frr_last', array() );
	echo '<tr><th scope="row"><label for="ukfd-fresh-days">Freshness report: days</label></th><td><input type="number" min="7" max="3650" id="ukfd-fresh-days" name="' . esc_attr( UKFD_FR_DAYS_OPTION ) . '" value="' . esc_attr( ukfd_frr_days() ) . '" class="small-text"> days';
	echo '<p class="description">Placeholder (180) until Damon sets it. Each night a report lists venues not checked for this many days, or whose website / source link fails. It is a CSV in wp-content/ukfd-reports/ and never changes a listing.'
		. ( ! empty( $l['path'] ) ? ' ' . esc_html( sprintf( 'Last report: %s, %d of %d venues stale or failing, %d to check by hand.', wp_date( 'j M Y H:i', (int) $l['at'] ), (int) $l['rows'] - (int) ( $l['hand'] ?? 0 ), (int) $l['checked'], (int) ( $l['hand'] ?? 0 ) ) ) : '' ) . '</p></td></tr>';
}, 20 );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ukfd freshness-report', function ( $args, $assoc ) {
		$ids = ! empty( $assoc['ids'] ) ? array_map( 'intval', explode( ',', $assoc['ids'] ) ) : array();
		list( $p, $rows ) = ukfd_frr_run( $ids, (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'urls', true ) );
		$h = count( array_filter( $rows, function ( $o ) { return 'check by hand (site may block automated checks)' === $o[3]; } ) );
		WP_CLI::success( ( count( $rows ) - $h ) . ' stale or failing, ' . $h . ' check by hand only. ' . $p );
	} );
}
