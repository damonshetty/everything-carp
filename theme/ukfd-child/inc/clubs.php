<?php
/**
 * 1.5.28 (CLUB-ALSO): "Also on this membership: X, Y, Z" on club / members-only venue pages.
 *
 * Grouping is strict: two published venues are on the same membership only when BOTH the club's official
 * website host (www. dropped; first path part kept for shared hosts such as sites.google.com / facebook.com)
 * AND the normalised club_or_owner name match. Name normalising only lower-cases, turns "&" into "and",
 * drops punctuation and the words "the"/"and" ("Wigan District AA" = "Wigan & District AA"); a different
 * parenthetical ("Godalming AS (Winkworth Flyfishers)") stays a different group.
 *
 * Left out on purpose (reviewed 3 Oct 2026, see launch/club-also/club-groups-review.csv):
 * - venues that are not club waters (commercial / council / trout fisheries unless club-run members-only);
 * - Syndicate or Residents-only listings, and listings whose notes say they need a supplement, a separate
 *   section or a separate syndicate to fish at all (UKFD_CLUB_SKIP_POSTS);
 * - joint / multi-club or consortium waters (owner names with "consortium", "controlled by", "leased",
 *   " with ", "/"; notes saying the water is shared or jointly run; Chelmer & Blackwater Navigation rows);
 * - operators that sell a separate permit or membership for each water (UKFD_CLUB_SKIP_GROUPS).
 *
 * Built once into a transient (one SQL query for all venues) and rebuilt after any venue save or
 * ukfd_flush_cache(); a page view only reads the cached array and sorts a few rows by distance.
 */

defined( 'ABSPATH' ) || exit;

const UKFD_CLUB_TKEY = 'ukfd_club_groups_v1';

/** Listings a standard club membership does not fully cover (reviewed by hand). post_id => reason. */
function ukfd_club_skip_posts() {
	return array(
		129 => 'Scholes Yard needs a supplement on top of Ramsbottom AA membership',
		348 => 'Devon Road needs a supplement on top of DDAPS membership (listing shared with Presidents Lake)',
		673 => 'Maunsel Ponds: Lake 2 is a separate syndicate water',
		913 => 'Martins Lane Trout Lake: Alliance trout section only (separate membership)',
	);
}

/** Groups left out entirely (keyed "host|normalised name"). */
function ukfd_club_skip_groups() {
	return array(
		'leevalleyfisheries.co.uk|lee valley fisheries (aquamaintain ltd)' => 'Lee Valley Fisheries sells a separate season permit for each water',
		'bluelagoon.org.uk|blue green lagoon'                             => 'Blue Lagoon and Green Lagoon have separate memberships and prices',
		'liverpooldistrictangling.co.uk|liverpool district aa (controlled by newton le willows aa)' => 'Sankey Canal pounds are controlled by another club (Newton-le-Willows AA); membership cover unclear',
	);
}

/** Same club under two spellings on the same official site (reviewed). normalised name => canonical. */
function ukfd_club_aliases() {
	return array(
		'paddock wood angling association' => 'paddock wood angling conservation society',
	);
}

function ukfd_club_host( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u ) {
		return '';
	}
	if ( false === strpos( $u, '//' ) ) {
		$u = 'http://' . $u;
	}
	$p = wp_parse_url( $u );
	$h = preg_replace( '/^www\d?\./', '', strtolower( $p['host'] ?? '' ) );
	if ( in_array( $h, array( 'sites.google.com', 'facebook.com', 'm.facebook.com' ), true ) || '.wixsite.com' === substr( $h, -12 ) ) {
		$seg = array_values( array_filter( explode( '/', (string) ( $p['path'] ?? '' ) ) ) );
		$n   = ( 'sites.google.com' === $h && isset( $seg[0] ) && 'site' === $seg[0] ) ? 2 : 1;
		$h  .= '/' . strtolower( implode( '/', array_slice( $seg, 0, $n ) ) );
	}
	return $h;
}

