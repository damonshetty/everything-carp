<?php
/**
 * 1.6.70 CONDITIONS test: forecast fields, compass/pressure rules, 3-hour cache, failure back-off, stale fallback, v1-cache isolation, render.
 * Never calls Open-Meteo: every request is answered from scripts/qa/fixtures/open-meteo-leeds-20261128.json (a real response).
 * Run from a LOCAL WordPress root:  php conditions-test.php /path/to/wp-root
 * It starts itself again for each scenario (the forecast function keeps a per-request call limit). Exit code 1 on any failure.
 */
$root = $argv[1] ?? getcwd();
$mode = $argv[2] ?? '';
$fix  = __DIR__ . '/fixtures/open-meteo-leeds-20261128.json';
if ( '' === $mode ) {
	$fail = 0;
	foreach ( array( 'units', 'fetch_cache', 'fail_backoff', 'stale', 'v1_ignored', 'render', 'extended_off' ) as $m ) {
		$out = array();
		exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( $root ) . ' ' . $m . ' 2>&1', $out, $rc );
		echo str_pad( $m, 14 ) . ( $rc ? 'FAIL' : 'PASS' ) . "\t" . implode( ' | ', $out ) . "\n";
		$fail += $rc ? 1 : 0;
	}
	// Visible Open-Meteo credit (with link) on the venue page and the trip planner weather box.
	$base = 'http://' . ( getenv( 'HTTP_HOST' ) ?: '127.0.0.1:8095' );
	$ctx  = stream_context_create( array( 'http' => array( 'timeout' => 40, 'ignore_errors' => true ) ) );
	$ven  = (string) @file_get_contents( $base . '/places/raker-lakes/', false, $ctx );
	$plan = (string) @file_get_contents( $base . '/trip-planner/?q=Leeds&r=30&d=2&m=long&n=night', false, $ctx );
	$cred = (bool) preg_match( '/3-day forecast from <a href="https:\/\/open-meteo.com\/"[^>]*>Open-Meteo/', $ven );
	$okv  = $cred && false !== strpos( $ven, 'class="uf-box uf-wx' );
	$okp  = false !== strpos( $plan, 'uf-tp-wxnote' ) && false !== strpos( $plan, 'uf-wx-compact' ) && (bool) preg_match( '/3-day forecast from <a href="https:\/\/open-meteo.com\/"[^>]*>Open-Meteo/', $plan );
	$okn  = false === strpos( $ven, 'Many anglers' ) && false === strpos( $plan, 'Many anglers' );
	echo str_pad( 'venue_credit', 14 ) . ( $okv ? 'PASS' : 'FAIL' ) . "\n";
	echo str_pad( 'trip_credit', 14 ) . ( $okp ? 'PASS' : 'FAIL' ) . "\n";
	echo str_pad( 'trip_layout', 14 ) . ( $okn && $okp ? 'PASS' : 'FAIL' ) . "\n";
	$fail += $okv ? 0 : 1;
	$fail += $okp ? 0 : 1;
	$fail += $okn ? 0 : 1;
	echo "\n# failed: $fail\n";
	exit( $fail ? 1 : 0 );
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
if ( 'extended_off' === $mode ) {
	define( 'UKFD_WX_EXTENDED_OFF', true );
}
require $root . '/wp-load.php';
$calls = 0;
$mode_resp = 'ok';
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$calls, &$mode_resp, $fix ) {
	if ( false === strpos( $url, 'api.open-meteo.com' ) ) {
		return $pre;
	}
	++$calls;
	if ( 'fail' === $mode_resp ) {
		return new WP_Error( 'http_request_failed', 'test: network down' );
	}
	return array( 'headers' => array(), 'body' => file_get_contents( $fix ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );
function t( $ok, $msg ) {
	if ( ! $ok ) {
		fwrite( STDOUT, "assert failed: $msg\n" );
		exit( 1 );
	}
}
$lat = 53.7997; // Leeds; the unique cell for this test is cleared first
$lon = -1.5492;
$cell = round( $lat, 1 ) . '_' . round( $lon, 1 );
foreach ( array( 'ukfd_wx2_', 'ukfd_wxs2_', 'ukfd_wxf_' ) as $p ) {
	delete_transient( $p . md5( $cell ) );
}
delete_transient( 'ukfd_wx_pause' );
switch ( $mode ) {
	case 'units':
		t( 'NE' === ukfd_weather_compass( 45 ) && 'N' === ukfd_weather_compass( 359 ) && 'N' === ukfd_weather_compass( 0 ) && 'W' === ukfd_weather_compass( 270 ) && 'SE' === ukfd_weather_compass( 135 ), 'compass points' );
		t( null === ukfd_weather_compass( null ), 'compass null' );
		t( 'Rising' === ukfd_weather_trend_word( 2.0 ) && 'Steady' === ukfd_weather_trend_word( 1.9 ) && 'Falling' === ukfd_weather_trend_word( -2.0 ) && 'Rising' === ukfd_weather_trend_word( 3.0, 3.0 ) && 'Steady' === ukfd_weather_trend_word( 2.9, 3.0 ), 'trend thresholds' );
		$j = json_decode( file_get_contents( $fix ), true );
		$o = ukfd_weather_outlook( $j );
		t( ! empty( $o['next24'] ) && isset( $o['next24']['change'] ), 'next24 present' );
		t( count( $o['days'] ) >= 2, 'per-day pressure change present' );
		t( ukfd_weather_outlook( array() ) === array( 'days' => array(), 'next24' => null ), 'empty data is safe' );
		$short = $j;
		$short['hourly']['time']         = array_slice( $short['hourly']['time'], 0, 4 );
		$short['hourly']['pressure_msl'] = array_slice( $short['hourly']['pressure_msl'], 0, 4 );
		t( array() === ukfd_weather_outlook( $short )['days'], 'a day with under 6 hours of data gets no pressure change' );
		break;
	case 'fetch_cache':
		$a = ukfd_weather_forecast( $lat, $lon );
		t( is_array( $a ) && 2 === $a['v'] && 3 === count( $a['days'] ), 'three days, schema v2' );
		$d = $a['days'][0];
		foreach ( array( 'tmax', 'tmin', 'rain', 'wind', 'gust', 'wdir', 'mm', 'pchg' ) as $k ) {
			t( array_key_exists( $k, $d ) && null !== $d[ $k ], "day field $k" );
		}
		t( $a['pressure']['hpa'] > 900 && $a['pressure']['hpa'] < 1100, 'pressure now sane' );
		t( ! empty( $a['next24'] ), 'next 24h outlook' );
		t( 1 === $calls, 'one HTTP call, got ' . $calls );
		$b = ukfd_weather_forecast( $lat + 0.01, $lon + 0.01 ); // same ~11 km cell
		t( $b === $a && 1 === $calls, 'second request in the same cell served from cache (calls=' . $calls . ')' );
		t( get_option( '_transient_timeout_ukfd_wx2_' . md5( $cell ) ) - time() > 2.9 * 3600 && get_option( '_transient_timeout_ukfd_wx2_' . md5( $cell ) ) - time() <= 3 * 3600 + 5 || wp_using_ext_object_cache(), 'cache lifetime about 3 hours' );
		break;
	case 'fail_backoff':
		$mode_resp = 'fail';
		t( null === ukfd_weather_forecast( $lat, $lon ), 'null on failure with no stale copy' );
		t( 1 === $calls && get_transient( 'ukfd_wxf_' . md5( $cell ) ) && get_transient( 'ukfd_wx_pause' ), 'failure sets the 15 minute back-off and the 5 minute global pause' );
		delete_transient( 'ukfd_wx_pause' );
		t( null === ukfd_weather_forecast( $lat, $lon ) && 1 === $calls, 'no second call while backed off' );
		break;
	case 'stale':
		$mode_resp = 'ok';
		$a = ukfd_weather_forecast( $lat, $lon );
		delete_transient( 'ukfd_wx2_' . md5( $cell ) ); // fresh copy expired, stale copy remains
		$calls     = 0;
		$mode_resp = 'fail';
		$s         = ukfd_weather_forecast( $lat, $lon );
		t( is_array( $s ) && $s['days'] === $a['days'], 'stale copy served when Open-Meteo is down' );
		break;
	case 'v1_ignored':
		set_transient( 'ukfd_wx_' . md5( $cell ), array( 'days' => array( array( 'wind' => 99 ) ), 'pressure' => null ), 3600 ); // an old km/h entry
		$a = ukfd_weather_forecast( $lat, $lon );
		t( 2 === $a['v'] && 1 === $calls && 99 !== (int) $a['days'][0]['wind'], 'old v1 entry is not mixed with mph data' );
		delete_transient( 'ukfd_wx_' . md5( $cell ) );
		break;
	case 'render':
	case 'extended_off':
		$r    = array( 'latitude' => $lat, 'longitude' => $lon );
		$full = ukfd_weather_box( $r, false );
		$comp = ukfd_weather_box( $r, true );
		t( 1 === $calls, 'rendering both boxes makes one HTTP call' );
		if ( 'extended_off' === $mode ) {
			t( false === strpos( $comp, 'gusts' ) && false === strpos( $comp, 'Strong gusts' ) && false !== strpos( $comp, 'Open-Meteo' ), 'kill switch removes the new lines, keeps attribution' );
			break;
		}
		foreach ( array( $full, $comp ) as $h ) {
			t( false !== strpos( $h, 'Open-Meteo' ), 'attribution present' );
			t( preg_match( '/3-day forecast from <a[^>]*>Open-Meteo/', $h ) && false !== strpos( $h, 'Check conditions before you travel.' ) && false === strpos( $h, 'cached on our server' ), 'footer wording' );
			t( preg_match( '/Air pressure now:<\/span> <strong>\d+ hPa<\/strong>, <span class="uf-wx-trend uf-wx-(rising|falling|steady)">\1<\/span>/', $h ), 'pressure now: N hPa, trend' );
			t( false === strpos( $h, '(mb)' ) && false === strpos( $h, '<abbr' ) && false === strpos( $h, 'Next 24 hours' ), 'no mb abbreviation, no 24h line' );
			t( preg_match( '/\d+\x{2013}\d+\x{00B0}C/u', $h ), 'temperature range' );
			t( preg_match( '/\d+% chance of rain, [\d.]+\x{00A0}mm/u', $h ) || preg_match( '/\d+% chance of rain, [\d.]+ mm/', $h ), 'rain chance and amount' );
			t( preg_match( '/\b(N|NE|E|SE|S|SW|W|NW) wind \d+\x{00A0}mph, gusts\x{00A0}\d+\x{00A0}mph/u', $h ), 'compass wind in mph with gusts (gusts N mph does not split)' );
			t( preg_match( '/Pressure (rising|falling|steady)/i', $h ), 'pressure trend per day' );
			t( false === strpos( $h, 'km/h' ), 'no km/h left' );
		}
		// The recorded Leeds fixture has gusts of 41 and 52 mph, so the warning must show.
		t( false !== strpos( $comp, 'Strong gusts forecast tomorrow (up to 41 mph) and on Mon 30 Nov (up to 52 mph): take care with brollies and bivvies.' ), 'gust warning: today/tomorrow have no on, dated days do' );
		t( false !== strpos( $comp, 'uf-wx-compact' ), 'compact class' );
		t( false === strpos( $full, 'Many anglers' ) && false === strpos( $comp, 'Many anglers' ), 'no anglers pressure-guide note' );
		break;
}
exit( 0 );
