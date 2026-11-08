<?php
/**
 * 1.6.21 SEO (Damon 21 Oct 2026). Theme code only: no database writes, Dan's Yoast settings untouched.
 *  B1 Breadcrumb trail on venue pages: Home › Venues › Nation › County › Town › Venue. The town level is only linked when its
 *     page exists and is indexable (2+ venues, the 1.6.18 thin-page rule); otherwise it is left out, so the trail never
 *     points at a noindexed thin page. Category/tag + town lists use the same rule for their town level.
 *  B2 One BreadcrumbList per page: on county/town/nation hubs the theme prints its own trail, so the BreadcrumbList piece in
 *     Yoast's graph (and the WebPage's pointer to it) is dropped there. Venue, listing and guide pages already drop Yoast's graph (1.6.18 S1).
 *  A1 Venue photos: GeoDirectory images and Media Library images attached to a venue get an alt when none is set:
 *     the caption if there is one, else "{Venue}, {Town}: carp fishing lake" ("… photo 2" for the 2nd and later).
 *     An alt (GeoDirectory title) or Media Library alt that is already set always wins.
 *  A2 Decorative images get an empty alt / aria-hidden: SVG icon attachments and Blockstrap shape dividers.
 */
defined( 'ABSPATH' ) || exit;

/** B1: URL of an indexable town page for this venue's town, or '' (missing, fallback filter URL, or thin). */
function ukfd_crumb_town_url( $country, $county, $town ) {
	$town = trim( (string) $town );
	if ( '' === $town || '' === trim( (string) $county ) || ! function_exists( 'ukfd_town_url' ) ) {
		return '';
	}
	if ( function_exists( 'ukfd_thin_on' ) && ukfd_thin_on() && function_exists( 'ukfd_thin_counts' ) ) {
		$m = ukfd_thin_counts();
		$k = strtolower( ( '' !== trim( (string) $country ) ? $country : 'England' ) . '|' . $county . '|' . $town );
		if ( ( $m['town'][ $k ] ?? 0 ) < ( defined( 'UKFD_THIN_MIN' ) ? UKFD_THIN_MIN : 2 ) ) {
			return '';
		}
	}
	$u = ukfd_town_url( $town, $county );
	return false !== strpos( (string) $u, '/location/' ) ? $u : '';
}

/** A1: automatic alt for photo $n (1-based) of a venue. */
function ukfd_venue_photo_alt( $post_id, $n = 1 ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return '';
	}
	$name = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$town = '';
	if ( function_exists( 'geodir_get_post_info' ) ) {
		$p    = geodir_get_post_info( $post_id );
		$town = $p && ! empty( $p->city ) ? trim( (string) $p->city ) : '';
	}
	$alt = $name . ( '' !== $town && false === stripos( $name, $town ) ? ', ' . $town : '' ) . ': carp fishing lake';
	return $n > 1 ? $alt . ' photo ' . (int) $n : $alt;
}

/* A1 GeoDirectory images: GeoDirectory uses the image title as alt, else the file name ("IMG 1234"). */
add_filter( 'geodir_get_image_tag', function ( $html, $id = 0, $alt = '', $title = '' ) {
	if ( '' !== trim( (string) $title ) || ! (int) $id ) { // an image title is GeoDirectory's alt: keep it
		return $html;
	}
	global $wpdb;
	$t   = defined( 'GEODIR_ATTACHMENT_TABLE' ) ? GEODIR_ATTACHMENT_TABLE : $wpdb->prefix . 'geodir_attachments';
	$img = $wpdb->get_row( $wpdb->prepare( "SELECT post_id, title, caption, menu_order FROM {$t} WHERE ID = %d", (int) $id ) );
	if ( ! $img || '' !== trim( (string) $img->title ) || 'gd_place' !== get_post_type( (int) $img->post_id ) ) {
		return $html;
	}
	$cap = trim( wp_strip_all_tags( stripslashes( (string) $img->caption ) ) );
	$new = '' !== $cap ? $cap : ukfd_venue_photo_alt( $img->post_id, (int) $img->menu_order + 1 );
	return preg_replace( '#\salt="[^"]*"#', ' alt="' . esc_attr( $new ) . '"', $html, 1 );
}, 20, 4 );

/* A1 / A2 Media Library images. */
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $att ) {
	if ( ! $att instanceof WP_Post ) {
		return $attr;
	}
	if ( 'image/svg+xml' === $att->post_mime_type ) { // icons: decorative
		$attr['alt'] = isset( $attr['alt'] ) && '' !== trim( $attr['alt'] ) ? $attr['alt'] : '';
		return $attr;
	}
	if ( isset( $attr['alt'] ) && '' !== trim( (string) $attr['alt'] ) ) {
		return $attr;
	}
	$parent = (int) $att->post_parent;
	if ( $parent && 'gd_place' === get_post_type( $parent ) ) {
		$cap = trim( wp_strip_all_tags( (string) $att->post_excerpt ) );
		if ( '' !== $cap ) {
			$attr['alt'] = $cap;
		} else {
			$ids = get_posts( array( 'post_parent' => $parent, 'post_type' => 'attachment', 'post_mime_type' => 'image', 'fields' => 'ids', 'orderby' => 'menu_order ID', 'order' => 'ASC', 'numberposts' => 50 ) );
			$pos = array_search( $att->ID, array_map( 'intval', $ids ), true );
			$attr['alt'] = ukfd_venue_photo_alt( $parent, false === $pos ? 1 : $pos + 1 );
		}
	}
	return $attr;
}, 20, 2 );

/* A2 Blockstrap shape dividers are decoration: hide their SVG from screen readers. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( isset( $block['blockName'] ) && false !== strpos( (string) $block['blockName'], 'shape-divider' ) ) {
		$html = preg_replace( '#<svg\b(?![^>]*aria-hidden)#', '<svg aria-hidden="true" focusable="false"', $html );
	}
	return $html;
}, 20, 2 );

/* B2 Yoast: one BreadcrumbList on location hubs (the theme prints the trail there). */
add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_array( $graph ) || ! function_exists( 'ukfd_is_location_hub' ) || ! ukfd_is_location_hub() ) {
		return $graph;
	}
	$loc  = function_exists( 'ukfd_location_ctx' ) ? ukfd_location_ctx() : null;
	$url  = '';
	$name = '';
	if ( $loc && function_exists( 'ukfd_location_canonical' ) && function_exists( 'ukfd_location_page_num' ) ) {
		$ids  = function_exists( 'ukfd_location_venue_ids' ) ? ukfd_location_venue_ids( $loc ) : array();
		$base = ukfd_location_canonical( $loc );
		list( $pg, ) = ukfd_location_page_num( $loc['type'], count( $ids ), (int) ( $_GET['pg'] ?? 1 ) );
		$url  = $pg > 1 ? add_query_arg( 'pg', $pg, $base ) : $base; // same URL as the HTML canonical, including ?pg=2
		$name = function_exists( 'ukfd_location_title' ) ? ukfd_location_title( $loc, count( $ids ) ) : $loc['label'];
	}
	$out = array();
	foreach ( $graph as $piece ) {
		$t = (array) ( $piece['@type'] ?? array() );
		if ( in_array( 'BreadcrumbList', $t, true ) ) {
			continue;
		}
		unset( $piece['breadcrumb'] );
		if ( '' !== $url && function_exists( 'ukfd_location_schema_webpage' ) ) {
			$piece = ukfd_location_schema_webpage( $piece, $url, $name ); // 1.6.71: this page, not the generic /location/ record
		}
		$out[] = $piece;
	}
	return $out;
}, 20 );
