<?php
/**
 * Venue weather box (1.5.58). Open-Meteo forecast, cached server-side (no cookies, no client API key).
 * Attribution: Open-Meteo.com (CC BY 4.0). Not Met Office branded — free public API for overnight build.
 *
 * 1.6.70 CONDITIONS: the same block (venue page compact box, trip planner note) now also shows, per day: rain chance AND amount
 * (mm), wind with its direction (mph) and gusts, and the pressure change over the day, plus a "next 24 hours" pressure line.
 * Still ONE Open-Meteo call per ~11 km cell, cached 3 hours in a transient (stale copy kept 2 days; failures back off 15 minutes).
 *
 * OPEN-METEO TERMS (read 28 Nov 2026 at https://open-meteo.com/en/terms): the free API needs no sign-up or key, but is for
 * NON-COMMERCIAL use only (under 10,000 calls a day; private or non-profit sites WITHOUT subscriptions or advertising qualify, tip jars
 * are fine), and data is CC BY 4.0 so the credit link to Open-Meteo.com must stay. Everything Carp has no ads, subscriptions or
 * affiliate links today, so this is within the free terms. If adverts, affiliate links or paid listings are ever added (docs/site-plan.md
 * lists them as future ideas), the site becomes commercial: take an Open-Meteo API plan or switch provider first.
 * Kill switch for the new lines: define( 'UKFD_WX_EXTENDED_OFF', true ).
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
	$key  = 'ukfd_wx2_' . md5( $cell ); // 1.6.70: v2 (wind in mph, rain mm, gusts, pressure outlook); the v1 copies are not mixed in
	$hit  = get_transient( $key );
	if ( is_array( $hit ) && ! empty( $hit['days'] ) && array_key_exists( 'pressure', $hit ) && 2 === (int) ( $hit['v'] ?? 0 ) ) {
		return $hit;
	}
	// 1.6.42 (timeouts audit): never let the forecast hold a venue page up. A stale copy is kept for 2 days, a failed
	// cell is not retried for 15 minutes, any failure pauses all fetches for 5 minutes, and one page makes at most one call.
	static $calls = 0;
	$stale = get_transient( 'ukfd_wxs2_' . md5( $cell ) );
	$stale = is_array( $stale ) && ! empty( $stale['days'] ) ? $stale : null;
	if ( $calls > 0 || get_transient( 'ukfd_wxf_' . md5( $cell ) ) || get_transient( 'ukfd_wx_pause' ) ) {
		return $stale;
	}
	$calls++;
	$url = add_query_arg(
		array(
			'latitude'                   => round( $lat, 3 ),
			'longitude'                  => round( $lon, 3 ),
			'daily'                      => 'weathercode,temperature_2m_max,temperature_2m_min,precipitation_probability_max,precipitation_sum,windspeed_10m_max,windgusts_10m_max,winddirection_10m_dominant',
			'hourly'                     => 'pressure_msl',
			'past_hours'                 => 4,
			'current'                    => 'pressure_msl',
			'forecast_days'              => 3,
			'windspeed_unit'             => 'mph',
			'timezone'                   => 'Europe/London',
		),
		'https://api.open-meteo.com/v1/forecast'
	);
	$res = wp_remote_get( $url, array( 'timeout' => 2, 'redirection' => 0, 'user-agent' => 'EverythingCarp/1.6.70 (venue forecast, non-commercial; contact via site)' ) );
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
	$po   = ukfd_weather_outlook( $j );
	foreach ( $d['time'] as $i => $day ) {
		$days[] = array(
			'date'  => $day,
			'code'  => (int) ( $d['weathercode'][ $i ] ?? 0 ),
			'label' => ukfd_weather_label( $d['weathercode'][ $i ] ?? 0 ),
			'tmax'  => isset( $d['temperature_2m_max'][ $i ] ) ? round( (float) $d['temperature_2m_max'][ $i ] ) : null,
			'tmin'  => isset( $d['temperature_2m_min'][ $i ] ) ? round( (float) $d['temperature_2m_min'][ $i ] ) : null,
			'rain'  => isset( $d['precipitation_probability_max'][ $i ] ) ? (int) $d['precipitation_probability_max'][ $i ] : null,
			'wind'  => isset( $d['windspeed_10m_max'][ $i ] ) ? round( (float) $d['windspeed_10m_max'][ $i ] ) : null,
			'gust'  => isset( $d['windgusts_10m_max'][ $i ] ) ? round( (float) $d['windgusts_10m_max'][ $i ] ) : null,
			'wdir'  => isset( $d['winddirection_10m_dominant'][ $i ] ) ? ukfd_weather_compass( $d['winddirection_10m_dominant'][ $i ] ) : null,
			'mm'    => isset( $d['precipitation_sum'][ $i ] ) ? round( (float) $d['precipitation_sum'][ $i ], 1 ) : null,
			'pchg'  => $po['days'][ $day ] ?? null,
		);
	}
	$out = array( 'v' => 2, 'days' => $days, 'pressure' => ukfd_weather_pressure( $j ), 'next24' => $po['next24'], 'fetched' => gmdate( 'c' ) );
	set_transient( $key, $out, 3 * HOUR_IN_SECONDS );
	set_transient( 'ukfd_wxs2_' . md5( $cell ), $out, 2 * DAY_IN_SECONDS );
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

/** 8-point compass word for a wind direction in degrees (the direction the wind comes FROM). */
function ukfd_weather_compass( $deg ) {
	if ( ! is_numeric( $deg ) ) {
		return null;
	}
	$p = array( 'N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW' );
	return $p[ (int) round( ( ( (float) $deg % 360 + 360 ) % 360 ) / 45 ) % 8 ];
}