function ukfd_club_norm( $s ) {
	$s = strtolower( str_replace( array( '&', '’' ), array( ' and ', "'" ), (string) $s ) );
	$s = preg_replace( '/[^a-z0-9() ]/', ' ', $s );
	$s = preg_replace( '/\b(the|and)\b/', ' ', $s );
	$s = trim( preg_replace( '/\s+/', ' ', $s ) );
	$a = ukfd_club_aliases();
	return $a[ $s ] ?? $s;
}

/** Venue is a club water whose page may show the line (and may be listed on other pages). */
function ukfd_club_eligible( $r ) {
	$vt = (string) ( $r['venue_type'] ?? '' );
	if ( ! in_array( $vt, array( 'club_water', 'river_stretch', 'canal_crt', 'trout_fishery' ), true ) ) {
		return false;
	}
	if ( 'club_water' !== $vt && 'members_only' !== ( $r['booking_type'] ?? '' ) ) {
		return false;
	}
	$tags = ',' . str_replace( ', ', ',', (string) ( $r['post_tags'] ?? '' ) ) . ',';
	if ( false !== strpos( $tags, ',Syndicate,' ) || false !== strpos( $tags, ',Residents only,' ) ) {
		return false;
	}
	$own = (string) ( $r['club_or_owner'] ?? '' );
	if ( '' === trim( $own ) || preg_match( '~consortium|controlled by|leased~i', $own ) || preg_match( '~\swith\s|/~i', preg_replace( '/\([^()]*\)/', '', $own ) ) ) {
		return false;
	}
	if ( preg_match( '/chelmer\s*(&|and)\s*blackwater/i', (string) ( $r['post_title'] ?? '' ) ) ) {
		return false;
	}
	if ( preg_match( '/shared with|jointly (run|managed|controlled|leased)|joint water|run jointly/i', ( $r['membership_notes'] ?? '' ) . ' ' . ( $r['price_notes'] ?? '' ) ) ) {
		return false;
	}
	return '' !== ukfd_club_host( $r['website'] ?? '' );
}

/** Short name for the link: drops a trailing "(Club)" part, e.g. "Ackers Pit (Warrington AA)" -> "Ackers Pit". */
function ukfd_club_short( $t ) {
	$s = trim( preg_replace( '/\s*\([^()]*\)\s*$/', '', (string) $t ) );
	return '' !== $s ? $s : (string) $t;
}

