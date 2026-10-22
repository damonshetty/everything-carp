<?php
/**
 * 1.6.29 TROUT-ONLY (Damon, 22 Oct 2026). Settings > Everything Carp > "Hide trout-only fisheries" (option
 * ukfd_hide_trout_only, default ON). While ticked, trout fisheries (venue_type trout_fishery) whose species do NOT
 * list carp are left out of the public site, the same way RIVER-TOGGLE hides rivers: county/town/places listings and
 * their maps, every count (location intros, FAQ, homepage, search, Near sections), search index and site search,
 * and the Yoast sitemaps. Their own page 302s to /places/ with noindex. Trout fisheries that list carp (e.g. Sutton
 * Bingham Reservoir) stay visible. No data is changed; untick to bring them all back. wp-admin is never filtered.
 * A script can define UKFD_TROUT_NOFILTER to see everything.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_TROUT_OPTION = 'ukfd_hide_trout_only';

function ukfd_trout_hide_on() {
	static $busy = false;
	if ( $busy ) {
		return false;
	}
	$busy = true;
	$on   = '0' !== (string) get_option( UKFD_TROUT_OPTION, '1' );
	$busy = false;
	return $on;
}
/** True when trout-only fisheries must be hidden from this request (public pages only). */
function ukfd_trout_hidden_front() {
	if ( defined( 'UKFD_TROUT_NOFILTER' ) || ! ukfd_trout_hide_on() ) {
		return false;
	}
	return ! is_admin() || wp_doing_ajax();
}
/** SQL: row (alias $a) is a carp venue (any carp type in species_tags or the word carp in species, crucian alone excluded). */
function ukfd_trout_carp_sql( $a ) {
	return "( CONCAT(',', REPLACE(LOWER(COALESCE({$a}.species_tags,'')), ', ', ','), ',') REGEXP ',(carp|mirror carp|common carp|f1 carp|ghost carp|grass carp|koi carp),' OR REPLACE(LOWER(COALESCE({$a}.species,'')), 'crucian carp', '') LIKE '%carp%' )";
}
/** SQL: row (alias $a) is a trout-only fishery. */
function ukfd_trout_only_sql( $a ) {
	// 1.6.32 TROUT-LEAKS: also venues in the "Trout fishery" category whose species do not list carp (51 club /
	// commercial waters, e.g. Llyn Cwm Corsiog, Boomers Reservoir). They were noindex since 1.6.6 but still listed.
	$tt = ukfd_trout_term_tt();
	$in = $tt ? " OR {$a}.post_id IN (SELECT object_id FROM " . $GLOBALS['wpdb']->term_relationships . " WHERE term_taxonomy_id = {$tt})" : '';
	return "( ( {$a}.venue_type = 'trout_fishery'{$in} ) AND NOT " . ukfd_trout_carp_sql( $a ) . ' )';
}
/** term_taxonomy_id of the "trout-fishery" venue category (0 when missing). */
function ukfd_trout_term_tt() {
	static $tt = null;
	if ( null === $tt ) {
		global $wpdb;
		$tt = (int) $wpdb->get_var( "SELECT tt.term_taxonomy_id FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.taxonomy = 'gd_placecategory' AND t.slug = 'trout-fishery' LIMIT 1" );
	}
	return $tt;
}
/** term_id of the "trout-fishery" venue category (0 when missing). */
function ukfd_trout_term_id() {
	static $id = null;
	if ( null === $id ) {
		global $wpdb;
		$id = (int) $wpdb->get_var( "SELECT t.term_id FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = 'gd_placecategory' WHERE t.slug = 'trout-fishery' LIMIT 1" );
	}
	return $id;
}
/** IDs of every trout-only fishery (any status). */
function ukfd_trout_only_ids() {
	static $ids = null, $busy = false;
	if ( null !== $ids ) {
		return $ids;
	}
	if ( $busy ) {
		return array();
	}
	$busy = true;
	global $wpdb;
	$t    = $wpdb->prefix . 'geodir_gd_place_detail';
	$ids  = array_map( 'intval', (array) $wpdb->get_col( "SELECT d.post_id FROM {$t} d WHERE " . ukfd_trout_only_sql( 'd' ) ) );
	$busy = false;
	return $ids;
}
function ukfd_trout_not_in( $col ) {
	if ( ! ukfd_trout_hidden_front() ) {
		return '';
	}
	$ids = ukfd_trout_only_ids();
	return $ids ? " AND {$col} NOT IN (" . implode( ',', $ids ) . ')' : '';
}
/** " AND NOT trout-only" for theme SQL on alias $a while hidden, else ''. */
function ukfd_trout_and_not( $a = 'd' ) {
	return ukfd_trout_hidden_front() ? ' AND NOT ' . ukfd_trout_only_sql( $a ) : '';
}