/** Rising / Falling / Steady for a pressure change in hPa over $hours (±2 hPa over a day, ±3 over 24 h, scaled for shorter spans). */
function ukfd_weather_trend_word( $change, $limit = 2.0 ) {
	return $change >= $limit ? 'Rising' : ( $change <= -$limit ? 'Falling' : 'Steady' );
}

/**
 * Pressure outlook from the hourly forecast: the change over each forecast day (last minus first hour that day, at least 6 hours of
 * data) and the change over the next 24 hours from now. Null parts when the data is missing.
 * @return array{days:array<string,array{change:float,trend:string}>,next24:array{change:float,trend:string}|null}
 */
function ukfd_weather_outlook( $j ) {
	$out   = array( 'days' => array(), 'next24' => null );
	$times = $j['hourly']['time'] ?? array();
	$vals  = array();
	foreach ( (array) ( $j['hourly']['pressure_msl'] ?? array() ) as $i => $v ) {
		if ( is_numeric( $v ) && isset( $times[ $i ] ) ) {
			$vals[ $times[ $i ] ] = (float) $v;
		}
	}
	if ( ! $vals ) {
		return $out;
	}
	$by_day = array();
	foreach ( $vals as $t => $v ) {
		$by_day[ substr( $t, 0, 10 ) ][ $t ] = $v;
	}
	foreach ( $by_day as $day => $hours ) {
		if ( count( $hours ) >= 6 ) {
			$ch                 = round( end( $hours ) - reset( $hours ), 1 );
			$out['days'][ $day ] = array( 'change' => $ch, 'trend' => ukfd_weather_trend_word( $ch, 2.0 ) );
		}
	}
	$ct = $j['current']['time'] ?? '';
	if ( $ct && isset( $j['current']['pressure_msl'] ) && is_numeric( $j['current']['pressure_msl'] ) ) {
		$target = strtotime( $ct ) + DAY_IN_SECONDS;
		$best   = null;
		$bd     = PHP_INT_MAX;
		foreach ( $vals as $t => $v ) {
			$d = abs( strtotime( $t ) - $target );
			if ( $d < $bd ) {
				$bd   = $d;
				$best = $v;
			}
		}
		if ( null !== $best && $bd <= 90 * MINUTE_IN_SECONDS ) {
			$ch            = round( $best - (float) $j['current']['pressure_msl'], 1 );
			$out['next24'] = array( 'change' => $ch, 'trend' => ukfd_weather_trend_word( $ch, 3.0 ) );
		}
	}
	return $out;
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
		$ext  = ! ( defined( 'UKFD_WX_EXTENDED_OFF' ) && UKFD_WX_EXTENDED_OFF ) && 2 === (int) ( $fx['v'] ?? 0 );
		if ( $ext ) { // 1.6.70 CONDITIONS: rain chance and amount, wind direction in mph with gusts, pressure change over the day
			$rain = null !== $d['rain'] ? esc_html( $d['rain'] . '% chance of rain' . ( ! empty( $d['mm'] ) ? ', ' . rtrim( rtrim( number_format( $d['mm'], 1 ), '0' ), '.' ) . "\u{00A0}mm" : '' ) ) : '';
			$wind = null !== $d['wind'] ? esc_html( ( $d['wdir'] ? $d['wdir'] . ' wind ' : 'Wind ' ) . $d['wind'] . "\u{00A0}mph" . ( ! empty( $d['gust'] ) && $d['gust'] > $d['wind'] ? ', gusts ' . $d['gust'] . "\u{00A0}mph" : '' ) ) : '';
			$pch  = '';
			if ( ! empty( $d['pchg'] ) ) {
				$sg  = $d['pchg']['change'] > 0 ? '+' : ( $d['pchg']['change'] < 0 ? '−' : '±' );
				$pch = esc_html( 'Pressure ' . strtolower( $d['pchg']['trend'] ) . ' (' . $sg . number_format( abs( $d['pchg']['change'] ), 1 ) . ' hPa)' );
			}
			$meta = '';
			foreach ( array( $tmp, $rain, $wind, $pch ) as $item ) { // each fact is its own line in the narrow venue-page box
				$meta .= '' !== $item ? '<span class="uf-wx-i">' . $item . '</span>' : '';
			}
		} else {
			$rain = null !== $d['rain'] ? esc_html( $d['rain'] . '% rain' ) : '';
			$wind = null !== $d['wind'] ? esc_html( $d['wind'] . ( 2 === (int) ( $fx['v'] ?? 0 ) ? ' mph' : ' km/h' ) ) : '';
			$meta = implode( ' · ', array_filter( array( $tmp, $rain, $wind ) ) );
		}
		$lis .= '<li><span class="uf-wx-day">' . esc_html( $lab ) . '</span><span class="uf-wx-lab">' . esc_html( $d['label'] ) . '</span><span class="uf-wx-meta">' . $meta . '</span></li>';
	}
	$cls = 'uf-box uf-wx' . ( $compact ? ' uf-wx-compact' : '' );
	static $css = false;
	$st  = '';
	if ( ! $css ) { // 1.6.70: printed once per page, with the first box
		$css = true;
		// Colours chosen to meet WCAG AA (4.5:1) on the box (#fff / #fffaf0) and the day cards (#fafbfc).
		$st  = '<style id="ukfd-wx-ext-css">.uf-wx-i{display:inline}.uf-wx-i+.uf-wx-i:before{content:" · "}.uf-wx-compact .uf-wx-i{display:block}.uf-wx-compact .uf-wx-i+.uf-wx-i:before{content:none}.uf-wx.uf-wx-compact .uf-wx-days li{display:flex;flex-direction:column;gap:2px}.uf-wx-compact .uf-wx-lab{font-weight:700}.uf-wx-press{display:block}.uf-wx,.uf-wx-press,.uf-wx-day,.uf-wx-lab{color:#23301f}.uf-wx-meta,.uf-wx-chg,.uf-wx .uf-meta{color:#5f6658}.uf-wx-compact .uf-wx-meta,.uf-wx .uf-meta,.uf-wx.uf-wx-compact .uf-meta{font-size:14px;line-height:1.5!important}.uf-wx-gust{margin:10px 0 0;font:700 15px/1.45 "Nunito",Arial,sans-serif;color:#23301f}.uf-wx-rising{color:#14632f}.uf-wx-falling{color:#8a2e0f}.uf-wx-steady{color:#334155}</style>';
	}
	$gust_warn = '';
	if ( ! ( defined( 'UKFD_WX_EXTENDED_OFF' ) && UKFD_WX_EXTENDED_OFF ) ) {
		$gust_bits = array();
		$max_g     = 0;
		foreach ( $fx['days'] as $i => $d ) {
			if ( ! empty( $d['gust'] ) && (float) $d['gust'] >= 40 ) { // 1.6.70 review SHOULD-9 / polish: name the day and the gust speed
				$ts          = strtotime( $d['date'] . ' 12:00:00' );
				$lab         = 0 === $i ? 'Today' : ( 1 === $i ? 'Tomorrow' : gmdate( 'D j M', $ts ) );
				$gust_bits[] = $lab . ' (up to ' . (int) $d['gust'] . ' mph)';
				$max_g       = max( $max_g, (int) $d['gust'] );
			}
		}
		if ( $gust_bits ) {
			$when      = count( $gust_bits ) === 1 ? $gust_bits[0] : implode( ' and ', array_filter( array( implode( ', ', array_slice( $gust_bits, 0, -1 ) ), end( $gust_bits ) ) ) );
			$gust_warn = '<p class="uf-wx-gust" role="status">Strong gusts forecast on ' . esc_html( $when ) . ': take care with brollies and bivvies.</p>';
		}
		unset( $max_g );
	}
	$foot = '<p class="uf-meta">3-day forecast from <a href="https://open-meteo.com/" rel="noopener" target="_blank">Open-Meteo<span class="uf-sr"> (opens in a new tab)</span></a>. Check conditions before you travel.</p>';
	return $st . '<section class="' . $cls . '" aria-labelledby="uf-wx-h">'
		. '<h2 id="uf-wx-h">' . ( function_exists( 'ukfd_icon' ) ? ukfd_icon( 'clock' ) : '' ) . 'Weather near the water</h2>'
		. ukfd_weather_pressure_html( $fx['pressure'] ?? null, $compact )
		. '<ul class="uf-wx-days">' . $lis . '</ul>'
		. $gust_warn
		. $foot
		. '</section>';
}