function ukfd_club_groups() {
	$c = get_transient( UKFD_CLUB_TKEY );
	if ( is_array( $c ) ) {
		return $c;
	}
	global $wpdb;
	$t    = $wpdb->prefix . 'geodir_gd_place_detail';
	$rows = $wpdb->get_results( "SELECT d.post_id, p.post_title, d.club_or_owner, d.website, d.venue_type, d.booking_type, d.post_tags, d.membership_notes, d.price_notes, d.latitude, d.longitude FROM $t d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'", ARRAY_A ); // phpcs:ignore
	$skip = ukfd_club_skip_posts();
	$sg   = ukfd_club_skip_groups();
	$g    = array();
	foreach ( (array) $rows as $r ) {
		$id = (int) $r['post_id'];
		if ( isset( $skip[ $id ] ) || ! ukfd_club_eligible( $r ) ) {
			continue;
		}
		$k = ukfd_club_host( $r['website'] ) . '|' . ukfd_club_norm( $r['club_or_owner'] );
		if ( isset( $sg[ $k ] ) ) {
			continue;
		}
		$g[ $k ][ $id ] = array( ukfd_club_short( $r['post_title'] ), (float) $r['latitude'], (float) $r['longitude'] );
	}
	$out = array( 'by' => array(), 'g' => array() );
	$gi  = 0;
	foreach ( $g as $k => $members ) {
		if ( count( $members ) < 2 ) {
			continue;
		}
		_prime_post_caches( array_keys( $members ), false, false );
		foreach ( $members as $id => $m ) {
			$members[ $id ][] = get_permalink( $id );
			$out['by'][ $id ] = $gi;
		}
		$out['g'][ $gi ] = array( 'k' => $k, 'm' => $members );
		$gi++;
	}
	set_transient( UKFD_CLUB_TKEY, $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

function ukfd_club_flush() {
	delete_transient( UKFD_CLUB_TKEY );
	delete_transient( 'ukfd_club_sidx_v1' ); // 1.5.47 club search index
	delete_transient( 'ukfd_sidx_sig' );
}
foreach ( array( 'save_post_gd_place', 'deleted_post', 'trashed_post', 'untrashed_post', 'transition_post_status', 'geodir_post_saved' ) as $ukfd_h ) {
	add_action( $ukfd_h, 'ukfd_club_flush' );
}
unset( $ukfd_h );

/** Other venues on this venue's membership, nearest first: array of [name, url, miles]. */
function ukfd_club_others( $r ) {
	$id = (int) ( $r['post_id'] ?? 0 );
	if ( ! $id || ! ukfd_club_eligible( $r ) ) {
		return array();
	}
	$c = ukfd_club_groups();
	if ( ! isset( $c['by'][ $id ] ) ) {
		return array();
	}
	$lat = (float) $r['latitude'];
	$lng = (float) $r['longitude'];
	$o   = array();
	foreach ( $c['g'][ $c['by'][ $id ] ]['m'] as $oid => $m ) {
		if ( $oid === $id || ( function_exists( 'ukfd_il_noindex_ids' ) && ukfd_il_on() && isset( ukfd_il_noindex_ids()[ (int) $oid ] ) ) ) { // 1.6.69.5: no noindexed waters
			continue;
		}
		$dl  = deg2rad( $m[1] - $lat );
		$dn  = deg2rad( $m[2] - $lng );
		$a   = sin( $dl / 2 ) ** 2 + cos( deg2rad( $lat ) ) * cos( deg2rad( $m[1] ) ) * sin( $dn / 2 ) ** 2;
		$o[] = array( $m[0], $m[3], 3958.8 * 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) ) );
	}
	usort( $o, function ( $x, $y ) {
		return $x[2] <=> $y[2];
	} );
	return $o;
}

/** The compact line; '' when the club has no other published venue on the site. */
function ukfd_club_also_html( $r ) {
	$o = ukfd_club_others( $r );
	if ( ! $o ) {
		return '';
	}
	$more = count( $o ) > 6 ? count( $o ) - 5 : 0;
	$show = $more ? array_slice( $o, 0, 5 ) : $o;
	$l    = array();
	foreach ( $show as $x ) {
		$l[] = '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>';
	}
	// Names can contain commas and "and" ("Little Mill Pool, Cotebrook", "Westhorpe Lake and Ski Lake"), so a dot separates them.
	$sep = '<span class="uf-also-sep" aria-hidden="true"> · </span><span class="uf-sr">, </span>';
	// 1.5.45 (REVIEW-1544 NICE-6): "and N more" links to the club hub when there is one.
	$hub  = $more ? ukfd_club_hub_url( $r['club_or_owner'] ?? '' ) : '';
	$hub  = ( $hub && isset( ukfd_club_hub_index()[ ukfd_club_slug_from_name( $r['club_or_owner'] ?? '' ) ] ) ) ? $hub : '';
	$txt  = implode( $sep, $l ) . ( $more ? ' <span class="uf-also-more">' . ( $hub ? '<a href="' . esc_url( $hub ) . '">and ' . $more . ' more</a>' : 'and ' . $more . ' more' ) . '</span>' : '' );
	// 1.5.45 (REVIEW-1544 SHOULD-1): "on this membership" only where the club's official site says one membership covers its waters.
	$lab  = ukfd_club_membership_confirmed( $r['club_or_owner'] ?? '' ) ? 'Also on this membership:' : 'Also run by this club:';
	$html = '<p class="uf-also">' . ukfd_icon( 'user' ) . '<span><b>' . $lab . '</b> ' . $txt . '</span></p>';
	return apply_filters( 'ukfd_club_also_after', $html, $r );
}

