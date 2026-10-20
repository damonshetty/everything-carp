<?php
/* Everything Carp: one-off update ukfd-child 1.6.17 -> 1.6.18 (SEO), approved by Damon 21 Oct 2026
   ("Lets do all 4 please"): theme 1.6.18 (venue H2s with the venue name, one canonical/description/robots/graph,
   share image, shorter titles, homepage H1 "Carp fishing lakes & venues in the UK", thin town pages noindex and out
   of the sitemaps, Rigs & Methods page indexable) + Yoast noindex tick removed from topic pages that have real
   content (Rigs & Methods only) + browser caching block in .htaccess.
   Token-protected (404 without it). Never replaces the DB.
   Upload next to this file (WordPress root): ukfd-child-1.6.18.zip (sha256 __SHA__).
   Steps (?t=TOKEN&step=...):
     check     dry run: theme version (must be 1.6.17), zip sha256, topic pages, .htaccess state, sitemap counts.
     backup    full DB dump (gz) to ../ec-db-backups (outside the web root) + sha256.
     download  downloads the latest backup.
     pages     dry run of the topic pages. &apply=1 removes Yoast's noindex tick ONLY on pages marked "index" in the
               embedded list (needs a backup < 2h old). Saves pages-before-<stamp>.json + pages-revert-<stamp>.sql.
     htaccess  dry run. &apply=1 copies .htaccess to ../ec-db-backups/htaccess-before-<stamp>.txt, then inserts the
               browser-cache block between its BEGIN/END markers above "# BEGIN WordPress" (once only), then checks the
               homepage; if it is not 200 the old file is put back at once. &revert=1 takes the block out again.
     deploy    needs a backup < 2h old. Theme swap (old kept as themes/ukfd-child-bak-<stamp>). Zip deleted.
     verify    theme 1.6.18, homepage H1, topic page robots, a thin town (noindex) and a county (index),
               sitemap counts, Cache-Control on a theme CSS file, no GBP 0 / PHP errors.
     cleanup   deletes the zip and this runner (backups kept).
   Refuses to run 6 hours after upload. */