/** "Next 24 hours: pressure falling 4.2 hPa" line, or '' when missing or the extended lines are off. */
function ukfd_weather_next24_html( $n ) {
	if ( ! is_array( $n ) || ! isset( $n['change'] ) || ( defined( 'UKFD_WX_EXTENDED_OFF' ) && UKFD_WX_EXTENDED_OFF ) ) {
		return '';
	}
	$arrow = array( 'Rising' => '↑', 'Falling' => '↓', 'Steady' => '→' );
	$sign  = $n['change'] > 0 ? '+' : ( $n['change'] < 0 ? '−' : '±' );
	return '<p class="uf-wx-press uf-wx-n24"><span class="uf-wx-plab">Next 24 hours:</span> <span class="uf-wx-trend uf-wx-' . esc_attr( strtolower( $n['trend'] ) ) . '"><span aria-hidden="true">' . esc_html( $arrow[ $n['trend'] ] ) . '</span> Pressure ' . esc_html( strtolower( $n['trend'] ) ) . ' <span class="uf-wx-chg">(' . esc_html( $sign . number_format( abs( $n['change'] ), 1 ) ) . ' hPa)</span></span></p>';
}

/** Pressure line HTML, or '' when no data. */
function ukfd_weather_pressure_html( $p, $compact = false ) {
	if ( ! is_array( $p ) || ! isset( $p['hpa'] ) ) {
		return '';
	}
	$tr = '';
	if ( ! empty( $p['trend'] ) ) {
		// 1.6.70 review MUST-3: "Air pressure now: 1012 hPa, rising" — hPa only, no dotted (mb) abbreviation, no separate 24h line.
		$tr = ', <span class="uf-wx-trend uf-wx-' . esc_attr( strtolower( $p['trend'] ) ) . '">' . esc_html( strtolower( $p['trend'] ) ) . '</span>';
	}
	$html = '<p class="uf-wx-press"><span class="uf-wx-plab">Air pressure now:</span> <strong>' . esc_html( $p['hpa'] ) . ' hPa</strong>' . $tr . '</p>';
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
