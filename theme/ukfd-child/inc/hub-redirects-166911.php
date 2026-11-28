<?php
/**
 * 1.6.69.11 HUB-REDIRECTS
 *  1. /places/<country>/[<county>/[<town>/]] area hubs 301 in one hop to the matching /location/ URL
 *     (nearest parent /location/ page if that hub is empty, a same-name twin, or has no /location/ row).
 *     Venue pages, /places/ itself, category, tag, search and club URLs are not redirected.
 *  2. Filtered /location/ views (?night=yes and the other list filters) stay on /location/ and list the
 *     filtered venues. The canonical is the clean /location/ URL; the filtered view is noindex,follow.
 *  3. Town → empty county → nation chains (e.g. Merthyr) 301 in one hop to the final /location/ page.
 * Query strings that filter, paginate or show the full list are kept; tracking keys are dropped.
 */
defined( 'ABSPATH' ) || exit;

/** Nation slugs that form /places/{nation}/... area hubs (not venue slugs). */
function ukfd_hub_nations() {
	return array( 'england', 'wales', 'scotland', 'northern-ireland' );
}

/**
 * Parse a /location/ or /places/ country-county-town path.
 * Returns null for venue URLs, category, tag, search, club, or anything that is not an area hub.
 *
 * @return array{base:string,country:string,region:string,city:string,pg:int}|null
 */
function ukfd_hub_parse_area_path( $path ) {
	$path  = trim( (string) $path, '/' );
	$parts = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
	if ( count( $parts ) < 2 || ! in_array( $parts[0], array( 'location', 'places' ), true ) ) {
		return null;
	}
	if ( ! in_array( $parts[1], ukfd_hub_nations(), true ) ) {
		return null; // /places/{venue-slug}/ or any non-nation first segment
	}
	$out = array(
		'base'    => $parts[0],
		'country' => sanitize_title( $parts[1] ),
		'region'  => '',
		'city'    => '',
		'pg'      => 0,
	);
	$i = 2;
	if ( isset( $parts[ $i ] ) && 'page' === $parts[ $i ] ) {
		$out['pg'] = isset( $parts[ $i + 1 ] ) ? (int) $parts[ $i + 1 ] : 0;
		return isset( $parts[ $i + 2 ] ) ? null : $out;
	}
	if ( isset( $parts[ $i ] ) ) {
		$out['region'] = sanitize_title( $parts[ $i ] );
		$i++;
	}
	if ( isset( $parts[ $i ] ) && 'page' === $parts[ $i ] ) {
		$out['pg'] = isset( $parts[ $i + 1 ] ) ? (int) $parts[ $i + 1 ] : 0;
		return isset( $parts[ $i + 2 ] ) ? null : $out;
	}
	if ( isset( $parts[ $i ] ) ) {
		$out['city'] = sanitize_title( $parts[ $i ] );
		$i++;
	}
	if ( isset( $parts[ $i ] ) && 'page' === $parts[ $i ] ) {
		$out['pg'] = isset( $parts[ $i + 1 ] ) ? (int) $parts[ $i + 1 ] : 0;
		return isset( $parts[ $i + 2 ] ) ? null : $out;
	}
	return isset( $parts[ $i ] ) ? null : $out;
}

/** Meaningful list-filter / paging query args to keep on a 301 (tracking keys are dropped). */
function ukfd_hub_keep_query( $extra_pg = 0 ) {
	$keys = array( 'night', 'ticket', 'camp', 'species', 'water', 'acc', 'glamp', 'type', 'book', 'le10', 'u10', 'maxp', 'spec', 'county', 'sort_by', 'fac', 'match', 'stay', 'roof', 'lx', 'town', 'nation', 'all', 'pg' );
	$keep = array();
	foreach ( (array) $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
		$kl = strtolower( (string) $k );
		if ( in_array( $kl, $keys, true ) || 'fac' === $kl || 0 === strpos( $kl, 'fac[' ) ) {
			$keep[ $k ] = $v;
		}
	}
	if ( $extra_pg > 1 && ! isset( $keep['pg'] ) ) {
		$keep['pg'] = $extra_pg;
	}
	if ( isset( $keep['pg'] ) && (int) $keep['pg'] < 2 ) {
		unset( $keep['pg'] );
	}
	return $keep;
}

/**
 * If the path uses an unnumbered region slug but GeoDirectory stored it as {name}-N,
 * return that numbered slug; else the original (or '' if the region is unknown and no unique alias).
 */
