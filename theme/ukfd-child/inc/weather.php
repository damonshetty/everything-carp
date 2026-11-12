<?php
/**
 * Venue weather box (1.5.58). Open-Meteo forecast, cached server-side (no cookies, no client API key).
 * Attribution: Open-Meteo.com (CC BY 4.0). Not Met Office branded — free public API for overnight build.
 */
defined( 'ABSPATH' ) || exit;

/** WMO weathercode → short plain label. */
function ukfd_weather_label( $code ) {
	$code = (int) $code;
	$map  = array(
		0 => 'Clear', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
		45 => 'Fog', 48 => 'Fog',
		51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Heavy drizzle',
		61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain',
		71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow',
		80 => 'Rain showers', 81 => 'Rain showers', 82 => 'Heavy showers',
		95 => 'Thunderstorm', 96 => 'Thunderstorm', 99 => 'Thunderstorm',
	);
	return $map[ $code ] ?? 'Mixed';
}

/**
 * 3-day daily forecast for lat/lon. Cached 3 hours per 0.05° cell.
 * @return array{days:array,fetched:string}|null
 */
function ukfd_weather_forecast( $lat, $lon ) {
	$lat = (float) $lat;
	$lon = (float) $lon;
	if ( ! $lat && ! $lon ) {
		return null;
	}
	$cell = round( $lat, 1 ) . '_' . round( $lon, 1 ); // ~11 km cells — enough for fishing
	$key  = 'ukfd_wx_' . md5( $cell );
	$hit  = get_transient( $key );
	if ( is_array( $hit ) && ! empty( $hit['days'] ) && array_key_exists( 'pressure', $hit ) ) {
		return $hit;
	}
	// 1.6.42 (timeouts audit): never let the forecast hold a venue page up. A stale copy is kept for 2 days, a failed
	// cell is not retried for 15 minutes, any failure pauses all fetches for 5 minutes, and one page makes at most one call.
	static $calls = 0;
	$stale = get_transient( 'ukfd_wxs_' . md5( $cell ) );
	$stale = is_array( $stale ) && ! empty( $stale['days'] ) ? $stale : null;
	if ( $calls > 0 || get_transient( 'ukfd_wxf_' . md5( $cell ) ) || get_transient( 'ukfd_wx_pause' ) ) {
		return $stale;
	}
	$calls++;
	$url = add_query_arg(
		array(
			'latitude'                   => round( $lat, 3 ),
			'longitude'                  => round( $lon, 3 ),
			'daily'                      => 'weathercode,temperature_2m_max,temperature_2m_min,precipitation_probability_max,windspeed_10m_max',
			'hourly'                     => 'pressure_msl',
			'past_hours'                 => 4,
			'forecast_hours'             => 1,
			'current'                    => 'pressure_msl',
			'forecast_days'              => 3,
			'timezone'                   => 'Europe/London',
		),
		'https://api.open-meteo.com/v1/forecast'
	);
	$res = wp_remote_get( $url, array( 'timeout' => 2, 'redirection' => 0, 'user-agent' => 'EverythingCarp/1.5.62 (venue forecast; contact via site)' ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		set_transient( 'ukfd_wxf_' . md5( $cell ), 1, 15 * MINUTE_IN_SECONDS );
		set_transient( 'ukfd_wx_pause', 1, 5 * MINUTE_IN_SECONDS );
		return $stale; // keep stale if any
	}
	$j = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $j['daily']['time'] ) || ! is_array( $j['daily']['time'] ) ) {
		set_transient( 'ukfd_wxf_' . md5( $cell ), 1, 15 * MINUTE_IN_SECONDS );
		return $stale;
	}
	$d    = $j['daily'];
	$days = array();
	foreach ( $d['time'] as $i => $day ) {
		$days[] = array(
			'date'  => $day,
			'code'  => (int) ( $d['weathercode'][ $i ] ?? 0 ),
			'label' => ukfd_weather_label( $d['weathercode'][ $i ] ?? 0 ),
			'tmax'  => isset( $d['temperature_2m_max'][ $i ] ) ? round( (float) $d['temperature_2m_max'][ $i ] ) : null,
			'tmin'  => isset( $d['temperature_2m_min'][ $i ] ) ? round( (float) $d['temperature_2m_min'][ $i ] ) : null,
			'rain'  => isset( $d['precipitation_probability_max'][ $i ] ) ? (int) $d['precipitation_probability_max'][ $i ] : null,
			'wind'  => isset( $d['windspeed_10m_max'][ $i ] ) ? round( (float) $d['windspeed_10m_max'][ $i ] ) : null,
		);
	}
	$out = array( 'days' => $days, 'pressure' => ukfd_weather_pressure( $j ), 'fetched' => gmdate( 'c' ) );
	set_transient( $key, $out, 3 * HOUR_IN_SECONDS );
	set_transient( 'ukfd_wxs_' . md5( $cell ), $out, 2 * DAY_IN_SECONDS );
	return $out;
}

