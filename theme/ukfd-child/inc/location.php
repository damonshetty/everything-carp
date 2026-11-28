<?php
/**
 * Location Manager hub pages (/location/{country}/{county or council area}/[{town}/]) for England, Wales, Scotland and
 * Northern Ireland (1.5.55 NATIONS; England only before).
 * Replaces the Blockstrap GD location pattern with uf-row listings + clustered map.
 */
defined( 'ABSPATH' ) || exit;

/** True on GeoDirectory Location Manager location pages. */
function ukfd_is_location_hub() {
	return ! is_admin() && function_exists( 'geodir_is_page' ) && geodir_is_page( 'location' );
}

/**
 * Current LM location as a structured array (or null).
 *
 * @return array{country:string,region:string,city:string,country_slug:string,region_slug:string,city_slug:string,label:string,places_url:string,type:string}|null
 */
function ukfd_location_ctx() {
	static $ctx = null;
	static $done = false;
	if ( $done ) {
		return $ctx;
	}
	$done = true;
	$ctx = null;
	if ( ! ukfd_is_location_hub() ) {
		return null;
	}
	global $geodirectory;
	$l = isset( $geodirectory->location ) ? $geodirectory->location : null;
	if ( ! $l ) {
		return null;
	}
	if ( empty( $l->region ) ) {
		// Country level (/location/england/): hub listing every county.
		$country = trim( (string) ( $l->country ?? '' ) );
		if ( '' === $country && ! empty( $l->country_slug ) ) {
			$country = ucwords( str_replace( '-', ' ', (string) $l->country_slug ) );
		}
		if ( '' === $country ) {
			return null;
		}
		$ctx = array(
			'country'      => $country,
			'region'       => '',
			'city'         => '',
			'country_slug' => (string) ( $l->country_slug ?? sanitize_title( $country ) ),
			'region_slug'  => '',
			'city_slug'    => '',
			'label'        => $country,
			'places_url'   => home_url( user_trailingslashit( 'location/' . ( $l->country_slug ?? sanitize_title( $country ) ) ) ), // 1.6.67: plain area links use the real /location/ page
			'filter_url'   => home_url( user_trailingslashit( 'location/' . ( $l->country_slug ?? sanitize_title( $country ) ) ) ), // 1.6.69.11: filters stay on /location/
			'type'         => 'country',
		);
		return $ctx;
	}
	$city   = trim( (string) ( $l->city ?? '' ) );
	$region = trim( (string) $l->region );
	$label  = '' !== $city ? $city : $region;
	$type   = '' !== $city ? 'city' : 'region';
	$cslug  = (string) ( $l->country_slug ?? 'england' );
	$places = '' !== $city
		? home_url( user_trailingslashit( 'location/' . $cslug . '/' . $l->region_slug . '/' . $l->city_slug ) )
		: home_url( user_trailingslashit( 'location/' . $cslug . '/' . $l->region_slug ) ); // 1.6.67: was places/ (duplicate town/county twin)
	$filter = $places; // 1.6.69.11: filter links (?night= etc.) stay on this /location/ page
	$cname  = trim( (string) ( $l->country ?? '' ) );
	if ( '' === $cname ) {
		$cname = ukfd_countries()[ $cslug ] ?? 'England';
	}
	$ctx = array(
		'country'      => $cname,
		'region'       => $region,
		'city'         => $city,
		'country_slug' => $cslug,
		'region_slug'  => (string) ( $l->region_slug ?? sanitize_title( $region ) ),
		'city_slug'    => (string) ( $l->city_slug ?? '' ),
		'label'        => $label,
		'places_url'   => $places,
		'filter_url'   => $filter,
		'type'         => $type,
	);
	return $ctx;
}

/** LM location from global when on listing/category archives (for breadcrumbs / titles). */
function ukfd_lm_place_from_global() {
	global $geodirectory;
	$l = isset( $geodirectory->location ) ? $geodirectory->location : null;
	if ( ! $l ) {
		return null;
	}
	$city   = trim( (string) ( $l->city ?? '' ) );
	$region = trim( (string) ( $l->region ?? '' ) );
	if ( '' === $region && '' === $city ) {
		// 1.5.55: country level (/places/wales/) names the nation.
		$cn = trim( (string) ( $l->country ?? '' ) );
		if ( '' === $cn && ! empty( $l->country_slug ) ) {
			$cn = ukfd_countries()[ (string) $l->country_slug ] ?? '';
		}
		if ( '' === $cn ) {
			return null;
		}
		return array( 'region' => '', 'city' => '', 'region_slug' => '', 'city_slug' => '', 'label' => $cn, 'type' => 'country', 'country' => $cn );
	}
	return array(
		'country'     => trim( (string) ( $l->country ?? '' ) ),
		'region'      => $region,
		'city'        => $city,
		'region_slug' => (string) ( $l->region_slug ?? sanitize_title( $region ) ),
		'city_slug'   => (string) ( $l->city_slug ?? '' ),
		'label'       => '' !== $city ? $city : $region,
		'type'        => '' !== $city ? 'city' : 'region',
	);
}

/** Published venue IDs for the current location hub (1.5.73: commercial fisheries first, then by title). */
function ukfd_location_venue_ids( $loc, $apply_filters = false ) {
	global $wpdb;
	$t  = ukfd_table();
	$cr = ukfd_commercial_rank_sql( 'd.post_id' );
	$ob = ( '' !== $cr ? $cr . ' ASC, ' : '' ) . 'p.post_title ASC';
	$filt = '';
	if ( $apply_filters && function_exists( 'ukfd_active_filters' ) && function_exists( 'ukfd_filter_sql' ) ) {
		$f = ukfd_active_filters();
		if ( $f ) {
			$filt = ukfd_filter_sql( $f, 'd' ); // already escaped; append after prepare so LIKE % is safe
		}
	}
	if ( 'city' === $loc['type'] && '' !== $loc['city'] ) {
		$sql = $wpdb->prepare(
			"SELECT d.post_id FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
			 WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.country = %s AND d.region = %s AND d.city = %s",
			$loc['country'],
			$loc['region'],
			$loc['city']
		);
		return array_map( 'intval', (array) $wpdb->get_col( $sql . $filt . " ORDER BY {$ob}" ) );
	}
	if ( 'country' === $loc['type'] ) {
		$sql = $wpdb->prepare(
			"SELECT d.post_id FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
			 WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.country = %s",
			$loc['country']
		);
		return array_map( 'intval', (array) $wpdb->get_col( $sql . $filt . " ORDER BY {$ob}" ) );
	}
	$sql = $wpdb->prepare(
		"SELECT d.post_id FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
		 WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.country = %s AND d.region = %s",
		$loc['country'],
		$loc['region']
	);
	$ids = array_map( 'intval', (array) $wpdb->get_col( $sql . $filt . " ORDER BY {$ob}" ) );
	return function_exists( 'ukfd_il_region_ids' ) ? ukfd_il_region_ids( $ids ) : $ids; // 1.6.69.5 D: indexable venues only
}

/**
 * Non-zero category counts for venues in this location.
 *
 * @return array<int,array{term:WP_Term,count:int,url:string}>
 */
function ukfd_location_category_counts( $loc, $ids ) {
	if ( ! $ids ) {
		return array();
	}
	global $wpdb;
	$t    = ukfd_table();
	$rows = $wpdb->get_col( 'SELECT post_category FROM ' . $t . ' WHERE post_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' );
	$raw  = array();
	foreach ( $rows as $csv ) {
		foreach ( array_filter( array_map( 'intval', explode( ',', (string) $csv ) ) ) as $tid ) {
			$raw[ $tid ] = ( $raw[ $tid ] ?? 0 ) + 1;
		}
	}
	if ( ! $raw ) {
		return array();
	}
	$terms = get_terms( array(
		'taxonomy'   => 'gd_placecategory',
		'hide_empty' => false,
		'include'    => array_keys( $raw ),
	) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}
	$out = array();
	foreach ( $terms as $term ) {
		$n = (int) ( $raw[ (int) $term->term_id ] ?? 0 );
		if ( $n < 1 ) {
			continue;
		}
		$path = 'country' === $loc['type']
			? 'places/category/' . $term->slug . '/' . $loc['country_slug'] . '/'
			: 'places/category/' . $term->slug . '/' . $loc['country_slug'] . '/' . $loc['region_slug'] . '/';
		if ( 'city' === $loc['type'] && '' !== $loc['city_slug'] ) {
			$path .= $loc['city_slug'] . '/';
		}
		$out[] = array(
			'term'  => $term,
			'count' => $n,
			'url'   => home_url( user_trailingslashit( $path ) ),
		);
	}
	// 1.6.31 LINKS: no links to noindexed combos (category + town always; category + county / nation under UKFD_COMBO_MIN).
	if ( function_exists( 'ukfd_ix31_on' ) && ukfd_ix31_on() && function_exists( 'ukfd_ix31_combo_counts' ) ) {
		if ( 'city' === $loc['type'] && '' !== $loc['city_slug'] ) {
			return array();
		}
		$cc  = ukfd_ix31_combo_counts();
		$out = array_values( array_filter( $out, function ( $o ) use ( $loc, $cc ) {
			$k = strtolower( $o['term']->term_id . '|' . $loc['country'] . ( 'country' === $loc['type'] ? '' : '|' . $loc['region'] ) );
			return ( $cc[ $k ] ?? 0 ) >= UKFD_COMBO_MIN;
		} ) );
	}
	usort( $out, function ( $a, $b ) {
		return $b['count'] <=> $a['count'];
	} );
	return $out;
}