$EC_TOKEN = '__TOKEN__';
const EC_ZIP = 'ukfd-child-1.6.18.zip';
const EC_SHA = '__SHA__';
const EC_VER = '1.6.18';
const EC_FROM = '1.6.17';
const EC_PAGES_B64 = '__PAGESB64__';
const EC_PAGES_SHA = '__PAGESSHA__';
const EC_HT_B64 = '__HTB64__';
const EC_HT_SHA = '__HTSHA__';
const EC_HT_BEGIN = '# BEGIN EC browser cache 1.6.18';
const EC_HT_END = '# END EC browser cache 1.6.18';
define( 'UKFD_RIVERS_NOFILTER', true );
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN, (string) $_GET['t'] ) ) { http_response_code( 404 ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $zip = $dir . '/' . EC_ZIP; $themes = $dir . '/wp-content/themes'; $cur = $themes . '/ukfd-child';
$bdir = dirname( $dir ) . '/ec-db-backups'; $ht = $dir . '/.htaccess';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
$apply = isset( $_GET['apply'] ) && '1' === (string) $_GET['apply'];
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_gone() { global $zip; echo basename( $zip ) . ': ' . ( is_file( $zip ) ? ( @unlink( $zip ) ? 'deleted' : 'delete FAILED' ) : 'already gone' ) . "\n"; echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_ver( $d ) { $s = @file_get_contents( $d . '/style.css' ); return $s && preg_match( '/^Version:\s*(\S+)/m', $s, $m ) ? $m[1] : '?'; }
function ec_latest_backup() { global $bdir; $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) { return ''; } sort( $f ); return end( $f ); }
function ec_backup_fresh() { $f = ec_latest_backup(); return $f && ( time() - filemtime( $f ) ) <= 7200 ? $f : ''; }
function ec_blob( $b64, $sha ) { $j = base64_decode( $b64 ); return hash_equals( $sha, hash( 'sha256', $j ) ) ? $j : false; }
function ec_pages() { $j = ec_blob( EC_PAGES_B64, EC_PAGES_SHA ); return false === $j ? false : json_decode( $j, true ); }
function ec_block() { return ec_blob( EC_HT_B64, EC_HT_SHA ); }
function ec_get( $path, $head = false ) {
	$r = wp_remote_get( add_query_arg( 'ecv', time(), home_url( $path ) ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0, 'headers' => array( 'User-Agent' => 'Mozilla/5.0 (EC verify)' ) ) );
	return is_wp_error( $r ) ? array( 0, '', $r->get_error_message(), array() ) : array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), '', wp_remote_retrieve_headers( $r ) );
}
function ec_gbp0( $h ) { return preg_match( '#£0(?:\.00)?(?![\d.])#u', $h ) ? 'FOUND' : 'none'; }
function ec_phperr( $h ) { return preg_match( '#<b>(Fatal error|Warning|Parse error)</b>#', $h ) ? 'FOUND' : 'none'; }
function ec_robots( $h ) { preg_match_all( '#<meta name=["\']robots["\'] content=["\']([^"\']*)#i', $h, $m ); return $m[1] ? implode( ' + ', $m[1] ) : '(none)'; }
function ec_noidx( $h ) { return false !== stripos( ec_robots( $h ), 'noindex' ); }
function ec_words( $p ) { return str_word_count( html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $p->post_content ) ), ENT_QUOTES, 'UTF-8' ) ); }
/* .htaccess: state of our block. */
function ec_ht_state() {
	global $ht; $s = is_file( $ht ) ? (string) file_get_contents( $ht ) : null;
	if ( null === $s ) { return array( 'missing', $s ); }
	$b = substr_count( $s, EC_HT_BEGIN ); $e = substr_count( $s, EC_HT_END );
	if ( 0 === $b && 0 === $e ) { return array( 'absent', $s ); }
	if ( 1 === $b && 1 === $e && strpos( $s, EC_HT_BEGIN ) < strpos( $s, EC_HT_END ) ) { return array( false !== strpos( $s, ec_block() ) ? 'present' : 'present-different', $s ); }
	return array( 'broken-markers', $s );
}
function ec_ht_insert( $s ) {
	$blk = ec_block(); $p = strpos( $s, '# BEGIN WordPress' );
	return false === $p ? $blk . "\n" . $s : substr( $s, 0, $p ) . $blk . "\n" . substr( $s, $p );
}
function ec_ht_remove( $s ) {
	return preg_replace( '#' . preg_quote( EC_HT_BEGIN, '#' ) . '.*?' . preg_quote( EC_HT_END, '#' ) . "\r?\n(\r?\n)?#s", '', $s, 1 );
}
/* Sitemap URL counts (Yoast index + Location Manager town sitemaps). */
function ec_sitemaps() {
	list( $c, $x ) = ec_get( '/sitemap_index.xml' );
	if ( 200 !== $c ) { return "   sitemap_index.xml: HTTP {$c} (check by hand)\n"; }
	preg_match_all( '#<loc>([^<]+)</loc>#', $x, $m ); $o = ''; $tot = 0; $town = 0;
	foreach ( $m[1] as $u ) {
		list( $c2, $x2 ) = ec_get( wp_make_link_relative( $u ) ); $n = substr_count( $x2, '<url>' ); $tot += $n;
		if ( preg_match( '#_location_full-sitemap\d*\.xml#', $u ) ) { $town += $n; }
		$o .= sprintf( "     %-58s HTTP %d  %5d URLs\n", basename( $u ), $c2, $n );
	}
	return $o . "   total {$tot} URLs, of which town-level (…_location_full) {$town}\n";
}
function ec_flush() {
	global $wpdb;
	if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); }
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ukfd\_%' OR option_name LIKE '\_transient\_timeout\_ukfd\_%' OR option_name LIKE '\_transient\_wpseo\_sitemap%' OR option_name LIKE '\_transient\_timeout\_wpseo\_sitemap%'" );
}

if ( time() - filemtime( __FILE__ ) > 6 * 3600 ) { echo "Expired (over 6 hours old).\n"; ec_gone(); exit; }
if ( in_array( $step, array( 'check', 'verify', 'backup', 'pages', 'htaccess', 'deploy' ), true ) ) { require $dir . '/wp-load.php'; }

