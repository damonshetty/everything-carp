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
	if ( is_array( $hit ) && ! empty( $hit['days'] ) ) {
		return $hit;
	}
	$url = add_query_arg(
		array(
			'latitude'                   => round( $lat, 3 ),
			'longitude'                  => round( $lon, 3 ),
			'daily'                      => 'weathercode,temperature_2m_max,temperature_2m_min,precipitation_probability_max,windspeed_10m_max',
			'forecast_days'              => 3,
			'timezone'                   => 'Europe/London',
		),
		'https://api.open-meteo.com/v1/forecast'
	);
	$res = wp_remote_get( $url, array( 'timeout' => 4, 'user-agent' => 'EverythingCarp/1.5.58 (venue forecast; contact via site)' ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return is_array( $hit ) ? $hit : null; // keep stale if any
	}
	$j = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $j['daily']['time'] ) || ! is_array( $j['daily']['time'] ) ) {
		return null;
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
	$out = array( 'days' => $days, 'fetched' => gmdate( 'c' ) );
	set_transient( $key, $out, 3 * HOUR_IN_SECONDS );
	return $out;
}

/** HTML weather box for a venue row, or '' if no coords / fetch failed. */
function ukfd_weather_box( $r ) {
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
	return '<section class="uf-box uf-wx" aria-labelledby="uf-wx-h">'
		. '<h2 id="uf-wx-h">' . ( function_exists( 'ukfd_icon' ) ? ukfd_icon( 'clock' ) : '' ) . 'Weather near the water</h2>'
		. '<ul class="uf-wx-days">' . $lis . '</ul>'
		. '<p class="uf-meta">3-day forecast from <a href="https://open-meteo.com/" rel="noopener" target="_blank">Open-Meteo<span class="uf-sr"> (opens in a new tab)</span></a>, cached on our server. Check conditions before you travel.</p>'
		. '</section>';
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
