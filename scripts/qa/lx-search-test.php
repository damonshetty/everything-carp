<?php
/**
 * 1.6.13 LX-SEARCH unit test: typed lake-exclusive words => ?lx=yes (ukfd_sp_intent). Run from a LOCAL WordPress root:
 *   php /path/to/lx-search-test.php /path/to/wp-root > out.tsv
 * Exit code 1 when any case fails.
 */
$root = $argv[1] ?? getcwd();
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $root . '/wp-load.php';
$cases = array(
	// query => expected: lx (bool), other filter keys that must be set, keyword left
	array( 'exclusive lake', true, array(), '' ),
	array( 'lake exclusive', true, array(), '' ),
	array( 'Lake Exclusive', true, array(), '' ),
	array( 'exclusive lakes', true, array(), '' ),
	array( 'exclusive hire', true, array(), '' ),
	array( 'whole lake hire', true, array(), '' ),
	array( 'whole lake', true, array(), '' ),
	array( 'exclusive', true, array(), '' ),
	array( 'exclusive use', true, array(), '' ),
	array( 'hire the whole lake', true, array(), '' ),
	array( 'book the whole lake', true, array(), '' ),
	array( 'exclusive lake hire kent', true, array( 'county' ), '' ),
	array( 'carp exclusive lake', true, array( 'species' ), '' ),
	array( 'whole lake hire with lodges', true, array( 'acc' ), '' ),
	array( 'exclusive lake night fishing', true, array( 'night' ), '' ),
	array( 'lake exclusive essex', true, array( 'county' ), '' ),
	// must NOT become lake exclusive
	array( 'hire', false, array( 'fac' ), '' ),           // tackle hire
	array( 'tackle hire', false, array( 'fac' ), '' ),
	array( 'book online', false, array( 'book' ), '' ),
	array( 'lake', false, array(), '' ),                 // filler only (unchanged behaviour: no filter)
	array( 'linear fisheries', false, array(), null ),   // venue name: plain search
	array( 'hot tub', false, array( 'acc' ), '' ),
);
$fail = 0;
echo "query\texpect_lx\tgot_lx\tfilters\tplace\tkeyword\tresult\n";
foreach ( $cases as $c ) {
	list( $q, $want, $keys, $kw ) = $c;
	$x   = ukfd_sp_intent( $q );
	$f   = $x['f'] ?? array();
	$got = isset( $f['lx'] ) && 'yes' === $f['lx'];
	$ok  = $got === $want;
	foreach ( $keys as $k ) {
		if ( 'county' === $k ) {
			$ok = $ok && $x && ! empty( $x['place'] ) && 'county' === $x['place']['type'];
		} else {
			$ok = $ok && isset( $f[ $k ] );
		}
	}
	if ( null === $kw ) {
		$ok = $ok && ! $x;
	} elseif ( $x ) {
		$ok = $ok && $kw === $x['kw'];
	}
	$fail += $ok ? 0 : 1;
	printf( "%s\t%s\t%s\t%s\t%s\t%s\t%s\n", $q, $want ? 'yes' : 'no', $got ? 'yes' : 'no', $x ? wp_json_encode( $f ) : '(plain keyword search)', $x && $x['place'] ? $x['place']['type'] . ':' . $x['place']['label'] : '', $x ? $x['kw'] : $q, $ok ? 'PASS' : 'FAIL' );
}
printf( "# lake-exclusive venues tagged: %d; cases: %d; failed: %d\n", ukfd_lx_count(), count( $cases ), $fail );
exit( $fail ? 1 : 0 );
