<?php
/**
 * 1.6.22 FRESHNESS + INDEXNOW (Damon 22 Oct 2026). Theme code only; no Yoast entry, homepage setting or description is changed.
 *
 * 1. Sitemap freshness. A venue's post_modified (and so the sitemap <lastmod>, ours and Yoast's) moves only when what a
 *    visitor sees changes: a hash of its title, text and public GeoDirectory fields (prices, rules, facilities, status, ...)
 *    is kept in _ukfd_fr_hash. Internal fields (research notes, sources, pins, ratings, last_checked on its own) are left
 *    out, so re-checking a venue with no change never moves its date. Checked on every GD / wp-admin save, by
 *    do_action( 'ukfd_venue_changed', $id ) from import / runner scripts, and by an hourly scan that catches direct SQL
 *    writes. The first sight of a venue only stores its hash (no date is invented).
 * 2. IndexNow (Bing, Yandex, ...). Changed indexable venue / page URLs are queued and sent in one batch by wp-cron
 *    (at most one batch every 10 minutes, 3 tries, every result logged). Saves never wait on the network.
 *    Off by default (Settings > Everything Carp). On a non-production host nothing is sent: the log says what would be.
 *    Key: option ukfd_indexnow_key (made on first use), served as /<key>.txt.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_FR_META   = '_ukfd_fr_hash';
const UKFD_IN_ON     = 'ukfd_indexnow_on';
const UKFD_IN_KEY    = 'ukfd_indexnow_key';
const UKFD_IN_QUEUE  = 'ukfd_indexnow_queue';
const UKFD_IN_LOG    = 'ukfd_indexnow_log';
const UKFD_IN_HOST   = 'everythingcarp.co.uk';
const UKFD_IN_GAP    = 600; // seconds between batches

/* ---------- 1. Freshness ---------- */

function ukfd_fr_skip_cols() {
	return apply_filters( 'ukfd_fr_skip_cols', array( 'post_id', '_search_title', 'submit_ip', 'overall_rating', 'rating_count',
		'last_checked', 'venue_id', 'pin_source', 'coords_source', 'data_gaps', 'source_urls', 'source_type', 'source_official',
		'research_notes', 'onsite_sources', 'onsite_checked', 'hot_tub_source', 'lake_exclusive_source', 'post_tags', 'default_category' ) );
}

/** Hash of the visitor-facing content of a venue ('' when it is not a venue). */
function ukfd_fr_hash( $id ) {
	global $wpdb;
	$p = get_post( $id );
	if ( ! $p || 'gd_place' !== $p->post_type ) {
		return '';
	}
	$row = (array) $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}geodir_gd_place_detail WHERE post_id = %d", $id ), ARRAY_A );
	foreach ( ukfd_fr_skip_cols() as $c ) {
		unset( $row[ $c ] );
	}
	ksort( $row );
	$terms = wp_get_object_terms( $id, array( 'gd_placecategory', 'gd_place_tags' ), array( 'fields' => 'ids' ) );
	$terms = is_wp_error( $terms ) ? array() : array_map( 'intval', $terms );
	sort( $terms );
	return md5( wp_json_encode( array( $p->post_title, $p->post_content, $p->post_excerpt, $p->post_status, $p->post_name, $row, $terms ) ) );
}

/**
 * Compare a venue with its stored hash. Changed: post_modified = now (DB write, no save hooks re-run), caches and the
 * Yoast indexable refreshed, URL queued for IndexNow. Returns 'seeded', 'changed', 'same' or ''.
 */
