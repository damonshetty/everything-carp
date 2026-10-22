<?php
/* Everything Carp: one-off update ukfd-child 1.6.30 -> 1.6.31 (INDEX: /location/ area pages canonical to themselves + in the sitemaps,
   /places/ area twins canonical to /location/ + out of sitemaps; tag + category/town combos noindex + out of sitemaps, category+nation/county
   kept with 5+ venues; empty topic pages out of the page sitemap; homepage 'Carp fishing by county'; venue town + county links).
   Built 22 Oct 2026 (Damon: back up and deploy). Token-protected (404 without it). THEME CODE ONLY: never replaces or edits
   the DB, Yoast entries, Dan's homepage settings or any IndexNow option (verify only reads them).
   Upload next to this file (WordPress root, "public"): ukfd-child-1.6.31.zip (sha256 __TSHA__).
   Steps (?t=TOKEN&step=...):
     check     dry run: live theme (must be 1.6.30), zip sha256, page cache, Yoast, IndexNow option, environment type.
     backup    full DB dump (gz) + .htaccess copy to ../ec-db-backups (outside the web root), prints sha256.
     download  downloads the latest DB backup.
     deploy    needs a backup < 2h old. Theme swap (old kept as themes/ukfd-child-bak-<stamp>), zip deleted, ukfd_ transients
               and the WP Super Cache page cache emptied. wp-content/wp-cache-config.php (copy kept in ../ec-db-backups; rollback
               puts it back): rejected URI '/location/' -> '/location/near/' + '/location/?$'; any Googlebot/Bingbot user agent block removed.
     verify    1.6.29 checks 1-15 + 16 every town/county path in the search index and every /location/ or /places/ area URL in the
               sitemaps exists (no 404 town URLs) + guessed URLs 301 to the real town page + 17 trout-only venues out of the search index and
               sitemaps (carp + trout kept) + 18 Rutland/Yeovil/Rutland Water/West Lothian pages
               + 19 Yeovil says '1 fishing venue in Yeovil'; no '1 fishing venues' / '1 venues' on sampled pages
               + 20 canonicals (/location/ self, /places/ twins -> /location/) + 21 sitemap contents (no tags, no category+town,
               category combos 5+, no /places/ area twins, no noindexed/empty topic pages, /location/ present; every non-venue URL
               200 + indexable + self-canonical) + 22 homepage county links + 23 Googlebot gets the page cache
               + 24 /location/ town/county/nation pages cached on 2nd hit, near-me/GPS/base not cached, cache emptied on venue change.
               + 25 internal links: /location/ pages (and the Warrington /places/ twin) link no unfiltered /places/ area twin or category+town combo.
     rollback  dry run; &apply=1 puts the old theme back from the bak folder and empties the page cache.
     cleanup   deletes the zip, ec-hayles-2610.php (if present) and this runner (backups kept).
   Refuses to run 6 hours after upload. */
