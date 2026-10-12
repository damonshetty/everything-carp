<?php
/**
 * 1.5.81 VENUE-LIST: [venue_list] shortcode so Dan can build SEO landing pages in normal WordPress Pages.
 *
 *   [venue_list hot_tub="yes"]
 *   [venue_list lodges="yes" county="Norfolk" limit="20"]
 *   [venue_list species="carp" day_ticket="yes" sort="day" country="wales"]
 *
 * Same SQL as the listing pages (ukfd_filter_sql) and the same run/sort/closure rules as the /guides/ pages
 * (ukfd_guide_run: fully closed and members-only-closed venues left out, commercial fisheries first for A–Z).
 * Output: count line, venue cards (ukfd_result_card, as on the listing pages), a "See all" link to the matching
 * /places/ search, and schema.org ItemList JSON-LD. Cached 12 h; ukfd_flush_cache() bumps the cache generation.
 * How-to for editors: docs/venue-list-shortcode.md.
 */
defined( 'ABSPATH' ) || exit;

/** Normalised filters + places-search args for the shortcode attributes. Returns array( f, args, sort, limit, errors ). */
function ukfd_vl_parse( $atts ) {
	$a   = shortcode_atts( array(
		'species' => '', 'county' => '', 'country' => '', 'town' => '', 'hot_tub' => '', 'lodges' => '',
		'accommodation' => '', 'night' => '', 'day_ticket' => '', 'limit' => '12', 'sort' => 'az', 'title' => '', 'see_all' => 'yes',
	), $atts, 'venue_list' );
	$yes  = function ( $v ) { return in_array( strtolower( trim( (string) $v ) ), array( 'yes', '1', 'true', 'on' ), true ); };
	$f    = array();
	$args = array();
	$err  = array();
	if ( '' !== $a['species'] ) {
		$s = strtolower( trim( $a['species'] ) );
		if ( isset( ukfd_species_options()[ $s ] ) ) {
			$f['species'] = $args['species'] = $s;
		} else {
			$err[] = 'species "' . $a['species'] . '" is not one of: ' . implode( ', ', array_keys( ukfd_species_options() ) );
		}
	}
	foreach ( array( 'county', 'town' ) as $k ) {
		if ( '' !== trim( $a[ $k ] ) ) {
			$f[ $k ] = $args[ $k ] = sanitize_text_field( $a[ $k ] );
		}
	}
	if ( '' !== $a['country'] ) {
		$n = sanitize_title( $a['country'] );
		if ( isset( ukfd_countries()[ $n ] ) ) {
			$f['nation'] = $args['nation'] = $n;
		} else {
			$err[] = 'country must be england, wales, scotland or northern-ireland';
		}
	}
	if ( $yes( $a['hot_tub'] ) ) {
		$f['acc']    = array( 'hottub' );
		$args['acc'] = 'hottub';
	}
	if ( $yes( $a['lodges'] ) ) {
		$f['roof'] = $args['roof'] = 'yes';
	}
	if ( $yes( $a['accommodation'] ) ) {
		$f['stay'] = $args['stay'] = 'yes';
	}
	if ( $yes( $a['night'] ) ) {
		$f['night'] = $args['night'] = 'yes';
	}
	if ( $yes( $a['day_ticket'] ) ) {
		$f['ticket'] = 'day';
		$args['ticket'] = 'day';
	}
	$sort = strtolower( trim( $a['sort'] ) );
	$sort = isset( array( 'az' => 1, 'day' => 1, 'night' => 1 )[ $sort ] ) ? $sort : 'az';
	if ( 'day' === $sort ) {
		$args['sort_by'] = 'price_asc';
	}
	$limit = max( 1, min( 100, (int) $a['limit'] ) );
	return array( $f, $args, $sort, $limit, $err, sanitize_text_field( $a['title'] ), $yes( $a['see_all'] ) );
}

