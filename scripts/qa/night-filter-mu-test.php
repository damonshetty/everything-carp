<?php
/**
 * 1.6.70 NIGHT-FILTER test, run with the same must-use plugins the live site has
 * (including ukfd-welsh-twin-301.php, the "Welsh mu-plugin").
 *
 * Proves /places/?night=yes returns only venues that match ukfd_night_where(), and that
 * every non-trout night-yes venue is included. Trout-only venues are hidden by the theme's
 * existing trout filter (ukfd_trout_query_filter), not by the Welsh plugin.
 *
 * Needs the LOCAL test server (never the live site):
 *   HTTP_HOST=127.0.0.1:8095 php night-filter-mu-test.php /path/to/local-wp
 *
 * The Welsh plugin does not change SQL. It only 301s twin-town URLs and (unless the
 * UKFD_WTW_PLACES_301 opt-in is on) leaves filtered /places/ lists alone. Live theme
 * 1.6.69.11 already 301s /places/{area}/?night=yes to /location/{area}/?night=yes and
 * applies the night filter there; this test checks that destination too.
 */
$root = $argv[1] ?? getcwd();
$base = 'http://' . ( getenv( 'HTTP_HOST' ) ?: '127.0.0.1:8095' );
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $root . '/wp-load.php';

$fail = 0;
function t( $ok, $msg ) {
	global $fail;
	echo ( $ok ? 'PASS' : 'FAIL' ) . "\t$msg\n";
	if ( ! $ok ) {
		++$fail;
	}
}

// (a) live-matching mu-plugins must be loaded. Test-only zz-* files are allowed extra.
$live_mu = array(
	'fishdir-osm-https.php',
	'geodir-fast-ajax.php',
	'ukfd-iawp-privacy.php',
	'ukfd-stats.php',
	'ukfd-welsh-twin-301.php',
);
$mu_dir = trailingslashit( defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : WP_CONTENT_DIR . '/mu-plugins' );
foreach ( $live_mu as $f ) {
	t( is_readable( $mu_dir . $f ), "live mu-plugin present: $f" );
}
t( function_exists( 'ukfd_wtw_on' ), 'ukfd-welsh-twin-301.php is loaded (ukfd_wtw_on exists)' );
t( function_exists( 'ukfd_night_where' ), 'theme night rule ukfd_night_where exists' );
t( ! defined( 'UKFD_WTW_PLACES_301' ) || ! UKFD_WTW_PLACES_301, 'places-filter 301 opt-in is off (hotfix default)' );

function ukfd_nf_get( $url ) {
	$ctx  = stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true, 'follow_location' => 0, 'header' => "Cache-Control: no-cache\r\n" ) ) );
	$body = (string) @file_get_contents( $url, false, $ctx );
	$st   = 0;
	$loc  = '';
	foreach ( (array) ( $http_response_header ?? array() ) as $h ) {
		if ( preg_match( '#^HTTP/\S+ (\d+)#', $h, $m ) ) {
			$st = (int) $m[1];
		}
		if ( 0 === stripos( $h, 'Location:' ) ) {
			$loc = trim( substr( $h, 9 ) );
		}
	}
	return array( $st, $loc, $body );
}
function ukfd_nf_slugs_from_points( $url ) {
	$ctx  = stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true ) ) );
	$json = json_decode( (string) @file_get_contents( $url, false, $ctx ), true );
	$out  = array();
	foreach ( is_array( $json ) ? $json : array() as $row ) {
		if ( ! empty( $row[3] ) ) {
			$path          = wp_parse_url( $row[3], PHP_URL_PATH );
			$out[]         = basename( untrailingslashit( (string) $path ) );
		}
	}
	return $out;
}

global $wpdb;
$t = ukfd_table();
// The theme's trout/river query filters would otherwise hide trout-only rows from this SELECT too.
$trout_q = has_filter( 'query', 'ukfd_trout_query_filter' );
$river_q = function_exists( 'ukfd_rivers_query_filter' ) && has_filter( 'query', 'ukfd_rivers_query_filter' );
if ( $trout_q ) { remove_filter( 'query', 'ukfd_trout_query_filter', 11 ); }
if ( $river_q ) { remove_filter( 'query', 'ukfd_rivers_query_filter' ); }
$expected = $wpdb->get_results(
	"SELECT p.ID, p.post_name, p.post_title, d.country, d.region, d.venue_type, d.fishing_type, d.post_category
	 FROM $t d
	 JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_type = 'gd_place' AND p.post_status = 'publish'
	 WHERE " . ukfd_night_where( 'd' ) . '
	 ORDER BY p.post_name',
	ARRAY_A
);
t( is_array( $expected ) && count( $expected ) > 0, 'export-like DB has night-yes venues (' . count( (array) $expected ) . ')' );

$trout_slugs = array();
$listed_exp  = array();
foreach ( $expected as $r ) {
	$is_trout = ( 'trout_fishery' === ( $r['venue_type'] ?? '' ) )
		|| ( false !== stripos( (string) ( $r['fishing_type'] ?? '' ), 'trout' ) && function_exists( 'ukfd_trout_only_sql' ) );
	// Prefer the theme's own trout-only test when it exists.
	if ( function_exists( 'ukfd_trout_only_sql' ) ) {
		$hit = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_table() . ' d WHERE d.post_id = %d AND ' . ukfd_trout_only_sql( 'd' ), (int) $r['ID'] ) );
		$is_trout = $hit > 0;
	}
	if ( $is_trout ) {
		$trout_slugs[] = $r['post_name'];
	} else {
		$listed_exp[] = $r['post_name'];
	}
}

