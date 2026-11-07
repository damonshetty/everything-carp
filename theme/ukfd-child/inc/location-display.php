<?php
/**
 * 1.6.71: location list labels, night-filter counts, guide scope wording and location WebPage identity.
 * Counts follow the public ?night=yes rule (ukfd_night_where). No venue is hardcoded.
 */
defined( 'ABSPATH' ) || exit;

/**
 * How many names to print, and how many are "N more", from one eligible count.
 * shown + more always equals $eligible. $eligible is the headline / filter set, not every stored Yes.
 *
 * @return array{0:int,1:int}
 */
function ukfd_night_breakdown( $eligible, $limit = 5 ) {
	$eligible = max( 0, (int) $eligible );
	$shown    = min( max( 0, (int) $limit ), $eligible );
	return array( $shown, $eligible - $shown );
}

/**
 * Same venues as ukfd_night_where(): night_fishing_filter Yes, not Membership closed, Syndicate or Residents only.
 * A members-only booking type without those tags stays in, because the filter does too.
 */
function ukfd_row_in_night_filter( $r ) {
	if ( 'Yes' !== trim( (string) ( $r['night_fishing_filter'] ?? '' ) ) ) {
		return false;
	}
	$tags = array_map( 'trim', explode( ',', (string) ( $r['post_tags'] ?? '' ) ) );
	return ! array_intersect( array( 'Membership closed', 'Syndicate', 'Residents only' ), $tags );
}

/**
 * Rows in the county night line and in the name list under it.
 * Same rule as the night filter, and hidden trout are left out, as they are on /places/.
 * Members-only nights stay in. A stored Yes that the filter already omits is not added back.
 */
function ukfd_night_hub_row( $r ) {
	if ( ! ukfd_row_in_night_filter( $r ) ) {
		return false;
	}
	if ( function_exists( 'ukfd_ix_trout_ids' ) && in_array( (int) ( $r['post_id'] ?? 0 ), array_map( 'intval', (array) ukfd_ix_trout_ids() ), true ) ) {
		return false;
	}
	return true;
}

/**
 * Page number and page count for a location hub. Page 2 stays page 2.
 * A country hub is one page. A page past the end is page 1, matching the existing canonical clamp.
 *
 * @return array{0:int,1:int} [ page, pages ]
 */
function ukfd_location_page_num( $type, $total, $pg ) {
	$pg = max( 1, (int) $pg );
	$n  = 'country' === (string) $type ? 1 : (int) ceil( max( 0, (int) $total ) / 10 );
	if ( $n < 1 ) {
		$n = 1;
	}
	if ( $pg > $n ) {
		$pg = 1;
	}
	return array( $pg, $n );
}

/**
 * Button label for the venue list. "View all" only when this page shows every venue.
 * A paginated list returns '' so the page numbers are the control.
 */
function ukfd_location_list_label( $total, $pages ) {
	$total = (int) $total;
	if ( (int) $pages <= 1 ) {
		return 1 === $total ? 'View the 1 venue' : 'View all ' . $total . ' venues';
	}
	return '';
}

/** Night filter on the /places/ twin. /location/ ignores ?night= and would list every venue. */
function ukfd_night_filter_path( $location_url ) {
	$u = str_replace( '/location/', '/places/', (string) $location_url );
	if ( preg_match( '/(?:\?|&)night=/', $u ) ) {
		return $u;
	}
	return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . 'night=yes';
}

/** County page sentence: the carp day-ticket guide is a narrower list than every day ticket in the county. */
function ukfd_county_guide_scope( $county ) {
	return 'That guide is carp venues with a public day ticket. This page lists every venue in ' . trim( (string) $county ) . ', so its day tickets can include other species.';
}

/** Guide sentence: the county page is the broader list. The two counts are not the same list. */
function ukfd_guide_county_scope( $county ) {
	return 'The county page lists every fishing venue in ' . trim( (string) $county ) . '. Its day tickets include species other than carp, so that count is not this guide.';
}

/**
 * Give a Yoast WebPage the location page's own URL and name.
 * Other types are unchanged. No rating or extra fields are added.
 */
function ukfd_location_schema_webpage( $piece, $url, $name ) {
	if ( ! is_array( $piece ) ) {
		return $piece;
	}
	$t = $piece['@type'] ?? '';
	$types = is_array( $t ) ? $t : array( $t );
	if ( ! in_array( 'WebPage', $types, true ) ) {
		return $piece;
	}
	$piece['url']  = (string) $url;
	$piece['@id']  = (string) $url . '#webpage';
	$piece['name'] = (string) $name;
	return $piece;
}
