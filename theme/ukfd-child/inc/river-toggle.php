<?php
/**
 * 1.6.17 RIVER-TOGGLE (Damon, 21 Oct 2026). Settings > Everything Carp > "Show river venues" (option ukfd_show_rivers,
 * default ON). When it is unticked, venues in the "River Fishing" category are left out of the public site without a
 * deploy: search results, filters and their counts, nearby blocks, homepage/guide/location counts (every theme query that
 * joins the venue table to wp_posts as "p"), the River type / water-type options and the Yoast sitemap. A river venue's
 * own page redirects (302) to /places/ with noindex. No data is changed or deleted; ticking it again brings them all back.
 * wp-admin is never filtered. A script can define UKFD_RIVERS_NOFILTER to see everything.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_RIVERS_OPTION = 'ukfd_show_rivers';

function ukfd_rivers_on() {
	static $busy = false;
	if ( $busy ) {
		return true; // get_option() itself can query the DB, which runs the 'query' filter below
	}
	$busy = true;
	$on   = '0' !== (string) get_option( UKFD_RIVERS_OPTION, '1' );
	$busy = false;
	return $on;
}
/** True when river venues must be hidden from this request (public pages only). */
function ukfd_rivers_hidden_front() {
	if ( defined( 'UKFD_RIVERS_NOFILTER' ) || ukfd_rivers_on() ) {
		return false;
	}
	return ! is_admin() || wp_doing_ajax();
}
/** IDs of every venue in the River Fishing category (any status). */
function ukfd_river_ids() {
	static $ids = null, $busy = false;
	if ( null !== $ids ) {
		return $ids;
	}
	if ( $busy ) {
		return array(); // the lookup below runs through the 'query' filter
	}
	$busy = true;
	global $wpdb;
	$ids  = array_map( 'intval', (array) $wpdb->get_col(
		"SELECT DISTINCT tr.object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.taxonomy = 'gd_placecategory' AND t.slug = 'river-fishing'"
	) );
	$busy = false;
	return $ids;
}
/** " AND <col> NOT IN (...)" while rivers are hidden, else ''. */
function ukfd_river_not_in( $col ) {
	if ( ! ukfd_rivers_hidden_front() ) {
		return '';
	}
	$ids = ukfd_river_ids();
	return $ids ? " AND {$col} NOT IN (" . implode( ',', $ids ) . ')' : '';
}

// Theme SQL: every venue query joins the detail table to wp_posts as "p" (ukfd_join() and the hand-written ones).
function ukfd_rivers_query_filter( $q ) {
	if ( ! ukfd_rivers_hidden_front() || false === strpos( $q, 'geodir_gd_place_detail' ) || 0 !== stripos( ltrim( $q ), 'SELECT' ) ) {
		return $q;
	}
	global $wpdb;
	$x = ukfd_river_not_in( 'p.ID' );
	if ( '' === $x ) {
		return $q;
	}
	return preg_replace( '/(JOIN\s+`?' . preg_quote( $wpdb->posts, '/' ) . '`?\s+(?:AS\s+)?p\s+ON\s+p\.ID\s*=\s*[\w`]+\.`?post_id`?)/i', '$1' . $x, $q );
}
add_filter( 'query', 'ukfd_rivers_query_filter' ); // 1.6.29: named so it can be re-added after GeoDirectory's remove_all_filters
// WP_Query (GeoDirectory /places/ lists, search, archives, nearby lists): not the main query of a single page.
function ukfd_rivers_posts_where( $w, $q ) {
	if ( ! ukfd_rivers_hidden_front() || ( $q->is_main_query() && $q->is_singular() ) ) {
		return $w;
	}
	global $wpdb;
	return $w . ukfd_river_not_in( "{$wpdb->posts}.ID" );
}
add_filter( 'posts_where', 'ukfd_rivers_posts_where', 99, 2 );
// GeoDirectory builds its own WHERE for the /places/ and search main query.
add_filter( 'geodir_main_query_posts_where', function ( $where, $query = null, $post_type = '' ) {
	global $wpdb;
	return $where . ukfd_river_not_in( "{$wpdb->posts}.ID" );
}, 99, 3 );
// A river venue's own page: 302 to /places/, noindex.
add_action( 'template_redirect', function () {
	if ( ukfd_rivers_hidden_front() && is_singular( 'gd_place' ) && in_array( (int) get_queried_object_id(), ukfd_river_ids(), true ) ) {
		header( 'X-Robots-Tag: noindex, follow' );
		wp_safe_redirect( home_url( '/places/' ), 302 );
		exit;
	}
}, 1 );
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_rivers_hidden_front() && is_singular( 'gd_place' ) && in_array( (int) get_queried_object_id(), ukfd_river_ids(), true ) ) {
		$r['noindex'] = true;
	}
	return $r;
} );
// Yoast sitemap.
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return ukfd_rivers_hidden_front() ? array_merge( (array) $ids, ukfd_river_ids() ) : $ids;
} );

// Settings > Everything Carp.
add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_RIVERS_OPTION, array(
		'type'              => 'string',
		'default'           => '1',
		'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; },
	) );
} );
add_action( 'admin_menu', function () {
	add_options_page( 'Everything Carp', 'Everything Carp', 'manage_options', 'ukfd-settings', 'ukfd_settings_page' );
} );
function ukfd_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$n = count( ukfd_river_ids() );
	echo '<div class="wrap"><h1>Everything Carp</h1><form method="post" action="options.php">';
	settings_fields( 'ukfd_settings' );
	echo '<table class="form-table" role="presentation"><tr><th scope="row">River venues</th><td><label><input type="checkbox" name="' . esc_attr( UKFD_RIVERS_OPTION ) . '" value="1"' . checked( ukfd_rivers_on(), true, false ) . '> Show river venues</label>';
	echo '<p class="description">' . esc_html( sprintf( 'Untick to hide the %d venues in the River Fishing category from search, filters, counts, guides, nearby lists and the sitemap. Their pages send visitors to /places/. Nothing is deleted: tick it again to bring them back.', $n ) ) . '</p></td></tr>';
	do_action( 'ukfd_settings_rows' ); // 1.6.22: extra rows (IndexNow)
	echo '</table>';
	submit_button();
	echo '</form></div>';
}
// Cached counts and lists are rebuilt after a change.
add_action( 'update_option_' . UKFD_RIVERS_OPTION, 'ukfd_rivers_flush' );
add_action( 'add_option_' . UKFD_RIVERS_OPTION, 'ukfd_rivers_flush' );
function ukfd_rivers_flush() {
	global $wpdb;
	if ( function_exists( 'ukfd_flush_cache' ) ) {
		ukfd_flush_cache();
	}
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_ukfd\\_%' OR option_name LIKE '\\_transient\\_timeout\\_ukfd\\_%'" );
	wp_cache_flush();
	// 1.6.19 PAGE-CACHE (draft): WP Super Cache keeps whole pages, so empty it too or anonymous visitors see old counts for up to an hour.
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