/**
 * Counties (LM regions) with published venue counts, for the country hub.
 *
 * @return array<int,array{name:string,count:int,url:string}>
 */
function ukfd_location_counties( $loc ) {
	global $wpdb;
	$t    = ukfd_table();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT d.region AS name, COUNT(*) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
		 WHERE d.post_status = 'publish' AND p.post_status = 'publish' AND d.country = %s AND d.region <> ''
		 GROUP BY d.region ORDER BY d.region ASC",
		$loc['country']
	), ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[] = array(
			'name'  => (string) $r['name'],
			'count' => function_exists( 'ukfd_il_county_count' ) ? ukfd_il_county_count( (string) $r['name'], $loc['country'], (int) $r['n'] ) : (int) $r['n'], // 1.6.69.5 D
			'url'   => ukfd_county_url( (string) $r['name'], $loc['country'] ),
		);
	}
	return $out;
}

/** Canonical URL of a location hub. */
/** Query args that filter a venue list. 1.6.69.11: applied on the /location/ hub itself. */
function ukfd_location_filter_query_args() {
	$keys = array( 'night', 'ticket', 'camp', 'species', 'water', 'acc', 'glamp', 'type', 'book', 'le10', 'u10', 'maxp', 'spec', 'county', 'sort_by', 'match', 'stay', 'roof', 'lx', 'town', 'nation' );
	$keep = array();
	foreach ( (array) $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
		$kl = strtolower( (string) $k );
		if ( in_array( $kl, $keys, true ) || 'fac' === $kl || 0 === strpos( $kl, 'fac[' ) ) {
			$keep[ $k ] = $v;
		}
	}
	return $keep;
}

/** True when a location hub should list every venue on one page (?all=1). */
function ukfd_location_show_all() {
	return isset( $_GET['all'] ) && '1' === (string) $_GET['all']; // phpcs:ignore WordPress.Security.NonceVerification
}

/** 1.6.69.11: filtered /location/ shortcuts for this hub (filters are applied on /location/). */
function ukfd_location_filter_links( $loc, $btn = false ) {
	$f = array(
		array( 'Night fishing', array( 'night' => 'yes' ) ),
		array( 'Day tickets', array( 'ticket' => 'day' ) ),
		array( 'Camping', array( 'camp' => 'yes' ) ),
	);
	$out = array();
	foreach ( $f as $i => $x ) {
		$out[] = sprintf( '<a class="%s" href="%s">%s</a>', ( $btn && 0 === $i ) ? 'uf-btn green' : 'uf-loc-filt', esc_url( add_query_arg( $x[1], $loc['filter_url'] ?? $loc['places_url'] ) ), esc_html( $x[0] ) );
	}
	return '<span class="uf-loc-fl">Filter: ' . implode( ' · ', $out ) . '</span>';
}

function ukfd_location_canonical( $loc ) {
	// 1.6.31 INDEX: the /location/ page is canonical to itself (its /places/ twin points here; inc/index-1631.php).
	if ( 'country' === $loc['type'] ) {
		return home_url( user_trailingslashit( 'location/' . $loc['country_slug'] ) );
	}
	return '' !== $loc['city']
		? home_url( user_trailingslashit( 'location/' . $loc['country_slug'] . '/' . $loc['region_slug'] . '/' . $loc['city_slug'] ) )
		: home_url( user_trailingslashit( 'location/' . $loc['country_slug'] . '/' . $loc['region_slug'] ) );
}

/**
 * 1.6.54: text Dan types in Location Manager (GeoDirectory > Settings > Locations > Regions / Cities > edit SEO) for a
 * county or town page. Only used when filled in; our generated text stays the fallback. Read-only: renaming is not supported.
 */
