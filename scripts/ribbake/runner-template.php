<?php
/* Everything Carp: one-off DATA fix approved by Damon 20 Oct 2026 (no theme change, never replaces the DB).
   1. Rib Valley Fishing Lakes (official https://www.ribvalleyfishinglakes.co.uk/tickets-and-prices): night fishing yes,
      filter No -> Yes, night £34 (night_session), concessions note (incl. night £29), note about 2027 price rise,
      day 1/2/3 rods £14/£17/£19 only where empty.
   2. Bake Fishing Lakes: removes only the sentence "Day-ticket prices not readable on the official price page - confirm
      with the fishery." from price_notes.
   Rules: mode fill = only when EMPTY (NULL or ''); set = only when the current value is one of the expected old values;
   cut = only when the sentence is present. ID + name must match. Anything else: SKIPPED-NOT-EMPTY / CHECK / MISSING.
   Steps (?t=TOKEN&step=...): check (dry run) | backup | download | apply (needs backup < 2h; saves
   ../ec-db-backups/ribbake-before-<stamp>.json + ribbake-revert-<stamp>.sql) | verify | cleanup (deletes this runner).
   Refuses to run 6 hours after upload. */
$EC_TOKEN = '__TOKEN__';
const EC_B64 = '__B64__';
const EC_JSHA = '__JSHA__';
const EC_FIELDS = array( 'night_fishing', 'night_fishing_filter', 'night_session', 'night_fishing_notes', 'concessions_notes', 'day_1rod', 'day_2rod', 'day_3rod', 'price_notes' );
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN, (string) $_GET['t'] ) ) { http_response_code( 404 ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $bdir = dirname( $dir ) . '/ec-db-backups';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_gone() { echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_latest_backup() { global $bdir; $f = glob( $bdir . '/live-*.sql.gz' ); if ( ! $f ) { return ''; } sort( $f ); return end( $f ); }
function ec_backup_fresh() { $f = ec_latest_backup(); return $f && ( time() - filemtime( $f ) ) <= 7200 ? $f : ''; }
function ec_norm( $s ) { return strtolower( trim( preg_replace( '/[\s\x{2013}\x{2014}-]+/u', ' ', html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) ); }
function ec_list() { $j = base64_decode( EC_B64 ); if ( ! hash_equals( EC_JSHA, hash( 'sha256', $j ) ) ) { return false; } return json_decode( $j, true ); }
function ec_empty( $v ) { return null === $v || '' === trim( (string) $v ); }
function ec_eq( $x, $v ) { return ! empty( $x['num'] ) ? ( ! ec_empty( $v ) && abs( (float) $v - (float) $x['new'] ) < 0.001 ) : (string) $v === (string) $x['new']; }
/* status: PLAN / DONE / SKIPPED-NOT-EMPTY / CHECK / MISSING; row[3] = value to write */
function ec_plan() {
	global $wpdb; $L = ec_list(); if ( false === $L ) { return false; }
	$t = $wpdb->prefix . 'geodir_gd_place_detail'; $out = array();
	foreach ( $L as $x ) {
		$f = $x['field'];
		if ( ! in_array( $f, EC_FIELDS, true ) ) { $out[] = array( 'ERR', $x, null, null, 'field not allowed' ); continue; }
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT d.post_id, d.`{$f}` AS v, p.post_title FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND d.post_id = %d", $x['post_id'] ) );
		if ( ! $r ) { $out[] = array( 'MISSING', $x, null, null, 'no venue with this ID' ); continue; }
		if ( ec_norm( $r->post_title ) !== ec_norm( $x['title'] ) ) { $out[] = array( 'CHECK', $x, $r, null, 'name on live is "' . $r->post_title . '"' ); continue; }
		if ( 'cut' === $x['mode'] ) {
			$nv = preg_replace( $x['re'], '', (string) $r->v, 1 );
			if ( null === $nv || $nv === (string) $r->v ) { $out[] = array( 'DONE', $x, $r, null, 'sentence not present' ); continue; }
			$out[] = array( 'PLAN', $x, $r, $nv, 'remove sentence' ); continue;
		}
		if ( ! empty( $x['num'] ) && ! ( (float) $x['new'] > 0 ) ) { $out[] = array( 'ERR', $x, $r, null, 'price not above 0' ); continue; }
		if ( ec_eq( $x, $r->v ) ) { $out[] = array( 'DONE', $x, $r, null, '' ); continue; }
		if ( 'set' === $x['mode'] ) {
			$ok = false; foreach ( $x['old'] as $o ) { if ( ( '' === $o && ec_empty( $r->v ) ) || (string) $r->v === $o ) { $ok = true; } }
			$out[] = $ok ? array( 'PLAN', $x, $r, $x['new'], 'overwrite approved' ) : array( 'CHECK', $x, $r, null, 'live has "' . $r->v . '", not an expected old value' ); continue;
		}
		if ( ! ec_empty( $r->v ) ) { $out[] = array( 'SKIPPED-NOT-EMPTY', $x, $r, null, 'live has "' . $r->v . '" (official: ' . $x['new'] . ')' ); continue; }
		$out[] = array( 'PLAN', $x, $r, $x['new'], '' );
	}
	return $out;
}
function ec_show( $plan ) {
	$c = array();
	foreach ( $plan as $p ) {
		list( $st, $x, $r, $nv, $note ) = $p; $c[ $st ] = ( $c[ $st ] ?? 0 ) + 1;
		$cur = $r ? ( ec_empty( $r->v ) ? '(empty)' : $r->v ) : '-';
		echo sprintf( "  %-17s %s | %s | %s -> %s%s\n", $st, $x['title'], $x['field'], $cur, null !== $nv ? $nv : ( $x['new'] ?? '(cut)' ), $note ? ' | ' . $note : '' );
	}
	$s = array(); foreach ( $c as $k => $v ) { $s[] = "{$k}={$v}"; } echo '  totals: ' . implode( ' ', $s ) . ' (of ' . count( $plan ) . ")\n";
	return $c;
}
function ec_flush( $ids ) {
	foreach ( array_unique( $ids ) as $id ) { clean_post_cache( (int) $id ); wp_cache_delete( (int) $id, 'gd_post' ); }
	if ( function_exists( 'ukfd_flush_cache' ) ) { ukfd_flush_cache(); }
}
if ( time() - filemtime( __FILE__ ) > 6 * 3600 ) { echo "Expired (over 6 hours old).\n"; ec_gone(); exit; }
if ( in_array( $step, array( 'check', 'verify', 'backup', 'apply' ), true ) ) { require $dir . '/wp-load.php'; }
if ( 'check' === $step || 'verify' === $step ) {
	$v = 'verify' === $step;
	echo $v ? "== VERIFY ==\n" : "== CHECK (dry run, nothing changed) ==\n";
	echo 'theme: ' . wp_get_theme()->get( 'Version' ) . "\n";
	$plan = ec_plan(); if ( false === $plan ) { exit( "ERR embedded list checksum mismatch\n" ); }
	$c = ec_show( $plan );
	if ( $v ) { echo '  ' . ( empty( $c['PLAN'] ) ? 'OK nothing left to apply' : 'NOT ALL DONE' ) . "\n"; }
	$b = ec_latest_backup(); echo 'latest backup: ' . ( $b ? basename( $b ) . ' (' . round( ( time() - filemtime( $b ) ) / 60 ) . ' min old, ' . ( ec_backup_fresh() ? 'fresh' : 'TOO OLD for apply' ) . ')' : 'none' ) . "\n";
	if ( ! $v ) { echo "Order: backup -> download -> apply -> verify -> cleanup\n"; }
	exit;
}
if ( 'backup' === $step ) {
	global $wpdb;
	if ( ! is_dir( $bdir ) && ! wp_mkdir_p( $bdir ) ) { echo "ERR cannot create {$bdir}\n"; exit; }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	$file = $bdir . '/live-' . gmdate( 'Ymd-His' ) . '.sql.gz';
	$gz = gzopen( $file, 'wb6' ); $m = $wpdb->dbh;
	gzwrite( $gz, '-- everythingcarp.co.uk live DB ' . gmdate( 'c' ) . " (UTC), before Rib Valley + Bake data fix\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n" );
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
	echo 'OK backup ' . basename( $file ) . ' tables=' . count( $tables ) . " rows={$rows} bytes=" . filesize( $file ) . ' sha256=' . hash_file( 'sha256', $file ) . "\n"; exit;
}
if ( 'download' === $step ) {
	$f = ec_latest_backup(); if ( ! $f ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo "ERR no backup\n"; exit; }
	header( 'Content-Type: application/gzip' ); header( 'Content-Disposition: attachment; filename="' . basename( $f ) . '"' ); header( 'Content-Length: ' . filesize( $f ) );
	readfile( $f ); exit;
}
if ( 'apply' === $step ) {
	global $wpdb;
	$plan = ec_plan(); if ( false === $plan ) { exit( "ERR embedded list checksum mismatch. Nothing changed.\n" ); }
	if ( ! ec_backup_fresh() ) { exit( "ERR no backup in the last 2 hours: run step=backup first. Nothing changed.\n" ); }
	$t = $wpdb->prefix . 'geodir_gd_place_detail'; $stamp = gmdate( 'Ymd-His' ); $before = array(); $revert = '';
	foreach ( $plan as $p ) { if ( 'PLAN' !== $p[0] ) { continue; } $r = $p[2]; $f = $p[1]['field'];
		$before[] = array( 'post_id' => (int) $r->post_id, 'title' => $r->post_title, 'field' => $f, 'before' => $r->v, 'after' => $p[3] );
		$revert .= "UPDATE `{$t}` SET `{$f}` = " . ( null === $r->v ? 'NULL' : $wpdb->prepare( '%s', $r->v ) ) . $wpdb->prepare( ' WHERE post_id = %d', $r->post_id ) . ( empty( $p[1]['num'] ) ? $wpdb->prepare( " AND `{$f}` = %s", $p[3] ) : $wpdb->prepare( " AND ABS( `{$f}` - %f ) < 0.001", (float) $p[3] ) ) . ";\n";
	}
	if ( ! $before ) { echo "Nothing to change:\n"; ec_show( $plan ); exit; }
	if ( ! is_dir( $bdir ) ) { wp_mkdir_p( $bdir ); }
	@file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" );
	if ( false === @file_put_contents( $bdir . "/ribbake-before-{$stamp}.json", wp_json_encode( $before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) )
		|| false === @file_put_contents( $bdir . "/ribbake-revert-{$stamp}.sql", "-- revert Rib Valley + Bake data fix {$stamp} UTC (only rows still holding the new value)\n" . $revert ) ) { exit( "ERR could not save before-values. Nothing changed.\n" ); }
	echo "== APPLY ==\nbefore-values saved: ec-db-backups/ribbake-before-{$stamp}.json (+ ribbake-revert-{$stamp}.sql)\n";
	$n = 0; $ids = array();
	foreach ( $before as $b ) {
		$f = $b['field'];
		$cond = null === $b['before'] ? " AND `{$f}` IS NULL" : $wpdb->prepare( " AND `{$f}` = %s", $b['before'] );
		$res = $wpdb->query( $wpdb->prepare( "UPDATE `{$t}` SET `{$f}` = %s WHERE post_id = %d", $b['after'], $b['post_id'] ) . $cond );
		$now = $wpdb->get_var( $wpdb->prepare( "SELECT `{$f}` FROM `{$t}` WHERE post_id = %d", $b['post_id'] ) );
		$ok = 1 === (int) $res && ( (string) $now === (string) $b['after'] || ( is_numeric( $now ) && abs( (float) $now - (float) $b['after'] ) < 0.001 ) );
		$n += $ok ? 1 : 0; $ids[] = $b['post_id'];
		echo ( $ok ? '  OK      ' : '  FAILED  ' ) . "post {$b['post_id']} {$b['title']} | {$f} | " . ( ec_empty( $b['before'] ) ? '(empty)' : $b['before'] ) . " -> {$b['after']}\n";
	}
	ec_flush( $ids );
	foreach ( $plan as $p ) { if ( 'PLAN' !== $p[0] ) { echo '  ' . str_pad( $p[0], 17 ) . " {$p[1]['title']} | {$p[1]['field']} | not changed" . ( $p[4] ? ' | ' . $p[4] : '' ) . "\n"; } }
	echo "updated {$n} of " . count( $before ) . " rows\nNEXT: step=verify\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";
