<?php
/* Everything Carp: one-off update ukfd-child 1.6.68 -> 1.6.69 (5 Nov 2026: thin venues show one short gapline instead of the long Not-yet-listed list when 4+ fields missing; review list/form only when the venue has comments. Data: same guarded no-ops as 1.6.68 (B sitemap trim + F thin noindex already applied; re-run only ensures). mu-plugin ukfd-stats.php 1.5.0 unchanged. No DB replace. No venues deleted. Switches stay OFF.
   Upload next to wp-config.php: this file + ukfd-child-1.6.69.zip (sha256 pinned below; contains ukfd-child/ + mu-plugins/ukfd-stats.php unchanged).
   Steps (?t=TOKEN&step=...): check | backup | download | deploy | data (dry; &apply=1) | verify&part=1..4 | rollback (dry; &apply=1) | cleanup. 404 without token. Expires 6 h after first use (ec-db-backups/ec-1669-first-use.txt), hard cap 24 h after build. Data B: sitemap trim of 7; F: thin venues. */
$EC_TOKEN_SHA = '__TOKEN__';
const EC_THEME = '1.6.68';
const EC_VER = '1.6.69';
const EC_TZIP = 'ukfd-child-1.6.69.zip';
const EC_MUSHA = '__MUSHA__'; // same 1.5.0 as live (theme-only 1.6.69; mu-plugin unchanged)
const EC_MUOLD = 'fb5d76e411689073eb68a2ed57b7250da6d76666fb597135a56ec3c04a9afdae'; // ukfd-stats.php 1.5.0 already live (theme-only)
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
function ec_state( $k = null, $v = null ) { global $bdir; $f = $bdir . '/ec-1669-state.json'; $s = is_file( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); if ( null !== $v ) { $s[ $k ] = $v; @file_put_contents( $f, wp_json_encode( $s, JSON_PRETTY_PRINT ) ); } return null === $k ? $s : ( $s[ $k ] ?? '' ); }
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
$ec_fu = $bdir . '/ec-1669-first-use.txt'; if ( ! is_dir( $bdir ) ) { @mkdir( $bdir, 0755, true ); @file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" ); } if ( ! is_file( $ec_fu ) ) { @file_put_contents( $ec_fu, (string) time() ); } $ec_first = (int) @file_get_contents( $ec_fu ); if ( ! $ec_first || time() - $ec_first > 6 * 3600 ) { echo "Expired (over 6 hours since first use).\n"; ec_gone(); exit; }
if ( 'download' !== $step && 'cleanup' !== $step ) { require $dir . '/wp-load.php'; }
const EC_FIRST = array( 'slug' => 'first-carp-lake-under-10', 'title' => 'First Carp Lake Under £10: Cheap Day Tickets for Beginners', 'content' => '<!-- wp:shortcode -->[ukfd_first_lake]<!-- /wp:shortcode -->' );
const EC_SM_PATHS = array( '/places/', '/places/category/group-booking/', '/places/category/council-water/', '/places/category/canal-river-trust/', '/places/category/club-water/', '/places/category/day-ticket-carp/', '/places/category/coarse-fishery/' ); // 7 noindex URLs (reviewer-verified trim, approved by Damon 3 Nov)
const EC_THIN_IDS = array( 1384, 1359, 1390, 1573, 986, 676, 1385, 1374, 1123, 1133, 1376, 1387, 1146, 755, 1338, 1346, 1347, 1348, 1349, 1380, 1358, 1361, 1364, 1132 ); // 24 venues with 0-1 of 11 facts; Damon 5 Nov hide from Google (still published)
const EC_ORCHID = array( 'slug' => 'orchid-lakes', 'id' => 49, 'field' => 'price_notes', 'old' => "Orchid Lake 40 per night; Old Nursery price stated as 'From TBC per day'", 'new' => 'Orchid Lake 40 per night; Old Nursery: price not published yet.' );
function ec_first_page() { $p = get_page_by_path( EC_FIRST['slug'], OBJECT, 'page' ); return $p ? $p : null; }
function ec_flags() { return 'ukfd_for_venues_live=' . var_export( get_option( 'ukfd_for_venues_live', 'unset' ), true ) . ' ukfd_claims_enabled=' . var_export( get_option( 'ukfd_claims_enabled', 'unset' ), true ) . ' ukfd_claim_tick_on=' . var_export( get_option( 'ukfd_claim_tick_on', 'unset' ), true ); }
function ec_flags_off() { foreach ( array( 'ukfd_for_venues_live', 'ukfd_claims_enabled', 'ukfd_claim_tick_on' ) as $o ) { $v = get_option( $o, false ); if ( $v && '0' !== (string) $v ) { return false; } } return true; }
function ec_sm_urls() { return array_map( function ( $p ) { return home_url( $p ); }, EC_SM_PATHS ); }
function ec_orchid_row() { global $wpdb; $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' AND post_name = %s", EC_ORCHID['slug'] ) ); return array( $pid, $pid ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT `' . EC_ORCHID['field'] . '` FROM ' . $wpdb->prefix . 'geodir_gd_place_detail WHERE post_id = %d', $pid ) ) : '' ); }
$EC_742 = json_decode( <<<'EC742JSON'
{"id": 742, "slug": "", "title": "Spring Heath Log Cabins & Fishery", "old": {"booking_type": "walk_up", "dogs": "no", "post_tags": "Walk-up", "price_notes": "Eccleston Pool: day ticket £10 (when day tickets are allowed), OAPs and under-16s £8, evening (5pm to dusk) £8, parent and child (two rods) £12; cabin residents free. Blurton Pool: day ticket £15 for up to two rods per adult (subject to availability); cabin residents £10; no under-16s.", "dogs_notes": "", "last_checked": "2026-09-30", "source_urls": "https://springheath.co.uk/eccleston-pool ; https://springheath.co.uk/blurton-pool ; https://springheath.co.uk/about-us/ ; https://springheath.co.uk/contact/"}, "new": {"booking_type": "prebook", "dogs": "conditional", "post_tags": "Pre-book", "price_notes": "Mainly a residential fishery for cabin and caravan guests. Day tickets by prior arrangement only, when the fishery is not busy; no walk-ups. Eccleston Pool: day ticket £10, OAPs and under-16s £8, evening (5pm to dusk) £8, parent and child (two rods) £12; cabin residents free. Blurton Pool: day ticket £15 for up to two rods per adult (subject to availability); cabin residents £10; no under-16s.", "dogs_notes": "Up to two dogs per cabin for cabin guests (small extra charge); no dogs for day ticket anglers.", "last_checked": "2026-11-04", "source_urls": "https://springheath.co.uk/eccleston-pool ; https://springheath.co.uk/blurton-pool ; https://springheath.co.uk/fishing-terms-conditions/ ; https://springheath.co.uk/dog-friendly/ ; https://springheath.co.uk/cabin-terms-conditions/ ; https://springheath.co.uk/about-us/ ; https://springheath.co.uk/contact/"}, "tag_old": "Walk-up", "tag_new": "Pre-book"}
EC742JSON
, true );