/**
 * 1.5.45 (REVIEW-1544 SHOULD-1): true only when the club's official site was read and states directly that one
 * membership covers its waters (option ukfd_club_membership_confirmed: hub slug => source). Never derived from text.
 */
function ukfd_club_membership_confirmed( $club_or_slug ) {
	$slug = (string) $club_or_slug;
	if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
		$slug = ukfd_club_slug_from_name( $slug );
	}
	$c = (array) get_option( 'ukfd_club_membership_confirmed', array() );
	return '' !== $slug && isset( $c[ $slug ] );
}

/* ========== Club hub pages (/club/{slug}/) — 1.5.40 ==========
 * Light hubs for clubs with 2+ published waters on the same membership group.
 * Slug is from club_or_owner; grouping reuses ukfd_club_groups().
 */

function ukfd_club_slug_from_name( $name ) {
	return sanitize_title( ukfd_club_norm( $name ) );
}

/** Map slug => group index for hubs (2+ waters). */
function ukfd_club_hub_index() {
	static $idx = null;
	if ( null !== $idx ) {
		return $idx;
	}
	$idx = array();
	$c   = ukfd_club_groups();
	foreach ( $c['g'] as $gi => $g ) {
		$parts = explode( '|', $g['k'], 2 );
		$name  = $parts[1] ?? '';
		if ( '' === $name || count( $g['m'] ) < 2 ) {
			continue;
		}
		// Prefer display name from first member's club_or_owner.
		$slug = ukfd_club_slug_from_name( $name );
		if ( ! $slug ) {
			continue;
		}
		$idx[ $slug ] = $gi;
	}
	return $idx;
}

function ukfd_club_hub_url( $club_or_owner ) {
	$slug = ukfd_club_slug_from_name( $club_or_owner );
	return $slug ? home_url( user_trailingslashit( 'club/' . $slug ) ) : '';
}

add_action( 'init', function () {
	add_rewrite_rule( '^club/([^/]+)/?$', 'index.php?ukfd_club=$matches[1]', 'top' );
}, 20 );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'ukfd_club';
	return $vars;
} );