function ukfd_vl_shortcode( $atts ) {
	list( $f, $args, $sort, $limit, $err, $title, $see ) = ukfd_vl_parse( (array) $atts );
	if ( $err ) { // editors see what is wrong; visitors see nothing
		return current_user_can( 'edit_pages' ) ? '<p class="uf-vl-err"><b>[venue_list] problem (only editors see this):</b> ' . esc_html( implode( '; ', $err ) ) . '</p>' : '';
	}
	$key  = 'ukfd_vl_' . md5( wp_json_encode( array( $f, $sort, $limit, $title, $see, UKFD_VER, (int) get_option( 'ukfd_vl_gen', 0 ) ) ) );
	$html = get_transient( $key );
	if ( false !== $html && ! isset( $_GET['ukfd_vl_nocache'] ) ) {
		return $html;
	}
	global $wpdb;
	$run = ukfd_guide_run( array( 'f' => $f, 'sort' => $sort, 'limit' => $limit ) );
	$ids = $run['ids'];
	$all = $see ? ukfd_places_url( $args ) : '';
	if ( ! $ids ) {
		$html = '<div class="uf uf-vlist"><p class="uf-count">No venues match this list yet.' . ( $all ? ' <a href="' . esc_url( ukfd_places_url() ) . '">Browse all venues</a>' : '' ) . '</p></div>';
		set_transient( $key, $html, 12 * HOUR_IN_SECONDS );
		return $html;
	}
	$rows = array();
	foreach ( $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')', ARRAY_A ) as $r ) { // phpcs:ignore -- ints only
		$rows[ (int) $r['post_id'] ] = $r;
	}
	$ctx   = array( 'f' => array_intersect_key( $f, array_flip( array( 'fac', 'acc' ) ) ), 'stay_types' => isset( $f['stay'] ) || isset( $f['roof'] ), 'loc' => false, 'lat' => null, 'lon' => null, 'dist' => 0 );
	$cards = '';
	$items = array();
	$n     = 0;
	foreach ( $ids as $id ) {
		if ( ! isset( $rows[ $id ] ) ) {
			continue;
		}
		$cards  .= ukfd_result_card( $rows[ $id ], ++$n, $ctx );
		$items[] = array( '@type' => 'ListItem', 'position' => $n, 'url' => get_permalink( $id ), 'name' => html_entity_decode( $rows[ $id ]['post_title'], ENT_QUOTES ) );
	}
	$pool  = (int) $run['pool'];
	$count = $pool > $n ? sprintf( 'Showing %s of %s', number_format_i18n( $n ), ukfd_venues( $pool ) ) : ukfd_venues( $n );
	$ld    = array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'numberOfItems' => $n, 'itemListOrder' => 'https://schema.org/ItemListUnordered', 'itemListElement' => $items );
	if ( $title ) {
		$ld['name'] = $title;
	}
	$cm   = function_exists( 'ukfd_month_label' ) ? ukfd_month_label( $run['checked'] ) : '';
	$html = '<div class="uf uf-vlist">'
		. ( $title ? '<h2 class="uf-vl-h">' . esc_html( $title ) . '</h2>' : '' )
		. '<p class="uf-count"><b>' . esc_html( $count ) . '</b>' . ( $cm ? ' <span class="uf-vl-chk">· details last checked up to ' . esc_html( $cm ) . '</span>' : '' ) . '</p>'
		. '<ol class="uf-list">' . $cards . '</ol>'
		. ( $all ? '<p class="uf-vl-all"><a class="uf-btn green" href="' . esc_url( $all ) . '">' . esc_html( $pool > $n ? 'See all ' . ukfd_venues( $pool ) : 'See these venues on the map and filter them' ) . '</a></p>' : '' )
		. '<p class="uf-vl-note">Facts come from each venue’s own website or club. Prices and rules change, so check with the venue before you go.</p>'
		. '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>'
		. '</div>';
	set_transient( $key, $html, 12 * HOUR_IN_SECONDS );
	return $html;
}
add_shortcode( 'venue_list', 'ukfd_vl_shortcode' );