function ukfd_fr_check( $id ) {
	static $busy = array();
	$id = (int) $id;
	if ( ! $id || isset( $busy[ $id ] ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
		return '';
	}
	$new = ukfd_fr_hash( $id );
	if ( '' === $new ) {
		return '';
	}
	$old = (string) get_post_meta( $id, UKFD_FR_META, true );
	if ( $old === $new ) {
		return 'same';
	}
	$busy[ $id ] = 1;
	update_post_meta( $id, UKFD_FR_META, $new );
	if ( '' === $old ) {
		unset( $busy[ $id ] );
		return 'seeded';
	}
	global $wpdb;
	$now = current_time( 'mysql' );
	$wpdb->update( $wpdb->posts, array( 'post_modified' => $now, 'post_modified_gmt' => get_gmt_from_date( $now ) ), array( 'ID' => $id ) );
	clean_post_cache( $id );
	ukfd_fr_refresh_seo( $id );
	do_action( 'ukfd_venue_freshened', $id );
	ukfd_in_queue_post( $id );
	unset( $busy[ $id ] );
	return 'changed';
}

/** Rebuild the Yoast indexable (its sitemap reads object_last_modified there) and clear page / sitemap caches. */
function ukfd_fr_refresh_seo( $id ) {
	if ( function_exists( 'YoastSEO' ) && class_exists( '\Yoast\WP\SEO\Builders\Indexable_Builder' ) ) {
		try {
			$repo = YoastSEO()->classes->get( 'Yoast\WP\SEO\Repositories\Indexable_Repository' );
			$ind  = $repo->find_by_id_and_type( $id, 'post', false );
			YoastSEO()->classes->get( 'Yoast\WP\SEO\Builders\Indexable_Builder' )->build_for_id_and_type( $id, 'post', $ind );
		} catch ( \Throwable $e ) {
			ukfd_in_log( 'error', 'Yoast indexable refresh failed for ' . $id . ': ' . $e->getMessage() );
		}
	}
	if ( class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'invalidate_post' ) ) {
		WPSEO_Sitemaps_Cache::invalidate_post( $id );
	}
	if ( function_exists( 'wp_cache_post_change' ) ) {
		wp_cache_post_change( $id ); // WP Super Cache: that page (and the homepage) rebuild
	}
}

// GD writes its detail row after save_post, so check late and again on geodir_post_saved.
add_action( 'save_post_gd_place', function ( $id ) { ukfd_fr_check( $id ); }, 999 );
add_action( 'geodir_post_saved', function ( $data, $gd_post = array() ) {
	$id = is_array( $data ) && ! empty( $data['ID'] ) ? $data['ID'] : ( is_object( $gd_post ) && ! empty( $gd_post->ID ) ? $gd_post->ID : ( is_array( $gd_post ) && ! empty( $gd_post['ID'] ) ? $gd_post['ID'] : 0 ) );
	if ( $id ) {
		ukfd_fr_check( $id );
	}
}, 999, 2 );
add_action( 'set_object_terms', function ( $id ) {
	if ( 'gd_place' === get_post_type( $id ) ) {
		ukfd_fr_check( $id );
	}
}, 999 );
// For import / runner scripts: do_action( 'ukfd_venue_changed', $post_id ) after writing fields.
add_action( 'ukfd_venue_changed', 'ukfd_fr_check' );

/** Scan all published venues (catches direct SQL writes). Returns counts. */
function ukfd_fr_scan() {
	global $wpdb;
	$out = array( 'seeded' => 0, 'changed' => 0, 'same' => 0 );
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gd_place' AND post_status = 'publish'" ) as $id ) {
		$r = ukfd_fr_check( $id );
		if ( isset( $out[ $r ] ) ) {
			$out[ $r ]++;
		}
	}
	if ( $out['changed'] ) {
		ukfd_in_log( 'scan', sprintf( 'Hourly scan: %d venue(s) changed outside a save, dates moved.', $out['changed'] ) );
	}
	return $out;
}
add_action( 'ukfd_fr_scan', 'ukfd_fr_scan' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ukfd_fr_scan' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'ukfd_fr_scan' );
	}
} );

/* ---------- 2. IndexNow ---------- */

function ukfd_in_on() {
	return '1' === (string) get_option( UKFD_IN_ON, '0' );
}
function ukfd_in_key() {
	$k = (string) get_option( UKFD_IN_KEY, '' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $k ) ) {
		$k = bin2hex( random_bytes( 16 ) );
		update_option( UKFD_IN_KEY, $k, false );
	}
	return $k;
}
/** True only on the real site (production environment and the live host). */
function ukfd_in_is_production() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$prod = ( UKFD_IN_HOST === $host || 'www.' . UKFD_IN_HOST === $host ) && 'production' === wp_get_environment_type();
	return (bool) apply_filters( 'ukfd_indexnow_production', $prod );
}

function ukfd_in_log( $status, $msg, $urls = array(), $code = '' ) {
	$log   = (array) get_option( UKFD_IN_LOG, array() );
	$log[] = array( 'time' => current_time( 'mysql' ), 'status' => $status, 'msg' => $msg, 'code' => $code, 'count' => count( $urls ), 'urls' => array_slice( array_values( $urls ), 0, 20 ) );
	update_option( UKFD_IN_LOG, array_slice( $log, -50 ), false );
}