add_action( 'template_redirect', function () {
	$slug = get_query_var( 'ukfd_club' );
	if ( ! $slug ) {
		return;
	}
	$idx = ukfd_club_hub_index();
	if ( ! isset( $idx[ $slug ] ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_query_template( '404' );
		exit;
	}
	status_header( 200 );
	nocache_headers();
	$gi = $idx[ $slug ];
	$html = ukfd_render_club_hub( $gi, $slug );
	// FSE chrome: header + footer blocks.
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . $html . '</main>';
	$out .= do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
	echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-club-hub' ) ) ) . '">';
	wp_body_open();
	echo $out;
	wp_footer();
	echo '</body></html>';
	exit;
}, 11 ); // 1.6.69.8: after Site Kit register_tag (priority 10)

add_action( 'wp', function () {
	if ( ! get_query_var( 'ukfd_club' ) ) {
		return;
	}
	add_filter( 'pre_get_document_title', function () {
		$slug = get_query_var( 'ukfd_club' );
		$idx  = ukfd_club_hub_index();
		if ( ! isset( $idx[ $slug ] ) ) {
			return 'Club not found';
		}
		$c    = ukfd_club_groups();
		$name = ukfd_club_hub_display_name( $idx[ $slug ] );
		return ukfd_club_hub_title( $name );
	}, 2000 );
	// 1.6.67 (5 Nov 2026): virtual page with no post, so Yoast fell back to /blog/ for canonical, og:url and schema.
	// Ours only, never two (same as /learn/, /games/, /quizzes/).
	$ukfd_club_self = home_url( user_trailingslashit( 'club/' . sanitize_title( get_query_var( 'ukfd_club' ) ) ) );
	add_filter( 'wpseo_canonical', '__return_false', 200 );
	add_filter( 'wpseo_metadesc', '__return_false', 100 );
	add_filter( 'wpseo_json_ld_output', '__return_false', 100 );
	add_filter( 'wpseo_opengraph_url', function () use ( $ukfd_club_self ) { return $ukfd_club_self; }, 200 );
	add_filter( 'wpseo_opengraph_type', function () { return 'website'; }, 100 );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () {
		$slug = get_query_var( 'ukfd_club' );
		$idx  = ukfd_club_hub_index();
		if ( ! isset( $idx[ $slug ] ) ) {
			return;
		}
		$c     = ukfd_club_groups();
		$gi    = $idx[ $slug ];
		$n     = count( function_exists( 'ukfd_il_region_ids' ) ? ukfd_il_region_ids( array_map( 'intval', array_keys( $c['g'][ $gi ]['m'] ) ) ) : $c['g'][ $gi ]['m'] ); // 1.6.69.5
		$name  = ukfd_club_hub_display_name( $gi );
		$desc  = ukfd_club_membership_confirmed( $slug )
			? sprintf( '%s fishing %s listed for %s. One club membership covers %s.', number_format_i18n( $n ), 1 === $n ? 'water' : 'waters', $name, 1 === $n ? 'it' : 'all of them' )
			: sprintf( '%s fishing %s listed for %s. One membership covers %s where the club says so.', number_format_i18n( $n ), 1 === $n ? 'water' : 'waters', $name, 1 === $n ? 'it' : 'these waters' );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( home_url( user_trailingslashit( 'club/' . $slug ) ) ) );
		$items = array();
		$pos   = 0;
		$ids   = array_map( 'intval', array_keys( $c['g'][ $gi ]['m'] ) );
		$ids   = function_exists( 'ukfd_il_region_ids' ) ? ukfd_il_region_ids( $ids ) : $ids; // 1.6.69.5: no noindexed waters
		$named = array();
		foreach ( $ids as $vid ) {
			$named[ $vid ] = html_entity_decode( get_the_title( $vid ), ENT_QUOTES );
		}
		asort( $named, SORT_NATURAL | SORT_FLAG_CASE );
		foreach ( $named as $vid => $vt ) {
			$items[] = array( '@type' => 'ListItem', 'position' => ++$pos, 'url' => get_permalink( $vid ), 'name' => $vt );
		}
		$hub = home_url( user_trailingslashit( 'club/' . $slug ) );
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Waters run by ' . $name, 'url' => $hub, 'numberOfItems' => $n, 'itemListElement' => $items ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		$il_bl = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Venues', 'item' => function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : ukfd_places_url() ), // 1.6.69.5
		);
		$il_cc = function_exists( 'ukfd_il_club_county' ) ? ukfd_il_club_county( $ids ) : null; // 1.6.69.5: county when all waters are in one county
		if ( $il_cc ) {
			$il_bl[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $il_cc[0], 'item' => $il_cc[1] );
		}
		$il_bl[] = array( '@type' => 'ListItem', 'position' => count( $il_bl ) + 1, 'name' => $name );
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $il_bl ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}, 3 );
	add_action( 'wp_enqueue_scripts', function () {
		ukfd_enqueue_js( 'ukfd-listings', 'assets/js/listings.js', array( 'ukfd' ) );
	}, 30 );
} );

/**
 * Club hub <title>, kept to 70 characters where possible:
 * full name + "| Club waters", then the short name (bracketed part dropped), then without "| Club waters".
 */
