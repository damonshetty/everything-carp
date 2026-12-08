<?php
/**
 * 1.6.70 NIGHT-PARITY test: the night-fishing tag page must send visitors to the same list the Night fishing filter shows.
 * Needs the LOCAL test server (never the live site):  HTTP_HOST=127.0.0.1:8095 php night-parity-test.php
 * Checks redirects (301, target, kept filters, paging), that the target page answers 200, and that nearby tag pages are NOT redirected.
 */
$base = 'http://' . ( getenv( 'HTTP_HOST' ) ?: '127.0.0.1:8095' );
function hit( $url ) {
	$ctx = stream_context_create( array( 'http' => array( 'method' => 'GET', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 40 ) ) );
	$b   = @file_get_contents( $url, false, $ctx );
	$st  = 0;
	$loc = '';
	foreach ( (array) ( $http_response_header ?? array() ) as $h ) {
		if ( preg_match( '#^HTTP/\S+ (\d+)#', $h, $m ) ) {
			$st = (int) $m[1];
		}
		if ( 0 === stripos( $h, 'Location:' ) ) {
			$loc = trim( substr( $h, 9 ) );
		}
	}
	return array( $st, $loc, (string) $b );
}
$fail  = 0;
$cases = array(
	'tag page'                  => array( '/places/tags/night-fishing/', 301, '/places/?night=yes' ),
	'tag page, no slash'        => array( '/places/tags/night-fishing', 301, '/places/?night=yes' ),
	'tag page 3'                => array( '/places/tags/night-fishing/page/3/?species=carp', 301, '/places/page/3/?night=yes&species=carp' ),
	'other tag untouched'       => array( '/places/tags/pre-book/', 200, '' ),
	'places list untouched'     => array( '/places/?night=yes', 200, '' ),
);
foreach ( $cases as $name => $c ) {
	list( $st, $loc ) = hit( $base . $c[0] );
	$ok  = $st === $c[1] && ( '' === $c[2] || preg_replace( '#^https?://[^/]+#', '', $loc ) === $c[2] );
	if ( 200 === $c[1] && 200 !== $st ) {
		$ok = 200 === $st && ! $loc; // must answer itself, not redirect to the night list
	}
	$fail += $ok ? 0 : 1;
	echo str_pad( $name, 24 ) . ( $ok ? 'PASS' : 'FAIL' ) . "\tHTTP $st " . $loc . "\n";
}
list( $st, , $body ) = hit( $base . '/places/?night=yes' );
$n = preg_match( '/(\d+)\s+(?:fishing\s+)?venues?/i', $body, $m ) ? (int) $m[1] : -1;
echo 'filter page count shown: ' . $n . "\n";

// MUST-4: a single 301, then a 200, for the tag URL and /page/2/; old ?night=yes stays 200.
function follow_once( $url ) {
	$ctx = stream_context_create( array( 'http' => array( 'method' => 'GET', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 40 ) ) );
	@file_get_contents( $url, false, $ctx );
	$st = 0; $loc = '';
	foreach ( (array) ( $http_response_header ?? array() ) as $h ) {
		if ( preg_match( '#^HTTP/\S+ (\d+)#', $h, $m ) ) { $st = (int) $m[1]; }
		if ( 0 === stripos( $h, 'Location:' ) ) { $loc = trim( substr( $h, 9 ) ); }
	}
	return array( $st, $loc );
}
foreach ( array( '/places/tags/night-fishing/', '/places/tags/night-fishing/page/2/' ) as $path ) {
	list( $st, $loc ) = follow_once( $base . $path );
	$ok = ( 301 === $st && $loc && false === stripos( $loc, '/places/tags/night-fishing' ) );
	if ( $ok ) {
		list( $st2, $loc2 ) = follow_once( $loc );
		$ok = ( 200 === $st2 && ! $loc2 );
		echo "follow $path\t" . ( $ok ? 'PASS' : 'FAIL' ) . "\t301 -> $loc then HTTP $st2\n";
	} else {
		echo "follow $path\tFAIL\tHTTP $st $loc\n";
	}
	$fail += $ok ? 0 : 1;
}
list( $st, $loc ) = follow_once( $base . '/places/?night=yes' );
$ok = ( 200 === $st && ! $loc );
$fail += $ok ? 0 : 1;
echo 'old ?night=yes\t' . ( $ok ? 'PASS' : 'FAIL' ) . "\tHTTP $st $loc\n";

// MUST-4: rendered theme output must not still point at the old tag URL.
$pages = array( '/', '/places/', '/places/?night=yes', '/guides/carp-night-fishing/', '/places/raker-lakes/' );
$hits  = 0;
foreach ( $pages as $path ) {
	$ctx  = stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true, 'follow_location' => 1 ) ) );
	$html = (string) @file_get_contents( $base . $path, false, $ctx );
	if ( preg_match_all( '#https?://[^"\'\s>]*/places/tags/night-fishing/?#', $html, $mm ) || preg_match_all( '#(?:href|content)=["\']/?places/tags/night-fishing/?#', $html, $mm2 ) ) {
		$n = count( $mm[0] ?? array() ) + count( $mm2[0] ?? array() );
		$hits += $n;
		echo "grep $path\tFAIL\t$n leftover tag link(s)\n";
	} else {
		echo "grep $path\tPASS\n";
	}
}
if ( $hits ) { ++$fail; }
echo "leftover /places/tags/night-fishing/ links: $hits\n";

echo "\n# failed: $fail\n";
exit( $fail ? 1 : 0 );
