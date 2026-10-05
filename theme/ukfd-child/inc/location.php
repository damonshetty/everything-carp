<?php
/**
 * Location Manager hub pages (/location/england/{county}/[{town}/]).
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
	if ( ! $l || empty( $l->region ) ) {
		return null;
	}
	$city   = trim( (string) ( $l->city ?? '' ) );
	$region = trim( (string) $l->region );
	$label  = '' !== $city ? $city : $region;
	$type   = '' !== $city ? 'city' : 'region';
	$places = '' !== $city
		? home_url( user_trailingslashit( 'places/england/' . $l->region_slug . '/' . $l->city_slug ) )
		: home_url( user_trailingslashit( 'places/england/' . $l->region_slug ) );
	$ctx = array(
		'country'      => (string) ( $l->country ?? 'England' ),
		'region'       => $region,
		'city'         => $city,
		'country_slug' => (string) ( $l->country_slug ?? 'england' ),
		'region_slug'  => (string) ( $l->region_slug ?? sanitize_title( $region ) ),
		'city_slug'    => (string) ( $l->city_slug ?? '' ),
		'label'        => $label,
		'places_url'   => $places,
		'type'         => $type,
	);
	return $ctx;
}

/** LM location from global when on listing/category archives (for breadcrumbs / titles). */
function ukfd_lm_place_from_global() {
	global $geodirectory;
	$l = isset( $geodirectory->location ) ? $geodirectory->location : null;
	if ( ! $l || ( empty( $l->region ) && empty( $l->city ) ) ) {
		return null;
	}
	$city   = trim( (string) ( $l->city ?? '' ) );
	$region = trim( (string) ( $l->region ?? '' ) );
	if ( '' === $region && '' === $city ) {
		return null;
	}
	return array(
		'region'      => $region,
		'city'        => $city,
		'region_slug' => (string) ( $l->region_slug ?? sanitize_title( $region ) ),
		'city_slug'   => (string) ( $l->city_slug ?? '' ),
		'label'       => '' !== $city ? $city : $region,
		'type'        => '' !== $city ? 'city' : 'region',
	);
}

/** Published venue IDs for the current location hub (ordered by title). */
function ukfd_location_venue_ids( $loc ) {
	global $wpdb;
	$t = ukfd_table();
	if ( 'city' === $loc['type'] && '' !== $loc['city'] ) {
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
			"SELECT d.post_id FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
			 WHERE d.post_status = 'publish' AND d.region = %s AND d.city = %s
			 ORDER BY p.post_title ASC",
			$loc['region'],
			$loc['city']
		) ) );
	}
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
		"SELECT d.post_id FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id
		 WHERE d.post_status = 'publish' AND d.region = %s
		 ORDER BY p.post_title ASC",
		$loc['region']
	) ) );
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
		$path = 'places/category/' . $term->slug . '/england/' . $loc['region_slug'] . '/';
		if ( 'city' === $loc['type'] && '' !== $loc['city_slug'] ) {
			$path .= $loc['city_slug'] . '/';
		}
		$out[] = array(
			'term'  => $term,
			'count' => $n,
			'url'   => home_url( user_trailingslashit( $path ) ),
		);
	}
	usort( $out, function ( $a, $b ) {
		return $b['count'] <=> $a['count'];
	} );
	return $out;
}

function ukfd_location_title( $loc, $total ) {
	return sprintf( 'Fishing in %s | %s', $loc['label'], ukfd_site_name() );
}

