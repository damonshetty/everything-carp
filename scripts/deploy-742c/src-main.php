<?php
/* Everything Carp: one-off DATA-ONLY update, Spring Heath #742 concessions (owner-reported 4 Nov 2026, Damon approved 4 Nov 11:05). No theme or code change; expects live theme 1.6.63.
   Upload next to wp-config.php. Steps (?t=TOKEN&step=...): check | backup | download | dry | apply | verify | rollback (dry; &apply=1) | cleanup. 404 without token.
   Expires 6 h after first use, hard cap 24 h after build. apply writes only 4 columns of #742 and only if live still equals the expected current values. */
$EC_TOKEN_SHA = '__TOKEN__';
const EC_THEME = '1.6.63';
const EC_EXPIRES = __EXPIRES__;
const EC_UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36 ukfd-verify-bot';
if ( ! isset( $_GET['t'] ) || ! hash_equals( $EC_TOKEN_SHA, hash( 'sha256', (string) $_GET['t'] ) ) ) { http_response_code( 404 ); exit; }
if ( time() > EC_EXPIRES ) { http_response_code( 404 ); @unlink( __FILE__ ); exit; }
@set_time_limit( 600 ); @ini_set( 'memory_limit', '512M' );
$dir = __DIR__; $cur = $dir . '/wp-content/themes/ukfd-child'; $bdir = dirname( $dir ) . '/ec-db-backups';
$step = isset( $_GET['step'] ) ? (string) $_GET['step'] : 'check';
$apply = isset( $_GET['apply'] ) && '1' === (string) $_GET['apply'];
if ( 'download' !== $step ) { header( 'Content-Type: text/plain; charset=utf-8' ); }
header( 'X-Robots-Tag: noindex, nofollow' ); header( 'Cache-Control: no-store' );
function ec_gone() { echo ( @unlink( __FILE__ ) ? 'runner deleted' : 'runner delete FAILED (delete ' . basename( __FILE__ ) . ' by hand)' ) . "\n"; }
function ec_ver( $d ) { $s = @file_get_contents( $d . '/style.css' ); return $s && preg_match( '/^Version:\s*(\S+)/m', $s, $m ) ? $m[1] : '?'; }
__FNS__
$ec_fu = $bdir . '/ec-742c-first-use.txt'; if ( ! is_dir( $bdir ) ) { @mkdir( $bdir, 0755, true ); @file_put_contents( $bdir . '/.htaccess', "Require all denied\nDeny from all\n" ); } if ( ! is_file( $ec_fu ) ) { @file_put_contents( $ec_fu, (string) time() ); } $ec_first = (int) @file_get_contents( $ec_fu ); if ( ! $ec_first || time() - $ec_first > 6 * 3600 ) { echo "Expired (over 6 hours since first use).\n"; ec_gone(); exit; }
if ( 'download' !== $step && 'cleanup' !== $step ) { require $dir . '/wp-load.php'; }
$S = json_decode( <<<'EC742C'
__SPEC__
EC742C
, true );
function ec_row() { global $wpdb, $S; $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'gd_place' AND post_status = 'publish' AND post_title = %s", $S['id'], $S['title'] ) ); if ( ! $pid ) { return null; } return (array) $wpdb->get_row( $wpdb->prepare( 'SELECT `' . implode( '`,`', array_keys( $S['new'] ) ) . "` FROM {$wpdb->prefix}geodir_gd_place_detail WHERE post_id = %d", $pid ), ARRAY_A ); }
function ec_cmp( $r, $want ) { $d = array(); foreach ( $want as $k => $v ) { if ( (string) $r[ $k ] !== (string) $v ) { $d[] = $k; } } return $d; }
function ec_plan() { global $S; $r = ec_row(); if ( ! $r ) { return array( 'skip', 'Spring Heath #742 NOT FOUND (id/title mismatch): nothing will be written' ); }
	if ( ! ec_cmp( $r, $S['new'] ) ) { return array( 'done', 'Spring Heath #742: already updated' ); }
	$d = ec_cmp( $r, $S['old'] ); $o = '';
	foreach ( $S['new'] as $k => $v ) { $o .= "   {$k}: '" . $r[ $k ] . "'" . ( in_array( $k, $d, true ) ? ' (LIVE DIFFERS from expected)' : " -> '{$v}'" ) . "\n"; }
	return $d ? array( 'skip', "Spring Heath #742: live values differ from expected (" . implode( ', ', $d ) . ") - SKIPPED, nothing written:\n" . $o ) : array( 'go', "Spring Heath #742: would update 4 fields:\n" . $o );
}
function ec_page() { global $S; $u = get_permalink( (int) $S['id'] ); return $u ? ec_get( wp_make_link_relative( $u ) ) : array( 0, '' ); }
if ( 'check' === $step ) {
	echo "== CHECK (nothing changed) ==\n1. theme live " . ec_ver( $cur ) . ' | expected ' . EC_THEME . ': ' . ( EC_THEME === ec_ver( $cur ) ? 'OK' : 'NO - stop' ) . "\n";
	$b = ec_latest_backup(); echo '2. latest backup: ' . ( $b ? basename( $b ) . ' (' . round( ( time() - filemtime( $b ) ) / 60 ) . ' min old)' : 'none' ) . "\n";
	echo '3. flags (must stay off): ' . ec_flags() . ( ec_flags_off() ? ' OK' : ' NOT OFF: stop' ) . "\n";
	list( $c, $h ) = ec_page(); echo "4. #742 page HTTP {$c} | GBP 0 " . ec_gbp0( $h ) . ' | PHP errors ' . ec_phperr( $h ) . "\n";
	list( , $m ) = ec_plan(); echo '5. ' . $m . "\nOrder: backup -> download -> (copy to PC + hash check) -> dry -> apply -> verify -> cleanup\n"; exit;
}
__BACKUP__
if ( 'dry' === $step ) { list( $e, $m ) = ec_plan(); echo "== DRY RUN (nothing changed) ==\n{$m}\n" . ( 'go' === $e ? "NEXT: step=apply\n" : '' ); exit; }
if ( 'apply' === $step ) {
	echo "== APPLY ==\n";
	if ( EC_THEME !== ec_ver( $cur ) ) { exit( 'ERROR theme is ' . ec_ver( $cur ) . ', expected ' . EC_THEME . ". Nothing changed.\n" ); }
	if ( ! ec_backup_fresh() ) { exit( "ERROR no backup in the last 2 hours: run step=backup. Nothing changed.\n" ); }
	if ( ! ec_flags_off() ) { exit( 'ERROR flags not off: ' . ec_flags() . ". Nothing changed.\n" ); }
	list( $e, $m ) = ec_plan(); if ( 'go' !== $e ) { exit( $m . "\n" ); }
	global $wpdb; $ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', $S['new'], array( 'post_id' => (int) $S['id'] ) );
	clean_post_cache( (int) $S['id'] ); wp_cache_delete( 'gd_post_' . $S['id'], 'gd_post' );
	echo 'Spring Heath #742: ' . ( $ok ? 'UPDATED' : 'update FAILED' ) . "\n" . $m . ec_flush_all() . "\nNEXT: step=verify\n"; exit;
}
if ( 'verify' === $step ) {
	$ok = array(); $no = array(); $t = function ( $c, $l ) use ( &$ok, &$no ) { if ( $c ) { $ok[] = $l; } else { $no[] = $l; } };
	$r = ec_row(); $t( $r && ! ec_cmp( $r, $S['new'] ), 'DB: 4 fields hold the new values' );
	list( $c, $h ) = ec_page(); $x = ec_txt( $h );
	$t( 200 === $c, "#742 page HTTP {$c}" ); $t( ec_clean( $h ), 'no £0, no PHP errors' );
	$t( false !== stripos( $x, 'father and son (under-16) £15' ), "shows 'father and son (under-16) £15'" );
	$t( false === stripos( $x, 'OAPs' ) && false === stripos( $x, 'parent and child' ), 'no OAP / parent and child wording' );
	$t( (bool) preg_match( '/£10\b/u', $x ), 'still shows £10 day ticket' ); $t( ! preg_match( '/\bTBC\b/', $x ), 'no TBC' );
	$t( false !== stripos( $x, 'no walk-ups' ) && false !== stripos( $x, 'cabin guests only (up to 2, small charge)' ), 'residential opener + dogs chip kept' );
	$t( false === stripos( $x, 'btinternet' ) && false === stripos( $x, 'owner-reported' ), 'internal source note not shown' );
	$t( ec_flags_off(), 'flags off: ' . ec_flags() );
	list( $hc, $hh ) = ec_get( '/' ); $t( 200 === $hc && ec_clean( $hh ), "homepage HTTP {$hc}, clean" );
	echo "== VERIFY ==\n"; foreach ( $ok as $l ) { echo "OK  {$l}\n"; } foreach ( $no as $l ) { echo "NO  {$l}\n"; }
	echo ( $no ? "SOME CHECKS FAILED: stop and report (step=rollback dry, then rollback&apply=1)\n" : "ALL OK\nNEXT: step=cleanup\n" ); exit;
}
if ( 'rollback' === $step ) {
	$r = ec_row(); echo $apply ? "== ROLLBACK ==\n" : "== ROLLBACK DRY RUN (nothing changed; add &apply=1) ==\n";
	if ( ! $r || ec_cmp( $r, $S['new'] ) ) { exit( "live does not hold the new values - nothing to roll back\n" ); }
	if ( ! $apply ) { exit( "would restore the 4 fields to the pre-update values\n" ); }
	global $wpdb; $ok = false !== $wpdb->update( $wpdb->prefix . 'geodir_gd_place_detail', $S['old'], array( 'post_id' => (int) $S['id'] ) ); clean_post_cache( (int) $S['id'] );
	echo ( $ok ? 'RESTORED' : 'restore FAILED' ) . "\n" . ec_flush_all() . "\n"; exit;
}
if ( 'cleanup' === $step ) { ec_gone(); echo "backups kept in {$bdir}\n"; exit; }
echo "unknown step\n";