function ukfd_location_lm_seo( $loc ) {
	static $memo = array();
	if ( ! $loc || ! in_array( $loc['type'] ?? '', array( 'region', 'city' ), true ) || ! class_exists( 'GeoDir_Location_SEO' ) ) {
		return array( 'title' => '', 'desc' => '', 'text' => '' );
	}
	$k = $loc['type'] . '|' . $loc['country_slug'] . '|' . $loc['region_slug'] . '|' . $loc['city_slug'];
	if ( isset( $memo[ $k ] ) ) {
		return $memo[ $k ];
	}
	$row = 'city' === $loc['type']
		? GeoDir_Location_SEO::get_seo_by_slug( $loc['city_slug'], 'city', $loc['country_slug'], $loc['region_slug'] )
		: GeoDir_Location_SEO::get_seo_by_slug( $loc['region_slug'], 'region', $loc['country_slug'] );
	$clean = function ( $v ) {
		$v = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $v, ENT_QUOTES, 'UTF-8' ) ) ) );
		return false !== strpos( $v, '%%' ) ? '' : $v; // LM template variables are not ours: fall back
	};
	$title = $row ? $clean( $row->meta_title ?? '' ) : '';
	if ( '' !== $title && false === stripos( $title, ukfd_site_name() ) && mb_strlen( $title . ' | ' . ukfd_site_name() ) <= 60 ) {
		$title .= ' | ' . ukfd_site_name();
	}
	if ( mb_strlen( $title ) > 60 ) {
		$title = ''; // over the 60-character cap: our title instead
	}
	$text = $row ? trim( (string) ( $row->location_desc ?? '' ) ) : '';
	$text = '' !== trim( wp_strip_all_tags( $text ) ) ? wp_kses( $text, array( 'a' => array( 'href' => true ), 'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(), 'br' => array() ) ) : '';
	if ( '' !== $text && function_exists( 'ukfd_il_unlink_noindex' ) && ! ukfd_il_county_skip( $loc ) ) {
		$text = ukfd_il_unlink_noindex( $text ); // 1.6.69.5: Location Manager text keeps its words; links to noindexed venues become plain text
	}
	return $memo[ $k ] = array( 'title' => $title, 'desc' => $row ? $clean( $row->meta_desc ?? '' ) : '', 'text' => $text );
}

function ukfd_location_title( $loc, $total ) {
	$lm = ukfd_location_lm_seo( $loc );
	if ( '' !== $lm['title'] ) {
		return $lm['title']; // Dan's Meta Title (Location Manager) always wins
	}
	if ( 'region' === $loc['type'] && function_exists( 'ukfd_ch_title' ) ) {
		return ukfd_ch_title( $loc, ukfd_location_venue_ids( $loc ) ); // 1.6.61 COUNTY-HUBS
	}
	return sprintf( 'Fishing in %s | %s', $loc['label'], ukfd_site_name() );
}

function ukfd_location_meta_description( $loc, $total ) {
	$lm = ukfd_location_lm_seo( $loc );
	if ( '' !== $lm['desc'] ) {
		return function_exists( 'ukfd_cap_desc' ) ? ukfd_cap_desc( $lm['desc'] ) : $lm['desc'];
	}
	if ( 'country' === $loc['type'] ) {
		$nc = count( ukfd_location_counties( $loc ) );
		return sprintf(
			'%s across %s, UK, in %s %s. Day tickets, night fishing and club waters listed with prices where published.',
			ukfd_fishing_venues( $total ), // 1.6.30
			$loc['country'],
			number_format_i18n( $nc ),
			ukfd_area_word( $loc['country'], true, $nc )
		);
	}
	if ( 'city' === $loc['type'] ) {
		return sprintf(
			'%s in %s, %s, %s. Day tickets, night fishing and club waters listed with prices where published.',
			ukfd_fishing_venues( $total ), // 1.6.30
			$loc['city'],
			$loc['region'],
			$loc['country']
		);
	}
	return sprintf(
		'%s in %s, %s. Day tickets, night fishing and club waters listed with prices where published.',
		ukfd_fishing_venues( $total ), // 1.6.30
		$loc['region'],
		$loc['country']
	);
}

add_action( 'wp', function () {
	if ( ! ukfd_is_location_hub() ) {
		return;
	}
	$loc = ukfd_location_ctx();
	if ( ! $loc ) {
		return;
	}
	$ids   = ukfd_location_venue_ids( $loc, true ); // 1.6.69.11: apply ?night=yes etc. on this hub
	$total = count( $ids );
	if ( 'country' === $loc['type'] && function_exists( 'ukfd_il_pub_count' ) && ! ( function_exists( 'ukfd_active_filters' ) && ukfd_active_filters() ) ) {
		$total = ukfd_il_pub_count( $ids ); // 1.6.69.5: public total = indexable venues
	}

	add_filter( 'body_class', function ( $cl ) {
		$cl[] = 'uf-listing-body';
		$cl[] = 'uf-location-hub';
		return $cl;
	} );
	// 1.5.55: a town page with a single venue is noindex, follow (all four nations; the site stays noindex until launch).
	if ( 'city' === $loc['type'] && $total <= 1 ) {
		add_filter( 'wp_robots', function ( $r ) {
			$r['noindex'] = true;
			if ( empty( $r['nofollow'] ) ) { // while the whole site is noindex, nofollow (Settings > Reading), leave that as it is
				$r['follow'] = true;
			}
			return $r;
		}, 20 );
	}
	// 1.6.69.10: ?all=1 is a full-list view of the same hub, not a second indexable URL.
	if ( ukfd_location_show_all() ) {
		add_filter( 'wp_robots', function ( $r ) {
			$r['noindex'] = true;
			if ( empty( $r['nofollow'] ) ) {
				$r['follow'] = true;
			}
			return $r;
		}, 20 );
		add_filter( 'wpseo_robots', function () {
			return 'noindex, follow';
		}, 99 );
	}
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	if ( class_exists( 'GeoDir_SEO' ) ) {
		remove_action( 'wp_head', array( 'GeoDir_SEO', 'output_description' ) );
	}
	// 1.5.45 (REVIEW-1544 NICE-1): ours below is the only canonical (core's and Location Manager's are dropped).
	add_action( 'wp_head', function () {
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'geodir_location_rel_canonical', 9 );
	}, 0 );
	// LM SEO titles / metas — our copy wins.
	add_filter( 'pre_get_document_title', function () use ( $loc, $total ) {
		return ukfd_location_title( $loc, $total );
	}, 2000 );

	add_action( 'wp_head', function () use ( $loc, $total, $ids ) {
		$il_d = ukfd_location_meta_description( $loc, $total );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( function_exists( 'ukfd_il_pg_desc' ) ? ukfd_il_pg_desc( $il_d, $loc, $total ) : $il_d ) ); // 1.6.69.5 C: page N of M
		$canon = ukfd_location_canonical( $loc );
		// 1.6.42 PAGING: page 2+ (?pg=N) is canonical to itself, with one set of prev/next (Yoast's is off here).
		// 1.6.69.10: ?all=1 keeps the clean hub canonical and has no prev/next.
		// 1.6.69.11: filtered views also keep the clean hub canonical (noindex) and have no prev/next.
		$s42all = ukfd_location_show_all();
		$s42filt = function_exists( 'ukfd_active_filters' ) && ukfd_active_filters();
		$s42pg = ( $s42all || $s42filt ) ? 1 : max( 1, (int) ( $_GET['pg'] ?? 1 ) );
		$s42n  = ( 'country' === $loc['type'] || $s42all || $s42filt ) ? 1 : (int) ceil( $total / 10 );
		if ( $s42pg > $s42n ) {
			$s42pg = 1;
		}
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $s42pg > 1 ? add_query_arg( 'pg', $s42pg, $canon ) : $canon ) );
		if ( $s42pg > 1 ) {
			printf( '<link rel="prev" href="%s">' . "\n", esc_url( $s42pg > 2 ? add_query_arg( 'pg', $s42pg - 1, $canon ) : $canon ) );
		}
		if ( $s42pg < $s42n ) {
			printf( '<link rel="next" href="%s">' . "\n", esc_url( add_query_arg( 'pg', $s42pg + 1, $canon ) ) );
		}

		$crumbs = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Venues', 'item' => function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : home_url( '/places/' ) ) /* 1.6.69.5: /venues/ hub */,
		);
		$pos = 3;
		if ( 'country' === $loc['type'] ) {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['country'] );
		} else {
			// 1.5.55: Home > Venues > country > county / council area > town.
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['country'], 'item' => ukfd_country_url( $loc['country'] ) );
			if ( 'city' === $loc['type'] ) {
				$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['region'], 'item' => ukfd_county_url( $loc['region'], $loc['country'] ) );
				$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['city'] );
			} else {
				$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['region'] );
			}
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $crumbs,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";

		$place = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Place',
			'name'     => $loc['label'],
			'url'      => $canon,
			'address'  => array_filter( array(
				'@type'           => 'PostalAddress',
				'addressRegion'   => '' !== $loc['region'] ? $loc['region'] : null,
				'addressLocality' => '' !== $loc['city'] ? $loc['city'] : null,
				'addressCountry'  => 'GB',
			) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $place, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";

		$faq_ld = ( function_exists( 'ukfd_location_faq_ld' ) && ( ! function_exists( 'ukfd_il_pg_suffix' ) || '' === ukfd_il_pg_suffix( $loc, $total ) ) ) ? ukfd_location_faq_ld( $loc, $ids ) : null; // 1.5.67 AI-SEARCH; 1.6.69.5 C: page 1 only
		if ( $faq_ld ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $faq_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
		if ( 'country' === $loc['type'] ) {
			$items = array();
			foreach ( ukfd_location_counties( $loc ) as $i => $c ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => $c['url'], 'name' => $c['name'] );
			}
			if ( $items ) {
				echo '<script type="application/ld+json">' . wp_json_encode( array(
					'@context'        => 'https://schema.org',
					'@type'           => 'ItemList',
					'name'            => ucfirst( ukfd_area_word( $loc['country'] ) ) . ' in ' . $loc['country'],
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
				), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
			}
			return;
		}
		$per  = ( ukfd_location_show_all() && $total > 10 ) ? max( 10, $total ) : 10;
		$pg   = ukfd_location_show_all() ? 1 : max( 1, (int) ( $_GET['pg'] ?? 1 ) );
		$off  = ( $pg - 1 ) * $per;
		$page = array_slice( $ids, $off, $per );
		$items = array();
		foreach ( $page as $i => $pid ) {
			$items[] = ( 'region' === $loc['type'] && function_exists( 'ukfd_ch_lb' ) )
				? array( '@type' => 'ListItem', 'position' => $off + $i + 1, 'item' => ukfd_ch_lb( $pid ) ) // 1.6.61 COUNTY-HUBS
				: array(
					'@type'    => 'ListItem',
					'position' => $off + $i + 1,
					'url'      => get_permalink( $pid ),
					'name'     => html_entity_decode( get_the_title( $pid ), ENT_QUOTES ),
				);
		}
		if ( $items ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array(
				'@context'        => 'https://schema.org',
				'@type'           => 'ItemList',
				'name'            => 'Fishing venues in ' . $loc['label'],
				'numberOfItems'   => $total,
				'itemListElement' => $items,
			), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
		echo function_exists( 'ukfd_nb_ld' ) ? ukfd_nb_ld( $loc, $ids ) : ''; // 1.6.25 NEARBY // phpcs:ignore
	}, 3 );

	add_action( 'wp_enqueue_scripts', function () {
		ukfd_enqueue_js( 'ukfd-listings', 'assets/js/listings.js', array( 'ukfd' ) );
	}, 30 );
} );

