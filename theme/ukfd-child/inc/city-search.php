<?php
/**
 * CITY-SEARCH (trial, approved by Damon 30 Oct 2026): a search that is just a UK city or big town ("Manchester",
 * "Brum", "Edinburough", "Stoke on Trent") is always a "near X" radius search: 20 miles (London 15), commercial
 * fisheries first, then nearest; widened to 30 then 50 miles when fewer than 5 venues are found (and the page says so).
 * Exact names and aliases win over close spellings, and a close spelling that fits two cities (Derry / Derby) is not
 * guessed. Only a whole-query match counts, so "carp Manchester", "County Derry", postcodes, counties and towns
 * that are not on this list keep their old behaviour.
 */
defined( 'ABSPATH' ) || exit;

/** name => array( lat, lon, aliases ). Centres: city centre / town hall. */
function ukfd_city_list() {
	return array(
		'London'        => array( 51.5074, -0.1278, array( 'greater london', 'london city', 'central london', 'londen', 'lundon' ) ),
		'Birmingham'    => array( 52.4862, -1.8904, array( 'brum', 'birmingam', 'brimingham', 'birmigham' ) ),
		'Manchester'    => array( 53.4808, -2.2426, array( 'manchestor', 'manchster', 'manchesta' ) ),
		'Leeds'         => array( 53.8008, -1.5491, array( 'leeds city centre' ) ),
		'Liverpool'     => array( 53.4084, -2.9916, array( 'liverpol', 'liverpoool', 'liverpul' ) ),
		'Sheffield'     => array( 53.3811, -1.4701, array( 'sheffeild', 'shefield', 'sheffied' ) ),
		'Bristol'       => array( 51.4545, -2.5879, array( 'brisol', 'bristo' ) ),
		'Glasgow'       => array( 55.8642, -4.2518, array( 'glasow', 'glasgo', 'glascow' ) ),
		'Edinburgh'     => array( 55.9533, -3.1883, array( 'edinburough', 'edinbrugh', 'edinborough', 'edinburgh city', 'edinbugh', 'edinburg', 'embra' ) ),
		'Cardiff'       => array( 51.4816, -3.1791, array( 'cardif', 'caerdydd' ) ),
		'Belfast'       => array( 54.5973, -5.9301, array( 'belfst', 'belfest' ) ),
		'Newcastle upon Tyne' => array( 54.9783, -1.6178, array( 'newcastle', 'newcastle upon tyne', 'newcastle on tyne', 'toon' ) ),
		'Nottingham'    => array( 52.9548, -1.1581, array( 'notingham', 'nottingam', 'nottinham', 'notts city' ) ),
		'Leicester'     => array( 52.6369, -1.1398, array( 'leicestor', 'lester', 'leceister', 'leicster' ) ),
		'Coventry'      => array( 52.4068, -1.5197, array( 'coventy', 'coventery' ) ),
		'Bradford'      => array( 53.7960, -1.7594, array( 'bradfrod', 'bradfor' ) ),
		'Hull'          => array( 53.7676, -0.3274, array( 'kingston upon hull', 'kingston-upon-hull', 'hull city' ) ),
		'Stoke-on-Trent' => array( 53.0027, -2.1794, array( 'stoke', 'stoke on trent', 'stoke upon trent', 'the potteries' ) ),
		'Wolverhampton' => array( 52.5862, -2.1288, array( 'wolverhampon', 'wolves', 'wolverhamton' ) ),
		'Derby'         => array( 52.9225, -1.4746, array( 'darby' ) ),
		'Swansea'       => array( 51.6214, -3.9436, array( 'swansee', 'abertawe' ) ),
		'Southampton'   => array( 50.9097, -1.4044, array( 'southhampton', 'soton', 'southamton' ) ),
		'Portsmouth'    => array( 50.8198, -1.0880, array( 'portsmith', 'pompey', 'portsmoth' ) ),
		'Plymouth'      => array( 50.3755, -4.1427, array( 'plymoth', 'plymuth' ) ),
		'Norwich'       => array( 52.6309, 1.2974, array( 'norwhich', 'norwch' ) ),
		'Aberdeen'      => array( 57.1497, -2.0943, array( 'aberdeen city', 'abeerdeen', 'aberdean' ) ),
		'Dundee'        => array( 56.4620, -2.9707, array( 'dundea', 'dundie' ) ),
		'Derry'         => array( 54.9966, -7.3086, array( 'londonderry', 'derry city', 'derry londonderry', 'derry/londonderry', 'stroke city' ) ),
		'York'          => array( 53.9600, -1.0873, array( 'york city' ) ),
		'Oxford'        => array( 51.7520, -1.2577, array( 'oxfrod', 'oxfor' ) ),
		'Cambridge'     => array( 52.2053, 0.1218, array( 'cambrige', 'cambridg', 'cambirdge' ) ),
		'Brighton'      => array( 50.8225, -0.1372, array( 'brighton and hove', 'brighton & hove', 'brigton' ) ),
		'Reading'       => array( 51.4543, -0.9781, array() ),
		'Milton Keynes' => array( 52.0406, -0.7594, array( 'mk', 'milton keynse' ) ),
		'Northampton'   => array( 52.2405, -0.9027, array( 'northamton' ) ),
		'Luton'         => array( 51.8787, -0.4200, array() ),
		'Peterborough'  => array( 52.5695, -0.2405, array( 'peterbourgh', 'peterborogh' ) ),
		'Ipswich'       => array( 52.0567, 1.1482, array() ),
		'Exeter'        => array( 50.7184, -3.5339, array() ),
		'Gloucester'    => array( 51.8642, -2.2382, array( 'glouster', 'gloster' ) ),
		'Cheltenham'    => array( 51.8994, -2.0783, array() ),
		'Bath'          => array( 51.3811, -2.3590, array() ),
		'Worcester'     => array( 52.1936, -2.2216, array( 'worchester', 'worcestor' ) ),
		'Lincoln'       => array( 53.2307, -0.5406, array() ),
		'Doncaster'     => array( 53.5228, -1.1285, array( 'donny' ) ),
		'Wakefield'     => array( 53.6833, -1.4977, array() ),
		'Huddersfield'  => array( 53.6458, -1.7850, array( 'huddersfeild' ) ),
		'Preston'       => array( 53.7632, -2.7031, array() ),
		'Blackpool'     => array( 53.8175, -3.0357, array() ),
		'Bolton'        => array( 53.5769, -2.4282, array() ),
		'Stockport'     => array( 53.4106, -2.1575, array() ),
		'Warrington'    => array( 53.3900, -2.5970, array( 'warington' ) ),
		'Chester'       => array( 53.1934, -2.8931, array() ),
		'Middlesbrough' => array( 54.5742, -1.2350, array( 'middlesborough', 'boro' ) ),
		'Sunderland'    => array( 54.9069, -1.3838, array( 'sunderlan' ) ),
		'Carlisle'      => array( 54.8925, -2.9329, array() ),
		'Bournemouth'   => array( 50.7192, -1.8808, array( 'bournmouth' ) ),
		'Swindon'       => array( 51.5558, -1.7797, array() ),
		'Colchester'    => array( 51.8959, 0.8919, array() ),
		'Chelmsford'    => array( 51.7356, 0.4685, array() ),
		'Southend-on-Sea' => array( 51.5459, 0.7077, array( 'southend', 'southend on sea' ) ),
		'Telford'       => array( 52.6766, -2.4469, array() ),
		'Wrexham'       => array( 53.0430, -2.9925, array() ),
		'Inverness'     => array( 57.4778, -4.2247, array() ),
		'Stirling'      => array( 56.1165, -3.9369, array() ),
		'Perth'         => array( 56.3950, -3.4308, array() ),
		'Lisburn'       => array( 54.5162, -6.0580, array() ),
		'Newry'         => array( 54.1751, -6.3402, array() ),
	);
}

