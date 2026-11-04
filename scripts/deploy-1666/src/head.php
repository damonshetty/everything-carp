<?php
/* Everything Carp: one-off update ukfd-child 1.6.65 -> 1.6.66 (visitor counter ukfd-stats 1.5.0: 30 Oct 2026 fake-visitor filter REMOVED - headless rule + per-IP cap; narrow skip of our own checks: box IPs in option ukfd_stats_skip_ips, X-UKFD-Check header, ukfd_check cookie; self-declared bots still skipped; note in option ukfd_stats_notes). Theme + mu-plugin only, no DB replace, no data step needed (A-E are no-ops). /for-venues/ hidden, claims and tick stay OFF.
   Upload next to wp-config.php: this file + ukfd-child-1.6.66.zip (sha256 pinned below; contains ukfd-child/ + mu-plugins/ukfd-stats.php).
   Steps (?t=TOKEN&step=...): check | backup | download | deploy | data (dry; &apply=1) | verify&part=1..4 | rollback (dry; &apply=1) | cleanup. 404 without token. Expires 6 h after first use (ec-db-backups/ec-1666-first-use.txt), hard cap 24 h after build. Data step E: Spring Heath #742 (6 fields + tag, only if live equals the 4 Nov before-state). */
$EC_TOKEN_SHA = '__TOKEN__';
const EC_THEME = '1.6.65';
const EC_VER = '1.6.66';
const EC_TZIP = 'ukfd-child-1.6.66.zip';
const EC_MUSHA = '__MUSHA__'; // new mu-plugins/ukfd-stats.php 1.5.0 (30 Oct filter removed, own-check skip)
const EC_SKIPIPS = array( '104.28.243.154', '2a09:bac5:382b:3296::50a:8c', '2a09:bac1:28c0:1b0::23c:68' ); // work box public IPs (own site checks are not counted)
const EC_MUOLD = '9c70b603cb7ffec45810ff49e1feaf3fd20ce9635ca4d4cfa94230be3482ee5a'; // ukfd-stats.php 1.4.1 + contact clicks (live since 1.6.62/1.6.65)
const EC_UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36 ukfd-verify-bot'; // counter + IA ignore it
const EC_TSHA = '__TSHA__';
const EC_OSMSHA = '__OSMSHA__'; // sha256 of ukfd-child/inc/data/trip-osm.json inside the zip
const EC_EXPIRES = __EXPIRES__; // runner refuses to run after this (UTC epoch, build + 24h hard cap; the 6 h-after-first-use rule below is the real limit)
const EC_OLD = array( 'roof' => 100, 'camp' => 107, 'glamp' => 25, 'tub' => 22 );
const EC_NEW = array( 'roof' => 100, 'camp' => 107, 'glamp' => 25, 'tub' => 24 ); // 1.6.62: hot tub tile follows the sourced hot tub guide (22 -> 24 on the 2 Nov live data, test copy rehearsal) // 1.6.44: hot tub tile = carp hot tub guide count
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN_SHA, hash( 'sha256', (string) $_GET['t'] ) ) ) { http_response_code( 404 ); exit; }
if ( time() > EC_EXPIRES ) { http_response_code( 404 ); @unlink( __FILE__ ); exit; }
@set_time_limit( 900 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $ec_themes = $dir . '/wp-content/themes'; $cur = $ec_themes . '/ukfd-child'; $tzip = $dir . '/' . EC_TZIP; $bdir = dirname( $dir ) . '/ec-db-backups';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
$apply = isset( $_GET['apply'] ) && '1' === (string) $_GET['apply'];
$part = isset( $_GET['part'] ) ? max( 0, min( 4, (int) $_GET['part'] ) ) : 0; // verify in 5 parts (each well under the 180 s proxy limit); 0 = all (local only)
function ec_part( $n ) { global $part; return 0 === $part || $n === $part; }
$muf = $dir . '/wp-content/mu-plugins/ukfd-stats.php';
function ec_mush() { global $muf; return is_readable( $muf ) ? hash_file( 'sha256', $muf ) : ''; }
function ec_daytot() { global $wpdb; $t = $wpdb->prefix . 'ukfd_stats'; if ( $t !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) ) { return array(); } $o = array(); foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT kind, COUNT(*) n, SUM(hits) h FROM `{$t}` WHERE day = %s GROUP BY kind ORDER BY kind", current_time( 'Y-m-d' ) ), ARRAY_A ) as $r ) { $o[ $r['kind'] ] = array( (int) $r['n'], (int) $r['h'] ); } return $o; }
function ec_daystr( $a ) { if ( ! $a ) { return 'no rows'; } $o = array(); foreach ( $a as $k => $x ) { $o[] = "{$k} {$x[1]} ({$x[0]} rows)"; } return implode( ', ', $o ); }
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_zipok( $z, $sha ) { return is_file( $z ) ? ( hash_equals( $sha, hash_file( 'sha256', $z ) ) ? 'sha256 OK' : 'sha256 MISMATCH' ) : 'missing'; }
function ec_gone() { global $tzip; echo basename( $tzip ) . ': ' . ( is_file( $tzip ) ? ( @unlink( $tzip ) ? 'deleted' : 'delete FAILED' ) : 'already gone' ) . "\n"; echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_ver( $d ) { $s = @file_get_contents( $d . '/style.css' ); return $s && preg_match( '/^Version:\s*(\S+)/m', $s, $m ) ? $m[1] : '?'; }
function ec_latest_backup() { global $bdir; $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) { return ''; } sort( $f ); return end( $f ); }
function ec_backup_fresh() { $f = ec_latest_backup(); return $f && ( time() - filemtime( $f ) ) <= 7200 ? $f : ''; }
function ec_get( $path, $nocache = true ) {
	$u = home_url( $path ); if ( $nocache ) { $u = add_query_arg( 'ecv', time() . mt_rand( 100, 999 ), $u ); }
	$r = wp_remote_get( $u, array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0, 'headers' => array( 'User-Agent' => EC_UA, 'Accept' => 'text/html,*/*' ) ) );
	return is_wp_error( $r ) ? array( 0, '', $r->get_error_message(), '' ) : array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), '', (string) wp_remote_retrieve_header( $r, 'location' ) );
}
function ec_gbp0( $h ) { return preg_match( '#£0(?:\.00)?(?![\d.])#u', $h ) ? 'FOUND' : 'none'; }
function ec_phperr( $h ) { return preg_match( '#<b>(Fatal error|Warning|Parse error|Notice|Deprecated)</b>#', $h ) ? 'FOUND' : 'none'; }
function ec_clean( $h ) { return 'none' === ec_gbp0( $h ) && 'none' === ec_phperr( $h ); }
function ec_rmtree( $d ) { if ( ! is_dir( $d ) ) { return; } foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f ) { $f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); } }
function ec_flush() { global $wpdb; $n = 0; foreach ( (array) glob( WP_CONTENT_DIR . '/cache/ukfd/*' ) as $f ) { if ( is_file( $f ) && 'index.php' !== basename( $f ) && @unlink( $f ) ) { $n++; } elseif ( is_dir( $f ) ) { ec_rmtree( $f ); @rmdir( $f ); $n++; } } if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); } if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); } $t = $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ukfd\_%' OR option_name LIKE '\_transient\_timeout\_ukfd\_%'" ); wp_cache_flush(); return "ukfd cache files removed {$n}, ukfd transients removed " . (int) $t; }
function ec_ukfd_left() { $n = 0; foreach ( (array) glob( WP_CONTENT_DIR . '/cache/ukfd/*' ) as $f ) { if ( 'index.php' !== basename( $f ) ) { $n++; } } return $n; }
function ec_sc_files() { $d = WP_CONTENT_DIR . '/cache/supercache'; if ( ! is_dir( $d ) ) { return 0; } $n = 0; foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ) ) as $f ) { if ( $f->isFile() && $f->getPathname() !== $d . '/index.html' ) { $n++; } } return $n; }
function ec_pagecache_flush() { if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); } clearstatcache(); return ec_sc_files(); }
function ec_yoast_flush() { if ( class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) { WPSEO_Sitemaps_Cache::clear(); return 'Yoast sitemap cache cleared'; } global $wpdb; $n = $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wpseo\_sitemap%' OR option_name LIKE '\_transient\_timeout\_wpseo\_sitemap%'" ); return "Yoast sitemap transients removed: {$n}"; }
function ec_flush_all() { $a = ec_flush(); $y = ec_yoast_flush(); $p = ec_pagecache_flush(); return "{$a} | {$y} | page cache left {$p}"; }
function ec_state( $k = null, $v = null ) { global $bdir; $f = $bdir . '/ec-1666-state.json'; $s = is_file( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); if ( null !== $v ) { $s[ $k ] = $v; @file_put_contents( $f, wp_json_encode( $s, JSON_PRETTY_PRINT ) ); } return null === $k ? $s : ( $s[ $k ] ?? '' ); }
function ec_home_counts( $h ) { $o = array(); foreach ( array( 'roof', 'camp', 'glamp', 'tub' ) as $k ) { $o[ $k ] = preg_match( '#class="ec-stay ec-stay-' . $k . '".*?<span class="ec-sn">([\d,]+) #s', $h, $m ) ? (int) str_replace( ',', '', $m[1] ) : -1; } return $o; }
function ec_cstr( $c ) { return "roof {$c['roof']} | camp {$c['camp']} | glamp {$c['glamp']} | hot tub {$c['tub']}"; }
function ec_vurl( $slug ) { global $wpdb; $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' AND post_name = %s", $slug ) ); return $pid ? wp_make_link_relative( get_permalink( $pid ) ) : ''; }
function ec_txt( $h ) { return html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ); }
function ec_robots( $h ) { return preg_match( '#<meta name=[\'"]robots[\'"] content=[\'"]([^\'"]*)#', $h, $m ) ? $m[1] : ''; }
function ec_canon( $h ) { return preg_match( '#<link rel="canonical" href="([^"]*)"#', $h, $m ) ? html_entity_decode( $m[1] ) : ''; }
function ec_town_path( $t ) { return '/location/' . sanitize_title( $t[0] ) . '/' . sanitize_title( $t[1] ) . '/' . sanitize_title( $t[2] ) . '/'; }
const EC_SNAP = array( '/guides/', '/blog/', '/learn/' ); // 1.6.60: quizzes left out (3 questions swapped on purpose) // 1.6.54: pages with no venue cards (the aggregator switch rewords card text)
function ec_norm( $h ) { if ( preg_match( '#<main\b.*</main>#s', $h, $mm ) ) { $h = $mm[0]; } $h = preg_replace( '#\b1\.6\.\d{1,2}\b#', 'VER', $h ); $h = preg_replace( array( '#([?&](?:amp;)?ver=)\d{9,11}#', '#("v":"|search-index\?v=)[a-f0-9]{10}#' ), '$1CB', $h ); $h = preg_replace( '#"payload":\{[^}]*\}|"signature":"[^"]*"#', '', $h ); $h = preg_replace( '#([?&]|&amp;|%3F|%26)ecv(=|%3D)\d+#', '', $h ); $h = preg_replace( '#(nonce|_wpnonce|wpnonce)(["\']?\s*[:=]\s*["\']?)[a-f0-9]{10}#i', '$1$2X', $h ); return $h; }
function ec_snap() { $o = array(); foreach ( EC_SNAP as $p ) { list( $c, $h ) = ec_get( $p ); $o[ $p ] = array( $c, hash( 'sha256', ec_norm( $h ) ), strlen( $h ) ); } return $o; }
const EC_AGG_RE = '#swim\\s?booker|go\\s?catch|digitickets|liveit\\.io|slfbooking#i';
const EC_LOC = array( '/location/england/', '/location/england/kent/', '/location/england/kent/?pg=2', '/location/england/kent/maidstone/', '/location/england/essex/', '/location/england/essex/chelmsford/', '/location/wales/', '/location/scotland/', '/location/england/lincolnshire/', '/location/england/cheshire/' );
function ec_intro( $h ) { return preg_match( '#<p class="uf-intro">(.*?)</p>#s', $h, $m ) ? $m[1] : ''; }
function ec_title( $h ) { return preg_match( '#<title>([^<]*)#', $h, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : ''; }
function ec_desc( $h ) { return preg_match( '#<meta name="description" content="([^"]*)"#', $h, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : ''; }
function ec_locsnap() { $o = array(); foreach ( EC_LOC as $p ) { list( $c, $h ) = ec_get( $p ); $o[ $p ] = array( $c, ec_title( $h ), ec_desc( $h ), ec_canon( $h ), ec_robots( $h ), ec_intro( $h ) ); } return $o; }
function ec_lmrows() { global $wpdb; $t = $wpdb->prefix . 'geodir_location_seo'; if ( $t !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) ) { return array(); } return (array) $wpdb->get_results( "SELECT location_type, region_slug, city_slug FROM `{$t}` WHERE TRIM(COALESCE(meta_title,'')) <> '' OR TRIM(COALESCE(meta_desc,'')) <> '' OR TRIM(COALESCE(location_desc,'')) <> ''", ARRAY_A ); }
function ec_aggids() { global $wpdb; return array_map( 'intval', $wpdb->get_col( "SELECT d.post_id FROM " . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_type = 'gd_place' AND p.post_status = 'publish' WHERE CONCAT_WS(' ', d.booking_url, d.join_online_url, d.membership_url, d.permit_online_url) REGEXP 'swimbooker\\\\.com|gocatch\\\\.fish|digitickets\\\\.co\\\\.uk|liveit\\\\.io|slfbooking\\\\.co\\\\.uk'" ) ); }
function ec_srch( $q ) { list( $c, $h ) = ec_get( '/?s=' . rawurlencode( $q ) ); $i = strpos( $h, 'uf-ws-h' ); $b = false === $i ? '' : substr( $h, $i, ( false !== ( $e = strpos( $h, '</main', $i ) ) ? $e - $i : 200000 ) ); preg_match_all( '#/places/([^/"]+)/#', $b, $m ); return array( $c, preg_match( '#class="uf-ws-n">([^<]*)#', $b, $n ) ? $n[1] : '', array_slice( array_values( array_unique( $m[1] ) ), 0, 40 ), $b ); }
function ec_cssnap() { $o = array(); foreach ( array( 'Kent', 'Witney', 'CW12' ) as $q ) { list( $c, $n, $ids ) = ec_srch( $q ); $o[ $q ] = array( $c, $n, $ids ); } return $o; }
function ec_payload( $h ) { return preg_match( '#"payload":(\{[^}]*\})#', $h, $m ) ? (array) json_decode( $m[1], true ) : array(); }
$ec_fu = $bdir . '/ec-1666-first-use.txt'; if ( ! is_dir( $bdir ) ) { @mkdir( $bdir, 0755, true ); @file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" ); } if ( ! is_file( $ec_fu ) ) { @file_put_contents( $ec_fu, (string) time() ); } $ec_first = (int) @file_get_contents( $ec_fu ); if ( ! $ec_first || time() - $ec_first > 6 * 3600 ) { echo "Expired (over 6 hours since first use).\n"; ec_gone(); exit; }
if ( 'download' !== $step && 'cleanup' !== $step ) { require $dir . '/wp-load.php'; }