function ukfd_render_location() {
	if ( ! ukfd_is_location_hub() ) {
		return '';
	}
	$loc = ukfd_location_ctx();
	if ( ! $loc ) {
		return '<div class="uf uf-wrap"><p>Location not found.</p></div>';
	}
	if ( 'country' === $loc['type'] && ! ( function_exists( 'ukfd_active_filters' ) && ukfd_active_filters() ) ) {
		return ukfd_render_location_country( $loc );
	}
	global $wpdb;
	$ids   = ukfd_location_venue_ids( $loc, true ); // 1.6.69.11
	$total = count( $ids );
	$all   = ukfd_location_show_all();
	$per   = ( $all && $total > 10 ) ? max( 10, $total ) : 10;
	$pg    = $all ? 1 : max( 1, (int) ( $_GET['pg'] ?? 1 ) );
	$pages = max( 1, (int) ceil( max( 1, $total ) / $per ) );
	if ( $pg > $pages ) {
		$pg = $pages;
	}
	$off      = ( $pg - 1 ) * $per;
	$page_ids = array_slice( $ids, $off, $per );

	$rows = array();
	if ( $page_ids ) {
		$res = $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content, p.post_modified FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', $page_ids ) . ')', ARRAY_A );
		foreach ( $res as $r ) {
			$rows[ (int) $r['post_id'] ] = $r;
		}
	}
	$card_ctx = array( 'f' => array(), 'loc' => false, 'lat' => null, 'lon' => null, 'dist' => 0 );
	$pos      = array_flip( $ids );
	$cards    = '';
	$pnum     = array();
	foreach ( $page_ids as $i => $id ) {
		if ( ! isset( $rows[ $id ] ) ) {
			continue;
		}
		$num         = isset( $pos[ $id ] ) ? $pos[ $id ] + 1 : $off + $i + 1;
		$pnum[ $id ] = $num;
		$cards      .= ukfd_result_card( $rows[ $id ], $num, $card_ctx );
	}

	$cats = ukfd_location_category_counts( $loc, $ids );

	// Breadcrumbs.
	$bc = array(
		'<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>',
		'<a href="' . esc_url( function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : home_url( '/places/' ) ) . '">Venues</a>', // 1.6.69.5
	);
	if ( 'country' === $loc['type'] ) {
		$bc[] = '<span aria-current="page">' . esc_html( $loc['country'] ) . '</span>';
	} else {
		$bc[] = '<a href="' . esc_url( ukfd_country_url( $loc['country'] ) ) . '">' . esc_html( $loc['country'] ) . '</a>'; // 1.5.55
		if ( 'city' === $loc['type'] ) {
			$bc[] = '<a href="' . esc_url( ukfd_county_url( $loc['region'], $loc['country'] ) ) . '">' . esc_html( $loc['region'] ) . '</a>';
			$bc[] = '<span aria-current="page">' . esc_html( $loc['city'] ) . '</span>';
		} else {
			$bc[] = '<span aria-current="page">' . esc_html( $loc['region'] ) . '</span>';
		}
	}

	$h1 = 'Fishing in ' . $loc['label'];
	$uf = function_exists( 'ukfd_active_filters' ) ? ukfd_active_filters() : array();
	if ( ! empty( $uf['night'] ) ) {
		$h1 = 'Night fishing in ' . $loc['label'];
	} elseif ( ! empty( $uf['ticket'] ) && 'day' === $uf['ticket'] ) {
		$h1 = 'Day-ticket fishing in ' . $loc['label'];
	} elseif ( ! empty( $uf['camp'] ) ) {
		$h1 = 'Camping and fishing in ' . $loc['label'];
	} elseif ( 'region' === $loc['type'] && function_exists( 'ukfd_ch_h1' ) ) {
		$h1 = ukfd_ch_h1( $loc, $ids ); // 1.6.61 COUNTY-HUBS (Dan's Location Manager Meta Title still wins)
	}
	$nbm = ( 'city' === $loc['type'] && function_exists( 'ukfd_nb_count' ) ) ? ukfd_nb_count( $loc, $ids ) : null; // 1.6.27 TOWN-INTRO
	$cn_ = ( 'country' !== $loc['type'] && 'England' !== $loc['country'] ) ? ', ' . esc_html( $loc['country'] ) : '';
	if ( 'city' === $loc['type'] ) {
		// "We list 2 fishing venues in Warrington, Cheshire, and 48 more within 10 miles." (the "more" links to the Near section)
		$more_ = '';
		if ( $nbm ) {
			$href_ = ( $pg > 1 ? remove_query_arg( 'pg', ukfd_location_canonical( $loc ) ) : '' ) . '#uf-nb-h';
			$more_ = sprintf( ', and <a href="%s"><b>%s more within %d miles</b></a>', esc_url( $href_ ), esc_html( number_format_i18n( $nbm ) ), UKFD_NB_MILES );
		}
		$kind  = ! empty( $uf['night'] ) ? ( 1 === (int) $total ? ' night-fishing venue' : ' night-fishing venues' ) : ( 1 === (int) $total ? ' fishing venue' : ' fishing venues' );
		$intro = sprintf(
			'We list <b>%s</b> in %s, %s%s%s.%s',
			esc_html( number_format_i18n( $total ) . $kind ),
			esc_html( $loc['city'] ),
			esc_html( $loc['region'] ),
			$cn_,
			$more_,
			$total > 5 ? ' Day ticket prices, night fishing and contact details where each venue publishes them.' : ''
		);
	} else {
		$kind  = ! empty( $uf['night'] ) ? ( 1 === (int) $total ? '1 night-fishing venue' : number_format_i18n( $total ) . ' night-fishing venues' ) : ukfd_venues( $total );
		$intro = sprintf(
			'We list <b>%s</b> in %s%s. Day ticket prices, night fishing and contact details where each venue publishes them.',
			esc_html( $kind ),
			esc_html( $loc['label'] ),
			$cn_
		);
	}
	$lm_ = ukfd_location_lm_seo( $loc ); // 1.6.54: Dan's Location Description follows our generated sentence
	if ( '' !== $lm_['text'] ) {
		$intro .= '<br>' . nl2br( $lm_['text'], false );
	}
	$intro .= ukfd_location_licence_note( $loc ); // 1.5.55: licence / permit line for Wales, Scotland and Northern Ireland
	if ( ! $uf ) {
		$intro .= ukfd_location_facts_line( $loc, $ids ); // 1.6.15 SEO: data-only facts on the larger county / town pages
	}
	$il_sfx = function_exists( 'ukfd_il_pg_suffix' ) ? ukfd_il_pg_suffix( $loc, $total ) : '';
	if ( '' !== $il_sfx ) { // 1.6.69.5 C: page 2+ carries one line, not page 1's intro and FAQ
		$intro = esc_html( sprintf( 'Page %d of %d of venues in %s.', $pg, $pages, $loc['label'] ) ) . ' <a href="' . esc_url( ukfd_location_canonical( $loc ) ) . '">' . esc_html( 'Back to page 1 and the full A–Z list' ) . '</a>';
		$h1   .= $il_sfx;
	}

	$map_caption = ( 'city' === $loc['type'] )
		? sprintf( 'Map of fishing venues in %s and nearby', $loc['city'] )
		: sprintf( 'Map of fishing venues in %s', $loc['label'] );

	$from = $total ? $off + 1 : 0;
	$to   = min( $total, $off + $per );
	$h2   = $total <= $per
		? sprintf( 'Venues in %s (%s)', $loc['label'], number_format_i18n( $total ) )
		: sprintf( 'Venues in %s (%s–%s of %s)', $loc['label'], number_format_i18n( $from ), number_format_i18n( $to ), number_format_i18n( $total ) );

	$base_url = ukfd_location_canonical( $loc );

	$pag = '';
	if ( $pages > 1 ) {
		$links = array();
		for ( $p = 1; $p <= $pages; $p++ ) {
			$url = $p > 1 ? add_query_arg( array_merge( function_exists( 'ukfd_location_filter_query_args' ) ? ukfd_location_filter_query_args() : array(), array( 'pg' => $p ) ), $base_url ) : ( function_exists( 'ukfd_location_filter_query_args' ) && ukfd_location_filter_query_args() ? add_query_arg( ukfd_location_filter_query_args(), $base_url ) : $base_url );
			if ( $p === $pg ) {
				$links[] = '<span aria-current="page">' . $p . '</span>';
			} else {
				$links[] = '<a href="' . esc_url( $url ) . '">' . $p . '</a>';
			}
		}
		$pag = '<nav class="uf-pag" aria-label="Pages"><p>Showing ' . $from . '–' . $to . ' of ' . number_format_i18n( $total ) . '</p><ul><li>' . implode( '</li><li>', $links ) . '</li></ul></nav>';
	} elseif ( $total ) {
		$pag = '<nav class="uf-pag" aria-label="Pages"><p>Showing ' . $from . '–' . $to . ' of ' . number_format_i18n( $total ) . '</p></nav>';
	}

	// 1.6.69.10: "View all N" goes to ?all=1 on this /location/ page (every venue, not only the first 10).
	// 1.6.69.11: filter shortcuts stay on /location/; View all keeps the active filters.
	$qkeep = function_exists( 'ukfd_location_filter_query_args' ) ? ukfd_location_filter_query_args() : array();
	$base_q = $qkeep ? add_query_arg( $qkeep, $base_url ) : $base_url;
	if ( $total > 10 && ! $all ) {
		$view_href = add_query_arg( array_merge( $qkeep, array( 'all' => '1' ) ), $base_url ) . '#uf-loc-list';
		$view_lab  = 'View all ' . ( ! empty( $uf['night'] ) ? ( 1 === (int) $total ? '1 night-fishing venue' : number_format_i18n( $total ) . ' night-fishing venues' ) : ukfd_venues( $total ) );
	} elseif ( $total > 10 && $all ) {
		$view_href = $base_q . '#uf-loc-list';
		$view_lab  = 'View 10 per page';
	} else {
		$view_href = $base_q . '#uf-loc-list';
		$view_lab  = 1 === (int) $total ? 'View the 1 venue' : 'View all ' . ukfd_venues( $total );
	}
	$view_all = sprintf(
		'<p class="uf-loc-all"><a class="uf-btn green" href="%s">%s</a> %s</p>',
		esc_url( $view_href ),
		esc_html( $view_lab ),
		ukfd_location_filter_links( $loc )
	);

	$cat_html = '';
	if ( $cats ) {
		$tiles = '';
		foreach ( $cats as $c ) {
			$name = html_entity_decode( $c['term']->name, ENT_QUOTES );
			$tiles .= sprintf(
				'<a class="uf-loctype" href="%s"><span class="uf-loctype-n">%s</span><span class="uf-loctype-m">in %s</span><span class="uf-loctype-c">%s</span></a>',
				esc_url( $c['url'] ),
				esc_html( $name ),
				esc_html( $loc['label'] ),
				esc_html( ukfd_venues( $c['count'] ) ) // 1.5.45: "7 venues", as on the England hub
			);
		}
		$cat_html = '<section class="uf-loc-types" aria-labelledby="uf-loc-types-h"><h2 id="uf-loc-types-h">Browse by type in ' . esc_html( $loc['label'] ) . '</h2><div class="uf-loctypes">' . $tiles . '</div></section>';
	}

	$pq = array();
	if ( 'city' === $loc['type'] ) {
		$pq['town']   = $loc['city'];
		$pq['county'] = $loc['region'];
	} else {
		$pq['county'] = $loc['region'];
	}
	$mapdata = array(
		'ids'    => $ids,
		'page'   => (object) $pnum,
		'center' => null,
		'radius' => null,
		'q'      => http_build_query( $pq, '', '&', PHP_QUERY_RFC3986 ),
	);
	if ( 'city' === $loc['type'] && function_exists( 'ukfd_nb_map_points' ) ) { // 1.6.26: "Near {Town}" venues on the map (lighter pins)
		$nbp = ukfd_nb_map_points( $loc, $ids );
		if ( $nbp ) {
			$mapdata['near'] = $nbp;
		}
	}

	ob_start();
	?>
