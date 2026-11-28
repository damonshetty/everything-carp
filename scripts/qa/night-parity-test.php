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
echo "\n# failed: $fail\n";
exit( $fail ? 1 : 0 );