function ukfd_location_meta_description( $loc, $total ) {
	if ( 'city' === $loc['type'] ) {
		return sprintf(
			'%s fishing venues in %s, %s. Day tickets, night fishing and club waters listed with prices where published.',
			number_format_i18n( $total ),
			$loc['city'],
			$loc['region']
		);
	}
	return sprintf(
		'%s fishing venues in %s. Day tickets, night fishing and club waters listed with prices where published.',
		number_format_i18n( $total ),
		$loc['region']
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
	$ids   = ukfd_location_venue_ids( $loc );
	$total = count( $ids );

	add_filter( 'body_class', function ( $cl ) {
		$cl[] = 'uf-listing-body';
		$cl[] = 'uf-location-hub';
		return $cl;
	} );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	if ( class_exists( 'GeoDir_SEO' ) ) {
		remove_action( 'wp_head', array( 'GeoDir_SEO', 'output_description' ) );
	}
	// LM SEO titles / metas — our copy wins.
	add_filter( 'pre_get_document_title', function () use ( $loc, $total ) {
		return ukfd_location_title( $loc, $total );
	}, 2000 );

	add_action( 'wp_head', function () use ( $loc, $total, $ids ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( ukfd_location_meta_description( $loc, $total ) ) );
		$canon = '' !== $loc['city']
			? home_url( user_trailingslashit( 'location/england/' . $loc['region_slug'] . '/' . $loc['city_slug'] ) )
			: home_url( user_trailingslashit( 'location/england/' . $loc['region_slug'] ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canon ) );

		$crumbs = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Venues', 'item' => ukfd_places_url() ),
		);
		$pos = 3;
		if ( 'city' === $loc['type'] ) {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['region'], 'item' => ukfd_county_url( $loc['region'] ) );
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['city'] );
		} else {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $loc['region'] );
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
				'addressRegion'   => $loc['region'],
				'addressLocality' => '' !== $loc['city'] ? $loc['city'] : null,
				'addressCountry'  => 'GB',
			) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $place, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";

		$per  = 10;
		$pg   = max( 1, (int) ( $_GET['pg'] ?? 1 ) );
		$off  = ( $pg - 1 ) * $per;
		$page = array_slice( $ids, $off, $per );
		$items = array();
		foreach ( $page as $i => $pid ) {
			$items[] = array(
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
	}, 3 );

	add_action( 'wp_enqueue_scripts', function () {
		wp_enqueue_script( 'ukfd-listings', UKFD_URI . '/assets/js/listings.js', array( 'ukfd' ), filemtime( UKFD_DIR . '/assets/js/listings.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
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
	global $wpdb;
	$ids   = ukfd_location_venue_ids( $loc );
	$total = count( $ids );
	$per   = 10;
	$pg    = max( 1, (int) ( $_GET['pg'] ?? 1 ) );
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
		'<a href="' . esc_url( ukfd_places_url() ) . '">Venues</a>',
	);
	if ( 'city' === $loc['type'] ) {
		$bc[] = '<a href="' . esc_url( ukfd_county_url( $loc['region'] ) ) . '">' . esc_html( $loc['region'] ) . '</a>';
		$bc[] = '<span aria-current="page">' . esc_html( $loc['city'] ) . '</span>';
	} else {
		$bc[] = '<span aria-current="page">' . esc_html( $loc['region'] ) . '</span>';
	}

	$h1 = 'Fishing in ' . $loc['label'];
	if ( 'city' === $loc['type'] && $total <= 5 ) {
		$intro = sprintf(
			'We list <b>%s</b> near %s%s.',
			esc_html( ukfd_venues( $total ) ),
			esc_html( $loc['city'] ),
			$total ? '' : ''
		);
	} else {
		$intro = sprintf(
			'We list <b>%s</b> in %s. Day ticket prices, night fishing and contact details where each venue publishes them.',
			esc_html( ukfd_venues( $total ) ),
			esc_html( $loc['label'] )
		);
	}

	$map_caption = ( 'city' === $loc['type'] )
		? sprintf( 'Map of fishing venues in %s and nearby', $loc['city'] )
		: sprintf( 'Map of fishing venues in %s', $loc['region'] );

	$from = $total ? $off + 1 : 0;
	$to   = min( $total, $off + $per );
	$h2   = $total <= $per
		? sprintf( 'Venues in %s (%s)', $loc['label'], number_format_i18n( $total ) )
		: sprintf( 'Venues in %s (%s–%s of %s)', $loc['label'], number_format_i18n( $from ), number_format_i18n( $to ), number_format_i18n( $total ) );

	$base_url = '' !== $loc['city']
		? home_url( user_trailingslashit( 'location/england/' . $loc['region_slug'] . '/' . $loc['city_slug'] ) )
		: home_url( user_trailingslashit( 'location/england/' . $loc['region_slug'] ) );

	$pag = '';
	if ( $pages > 1 ) {
		$links = array();
		for ( $p = 1; $p <= $pages; $p++ ) {
			$url = $p > 1 ? add_query_arg( 'pg', $p, $base_url ) : $base_url;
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

	$view_all = sprintf(
		'<p class="uf-loc-all"><a class="uf-btn green" href="%s">View all %s venues%s</a> <a class="uf-loc-filt" href="%s">Browse with filters</a></p>',
		esc_url( $loc['places_url'] ),
		esc_html( number_format_i18n( $total ) ),
		$total === count( $page_ids ) ? '' : '',
		esc_url( $loc['places_url'] )
	);
	if ( $total <= $per ) {
		// Sparse / full page: still offer filters link.
		$view_all = sprintf(
			'<p class="uf-loc-all"><a class="uf-loc-filt" href="%s">Browse with filters on the venues list</a></p>',
			esc_url( $loc['places_url'] )
		);
	}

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
				esc_html( number_format_i18n( $c['count'] ) )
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

	ob_start();
	?>
<div class="uf uf-list-page uf-loc-page">
	<div class="uf-wrap">
		<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( 'pin' ); ?></span><h1><?php echo esc_html( $h1 ); ?></h1></div>
		<p class="uf-intro"><?php echo $intro; // phpcs:ignore ?></p>
		<p class="uf-count" id="uf-loc-count"><b><?php echo esc_html( ukfd_venues( $total ) ); ?></b> in <?php echo esc_html( $loc['label'] ); ?></p>

		<p class="uf-skipmap"><a href="#uf-loc-list">Skip map · venues list</a></p>
		<aside class="uf-loc-mapwrap" aria-label="<?php echo esc_attr( $map_caption ); ?>">
			<p class="uf-loc-mapcap"><?php echo esc_html( $map_caption ); ?></p>
			<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
			<div class="uf-key" id="uf-key" hidden><span><i class="k1"></i>Results on this page (numbered)</span><span><i class="k2"></i>Other results (all pages)</span><span><i class="k1 kk"></i>Numbered results close together – select to spread out</span><span><i class="k3"></i>Group of other results – select to zoom in</span></div>
			<div class="uf-lmap uf-loc-map" data-uf-lmap>
				<p class="uf-map-ph"><?php echo esc_html( $map_caption ); ?> loads here.</p>
			</div>
		</aside>

		<div id="uf-loc-list" class="uf-loc-list" tabindex="-1">
			<h2 id="uf-loc-h2"><?php echo esc_html( $h2 ); ?></h2>
			<?php if ( $cards ) : ?>
			<ol class="uf-list" aria-labelledby="uf-loc-h2"><?php echo $cards; // phpcs:ignore ?></ol>
			<?php else : ?>
			<p>No venues listed in this location yet.</p>
			<?php endif; ?>
			<?php echo $pag; // phpcs:ignore ?>
			<?php echo $view_all; // phpcs:ignore ?>
		</div>

		<?php echo $cat_html; // phpcs:ignore ?>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}