// Theme SQL: venue queries join the detail table to wp_posts as "p" (same hook point as RIVER-TOGGLE).
function ukfd_trout_query_filter( $q ) {
	if ( false === strpos( $q, 'geodir_gd_place_detail' ) || 0 !== stripos( ltrim( $q ), 'SELECT' ) || ! ukfd_trout_hidden_front() ) {
		return $q;
	}
	global $wpdb;
	$x = ukfd_trout_not_in( 'p.ID' );
	if ( '' === $x ) {
		return $q;
	}
	return preg_replace( '/(JOIN\s+`?' . preg_quote( $wpdb->posts, '/' ) . '`?\s+(?:AS\s+)?p\s+ON\s+p\.ID\s*=\s*[\w`]+\.`?post_id`?)/i', '$1' . $x, $q );
}
add_filter( 'query', 'ukfd_trout_query_filter', 11 );
// WP_Query (GeoDirectory lists, archives, nearby lists, map markers built from queries): not a single page's main query.
function ukfd_trout_posts_where( $w, $q ) {
	if ( ! ukfd_trout_hidden_front() || ( $q->is_main_query() && $q->is_singular() ) ) {
		return $w;
	}
	global $wpdb;
	return $w . ukfd_trout_not_in( "{$wpdb->posts}.ID" );
}
add_filter( 'posts_where', 'ukfd_trout_posts_where', 99, 2 );
// GeoDirectory's pre_get_posts runs remove_all_filters( 'query' / 'posts_where' ) on its own pages (/location/, /places/),
// which also dropped these and RIVER-TOGGLE's filters for everything rendered after the main query. Put them back.
add_action( 'wp', 'ukfd_trout_readd_filters', 0 );
add_action( 'template_redirect', 'ukfd_trout_readd_filters', 0 );
function ukfd_trout_readd_filters() {
	if ( false === has_filter( 'query', 'ukfd_trout_query_filter' ) ) {
		add_filter( 'query', 'ukfd_trout_query_filter', 11 );
	}
	if ( false === has_filter( 'posts_where', 'ukfd_trout_posts_where' ) ) {
		add_filter( 'posts_where', 'ukfd_trout_posts_where', 99, 2 );
	}
	if ( function_exists( 'ukfd_rivers_query_filter' ) && false === has_filter( 'query', 'ukfd_rivers_query_filter' ) ) {
		add_filter( 'query', 'ukfd_rivers_query_filter' );
	}
	if ( function_exists( 'ukfd_rivers_posts_where' ) && false === has_filter( 'posts_where', 'ukfd_rivers_posts_where' ) ) {
		add_filter( 'posts_where', 'ukfd_rivers_posts_where', 99, 2 );
	}
}
add_filter( 'geodir_main_query_posts_where', function ( $where, $query = null, $post_type = '' ) {
	global $wpdb;
	return $where . ukfd_trout_not_in( "{$wpdb->posts}.ID" );
}, 99, 3 );
// GeoDirectory map markers (REST) and GD's own listing widgets.
add_filter( 'geodir_rest_markers_query_where', function ( $where, $request = null ) {
	global $wpdb;
	return $where . ukfd_trout_not_in( "{$wpdb->posts}.ID" );
}, 99, 2 );
add_filter( 'geodir_filter_widget_listings_where', function ( $where, $post_type = '' ) {
	global $wpdb;
	return $where . ukfd_trout_not_in( "{$wpdb->posts}.ID" );
}, 99, 2 );
// A trout-only fishery's own page: 302 to /places/, noindex.
add_action( 'template_redirect', function () {
	if ( ukfd_trout_hidden_front() && is_singular( 'gd_place' ) && in_array( (int) get_queried_object_id(), ukfd_trout_only_ids(), true ) ) {
		header( 'X-Robots-Tag: noindex, follow' );
		wp_safe_redirect( home_url( '/places/' ), 302 );
		exit;
	}
}, 1 );
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return ukfd_trout_hidden_front() ? array_merge( (array) $ids, ukfd_trout_only_ids() ) : $ids;
} );