function ukfd_club_hub_title( $name ) {
	$site  = ukfd_site_name();
	$name  = trim( (string) $name );
	$short = trim( (string) preg_replace( '/\s*\([^)]*\)\s*/', ' ', $name ) );
	$short = '' !== $short ? $short : $name;
	$cands = array(
		$name . ' | Club waters | ' . $site,
		$short . ' | Club waters | ' . $site,
		$name . ' | ' . $site,
		$short . ' | ' . $site,
	);
	foreach ( $cands as $t ) {
		if ( mb_strlen( html_entity_decode( $t, ENT_QUOTES ) ) <= 60 ) { // 1.6.32: 60 (was 70, then cut by the 60 cap: 'Ramsbottom Angling Association | Club… |')
			return $t;
		}
	}
	$room = max( 20, 70 - mb_strlen( ' | ' . $site ) - 1 );
	return rtrim( mb_substr( $short, 0, $room ) ) . '… | ' . $site;
}

function ukfd_club_hub_display_name( $gi ) {
	$c = ukfd_club_groups();
	$m = $c['g'][ $gi ]['m'] ?? array();
	if ( ! $m ) {
		return 'Club';
	}
	$id = (int) array_key_first( $m );
	$r  = (array) geodir_get_post_info( $id );
	$n  = trim( (string) ( $r['club_or_owner'] ?? '' ) );
	return '' !== $n ? $n : 'Club';
}

function ukfd_render_club_hub( $gi, $slug ) {
	global $wpdb;
	$c     = ukfd_club_groups();
	$g     = $c['g'][ $gi ];
	$ids   = array_map( 'intval', array_keys( $g['m'] ) );
	$ids   = function_exists( 'ukfd_il_region_ids' ) ? ukfd_il_region_ids( $ids ) : $ids; // 1.6.69.5: no noindexed waters
	$name  = ukfd_club_hub_display_name( $gi );
	$total = count( $ids );
	$t     = ukfd_table();
	$rows  = array();
	if ( $ids ) {
		$res = $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content FROM ' . $t . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', $ids ) . ') ORDER BY p.post_title ASC', ARRAY_A );
		foreach ( $res as $r ) {
			$rows[ (int) $r['post_id'] ] = $r;
		}
	}
	$card_ctx = array( 'f' => array(), 'loc' => false, 'lat' => null, 'lon' => null, 'dist' => 0 );
	$cards    = '';
	$pnum     = array();
	$n        = 0;
	$ordered  = array();
	foreach ( $rows as $id => $r ) {
		$ordered[] = $id;
	}
	// Prefer title order already from SQL
	foreach ( $ordered as $id ) {
		$n++;
		$pnum[ $id ] = $n;
		$cards      .= ukfd_result_card( $rows[ $id ], $n, $card_ctx );
	}
	$web = '';
	$mem = '';
	foreach ( $ordered as $oid ) {
		$mu = trim( (string) ( $rows[ $oid ]['membership_url'] ?? '' ) );
		if ( '' === $mem && '' !== $mu && ukfd_url_ok( $mu ) ) {
			$mem = $mu;
		}
		$wu = trim( (string) ( $rows[ $oid ]['website'] ?? '' ) );
		if ( '' === $web && '' !== $wu && ukfd_url_ok( $wu ) ) {
			$web = $wu;
		}
	}
	$cta_url = '' !== $mem ? $mem : $web;
	$cta_lab = '' !== $mem ? 'Membership / join the club' : 'Official club website';
	// 1.5.45 (REVIEW-1544 SHOULD-1): firm wording only for clubs whose official site was read and states directly that one
	// membership covers its waters (option ukfd_club_membership_confirmed). No automatic derivation from stored text.
	$dayn = 0;
	foreach ( $ordered as $oid ) {
		if ( in_array( $rows[ $oid ]['booking_type'] ?? '', array( 'walk_up', 'prebook' ), true ) ) {
			$dayn++;
		}
	}
	// 1.5.59: also firm when every listed water is the same club and members_only (no day-ticket waters).
	$all_mo = $total > 0 && 0 === $dayn;
	if ( $all_mo ) {
		foreach ( $ordered as $oid ) {
			if ( 'members_only' !== ( $rows[ $oid ]['booking_type'] ?? '' ) ) {
				$all_mo = false;
				break;
			}
		}
	}
	if ( ukfd_club_membership_confirmed( $slug ) || $all_mo ) {
		$intro_cover = 'One ' . $name . ' membership covers all of them.';
		if ( $dayn ) {
			$intro_cover .= ' Non-members can buy day tickets on ' . ( $dayn === $total ? 'all of them' : number_format_i18n( $dayn ) . ' of them' ) . '.';
		} elseif ( $all_mo ) {
			$intro_cover .= ' These waters are members only.';
		}
	} else {
		$intro_cover = 'Where the club says so, one membership covers these waters.';
	}
	$bc = array(
		'<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>',
		'<a href="' . esc_url( function_exists( 'ukfd_il_venues_crumb_url' ) ? ukfd_il_venues_crumb_url() : ukfd_places_url() ) . '">Venues</a>', // 1.6.69.5
	);
	$il_cc = function_exists( 'ukfd_il_club_county' ) ? ukfd_il_club_county( $ids ) : null; // 1.6.69.5: county when all waters are in one county
	if ( $il_cc ) {
		$bc[] = '<a href="' . esc_url( $il_cc[1] ) . '">' . esc_html( $il_cc[0] ) . '</a>';
	}
	$bc[] = '<span aria-current="page">' . esc_html( $name ) . '</span>';
	$mapdata = array(
		'ids'    => $ordered,
		'page'   => (object) $pnum,
		'center' => null,
		'radius' => null,
		'q'      => '', // set below: points fetched by exact venue ids (cross-county)
	);
	$mapdata['q'] = 'ids=' . implode( ',', $ordered );
	$mapdata['hub'] = 1;

	ob_start();
	?>