function ukfd_city_norm( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s ) ) );
	$s = preg_replace( '/[^a-z0-9&\/]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

/**
 * The city for a whole query, or null: array( name, lat, lon, fix ) where fix is true when the words were a close
 * spelling (so the page says "Showing results for …"). Aliases (Brum, Londonderry) are treated as names, no fix line.
 */
function ukfd_city_match( $q ) {
	static $memo = array();
	$n = ukfd_city_norm( $q );
	if ( isset( $memo[ $n ] ) ) {
		return $memo[ $n ];
	}
	if ( '' === $n || preg_match( '/\b(county|co|shire)\b/', $n ) ) {
		return $memo[ $n ] = null; // "County Derry", "Co Londonderry": the county rule stays
	}
	$exact = array();
	$all   = array();
	foreach ( ukfd_city_list() as $name => $c ) {
		$keys = array_merge( array( ukfd_city_norm( $name ) ), array_map( 'ukfd_city_norm', $c[2] ) );
		foreach ( $keys as $k ) {
			$all[ $k ] = $name;
		}
	}
	if ( isset( $all[ $n ] ) ) {
		$name = $all[ $n ];
		$c    = ukfd_city_list()[ $name ];
		$typo = $n !== ukfd_city_norm( $name ) && ! in_array( $n, array( 'brum', 'londonderry', 'stoke', 'newcastle', 'hull city', 'kingston upon hull', 'stoke on trent', 'greater london', 'soton', 'pompey', 'wolves', 'toon', 'donny', 'boro', 'mk', 'southend', 'southend on sea', 'derry londonderry', 'derry city', 'aberdeen city', 'york city', 'leeds city centre', 'edinburgh city', 'london city', 'central london', 'caerdydd', 'abertawe', 'casnewydd', 'embra', 'the potteries', 'stoke upon trent', 'newcastle upon tyne', 'newcastle on tyne', 'brighton and hove', 'brighton & hove', 'stroke city', 'notts city', 'derry/londonderry' ), true );
		return $memo[ $n ] = array( $name, $c[0], $c[1], $typo );
	}
	// Close spellings: only for words that are not a town we already know, one letter off (two for long names),
	// and only when exactly one city fits ("Dery" could be Derry or Derby: no guess).
	$len = strlen( $n );
	if ( $len < 5 || preg_match( '/\d/', $n ) ) {
		return $memo[ $n ] = null;
	}
	global $wpdb;
	if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_table() . ' WHERE LOWER(city) = %s', $n ) ) ) {
		return $memo[ $n ] = null;
	}
	$max  = $len >= 8 ? 2 : 1;
	$hits = array();
	foreach ( $all as $k => $name ) {
		if ( abs( strlen( $k ) - $len ) <= $max && levenshtein( $n, $k ) <= $max ) {
			$hits[ $name ] = true;
		}
	}
	if ( 1 !== count( $hits ) ) {
		return $memo[ $n ] = null;
	}
	$name = key( $hits );
	$c    = ukfd_city_list()[ $name ];
	return $memo[ $n ] = array( $name, $c[0], $c[1], true );
}