$EC_TOKEN_SHA = '__TOKEN__'; // sha256 of the token; the token itself is not in this file
const EC_TZIP = 'ukfd-child-1.6.31.zip';
const EC_TSHA = '__TSHA__';
const EC_VER = '1.6.31';
const EC_FROM = '1.6.30';
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN_SHA, hash( 'sha256', (string) $_GET['t'] ) ) ) { http_response_code( 404 ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $ec_themes = $dir . '/wp-content/themes'; $cur = $ec_themes . '/ukfd-child';
$tzip = $dir . '/' . EC_TZIP; $bdir = dirname( $dir ) . '/ec-db-backups'; $ht = $dir . '/.htaccess';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
$apply = isset( $_GET['apply'] ) && '1' === (string) $_GET['apply'];
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_gone() { global $tzip; echo basename( $tzip ) . ': ' . ( is_file( $tzip ) ? ( @unlink( $tzip ) ? 'deleted' : 'delete FAILED' ) : 'already gone' ) . "\n"; $hy = __DIR__ . '/ec-hayles-2610.php'; echo 'ec-hayles-2610.php: ' . ( is_file( $hy ) ? ( @unlink( $hy ) ? 'deleted' : 'delete FAILED' ) : 'not present' ) . "\n"; echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_ver( $d ) { $s = @file_get_contents( $d . '/style.css' ); return $s && preg_match( '/^Version:\s*(\S+)/m', $s, $m ) ? $m[1] : '?'; }
function ec_latest_backup() { global $bdir; $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) { return ''; } sort( $f ); return end( $f ); }
function ec_backup_fresh() { $f = ec_latest_backup(); return $f && ( time() - filemtime( $f ) ) <= 7200 ? $f : ''; }
function ec_zipok( $z, $sha ) { return is_file( $z ) ? ( hash_equals( $sha, hash_file( 'sha256', $z ) ) ? 'sha256 OK' : 'sha256 MISMATCH' ) : 'missing'; }
function ec_get( $path, $nocache = true ) {
	$u = $nocache ? add_query_arg( 'ecv', time(), home_url( $path ) ) : ( preg_match( '#^https?://#', $path ) ? $path : home_url( $path ) );
	$r = wp_remote_get( $u, array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0, 'headers' => array( 'User-Agent' => 'Mozilla/5.0 (EC verify)', 'Accept' => 'text/html,image/webp,*/*' ) ) );
	return is_wp_error( $r ) ? array( 0, '', $r->get_error_message() ) : array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), '' );
}
function ec_stamp( $h ) { return preg_match( '#<!-- Cached page generated by WP-Super-Cache on ([0-9: -]+) -->#', $h, $m ) ? $m[1] : ''; }
function ec_gbp0( $h ) { return preg_match( '#£0(?:\.00)?(?![\d.])#u', $h ) ? 'FOUND' : 'none'; }
function ec_phperr( $h ) { return preg_match( '#<b>(Fatal error|Warning|Parse error)</b>#', $h ) ? 'FOUND' : 'none'; }
function ec_ok( $b ) { return $b ? 'OK' : 'NO'; }
function ec_sidx_files() { $n = 0; foreach ( (array) glob( WP_CONTENT_DIR . '/cache/ukfd/sidx-*.php' ) as $f ) { if ( is_file( $f ) ) { $n++; } } return $n; }
function ec_flush() { global $wpdb; foreach ( (array) glob( WP_CONTENT_DIR . '/cache/ukfd/sidx-*.php' ) as $f ) { @unlink( $f ); } if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); } if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); } $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ukfd\_%' OR option_name LIKE '\_transient\_timeout\_ukfd\_%'" ); }
function ec_sc_files() { $d = WP_CONTENT_DIR . '/cache/supercache'; if ( ! is_dir( $d ) ) { return 0; } $n = 0; foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ) ) as $f ) { if ( $f->isFile() && $f->getPathname() !== $d . '/index.html' ) { $n++; } } return $n; }
function ec_pagecache_flush() { if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); } clearstatcache(); return ec_sc_files(); }
function ec_state( $k = null, $v = null ) { global $bdir; $f = $bdir . '/ec-1631-state.json'; $s = is_file( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); if ( null !== $v ) { $s[ $k ] = $v; @file_put_contents( $f, wp_json_encode( $s, JSON_PRETTY_PRINT ) ); } return null === $k ? $s : ( $s[ $k ] ?? '' ); }
function ec_ld( $h ) { $o = array(); preg_match_all( '#<script[^>]*application/ld\+json[^>]*>(.*?)</script>#s', $h, $m ); foreach ( $m[1] as $j ) { $d = json_decode( trim( $j ), true ); if ( null === $d ) { $o[] = 'PARSE_ERROR'; continue; } $items = isset( $d['@graph'] ) ? $d['@graph'] : ( isset( $d[0] ) ? $d : array( $d ) ); foreach ( $items as $i ) { $o[] = $i; } } return $o; }
function ec_crumbs( $h ) { $bl = array(); $perr = 0; foreach ( ec_ld( $h ) as $i ) { if ( 'PARSE_ERROR' === $i ) { $perr++; continue; } if ( in_array( 'BreadcrumbList', (array) ( $i['@type'] ?? array() ), true ) ) { $bl[] = $i; } } return array( $bl, $perr ); }
function ec_robots( $h ) { return preg_match( '#<meta name=["\']robots["\'] content=["\']([^"\']*)#', $h, $m ) ? $m[1] : ''; }
function ec_titles( $h ) { preg_match_all( '#<title[^>]*>(.*?)</title>#is', $h, $m ); return array_map( function ( $t ) { return trim( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) ); }, $m[1] ); }
function ec_meta( $h, $p ) { return preg_match( '#<meta[^>]+(?:property|name)=["\']' . preg_quote( $p, '#' ) . '["\'][^>]*content=["\']([^"\']*)#i', $h, $m ) ? trim( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) : ''; }
function ec_in_state() { $raw = get_option( 'ukfd_indexnow_on', null ); $on = '1' === (string) $raw; return array( $on, null === $raw ? 'not set (= OFF)' : ( $on ? 'ON' : 'OFF (' . var_export( $raw, true ) . ')' ) ); }
function ec_ua_hit( $list ) { $o = array(); foreach ( (array) $list as $e ) { $e = (string) $e; if ( '' !== $e && ( false !== stripos( 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', $e ) || false !== stripos( 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)', $e ) ) ) { $o[] = $e; } } return $o; }
function ec_wpsc_cfg() { return WP_CONTENT_DIR . '/wp-cache-config.php'; }
function ec_wpsc_list( $var ) { return isset( $GLOBALS[ $var ] ) && is_array( $GLOBALS[ $var ] ) ? $GLOBALS[ $var ] : ( is_file( ec_wpsc_cfg() ) && preg_match( '#^\$' . $var . '\s*=\s*array\s*\(\s*\);#m', (string) file_get_contents( ec_wpsc_cfg() ) ) ? array() : null ); }
function ec_gb_get( $path ) { $r = wp_remote_get( home_url( $path ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0, 'headers' => array( 'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ) ) ); return is_wp_error( $r ) ? array( 0, '' ) : array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ) ); }
function ec_canon( $h ) { preg_match_all( '#<link[^>]+rel=["\']canonical["\'][^>]*href=["\']([^"\']+)#i', $h, $m ); return $m[1]; }
function ec_path( $u ) { return untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) ); }
/* WP Super Cache config: take Googlebot/Bingbot-matching user agents out, and narrow the '/location/' rejected URI to the
   visitor-dependent location URLs only ('/location/near/' = near me / GPS / IP pages, '/location/?$' = bare base that follows the
   visitor's location). One copy of the config is kept in ../ec-db-backups; rollback puts it back. */
const EC_LOC_NEAR = array( '/location/near/', '/location/?$' );
function ec_wpsc_patch( $stamp ) {
	global $bdir;
	$ua = ec_wpsc_list( 'cache_rejected_user_agent' ); $ru = ec_wpsc_list( 'cache_rejected_uri' ); $msg = array();
	$hit = $ua ? ec_ua_hit( $ua ) : array(); $loc = is_array( $ru ) && in_array( '/location/', $ru, true );
	if ( ! $hit && ! $loc ) { return 'WP Super Cache config unchanged (no Googlebot/Bingbot user agent block, no /location/ URI block)'; }
	$cf = ec_wpsc_cfg(); $copy = $bdir . '/wp-cache-config-before-1631-' . $stamp . '.php.txt';
	if ( ! @copy( $cf, $copy ) ) { return 'WP Super Cache config: could not copy it, left UNCHANGED'; }
	$txt = (string) file_get_contents( $cf ); $new = $txt;
	if ( $hit ) { $keep = array_values( array_diff( $ua, $hit ) ); $rep = '$cache_rejected_user_agent = ' . str_replace( "\n", ' ', var_export( $keep, true ) ) . ';'; $new = preg_replace_callback( '#^\$cache_rejected_user_agent\s*=\s*array\s*\(.*?\);[ \t]*$#ms', function () use ( $rep ) { return $rep; }, $new, 1 ); $msg[] = 'user agents: took out ' . implode( ', ', $hit ); }
	if ( $loc ) { $nru = array(); foreach ( $ru as $e ) { if ( '/location/' === $e ) { foreach ( EC_LOC_NEAR as $n ) { $nru[] = $n; } } else { $nru[] = $e; } } $nru = array_values( array_unique( $nru ) ); $rep2 = '$cache_rejected_uri = ' . str_replace( "\n", ' ', var_export( $nru, true ) ) . ';'; $new = preg_replace_callback( '#^\$cache_rejected_uri\s*=\s*array\s*\(.*?\);[ \t]*$#ms', function () use ( $rep2 ) { return $rep2; }, $new, 1 ); $msg[] = "rejected URI '/location/' -> '" . implode( "', '", EC_LOC_NEAR ) . "'"; }
	if ( ! $new || $new === $txt ) { return 'WP Super Cache config: rewrite matched nothing, left UNCHANGED'; }
	$tmp = $cf . '.ec-new'; if ( false === @file_put_contents( $tmp, $new ) ) { return 'WP Super Cache config: could not write, left UNCHANGED'; }
	$lint = true; try { token_get_all( $new, TOKEN_PARSE ); } catch ( \Throwable $e ) { $lint = false; }
	if ( ! $lint || ! @rename( $tmp, $cf ) ) { @unlink( $tmp ); return 'WP Super Cache config: new file failed php -l or rename, left UNCHANGED'; }
	ec_state( 'wpsc_copy', basename( $copy ) ); if ( function_exists( 'opcache_invalidate' ) ) { @opcache_invalidate( $cf, true ); }
	return 'WP Super Cache config: ' . implode( ' | ', $msg ) . ' (copy ' . basename( $copy ) . ')';
}
function ec_cfg_file_list( $var ) { $f = (string) @file_get_contents( ec_wpsc_cfg() ); if ( ! preg_match( '#^\$' . $var . '\s*=\s*array\s*\((.*?)\);#ms', $f, $m ) ) { return null; } preg_match_all( "#'((?:[^'\\\\]|\\\\.)*)'\s*(?:,|$)#", $m[1], $mm ); $o = array(); foreach ( $mm[1] as $v ) { if ( ! preg_match( '#^\d+$#', $v ) ) { $o[] = stripslashes( $v ); } } return $o; }
const EC_PAGES = array( '/', '/places/orchid-lakes/', '/places/oak-spring-lake/', '/places/rib-valley-fishing-lakes/', '/places/linear-fisheries/' );

if ( time() - filemtime( __FILE__ ) > 6 * 3600 ) { echo "Expired (over 6 hours old).\n"; ec_gone(); exit; }
if ( 'download' !== $step && 'cleanup' !== $step ) { require $dir . '/wp-load.php'; }

if ( 'check' === $step ) {
	echo "== CHECK (dry run, nothing changed) ==\nPHP " . PHP_VERSION . ' | ZipArchive ' . ( class_exists( 'ZipArchive' ) ? 'yes' : 'NO' ) . ' | environment: ' . wp_get_environment_type() . "\n";
	$tv = ec_ver( $cur );
	echo "1. THEME live {$tv} | expected " . EC_FROM . ': ' . ( EC_FROM === $tv ? 'OK' : ( EC_VER === $tv ? 'already ' . EC_VER : 'NO' ) ) . "\n";
	echo '   ' . EC_TZIP . ': ' . ec_zipok( $tzip, EC_TSHA ) . ' | themes writable: ' . ( is_writable( $ec_themes ) ? 'yes' : 'NO' ) . "\n";
	echo '2. PAGE CACHE: WP Super Cache ' . ( function_exists( 'wp_cache_clear_cache' ) ? 'loaded' : 'NOT loaded' ) . ' | cached pages now: ' . ec_sc_files() . ' | Yoast: ' . ( defined( 'WPSEO_VERSION' ) ? WPSEO_VERSION : 'not active' ) . "\n";
	list( , $ins ) = ec_in_state(); echo "3. IndexNow option: {$ins} | key stored: " . ( '' !== (string) get_option( 'ukfd_indexnow_key', '' ) ? 'yes' : 'no' ) . "\n4. PAGES now\n";
	foreach ( EC_PAGES as $u ) { list( $c, $h ) = ec_get( $u ); $t = ec_titles( $h ); echo sprintf( "   %-36s HTTP %d | titles %d | %s\n", $u, $c, count( $t ), $t ? $t[0] : '-' ); }
	$b = ec_latest_backup(); echo '5. latest backup: ' . ( $b ? basename( $b ) . ' (' . round( ( time() - filemtime( $b ) ) / 60 ) . ' min old)' : 'none' ) . "\n";
	$ua = ec_wpsc_list( 'cache_rejected_user_agent' ); $ru = ec_wpsc_list( 'cache_rejected_uri' ); global $wp_cache_clear_on_post_edit, $cache_max_time;
	echo '7. WP SUPER CACHE rejected user agents: ' . ( null === $ua ? 'could not read' : ( $ua ? implode( ', ', $ua ) : 'none' ) ) . ' | would match Googlebot/Bingbot: ' . ( $ua && ec_ua_hit( $ua ) ? implode( ', ', ec_ua_hit( $ua ) ) . ' (deploy takes them out)' : 'no' ) . ' | /location/ in rejected URIs: ' . ( $ru && in_array( '/location/', $ru, true ) ? 'yes (deploy narrows it to ' . implode( ' ', EC_LOC_NEAR ) . ')' : 'no' ) . ' | clear cache on post edit: ' . ( ! empty( $wp_cache_clear_on_post_edit ) ? 'yes' : 'NO' ) . ' | max age ' . (int) $cache_max_time . "s\n";
	echo '6. ec-hayles-2610.php present: ' . ( is_file( $dir . '/ec-hayles-2610.php' ) ? 'yes (cleanup deletes it)' : 'no' ) . "\n";
	echo "\nOrder: backup -> download -> deploy -> verify -> cleanup\n"; exit;
}
if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$st = gmdate( 'Ymd-His' ); $file = $bdir . '/live-' . $st . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before theme 1.6.31 (indexing: canonicals, sitemaps, combos)\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) { $vals = array(); foreach ( $row as $x ) { $vals[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; } gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $vals ) . ");\n" ); $rows++; }
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	if ( is_file( $ht ) ) { @copy( $ht, $bdir . '/htaccess-at-backup-' . $st . '.txt' ); }
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) ); readfile( $f ); exit;
}
if ( 'deploy' === $step ) {
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	if ( EC_FROM !== ec_ver( $cur ) ) { exit( 'ERROR: live theme is ' . ec_ver( $cur ) . ', expected ' . EC_FROM . ". Nothing changed.\n" ); }
	if ( 'sha256 OK' !== ec_zipok( $tzip, EC_TSHA ) ) { exit( "ERROR: zip missing or sha256 mismatch. Nothing changed.\n" ); }
	if ( ! is_writable( $ec_themes ) ) { exit( "ERROR: themes folder not writable. Nothing changed.\n" ); }
	$z = new ZipArchive(); if ( true !== $z->open( $tzip ) ) { exit( "ERROR: cannot open zip. Nothing changed.\n" ); }
	for ( $i = 0; $i < $z->numFiles; $i++ ) { $n = $z->getNameIndex( $i ); if ( 0 !== strpos( $n, 'ukfd-child/' ) || false !== strpos( $n, '..' ) ) { exit( "ERROR: unexpected entry $n. Nothing changed.\n" ); } }
	$stamp = gmdate( 'Ymd-His' ); $tmp = $ec_themes . '/ec-new-' . $stamp;
	if ( ! @mkdir( $tmp, 0755 ) || ! $z->extractTo( $tmp ) ) { exit( "ERROR: extract failed. Live theme unchanged.\n" ); }
	$z->close();
	if ( EC_VER !== ec_ver( $tmp . '/ukfd-child' ) ) { exit( 'ERROR: extracted version is not ' . EC_VER . ". Live theme unchanged.\n" ); }
	$bak = $ec_themes . '/ukfd-child-bak-' . $stamp;
	if ( ! @rename( $cur, $bak ) ) { exit( "ERROR: could not move the old theme aside. Nothing changed.\n" ); }
	if ( ! @rename( $tmp . '/ukfd-child', $cur ) ) { @rename( $bak, $cur ); exit( "ERROR: swap failed; old theme restored. Nothing changed.\n" ); }
	@rmdir( $tmp ); ec_state( 'theme_bak', basename( $bak ) ); ec_state( 'deployed_at', time() );
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	$uamsg = ec_wpsc_patch( $stamp );
	@unlink( $tzip ); ec_flush(); $left = ec_pagecache_flush();
	list( $c, $h ) = ec_get( '/' ); echo $uamsg . "\n";
	echo 'OK live theme now ' . ec_ver( $cur ) . "\nold theme kept as wp-content/themes/" . basename( $bak ) . "\nzip deleted, ukfd_ caches cleared | search index cache emptied: " . ( 0 === ec_sidx_files() && false === get_transient( 'ukfd_search_index' ) ? 'OK (0 left)' : 'NO' ) . " | page cache emptied: " . ( function_exists( 'wp_cache_clear_cache' ) ? ( 0 === $left ? 'OK (0 cached pages left)' : "NO ({$left} left)" ) : 'WP Super Cache not loaded' ) . "\nhomepage HTTP {$c}, GBP 0: " . ec_gbp0( $h ) . ', PHP errors: ' . ec_phperr( $h ) . "\nNEXT: step=verify\n"; exit;
}
if ( 'verify' === $step ) {
	$all = true; echo "== VERIFY ==\n";
	$tv = ec_ver( $cur ); $all = $all && EC_VER === $tv; echo "1. THEME {$tv}: " . ec_ok( EC_VER === $tv ) . ' | active stylesheet: ' . get_stylesheet() . "\n";
	$env = wp_get_environment_type(); echo "2. ENVIRONMENT wp_get_environment_type() = {$env}" . ( 'production' === $env ? '' : ' (NOTE: not production, so IndexNow would only dry-run if turned on)' ) . "\n";
	list( $on, $ins ) = ec_in_state(); $all = $all && ! $on; echo "3. IndexNow option ukfd_indexnow_on: {$ins}: " . ec_ok( ! $on ) . "\n";
	$k = (string) get_option( 'ukfd_indexnow_key', '' );
	if ( '' !== $k ) { list( $c, $h ) = ec_get( '/' . $k . '.txt', false ); $ok = 200 === $c && trim( $h ) === $k; $all = $all && $ok; echo '4. KEY FILE /' . substr( $k, 0, 6 ) . "….txt HTTP {$c} | body is the key: " . ec_ok( trim( $h ) === $k ) . ' | ' . ec_ok( $ok ) . "\n"; }
	else { $probe = '/' . bin2hex( random_bytes( 16 ) ) . '.txt'; list( $c ) = ec_get( $probe, false ); $ok = 404 === $c; $all = $all && $ok; echo "4. KEY FILE: no key stored yet (made only when IndexNow is turned on) | route loaded: " . ec_ok( function_exists( 'ukfd_in_key' ) ) . " | random .txt probe HTTP {$c} (want 404): " . ec_ok( $ok ) . "\n"; $all = $all && function_exists( 'ukfd_in_key' ); }
	echo '5. NEW CODE loaded: freshness ' . ec_ok( function_exists( 'ukfd_in_is_production' ) ) . ' | hourly scan scheduled: ' . ( wp_next_scheduled( 'ukfd_fr_scan' ) ? 'yes' : 'not yet (scheduled on next page load)' ) . "\n6. PAGES (fresh, then cached copy)\n";
	foreach ( EC_PAGES as $u ) {
		foreach ( array( 'fresh' => true, 'cached' => false ) as $lab => $nc ) {
			list( $c, $h ) = ec_get( $u, $nc ); if ( ! $nc ) { list( $c, $h ) = ec_get( $u, false ); }
			$t = ec_titles( $h ); $len = $t ? mb_strlen( $t[0], 'UTF-8' ) : 0; $tok = 1 === count( $t ) && '' !== $t[0] && $len <= 60;
			$isv = 0 === strpos( $u, '/places/' ); $og = ec_meta( $h, 'og:title' ); $tw = ec_meta( $h, 'twitter:title' );
			if ( $isv ) { $tok = $tok && false !== strpos( $og, 'Everything Carp' ); }
			$abt = ! $isv || ( false !== strpos( $h, 'uf-box uf-about' ) && false !== strpos( $h, 'class="uf-abody" id="uf-abody"' ) && false !== strpos( $h, 'class="uf-amore"' ) && false !== strpos( $h, 'aria-controls="uf-abody"' ) ); $tok = $tok && $abt;
			$ok = 200 === $c && $tok && 'none' === ec_gbp0( $h ) && 'none' === ec_phperr( $h ); $all = $all && $ok;
			echo sprintf( "   %-36s %-6s HTTP %d | <title> x%d (%d chars) %s | GBP 0 %s | PHP err %s | %s\n", $u, $lab, $c, count( $t ), $len, $t ? '"' . $t[0] . '"' : '-', ec_gbp0( $h ), ec_phperr( $h ), ec_ok( $ok ) );
			if ( $isv ) { echo '        og:title ' . ( '' !== $og ? '"' . $og . '"' : '-' ) . ' (Everything Carp: ' . ec_ok( false !== strpos( $og, 'Everything Carp' ) ) . ') | twitter:title ' . ( '' !== $tw ? '"' . $tw . '"' : '- (falls back to og)' ) . ' | About Read more wrapper: ' . ec_ok( $abt ) . "\n"; }
		}
	}
	list( $c, $h ) = ec_get( '/location/england/cheshire/warrington/' ); $ok = 200 === $c && false !== strpos( $h, 'Near Warrington' ) && 'none' === ec_phperr( $h ) && 'none' === ec_gbp0( $h ); $all = $all && $ok;
	echo "8. NEARBY /location/england/cheshire/warrington/ (fresh) HTTP {$c} | 'Near Warrington' section: " . ec_ok( false !== strpos( $h, 'Near Warrington' ) ) . ' | GBP 0 ' . ec_gbp0( $h ) . ' | PHP err ' . ec_phperr( $h ) . ' | ' . ec_ok( $ok ) . "\n";
	list( $c, $h ) = ec_get( '/places/orchid-lakes/' ); $ok = 200 === $c && false !== strpos( $h, 'website on 30 September' ); $all = $all && $ok;
	echo "9. SUMMARY /places/orchid-lakes/ (fresh) HTTP {$c} | 'website on 30 September': " . ec_ok( $ok ) . ' | old \'website in 30 September\' gone: ' . ec_ok( false === strpos( $h, 'website in 30 September' ) ) . "\n";
	$I = function_exists( 'ukfd_search_index' ) ? ukfd_search_index() : array(); $wn = -1; $wi = -1;
	foreach ( (array) ( $I['a'] ?? array() ) as $i => $e ) { if ( 'warrington' === strtolower( (string) $e[0] ) && isset( $I['an'][ $i ] ) ) { $wn = (int) $I['an'][ $i ]; $wi = $i; break; } }
	$ok = $wn >= 30 && $wn <= 70; $all = $all && $ok;
	echo "10. SEARCH INDEX Warrington town row #{$wi}: nearby count {$wn} (want ~48): " . ec_ok( $ok ) . ' | index version ' . ( $I['v'] ?? '-' ) . "\n";
	list( $c, $h ) = ec_get( '/location/england/cheshire/warrington/' ); $ok = 200 === $c && false !== strpos( $h, '"near":' ); $all = $all && $ok;
	echo "11. TOWN MAP Warrington has nearby map pins (\"near\" in map data): " . ec_ok( $ok ) . "\n";
	list( $c, $h ) = ec_get( '/location/england/cheshire/warrington/' ); $tx = preg_replace( '/\s+/', ' ', wp_strip_all_tags( $h ) );
	$a = (bool) preg_match( '/We list 2 fishing venues in Warrington, Cheshire, and (\d+) more within 10 miles\./', $tx, $m1 ); $b = (bool) preg_match( '/2 venues in Warrington, plus (\d+) more within 10 miles/', $tx, $m2 );
	$ok = 200 === $c && $a && $b && $m1[1] === $m2[1] && $m1[1] == $wn && false === strpos( $tx, 'We list 2 venues near Warrington' ); $all = $all && $ok;
	echo "13. TOWN INTRO Warrington: intro 'and N more within 10 miles' " . ec_ok( $a ) . ' (N=' . ( $m1[1] ?? '-' ) . ') | count line \'plus N more\' ' . ec_ok( $b ) . ' (N=' . ( $m2[1] ?? '-' ) . ") | same as search index {$wn} | old 'venues near' wording gone | " . ec_ok( $ok ) . "\n";
	list( $c, $h ) = ec_get( '/places/england/cheshire/warrington/' ); $tx = preg_replace( '/\s+/', ' ', wp_strip_all_tags( $h ) );
	$ok = 200 === $c && preg_match( '/We list 2 fishing venues in Warrington, and (\d+) more within 10 miles\./', $tx, $m3 ) && $m3[1] == $wn && 'none' === ec_phperr( $h ); $all = $all && $ok;
	echo "14. PLACES TWIN /places/england/cheshire/warrington/ HTTP {$c} 'and N more within 10 miles' (N=" . ( $m3[1] ?? '-' ) . '): ' . ec_ok( $ok ) . "\n";
	list( $c, $h ) = ec_get( '/search/?geodir_search=1&stype=gd_place&s=Warrington' ); $tx = preg_replace( '/\s+/', ' ', wp_strip_all_tags( $h ) );
	$ok = 200 === $c && preg_match( '/Warrington town page: 2 venues in Warrington, plus (\d+) more within 10 miles\./', $tx, $m4 ) && $m4[1] == $wn && 'none' === ec_phperr( $h ); $all = $all && $ok;
	echo "15. SEARCH 'Warrington' HTTP {$c} 'Warrington town page: 2 venues in Warrington, plus N more' (N=" . ( $m4[1] ?? '-' ) . '): ' . ec_ok( $ok ) . "\n";
	list( $c ) = ec_get( '/sitemap_index.xml' ); echo "12. sitemap_index.xml HTTP {$c}\n";
	// 16. TOWN URLS (1.6.28): index paths + sitemap area URLs exist in the locations table; guessed URLs land on the real town page.
	global $wpdb; $LT = $wpdb->prefix . 'geodir_post_locations';
	$ex = function ( $path ) use ( $wpdb, $LT ) { $p = array_values( array_filter( explode( '/', trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' ) ) ) ); if ( ! in_array( $p[0] ?? '', array( 'location', 'places' ), true ) || count( $p ) < 2 ) { return null; } if ( 'places' === $p[0] && ! in_array( $p[1], array( 'england', 'wales', 'scotland', 'northern-ireland' ), true ) ) { return null; } if ( count( $p ) === 2 ) { return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $LT WHERE country_slug=%s LIMIT 1", $p[1] ) ); } if ( count( $p ) === 3 ) { return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $LT WHERE country_slug=%s AND region_slug=%s LIMIT 1", $p[1], $p[2] ) ); } if ( count( $p ) === 4 && 'page' !== $p[3] ) { return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $LT WHERE country_slug=%s AND region_slug=%s AND city_slug=%s LIMIT 1", $p[1], $p[2], $p[3] ) ); } return null; };
	$bad = array(); $na = 0; foreach ( (array) ( $I['a'] ?? array() ) as $e ) { if ( '' !== (string) ( $e[2] ?? '' ) && 0 === strpos( (string) $e[2], '/location/' ) ) { $na++; if ( false === $ex( $e[2] ) ) { $bad[] = $e[2]; } } }
	$sm = array(); list( $c, $h ) = ec_get( '/sitemap_index.xml', false ); preg_match_all( '#<loc>([^<]+)</loc>#', $h, $mm ); $vids = array(); $nsa = 0;
	foreach ( $mm[1] as $su ) { list( $c2, $h2 ) = ec_get( html_entity_decode( $su ), false ); preg_match_all( '#<loc>([^<]+)</loc>#', $h2, $m2 ); foreach ( $m2[1] as $u ) { $u = html_entity_decode( $u ); $r = $ex( $u ); if ( null !== $r ) { $nsa++; } if ( false === $r ) { $sm[] = $u; } if ( preg_match( '#/places/([^/]+)/?$#', (string) wp_parse_url( $u, PHP_URL_PATH ), $q ) ) { $vids[] = $q[1]; } } }
	$guess = array( '/location/northern-ireland/county-derry-londonderry/coleraine/' => '/location/northern-ireland/county-londonderry/coleraine/', '/location/northern-ireland/county-derry-londonderry/derry-londonderry/' => '/location/northern-ireland/county-londonderry/derry-londonderry/', '/location/northern-ireland/county-londonderry/derry/' => '/location/northern-ireland/county-londonderry/derry-londonderry/', '/location/wales/newport/newport/' => '/location/wales/newport-1/newport-2/', '/location/wales/newport/risca/' => '/location/wales/newport-1/risca/', '/location/wales/cardiff/cardiff/' => '/location/wales/cardiff/cardiff-1/', '/location/wales/swansea/swansea/' => '/location/wales/swansea/swansea-1/', '/location/wales/gwynedd/bethesda/' => '/location/wales/gwynedd/bethesda-1/' );
	$gok = true; $gtx = array(); foreach ( $guess as $g => $want ) { $r = wp_remote_get( home_url( $g ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0 ) ); $loc = (string) wp_remote_retrieve_header( $r, 'location' ); $hit = (int) wp_remote_retrieve_response_code( $r ); $o = 301 === $hit && untrailingslashit( (string) wp_parse_url( $loc, PHP_URL_PATH ) ) === untrailingslashit( $want ); list( $c3 ) = ec_get( $want ); $o = $o && 200 === $c3; $gok = $gok && $o; $gtx[] = basename( untrailingslashit( $g ) ) . ' ' . $hit . '->' . ec_ok( $o ); }
	$ok = ! $bad && ! $sm && $gok && $na > 500; $all = $all && $ok;
	echo "16. TOWN URLS: search-index area paths {$na}, missing " . count( $bad ) . ( $bad ? ' (' . implode( ' ', array_slice( $bad, 0, 5 ) ) . ')' : '' ) . ' | sitemaps ' . count( $mm[1] ) . ", area URLs in them {$nsa}, missing " . count( $sm ) . ( $sm ? ' (' . implode( ' ', array_slice( $sm, 0, 5 ) ) . ')' : '' ) . ' | guessed URLs: ' . implode( ', ', $gtx ) . ' | ' . ec_ok( $ok ) . "\n";
	// 17. TROUT (1.6.29): hide toggle on; no trout-only venue in the search index or sitemaps; carp + trout venues still in the index.
	$hid = function_exists( 'ukfd_trout_hidden_front' ) && ukfd_trout_hidden_front();
	$tid = function_exists( 'ukfd_trout_only_ids' ) ? array_values( array_filter( ukfd_trout_only_ids(), function ( $i ) { return 'publish' === get_post_status( $i ); } ) ) : array(); $tset = array_flip( $tid );
	$ct  = array_map( 'intval', (array) $wpdb->get_col( 'SELECT d.post_id FROM ' . ukfd_table() . " d WHERE d.venue_type = 'trout_fishery' AND d.post_id IN ( SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' )" ) );
	$keep = array_values( array_diff( $ct, $tid ) ); $kset = array_flip( $keep );
	$inx = 0; $kin = 0; $rut = false; foreach ( (array) ( $I['r'] ?? array() ) as $row ) { if ( isset( $tset[ (int) $row[0] ] ) ) { $inx++; } if ( isset( $kset[ (int) $row[0] ] ) ) { $kin++; } if ( 'Rutland Water Trout Fishery' === $row[1] ) { $rut = true; } }
	$tsl = array_flip( array_map( function ( $i ) { return rawurldecode( (string) get_post_field( 'post_name', $i ) ); }, $tid ) ); $insm = 0; foreach ( $vids as $v ) { if ( isset( $tsl[ rawurldecode( $v ) ] ) ) { $insm++; } }
	$ok = $hid && $tid && 0 === $inx && ! $rut && 0 === $insm && $kin === count( $keep ) && count( (array) ( $I['r'] ?? array() ) ) > 1000; $all = $all && $ok;
	echo '17. TROUT-ONLY: hiding on: ' . ( $hid ? 'yes' : 'NO' ) . ' | trout fisheries ' . count( $ct ) . ', also list carp (stay) ' . count( $keep ) . ', trout-only hidden ' . count( $tid ) . " | trout-only in search index {$inx} (want 0) | carp+trout in index {$kin}/" . count( $keep ) . " | 'Rutland Water Trout Fishery' in index: " . ( $rut ? 'YES' : 'no' ) . " | trout-only in sitemaps {$insm} (want 0) | index venue rows " . count( (array) ( $I['r'] ?? array() ) ) . ' | ' . ec_ok( $ok ) . "\n";
	// 18. PAGES (1.6.29): Rutland county page without Rutland Water Trout Fishery; Yeovil town page still lists Sutton Bingham Reservoir (trout + carp);
	//     Rutland Water's own page 302s; West Lothian (0 left) is noindex.
	list( $c1, $h1 ) = ec_get( '/location/england/rutland/' ); $o1 = 200 === $c1 && false === strpos( $h1, 'Rutland Water Trout Fishery' ) && false !== strpos( $h1, 'uf-intro' ) && 'none' === ec_phperr( $h1 );
	list( $c2, $h2 ) = ec_get( '/location/england/somerset/yeovil/' ); $o2 = 200 === $c2 && false !== strpos( $h2, 'Sutton Bingham Reservoir' ) && 'none' === ec_phperr( $h2 );
	$rw = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' AND post_title = 'Rutland Water Trout Fishery' LIMIT 1" );
	$r3 = $rw ? wp_remote_get( add_query_arg( 'ecv', time(), get_permalink( $rw ) ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0 ) ) : null; $c3 = $r3 && ! is_wp_error( $r3 ) ? (int) wp_remote_retrieve_response_code( $r3 ) : 0; $o3 = 302 === $c3;
	list( $c4, $h4 ) = ec_get( '/location/scotland/west-lothian/' ); $rb4 = ec_robots( $h4 ); $o4 = 200 === $c4 && false !== strpos( $rb4, 'noindex' );
	$ok = $o1 && $o2 && $o3 && $o4; $all = $all && $ok;
	echo "18. TROUT PAGES: /location/england/rutland/ HTTP {$c1} no Rutland Water: " . ec_ok( $o1 ) . " | Yeovil HTTP {$c2} lists Sutton Bingham Reservoir (trout + carp): " . ec_ok( $o2 ) . " | Rutland Water venue page HTTP {$c3} (want 302): " . ec_ok( $o3 ) . " | West Lothian robots '{$rb4}' (want noindex): " . ec_ok( $o4 ) . ' | ' . ec_ok( $ok ) . "\n";
	// 19. PLURALS (1.6.30): Yeovil town page says "1 fishing venue in Yeovil"; no "1 fishing venues" / "1 venues" (or "1 waters") on sampled pages.
	$p19 = array( '/location/england/somerset/yeovil/', '/places/england/somerset/yeovil/', '/location/england/cheshire/warrington/', '/places/england/cheshire/warrington/', '/location/england/rutland/', '/location/england/somerset/', '/location/scotland/', '/location/northern-ireland/county-fermanagh/', '/', '/?s=yeovil', '/?s=rutland' );
	$o19 = true; $t19 = array(); foreach ( $p19 as $i19 => $u19 ) { list( $c19, $h19 ) = ec_get( $u19 ); $tx19 = preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( (string) $h19 ) ) . ' ' . implode( ' ', (array) ( preg_match_all( '/content="([^"]*)"/', (string) $h19, $m19 ) ? $m19[1] : array() ) ) );
		$bad19 = preg_match( '/(?<![\d,.])1 (?:fishing |carp |day ticket |other )?(?:venues|waters)\b/i', $tx19, $bm19 ) ? $bm19[0] : ''; $ok19 = 200 === $c19 && '' === $bad19 && 'none' === ec_phperr( $h19 );
		if ( 0 === $i19 ) { $ok19 = $ok19 && false !== strpos( $tx19, '1 fishing venue in Yeovil' ); }
		$o19 = $o19 && $ok19; $t19[] = $u19 . ' ' . $c19 . ( '' !== $bad19 ? " '{$bad19}'" : '' ) . ' ' . ec_ok( $ok19 ); }
	$all = $all && $o19;
	echo "19. PLURALS: Yeovil says '1 fishing venue in Yeovil' + no '1 fishing venues'/'1 venues' on " . count( $p19 ) . " pages:\n   " . implode( "\n   ", $t19 ) . "\n   " . ec_ok( $o19 ) . "\n";
	// 20. CANONICALS (1.6.31): /location/ area pages canonical to themselves; /places/ twins -> /location/; thin town noindex.
	$o20 = true; $t20 = array();
	foreach ( array( '/location/england/cheshire/warrington/' => '/location/england/cheshire/warrington', '/location/england/cheshire/' => '/location/england/cheshire', '/location/england/' => '/location/england', '/location/wales/' => '/location/wales', '/places/england/cheshire/warrington/' => '/location/england/cheshire/warrington', '/places/england/cheshire/' => '/location/england/cheshire', '/places/scotland/' => '/location/scotland', '/places/category/coarse-fishery/' => '/places/category/coarse-fishery' ) as $u20 => $w20 ) {
		list( $c20, $h20 ) = ec_get( $u20 ); $cn = ec_canon( $h20 ); $rb = ec_robots( $h20 ); $og = ec_meta( $h20, 'og:url' );
		$ok = 200 === $c20 && 1 === count( $cn ) && ec_path( $cn[0] ) === $w20 && false === strpos( $rb, 'noindex' ) && ( '' === $og || ec_path( $og ) === $w20 ) && 'none' === ec_phperr( $h20 );
		$o20 = $o20 && $ok; $t20[] = $u20 . ' -> ' . ( $cn ? ec_path( $cn[0] ) . '/' : '-' ) . ( count( $cn ) > 1 ? ' (x' . count( $cn ) . ')' : '' ) . ' ' . ec_ok( $ok );
	}
	list( $c20, $h20 ) = ec_get( '/location/england/cornwall/liskeard/' ); $ok = false !== strpos( ec_robots( $h20 ), 'noindex' ); $o20 = $o20 && $ok; $t20[] = "/location/england/cornwall/liskeard/ (under 2 venues) robots '" . ec_robots( $h20 ) . "' " . ec_ok( $ok );
	list( $c20, $h20 ) = ec_get( '/places/tags/' . ( ( $tg = get_terms( array( 'taxonomy' => 'gd_place_tags', 'number' => 1, 'hide_empty' => true ) ) ) && ! is_wp_error( $tg ) ? $tg[0]->slug : 'x' ) . '/' ); $ok = 200 !== $c20 || false !== strpos( ec_robots( $h20 ), 'noindex' ); $o20 = $o20 && $ok; $t20[] = 'tag page HTTP ' . $c20 . " robots '" . ec_robots( $h20 ) . "' " . ec_ok( $ok );
	$all = $all && $o20; echo "20. CANONICALS:\n   " . implode( "\n   ", $t20 ) . "\n   " . ec_ok( $o20 ) . "\n";
	// 21. SITEMAP CONTENTS (1.6.31).
	list( , $hx ) = ec_get( '/sitemap_index.xml', false ); preg_match_all( '#<loc>([^<]+)</loc>#', $hx, $mx ); $smaps = array_map( 'html_entity_decode', $mx[1] ); $U = array();
	foreach ( $smaps as $su ) { list( , $h2 ) = ec_get( $su, false ); preg_match_all( '#<loc>([^<]+)</loc>#', $h2, $m2 ); foreach ( $m2[1] as $u ) { $U[ html_entity_decode( $u ) ] = basename( (string) wp_parse_url( $su, PHP_URL_PATH ) ); } }
	$k = array( 'tags' => 0, 'cat_town' => 0, 'cat_combo' => 0, 'cat_small' => 0, 'places_area' => 0, 'location' => 0, 'venue' => 0, 'empty_topic' => 0 ); $small = array(); $empt = array();
	$eids = function_exists( 'ukfd_ix31_empty_section_ids' ) ? ukfd_ix31_empty_section_ids() : array(); $epaths = array(); foreach ( $eids as $e ) { $epaths[ ec_path( get_permalink( $e ) ) ] = 1; } foreach ( array( '/latest-news', '/product-bait-reviews', '/catch-reports', '/carp-fishing-for-beginners' ) as $e4 ) { $epaths[ $e4 ] = 1; }
	$cc = function_exists( 'ukfd_ix31_combo_counts' ) ? ukfd_ix31_combo_counts() : array(); $probe = array();
	foreach ( $U as $u => $map ) { $p = ec_path( $u ); $seg = array_values( array_filter( explode( '/', trim( $p, '/' ) ) ) );
		if ( 0 === strpos( $p, '/places/tags/' ) ) { $k['tags']++; continue; }
		if ( 0 === strpos( $p, '/places/category/' ) ) { if ( count( $seg ) >= 6 ) { $k['cat_town']++; } elseif ( count( $seg ) >= 4 ) { $k['cat_combo']++; $t = get_term_by( 'slug', $seg[2], 'gd_placecategory' ); $loc = $wpdb->get_row( $wpdb->prepare( "SELECT country, region FROM $LT WHERE country_slug=%s" . ( isset( $seg[4] ) ? ' AND region_slug=%s' : ' AND %s=%s' ) . ' LIMIT 1', ...( isset( $seg[4] ) ? array( $seg[3], $seg[4] ) : array( $seg[3], 'a', 'a' ) ) ) ); $kk = $t && $loc ? strtolower( $t->term_id . '|' . $loc->country . ( isset( $seg[4] ) ? '|' . $loc->region : '' ) ) : ''; if ( ( $cc[ $kk ] ?? 0 ) < 5 ) { $k['cat_small']++; $small[] = $p; } } $probe[] = $u; continue; }
		if ( 0 === strpos( $p, '/places/' ) && isset( $seg[1] ) && in_array( $seg[1], array( 'england', 'wales', 'scotland', 'northern-ireland' ), true ) ) { $k['places_area']++; continue; }
		if ( 0 === strpos( $p, '/location/' ) ) { $k['location']++; $probe[] = $u; continue; }
		if ( isset( $epaths[ $p ] ) ) { $k['empty_topic']++; $empt[] = $p; continue; }
		if ( 0 === strpos( $p, '/places/' ) && 2 === count( $seg ) ) { $k['venue']++; continue; }
		$probe[] = $u; }
	$pbad = array(); $t0 = time();
	foreach ( $probe as $u ) { if ( time() - $t0 > 420 ) { $pbad[] = 'TIMEOUT after ' . count( $probe ) . ' probes'; break; } list( $c5, $h5 ) = ec_get( $u, false ); $cn = ec_canon( $h5 ); if ( 200 !== $c5 || false !== strpos( ec_robots( $h5 ), 'noindex' ) || 1 !== count( $cn ) || ec_path( $cn[0] ) !== ec_path( $u ) ) { $pbad[] = ec_path( $u ) . " ({$c5}, '" . ec_robots( $h5 ) . "', " . ( $cn ? ec_path( $cn[0] ) : '-' ) . ')'; } }
	$ok = 0 === $k['tags'] && 0 === $k['cat_town'] && 0 === $k['cat_small'] && 0 === $k['places_area'] && 0 === $k['empty_topic'] && $k['location'] >= 150 && $k['venue'] > 1000 && ! $pbad; $all = $all && $ok;
	echo '21. SITEMAPS: ' . count( $smaps ) . ' sitemaps, ' . count( $U ) . ' URLs | venues ' . $k['venue'] . ' | /location/ ' . $k['location'] . ' | category+nation/county ' . $k['cat_combo'] . ' (under 5: ' . $k['cat_small'] . ( $small ? ' ' . implode( ' ', array_slice( $small, 0, 5 ) ) : '' ) . ') | tag URLs ' . $k['tags'] . ' | category+town ' . $k['cat_town'] . ' | /places/ area twins ' . $k['places_area'] . ' | empty topic pages ' . $k['empty_topic'] . ( $empt ? ' ' . implode( ' ', $empt ) : '' ) . "\n    probed " . count( $probe ) . ' non-venue URLs (200, indexable, self-canonical): bad ' . count( $pbad ) . ( $pbad ? ' ' . implode( ' ', array_slice( $pbad, 0, 6 ) ) : '' ) . ' | ' . ec_ok( $ok ) . "\n";
	// 22. HOMEPAGE county block.
	list( $c22, $h22 ) = ec_get( '/' ); $sec = preg_match( '#<section class="ec-counties".*?</section>#s', $h22, $m22 ) ? $m22[0] : ''; preg_match_all( '#href="([^"]+)"#', $sec, $l22 ); $cl = 0; $nl = 0; $ol = 0;
	foreach ( $l22[1] as $hr ) { $pp = array_values( array_filter( explode( '/', trim( ec_path( $hr ), '/' ) ) ) ); if ( 'location' === ( $pp[0] ?? '' ) && 3 === count( $pp ) ) { $cl++; } elseif ( 'location' === ( $pp[0] ?? '' ) && 2 === count( $pp ) ) { $nl++; } else { $ol++; } }
	$want = 0; foreach ( array( 'England', 'Wales', 'Scotland', 'Northern Ireland' ) as $nat ) { foreach ( (array) ukfd_location_counties( array( 'country' => $nat, 'type' => 'country' ) ) as $r22 ) { if ( $r22['count'] > 0 && false !== strpos( $r22['url'], '/location/' ) ) { $want++; } } }
	$ok = 200 === $c22 && '' !== $sec && $cl === $want && 4 === $nl && 0 === $ol && 'none' === ec_phperr( $h22 ) && 'none' === ec_gbp0( $h22 ); $all = $all && $ok;
	echo "22. HOMEPAGE 'Carp fishing by county': block " . ( '' !== $sec ? 'yes' : 'NO' ) . " | county links {$cl} (want {$want}) | nation links {$nl} | other links {$ol} | " . ec_ok( $ok ) . "\n";
	// 23. GOOGLEBOT + page cache.
	$ua = ec_wpsc_list( 'cache_rejected_user_agent' ); $hit = null === $ua ? array( '?' ) : ec_ua_hit( $ua ); $ru = ec_cfg_file_list( 'cache_rejected_uri' );
	ec_get( '/places/orchid-lakes/', false ); list( , $hn ) = ec_get( '/places/orchid-lakes/', false ); $sn = ec_stamp( $hn );
	ec_gb_get( '/places/orchid-lakes/' ); list( $cg, $hg ) = ec_gb_get( '/places/orchid-lakes/' ); $sg = ec_stamp( $hg );
	$ok = ! $hit && 200 === $cg && ( '' === $sn || '' !== $sg ); $all = $all && $ok;
	echo '23. GOOGLEBOT CACHE: rejected user agents ' . ( null === $ua ? 'unreadable' : ( $ua ? implode( ', ', $ua ) : 'none' ) ) . ' | matching Googlebot/Bingbot: ' . ( $hit ? implode( ', ', $hit ) : 'none' ) . " | /places/orchid-lakes/ normal visitor cached: " . ( '' !== $sn ? $sn : 'no stamp' ) . " | Googlebot HTTP {$cg} cached: " . ( '' !== $sg ? $sg : 'no stamp' ) . ' | NOTE /location/ in rejected URIs: ' . ( $ru && in_array( '/location/', $ru, true ) ? 'yes' : 'no' ) . ' | ' . ec_ok( $ok ) . "\n";
	// 24. /location/ page cache (1.6.31): town/county/nation pages cached on the 2nd hit; near-me / GPS / bare base not cached.
	global $wp_cache_clear_on_post_edit; $ru = ec_cfg_file_list( 'cache_rejected_uri' ); $t24 = array(); $o24 = is_array( $ru ) && ! in_array( '/location/', $ru, true ) && ! array_diff( EC_LOC_NEAR, $ru );
	$t24[] = 'rejected URIs: ' . ( is_array( $ru ) ? implode( ' ', $ru ) : 'unreadable' ) . ' ' . ec_ok( $o24 );
	foreach ( array( '/location/england/cheshire/warrington/', '/location/england/cheshire/', '/location/england/' ) as $u24 ) { ec_get( $u24, false ); list( $c24, $h24 ) = ec_get( $u24, false ); $st = ec_stamp( $h24 ); $ok = 200 === $c24 && '' !== $st; $o24 = $o24 && $ok; $t24[] = $u24 . " 2nd hit HTTP {$c24} cached: " . ( '' !== $st ? $st : 'NO' ) . ' ' . ec_ok( $ok ); }
	foreach ( array( '/location/near/me/', '/location/near/me/53.39,-2.59/', '/location/near/gps/53.39,-2.59/' ) as $u24 ) { ec_get( $u24, false ); list( $c24, $h24 ) = ec_get( $u24, false ); $st = ec_stamp( $h24 ); $ok = '' === $st && 'none' === ec_phperr( $h24 ); $o24 = $o24 && $ok; $t24[] = $u24 . " 2nd hit HTTP {$c24} cached: " . ( '' !== $st ? $st . ' (WRONG)' : 'no' ) . ' ' . ec_ok( $ok ); }
	$r24 = wp_remote_get( home_url( '/location/' ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0 ) ); $r24b = wp_remote_get( home_url( '/location/' ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0 ) ); $b24 = is_wp_error( $r24b ) ? '' : (string) wp_remote_retrieve_body( $r24b ); $ok = '' === ec_stamp( $b24 ); $o24 = $o24 && $ok; $t24[] = '/location/ (base) HTTP ' . ( is_wp_error( $r24b ) ? 0 : wp_remote_retrieve_response_code( $r24b ) ) . ' cached: ' . ( $ok ? 'no' : 'YES (WRONG)' ) . ' ' . ec_ok( $ok );
	$ok = ! empty( $wp_cache_clear_on_post_edit ) && has_action( 'ukfd_cache_flushed' ); $o24 = $o24 && $ok; $t24[] = 'cache emptied on venue change: WPSC clear-on-post-edit ' . ( ! empty( $wp_cache_clear_on_post_edit ) ? 'on' : 'OFF' ) . ' + theme ukfd_flush_cache -> wp_cache_clear_cache ' . ( has_action( 'ukfd_cache_flushed' ) ? 'hooked' : 'NOT hooked' ) . ' ' . ec_ok( $ok );
	$all = $all && $o24; echo "24. /location/ PAGE CACHE:\n   " . implode( "\n   ", $t24 ) . "\n   " . ec_ok( $o24 ) . "\n";
	// 25. INTERNAL LINKS (1.6.31): /location/ pages link no unfiltered /places/<nation>/ area URL and no category + town combo; /places/ twin crumbs point to /location/.
	$t25 = array(); $o25 = true;
	foreach ( array( '/location/england/cheshire/warrington/', '/location/england/cheshire/', '/location/england/', '/places/england/cheshire/warrington/' ) as $u25 ) {
		list( $c25, $h25 ) = ec_get( $u25 ); preg_match_all( '#(?:href=|"item":)"([^"]+)"#', str_replace( '\\/', '/', $h25 ), $mm ); $bad = array(); $flt = 0; $self = ec_path( home_url( $u25 ) );
		foreach ( array_unique( $mm[1] ) as $l ) { $l = html_entity_decode( $l, ENT_QUOTES ); $pp = (string) wp_parse_url( $l, PHP_URL_PATH ); $q = (string) wp_parse_url( $l, PHP_URL_QUERY );
			if ( preg_match( '#^/places/(?:england|wales|scotland|northern-ireland)(?:/|$)#', $pp ) ) { if ( '' !== $q && ! preg_match( '#^pg=#', $q ) ) { $flt++; } elseif ( 0 !== strpos( $u25, '/places/' ) || ! preg_match( '#/page/\d+/?$#', $pp ) ) { $bad[] = $l; } }
			if ( preg_match( '#^/places/category/[^/]+/[^/]+/[^/]+/[^/]+/?$#', $pp ) && '' === $q ) { $bad[] = $l; } }
		$ok = 200 === $c25 && ! $bad; $o25 = $o25 && $ok; $t25[] = $u25 . " HTTP {$c25}: unfiltered /places/ area or town-combo links " . count( $bad ) . ( $bad ? ' (' . implode( ' ', array_slice( $bad, 0, 4 ) ) . ')' : '' ) . ", filtered /places/ links kept {$flt} " . ec_ok( $ok );
	}
	$all = $all && $o25; echo "25. INTERNAL LINKS:\n   " . implode( "\n   ", $t25 ) . "\n   " . ec_ok( $o25 ) . "\n";

	echo ( $all ? "ALL OK\n" : "SOMETHING FAILED: look above; rollback = step=rollback (dry run) then step=rollback&apply=1\n" ) . "Next: look at a venue page on desktop and phone, then step=cleanup\n"; exit;
}
if ( 'rollback' === $step ) {
	$bak = ec_state( 'theme_bak' );
	echo ( $apply ? "== ROLLBACK ==\n" : "== ROLLBACK DRY RUN (nothing changed) ==\n" ) . '  theme ' . ec_ver( $cur ) . ' | old theme folder: ' . ( $bak && is_dir( $ec_themes . '/' . $bak ) ? $bak . ' (v' . ec_ver( $ec_themes . '/' . $bak ) . ')' : 'none recorded' ) . "\n";
	if ( ! $apply ) { echo "To apply: &step=rollback&apply=1\n"; exit; }
	if ( ! $bak || ! is_dir( $ec_themes . '/' . $bak ) ) { exit( "  no recorded bak folder: theme unchanged\n" ); }
	$gone = $ec_themes . '/ukfd-child-1631-rolledback-' . gmdate( 'Ymd-His' );
	if ( @rename( $cur, $gone ) && @rename( $ec_themes . '/' . $bak, $cur ) ) { ec_state( 'theme_bak', '' ); echo '  theme: back to ' . ec_ver( $cur ) . ' (1.6.31 kept as ' . basename( $gone ) . ")\n"; } else { echo "  theme: swap FAILED, check wp-content/themes by hand\n"; }
	$wc = ec_state( 'wpsc_copy' ); if ( $wc && is_file( $bdir . '/' . $wc ) ) { echo '  WP Super Cache config: ' . ( @copy( $bdir . '/' . $wc, ec_wpsc_cfg() ) ? 'put back from ' . $wc : 'restore FAILED (copy ' . $wc . ' by hand)' ) . "\n"; ec_state( 'wpsc_copy', '' ); } else { echo "  WP Super Cache config: not changed by deploy\n"; }
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	ec_flush(); $left = ec_pagecache_flush(); list( $c, $h ) = ec_get( '/' );
	echo '  search index cache emptied: ' . ( 0 === ec_sidx_files() && false === get_transient( 'ukfd_search_index' ) ? 'OK' : 'NO' ) . "\n"; echo "  page cache emptied ({$left} left) | homepage HTTP {$c} | PHP errors: " . ec_phperr( $h ) . "\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";