<div class="uf uf-list-page uf-club-page">
	<div class="uf-wrap">
		<nav class="uf-crumb" aria-label="Breadcrumb"><?php echo implode( ' <span aria-hidden="true">›</span> ', $bc ); // phpcs:ignore ?></nav>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( 'user' ); ?></span><h1><?php echo esc_html( $name ); ?></h1></div>
		<p class="uf-intro">We list <b><?php echo esc_html( ukfd_venues( $total ) ); ?></b> for this club. <?php echo esc_html( $intro_cover ); ?></p>
		<?php if ( $cta_url ) : ?>
		<p class="uf-club-off"><a class="uf-btn uf-btn-join" href="<?php echo esc_url( $cta_url ); ?>" rel="noopener" target="_blank"><?php echo ukfd_icon( 'user' ); ?><?php echo esc_html( $cta_lab ); ?><span class="uf-sr"> (opens in a new tab)</span></a></p>
		<?php endif; ?>
		<p class="uf-count" id="uf-club-count"><b><?php echo esc_html( ukfd_venues( $total ) ); ?></b></p>
		<p class="uf-skipmap"><a href="#uf-club-list">Skip map · waters list</a></p>
		<aside class="uf-loc-mapwrap" aria-label="Map of club waters">
			<p class="uf-loc-mapcap">Map of waters run by <?php echo esc_html( $name ); ?></p>
			<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
			<div class="uf-key" id="uf-key" hidden><span><i class="k1"></i>Club waters (numbered as in the list)</span></div>
			<div class="uf-lmap uf-loc-map" data-uf-lmap>
				<p class="uf-map-ph">Map loads here.</p>
			</div>
		</aside>
		<div id="uf-club-list" class="uf-loc-list" tabindex="-1">
			<h2>Waters (<?php echo esc_html( number_format_i18n( $total ) ); ?>)</h2>
			<?php if ( $cards ) : ?>
			<ol class="uf-list" aria-labelledby="uf-club-count"><?php echo $cards; // phpcs:ignore ?></ol>
			<?php endif; ?>
		</div>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

