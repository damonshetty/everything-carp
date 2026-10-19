<?php
/**
 * 1.6.12 WINTER unit test (venue page Winter box). Run from a LOCAL WordPress root (theme active):
 *   php /path/to/winter-test.php /path/to/wp-root
 * Exit code 1 when any case fails. Uses fake rows only; the DB is not changed.
 */
$root = $argv[1] ?? getcwd();
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $root . '/wp-load.php';
$src  = 'https://example.co.uk/camping/ (read 2026-10-19)';
$fut  = gmdate( 'Y-m-d', time() + 30 * DAY_IN_SECONDS );
$past = gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS );
$cases = array(
	// row, expected state, html must contain (or '' = no box)
	array( array( 'winter_open' => 'yes', 'winter_notes' => 'open all year round', 'winter_source' => $src, 'winter_until' => $fut ), 'yes', 'Open in winter' ),
	array( array( 'winter_open' => 'closed', 'winter_notes' => 'site closed 13 November 2026 to 1 March 2027', 'winter_source' => $src, 'winter_until' => $fut ), 'closed', 'Winter closure' ),
	array( array( 'winter_open' => 'closed', 'winter_notes' => 'old closure', 'winter_source' => $src, 'winter_until' => $past ), '', '' ), // past: hidden
	array( array( 'winter_open' => 'yes', 'winter_notes' => 'no until set', 'winter_source' => $src, 'winter_until' => '' ), 'yes', 'checked 19 Oct 2026' ),
	array( array( 'winter_open' => '', 'winter_notes' => 'fishing open all year', 'winter_source' => $src ), '', '' ), // blank: never labelled
	array( array( 'winter_open' => 'unknown' ), '', '' ),
	array( array(), '', '' ), // columns missing (theme before data): no box, no notice
	array( array( 'winter_open' => 'yes', 'winter_notes' => '<b>x</b> & y', 'winter_source' => 'javascript:alert(1) (read 2026-10-19)' ), 'yes', 'X &amp; y' ), // escaped, no bad link
);
$fail = 0;
foreach ( $cases as $i => $c ) {
	$st = ukfd_winter_state( $c[0] );
	$h  = ukfd_winter_box_html( $c[0] );
	$ok = $st === $c[1] && ( '' === $c[2] ? '' === $h : false !== strpos( $h, $c[2] ) ) && false === strpos( $h, 'javascript:' ) && false === strpos( $h, '<b>' );
	$fail += $ok ? 0 : 1;
	echo ( $ok ? 'PASS' : 'FAIL' ) . "\t{$i}\tstate=" . json_encode( $st ) . "\t" . substr( wp_strip_all_tags( $h ), 0, 90 ) . "\n";
}
echo $fail ? "FAILED {$fail}\n" : "ALL PASS\n";
exit( $fail ? 1 : 0 );