if ( 'check' === $step || 'verify' === $step ) {
	$v = 'verify' === $step;
	echo ( $v ? "== VERIFY ==\n" : "== CHECK (dry run, nothing changed) ==\n" );
	echo 'PHP ' . PHP_VERSION . ' | ZipArchive ' . ( class_exists( 'ZipArchive' ) ? 'yes' : 'NO' ) . ' | Yoast ' . ( defined( 'WPSEO_VERSION' ) ? WPSEO_VERSION : 'not active' ) . "\n";
	$tv = ec_ver( $cur );
	echo "1. THEME: live ukfd-child version {$tv}" . ( $v ? ' | expected ' . EC_VER . ': ' . ( EC_VER === $tv ? 'OK' : 'NO' ) : ' | expected ' . EC_FROM . ': ' . ( EC_FROM === $tv ? 'OK' : ( EC_VER === $tv ? 'already ' . EC_VER : 'NO' ) ) ) . "\n";
	if ( ! $v ) {
		echo '   zip ' . EC_ZIP . ': ' . ( is_file( $zip ) ? ( hash_equals( EC_SHA, hash_file( 'sha256', $zip ) ) ? 'sha256 OK' : 'sha256 MISMATCH' ) : 'missing' ) . ' | themes folder writable: ' . ( is_writable( $themes ) ? 'yes' : 'NO' ) . "\n";
		$b = ec_latest_backup(); echo '   latest backup: ' . ( $b ? basename( $b ) . ( ec_backup_fresh() ? ' (under 2h old)' : ' (OLDER than 2h)' ) : 'none' ) . "\n";
		$o = get_option( 'ukfd_home' ); $h1b = is_array( $o ) ? trim( (string) ( $o['h1b'] ?? '' ) ) : '';
		echo '   Settings > Homepage "Headline (second line)": ' . ( '' === $h1b ? 'blank (theme default used)' : '"' . $h1b . '"' ) . "\n";
	} else {
		list( $c, $h ) = ec_get( '/' );
		echo "   homepage HTTP {$c} | H1: \"" . ( preg_match( '#<h1[^>]*>(.*?)</h1>#s', $h, $m ) ? trim( html_entity_decode( wp_strip_all_tags( $m[1] ) ) ) : '?' ) . '" | brand line: ' . ( false !== strpos( $h, 'ec-brand' ) ? 'yes' : 'NO' ) . ' | GBP 0: ' . ec_gbp0( $h ) . ' | PHP errors: ' . ec_phperr( $h ) . "\n";
	}
	$P = ec_pages();
	echo "2. TOPIC PAGES" . ( false === $P ? ": ERR embedded list checksum mismatch\n" : " (Yoast tick = _yoast_wpseo_meta-robots-noindex; page robots as served now)\n" );
	foreach ( (array) $P as $x ) {
		$p = get_page_by_path( $x['slug'] );
		if ( ! $p ) { echo "   {$x['slug']}: page not found\n"; continue; }
		$yt = (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true );
		list( $c, $h ) = ec_get( wp_make_link_relative( get_permalink( $p ) ) );
		$want = 'index' === $x['verdict'] || 'keep' === $x['verdict'] ? 'index' : 'noindex';
		echo sprintf( "   %-27s page %d | own words %4d | Yoast tick %-3s | served: %s | wanted: %s%s\n", $x['slug'], $p->ID, ec_words( $p ), '' === $yt ? '-' : $yt, ec_robots( $h ), $want, $v ? ( ( ec_noidx( $h ) === ( 'noindex' === $want ) ) ? ' OK' : ' NO' ) : '' );
	}
	list( $st ) = ec_ht_state();
	echo "3. .HTACCESS: " . ( false === ec_block() ? 'ERR embedded block checksum mismatch' : "browser-cache block {$st}" ) . ' | writable: ' . ( is_writable( $ht ) ? 'yes' : 'NO' ) . "\n";
	if ( $v ) {
		list( $c, $h ) = ec_get( '/' );
		if ( preg_match( '#href=["\']([^"\']*/themes/ukfd-child/assets/css/[^"\']+\.css[^"\']*)#', $h, $m ) ) {
			list( $c2, , , $hd ) = ec_get( wp_make_link_relative( html_entity_decode( $m[1] ) ) );
			echo "   theme CSS HTTP {$c2} | Cache-Control: " . ( $hd['cache-control'] ?? '(none)' ) . ' | Expires: ' . ( $hd['expires'] ?? '(none)' ) . "\n";
		}
		echo '   homepage Cache-Control (should NOT be a long max-age): ' . ( ec_get( '/' )[3]['cache-control'] ?? '(none)' ) . "\n";
	}
	echo "4. THIN TOWN PAGES (served robots)\n";
	foreach ( array( '/places/england/north-yorkshire/moor-monkton/' => 'noindex (1 venue)', '/places/category/river-fishing/england/kent/tonbridge/' => 'noindex (1 venue)', '/places/england/kent/maidstone/' => 'index (3 venues)', '/places/england/kent/' => 'index (county)', '/places/england/' => 'index (nation)', '/places/rib-valley-fishing-lakes/' => 'index (venue)' ) as $u => $want ) {
		list( $c, $h ) = ec_get( $u );
		echo sprintf( "   %-56s HTTP %d | %s | wanted %s%s | GBP 0: %s\n", $u, $c, ec_robots( $h ), $want, $v ? ( ec_noidx( $h ) === ( 0 === strpos( $want, 'noindex' ) ) ? ' OK' : ' NO' ) : '', ec_gbp0( $h ) );
	}
	echo "5. SITEMAPS\n" . ec_sitemaps();
	if ( ! $v ) { echo "\nOrder: backup -> download -> pages -> pages&apply=1 -> deploy -> htaccess -> htaccess&apply=1 -> verify -> cleanup\n"; }
	exit;
}
if ( 'pages' === $step ) {
	global $wpdb;
	$P = ec_pages(); if ( false === $P ) { exit( "ERR embedded list checksum mismatch. Nothing changed.\n" ); }
	$todo = array(); echo ( $apply ? "== PAGES APPLY ==\n" : "== PAGES DRY RUN (nothing changed) ==\n" );
	foreach ( $P as $x ) {
		$p = get_page_by_path( $x['slug'] ); $yt = $p ? (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ) : '';
		$act = ! $p ? 'MISSING' : ( 'index' !== $x['verdict'] ? 'LEAVE' : ( '1' === $yt ? 'PLAN' : 'DONE' ) );
		if ( 'PLAN' === $act && ec_words( $p ) < 250 ) { $act = 'CHECK'; }
		echo sprintf( "  %-7s %-27s %s | Yoast tick %s | %s\n", $act, $x['slug'], $p ? 'page ' . $p->ID : '', '' === $yt ? '-' : $yt, 'PLAN' === $act ? 'remove the noindex tick' : ( 'DONE' === $act ? 'no Yoast noindex tick (the theme rule decides; 1.6.18 makes it indexable)' : ( 'CHECK' === $act ? 'page has under 250 words now: not changed' : $x['why'] . ': not changed' ) ) );
		if ( 'PLAN' === $act ) { $todo[] = $p; }
	}
	if ( ! $apply ) { echo "To apply: &step=pages&apply=1 (needs a backup under 2 hours old)\n"; exit; }
	if ( ! $todo ) { echo "  nothing to change\nNEXT: step=deploy\n"; exit; }
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	$stamp = gmdate( 'Ymd-His' ); $before = array(); $sql = "-- revert topic pages {$stamp} UTC: puts Yoast's noindex tick back\n";
	foreach ( $todo as $p ) { $before[] = array( 'post_id' => $p->ID, 'slug' => $p->post_name, 'meta' => '_yoast_wpseo_meta-robots-noindex', 'value' => '1' ); $sql .= $wpdb->prepare( "INSERT INTO `{$wpdb->postmeta}` (post_id, meta_key, meta_value) SELECT %d, '_yoast_wpseo_meta-robots-noindex', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `{$wpdb->postmeta}` WHERE post_id = %d AND meta_key = '_yoast_wpseo_meta-robots-noindex');\n", $p->ID, $p->ID ); }
	if ( false === @file_put_contents( $bdir . "/pages-before-{$stamp}.json", wp_json_encode( $before, JSON_PRETTY_PRINT ) ) || false === @file_put_contents( $bdir . "/pages-revert-{$stamp}.sql", $sql ) ) { exit( "ERR could not save the revert files. Nothing changed.\n" ); }
	echo "  revert files: " . basename( $bdir ) . "/pages-before-{$stamp}.json + pages-revert-{$stamp}.sql\n";
	foreach ( $todo as $p ) {
		delete_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex' ); clean_post_cache( $p->ID );
		echo ( '' === (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ) ? '  OK      ' : '  FAILED  ' ) . "{$p->post_name}: noindex tick removed\n";
	}
	// Yoast keeps a copy of the robots setting in its indexables table: rebuild those rows so the change shows at once.
	if ( function_exists( 'YoastSEO' ) ) {
		foreach ( $todo as $p ) {
			try {
				$repo = YoastSEO()->classes->get( 'Yoast\WP\SEO\Repositories\Indexable_Repository' );
				$bld  = YoastSEO()->classes->get( 'Yoast\WP\SEO\Builders\Indexable_Builder' );
				$ix   = $repo->find_by_id_and_type( $p->ID, 'post', false );
				$bld->build_for_id_and_type( $p->ID, 'post', $ix ? $ix : false );
				echo "  Yoast indexable rebuilt for {$p->post_name}\n";
			} catch ( \Throwable $e ) { echo "  NOTE Yoast indexable not rebuilt ({$e->getMessage()}): open the page in wp-admin and press Update\n"; }
		}
	}
	ec_flush(); echo "NEXT: step=deploy\n"; exit;
}
if ( 'htaccess' === $step ) {
	$revert = isset( $_GET['revert'] ) && '1' === (string) $_GET['revert'];
	if ( false === ec_block() ) { exit( "ERR embedded block checksum mismatch. Nothing changed.\n" ); }
	list( $st, $s ) = ec_ht_state();
	echo ( $revert ? '== HTACCESS REVERT' : ( $apply ? '== HTACCESS APPLY' : '== HTACCESS DRY RUN (nothing changed)' ) ) . " ==\n  .htaccess: " . ( null === $s ? 'missing' : strlen( $s ) . ' bytes, sha256 ' . substr( hash( 'sha256', $s ), 0, 16 ) . '…' ) . " | block: {$st} | WordPress block: " . ( null !== $s && false !== strpos( $s, '# BEGIN WordPress' ) ? 'yes' : 'no' ) . "\n";
	if ( 'broken-markers' === $st ) { exit( "ERR markers found but not as one BEGIN/END pair: fix by hand. Nothing changed.\n" ); }
	if ( ! $apply && ! $revert ) { echo 'NEXT: ' . ( 'absent' === $st || 'missing' === $st ? '&apply=1 inserts the block above "# BEGIN WordPress"' : 'already in place; &revert=1 takes it out' ) . "\n"; exit; }
	if ( null !== $s && ! is_writable( $ht ) ) { exit( "ERR .htaccess not writable. Nothing changed.\n" ); }
	if ( $revert && ! in_array( $st, array( 'present', 'present-different' ), true ) ) { exit( "  block not there: nothing to take out\n" ); }
	if ( $apply && in_array( $st, array( 'present', 'present-different' ), true ) ) { exit( "  block already there (once): unchanged\n" ); }
	if ( ! is_dir( $bdir ) ) { wp_mkdir_p( $bdir ); } @file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$stamp = gmdate( 'Ymd-His' ); $bk = $bdir . '/htaccess-before-' . $stamp . '.txt';
	if ( false === @file_put_contents( $bk, null === $s ? '' : $s ) ) { exit( "ERR could not back up .htaccess. Nothing changed.\n" ); }
	echo '  backup: ' . basename( $bdir ) . '/' . basename( $bk ) . " (restore = copy it back to .htaccess)\n";
	$new = $revert ? ec_ht_remove( $s ) : ec_ht_insert( null === $s ? '' : $s );
	if ( false === @file_put_contents( $ht, $new ) ) { exit( "ERR write failed. Nothing changed.\n" ); }
	list( $st2 ) = ec_ht_state(); sleep( 1 );
	list( $c ) = ec_get( '/' );
	if ( 200 !== $c ) { @file_put_contents( $ht, null === $s ? '' : $s ); exit( "ERR homepage answered HTTP {$c} after the change: old .htaccess put back (" . strlen( (string) $s ) . " bytes).\n" ); }
	echo '  OK .htaccess now ' . strlen( $new ) . " bytes | block: {$st2} | homepage HTTP {$c}\n" . ( $revert ? '' : "NEXT: step=verify\n" ); exit;
}
if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$file = $bdir . '/live-' . gmdate( 'Ymd-His' ) . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before theme 1.6.18 / SEO\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
	$tables = $wpdb->get_col( 'SHOW TABLES' ); $rows = 0;
	foreach ( $tables as $t ) {
		$c = $wpdb->get_row( "SHOW CREATE TABLE `{$t}`", ARRAY_N );
		gzwrite( $gz, "\nDROP TABLE IF EXISTS `{$t}`;\n" . $c[1] . ";\n" );
		$res = mysqli_query( $m, "SELECT * FROM `{$t}`", MYSQLI_USE_RESULT );
		while ( $row = mysqli_fetch_row( $res ) ) {
			$vals = array(); foreach ( $row as $x ) { $vals[] = null === $x ? 'NULL' : "'" . mysqli_real_escape_string( $m, $x ) . "'"; }
			gzwrite( $gz, "INSERT INTO `{$t}` VALUES (" . implode( ',', $vals ) . ");\n" ); $rows++;
		}
		mysqli_free_result( $res );
	}
	gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" ); gzclose( $gz );
	if ( is_file( $ht ) ) { @copy( $ht, $bdir . '/htaccess-at-backup-' . gmdate( 'Ymd-His' ) . '.txt' ); }
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n(.htaccess copied next to it too)\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) );
	readfile( $f ); exit;
}
if ( 'deploy' === $step ) {
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	if ( EC_FROM !== ec_ver( $cur ) ) { exit( 'ERROR: live theme is ' . ec_ver( $cur ) . ', expected ' . EC_FROM . ". Nothing changed.\n" ); }
	if ( ! is_file( $zip ) || ! hash_equals( EC_SHA, hash_file( 'sha256', $zip ) ) ) { exit( "ERROR: zip missing or sha256 mismatch. Nothing changed.\n" ); }
	if ( ! is_writable( $themes ) ) { exit( "ERROR: themes folder not writable. Nothing changed.\n" ); }
	$z = new ZipArchive(); if ( true !== $z->open( $zip ) ) { exit( "ERROR: cannot open zip. Nothing changed.\n" ); }
	for ( $i = 0; $i < $z->numFiles; $i++ ) { $n = $z->getNameIndex( $i ); if ( 0 !== strpos( $n, 'ukfd-child/' ) || false !== strpos( $n, '..' ) ) { exit( "ERROR: unexpected entry $n. Nothing changed.\n" ); } }
	$stamp = gmdate( 'Ymd-His' ); $tmp = $themes . '/ec-new-' . $stamp;
	if ( ! @mkdir( $tmp, 0755 ) || ! $z->extractTo( $tmp ) ) { exit( "ERROR: extract failed. Live theme unchanged.\n" ); }
	$z->close();
	if ( EC_VER !== ec_ver( $tmp . '/ukfd-child' ) ) { exit( 'ERROR: extracted version is not ' . EC_VER . ". Live theme unchanged.\n" ); }
	$bak = $themes . '/ukfd-child-bak-' . $stamp;
	if ( ! @rename( $cur, $bak ) ) { exit( "ERROR: could not move the old theme aside. Nothing changed.\n" ); }
	if ( ! @rename( $tmp . '/ukfd-child', $cur ) ) { @rename( $bak, $cur ); exit( "ERROR: swap failed; old theme restored. Nothing changed.\n" ); }
	@rmdir( $tmp );
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	@unlink( $zip ); ec_flush();
	echo 'OK live theme now ' . ec_ver( $cur ) . "\nold theme kept as wp-content/themes/" . basename( $bak ) . "\nzip deleted, ukfd_ and Yoast sitemap caches cleared\nNEXT: step=htaccess\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";