/** Link to club hub from the Also-on-this-membership line when a hub exists. */
add_filter( 'ukfd_club_also_after', function ( $html, $r ) {
	$url = ukfd_club_hub_url( $r['club_or_owner'] ?? '' );
	if ( ! $url || count( ukfd_club_others( $r ) ) < 1 ) {
		return $html;
	}
	$il_gi = ukfd_club_hub_index()[ ukfd_club_slug_from_name( $r['club_or_owner'] ?? '' ) ] ?? null; // 1.6.69.5: anchor is the club's name
	$il_nm = null !== $il_gi ? ukfd_club_hub_display_name( $il_gi ) : '';
	return $html . ( '' !== $il_nm ? ' <span class="uf-club-hub-link">All waters for <a href="' . esc_url( $url ) . '">' . esc_html( $il_nm ) . '</a></span>' : ' <a class="uf-club-hub-link" href="' . esc_url( $url ) . '">All waters for this club</a>' );
}, 10, 2 );


/** Old venue slug → new slug redirects (club splits). */
add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	// 1.5.42: GeoDirectory's location rule ^places/([^/]*)/?$ (post_type=gd_place&country=…) matches any unknown
	// /places/{slug}/ first, so WordPress never gets a `name` query var and core wp_old_slug_redirect() never runs.
	// Handle both the explicit map and _wp_old_slug here, always resolving to the post's *current* slug (one hop).
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 0 !== strpos( $path, 'places/' ) ) {
		return;
	}
	$slug = sanitize_title( trim( explode( '/', substr( $path, strlen( 'places/' ) ) )[0] ) );
	if ( '' === $slug ) {
		return;
	}
	$map = (array) get_option( 'ukfd_slug_redirects', array() );
	$pid = 0;
	// 1.5.45 (REVIEW-1544 SHOULD-4): old slugs of combined-club listings go to the club hub (target "club:{hub slug}"), one hop.
	if ( isset( $map[ $slug ] ) && 0 === strpos( (string) $map[ $slug ], 'club:' ) ) {
		$hs = substr( (string) $map[ $slug ], 5 );
		if ( isset( ukfd_club_hub_index()[ $hs ] ) ) {
			wp_safe_redirect( home_url( user_trailingslashit( 'club/' . $hs ) ), 301 );
			exit;
		}
		unset( $map[ $slug ] ); // hub gone: fall back to _wp_old_slug below
	}
	if ( isset( $map[ $slug ] ) ) {
		$tgt = $map[ $slug ];
		$pid = is_numeric( $tgt ) ? (int) $tgt : 0;
		if ( ! $pid ) {
			$po  = get_page_by_path( (string) $tgt, OBJECT, 'gd_place' );
			$pid = $po ? (int) $po->ID : 0;
		}
	} elseif ( 2 === count( explode( '/', $path ) ) && ! get_page_by_path( $slug, OBJECT, 'gd_place' ) ) { // single segment, not a live listing
		$pid = ukfd_old_slug_post( $slug );
	}
	if ( $pid && 'publish' === get_post_status( $pid ) ) {
		$cur = get_post_field( 'post_name', $pid );
		if ( $cur && $cur !== $slug ) {
			wp_safe_redirect( get_permalink( $pid ), 301 );
			exit;
		}
	}
}, 1 );

/** Published gd_place whose _wp_old_slug matches (latest first), or 0. 1.5.42 */
function ukfd_old_slug_post( $slug ) {
	global $wpdb;
	static $memo = array();
	if ( ! isset( $memo[ $slug ] ) ) {
		$memo[ $slug ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_wp_old_slug' AND m.meta_value = %s AND p.post_type = 'gd_place' AND p.post_status = 'publish' ORDER BY m.meta_id DESC LIMIT 1", $slug ) );
	}
	return $memo[ $slug ];
}