/** Chosen radius from ?cr= (10/20/30/50), else null. */
function ukfd_city_radius_req() {
	$r = isset( $_GET['cr'] ) ? (int) $_GET['cr'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $r, array( 10, 20, 30, 50 ), true ) ? $r : null;
}

/** The City header on /?s=: label, count, radius buttons, widen note, spelling line, town page + named-venue strip. */
function ukfd_city_block( $v ) {
	$c   = $v['city'];
	$n   = (int) $v['total'];
	$h   = '<style>.uf-city{margin:12px 0 4px}.uf-city-lab{display:inline-block;background:#1f3d2b;color:#fff;border-radius:99px;padding:2px 10px;font-size:.8rem;font-weight:700;margin-right:6px;vertical-align:middle}.uf-city-h{font-size:1.1rem;margin:6px 0}.uf-city-r{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.uf-city-r a{border:2px solid currentColor;border-radius:99px;padding:3px 12px;text-decoration:none;font-weight:600}.uf-city-r a[aria-current]{background:#f2c14e;color:#2a2010}.uf-city-note,.uf-city-fix{margin:6px 0}.uf-city-strip{background:#fff6dc;border-radius:12px;padding:8px 12px;margin:8px 0;color:#2a2010}</style>';
	$h  .= '<div class="uf-city">';
	if ( $c['typo'] ) {
		$h .= '<p class="uf-city-fix">Showing results for <b>' . esc_html( $c['name'] ) . '</b> (you searched “' . esc_html( $c['q'] ) . '”).</p>';
	}
	$h .= '<p class="uf-city-h"><span class="uf-city-lab">City</span><b>Fishing near ' . esc_html( $c['name'] ) . ': ' . esc_html( ukfd_venues( $n ) ) . ' within ' . (int) $c['dist'] . ' miles</b>' . ( $n ? ', commercial fisheries first, then nearest' : '' ) . '</p>';
	if ( $c['widened'] ) {
		$h .= '<p class="uf-city-note">Fewer than 5 venues within ' . (int) $c['widened'] . ' miles of ' . esc_html( $c['name'] ) . ', so we widened the search to ' . (int) $c['dist'] . ' miles.' . ( $n ? '' : ' Still nothing that close: try the map or a nearby town.' ) . '</p>';
	}
	$h .= '<nav class="uf-city-r" aria-label="Distance from ' . esc_attr( $c['name'] ) . '">';
	foreach ( array( 10, 20, 30, 50 ) as $r ) {
		$h .= '<a href="' . esc_url( add_query_arg( array( 's' => $c['q'], 'cr' => $r ), home_url( '/' ) ) ) . '"' . ( $r === (int) $c['dist'] ? ' aria-current="true"' : '' ) . '>' . $r . ' miles</a>';
	}
	$h .= '</nav>';
	$bits = array();
	if ( $c['town'] ) {
		$bits[] = '<a href="' . esc_url( $c['town'] ) . '">' . esc_html( $c['name'] ) . ' area page</a>';
	}
	if ( $c['named'] ) {
		$l = array();
		foreach ( $c['named'] as $id ) {
			$l[] = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( html_entity_decode( get_the_title( $id ) ) ) . '</a>';
		}
		$bits[] = 'Venues with “' . esc_html( $c['name'] ) . '” in the name: ' . implode( ', ', $l );
	}
	if ( $bits ) {
		$h .= '<p class="uf-city-strip">' . implode( ' · ', $bits ) . '</p>';
	}
	return $h . '</div>';
}