/**
 * Current MSL pressure + 3-hour trend from Open-Meteo response. Null if missing.
 * @return array{hpa:int,change:float|null,trend:string|null}|null
 */
function ukfd_weather_pressure( $j ) {
	$now = isset( $j['current']['pressure_msl'] ) && is_numeric( $j['current']['pressure_msl'] ) ? (float) $j['current']['pressure_msl'] : null;
	$vals = array();
	$times = $j['hourly']['time'] ?? array();
	foreach ( (array) ( $j['hourly']['pressure_msl'] ?? array() ) as $i => $v ) {
		if ( is_numeric( $v ) && isset( $times[ $i ] ) ) {
			$vals[ $times[ $i ] ] = (float) $v;
		}
	}
	if ( null === $now && $vals ) {
		$now = end( $vals );
	}
	if ( null === $now ) {
		return null;
	}
	$change = null;
	$trend  = null;
	$ct = $j['current']['time'] ?? '';
	if ( $vals && $ct ) {
		// Hourly value nearest to 3 hours before the current reading.
		$target = strtotime( $ct ) - 3 * HOUR_IN_SECONDS;
		$best = null; $bd = PHP_INT_MAX;
		foreach ( $vals as $t => $v ) {
			$d = abs( strtotime( $t ) - $target );
			if ( $d < $bd ) { $bd = $d; $best = $v; }
		}
		if ( null !== $best && $bd <= 45 * MINUTE_IN_SECONDS ) {
			$change = round( $now - $best, 1 );
			$trend  = $change >= 1 ? 'Rising' : ( $change <= -1 ? 'Falling' : 'Steady' );
		}
	}
	return array( 'hpa' => (int) round( $now ), 'change' => $change, 'trend' => $trend );
}

/** HTML weather box for a venue row, or '' if no coords / fetch failed. */
function ukfd_weather_box( $r, $compact = false ) {
	if ( ! is_numeric( $r['latitude'] ?? '' ) || ! is_numeric( $r['longitude'] ?? '' ) ) {
		return '';
	}
	$lat = (float) $r['latitude'];
	$lon = (float) $r['longitude'];
	// Guard empty / null-island pins (no useful forecast).
	if ( abs( $lat ) < 0.01 && abs( $lon ) < 0.01 ) {
		return '';
	}
	$fx = ukfd_weather_forecast( $lat, $lon );
	if ( ! $fx || empty( $fx['days'] ) ) {
		return '';
	}
	$lis = '';
	foreach ( $fx['days'] as $i => $d ) {
		$ts  = strtotime( $d['date'] . ' 12:00:00' );
		$lab = 0 === $i ? 'Today' : ( 1 === $i ? 'Tomorrow' : gmdate( 'D j M', $ts ) );
		$tmp = ( null !== $d['tmin'] && null !== $d['tmax'] ) ? esc_html( $d['tmin'] . '–' . $d['tmax'] . '°C' ) : '';
		$rain = null !== $d['rain'] ? esc_html( $d['rain'] . '% rain' ) : '';
		$wind = null !== $d['wind'] ? esc_html( $d['wind'] . ' km/h' ) : '';
		$meta = implode( ' · ', array_filter( array( $tmp, $rain, $wind ) ) );
		$lis .= '<li><span class="uf-wx-day">' . esc_html( $lab ) . '</span><span class="uf-wx-lab">' . esc_html( $d['label'] ) . '</span><span class="uf-wx-meta">' . $meta . '</span></li>';
	}
	$cls = 'uf-box uf-wx' . ( $compact ? ' uf-wx-compact' : '' );
	$foot = $compact
		? '<p class="uf-meta">3-day forecast from <a href="https://open-meteo.com/" rel="noopener" target="_blank">Open-Meteo<span class="uf-sr"> (opens in a new tab)</span></a>, cached on our server. Check conditions before you travel.</p>'
		: '<p class="uf-meta">3-day forecast and pressure from <a href="https://open-meteo.com/" rel="noopener" target="_blank">Open-Meteo<span class="uf-sr"> (opens in a new tab)</span></a>, cached on our server. Check conditions before you travel.</p>';
	return '<section class="' . $cls . '" aria-labelledby="uf-wx-h">'
		. '<h2 id="uf-wx-h">' . ( function_exists( 'ukfd_icon' ) ? ukfd_icon( 'clock' ) : '' ) . 'Weather near the water</h2>'
		. ukfd_weather_pressure_html( $fx['pressure'] ?? null, $compact )
		. '<ul class="uf-wx-days">' . $lis . '</ul>'
		. $foot
		. '</section>';
}