/** Indexable URL of a published venue or page, or '' (trout, utility, thin and noindex pages are never sent). */
function ukfd_in_url_for( $id ) {
	$p = get_post( $id );
	if ( ! $p || 'publish' !== $p->post_status || ! in_array( $p->post_type, array( 'gd_place', 'page', 'post' ), true ) || ! is_post_publicly_viewable( $p ) ) {
		return '';
	}
	if ( '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) || ! empty( $p->post_password ) ) {
		return '';
	}
	if ( 'gd_place' === $p->post_type && function_exists( 'ukfd_ix_trout_on' ) && ukfd_ix_trout_on() && in_array( (int) $id, ukfd_ix_trout_ids(), true ) ) {
		return '';
	}
	if ( 'page' === $p->post_type && function_exists( 'ukfd_ix_utility_ids' ) && in_array( (int) $id, (array) ukfd_ix_utility_ids(), true ) ) {
		return '';
	}
	if ( 'gd_place' === $p->post_type && function_exists( 'ukfd_rivers_on' ) && ! ukfd_rivers_on() && function_exists( 'ukfd_river_ids' ) && in_array( (int) $id, array_map( 'intval', ukfd_river_ids() ), true ) ) {
		return '';
	}
	return (string) apply_filters( 'ukfd_indexnow_url', get_permalink( $p ), $p );
}

function ukfd_in_queue_post( $id ) {
	if ( ! ukfd_in_on() ) {
		return;
	}
	$url = ukfd_in_url_for( $id );
	if ( '' === $url ) {
		return;
	}
	$q         = (array) get_option( UKFD_IN_QUEUE, array() );
	$q[ $url ] = isset( $q[ $url ] ) ? $q[ $url ] : 0; // value = tries so far
	update_option( UKFD_IN_QUEUE, $q, false );
	ukfd_in_schedule();
}
function ukfd_in_schedule() {
	if ( wp_next_scheduled( 'ukfd_indexnow_send' ) ) {
		return;
	}
	$last = (int) get_option( 'ukfd_indexnow_last', 0 );
	wp_schedule_single_event( max( time() + 60, $last + UKFD_IN_GAP ), 'ukfd_indexnow_send' );
}

// Pages / posts: first publish, or a real change of title, text, excerpt or slug. Venues come from ukfd_fr_check().
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' === $new && 'publish' !== $old ) {
		if ( 'gd_place' === $post->post_type ) {
			$h = ukfd_fr_hash( $post->ID );
			if ( $h ) {
				update_post_meta( $post->ID, UKFD_FR_META, $h );
			}
		}
		ukfd_in_queue_post( $post->ID );
	}
}, 10, 3 );
add_action( 'post_updated', function ( $id, $after, $before ) {
	if ( in_array( $after->post_type, array( 'page', 'post' ), true ) && 'publish' === $after->post_status && 'publish' === $before->post_status ) {
		foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_name' ) as $f ) {
			if ( $after->$f !== $before->$f ) {
				ukfd_in_queue_post( $id );
				return;
			}
		}
	}
}, 10, 3 );