function ec_742_row() { global $wpdb, $EC_742; $pid = (int) $EC_742['id']; $ok = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'gd_place' AND post_status = 'publish' AND post_title = %s", $pid, $EC_742['title'] ) ); if ( ! $ok ) { return null; } $cols = '`' . implode( '`,`', array_keys( $EC_742['new'] ) ) . '`'; return (array) $wpdb->get_row( $wpdb->prepare( "SELECT {$cols} FROM {$wpdb->prefix}geodir_gd_place_detail WHERE post_id = %d", $pid ), ARRAY_A ); }
function ec_742_tags( $pid ) { $t = wp_get_object_terms( $pid, 'gd_place_tags', array( 'fields' => 'names' ) ); return is_wp_error( $t ) ? array( 'ERR' ) : array_values( (array) $t ); }
function ec_742_plan() { global $EC_742; $r = ec_742_row(); $pid = (int) $EC_742['id'];
	if ( null === $r || ! $r ) { return array( 'skip', "Spring Heath (#{$pid}): venue NOT FOUND (id/title mismatch), skipped", array() ); }
	$tags = ec_742_tags( $pid ); $lines = array(); $same_new = true; $same_old = true;
	foreach ( $EC_742['new'] as $k => $nv ) { $lv = (string) $r[ $k ]; if ( $lv !== (string) $nv ) { $same_new = false; } if ( $lv !== (string) $EC_742['old'][ $k ] ) { $same_old = false; $lines[] = "   {$k}: LIVE DIFFERS from 4 Nov before-state: '" . $lv . "'"; } else { $lines[] = "   {$k}: '" . $EC_742['old'][ $k ] . "' -> '" . $nv . "'"; } }
	$tags_old = array( $EC_742['tag_old'] ) === $tags; $tags_new = array( $EC_742['tag_new'] ) === $tags;
	$lines[] = '   tag gd_place_tags: [' . implode( ', ', $tags ) . '] -> [' . $EC_742['tag_new'] . ']' . ( $tags_old || $tags_new ? '' : ' (LIVE DIFFERS)' );
	if ( $same_new && $tags_new ) { return array( 'done', "Spring Heath (#{$pid}): already updated", array() ); }
	if ( ! $same_old || ! $tags_old ) { return array( 'skip', "Spring Heath (#{$pid}): live values changed since 4 Nov before-state - SKIPPED, nothing written (report):", $lines ); }
	if ( ! term_exists( $EC_742['tag_new'], 'gd_place_tags' ) ) { return array( 'skip', "Spring Heath (#{$pid}): tag '" . $EC_742['tag_new'] . "' missing on live - SKIPPED", $lines ); }
	return array( 'go', "Spring Heath (#{$pid}): would update 7 fields + tag (concessions NOT changed):", $lines );
}
function ec_thin_rows() {
	global $wpdb; $o = array();
	foreach ( EC_THIN_IDS as $id ) {
		$id = (int) $id;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_name, post_status, post_title FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'gd_place'", $id ), ARRAY_A );
		if ( ! $row ) { $o[] = array( 'id' => $id, 'ok' => false, 'why' => 'missing' ); continue; }
		if ( 'publish' !== $row['post_status'] ) { $o[] = array( 'id' => $id, 'ok' => false, 'why' => 'status ' . $row['post_status'], 'slug' => $row['post_name'] ); continue; }
		$u = get_permalink( $id );
		$ni = (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
		$o[] = array( 'id' => $id, 'ok' => true, 'slug' => $row['post_name'], 'title' => $row['post_title'], 'url' => $u, 'noindex' => ( '1' === $ni ), 'rel' => wp_make_link_relative( $u ) );
	}
	return $o;
}
function ec_thin_plan() {
	$rows = ec_thin_rows(); $ok = 0; $done = 0; $bad = array();
	foreach ( $rows as $r ) {
		if ( empty( $r['ok'] ) ) { $bad[] = '#' . $r['id'] . ' ' . $r['why']; continue; }
		$ok++;
		if ( ! empty( $r['noindex'] ) ) { $done++; }
	}
	$saved = (array) get_option( 'ukfd_thin_noindex_ids', array() );
	$msg = "thin venues: {$ok}/" . count( EC_THIN_IDS ) . " published on live";
	if ( $bad ) { $msg .= '; SKIP ' . implode( ', ', $bad ); }
	if ( $ok && $done === $ok && ! array_diff( array_map( 'intval', EC_THIN_IDS ), array_map( 'intval', $saved ) ) ) {
		$msg .= '; already noindexed + ukfd_thin_noindex_ids saved';
	} else {
		$msg .= '; would Yoast-noindex + add live permalinks to ukfd_sm_exclude + save ukfd_thin_noindex_ids (venues stay published)';
	}
	return array( $msg, $rows );
}
function ec_data_plan() {
	$o = array(); $p = ec_first_page();
	$o['A'] = $p ? "page /" . EC_FIRST['slug'] . "/ exists (#{$p->ID}, {$p->post_status}): left as is" : 'page /' . EC_FIRST['slug'] . "/: would create (published, title '" . EC_FIRST['title'] . "', default template, shortcode only, no Yoast fields set)";
	$cur = array_map( 'untrailingslashit', (array) get_option( 'ukfd_sm_exclude', array() ) ); $want = array_map( 'untrailingslashit', ec_sm_urls() );
	$o['B'] = ! array_diff( $want, $cur ) ? 'sitemap trim: all 7 already in ukfd_sm_exclude (live home_url)' : 'sitemap trim: would add ' . count( array_diff( $want, $cur ) ) . ' of 7 live URLs to ukfd_sm_exclude (Damon 3 Nov / 5 Nov; host from home_url, not a local URL)';
	list( $pid, $v ) = ec_orchid_row();
	$o['C'] = ! $pid ? 'Orchid Lakes: venue NOT FOUND, skipped' : ( EC_ORCHID['new'] === $v ? "Orchid Lakes (#{$pid}): already fixed" : ( EC_ORCHID['old'] === $v ? "Orchid Lakes (#{$pid}): TBC note present, would set to '" . EC_ORCHID['new'] . "'" : ( preg_match( '/\bTBC\b/', $v ) ? "Orchid Lakes (#{$pid}): text differs from expected but has TBC - SKIPPED, fix by hand: " . $v : "Orchid Lakes (#{$pid}): no TBC, left as is" ) ) );
	list( , $m ) = ec_742_plan(); $o['E'] = $m;
	list( $fm ) = ec_thin_plan(); $o['F'] = $fm;
	return $o;
}
if ( 'check' === $step ) {
	echo "== CHECK (nothing changed) ==\n"; $tv = ec_ver( $cur );
	echo "1. THEME live {$tv} | expected " . EC_THEME . ': ' . ( EC_THEME === $tv ? 'OK' : 'NO' ) . ( EC_VER === $tv ? ' (already ' . EC_VER . ')' : '' ) . "\n   " . EC_TZIP . ': ' . ec_zipok( $tzip, EC_TSHA ) . ' | ZipArchive ' . ( class_exists( 'ZipArchive' ) ? 'yes' : 'NO' ) . ' | themes writable: ' . ( is_writable( $ec_themes ) ? 'yes' : 'NO' ) . ' | mu-plugin ' . ( EC_MUOLD === ec_mush() ? '1.5.0 unchanged (expected)' : ( EC_MUSHA === ec_mush() ? 'already new' : 'UNEXPECTED ' . substr( ec_mush(), 0, 12 ) ) ) . "\n";
	$b = ec_latest_backup(); echo '2. latest backup: ' . ( $b ? basename( $b ) . ' (' . round( ( time() - filemtime( $b ) ) / 60 ) . ' min old)' : 'none' ) . "\n";
	list( $c, $h ) = ec_get( '/' ); echo "3. HOMEPAGE HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors ' . ec_phperr( $h ) . ' | stay counts: ' . ec_cstr( ec_home_counts( $h ) ) . "\n";
	echo '4. flags (must stay off): ' . ec_flags() . ( ec_flags_off() ? ' OK' : ' NOT OFF: stop and report' ) . "\n";
	$fv = get_page_by_path( 'for-venues', OBJECT, 'page' ); echo '5. /for-venues/ page on live: ' . ( $fv ? "#{$fv->ID} {$fv->post_status} (left as is)" : 'none' ) . "\n";
	echo "6. data (dry):\n   " . implode( "\n   ", ec_data_plan() ) . "\n";
	echo "\nOrder: backup -> download (clean .sql.gz, check sha256) -> deploy -> data (dry, then &apply=1) -> verify&part=1..4 -> cleanup (rollback if verify fails)\n"; exit;
}
if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$st = gmdate( 'Ymd-His' ); $file = $bdir . '/live-' . $st . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before theme 1.6.69\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) { $vals = array(); foreach ( $row as $x ) { $vals[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; } gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $vals ) . ");\n" ); $rows++; }
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) ); readfile( $f ); exit;
}
if ( 'deploy' === $step ) {
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	if ( EC_THEME !== ec_ver( $cur ) ) { exit( 'ERROR: live theme is ' . ec_ver( $cur ) . ', expected ' . EC_THEME . ". Nothing changed.\n" ); }
	if ( 'sha256 OK' !== ec_zipok( $tzip, EC_TSHA ) ) { exit( "ERROR: zip missing or sha256 mismatch. Nothing changed.\n" ); }
	$mo = ec_mush(); if ( EC_MUOLD !== $mo && EC_MUSHA !== $mo ) { exit( 'ERROR: live mu-plugins/ukfd-stats.php is not the expected version (' . ( $mo ? substr( $mo, 0, 12 ) : 'missing' ) . "). Nothing changed.\n" ); }
	if ( ! is_writable( dirname( $muf ) ) ) { exit( "ERROR: mu-plugins folder not writable. Nothing changed.\n" ); }
	if ( ! is_writable( $ec_themes ) ) { exit( "ERROR: themes folder not writable. Nothing changed.\n" ); }
	$z = new ZipArchive(); if ( true !== $z->open( $tzip ) ) { exit( "ERROR: cannot open zip. Nothing changed.\n" ); }
	for ( $i = 0; $i < $z->numFiles; $i++ ) { $n = $z->getNameIndex( $i ); if ( ( 0 !== strpos( $n, 'ukfd-child/' ) && 'mu-plugins/ukfd-stats.php' !== $n && 'mu-plugins/' !== $n ) || false !== strpos( $n, '..' ) ) { exit( "ERROR: unexpected entry $n. Nothing changed.\n" ); } }
	$stamp = gmdate( 'Ymd-His' ); $tmp = $ec_themes . '/ec-new-' . $stamp;
	if ( ! @mkdir( $tmp, 0755 ) || ! $z->extractTo( $tmp ) ) { exit( "ERROR: extract failed. Live theme unchanged.\n" ); }
	$z->close();
	if ( EC_MUSHA !== hash_file( 'sha256', $tmp . '/mu-plugins/ukfd-stats.php' ) ) { ec_rmtree( $tmp ); @rmdir( $tmp ); exit( "ERROR: mu-plugin in zip has the wrong sha256. Nothing changed.\n" ); }
	if ( EC_VER !== ec_ver( $tmp . '/ukfd-child' ) ) { ec_rmtree( $tmp ); @rmdir( $tmp ); exit( 'ERROR: extracted version is not ' . EC_VER . ". Live theme unchanged.\n" ); }
	$tt = time(); foreach ( array_merge( (array) glob( $tmp . '/ukfd-child/assets/css/*.min.css' ), (array) glob( $tmp . '/ukfd-child/assets/js/*.min.js' ) ) as $f ) { @touch( $f, $tt + 1 ); } @touch( $tmp . '/ukfd-child/assets/css/crit-text.css', $tt + 2 ); // .min files and the inlined CSS subset stay newer than their sources (extractTo sets the current time)
	ec_pagecache_flush(); // 1.6.47: page HTML before the swap (IA payload stripped)
	$bak = $ec_themes . '/ukfd-child-bak-' . $stamp;
	if ( ! @rename( $cur, $bak ) ) { exit( "ERROR: could not move the old theme aside. Nothing changed.\n" ); }
	if ( ! @rename( $tmp . '/ukfd-child', $cur ) ) { @rename( $bak, $cur ); exit( "ERROR: swap failed; old theme restored. Nothing changed.\n" ); }
	ec_state( 'theme_bak', basename( $bak ) ); $mub = $bdir . '/ukfd-stats.php.bak-' . $stamp; $mu = 'mu-plugin already the 1.5.0 version (unchanged)';
	if ( EC_MUSHA !== ec_mush() ) { if ( ! @copy( $muf, $mub ) || hash_file( 'sha256', $mub ) !== ec_mush() ) { @rename( $cur, $tmp . '/ukfd-child-new' ); @rename( $bak, $cur ); ec_state( 'theme_bak', '' ); exit( "ERROR: could not back up the mu-plugin; theme put back. Nothing changed.\n" ); }
		ec_state( 'mu_bak', $mub ); $mt = $muf . '.new-' . $stamp; if ( @copy( $tmp . '/mu-plugins/ukfd-stats.php', $mt ) && @rename( $mt, $muf ) && EC_MUSHA === ec_mush() ) { $mu = 'mu-plugin ukfd-stats.php (1.5.0) installed (old kept as ' . basename( $mub ) . ' in ec-db-backups)'; } else { @unlink( $mt ); $mu = 'mu-plugin install FAILED (old file still in place): run step=rollback'; } }
	ec_rmtree( $tmp ); @rmdir( $tmp );
	@unlink( $tzip ); $fl = ec_flush_all(); list( $c, $h ) = ec_get( '/' ); $hp = strpos( $h, '</head>' ); $hb = false === $hp ? -1 : $hp; echo '1.6.69 head check: homepage head ' . $hb . ' bytes, inline <style> blocks ' . preg_match_all( '#<style#', false === $hp ? '' : substr( $h, 0, $hp ) ) . ', ukfd-head links ' . substr_count( (string) $h, "id='ukfd-head-" ) . ' (expect head under 15000 and links 2-3; uploads/ukfd-head ' . ( is_dir( wp_upload_dir( null, false )['basedir'] . '/ukfd-head' ) ? 'exists' : 'MISSING - check uploads writable' ) . ")\n";
	echo 'OK live theme now ' . ec_ver( $cur ) . "\nold theme kept as wp-content/themes/" . basename( $bak ) . "\n{$mu}\nzip deleted | {$fl}\nhomepage HTTP {$c}, GBP 0: " . ec_gbp0( $h ) . ', PHP errors: ' . ec_phperr( $h ) . "\nNEXT: step=data (dry run), then step=data&apply=1\n"; exit;
}
if ( 'rollback' === $step ) {
	$bak = ec_state( 'theme_bak' );
	echo ( $apply ? "== ROLLBACK ==\n" : "== ROLLBACK DRY RUN (nothing changed) ==\n" ) . '  theme ' . ec_ver( $cur ) . ' | mu-plugin backup: ' . ( ec_state( 'mu_bak' ) ? basename( ec_state( 'mu_bak' ) ) : 'none' ) . ' | old theme folder: ' . ( $bak && is_dir( $ec_themes . '/' . $bak ) ? $bak . ' (v' . ec_ver( $ec_themes . '/' . $bak ) . ')' : 'none recorded' ) . "\n";
	if ( ! $apply ) { echo "To apply: &step=rollback&apply=1\n"; exit; }
	if ( $bak && is_dir( $ec_themes . '/' . $bak ) ) { $gone = $ec_themes . '/ukfd-child-1669-rolledback-' . gmdate( 'Ymd-His' );
		if ( @rename( $cur, $gone ) && @rename( $ec_themes . '/' . $bak, $cur ) ) { ec_state( 'theme_bak', '' ); echo '  theme: back to ' . ec_ver( $cur ) . ' (1.6.69 kept as ' . basename( $gone ) . ")\n"; } else { echo "  theme: swap FAILED, check wp-content/themes by hand\n"; }
	} else { echo "  no recorded bak folder: theme unchanged\n"; }
	$mub = ec_state( 'mu_bak' ); if ( $mub && is_file( $mub ) ) { $mt = $muf . '.rb-' . gmdate( 'His' ); if ( @copy( $mub, $mt ) && @rename( $mt, $muf ) ) { ec_state( 'mu_bak', '' ); echo '  mu-plugin: restored from ' . basename( $mub ) . ' (sha ' . substr( ec_mush(), 0, 12 ) . ")\n"; } else { echo "  mu-plugin: restore FAILED, copy {$mub} to wp-content/mu-plugins/ukfd-stats.php by hand\n"; } } else { echo "  mu-plugin: no backup recorded, unchanged\n"; }
	$fl = ec_flush_all(); list( $c, $h ) = ec_get( '/' ); echo "  {$fl} | homepage HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors: ' . ec_phperr( $h ) . "\n"; exit;
}
if ( 'data' === $step ) {
	echo $apply ? "== DATA APPLY ==\n" : "== DATA DRY RUN (nothing changed; add &apply=1) ==\n";
	if ( $apply && EC_VER !== ec_ver( $cur ) ) { exit( 'ERROR: theme is ' . ec_ver( $cur ) . ', run step=deploy first (the page needs the 1.6.69 theme). Nothing changed.' . "\n" ); }
	if ( $apply && ! ec_backup_fresh() ) { exit( "ERROR: no backup in the last 2 hours. Nothing changed.\n" ); }
	$plan = ec_data_plan();
	// A. first carp lake page (never overwritten if it exists)
	$p = ec_first_page();
	if ( $p || ! $apply ) { echo 'A. ' . $plan['A'] . "\n"; }
	else {
		$au = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID' ) );
		$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => EC_FIRST['title'], 'post_name' => EC_FIRST['slug'], 'post_content' => EC_FIRST['content'], 'post_author' => $au ? (int) $au[0] : 1, 'comment_status' => 'closed', 'ping_status' => 'closed' ), true );
		if ( is_wp_error( $pid ) ) { exit( 'A. page create FAILED: ' . $pid->get_error_message() . "\n" ); }
		$np = get_post( $pid ); echo "A. page CREATED #{$pid} slug '{$np->post_name}'" . ( EC_FIRST['slug'] !== $np->post_name ? ' (SLUG DIFFERS: stop and report)' : '' ) . "\n";
	}
	// B. sitemap trim: 7 hub/category URLs (Damon 3 Nov / 5 Nov). Always store live home_url(), never a local test URL.
	$cur_ex = (array) get_option( 'ukfd_sm_exclude', array() ); $add = array(); $rep = array();
	foreach ( ec_sm_urls() as $u ) {
		$rel = wp_make_link_relative( $u );
		list( $c, $h ) = ec_get( $rel ); $rb = ec_robots( $h );
		if ( in_array( untrailingslashit( $u ), array_map( 'untrailingslashit', $cur_ex ), true ) ) { $rep[] = "{$rel} already excluded (HTTP {$c} robots '{$rb}')"; continue; }
		$add[] = $u; $rep[] = "{$rel} HTTP {$c} robots '{$rb}' -> " . ( $apply ? 'excluded' : 'would exclude' );
	}
	if ( $apply && $add ) { update_option( 'ukfd_sm_exclude', array_values( array_unique( array_merge( $cur_ex, $add ) ) ), false ); }
	echo "B. sitemap trim (option ukfd_sm_exclude; live home_url; undo: remove those 7 URLs from the option):\n   " . implode( "\n   ", $rep ) . "\n";
	// C. Orchid Lakes TBC note (only when live still holds the exact 2 Nov text)
	list( $opid, $ov ) = ec_orchid_row();
	if ( $apply && $opid && EC_ORCHID['old'] === $ov ) {
		global $wpdb; $ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', array( EC_ORCHID['field'] => EC_ORCHID['new'] ), array( 'post_id' => $opid ) );
		clean_post_cache( $opid ); wp_cache_delete( 'gd_post_' . $opid, 'gd_post' );
		echo "C. Orchid Lakes (#{$opid}) price_notes: " . ( $ok ? 'UPDATED' : 'update FAILED' ) . "\n";
	} else { echo 'C. ' . $plan['C'] . "\n"; }
	// E. Spring Heath #742 (Damon approved 4 Nov; only when live still equals the 4 Nov before-state)
	list( $e, $em, $el ) = ec_742_plan();
	if ( $apply && 'go' === $e ) {
		global $wpdb; $pid = (int) $EC_742['id'];
		$ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', $EC_742['new'], array( 'post_id' => $pid ) );
		$tg = $ok ? wp_set_object_terms( $pid, array( $EC_742['tag_new'] ), 'gd_place_tags', false ) : null;
		clean_post_cache( $pid ); wp_cache_delete( 'gd_post_' . $pid, 'gd_post' );
		echo "E. Spring Heath (#{$pid}) fields: " . ( $ok ? 'UPDATED' : 'update FAILED' ) . ' | tag: ' . ( $ok ? ( is_wp_error( $tg ) ? 'FAILED ' . $tg->get_error_message() : 'set to ' . $EC_742['tag_new'] ) : 'not changed' ) . "\n" . implode( "\n", $el ) . "\n";
	} else { echo 'E. ' . $em . ( $el ? "\n" . implode( "\n", $el ) : '' ) . "\n"; }
	// F. thin venues (0-1 facts): Yoast noindex + live permalinks in ukfd_sm_exclude + ukfd_thin_noindex_ids. Never delete/unpublish.
	list( $fm, $frows ) = ec_thin_plan();
	$f_add = array(); $f_ids = array(); $f_rep = array(); $f_skip = array();
	foreach ( $frows as $r ) {
		if ( empty( $r['ok'] ) ) { $f_skip[] = '#' . $r['id'] . ' ' . $r['why']; continue; }
		$f_ids[] = (int) $r['id'];
		$already = ! empty( $r['noindex'] );
		if ( $apply ) {
			update_post_meta( (int) $r['id'], '_yoast_wpseo_meta-robots-noindex', '1' );
			$f_add[] = $r['url'];
			$f_rep[] = $r['rel'] . ( $already ? ' already noindex, ensured' : ' noindex set' );
		} else {
			$f_rep[] = $r['rel'] . ( $already ? ' already noindex' : ' would noindex' ) . ' + exclude ' . $r['url'];
		}
	}
	if ( $apply ) {
		$cur_ex = (array) get_option( 'ukfd_sm_exclude', array() );
		if ( $f_add ) { update_option( 'ukfd_sm_exclude', array_values( array_unique( array_merge( $cur_ex, $f_add ) ) ), false ); }
		$prev = array_map( 'intval', (array) get_option( 'ukfd_thin_noindex_ids', array() ) );
		update_option( 'ukfd_thin_noindex_ids', array_values( array_unique( array_merge( $prev, $f_ids ) ) ), false );
		echo 'F. thin venues APPLY: ' . count( $f_ids ) . ' noindexed (published kept); exclude now ' . count( (array) get_option( 'ukfd_sm_exclude', array() ) ) . '; ukfd_thin_noindex_ids saved' . ( $f_skip ? '; skipped ' . implode( ', ', $f_skip ) : '' ) . "\n   " . implode( "\n   ", array_slice( $f_rep, 0, 8 ) ) . ( count( $f_rep ) > 8 ? "\n   ... +" . ( count( $f_rep ) - 8 ) . ' more' : '' ) . "\n";
	} else {
		echo 'F. ' . $fm . ( $f_skip ? '; skipped ' . implode( ', ', $f_skip ) : '' ) . "\n   " . implode( "\n   ", array_slice( $f_rep, 0, 5 ) ) . ( count( $f_rep ) > 5 ? "\n   ... +" . ( count( $f_rep ) - 5 ) . ' more' : '' ) . "\n";
	}
	if ( $apply ) { echo 'D. ' . ec_flush_all() . "\n"; list( $c, $h ) = ec_get( '/' . EC_FIRST['slug'] . '/' ); echo "   /" . EC_FIRST['slug'] . "/ HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors ' . ec_phperr( $h ) . "\n"; }
	else { echo "D. would clear ukfd transients + cache files, Yoast sitemap cache, WP Super Cache\n"; }
	echo 'flags (not touched): ' . ec_flags() . "\n";
	echo $apply ? "NEXT: step=verify&part=1\n" : "NEXT: step=data&apply=1 (after deploy)\n"; exit;
}
if ( 'verify' === $step ) {
	$ok = array(); $no = array();
	$t = function ( $cond, $label ) use ( &$ok, &$no ) { if ( $cond ) { $ok[] = $label; } else { $no[] = $label; } };
	echo '== VERIFY part ' . ( $part ? $part : 'ALL' ) . " ==\ntheme " . ec_ver( $cur ) . ' | mu-plugin ' . ( EC_MUSHA === ec_mush() ? 'new' : 'NOT new' ) . "\n";
	if ( ec_part( 1 ) ) { // pages and wording
		$t( EC_VER === ec_ver( $cur ), 'theme is ' . EC_VER );
		list( $c, $h ) = ec_get( '/' ); $t( 200 === $c && ec_clean( $h ), "home HTTP {$c} clean" ); $t( ec_home_counts( $h ) == EC_NEW, 'home stay counts ' . ec_cstr( ec_home_counts( $h ) ) );
		list( $c, $h ) = ec_get( '/' . EC_FIRST['slug'] . '/' ); $t( 200 === $c && ec_clean( $h ) && false === strpos( $h, '[ukfd_first_lake]' ) && false === strpos( ec_robots( $h ), 'noindex' ), "/first-carp-lake-under-10/ HTTP {$c}, shortcode rendered, indexable" );
		list( $c, $h ) = ec_get( '/guides/carp-fishing-lodges-cabins-cottages/' ); $d = ec_desc( $h );
		$t( 200 === $c && ec_clean( $h ) && (bool) preg_match( '/^\d+ UK carp venues with somewhere to stay on site: \d+ with lodges or cabins, \d+ with cottages \(\d+ also have lodges\), \d+ with pods or statics only\.$/', $d ), "lodges guide meta: {$d}" );
		$t( (bool) preg_match( '#<meta property="og:description" content="' . preg_quote( esc_attr( $d ), '#' ) . '"#', $h ), 'lodges guide og:description matches meta' );
		$cu = ec_vurl( 'chiddingstone-castle-lake' ); list( $c, $h ) = $cu ? ec_get( $cu ) : array( 0, '' ); $tx = ec_txt( $h );
		$t( 200 === $c && ec_clean( $h ) && false !== strpos( $tx, '£10 (up to 2 rods)' ) && false !== strpos( $tx, 'Day ticket (up to 2 rods)' ), "Chiddingstone venue page HTTP {$c}: £10 (up to 2 rods)" );
		list( $c, $h ) = ec_get( '/location/england/kent/' ); $tx = preg_replace( '/\s+/', ' ', ec_txt( $h ) );
		$t( 200 === $c && ec_clean( $h ) && false !== strpos( $tx, 'Chiddingstone Castle Lake £10 (up to 2 rods)' ) && (bool) preg_match( '/Shorne[^£]{0,60}£6 \(1 rod\)/u', $tx ), "Kent hub HTTP {$c}: Chiddingstone (up to 2 rods), Shorne (1 rod)" );
		list( $c, $h ) = ec_get( '/cheapest-carp-day-tickets/' ); $t( 200 === $c && ec_clean( $h ) && false !== strpos( preg_replace( '/\s+/', ' ', ec_txt( $h ) ), 'Chiddingstone Castle Lake £10 (up to 2 rods)' ), "cheapest page HTTP {$c}: Chiddingstone (up to 2 rods)" );
		$sh = get_permalink( (int) $EC_742['id'] ); list( $c, $h ) = $sh ? ec_get( wp_make_link_relative( $sh ) ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ) && false !== stripos( ec_txt( $h ), 'no walk-ups' ) && false !== stripos( ec_txt( $h ), 'up to two dogs' ) && false !== stripos( ec_txt( $h ), 'cabin guests only (up to 2, small charge)' ), "Spring Heath #742 HTTP {$c}, no walk-ups + conditional dogs chip shown" ); $t( preg_match( '/Father and son \(under 16\)\s*£15/u', ec_txt( $h ) ) && false === stripos( ec_txt( $h ), 'Concession ticket' ), 'Spring Heath #742 price row: Father and son (under 16) £15, no Concession ticket' );
		$ou = ec_vurl( EC_ORCHID['slug'] ); list( $c, $h ) = $ou ? ec_get( $ou ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ) && ! preg_match( '/\bTBC\b/', ec_txt( $h ) ), "Orchid Lakes HTTP {$c}, no TBC" );
		list( $c, $h ) = ec_get( '/report-a-change/?venue=' . EC_ORCHID['id'] ); $t( 200 === $c && ec_clean( $h ) && false !== strpos( ec_txt( $h ), '18 or over. See our privacy notice' ), "report form HTTP {$c}: 18+ line" );
		list( $c, $h ) = ec_get( '/privacy-policy/' ); $t( 200 === $c && ! preg_match( '/\bTBC\b/', ec_txt( $h ) ), "privacy HTTP {$c}, no TBC" );
	}
	if ( ec_part( 2 ) ) { // hidden features + sitemap + thin
		$t( ec_flags_off(), 'flags off: ' . ec_flags() );
		foreach ( array( '/for-venues/', '/for-venues/badge/' ) as $p ) { list( $c, $h, $err, $loc ) = ec_get( $p ); $t( 404 === $c && ! $loc, "{$p} HTTP {$c} loc '" . $loc . "' (want 404, no redirect)" ); }
		$vu = ec_vurl( 'chiddingstone-castle-lake' ); list( $c, $h ) = $vu ? ec_get( $vu ) : array( 0, '' ); $t( false === strpos( $h, 'for-venues' ) && false === stripos( $h, 'uf-claim' ), 'venue page: no for-venues link, no claim box' );
		$bw = ec_vurl( 'badgers-wood' ); list( $c, $h ) = $bw ? ec_get( $bw ) : array( 0, '' ); $t( 200 === $c && ec_clean( $h ), "Badgers Wood still HTTP {$c} (badge must not hijack it)" );
		$ann = get_permalink( 1384 ); list( $c, $h ) = $ann ? ec_get( wp_make_link_relative( $ann ) ) : array( 0, '' ); $t( 200 === $c && false !== stripos( ec_robots( $h ), 'noindex' ), 'thin sample Annbank #1384 HTTP ' . $c . ' robots ' . ec_robots( $h ) );
		$t( 200 === $c && false !== strpos( $h, 'uf-gapline' ) && false !== strpos( ec_txt( $h ), "Some details aren't listed yet" ) && false === strpos( $h, 'id="commentform"' ), 'Annbank: short gapline shown, no empty review form (1.6.69)' );
		$ok2 = ec_vurl( 'oak-spring-lake' ); list( $c2, $h2 ) = $ok2 ? ec_get( $ok2 ) : array( 0, '' ); $t( 200 === $c2 && ec_clean( $h2 ) && false === strpos( $h2, 'id="commentform"' ), "Oak Spring Lake HTTP {$c2}, no empty review form" );
		$thin_saved = array_map( 'intval', (array) get_option( 'ukfd_thin_noindex_ids', array() ) ); $t( ! array_diff( array_map( 'intval', EC_THIN_IDS ), $thin_saved ), 'ukfd_thin_noindex_ids has all 24 ids' );
		list( $c, $h ) = ec_get( '/sitemap_index.xml', false ); preg_match_all( '#<loc>([^<]+)</loc>#', $h, $m ); $all = array(); $want = array_map( 'untrailingslashit', ec_sm_urls() );
		foreach ( $m[1] as $sm ) { list( $sc, $sb ) = ec_get( wp_make_link_relative( html_entity_decode( $sm ) ), false ); preg_match_all( '#<url>\s*<loc>([^<]+)</loc>#', $sb, $mm ); foreach ( $mm[1] as $u ) { $all[] = untrailingslashit( html_entity_decode( $u ) ); } }
		$left = array_intersect( $want, $all ); list( $fc ) = array( in_array( untrailingslashit( home_url( '/' . EC_FIRST['slug'] . '/' ) ), $all, true ) );
		$t( 200 === $c && count( $m[1] ) > 0 && ! $left, 'sitemap: ' . count( $m[1] ) . ' sitemaps, ' . count( $all ) . ' URLs, trimmed URLs still listed: ' . count( $left ) );
		$t( $fc, 'sitemap lists /first-carp-lake-under-10/' );
		$thin_u = $ann ? untrailingslashit( $ann ) : ''; $t( $thin_u && ! in_array( $thin_u, $all, true ), 'sitemap omits thin Annbank #1384' );
	}
	if ( ec_part( 3 ) ) { // prelive-check, database + templates + code (same checks as wp ukfd prelive-check)
		if ( ! function_exists( 'ukfd_prelive_scan' ) ) { $t( false, 'ukfd_prelive_scan() missing' ); }
		else { list( $f, $w ) = ukfd_prelive_scan( false ); foreach ( $w as $x ) { echo '   off, not shown: ' . implode( '  ', $x ) . "\n"; } foreach ( $f as $x ) { echo '   FAIL ' . implode( '  ', $x ) . "\n"; } $t( ! $f, 'prelive-check (db, venue data, templates, code): ' . count( $f ) . ' TBC shown, ' . count( $w ) . ' in features that are off' ); }
	}
	if ( ec_part( 4 ) ) { // prelive-check, rendered pages
		if ( ! function_exists( 'ukfd_prelive_scan' ) ) { $t( false, 'ukfd_prelive_scan() missing' ); }
		else { list( $f, $w, $n ) = ukfd_prelive_scan( true ); foreach ( $f as $x ) { echo '   FAIL ' . implode( '  ', $x ) . "\n"; } $t( ! $f && $n > 0, "prelive-check full (incl. {$n} rendered pages and guides): " . count( $f ) . ' TBC shown' ); }
	}
	foreach ( $ok as $x ) { echo "OK  {$x}\n"; } foreach ( $no as $x ) { echo "NO  {$x}\n"; }
	echo ( ! $no ? 'ALL OK (part ' . ( $part ? $part : 'ALL' ) . ")\n" : "SOME CHECKS FAILED: stop and report (rollback: step=rollback dry run, then rollback&apply=1)\n" ) . ( $part && $part < 4 ? 'NEXT: step=verify&part=' . ( $part + 1 ) : 'NEXT: step=cleanup' ) . "\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";