/** Pressure line HTML, or '' when no data. */
function ukfd_weather_pressure_html( $p, $compact = false ) {
	if ( ! is_array( $p ) || ! isset( $p['hpa'] ) ) {
		return '';
	}
	$arrow = array( 'Rising' => '↑', 'Falling' => '↓', 'Steady' => '→' );
	$tr = '';
	if ( ! empty( $p['trend'] ) ) {
		$sign = $p['change'] > 0 ? '+' : ( $p['change'] < 0 ? '−' : '±' );
		$chg  = $compact
			? ' <span class="uf-wx-chg">(' . esc_html( $sign . number_format( abs( $p['change'] ), 1 ) ) . ' hPa)</span>'
			: ' <span class="uf-wx-chg">(' . esc_html( $sign . number_format( abs( $p['change'] ), 1 ) ) . ' hPa in 3 hours)</span>';
		$tr = ' <span class="uf-wx-trend uf-wx-' . esc_attr( strtolower( $p['trend'] ) ) . '"><span aria-hidden="true">' . $arrow[ $p['trend'] ] . '</span> ' . esc_html( $p['trend'] ) . $chg . '</span>';
	}
	$html = '<p class="uf-wx-press"><span class="uf-wx-plab">Air pressure now:</span> <strong>' . esc_html( $p['hpa'] ) . ' hPa</strong> <abbr title="millibars" class="uf-wx-mb">(mb)</abbr>' . $tr . '</p>';
	if ( ! $compact ) {
		$html .= '<p class="uf-meta uf-wx-note">Many anglers note pressure changes alongside their catches. It\'s a guide only, not a prediction.</p>';
	}
	return $html;
}

/**
 * Access status badge from stored fields only (never invented).
 * Returns array{slug,label,title}|null
 */
function ukfd_status_badge( $r ) {
	$ci = function_exists( 'ukfd_closure_info' ) ? ukfd_closure_info( $r ) : null;
	if ( $ci && 'full' === $ci['scope'] ) {
		return array(
			'slug'  => 'closed',
			'label' => 'Temporarily closed',
			'title' => $ci['chip'] . ( ukfd_has( $r['last_checked'] ?? '' ) ? ' · Checked ' . $r['last_checked'] : '' ),
		);
	}
	if ( $ci && 'partial' === $ci['scope'] ) {
		return array(
			'slug'  => 'partial',
			'label' => 'Partial closure',
			'title' => $ci['chip'],
		);
	}
	$bt = (string) ( $r['booking_type'] ?? '' );
	if ( 'members_only' === $bt ) {
		return array(
			'slug'  => 'members',
			'label' => 'Members only',
			'title' => 'Day tickets are not sold to non-members' . ( ukfd_has( $r['last_checked'] ?? '' ) ? ' · Checked ' . $r['last_checked'] : '' ),
		);
	}
	if ( 'prebook' === $bt ) {
		return array(
			'slug'  => 'book',
			'label' => 'Booking needed',
			'title' => 'Pre-book before you fish' . ( ukfd_has( $r['last_checked'] ?? '' ) ? ' · Checked ' . $r['last_checked'] : '' ),
		);
	}
	if ( in_array( $bt, array( 'walk_up', '' ), true ) || ( function_exists( 'ukfd_daera_permit' ) && null !== ukfd_daera_permit( $r ) ) ) {
		// Only claim "Open" / walk-up when we have a positive walk_up or DAERA public water.
		if ( 'walk_up' === $bt || ( function_exists( 'ukfd_daera_permit' ) && null !== ukfd_daera_permit( $r ) ) ) {
			return array(
				'slug'  => 'open',
				'label' => 'Walk-up',
				'title' => 'Day tickets or permits available without pre-booking' . ( ukfd_has( $r['last_checked'] ?? '' ) ? ' · Checked ' . $r['last_checked'] : '' ),
			);
		}
	}
	return null;
}

/** HTML status badge chip, or ''. */
function ukfd_status_badge_html( $r ) {
	$b = ukfd_status_badge( $r );
	if ( ! $b ) {
		return '';
	}
	$cls = array(
		'closed'  => 'x',
		'partial' => 'x',
		'members' => 'y',
		'book'    => 'y',
		'open'    => 'g',
	)[ $b['slug'] ] ?? 'g';
	return '<span class="uf-chip uf-status uf-status-' . esc_attr( $b['slug'] ) . ' ' . esc_attr( $cls ) . '" title="' . esc_attr( $b['title'] ) . '">' . esc_html( $b['label'] ) . '</span>';
}