<div class="uf uf-list-page uf-loc-page">
	<div class="uf-wrap">
		<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( 'pin' ); ?></span><h1><?php echo esc_html( $h1 ); ?></h1></div>
		<p class="uf-intro"><?php echo $intro; // phpcs:ignore ?></p>
		<p class="uf-count" id="uf-loc-count"><b><?php echo esc_html( ukfd_venues( $total ) ); ?></b> in <?php echo esc_html( $loc['label'] ); ?><?php echo $nbm ? esc_html( ', plus ' . number_format_i18n( $nbm ) . ' more within ' . UKFD_NB_MILES . ' miles' ) : ''; // 1.6.27 ?></p>

		<?php echo ( 1 === $pg && ! $uf && function_exists( 'ukfd_ch_cheapest_html' ) ) ? ukfd_ch_cheapest_html( $loc, $ids ) : ''; // 1.6.61 COUNTY-HUBS; hidden on filtered views // phpcs:ignore ?>
		<p class="uf-skipmap"><a href="#uf-loc-list">Skip map · venues list</a></p>
		<aside class="uf-loc-mapwrap" aria-label="<?php echo esc_attr( $map_caption ); ?>">
			<p class="uf-loc-mapcap"><?php echo esc_html( $map_caption ); ?></p>
			<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
			<div class="uf-key" id="uf-key" hidden><span><i class="k1"></i>Results on this page (numbered)</span><span><i class="k2"></i>Other results (all pages)</span><span><i class="k1 kk"></i>Numbered results close together – select to spread out</span><span><i class="k3"></i>Group of other results – select to zoom in</span><?php if ( ! empty( $mapdata['near'] ) ) : ?><span><i class="k1 knb"></i><?php echo esc_html( 'Near ' . $loc['city'] . ' (listed below)' ); ?></span><?php endif; ?></div>
			<div class="uf-lmap uf-loc-map" data-uf-lmap>
				<p class="uf-map-ph"><?php echo esc_html( $map_caption ); ?> loads here.</p>
			</div>
		</aside>

		<div id="uf-loc-list" class="uf-loc-list" tabindex="-1">
			<h2 id="uf-loc-h2"><?php echo esc_html( $h2 ); ?></h2>
			<?php if ( $cards ) : ?>
			<ol class="uf-list" aria-labelledby="uf-loc-h2"><?php echo $cards; // phpcs:ignore ?></ol>
			<?php else : ?>
			<p><?php echo ! empty( $uf['night'] ) ? 'No night-fishing venues listed in this location.' : 'No venues listed in this location yet.'; ?></p>
			<?php endif; ?>
			<?php echo $pag; // phpcs:ignore ?>
			<?php echo $view_all; // phpcs:ignore ?>
		</div>
		<?php echo ( ! $uf && function_exists( 'ukfd_nb_html' ) ) ? ukfd_nb_html( $loc, $ids ) : ''; // 1.6.25 NEARBY: "Near {Town}" (page 1); hidden on filtered views // phpcs:ignore ?>

		<?php echo ( ! $uf && function_exists( 'ukfd_il_county_blocks' ) ) ? ukfd_il_county_blocks( $loc, $ids ) : ''; // 1.6.69.5 B/E/2: A-Z list, guides, towns, nearby counties (page 1) // phpcs:ignore ?>
		<?php echo $uf ? '' : $cat_html; // phpcs:ignore ?>
		<?php echo ( ! $uf && function_exists( 'ukfd_location_faq_html' ) && '' === $il_sfx ) ? ukfd_location_faq_html( $loc, $ids ) : ''; // 1.5.67 AI-SEARCH: factual FAQ (same array as the FAQPage JSON-LD); 1.6.69.5 C: page 1 only // phpcs:ignore ?>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

/**
 * Country hub (/location/england/): county list with counts, all-venue map, category tiles.
 */