function ukfd_hub_resolve_region_slug( $country_slug, $region_slug ) {
	$country_slug = sanitize_title( (string) $country_slug );
	$region_slug  = sanitize_title( (string) $region_slug );
	if ( '' === $country_slug || '' === $region_slug || ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return $region_slug;
	}
	global $wpdb;
	$t   = GEODIR_LOCATIONS_TABLE;
	$has = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT location_id FROM {$t} WHERE country_slug = %s AND region_slug = %s LIMIT 1", $country_slug, $region_slug ) );
	if ( $has ) {
		return $region_slug;
	}
	$num = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT region_slug FROM {$t} WHERE country_slug = %s AND region_slug REGEXP %s", $country_slug, '^' . preg_quote( $region_slug, '/' ) . '-[0-9]+$' ) );
	return ( 1 === count( $num ) ) ? (string) $num[0] : $region_slug;
}

/**
 * A loc-shaped array for an area, from slugs, or null if the country (at least) is unknown.
 * Used to count visible venues without being on that page.
 */
/**
 * A loc-shaped array for an exact location row, or null if that level has no row.
 * A missing town or county is NOT filled in from the parent (that would inherit the parent's venue count).
 */
function ukfd_hub_loc_from_slugs( $country_slug, $region_slug = '', $city_slug = '' ) {
	if ( ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return null;
	}
	global $wpdb;
	$t            = GEODIR_LOCATIONS_TABLE;
	$country_slug = sanitize_title( (string) $country_slug );
	$region_slug  = sanitize_title( (string) $region_slug );
	$city_slug    = sanitize_title( (string) $city_slug );
	if ( '' === $country_slug ) {
		return null;
	}
	if ( '' !== $city_slug && '' !== $region_slug ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT country, region, city, country_slug, region_slug, city_slug FROM {$t} WHERE country_slug = %s AND region_slug = %s AND city_slug = %s LIMIT 1", $country_slug, $region_slug, $city_slug ) );
		if ( ! $row ) {
			return null;
		}
		return array(
			'country'      => trim( (string) $row->country ),
			'region'       => trim( (string) $row->region ),
			'city'         => trim( (string) $row->city ),
			'country_slug' => (string) $row->country_slug,
			'region_slug'  => (string) $row->region_slug,
			'city_slug'    => (string) $row->city_slug,
			'label'        => trim( (string) $row->city ),
			'type'         => 'city',
		);
	}
	if ( '' !== $region_slug ) {
		// Any row in this county (a town row is enough to learn the region name).
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT country, region, country_slug, region_slug FROM {$t} WHERE country_slug = %s AND region_slug = %s LIMIT 1", $country_slug, $region_slug ) );
		if ( ! $row ) {
			return null;
		}
		return array(
			'country'      => trim( (string) $row->country ),
			'region'       => trim( (string) $row->region ),
			'city'         => '',
			'country_slug' => (string) $row->country_slug,
			'region_slug'  => (string) $row->region_slug,
			'city_slug'    => '',
			'label'        => trim( (string) $row->region ),
			'type'         => 'region',
		);
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT country, country_slug FROM {$t} WHERE country_slug = %s LIMIT 1", $country_slug ) );
	if ( ! $row ) {
		return null;
	}
	return array(
		'country'      => trim( (string) $row->country ),
		'region'       => '',
		'city'         => '',
		'country_slug' => (string) $row->country_slug,
		'region_slug'  => '',
		'city_slug'    => '',
		'label'        => trim( (string) $row->country ),
		'type'         => 'country',
	);
}

/** Visible (front-of-site) venue count for an area, ignoring request filters. */
function ukfd_hub_visible_count( $country_slug, $region_slug = '', $city_slug = '' ) {
	if ( ! function_exists( 'ukfd_location_venue_ids' ) ) {
		return 0;
	}
	// GeoDirectory removes the trout/river 'query' filters on /location/ and /places/ pages.
	// They are normally put back at template_redirect 0; this runs earlier (-5), so restore them first.
	if ( function_exists( 'ukfd_trout_readd_filters' ) ) {
		ukfd_trout_readd_filters();
	}
	$loc = ukfd_hub_loc_from_slugs( $country_slug, $region_slug, $city_slug );
	// No row at this level (empty or pruned town/county): count as 0 so we walk up to the parent.
	if ( ! $loc ) {
		return 0;
	}
	return count( ukfd_location_venue_ids( $loc, false ) );
}

/** True when this city is a same-name twin of its county (Cardiff/Cardiff, merthyr-tydfil/merthyr-tydfil-1). */
function ukfd_hub_is_twin( $country_slug, $region_slug, $city_slug ) {
	if ( '' === $country_slug || '' === $region_slug || '' === $city_slug ) {
		return false;
	}
	if ( $city_slug === $region_slug || 1 === preg_match( '/^' . preg_quote( $region_slug, '/' ) . '-[0-9]+$/', $city_slug ) ) {
		return true;
	}
	if ( ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return false;
	}
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT city, region FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE country_slug = %s AND region_slug = %s AND city_slug = %s LIMIT 1', $country_slug, $region_slug, $city_slug ) );
	return $row && '' !== trim( (string) $row->city ) && strtolower( trim( (string) $row->city ) ) === strtolower( trim( (string) $row->region ) );
}

/**
 * The one-hop /location/ slug path for an area: drop a same-name twin town, then walk up
 * any empty town or county until a parent /location/ page with visible venues (never a chain).
 * Country hubs are not walked up.
 *
 * @return array{0:string,1?:string,2?:string} country [, region [, city ]]
 */
function ukfd_hub_final_slugs( $country_slug, $region_slug = '', $city_slug = '' ) {
	$country_slug = sanitize_title( (string) $country_slug );
	$region_slug  = '' === $region_slug ? '' : ukfd_hub_resolve_region_slug( $country_slug, $region_slug );
	$city_slug    = sanitize_title( (string) $city_slug );
	if ( '' !== $city_slug && ( ukfd_hub_is_twin( $country_slug, $region_slug, $city_slug ) || ukfd_hub_visible_count( $country_slug, $region_slug, $city_slug ) < 1 ) ) {
		$city_slug = '';
	}
	if ( '' !== $region_slug && ukfd_hub_visible_count( $country_slug, $region_slug, '' ) < 1 ) {
		$region_slug = '';
	}
	$out = array( $country_slug );
	if ( '' !== $region_slug ) {
		$out[] = $region_slug;
		if ( '' !== $city_slug ) {
			$out[] = $city_slug;
		}
	}
	return $out;
}

/** Absolute /location/ URL for the final slugs, with kept query args. */
function ukfd_hub_final_url( $country_slug, $region_slug = '', $city_slug = '', $keep = array() ) {
	$slugs = ukfd_hub_final_slugs( $country_slug, $region_slug, $city_slug );
	$url   = home_url( user_trailingslashit( 'location/' . implode( '/', $slugs ) ) );
	return $keep ? add_query_arg( $keep, $url ) : $url;
}

/** The one-hop destination for the current request, or '' if no area-hub redirect is needed. */
function ukfd_hub_redirect_url() {
	if ( is_admin() || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return '';
	}
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
	$area = ukfd_hub_parse_area_path( $path );
	if ( ! $area ) {
		return '';
	}
	$keep = ukfd_hub_keep_query( (int) $area['pg'] );
	// ?all=1 is not a filter that should force a /places/ move; it stays on /location/.
	$dest = ukfd_hub_final_url( $area['country'], $area['region'], $area['city'], $keep );
	$here = home_url( user_trailingslashit( trim( $path, '/' ) ) );
	$hq   = ukfd_hub_keep_query( 0 );
	if ( $hq ) {
		$here = add_query_arg( $hq, $here );
	}
	$norm = static function ( $u ) {
		$p = untrailingslashit( (string) strtok( $u, '?' ) );
		$q = (string) wp_parse_url( $u, PHP_URL_QUERY );
		if ( '' === $q ) {
			return $p;
		}
		parse_str( $q, $arr );
		ksort( $arr );
		return $p . '?' . http_build_query( $arr );
	};
	// /places/ area hubs always move to /location/. /location/ only moves when the final path (or kept query) differs.
	if ( 'places' === $area['base'] ) {
		return $norm( $dest ) === $norm( $here ) ? '' : $dest;
	}
	return $norm( $dest ) === $norm( $here ) ? '' : $dest;
}

add_action(
	'template_redirect',
	function () {
		$to = ukfd_hub_redirect_url();
		if ( '' === $to ) {
			return;
		}
		wp_safe_redirect( $to, 301, 'UKFD' );
		exit;
	},
	-5
); // before ukfd-welsh-twin-301 (-2/-1) and bounce-1639 empty-trout (-1), so chains collapse to one hop

/* Filtered /location/ views: noindex,follow; Yoast canonical stays the clean hub (the theme already prints it). */
add_action(
	'wp',
	function () {
		if ( ! function_exists( 'ukfd_is_location_hub' ) || ! ukfd_is_location_hub() ) {
			return;
		}
		$filtered = function_exists( 'ukfd_active_filters' ) && (bool) ukfd_active_filters();
		$all      = function_exists( 'ukfd_location_show_all' ) && ukfd_location_show_all();
		if ( ! $filtered && ! $all ) {
			return;
		}
		add_filter(
			'wp_robots',
			function ( $r ) {
				$r['noindex'] = true;
				if ( empty( $r['nofollow'] ) ) {
					$r['follow'] = true;
				}
				unset( $r['index'] );
				return $r;
			},
			30
		);
		add_filter(
			'wpseo_robots',
			function () {
				return 'noindex, follow';
			},
			99
		);
		if ( $filtered ) {
			add_filter(
				'wpseo_canonical',
				function () {
					$loc = function_exists( 'ukfd_location_ctx' ) ? ukfd_location_ctx() : null;
					return ( $loc && function_exists( 'ukfd_location_canonical' ) ) ? ukfd_location_canonical( $loc ) : false;
				},
				120
			);
		}
	},
	11
);