/** wp-cron: send the queue in one batch (max 10,000 URLs). */
function ukfd_in_send() {
	if ( get_transient( 'ukfd_indexnow_lock' ) ) {
		return;
	}
	set_transient( 'ukfd_indexnow_lock', 1, 120 );
	$q = (array) get_option( UKFD_IN_QUEUE, array() );
	if ( ! $q ) {
		delete_transient( 'ukfd_indexnow_lock' );
		return;
	}
	if ( ! ukfd_in_on() ) {
		update_option( UKFD_IN_QUEUE, array(), false );
		ukfd_in_log( 'off', 'IndexNow is off: queue dropped.', array_keys( $q ) );
		delete_transient( 'ukfd_indexnow_lock' );
		return;
	}
	$batch = array_slice( $q, 0, 10000, true );
	$urls  = array_keys( $batch );
	$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$key   = ukfd_in_key();
	$body  = array( 'host' => $host, 'key' => $key, 'keyLocation' => home_url( '/' . $key . '.txt' ), 'urlList' => $urls );
	update_option( 'ukfd_indexnow_last', time(), false );
	foreach ( $urls as $u ) {
		unset( $q[ $u ] );
	}
	if ( ! ukfd_in_is_production() ) {
		ukfd_in_log( 'dry-run', 'Not the live site (' . $host . ', ' . wp_get_environment_type() . '): would POST to https://api.indexnow.org/indexnow ' . wp_json_encode( array( 'host' => $host, 'keyLocation' => $body['keyLocation'], 'urls' => count( $urls ) ) ), $urls );
	} else {
		$res  = wp_remote_post( 'https://api.indexnow.org/indexnow', array(
			'timeout' => 15,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode( $body ),
		) );
		$code = is_wp_error( $res ) ? $res->get_error_message() : (int) wp_remote_retrieve_response_code( $res );
		if ( is_int( $code ) && $code >= 200 && $code < 300 ) {
			ukfd_in_log( 'sent', 'Sent to IndexNow.', $urls, $code );
		} else {
			$again = array();
			foreach ( $batch as $u => $tries ) {
				if ( $tries + 1 < 3 ) {
					$again[ $u ] = $tries + 1;
				}
			}
			$q = $again + $q;
			ukfd_in_log( 'failed', 'IndexNow error' . ( $again ? ', will retry ' . count( $again ) . ' URL(s)' : ', given up after 3 tries' ) . '.', $urls, (string) $code );
		}
	}
	update_option( UKFD_IN_QUEUE, $q, false );
	delete_transient( 'ukfd_indexnow_lock' );
	if ( $q ) {
		ukfd_in_schedule();
	}
}
add_action( 'ukfd_indexnow_send', 'ukfd_in_send' );

// Key file at the site root: /<key>.txt (handled before WordPress routing, so no rewrite flush is needed).
add_action( 'init', function () {
	$k = (string) get_option( UKFD_IN_KEY, '' );
	if ( '' === $k ) {
		return;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( '/' . $k . '.txt' === $path ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo $k; // phpcs:ignore
		exit;
	}
}, 0 );

// Settings > Everything Carp.
add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_IN_ON, array(
		'type'              => 'string',
		'default'           => '0',
		'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; },
	) );
} );
add_action( 'update_option_' . UKFD_IN_ON, function ( $old, $new ) {
	if ( '1' === (string) $new ) {
		ukfd_in_key();
	}
}, 10, 2 );
add_action( 'add_option_' . UKFD_IN_ON, function ( $name, $v ) {
	if ( '1' === (string) $v ) {
		ukfd_in_key();
	}
}, 10, 2 );
add_action( 'ukfd_settings_rows', function () {
	$on  = ukfd_in_on();
	$k   = (string) get_option( UKFD_IN_KEY, '' );
	echo '<tr><th scope="row">IndexNow</th><td><label><input type="checkbox" name="' . esc_attr( UKFD_IN_ON ) . '" value="1"' . checked( $on, true, false ) . '> Tell Bing (IndexNow) about new and changed venues and pages</label>';
	echo '<p class="description">Sent in one batch at most every 10 minutes, in the background. Google does not use IndexNow; it reads the sitemap dates. ' . ( ukfd_in_is_production() ? '' : '<strong>This is not the live site, so nothing is sent; the log shows what would be.</strong> ' ) . ( $k ? 'Key file: <a href="' . esc_url( home_url( '/' . $k . '.txt' ) ) . '">/' . esc_html( substr( $k, 0, 6 ) ) . '….txt</a>' : 'A key is made when you turn it on.' ) . '</p>';
	$log = array_reverse( array_slice( (array) get_option( UKFD_IN_LOG, array() ), -10 ) );
	if ( $log ) {
		echo '<details style="margin-top:8px"><summary>Last ' . count( $log ) . ' IndexNow log entries</summary><ul>';
		foreach ( $log as $e ) {
			echo '<li><code>' . esc_html( $e['time'] . ' ' . $e['status'] . ( $e['code'] ? ' (' . $e['code'] . ')' : '' ) ) . '</code> ' . esc_html( $e['msg'] . ' ' . $e['count'] . ' URL(s): ' . implode( ', ', array_slice( (array) $e['urls'], 0, 3 ) ) ) . '</li>';
		}
		echo '</ul></details>';
	}
	echo '</td></tr>';
} );