function ukfd_render_location_country( $loc ) {
	$ids      = ukfd_location_venue_ids( $loc, false );
	$total    = function_exists( 'ukfd_il_pub_count' ) ? ukfd_il_pub_count( $ids ) : count( $ids ); // 1.6.69.5
	$counties = ukfd_location_counties( $loc );
	$cats     = ukfd_location_category_counts( $loc, $ids );

	$bc = array(
		'<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>',
		'<a href="' . esc_url( function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : home_url( '/places/' ) ) . '">Venues</a>', // 1.6.69.5
		'<span aria-current="page">' . esc_html( $loc['country'] ) . '</span>',
	);
	$aw = ukfd_area_word( $loc['country'], true, count( $counties ) );
	$map_caption = sprintf( 'Map of fishing venues in %s', $loc['country'] );

	$list = '';
	foreach ( $counties as $c ) {
		// 1.5.45 (REVIEW-1544 SHOULD-7): the whole row is the link (44px+ tap target).
		$list .= sprintf(
			'<li><a href="%s"><span class="uf-cty-name">%s</span> <span class="uf-cty-n">%s</span></a></li>',
			esc_url( $c['url'] ),
			esc_html( $c['name'] ),
			esc_html( ukfd_venues( $c['count'] ) )
		);
	}

	$cat_html = '';
	if ( $cats ) {
		$tiles = '';
		foreach ( $cats as $c ) {
			$tiles .= sprintf(
				'<a class="uf-loctype" href="%s"><span class="uf-loctype-n">%s</span><span class="uf-loctype-m">in %s</span><span class="uf-loctype-c">%s</span></a>',
				esc_url( $c['url'] ),
				esc_html( html_entity_decode( $c['term']->name, ENT_QUOTES ) ),
				esc_html( $loc['country'] ),
				esc_html( ukfd_venues( $c['count'] ) ) // 1.5.45 (REVIEW-1544 NICE-3): "868 venues"
			);
		}
		$cat_html = '<section class="uf-loc-types" aria-labelledby="uf-loc-types-h"><h2 id="uf-loc-types-h">Browse by type in ' . esc_html( $loc['country'] ) . '</h2><div class="uf-loctypes">' . $tiles . '</div></section>';
	}

	$mapdata = array(
		'ids'    => $ids,
		'page'   => (object) array(),
		'center' => null,
		'radius' => null,
		'q'      => '',
	);

	ob_start();
	?>
<div class="uf uf-list-page uf-loc-page uf-loc-country">
	<div class="uf-wrap">
		<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( 'pin' ); ?></span><h1><?php echo esc_html( 'Fishing in ' . $loc['country'] ); ?></h1></div>
		<p class="uf-intro"><?php printf( 'We list <b>%s</b> across %s, UK, in %s %s. Choose %s to see its venues, with day ticket prices, night fishing and contact details where each venue publishes them.%s', esc_html( ukfd_venues( $total ) ), esc_html( $loc['country'] ), esc_html( number_format_i18n( count( $counties ) ) ), esc_html( $aw ), 'Scotland' === $loc['country'] ? 'a council area' : 'a county', ukfd_location_licence_note( $loc ) ); // phpcs:ignore ?></p>
		<?php echo ukfd_country_switcher( $loc['country'] ); // 1.5.55: replaces "Wales, Scotland and Northern Ireland are coming soon" // phpcs:ignore ?>
		<p class="uf-count" id="uf-loc-count"><b><?php echo esc_html( ukfd_venues( $total ) ); ?></b> in <?php echo esc_html( $loc['country'] ); ?></p>

		<p class="uf-skipmap"><a href="#uf-loc-list">Skip map · <?php echo esc_html( 'Scotland' === $loc['country'] ? 'council area' : 'county' ); ?> list</a></p>
		<aside class="uf-loc-mapwrap" aria-label="<?php echo esc_attr( $map_caption ); ?>">
			<p class="uf-loc-mapcap"><?php echo esc_html( $map_caption ); ?></p>
			<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
			<div class="uf-key" id="uf-key" hidden><span><i class="k2"></i>Venue</span><span><i class="k3"></i>Group of venues – select to zoom in</span></div>
			<div class="uf-lmap uf-loc-map" data-uf-lmap>
				<p class="uf-map-ph"><?php echo esc_html( $map_caption ); ?> loads here.</p>
			</div>
		</aside>

		<div id="uf-loc-list" class="uf-loc-list" tabindex="-1">
			<h2 id="uf-loc-h2"><?php echo esc_html( sprintf( '%s in %s (%s)', ucfirst( $aw ), $loc['country'], number_format_i18n( count( $counties ) ) ) ); ?></h2>
			<ul class="uf-cty-list" aria-labelledby="uf-loc-h2"><?php echo $list; // phpcs:ignore ?></ul>
			<?php // 1.5.55: /places/{country}/ (England is no longer every venue). ?>
			<p class="uf-loc-all"><?php echo ukfd_location_filter_links( $loc, true ); // 1.6.69.11: filter links stay on this /location/ page // phpcs:ignore ?></p>
		</div>

		<?php echo $cat_html; // phpcs:ignore ?>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

/* ---------- Location hygiene: only published venues make Location Manager towns ---------- */

/**
 * 1.6.69.9 LOC-SAFE: towns are never deleted automatically any more.
 * On 13 Nov 2026 four Welsh town rows (3472, 3517, 3518, 3519) vanished from live although published venues still used
 * them. The old automatic prune (here, on every draft / delete / merge) was the only automatic delete path, so it is now
 * report-only. ukfd_location_prune_candidates() lists towns with no published venue; matching is case- and space-
 * insensitive on country + region + city name, and also by the town slug (sanitize_title of the venue's city, with or
 * without a numeric suffix such as -1 / -2) within the same country and region. The detail table has no location_id
 * column, so names and slugs are the only references. Deleting needs an explicit call
 * ukfd_prune_empty_locations( true ) (WP-CLI: wp ukfd location-prune --apply), removes at most ONE town per run,
 * re-checks it first, and logs every scan and delete to option ukfd_loc_prune_log (last 50 entries).
 */
function ukfd_loc_norm( $s ) {
	return strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $s ) ) );
}
function ukfd_loc_slug_base( $slug ) {
	return preg_replace( '/-\d+$/', '', (string) $slug );
}
function ukfd_location_prune_candidates() {
	global $wpdb;
	if ( ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return array();
	}
	$t = ukfd_table();
	// ROOT CAUSE of the 13 Nov loss: the trout / river 'query' filters (trout-1629.php, river-toggle.php) add
	// "AND p.ID NOT IN (hidden venues)" to any "JOIN wp_posts p ON p.ID = d.post_id" outside wp-admin, so towns whose only
	// venues are hidden (e.g. Llwyn On, Pant-yr-Eos, Newport Reservoirs, Llyn Crud y Gwynt, Llyn Clywedog) looked empty when
	// the old prune ran from wp-cron (auto-draft clean-up deleted gd_place auto-draft 1729 at ~12:34). Run with no 'query' filters.
	global $wp_filter;
	$saved = $wp_filter['query'] ?? null;
	unset( $wp_filter['query'] );
	$pub = $wpdb->get_results( "SELECT DISTINCT d.country, d.region, d.city FROM {$t} d WHERE d.post_id IN ( SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish' )" );
	$locs = $wpdb->get_results( 'SELECT * FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE is_default <> 1' );
	if ( null !== $saved ) {
		$wp_filter['query'] = $saved;
	}
	if ( ! is_array( $pub ) || ! $pub || ! is_array( $locs ) ) {
		return array(); // query failed or no venues at all: never treat that as "every town is empty"
	}
	$used = array();
	foreach ( $pub as $v ) {
		$cr = ukfd_loc_norm( $v->country ) . '|' . ukfd_loc_norm( $v->region );
		$used[ $cr . '|n|' . ukfd_loc_norm( $v->city ) ] = true;
		$used[ $cr . '|s|' . sanitize_title( $v->city ) ]  = true;
	}
	$out = array();
	foreach ( $locs as $l ) {
		$cr = ukfd_loc_norm( $l->country ) . '|' . ukfd_loc_norm( $l->region );
		if ( isset( $used[ $cr . '|n|' . ukfd_loc_norm( $l->city ) ] ) || isset( $used[ $cr . '|s|' . sanitize_title( $l->city ) ] )
			|| isset( $used[ $cr . '|s|' . (string) $l->city_slug ] ) || isset( $used[ $cr . '|s|' . ukfd_loc_slug_base( $l->city_slug ) ] ) ) {
			continue;
		}
		$out[] = $l;
	}
	return $out;
}
function ukfd_loc_prune_log( $entry ) {
	$log   = (array) get_option( 'ukfd_loc_prune_log', array() );
	$log[] = array_merge( array( 'gmt' => gmdate( 'c' ) ), $entry );
	update_option( 'ukfd_loc_prune_log', array_slice( $log, -50 ), false );
}
/**
 * @param bool $apply false (default, automatic callers): scan and log only. true: delete at most one town.
 * @return int Number of locations removed (0 or 1).
 */