// Settings > Everything Carp row.
add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_TROUT_OPTION, array(
		'type'              => 'string',
		'default'           => '1',
		'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; },
	) );
} );
add_action( 'ukfd_settings_rows', function () {
	$n = count( array_filter( ukfd_trout_only_ids(), function ( $i ) { return 'publish' === get_post_status( $i ); } ) );
	echo '<tr><th scope="row">Trout fisheries</th><td><input type="hidden" name="' . esc_attr( UKFD_TROUT_OPTION ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( UKFD_TROUT_OPTION ) . '" value="1"' . checked( ukfd_trout_hide_on(), true, false ) . '> Hide trout-only fisheries</label>';
	echo '<p class="description">' . esc_html( sprintf( 'Ticked: the %d trout fisheries that do not list carp are left out of listings, maps, counts, search, nearby lists and the sitemap, and their pages send visitors to /places/. Trout fisheries that list carp stay. Nothing is deleted: untick to bring them back.', $n ) ) . '</p></td></tr>';
}, 5 );
add_action( 'update_option_' . UKFD_TROUT_OPTION, 'ukfd_trout_flush' );
add_action( 'add_option_' . UKFD_TROUT_OPTION, 'ukfd_trout_flush' );
function ukfd_trout_flush() {
	update_option( 'ukfd_nb_gen', time(), false );
	if ( function_exists( 'ukfd_rivers_flush' ) ) {
		ukfd_rivers_flush();
	}
}

/**
 * County pages left with no visible venue (e.g. West Lothian while trout-only fisheries are hidden): noindex,follow
 * and out of the Location Manager sitemaps, like the 1.6.18 thin town pages. Only while hiding is on.
 */
function ukfd_trout_region_counts() {
	static $m = null;
	if ( null !== $m ) {
		return $m;
	}
	global $wpdb;
	$t = $wpdb->prefix . 'geodir_gd_place_detail';
	$m = array();
	foreach ( (array) $wpdb->get_results( "SELECT d.country, d.region, COUNT(*) AS n FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_status = 'publish' AND p.post_status = 'publish'" . ukfd_trout_and_not( 'd' ) . ' GROUP BY d.country, d.region' ) as $x ) {
		$m[ strtolower( $x->country . '|' . $x->region ) ] = (int) $x->n;
	}
	return $m;
}
function ukfd_trout_region_empty( $country, $region ) {
	if ( ! ukfd_trout_hidden_front() || '' === (string) $region ) {
		return false;
	}
	return 0 === ( ukfd_trout_region_counts()[ strtolower( $country . '|' . $region ) ] ?? 0 );
}
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_trout_hidden_front() && function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && function_exists( 'ukfd_location_ctx' ) ) {
		$loc = ukfd_location_ctx();
		if ( $loc && 'region' === $loc['type'] && ukfd_trout_region_empty( $loc['country'], $loc['region'] ) ) {
			$r['noindex'] = true;
			$r['follow']  = true;
			unset( $r['index'] );
		}
	}
	return $r;
}, 99 );
add_filter( 'wpseo_robots', function ( $s ) {
	if ( ukfd_trout_hidden_front() && function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && function_exists( 'ukfd_location_ctx' ) ) {
		$loc = ukfd_location_ctx();
		if ( $loc && 'region' === $loc['type'] && ukfd_trout_region_empty( $loc['country'], $loc['region'] ) ) {
			return 'noindex, follow';
		}
	}
	return $s;
}, 99 );
add_filter( 'wpseo_sitemap_entry', function ( $url, $type = '', $row = null ) {
	if ( is_array( $url ) && false !== strpos( (string) $type, '_location_' ) && is_object( $row ) && empty( $row->city ) && ! empty( $row->region ) && empty( $row->term_id ) && ukfd_trout_region_empty( $row->country ?? '', $row->region ) ) {
		return false;
	}
	return $url;
}, 99, 3 );

/**
 * 1.6.32 TROUT-LEAKS: while hiding is on, the "Trout fishery" category is not offered anywhere on the public site:
 * category lists / tiles / chips (get_terms, get_the_terms, wp_get_object_terms on the front end). Its archive pages
 * stay noindex,follow and out of the sitemaps (inc/indexing.php), and are no longer linked. Untick to bring it back.
 */
function ukfd_trout_drop_term( $terms ) {
	if ( ! is_array( $terms ) || ! ukfd_trout_hidden_front() || ! ukfd_trout_term_id() || ( function_exists( 'geodir_is_page' ) && did_action( 'wp' ) && geodir_is_page( 'add-listing' ) ) ) {
		return $terms;
	}
	$tid = ukfd_trout_term_id();
	$out = array();
	foreach ( $terms as $k => $t ) {
		$id = is_object( $t ) ? (int) ( $t->term_id ?? 0 ) : ( is_numeric( $t ) ? (int) $t : 0 );
		if ( $id === $tid && ( ! is_object( $t ) || 'gd_placecategory' === ( $t->taxonomy ?? 'gd_placecategory' ) ) ) {
			continue;
		}
		$out[ $k ] = $t;
	}
	return array_is_list( $terms ) ? array_values( $out ) : $out;
}
add_filter( 'get_terms', function ( $terms, $tax = array(), $args = array() ) {
	if ( ! in_array( 'gd_placecategory', (array) $tax, true ) || ! empty( $args['slug'] ) || ! empty( $args['name'] ) || ! empty( $args['term_taxonomy_id'] ) ) {
		return $terms; // get_term_by() lookups (archive routing, rules) are left alone
	}
	return ukfd_trout_drop_term( $terms );
}, 99, 3 );
add_filter( 'get_the_terms', function ( $terms, $post_id = 0, $tax = '' ) {
	return 'gd_placecategory' === $tax ? ukfd_trout_drop_term( $terms ) : $terms;
}, 99, 3 );
add_filter( 'wp_get_object_terms', function ( $terms, $ids = array(), $tax = array() ) {
	return in_array( 'gd_placecategory', (array) $tax, true ) ? ukfd_trout_drop_term( $terms ) : $terms;
}, 99, 3 );