$slugs = ukfd_nf_slugs_from_points( $base . '/wp-json/ukfd/v1/points?night=yes' );
t( count( $slugs ) === count( array_unique( $slugs ) ), 'points list has no duplicate slugs' );

// Every live/local list venue must match the night rule.
$placeholders = $slugs ? implode( ',', array_fill( 0, count( $slugs ), '%s' ) ) : "''";
$sql = $slugs
	? $wpdb->prepare(
		"SELECT p.post_name, d.night_fishing_filter, d.post_tags, d.country
		 FROM $t d JOIN {$wpdb->posts} p ON p.ID = d.post_id
		 WHERE p.post_name IN ($placeholders)",
		$slugs
	)
	: 'SELECT 1 WHERE 0';
$rows = $slugs ? $wpdb->get_results( $sql, ARRAY_A ) : array();
t( count( $rows ) === count( $slugs ), 'every listed slug exists in the DB (' . count( $rows ) . '/' . count( $slugs ) . ')' );
$bad = array();
foreach ( $rows as $r ) {
	$ok = ( 'Yes' === $r['night_fishing_filter'] )
		&& false === strpos( ',' . str_replace( ', ', ',', (string) $r['post_tags'] ) . ',', ',Membership closed,' )
		&& false === strpos( ',' . str_replace( ', ', ',', (string) $r['post_tags'] ) . ',', ',Syndicate,' )
		&& false === strpos( ',' . str_replace( ', ', ',', (string) $r['post_tags'] ) . ',', ',Residents only,' );
	// Use the SQL rule as the source of truth (FIND_IN_SET).
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_name = %s AND " . ukfd_night_where( 'd' ), $r['post_name'] ) );
	if ( 1 !== $n ) {
		$bad[] = $r['post_name'] . ' (filter=' . $r['night_fishing_filter'] . ')';
	}
}
t( ! $bad, 'listed venues are all night-yes under ukfd_night_where' . ( $bad ? ': ' . implode( ', ', $bad ) : '' ) );

$missing = array_values( array_diff( $listed_exp, $slugs ) );
$extra   = array_values( array_diff( $slugs, $listed_exp ) );
t( ! $missing, 'every non-trout night-yes venue is in the list' . ( $missing ? ': ' . implode( ', ', $missing ) : '' ) );
t( ! $extra, 'list has no extra venues beyond night-yes (non-trout)' . ( $extra ? ': ' . implode( ', ', $extra ) : '' ) );
// Trout night-yes venues must not appear (theme trout filter, not the Welsh plugin).
$trout_shown = array_values( array_intersect( $trout_slugs, $slugs ) );
t( ! $trout_shown, 'trout night-yes venues stay hidden by the theme trout filter (' . count( $trout_slugs ) . ' hidden)' );

// Wales-scoped /location/ list (live 301s /places/wales/?night=yes here).
list( $st, $loc ) = ukfd_nf_get( $base . '/places/wales/?night=yes' );
t( 301 === $st && false !== strpos( $loc, '/location/wales/' ) && false !== strpos( $loc, 'night=yes' ), " /places/wales/?night=yes 301s to /location/wales/?night=yes (HTTP $st $loc)" );
$wslugs = ukfd_nf_slugs_from_points( $base . '/wp-json/ukfd/v1/points?night=yes&nation=wales' );
$w_exp  = array();
$w_trout = array();
foreach ( $expected as $r ) {
	if ( 'Wales' !== $r['country'] ) {
		continue;
	}
	if ( in_array( $r['post_name'], $trout_slugs, true ) ) {
		$w_trout[] = $r['post_name'];
	} else {
		$w_exp[] = $r['post_name'];
	}
}
sort( $wslugs );
sort( $w_exp );
t( $wslugs === $w_exp, 'Wales night list is exactly the non-trout Wales night-yes venues (' . implode( ', ', $wslugs ) . ')' );
t( ! array_intersect( $w_trout, $wslugs ), 'no Wales trout venue is wrongly included' );

list( $st2, $loc2, $body2 ) = ukfd_nf_get( $base . '/location/wales/powys/?night=yes' );
t( 200 === $st2, '/location/wales/powys/?night=yes answers 200' );
t( false !== strpos( $body2, 'Night fishing in Powys' ) && false !== strpos( $body2, 'spring-rock-fishery' ), 'Powys night list is Spring Rock Fishery (the only non-trout night-yes venue in Powys)' );

list( $st3, $loc3, $body3 ) = ukfd_nf_get( $base . '/places/?night=yes' );
t( 200 === $st3 && ! $loc3, '/places/?night=yes answers 200 with no redirect' );

echo "\n# listed: " . count( $slugs ) . '; night-yes in DB: ' . count( $expected ) . '; trout hidden: ' . count( $trout_slugs ) . "; failed: $fail\n";
exit( $fail ? 1 : 0 );