function ukfd_prune_empty_locations( $apply = false ) {
	global $wpdb;
	$c = ukfd_location_prune_candidates();
	if ( ! $apply || ! $c ) {
		if ( $c ) {
			ukfd_loc_prune_log( array( 'mode' => 'scan', 'candidates' => array_map( function ( $l ) { return (int) $l->location_id; }, array_slice( $c, 0, 20 ) ), 'count' => count( $c ) ) );
		}
		return 0;
	}
	$loc = $c[0];
	$ids = array_map( function ( $l ) { return (int) $l->location_id; }, ukfd_location_prune_candidates() ); // re-check just before deleting
	if ( ! in_array( (int) $loc->location_id, $ids, true ) ) {
		return 0;
	}
	if ( ! $wpdb->delete( GEODIR_LOCATIONS_TABLE, array( 'location_id' => (int) $loc->location_id ), array( '%d' ) ) ) {
		return 0;
	}
	if ( defined( 'GEODIR_LOCATION_SEO_TABLE' ) && ! empty( $loc->city_slug ) ) {
		$wpdb->delete( GEODIR_LOCATION_SEO_TABLE, array( 'country_slug' => $loc->country_slug, 'region_slug' => $loc->region_slug, 'city_slug' => $loc->city_slug ) );
	}
	ukfd_loc_prune_log( array( 'mode' => 'delete', 'row' => (array) $loc ) );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'gd_post_save_location' );
	}
	return 1;
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ukfd location-prune', function ( $args, $assoc ) {
		$c = ukfd_location_prune_candidates();
		foreach ( $c as $l ) {
			WP_CLI::log( sprintf( '%d %s / %s / %s (%s)', $l->location_id, $l->country, $l->region, $l->city, $l->city_slug ) );
		}
		WP_CLI::log( count( $c ) . ' candidate(s)' );
		if ( ! empty( $assoc['apply'] ) ) {
			WP_CLI::success( ukfd_prune_empty_locations( true ) . ' removed (max 1 per run)' );
		}
	} );
}

/** LM "merge post locations": only published venues may add towns. */
add_filter( 'geodir_location_skip_merge_post_locations', function ( $skip, $post_type ) {
	if ( $skip || 'gd_place' !== $post_type || ! function_exists( 'geodir_location_insert_city' ) ) {
		return $skip;
	}
	global $wpdb;
	$t    = ukfd_table();
	$rows = $wpdb->get_results(
		"SELECT d.post_id, d.country, d.region, d.city, d.latitude, d.longitude FROM {$t} d
		 JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_type = 'gd_place' AND p.post_status = 'publish'
		 LEFT JOIN " . GEODIR_LOCATIONS_TABLE . " l ON l.country = d.country AND l.region = d.region AND l.city = d.city
		 WHERE l.location_id IS NULL AND d.city <> '' AND d.region <> '' AND d.country <> ''
		 GROUP BY d.country, d.region, d.city"
	);
	foreach ( (array) $rows as $row ) {
		geodir_location_insert_city( (array) $row );
	}
	ukfd_prune_empty_locations();
	return true;
}, 10, 2 );

/* Saving a draft, a revision, or unpublishing/deleting a venue can leave an empty town: scan (log only, 1.6.69.9) at the end of the request. */
function ukfd_flag_location_prune() {
	$GLOBALS['ukfd_prune_locations'] = true;
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( $post && in_array( $post->post_type, array( 'gd_place', 'revision' ), true ) && ( 'publish' !== $new || 'publish' !== $old ) ) {
		ukfd_flag_location_prune();
	}
}, 10, 3 );
add_filter( 'geodir_save_post_data', function ( $postarr, $gd_post = array(), $post = null ) {
	if ( $post && ( 'revision' === $post->post_type || 'publish' !== $post->post_status ) ) {
		ukfd_flag_location_prune();
	}
	return $postarr;
}, 20, 3 );
add_action( 'deleted_post', function ( $post_id, $post = null ) {
	if ( $post && 'gd_place' === $post->post_type ) {
		ukfd_flag_location_prune();
	}
}, 10, 2 );
add_action( 'shutdown', function () {
	if ( ! empty( $GLOBALS['ukfd_prune_locations'] ) ) {
		ukfd_prune_empty_locations();
	}
}, 5 );

/**
 * 1.5.55: the four UK nations with venue counts, the current one marked (country hubs and the home page).
 * Only nations with at least one published venue are linked.
 * 1.5.59: always from live ukfd_country_counts() (same source as home uf-nations) — not the 12h home_data cache.
 */
function ukfd_country_switcher( $current = '', $label = 'UK nations' ) {
	$li = '';
	foreach ( ukfd_country_counts() as $name => $n ) {
		if ( $name === $current ) {
			$li .= '<li><span aria-current="page"><b>' . esc_html( $name ) . '</b> <span class="uf-cty-n">' . esc_html( ukfd_venues( $n ) ) . '</span></span></li>';
		} else {
			$li .= '<li><a href="' . esc_url( ukfd_country_url( $name ) ) . '"><b>' . esc_html( $name ) . '</b> <span class="uf-cty-n">' . esc_html( ukfd_venues( $n ) ) . '</span></a></li>';
		}
	}
	return '<nav class="uf-nations" aria-label="' . esc_attr( $label ) . '"><p class="uf-nations-h">' . esc_html( $label ) . '</p><ul>' . $li . '</ul></nav>';
}

/** 1.5.55: licence / permit sentence for location pages outside England ('' in England: the venue pages say it). */
function ukfd_location_licence_note( $loc ) {
	switch ( $loc['country'] ?? '' ) {
		case 'Wales':
			return ' In Wales you also need a rod licence (age 13+): the same licence as England, sold on GOV.UK.';
		case 'Scotland':
			return ' No rod licence is needed in Scotland, but you must have the fishery’s permit.';
		case 'Northern Ireland':
			return ' In Northern Ireland you need an NI rod licence (DAERA, or the Loughs Agency in the Foyle and Carlingford areas) as well as a permit or day ticket.';
	}
	return '';
}

