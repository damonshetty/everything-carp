<?php
/**
 * 1.6.70 PLAIN-SEARCH test set: 40 realistic plain-English queries with the filters, place and "not understood" words each must give.
 * Run from a LOCAL WordPress root that holds the site data (never the live site):
 *   php plain-search-test.php /path/to/wp-root
 * Exit code 1 when any case fails. Uses ukfd_sp_intent() exactly as the search page does.
 *
 * Case format: query => array(
 *   'f'   => filters that must be present (key => value; fac / acc / type are lists),
 *   'no'  => filter keys that must NOT be present,
 *   'pl'  => 'type:Label' of the place, or null for none, or false to skip the check,
 *   'dist'=> expected radius in miles (place types with a centre point), optional,
 *   'dnu' => words that must be listed as not understood (all and only these), optional,
 *   'chips' => number of removable chips expected including the place chip, optional )
 */
$root = $argv[1] ?? getcwd();
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $root . '/wp-load.php';
$cases = array(
	// the brief's own example
	'night fishing near Leeds under £20 with toilets'                  => array( 'f' => array( 'night' => 'yes', 'maxp' => 20, 'fac' => array( 'toilets' ) ), 'pl' => 'place:Leeds', 'dnu' => array(), 'chips' => 4 ),
	// price wording
	'carp lakes in Kent under £30 with cafe'                           => array( 'f' => array( 'species' => 'carp', 'maxp' => 30, 'fac' => array( 'cafe' ) ), 'pl' => 'county:Kent', 'dnu' => array() ),
	'pike fishing near Manchester up to £12'                           => array( 'f' => array( 'species' => 'pike', 'maxp' => 12 ), 'pl' => 'town:Manchester', 'dnu' => array() ),
	'night fishing £20 or less in Lincolnshire'                        => array( 'f' => array( 'night' => 'yes', 'maxp' => 20 ), 'pl' => 'county:Lincolnshire', 'dnu' => array() ),
	'no more than £15 day ticket Hampshire'                            => array( 'f' => array( 'ticket' => 'day', 'maxp' => 15 ), 'pl' => 'county:Hampshire', 'dnu' => array() ),
	'carp fishing below 25 pounds near Norwich'                        => array( 'f' => array( 'species' => 'carp', 'maxp' => 25 ), 'pl' => 'place:Norwich', 'dnu' => array() ),
	'camping and night fishing Cornwall under £50'                     => array( 'f' => array( 'night' => 'yes', 'maxp' => 50, 'acc' => array( 'camping' ) ), 'pl' => 'county:Cornwall', 'dnu' => array() ),
	'specimen carp near Oxford under £40'                              => array( 'f' => array( 'spec' => 'yes', 'species' => 'carp', 'maxp' => 40 ), 'pl' => 'town:Oxford', 'dnu' => array() ),
	'I want to go night fishing near Leeds for under £20 with toilets please' => array( 'f' => array( 'night' => 'yes', 'maxp' => 20, 'fac' => array( 'toilets' ) ), 'pl' => 'place:Leeds', 'dnu' => array() ),
	'under £10 carp'                                                   => array( 'f' => array( 'le10' => 'yes', 'species' => 'carp' ), 'no' => array( 'maxp' ), 'pl' => null, 'dnu' => array() ), // £10 is the existing £10-or-less filter
	'cheap carp fishing in Kent'                                       => array( 'f' => array( 'le10' => 'yes', 'species' => 'carp' ), 'pl' => 'county:Kent', 'dnu' => array() ),
	'carp under 4 pounds'                                              => array( 'f' => array( 'species' => 'carp' ), 'no' => array( 'maxp' ), 'pl' => null ), // below the 5 pound floor: not a price cap
	// distance
	'within 15 miles of Nottingham night fishing'                      => array( 'f' => array( 'night' => 'yes' ), 'pl' => 'town:Nottingham', 'dist' => 15, 'dnu' => array() ),
	'day ticket carp within 10 miles of Manchester'                    => array( 'f' => array( 'ticket' => 'day', 'species' => 'carp' ), 'pl' => 'town:Manchester', 'dist' => 10, 'dnu' => array() ),
	'carp 30 miles from Cardiff'                                       => array( 'f' => array( 'species' => 'carp' ), 'pl' => 'county:Cardiff', 'dnu' => array( '30 miles (a distance only works with a town or postcode)' ) ), // Cardiff is a county here: no radius, and we say so
	// Derry / Londonderry and spelling
	'night fishing in Derry'                                           => array( 'f' => array( 'night' => 'yes' ), 'pl' => 'place:Derry', 'dnu' => array() ),
	'night fishing Londonderry under £25'                              => array( 'f' => array( 'night' => 'yes', 'maxp' => 25 ), 'pl' => 'place:Derry', 'dnu' => array() ),
	'carp fishing in Londonderry with parking'                         => array( 'f' => array( 'species' => 'carp', 'fac' => array( 'parking' ) ), 'pl' => 'place:Derry', 'dnu' => array() ),
	'night fishing near Edinburough'                                   => array( 'f' => array( 'night' => 'yes' ), 'pl' => 'place:Edinburgh', 'dnu' => array() ),
	'carp near manchestor with toilets'                                => array( 'f' => array( 'species' => 'carp', 'fac' => array( 'toilets' ) ), 'pl' => 'town:Manchester', 'dnu' => array() ),
	'day tickets near Belfast under £15 with toilets and parking'      => array( 'f' => array( 'ticket' => 'day', 'maxp' => 15, 'fac' => array( 'toilets', 'parking' ) ), 'pl' => 'place:Belfast', 'dnu' => array() ),
	// facilities, types, water, stay
	'disabled access carp lake near Birmingham'                        => array( 'f' => array( 'species' => 'carp', 'fac' => array( 'disabled_access' ) ), 'pl' => 'place:Birmingham', 'dnu' => array() ),
	'club water in Essex with toilets'                                 => array( 'f' => array( 'type' => array( 'club' ), 'fac' => array( 'toilets' ) ), 'pl' => 'county:Essex', 'dnu' => array() ),
	'dog friendly lake near Sheffield'                                 => array( 'f' => array( 'fac' => array( 'dogs' ) ), 'pl' => 'place:Sheffield', 'dnu' => array() ),
	'carp fishing with a hot tub near Lincoln'                         => array( 'f' => array( 'species' => 'carp', 'acc' => array( 'hottub' ) ), 'pl' => 'place:Lincoln', 'dnu' => array() ),
	'show me lodges near Cardiff with night fishing'                   => array( 'f' => array( 'night' => 'yes', 'acc' => array( 'lodges' ) ), 'pl' => 'county:Cardiff', 'dnu' => array() ),
	'catfish lakes in Norfolk'                                         => array( 'f' => array( 'species' => 'catfish' ), 'pl' => 'county:Norfolk', 'dnu' => array() ),
	'tench fishing in Wales'                                           => array( 'f' => array( 'species' => 'tench' ), 'pl' => 'country:Wales', 'dnu' => array() ),
	'OX29 night fishing'                                               => array( 'f' => array( 'night' => 'yes' ), 'pl' => 'pc:OX29', 'dnu' => array() ),
	'river fishing in Kent'                                            => array( 'f' => array( 'water' => 'river' ), 'pl' => 'county:Kent', 'dnu' => array() ),
	'best carp venues near me with toilets'                            => array( 'f' => array( 'species' => 'carp', 'fac' => array( 'toilets' ) ), 'pl' => null, 'dnu' => array() ),
	// St names
	'carp st albans'                                                   => array( 'f' => array( 'species' => 'carp' ), 'pl' => 'town:St Albans', 'dnu' => array() ),
	// leftover words are reported, never searched
	'night fishing near Leeds with unicorn showers'                    => array( 'f' => array( 'night' => 'yes', 'fac' => array( 'showers' ) ), 'pl' => 'place:Leeds', 'dnu' => array( 'unicorn' ) ),
	'gibberish words near Leeds'                                       => array( 'f' => array(), 'pl' => 'place:Leeds', 'dnu' => array(), 'kw' => 'gibberish words' ), // one signal only (the place): old keyword behaviour kept
	'fishing words near Leeds with toilets'                            => array( 'f' => array( 'fac' => array( 'toilets' ) ), 'pl' => 'place:Leeds', 'dnu' => array( 'words' ) ),
	'night fishing near Leeds under £20 with toilets and unicorns'     => array( 'f' => array( 'night' => 'yes', 'maxp' => 20, 'fac' => array( 'toilets' ) ), 'pl' => 'place:Leeds', 'dnu' => array( 'unicorns' ), 'chips' => 4 ),
	'toilets parking showers Surrey night fishing 10 miles'            => array( 'f' => array( 'night' => 'yes', 'fac' => array( 'toilets', 'parking', 'showers' ) ), 'pl' => 'county:Surrey' ), // a radius needs a town: reported
	// must stay as they were (single-thing queries are not turned into sentences)
	'carp'                                                             => array( 'null' => true ),
	'linear fisheries'                                                 => array( 'null' => true ),
	'telford aa'                                                       => array( 'null' => true ),
	'pole fishing'                                                     => array( 'null' => true ),
	'mirror carp'                                                      => array( 'null' => true ), // unchanged: plain keyword search
);
$fail = 0;
echo "query\tresult\tdetail\n";
foreach ( $cases as $q => $e ) {
	$x   = ukfd_sp_intent( $q );
	$bad = array();
	if ( ! empty( $e['null'] ) ) {
		if ( null !== $x ) {
			$bad[] = 'expected a plain keyword search (null)';
		}
	} elseif ( ! $x ) {
		$bad[] = 'parser returned null';
	} else {
		foreach ( $e['f'] ?? array() as $k => $v ) {
			$got = $x['f'][ $k ] ?? null;
			if ( is_array( $v ) ) {
				sort( $v );
				$g = (array) $got;
				sort( $g );
				if ( $g !== $v ) {
					$bad[] = "filter $k: want " . json_encode( $v ) . ' got ' . json_encode( $got );
				}
			} elseif ( (string) $got !== (string) $v ) {
				$bad[] = "filter $k: want $v got " . json_encode( $got );
			}
		}
		foreach ( $e['no'] ?? array() as $k ) {
			if ( isset( $x['f'][ $k ] ) ) {
				$bad[] = "filter $k must not be set";
			}
		}
		if ( array_key_exists( 'pl', $e ) && false !== $e['pl'] ) {
			$pl = $x['place'] ? $x['place']['type'] . ':' . $x['place']['label'] : null;
			if ( $pl !== $e['pl'] && ! ( null === $e['pl'] && $x['nm'] ) ) {
				$bad[] = 'place: want ' . json_encode( $e['pl'] ) . ' got ' . json_encode( $pl );
			}
		}
		if ( isset( $e['dist'] ) && (int) ( $x['place']['dist'] ?? 0 ) !== $e['dist'] ) {
			$bad[] = 'radius: want ' . $e['dist'] . ' got ' . json_encode( $x['place']['dist'] ?? null );
		}
		if ( isset( $e['dnu'] ) ) {
			$d = array_values( $x['dnu'] );
			if ( $d !== $e['dnu'] ) {
				$bad[] = 'not understood: want ' . json_encode( $e['dnu'] ) . ' got ' . json_encode( $d );
			}
		}
		if ( isset( $e['kw'] ) && trim( (string) $x['kw'] ) !== $e['kw'] ) {
			$bad[] = 'keywords: want ' . $e['kw'] . ' got ' . json_encode( $x['kw'] );
		}
		if ( isset( $e['chips'] ) && count( ukfd_ps_chip_rows( $x ) ) !== $e['chips'] ) {
			$bad[] = 'chips: want ' . $e['chips'] . ' got ' . count( ukfd_ps_chip_rows( $x ) );
		}
		if ( ! empty( $x['f']['maxp'] ) ) { // a price cap must reach the SQL
			if ( false === strpos( ukfd_filter_sql( array( 'maxp' => $x['f']['maxp'] ), 'd' ), '<= ' . (int) $x['f']['maxp'] ) ) {
				$bad[] = 'maxp not in SQL';
			}
		}
	}
	$fail += $bad ? 1 : 0;
	echo $q . "\t" . ( $bad ? 'FAIL' : 'PASS' ) . "\t" . implode( '; ', $bad ) . "\n";
}
// the 5-pound floor and 200 ceiling, checked through the real request path (needs the local test server on HTTP_HOST; skipped if it is not up)
$base = 'http://' . ( getenv( 'HTTP_HOST' ) ?: '127.0.0.1:8095' );
$ping = @file_get_contents( $base . '/places/', false, stream_context_create( array( 'http' => array( 'timeout' => 20, 'ignore_errors' => true ) ) ) );
if ( false === $ping ) {
	echo "# maxp bounds: SKIPPED (no local server at $base)\n";
} else {
	foreach ( array( '4' => false, '5' => true, '20' => true, '200' => true, '201' => false, 'abc' => false, '20.5' => false, '-5' => false ) as $val => $ok ) {
		$h   = (string) @file_get_contents( $base . '/places/?maxp=' . rawurlencode( $val ), false, stream_context_create( array( 'http' => array( 'timeout' => 30, 'ignore_errors' => true ) ) ) );
		$got = false !== strpos( $h, 'Day ticket &pound;' . (int) $val . ' or less' ) || false !== strpos( $h, 'Day ticket £' . (int) $val . ' or less' );
		if ( $got !== $ok ) {
			++$fail;
			echo "maxp=$val\tFAIL\twant " . ( $ok ? 'chip' : 'no chip' ) . "\n";
		} else {
			echo "maxp=$val\tPASS\n";
		}
	}
}
// 1.6.70 review MUST-1, MUST-2, SHOULD-5, SHOULD-6: rendered /search/ list for the brief's example query.
if ( false !== $ping ) {
	$q    = rawurlencode( 'night fishing near Leeds under £20 with toilets and unicorns' );
	$url  = $base . '/search/?geodir_search=1&stype=gd_place&s=' . $q;
	$html = (string) @file_get_contents( $url, false, stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true ) ) ) );
	$checks = array(
		'short H1'              => false !== strpos( $html, '<h1>Night fishing near Leeds</h1>' ),
		'subline'               => (bool) preg_match( '/class="uf-h1sub"[^>]*>1 venue within 25 miles with day tickets of £20 or less and toilets\.</', $html ),
		'no long H1'            => false === strpos( $html, 'Fishing venues with day tickets of £20 or less and night fishing' ),
		'dnu link present'      => false !== strpos( $html, 'Search for “unicorns” as a keyword' ) || false !== strpos( $html, 'Search for &ldquo;unicorns&rdquo; as a keyword' ) || false !== strpos( $html, "Search for \u{201C}unicorns\u{201D} as a keyword" ),
		'no bivvy hint'         => false === strpos( $html, 'Fishing overnight in your bivvy' ),
		'no quick-chip row'     => false === strpos( $html, 'class="uf-qchips"' ),
		'active chips stay'     => false !== strpos( $html, 'class="uf-achips"' ) && false !== strpos( $html, 'Day ticket £20 or less' ),
		'filter checkboxes stay'=> false !== strpos( $html, 'name="night"' ) || false !== strpos( $html, "name='night'" ),
	);
	foreach ( $checks as $name => $ok ) {
		if ( ! $ok ) { ++$fail; }
		echo "render $name\t" . ( $ok ? 'PASS' : 'FAIL' ) . "\n";
	}


	$sh = (string) @file_get_contents( $base . '/?s=' . $q, false, stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true ) ) ) );
	$okh = false !== strpos( $sh, '<h1 class="uf-ws-h">Search results</h1>' )
		&& false === strpos( $sh, 'Search results for “night fishing' )
		&& false !== strpos( $sh, 'name="s"' ) && false !== strpos( $sh, 'unicorns' );
	if ( ! $okh ) { ++$fail; }
	echo "render /?s= H1 is Search results\t" . ( $okh ? 'PASS' : 'FAIL' ) . "\n";
}

echo "\n# cases: " . count( $cases ) . '; failed: ' . $fail . "\n";
exit( $fail ? 1 : 0 );