/*
 * /location/ (no country) → the England hub; an unknown country → England; a removed or unknown town → its county hub.
 * 1.5.55: Wales, Scotland and Northern Ireland have their own hubs (they were redirected to England before).
 * Runs before Location Manager's own fallback redirect to /location/.
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || ! defined( 'GEODIR_LOCATIONS_TABLE' ) ) {
		return;
	}
	$path  = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$parts = explode( '/', $path );
	if ( 'location' !== ( $parts[0] ?? '' ) ) {
		return;
	}
	global $wpdb;
	$england = home_url( user_trailingslashit( 'location/england' ) );
	if ( 1 === count( $parts ) ) {
		wp_safe_redirect( $england, 301, 'UKFD' );
		exit;
	}
	if ( in_array( $parts[1], array( 'near', 'me', 'page' ), true ) ) {
		return;
	}
	$country = sanitize_title( $parts[1] );
	$known   = array_map( 'strval', (array) $wpdb->get_col( 'SELECT DISTINCT country_slug FROM ' . GEODIR_LOCATIONS_TABLE ) );
	if ( ! in_array( $country, $known, true ) ) {
		// 1.5.59: /location/uk/ (and bare UK aliases) → home country browse, not England.
		if ( in_array( $country, array( 'uk', 'united-kingdom', 'great-britain', 'gb' ), true ) ) {
			wp_safe_redirect( home_url( '/' ), 301, 'UKFD' );
			exit;
		}
		$calias = array( 'ni' => 'northern-ireland', 'n-ireland' => 'northern-ireland', 'cymru' => 'wales', 'alba' => 'scotland' );
		$to     = isset( $calias[ $country ] ) && in_array( $calias[ $country ], $known, true ) ? home_url( user_trailingslashit( 'location/' . $calias[ $country ] ) ) : $england;
		wp_safe_redirect( $to, 301, 'UKFD' );
		exit;
	}
	if ( count( $parts ) < 3 || '' === $parts[2] || 'page' === $parts[2] ) {
		return;
	}
	$region = sanitize_title( $parts[2] );
	$has_region = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT location_id FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE country_slug = %s AND region_slug = %s LIMIT 1', $country, $region ) );
	if ( ! $has_region ) {
		// 1.5.45 (REVIEW-1544 NICE-4): known aliases → the right county (one 301); anything else is a real 404.
		$aliases = array(
			'england'          => array(
				'county-durham'   => 'durham',
				'co-durham'       => 'durham',
				'london'          => 'greater-london',
				'manchester'      => 'greater-manchester',
				'east-yorkshire'  => 'east-riding-of-yorkshire',
				'east-riding'     => 'east-riding-of-yorkshire',
				'city-of-bristol' => 'bristol',
			),
			'wales'            => array( 'anglesey' => 'isle-of-anglesey', 'ynys-mon' => 'isle-of-anglesey', 'merthyr' => 'merthyr-tydfil', 'caerffili' => 'caerphilly', 'sir-gar' => 'carmarthenshire' ),
			'scotland'         => array( 'highlands' => 'highland', 'kingdom-of-fife' => 'fife' ),
			'northern-ireland' => array(
				'antrim' => 'county-antrim', 'co-antrim' => 'county-antrim', 'armagh' => 'county-armagh', 'co-armagh' => 'county-armagh',
				'down' => 'county-down', 'co-down' => 'county-down', 'fermanagh' => 'county-fermanagh', 'co-fermanagh' => 'county-fermanagh',
				'tyrone' => 'county-tyrone', 'co-tyrone' => 'county-tyrone', 'londonderry' => 'county-londonderry', 'co-londonderry' => 'county-londonderry',
				'derry' => 'county-londonderry', 'co-derry' => 'county-londonderry', 'county-derry' => 'county-londonderry',
				// 1.6.28: the area's name is "County Derry / Londonderry", so its guessable slugs go to the real one.
				'county-derry-londonderry' => 'county-londonderry', 'derry-londonderry' => 'county-londonderry', 'co-derry-londonderry' => 'county-londonderry',
				'county-londonderry-derry' => 'county-londonderry', 'county-derry-and-londonderry' => 'county-londonderry', 'derry-and-londonderry' => 'county-londonderry',
			),
		);
		$alias = $aliases[ $country ] ?? array();
		if ( isset( $alias[ $region ] ) ) {
			$tail = ( count( $parts ) >= 4 && '' !== $parts[3] && 'page' !== $parts[3] ) ? '/' . sanitize_title( $parts[3] ) : '';
			$tgt  = 'location/' . $country . '/' . $alias[ $region ];
			if ( $tail ) {
				$fix  = ukfd_loc_city_slug( $country, $alias[ $region ], ltrim( $tail, '/' ) ); // 1.6.28
				$tail = '' !== $fix ? '/' . $fix : '';
			}
			wp_safe_redirect( home_url( user_trailingslashit( $tgt . $tail ) ), 301, 'UKFD' );
			exit;
		}
		// 1.6.28: GeoDirectory gives a second area of the same name a numbered slug (Newport, Wales = newport-1), so
		// /location/wales/newport/... is not 404: one numbered match in that country -> 301 there (town kept if found).
		$num = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT region_slug FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE country_slug = %s AND region_slug REGEXP %s', $country, '^' . preg_quote( $region ) . '-[0-9]+$' ) );
		if ( 1 === count( $num ) ) {
			$tail = ( count( $parts ) >= 4 && '' !== $parts[3] && 'page' !== $parts[3] ) ? ukfd_loc_city_slug( $country, $num[0], sanitize_title( $parts[3] ) ) : '';
			wp_safe_redirect( home_url( user_trailingslashit( 'location/' . $country . '/' . $num[0] . ( '' !== $tail ? '/' . $tail : '' ) ) ), 301, 'UKFD' );
			exit;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_query_template( '404' );
		exit;
	}
	if ( count( $parts ) >= 4 && '' !== $parts[3] && 'page' !== $parts[3] ) {
		$city = sanitize_title( $parts[3] );
		$has_city = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT location_id FROM ' . GEODIR_LOCATIONS_TABLE . ' WHERE country_slug = %s AND region_slug = %s AND city_slug = %s LIMIT 1', $country, $region, $city ) );
		if ( ! $has_city ) {
			$fix = ukfd_loc_city_slug( $country, $region, $city ); // 1.6.28: cardiff -> cardiff-1, derry -> derry-londonderry
			wp_safe_redirect( home_url( user_trailingslashit( 'location/' . $country . '/' . $region . ( '' !== $fix ? '/' . $fix : '' ) ) ), 301, 'UKFD' );
			exit;
		}
	}
}, 0 );

/**
 * 1.6.15 (overnight SEO draft): a short facts line for the larger county pages (16+ venues, about the top 30)
 * and town pages (10+ venues), counted from our own venue fields only. Hidden trout venues are not counted,
 * fully closed venues are not counted as selling day tickets, £0 prices never count (ukfd_min_day() needs > 0).
 * Lodges = accommodation_types "lodges" on site (not "nearby" wording). No adjectives, no claims beyond the counts.
 */
function ukfd_location_facts_line( $loc, $ids ) {
	$min = 'city' === $loc['type'] ? 10 : 16;
	if ( ! in_array( $loc['type'], array( 'region', 'city' ), true ) || count( $ids ) < (int) apply_filters( 'ukfd_location_facts_min', $min, $loc ) ) {
		return '';
	}
	global $wpdb;
	$all  = count( $ids );
	$skip = function_exists( 'ukfd_ix_trout_ids' ) ? array_flip( ukfd_ix_trout_ids() ) : array();
	$ids  = array_values( array_filter( array_map( 'intval', $ids ), function ( $i ) use ( $skip ) { return ! isset( $skip[ $i ] ); } ) );
	if ( ! $ids ) {
		return '';
	}
	$rows = $wpdb->get_results( 'SELECT d.*, p.post_title FROM ' . ukfd_join() . ' WHERE d.post_id IN (' . implode( ',', $ids ) . ')', ARRAY_A );
	$n = count( $rows );
	if ( $n < 10 ) {
		return ''; // mostly trout-only waters: too few to be worth a facts line
	} $day = 0; $night = 0; $lodge = 0; $cheap = null;
	foreach ( $rows as $r ) {
		$ci = ukfd_closure_info( $r );
		$md = ukfd_min_day( $r );
		if ( null !== $md && ! ( $ci && 'full' === $ci['scope'] ) ) {
			$day++;
			$cheap = null === $cheap ? $md : min( $cheap, $md );
		}
		if ( 'Yes' === $r['night_fishing_filter'] ) { // 1.6.61: same field as the night filter, FAQ and title
			$night++;
		}
		if ( in_array( 'lodges', array_map( 'trim', explode( ',', strtolower( (string) $r['accommodation_types'] ) ) ), true ) && ! ukfd_os_is_nearby( (string) $r['accommodation'] ) ) {
			$lodge++;
		}
	}
	$v = function ( $c, $one, $many ) { return number_format_i18n( $c ) . ' ' . ( 1 === $c ? $one : $many ); };
	$bits = array();
	if ( $day ) {
		$bits[] = $v( $day, 'lists a day ticket price', 'list day ticket prices' ) . ( null !== $cheap ? ' from ' . ukfd_gbp( $cheap ) : '' ); // 1.6.61: plainer wording
	}
	if ( $night ) {
		$bits[] = $v( $night, 'allows', 'allow' ) . ' night fishing';
	}
	if ( $lodge ) {
		$bits[] = $v( $lodge, 'has', 'have' ) . ' lodges or cabins on site';
	}
	if ( ! $bits ) {
		return '';
	}
	$last = array_pop( $bits );
	$txt  = ( $n < $all ? 'Not counting trout-only fisheries, of the ' : 'Of the ' ) . number_format_i18n( $n ) . ' venues here, ' . ( $bits ? implode( ', ', $bits ) . ' and ' : '' ) . $last . '.';
	return '</p><p class="uf-locfacts">' . esc_html( $txt ) . ' Figures come from each venue\'s own published information.';
}

/**
 * 1.6.28 TOWN-URLS: the real town slug for a guessed one inside a county: exact; else GeoDirectory's numbered copy
 * (cardiff -> cardiff-1, bethesda -> bethesda-1 in Gwynedd); else one town whose slug contains the word
 * (derry or londonderry -> derry-londonderry). '' when none (the caller sends the visitor to the county page).
 */
function ukfd_loc_city_slug( $country, $region, $city ) {
	global $wpdb;
	$city = sanitize_title( $city );
	if ( '' === $city ) {
		return '';
	}
	$t = GEODIR_LOCATIONS_TABLE;
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT location_id FROM $t WHERE country_slug = %s AND region_slug = %s AND city_slug = %s LIMIT 1", $country, $region, $city ) ) ) {
		return $city;
	}
	foreach ( array( '^' . preg_quote( $city ) . '-[0-9]+$', '(^|-)' . preg_quote( $city ) . '(-|$)' ) as $re ) {
		$m = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT city_slug FROM $t WHERE country_slug = %s AND region_slug = %s AND city_slug REGEXP %s", $country, $region, $re ) );
		if ( 1 === count( $m ) ) {
			return (string) $m[0];
		}
	}
	return '';
}
