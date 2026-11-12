<?php
/**
 * 1.5.68 GUIDES (approved by Damon 8 Oct 2026): factual "guide" lists at /guides/ and /guides/{slug}/.
 *
 * Every guide is a fixed rule on stored venue fields, never an opinion:
 *  - the same SQL as the venue search filters (ukfd_filter_sql(): ?ticket=day, ?species=carp, ?night=yes, ?le10=yes, ?fac[], ?acc, ?spec, ?book, ?county),
 *  - plus, for city guides, a straight-line distance from a fixed city-centre point to the venue's map pin
 *    (approximate pins, pin_source osm_approximate, are left out of distance guides),
 *  - plus, for the "no close season" guide, a close_season text that starts "No close season" / "Open all year".
 * Venues we list as closed (ukfd_closure_info scope full), syndicates, residents-only waters and clubs not taking members
 * (ukfd_membership_status) are always left out. A guide is published only when at least UKFD_GUIDE_MIN venues qualify;
 * otherwise its URL is a 404 and it is not in the index, sitemap or llms.txt.
 * No "best", ratings or rankings: order is a stated fact (cheapest listed price, distance, or A–Z).
 * The site-wide pre-launch noindex (blog_public = 0, wp_robots) applies to these pages like every other page.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_GUIDE_PER_COUNTY = 3; // 1.6.36
const UKFD_GUIDE_LD_MAX     = 50; // 1.6.36

if ( ! defined( 'UKFD_GUIDE_MIN' ) ) {
	define( 'UKFD_GUIDE_MIN', 5 );
}

/** City-centre points for the distance guides (postcodes.io place centroids, the site's own geocoder; rounded). */
function ukfd_guide_cities() {
	return array(
		'london'     => array( 'London', 51.5074, -0.1277 ),
		'birmingham' => array( 'Birmingham', 52.4793, -1.9029 ),
		'manchester' => array( 'Manchester', 53.4789, -2.2453 ),
		'liverpool'  => array( 'Liverpool', 53.4093, -2.9785 ),
		'leeds'      => array( 'Leeds', 53.8007, -1.5503 ),
		'sheffield'  => array( 'Sheffield', 53.3825, -1.4685 ),
		'bristol'    => array( 'Bristol', 51.4531, -2.6010 ),
		'nottingham' => array( 'Nottingham', 52.9562, -1.1512 ),
		'leicester'  => array( 'Leicester', 52.6336, -1.1335 ),
		'cardiff'    => array( 'Cardiff', 51.4800, -3.1769 ),
	);
}

/** Guide groups for the index page, in display order. */
function ukfd_guide_groups() {
	return array(
		'county-day'   => 'Day ticket carp fishing by county',
		'county-night' => 'Carp night fishing by county',
		'county-le10'  => 'Day tickets for £10 or less',
		'city'         => 'Closest carp fishing to big cities',
		'city-fac'     => 'Toilets and parking near big cities',
		'feature'      => 'Carp fishing by feature',
	);
}

/** All candidate guides (published only if they qualify, see ukfd_guides()). slug => definition. */
function ukfd_guide_defs() {
	static $d = null;
	if ( null !== $d ) {
		return $d;
	}
	$d = array();
	foreach ( array( 'Kent', 'Devon', 'Shropshire', 'Essex', 'Lincolnshire', 'Cheshire', 'Somerset', 'Lancashire', 'Hampshire', 'Buckinghamshire', 'Staffordshire', 'Nottinghamshire' ) as $co ) {
		$d[ 'day-ticket-carp-fishing-' . sanitize_title( $co ) ] = array(
			'group' => 'county-day',
			'title' => 'Day ticket carp fishing in ' . $co,
			'area'  => $co,
			'f'     => array( 'ticket' => 'day', 'species' => 'carp', 'county' => $co ),
			'sort'  => 'day',
		);
	}
	$d['day-ticket-carp-fishing-yorkshire'] = array(
		'group'    => 'county-day',
		'title'    => 'Day ticket carp fishing in Yorkshire',
		'area'     => 'Yorkshire',
		'f'        => array( 'ticket' => 'day', 'species' => 'carp' ),
		'counties' => array( 'North Yorkshire', 'West Yorkshire', 'South Yorkshire', 'East Riding of Yorkshire' ),
		'sort'     => 'day',
	);
	foreach ( array( 'Essex', 'Cheshire', 'Kent', 'Surrey', 'Shropshire', 'Berkshire' ) as $co ) {
		$d[ 'carp-night-fishing-' . sanitize_title( $co ) ] = array(
			'group' => 'county-night',
			'title' => 'Carp night fishing in ' . $co,
			'area'  => $co,
			'f'     => array( 'night' => 'yes', 'species' => 'carp', 'county' => $co ),
			'sort'  => 'night',
		);
	}
	foreach ( array( 'Lincolnshire', 'Buckinghamshire', 'Lancashire', 'Cheshire' ) as $co ) {
		$d[ 'day-tickets-10-pounds-or-less-' . sanitize_title( $co ) ] = array(
			'group' => 'county-le10',
			'title' => 'Day tickets for £10 or less in ' . $co,
			'area'  => $co,
			'f'     => array( 'le10' => 'yes', 'county' => $co ),
			'sort'  => 'day',
		);
	}
	// 1.6.35 GUIDES (Damon): three UK-wide guides, venues grouped by county. Intro and tips are general angling advice only.
	$d['carp-night-fishing'] = array(
		'group'    => 'feature',
		'title'    => 'Carp night fishing in the UK by county',
		'stitles'  => array( 'Carp night fishing' ),
		'f'        => array( 'night' => 'yes', 'species' => 'carp' ),
		'sort'     => 'night',
		'bycounty' => 1,
		'what'     => 'carp waters across the UK where the venue says night fishing is allowed, grouped by county',
		'tips'     => array(
			'Book ahead: many waters limit how many anglers can stay overnight, and some only allow nights at weekends or by arrangement.',
			'Check the venue\'s own rules on arrival and leaving times, minimum session length, bivvies, bait boats and fires before you go.',
			'Set up while it is still light so you know your swim, margins and any snags before dark.',
			'Take a head torch with a red-light setting, warm layers and a waterproof, even in summer. Nights by the water get cold.',
			'Use an unhooking mat, a large landing net and fish care kit. Keep carp in the water or on the mat, never on the bank.',
			'Keep noise and lights down after dark. Other anglers may be sleeping and bright lights spook fish in the margins.',
			'Tell someone where you are fishing and when you expect to be back, and keep your phone charged.',
		),
	);
	$d['day-ticket-carp-waters'] = array(
		'group'    => 'feature',
		'title'    => 'Day ticket carp waters in the UK by county',
		'stitles'  => array( 'Day ticket carp waters' ),
		'f'        => array( 'ticket' => 'day', 'species' => 'carp' ),
		'sort'     => 'day',
		'bycounty' => 1,
		'what'     => 'carp waters across the UK that sell day tickets to the public, grouped by county',
		'tips'     => array(
			'Check how tickets are sold: some waters take payment on the bank, others need you to book or pay online before you arrive.',
			'You need a valid rod licence for England and Wales (from the Environment Agency or Natural Resources Wales) as well as the day ticket.',
			'Read the venue\'s rules first: many set limits on rods, hook sizes, bait, nets and keepnets.',
			'Arrive early on busy days. The best swims on popular day ticket waters often go first thing.',
			'Bring an unhooking mat and a suitably sized landing net. Many fisheries insist on them.',
			'Take all your litter home, and leave the swim tidier than you found it.',
		),
	);
	$d['club-carp-waters'] = array(
		'group'    => 'feature',
		'title'    => 'Club and syndicate carp waters in the UK',
		'stitles'  => array( 'Club and syndicate carp waters' ),
		'f'        => array( 'ticket' => 'members', 'species' => 'carp' ),
		'sort'     => 'az',
		'bycounty' => 1,
		'what'     => 'members-only club and syndicate carp waters across the UK, grouped by county',
		'tips'     => array(
			'Membership usually runs for a season. Check when each club opens applications, as some have waiting lists.',
			'Syndicates often limit numbers and may ask for references, an interview or a work party commitment.',
			'Ask what the membership covers: some clubs give access to several waters, others to one lake only.',
			'You still need a valid rod licence for England and Wales on top of any club membership.',
			'Learn the club rules before your first visit, including guest rules, night fishing, bait and fish care.',
		),
	);
	foreach ( ukfd_guide_cities() as $cs => $c ) {
		$d[ 'closest-day-ticket-carp-fishing-' . $cs ] = array(
			'group' => 'city',
			'title' => 'Closest day ticket carp fishing to ' . $c[0],
			'area'  => $c[0],
			'f'     => array( 'ticket' => 'day', 'species' => 'carp' ),
			'geo'   => array( $c[1], $c[2], 25 ),
			'limit' => 15,
			'sort'  => 'dist',
		);
	}
	foreach ( array( 'birmingham', 'manchester', 'london', 'nottingham' ) as $cs ) {
		$c = ukfd_guide_cities()[ $cs ];
		$d[ 'carp-fishing-toilets-parking-near-' . $cs ] = array(
			'group' => 'city-fac',
			'title' => 'Carp fishing with toilets and parking near ' . $c[0],
			'area'  => $c[0],
			'f'     => array( 'species' => 'carp', 'fac' => array( 'parking', 'toilets' ) ),
			'geo'   => array( $c[1], $c[2], 25 ),
			'sort'  => 'dist',
		);
	}
	$d['carp-waters-open-all-year'] = array(
		'group'  => 'feature',
		'title'  => 'Carp waters open all year (no close season)',
		'stitles' => array( 'Carp waters open all year' ),
		'f'      => array( 'species' => 'carp' ),
		'extra'  => 'noclose',
		'what'   => 'carp waters whose own close-season wording says they have no close season or are open all year',
		'sort'   => 'az',
	);
	// 1.5.73 (Damon 11 Oct 2026): accommodation guide for "carp fishing holidays / lodges" searches. Same rule as the
	// "Places to stay" filter (?stay=yes): accommodation_types recorded = the venue's own source says you can stay on site.
	$d['carp-fishing-with-accommodation'] = array(
		'group' => 'feature',
		'title' => 'Carp fishing with accommodation: lodges, caravans and camping',
		'f'     => array( 'species' => 'carp', 'stay' => 'yes' ),
		'what'  => 'carp venues that say you can stay on site',
		'sort'  => 'az',
	);
	$d['carp-fishing-with-camping'] = array(
		'group' => 'feature',
		'title' => 'Carp fishing with camping or touring pitches',
		'stitles' => array( 'Carp lakes with camping or touring pitches' ), // 1.6.17: same rule and count as the Camping & caravans chip
		'f'     => array( 'species' => 'carp', 'camp' => 'yes' ),
		'what'  => 'carp venues that say you can pitch a tent or bring a touring caravan on site',
		'sort'  => 'day',
	);
	// 1.6.17: carp-fishing-with-lodges (lodges word only, 46) removed; it 301s to carp-fishing-lodges-cabins-cottages (one count everywhere).
	// 1.5.75 (Damon 11 Oct 2026, "we need cabins and lodges during winter"): a roof over your head on site, not tents
	// or caravans. Stored accommodation_types has lodges (the venue's own source says lodges, log cabins, cabins, pods or
	// huts) OR cottages (holiday cottages / lets). Winter opening of the lodges is NOT a stored field yet (close_season is
	// blank for almost all of them), so the guide does not claim winter availability; see docs and the rule line.
	$d['carp-fishing-lodges-cabins-cottages'] = array(
		'group' => 'feature',
		'title' => 'Carp fishing with lodges, cabins or cottages on site',
		'f'     => array( 'species' => 'carp' ),
		'extra' => 'roof',
		'what'  => 'carp venues that say they have lodges, cabins or holiday cottages on site',
		'sort'  => 'az',
	);
	// 1.6.44 GUIDES (reviewer 1643): indexable pages for the homepage Glamping and Hot tub cards and the /venues/ River chip
	// (their filter URLs stay noindex). Same rules as the filters; intro wording is ours, built from counts only.
	$d['river-carp-fishing'] = array(
		'group'   => 'feature',
		'title'   => 'River carp fishing venues',
		'f'       => array( 'species' => 'carp', 'water' => 'river' ),
		'what'    => 'river carp stretches and weir pools',
		// 1.6.45 (REVIEW-1644): man-made channels and drains stay tagged River (filter and data unchanged) but are not in this guide.
		// 1.6.46 (REVIEW-1645): GOV.UK South East byelaws list the Lee Navigation under canals (close season upstream of Aqueduct Lock,
		// none downstream), so both Lee Navigation stretches leave this guide too (still tagged River; filter and data unchanged).
		'exclude' => array( 'lee-flood-relief-channel-waltons-walk-lee-valley-fisheries', 'river-welland-coronation-channel-spalding-peterborough-daa', 'white-kemp-sewer-cranbrook-dac', 'river-lee-navigation-tottenham-to-rammey-marsh-river-lea-ac', 'river-lee-navigation-towpath-fishery-ware-ac-hertford-ac' ),
		'later'   => array(),
		'intro'   => 'We list %s river %s where carp are among the species: stretches of natural rivers and the weir pools on them. Rivers in England and Wales have a statutory coarse fish close season, so check the dates on each venue page and the venue\'s own rules before you go.',
		'order'   => 'Commercial fisheries first, then A–Z by venue name.',
		'note'    => 'Why fewer than the River filter? The River filter shows all %s river waters we list, for any species, including navigations, flood relief channels and drains. This guide keeps only natural river stretches and weir pools that list carp, and leaves out venues we list as closed and syndicates or clubs not taking new members.',
		'sort'    => 'az',
	);
	$d['carp-fishing-glamping-pods'] = array(
		'group' => 'feature',
		'title' => 'Carp fishing with glamping and pods',
		'f'     => array( 'species' => 'carp', 'glamp' => 'yes' ),
		'what'  => 'carp venues with glamping pods, shepherd\'s huts, yurts or bell tents on site',
		'intro' => 'We list %s carp %s where you can book a ready-made bed by the water: a glamping pod, shepherd\'s hut, yurt or bell tent on site. Ask the venue which units are open for your dates and whether fishing is included.',
		'sort'  => 'az',
	);
	$d['carp-fishing-hot-tubs'] = array(
		'group' => 'feature',
		'title' => 'Carp fishing with hot tub accommodation',
		'f'     => array( 'species' => 'carp', 'acc' => array( 'hottub' ) ),
		'ids_fn' => 'ukfd_hl_ids_ht', // 1.6.62: the list is the venues whose own website confirms a hot tub (hot_tub + hot_tub_source); 'f' is only used for the "not confirmed" note
		'what'  => 'carp venues with a hot tub at a place to stay on site',
		'intro' => 'We list %s carp %s where at least one place to stay on site has a hot tub. Often not every lodge or pod has one, so check when you book.',
		'sort'  => 'az',
	);
	// Not in the starter set (too long for one page without pagination; split by region first if Damon wants them):
	// specimen carp waters with day tickets (137 venues), carp venues you can book online (88 venues).
	return $d;
}

/** SQL for the "no close season" feature: the venue's close-season text starts by saying there is none / open all year. */
function ukfd_guide_noclose_sql( $t ) {
	return " AND {$t}.close_season REGEXP '^(there is )?no close(d)? season( on our stillwaters)?( *[.;(]| *$)|^(lakes )?open all year'"
		. " AND {$t}.close_season NOT REGEXP 'close(d)? (from )?(march|15)'"; // e.g. "No Close Season Fishing - CLOSED March 15th - June 15th" means the opposite
}

/** SQL for the "roof" feature (1.5.75): accommodation_types includes lodges OR cottages (same stored words as ?acc=). */
function ukfd_guide_roof_sql( $t ) {
	return ' AND ' . ukfd_stay_group_sql( $t, 'roof' );
}

/* 1.6.16 STAY-SPLIT (Damon 20 Oct 2026, mockup): two clear stay groups instead of "Accommodation" + "Lodges & cabins".
   roof = "Lodges, cabins & B&B": a room or bed you book (lodges, cottages/holiday lets, B&B rooms, holiday park,
   shepherd's hut, static caravans to rent). camp = "Camping & caravans": the venue's own site says you can pitch a
   tent or bring a touring caravan / campervan (campsite, touring pitches, hook-ups). Bivvying on the bank is Night fishing. */
function ukfd_stay_groups() {
	return array(
		'roof' => array( 'lodges', 'cottages', 'rooms', 'holiday-park', 'shepherdshut', 'statics', 'pods', 'yurts' ), // 1.6.17: pods / yurts have a roof too
		'camp' => array( 'camping', 'caravans', 'hook-ups' ),
		'glamp' => array( 'pods', 'shepherdshut', 'yurts', 'bell-tents', 'glamping' ), // 1.6.17 GLAMP (Damon 21 Oct 2026): ready-made beds you book

	);
}
function ukfd_stay_group_sql( $t, $g ) {
	$n = $t ? "REPLACE(LOWER({$t}.accommodation_types), ' ', '')" : "REPLACE(LOWER(accommodation_types), ' ', '')";
	$o = array();
	foreach ( ukfd_stay_groups()[ $g ] as $w ) {
		$o[] = "FIND_IN_SET('{$w}', {$n}) > 0";
	}
	return '( ' . implode( ' OR ', $o ) . ' )';
}
function ukfd_stay_group_label( $g ) {
	$l = array( 'roof' => 'Lodges, cabins & B&B', 'camp' => 'Camping & caravans', 'glamp' => 'Glamping & pods' ); // 1.6.17
	return $l[ $g ] ?? $l['camp'];
}

/** Night ticket price shown on the card (same order as ukfd_price_rows: 24h, night, 48h), or null. */
function ukfd_guide_night_price( $r ) {
	if ( isset( $r['night_fishing'] ) && ! ukfd_night_ok( $r ) ) {
		return null; // 1.5.98
	}
	foreach ( array( 'night_24h', 'night_session', 'night_48h' ) as $k ) {
		if ( is_numeric( $r[ $k ] ?? '' ) && (float) $r[ $k ] > 0 ) {
			return (float) $r[ $k ];
		}
	}
	return null;
}

/** Run one guide: array( 'ids' => ordered ids, 'dist' => id => miles, 'pool' => matches before the limit, 'dropped' => left out as closed / not open to the public ). */
function ukfd_guide_run( $def ) {
	global $wpdb;
	$t     = 'd';
	$where = "p.post_status = 'publish'" . ( ! empty( $def['ids_fn'] ) && is_callable( $def['ids_fn'] ) ? ' AND d.post_id IN (' . implode( ',', array_map( 'intval', call_user_func( $def['ids_fn'] ) ) ?: array( 0 ) ) . ')' : ukfd_filter_sql( $def['f'], $t ) ); // 1.6.62 ids_fn
	if ( ! empty( $def['counties'] ) ) {
		$where .= ' AND d.county IN (' . implode( ',', array_map( function ( $c ) use ( $wpdb ) { return $wpdb->prepare( '%s', $c ); }, $def['counties'] ) ) . ')';
	}
	if ( 'noclose' === ( $def['extra'] ?? '' ) ) {
		$where .= ukfd_guide_noclose_sql( $t );
	}
	if ( 'roof' === ( $def['extra'] ?? '' ) ) {
		$where .= ukfd_guide_roof_sql( $t );
	}
	$dsql = '0';
	if ( ! empty( $def['geo'] ) ) {
		list( $la, $lo, $rad ) = $def['geo'];
		$dsql   = $wpdb->prepare( '( 3958.8 * 2 * ASIN( SQRT( POWER( SIN( RADIANS( d.latitude - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( d.latitude ) ) * POWER( SIN( RADIANS( d.longitude - %f ) / 2 ), 2 ) ) ) )', $la, $la, $lo ); // same formula as the map points endpoint
		$where .= " AND d.latitude <> '' AND d.longitude <> '' AND IFNULL(d.pin_source, '') <> 'osm_approximate' AND {$dsql} <= " . (float) $rad;
	}
	$rows = $wpdb->get_results( "SELECT d.*, p.post_title, p.post_name AS uf_slug, p.post_content, {$dsql} AS uf_dist FROM " . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE {$where}", ARRAY_A );
	$keep    = array();
	$dropped = 0;
	foreach ( $rows as $r ) {
		if ( in_array( $r['uf_slug'], (array) ( $def['exclude'] ?? array() ), true ) ) { // 1.6.45: theme-level exclude list (data and filter tags unchanged)
			continue;
		}
		$ci = ukfd_closure_info( $r );
		if ( ( $ci && 'full' === $ci['scope'] ) || ukfd_membership_status( $r ) ) {
			$dropped++;
			continue;
		}
		$keep[] = $r;
	}
	$name = function ( $r ) { return html_entity_decode( $r['post_title'], ENT_QUOTES ); };
	$key  = function ( $r ) use ( $def ) {
		switch ( $def['sort'] ) {
			case 'day':
				return ukfd_min_day( $r );
			case 'night':
				return ukfd_guide_night_price( $r );
			case 'dist':
				return (float) $r['uf_dist'];
		}
		return null;
	};
	// 1.5.73 COMMERCIALS-FIRST, 1.6.8 COMMERCIAL-PRIORITY: every guide lists commercial fisheries first, then the
	// guide's own order inside each group (A–Z, cheapest day / night ticket, nearest).
	$com = function ( $r ) { return ukfd_is_commercial_first( $r['post_id'] ) ? 0 : 1; };
	$tier = function ( $r ) use ( $def ) { return in_array( $r['uf_slug'], (array) ( $def['later'] ?? array() ), true ) ? 1 : 0; }; // 1.6.45
	usort( $keep, function ( $a, $b ) use ( $key, $name, $com, $def, $tier ) {
		if ( $tier( $a ) !== $tier( $b ) ) {
			return $tier( $a ) <=> $tier( $b );
		}
		if ( $com( $a ) !== $com( $b ) ) {
			return $com( $a ) <=> $com( $b );
		}
		$ka = $key( $a );
		$kb = $key( $b );
		if ( null === $ka xor null === $kb ) {
			return null === $ka ? 1 : -1; // no listed price last
		}
		if ( null !== $ka && abs( $ka - $kb ) > 0.0001 ) {
			return $ka < $kb ? -1 : 1;
		}
		return $com( $a ) <=> $com( $b ) ?: strnatcasecmp( $name( $a ), $name( $b ) );
	} );
	if ( function_exists( 'ukfd_il_on' ) && ukfd_il_on() && function_exists( 'ukfd_il_noindex_ids' ) ) { // 1.6.69.5: guides never list (or link) noindexed venues
		$il_ni = ukfd_il_noindex_ids();
		$keep  = array_values( array_filter( $keep, function ( $r ) use ( $il_ni ) { return ! isset( $il_ni[ (int) $r['post_id'] ] ); } ) );
	}
	$pool = count( $keep );
	if ( ! empty( $def['limit'] ) ) {
		$keep = array_slice( $keep, 0, (int) $def['limit'] );
	}
	$out = array( 'ids' => array(), 'dist' => array(), 'pool' => $pool, 'dropped' => $dropped, 'checked' => '' );
	foreach ( $keep as $r ) {
		$id            = (int) $r['post_id'];
		$out['ids'][]  = $id;
		$out['dist'][ $id ] = round( (float) $r['uf_dist'], 2 );
		$cd = ukfd_checked_date( $id );
		if ( $cd > $out['checked'] ) {
			$out['checked'] = $cd;
		}
	}
	return $out;
}

/** Published guides (at least UKFD_GUIDE_MIN venues): slug => def + run result. Cached 12 h; cleared by ukfd_flush_cache(). */
function ukfd_guides() {
	static $g = null;
	if ( null !== $g ) {
		return $g;
	}
	$cached = get_transient( 'ukfd_guides_v1' );
	if ( is_array( $cached ) && ( $cached['ver'] ?? '' ) === UKFD_VER ) {
		return $g = $cached['g'];
	}
	$g = array();
	foreach ( ukfd_guide_defs() as $slug => $def ) {
		$run = ukfd_guide_run( $def );
		if ( count( $run['ids'] ) >= UKFD_GUIDE_MIN ) {
			$g[ $slug ] = array_merge( $def, $run );
		}
	}
	set_transient( 'ukfd_guides_v1', array( 'ver' => UKFD_VER, 'g' => $g ), 12 * HOUR_IN_SECONDS );
	return $g;
}

function ukfd_guides_url( $slug = '' ) {
	return home_url( user_trailingslashit( 'guides' . ( '' !== $slug ? '/' . $slug : '' ) ) );
}

/** Current request: 'index', a published guide slug, or '' (not a guide URL / unknown guide). */
function ukfd_guide_current() {
	$q = (string) get_query_var( 'ukfd_guide' );
	if ( '' === $q ) {
		return '';
	}
	if ( 'index' === $q ) {
		return 'index';
	}
	return isset( ukfd_guides()[ $q ] ) ? $q : '';
}

/* ---------------- Plain-words rules (shown on the page, built from the definition) ---------------- */

function ukfd_guide_area_phrase( $g ) {
	if ( ! empty( $g['geo'] ) ) {
		return sprintf( 'within %d miles of %s city centre', (int) $g['geo'][2], $g['area'] );
	}
	if ( ! empty( $g['counties'] ) ) {
		return 'in ' . $g['area'];
	}
	return ! empty( $g['f']['county'] ) ? 'in ' . $g['f']['county'] : 'in the UK';
}

function ukfd_guide_rules( $g ) {
	$f = $g['f'];
	$r = array();
	if ( isset( $f['species'] ) && 'carp' === $f['species'] ) {
		$r[] = 'Carp is listed among the venue’s species (crucian carp on its own does not count).';
	}
	if ( isset( $f['ticket'] ) && 'day' === $f['ticket'] ) {
		$r[] = 'The venue sells day tickets to the public, walk-up or pre-book (not members-only or residents-only, and not DAERA 3-day permits).';
	}
	if ( isset( $f['le10'] ) ) {
		$r[] = 'The lowest listed adult day ticket is £10 or less, walk-up or pre-book (any species).';
	}
	if ( isset( $f['night'] ) ) {
		$r[] = 'The venue’s official source says night fishing is allowed.';
	}
	if ( isset( $f['spec'] ) ) {
		$r[] = 'The venue describes itself as a specimen water.';
	}
	if ( isset( $f['book'] ) ) {
		$r[] = 'The venue has an online booking link we have checked (the same as the “Book online” button).';
	}
	if ( isset( $f['water'] ) && 'river' === $f['water'] ) { // 1.6.44
		$r[] = ! empty( $g['exclude'] ) ? 'The venue is a natural river stretch or weir pool. The River filter also includes navigations, flood relief channels and drains; this guide leaves those out.' : 'The venue is a river stretch, weir pool or flood channel (the same as the River filter).'; // 1.6.46
	}
	if ( isset( $f['glamp'] ) ) { // 1.6.44
		$r[] = 'The venue’s own website or official source says it has glamping pods, shepherd’s huts, yurts or bell tents on site (the same as the Glamping & pods filter).';
	}
	if ( isset( $f['stay'] ) ) { // 1.5.73
		$r[] = 'The venue’s own website or official source says you can stay on site: lodges, cottages or holiday lets, static or touring caravans, camping, electric hook-up pitches, rooms, a holiday park or a shepherd’s hut. Places to stay nearby but off site do not count.';
	}
	foreach ( $f['acc'] ?? array() as $k ) {
		if ( 'hottub' === $k ) { // 1.5.77
			$r[] = 'The venue’s own website says at least one place to stay on site has a hot tub (often not every unit, so check when you book).';
			continue;
		}
		$r[] = sprintf( 'The venue says it has %s on site.', strtolower( ukfd_acc_map()[ $k ][0] ) );
	}
	if ( ! empty( $f['fac'] ) ) {
		$r[] = 'Toilets and parking are both recorded as available at the venue.';
	}
	if ( 'roof' === ( $g['extra'] ?? '' ) ) { // 1.5.75
		$r[] = 'The venue’s own website or official source says it has lodges, log cabins, cabins, pods or huts, or a holiday cottage or let, on site. Tents, caravans and pitches on their own do not count (see the accommodation guide for those).';
	}
	if ( 'noclose' === ( $g['extra'] ?? '' ) ) {
		$r[] = 'The venue’s own close-season wording says there is no close season or that it is open all year (for stillwaters; river stretches can differ).';
	}
	if ( ! empty( $g['geo'] ) ) {
		$r[] = sprintf( 'The venue’s map pin is within %d miles of %s city centre, measured in a straight line (venues with only an approximate pin are left out).', (int) $g['geo'][2], $g['area'] );
	} elseif ( ! empty( $g['counties'] ) ) {
		$r[] = 'The venue is in ' . implode( ', ', array_slice( $g['counties'], 0, -1 ) ) . ' or ' . end( $g['counties'] ) . '.';
	} elseif ( ! empty( $f['county'] ) ) {
		$r[] = 'The venue is in ' . $f['county'] . '.';
	}
	$r[] = 'Venues we list as closed, syndicates and clubs not taking new members are left out.';
	return $r;
}

/** Short order phrase for "No ratings or opinions: order is …". */
function ukfd_guide_order_short( $g ) {
	$o = array( 'day' => 'cheapest listed day ticket first', 'night' => 'lowest listed night ticket first', 'dist' => 'nearest first', 'az' => 'commercial fisheries first, then A–Z by venue name' ); // 1.5.73
	return $o[ $g['sort'] ] ?? $o['az'];
}

function ukfd_guide_order_text( $g ) {
	if ( ! empty( $g['order'] ) ) { // 1.6.45
		return $g['order'];
	}
	switch ( $g['sort'] ) {
		case 'day':
			return 'Cheapest listed adult day ticket first; venues with no listed price come last.';
		case 'night':
			return 'Lowest night ticket price shown on each card first; venues with no listed night price come last.';
		case 'dist':
			return 'Nearest first (straight-line distance to the venue’s map pin).';
	}
	return 'Commercial fisheries first, then A–Z by venue name.'; // 1.5.73 COMMERCIALS-FIRST
}

/** Intro sentence: counts and facts only. */
function ukfd_guide_intro( $g ) {
	$n = count( $g['ids'] );
	if ( ! empty( $g['bycounty'] ) ) { // 1.6.35
		return sprintf( 'We list %s %s.', number_format_i18n( $n ), $g['what'] ) . ' Always check the venue\'s own rules and prices before you go.';
	}
	if ( ! empty( $g['intro'] ) ) { // 1.6.44
		return sprintf( $g['intro'], number_format_i18n( $n ), 1 === $n ? 'venue' : 'venues' );
	}
	$a = ukfd_guide_area_phrase( $g );
	switch ( $g['group'] ) {
		case 'county-day':
			return sprintf( 'We list %s carp %s %s that sell day tickets.', number_format_i18n( $n ), 1 === $n ? 'venue' : 'venues', $a );
		case 'county-night':
			return sprintf( 'We list %s carp %s %s where night fishing is allowed.', number_format_i18n( $n ), 1 === $n ? 'water' : 'waters', $a );
		case 'county-le10':
			return sprintf( 'We list %s %s %s with a day ticket of £10 or less.', number_format_i18n( $n ), 1 === $n ? 'venue' : 'venues', $a );
		case 'city':
			return $g['pool'] > $n
				? sprintf( 'These are the %d day ticket carp venues nearest to %s city centre, out of %d we list within %d miles.', $n, $g['area'], $g['pool'], (int) $g['geo'][2] )
				: sprintf( 'We list %d day ticket carp %s %s.', $n, 1 === $n ? 'venue' : 'venues', $a );
		case 'city-fac':
			return sprintf( 'We list %d carp %s with toilets and parking %s.', $n, 1 === $n ? 'water' : 'waters', $a );
	}
	if ( isset( $g['f']['stay'] ) || 'roof' === ( $g['extra'] ?? '' ) ) { // 1.5.73: accommodation guides, with a count per type
		global $wpdb;
		$cnt = array();
		if ( $g['ids'] ) {
			foreach ( $wpdb->get_results( 'SELECT post_id, accommodation_types FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', array_map( 'intval', $g['ids'] ) ) . ')', ARRAY_A ) as $r ) {
				foreach ( ukfd_stay_type_labels( $r ) as $l ) {
					$cnt[ $l ] = ( $cnt[ $l ] ?? 0 ) + 1;
				}
			}
		}
		arsort( $cnt );
		$parts = array();
		foreach ( $cnt as $l => $k ) {
			$parts[] = strtolower( $l ) . ' ' . number_format_i18n( $k );
		}
		if ( 'roof' === ( $g['extra'] ?? '' ) ) { // 1.5.75: lodge / cabin / cottage counts only, plus the winter caveat
			$cnt = array_intersect_key( $cnt, array_flip( array( 'Lodges', 'Cottages' ) ) );
			$parts = array();
			foreach ( $cnt as $l => $k ) {
				$parts[] = ( in_array( $l, array( 'Lodges' ), true ) ? 'lodges or cabins' : 'holiday cottages or lets' ) . ' ' . number_format_i18n( $k );
			}
			// r7 (REVIEW S4): each venue counted once (lodges first, then cottages, then pods / huts / other), so the parts add up to the total.
			$bk = ukfd_guide_roof_buckets( $g['ids'] );
			$both  = $bk[3] - $bk[1];
			$parts = array_values( array_filter( array(
				$bk[0] ? number_format_i18n( $bk[0] ) . ' with lodges or cabins' : '',
				$bk[3] ? number_format_i18n( $bk[3] ) . ' with holiday cottages or lets' . ( $both ? ' (' . number_format_i18n( $both ) . ' of them also have lodges)' : '' ) : '',
				$bk[2] ? number_format_i18n( $bk[2] ) . ' with pods, huts, rooms or static caravans only' : '',
			) ) );
			return sprintf( 'We list %s carp %s where the venue says you can stay in a lodge, cabin or cottage on site: %s. We have not yet checked which venues let their lodges in winter, so ask the venue before booking a winter trip.', number_format_i18n( $n ), 1 === $n ? 'venue' : 'venues', ukfd_ai_and( $parts ) );
		}
		return sprintf( 'We list %s carp %s where the venue says you can stay on site, for a carp fishing holiday or a night or two by the lake. By type: %s (some venues have more than one).', number_format_i18n( $n ), 1 === $n ? 'venue' : 'venues', implode( ', ', $parts ) );
	}
	return sprintf( 'We list %s %s.', number_format_i18n( $n ), $g['what'] );
}

/** The same search on /places/ (filters), so anglers can widen it; null when no single filter URL matches. */
function ukfd_guide_search_url( $g ) {
	if ( 'roof' === ( $g['extra'] ?? '' ) && empty( $g['counties'] ) ) { // 1.6.35 LINKS: ?roof=yes = the guide's lodges / cabins / cottages rule
		return ukfd_places_url( array( 'species' => 'carp', 'roof' => 'yes' ) );
	}
	if ( ! empty( $g['counties'] ) || ! empty( $g['extra'] ) ) {
		return null;
	}
	$a = $g['f'];
	if ( ! empty( $g['geo'] ) ) {
		$a = array_merge( array( 'geodir_search' => 1, 'stype' => 'gd_place', 's' => '', 'snear' => $g['area'], 'sgeo_lat' => $g['geo'][0], 'sgeo_lon' => $g['geo'][1], 'dist' => $g['geo'][2], 'sort_by' => 'distance_asc' ), $a );
	} elseif ( in_array( $g['sort'], array( 'day' ), true ) ) {
		$a['sort_by'] = 'price_asc';
	}
	if ( isset( $a['acc'] ) ) {
		$a['acc'] = implode( ',', $a['acc'] );
	}
	// 1.6.14 LINK-404-AUDIT: a near-a-place search goes straight to /search/ (it was /places/?geodir_search=..., which 302-redirected there).
	$base = ! empty( $g['geo'] ) ? ukfd_search_url() : ukfd_places_url();
	return add_query_arg( array_map( function ( $v ) { return is_array( $v ) ? $v : rawurlencode( (string) $v ); }, $a ), $base );
}

/** r7: lodges guide, each venue once: [ lodges or cabins, cottages (no lodges), pods / huts / rooms / statics only ]. */
function ukfd_guide_roof_buckets( $ids ) {
	global $wpdb;
	$bk = array( 0, 0, 0, 0 ); // [3] = every venue with cottages (the Cottages chip), so [3] - [1] have both
	foreach ( $wpdb->get_results( 'SELECT post_id, accommodation_types FROM ' . ukfd_table() . ' WHERE post_id IN (' . implode( ',', array_map( 'intval', $ids ) ?: array( 0 ) ) . ')', ARRAY_A ) as $r ) {
		$ls = ukfd_stay_type_labels( $r );
		$bk[ in_array( 'Lodges', $ls, true ) ? 0 : ( in_array( 'Cottages', $ls, true ) ? 1 : 2 ) ]++;
		if ( in_array( 'Cottages', $ls, true ) ) { $bk[3]++; }
	}
	return $bk;
}

function ukfd_guide_meta_description( $g ) {
	$n = count( $g['ids'] );
	if ( $n && 'roof' === ( $g['extra'] ?? '' ) && empty( $g['counties'] ) ) { // r7 (REVIEW S4): short enough not to be cut mid-list
		$b = ukfd_guide_roof_buckets( $g['ids'] );
		return sprintf( '%d UK carp venues with somewhere to stay on site: %d with lodges or cabins, %d with cottages (%d also have lodges), %d with pods or statics only.', $n, $b[0], $b[3], $b[3] - $b[1], $b[2] );
	}
	$d = ukfd_guide_intro( $g ) . ' ' . ukfd_guide_order_text( $g ) . ' Each listing shows prices and the date we last checked it.';
	return 1 > $n ? '' : $d;
}

/* ---------------- Routing ---------------- */

add_action( 'init', function () {
	add_rewrite_rule( '^guides/?$', 'index.php?ukfd_guide=index', 'top' );
	add_rewrite_rule( '^guides/([a-z0-9-]+)/?$', 'index.php?ukfd_guide=$matches[1]', 'top' );
}, 20 );

/** Self-healing: if the stored rewrite rules don't have the guide rule yet (new deploy), flush once (soft). */
add_action( 'wp_loaded', function () {
	$rules = get_option( 'rewrite_rules' );
	if ( is_array( $rules ) && ! isset( $rules['^guides/?$'] ) ) {
		flush_rewrite_rules( false );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'ukfd_guide';
	return $vars;
} );

add_filter( 'ukfd_lean_js', function ( $lean ) {
	return $lean || '' !== (string) get_query_var( 'ukfd_guide' );
} );

add_action( 'template_redirect', function () {
	if ( '' === (string) get_query_var( 'ukfd_guide' ) ) {
		return;
	}
	if ( 'carp-fishing-with-lodges' === get_query_var( 'ukfd_guide' ) ) { // 1.6.17
		wp_safe_redirect( ukfd_guides_url( 'carp-fishing-lodges-cabins-cottages' ), 301 );
		exit;
	}
	$cur = ukfd_guide_current();
	if ( '' === $cur ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_query_template( '404' );
		exit;
	}
	status_header( 200 );
	$html = 'index' === $cur ? ukfd_render_guides_index() : ukfd_render_guide( $cur );
	$out  = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header uf-site-header"} /-->' );
	$out .= '<main class="wp-block-group uf-main" id="main">' . $html . '</main>';
	$out .= do_blocks( '<!-- wp:ukfd/site-footer /-->' );
	echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">'; // phpcs:ignore
	echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
	wp_head();
	echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'uf-listing-body uf-guide-body' ) ) ) . '">';
	wp_body_open();
	echo $out; // phpcs:ignore
	wp_footer();
	echo '</body></html>';
	exit;
}, 11 ); // 1.6.69.8: after Site Kit register_tag (priority 10)

/** <title>: "{guide title} | {site}" (index: "Carp fishing guides | {site}"). */
function ukfd_guide_title( $cur ) {
	$site = ukfd_site_name();
	if ( 'index' === $cur ) {
		return 'Carp fishing guides by county, city and feature | ' . $site;
	}
	return ukfd_guide_fit_title( ukfd_guides()[ $cur ], ' | ' . $site );
}

/**
 * 1.6.32 TITLES: the full guide title when "{title} | Everything Carp" fits 60 characters, else the first shorter
 * form that does, so the town / county is never cut off ("Closest day ticket carp fishing to…" was on 6 guides).
 * The H1, breadcrumbs and lists keep the full title. Guides are theme pages (no Yoast title to respect).
 */
function ukfd_guide_short_titles( $g ) {
	$a = (string) ( $g['area'] ?? '' );
	switch ( $g['group'] ?? '' ) {
		case 'city':
			return array( 'Day ticket carp near ' . $a, 'Carp day tickets near ' . $a );
		case 'city-fac':
			return array( 'Carp lakes with toilets & parking near ' . $a, 'Toilets & parking: carp near ' . $a, 'Carp lakes with toilets near ' . $a );
		case 'county-le10':
			return array( '£10-or-less day tickets in ' . $a, '£10 day tickets in ' . $a );
		case 'county-day':
			return array( 'Day ticket carp in ' . $a );
		case 'county-night':
			return array( 'Carp night fishing, ' . $a );
	}
	return array_merge( (array) ( $g['stitles'] ?? array() ), array( preg_replace( '/\s*(?::|\(| – ).*$/u', '', (string) $g['title'] ) ) );
}
function ukfd_guide_fit_title( $g, $suffix ) {
	$max = defined( 'UKFD_TITLE_MAX' ) ? UKFD_TITLE_MAX : 60;
	foreach ( array_merge( array( (string) $g['title'] ), ukfd_guide_short_titles( $g ) ) as $t ) {
		if ( '' !== trim( $t ) && mb_strlen( $t . $suffix ) <= $max ) {
			return $t . $suffix;
		}
	}
	return (string) $g['title'] . $suffix; // seo-caps.php still caps it
}

function ukfd_guides_index_description() {
	return sprintf( '%d factual lists of UK fishing venues by county, city and feature, built only from the facts on our venue pages, with prices and the date each venue was checked.', count( ukfd_guides() ) );
}

add_action( 'wp', function () {
	if ( '' === (string) get_query_var( 'ukfd_guide' ) ) {
		return;
	}
	$cur = ukfd_guide_current();
	if ( '' === $cur ) {
		return;
	}
	add_filter( 'pre_get_document_title', function () use ( $cur ) { return ukfd_guide_title( $cur ); }, 2000 );
	remove_action( 'wp_head', 'blockstrap_default_meta_description' );
	add_action( 'wp_head', function () use ( $cur ) {
		$enc  = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
		$url  = 'index' === $cur ? ukfd_guides_url() : ukfd_guides_url( $cur );
		$desc = 'index' === $cur ? ukfd_guides_index_description() : ukfd_guide_meta_description( ukfd_guides()[ $cur ] );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		$crumbs = array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Guides', 'item' => ukfd_guides_url() ),
		);
		$items = array();
		if ( 'index' === $cur ) {
			array_pop( $crumbs );
			$crumbs[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Guides' );
			$pos = 0;
			foreach ( ukfd_guides() as $slug => $g ) {
				$items[] = array( '@type' => 'ListItem', 'position' => ++$pos, 'url' => ukfd_guides_url( $slug ), 'name' => $g['title'] );
			}
			$name = 'Carp fishing guides';
		} else {
			$g        = ukfd_guides()[ $cur ];
			$crumbs[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $g['title'] );
			$lids = $g['ids'];
			if ( ! empty( $g['bycounty'] ) ) { // 1.6.36: guide order (commercial first), top UKFD_GUIDE_LD_MAX
				$lids = array_slice( $lids, 0, UKFD_GUIDE_LD_MAX );
			}
			foreach ( $lids as $i => $id ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $id ), 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES ) );
			}
			$name = $g['title'];
		}
		$list = array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name, 'url' => $url, 'numberOfItems' => count( $items ), 'itemListOrder' => 'https://schema.org/ItemListUnordered', 'itemListElement' => $items ); // 1.5.73: A–Z guides list commercial fisheries first, so not strictly ascending
		if ( 'index' !== $cur && 'az' !== ukfd_guides()[ $cur ]['sort'] ) {
			$list['itemListOrder'] = 'https://schema.org/ItemListOrderAscending'; // ascending price or distance
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $list, $enc ) . "</script>\n"; // phpcs:ignore
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs ), $enc ) . "</script>\n"; // phpcs:ignore
	}, 3 );
	if ( 'index' !== $cur ) {
		add_action( 'wp_enqueue_scripts', function () {
			ukfd_enqueue_js( 'ukfd-listings', 'assets/js/listings.js', array( 'ukfd' ) );
		}, 30 );
	}
} );

/* ---------------- Rendering ---------------- */

function ukfd_guide_crumbs( $last ) {
	$bc = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>' );
	if ( null !== $last ) {
		$bc[] = '<a href="' . esc_url( ukfd_guides_url() ) . '">Guides</a>';
		$bc[] = '<span aria-current="page">' . esc_html( $last ) . '</span>';
	} else {
		$bc[] = '<span aria-current="page">Guides</span>';
	}
	return '<nav class="uf-crumb" aria-label="Breadcrumb">' . implode( ' <span aria-hidden="true">›</span> ', $bc ) . '</nav>';
}

function ukfd_render_guide( $slug ) {
	global $wpdb;
	$g   = ukfd_guides()[ $slug ];
	$all = $g['ids'];
	$gf  = function_exists( 'ukfd_gf_filters' ) ? ukfd_gf_filters( $g ) : array(); // 1.6.1 GUIDE-FILTERS: visitor filters narrow the list
	$ids = $gf ? ukfd_gf_apply( $all, $gf ) : $all;
	$rows = array();
	foreach ( $wpdb->get_results( 'SELECT d.*, p.post_title, p.post_content FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . ( $ids ? implode( ',', array_map( 'intval', $ids ) ) : '0' ) . ')', ARRAY_A ) as $r ) {
		$rows[ (int) $r['post_id'] ] = $r;
	}
	$geo = ! empty( $g['geo'] );
	$ctx = array( 'f' => array_intersect_key( $g['f'], array_flip( array( 'fac', 'acc' ) ) ), 'stay_types' => isset( $g['f']['stay'] ) || 'roof' === ( $g['extra'] ?? '' ), 'loc' => $geo, 'lat' => $geo ? $g['geo'][0] : null, 'lon' => $geo ? $g['geo'][1] : null, 'dist' => $geo ? $g['geo'][2] : 0 );
	// 1.6.35 GUIDES: by-county guides keep the guide order inside each county, counties A-Z (unknown county last).
	$bycounty = ! empty( $g['bycounty'] );
	$cnav     = array();
	$cur      = null;
	if ( $bycounty ) {
		$ids = array_values( array_filter( $ids, function ( $id ) use ( $rows ) { return isset( $rows[ $id ] ); } ) );
		$pos = array_flip( $ids );
		$ck  = function ( $id ) use ( $rows ) { $c = trim( (string) ( $rows[ $id ]['county'] ?? '' ) ); return '' === $c ? "\xff" : $c; };
		usort( $ids, function ( $a, $b ) use ( $ck, $pos ) { return strnatcasecmp( $ck( $a ), $ck( $b ) ) ?: $pos[ $a ] <=> $pos[ $b ]; } );
	}
	// 1.6.36 SEO (review-seo-1635): the UK-wide by-county guides were 300-520 cards (2 MB). Without visitor filters,
	// show the first UKFD_GUIDE_PER_COUNTY venues of each county in the guide order (commercial fisheries first), then
	// a "See all N" link to the same filters for that county and a link to the county page.
	$capped = $bycounty && ! $gf;
	$ccount = array();
	if ( $capped ) {
		foreach ( $ids as $id ) {
			$k = trim( (string) ( $rows[ $id ]['county'] ?? '' ) );
			$ccount[ $k ] = ( $ccount[ $k ] ?? 0 ) + 1;
		}
		$seen = array();
		$ids  = array_values( array_filter( $ids, function ( $id ) use ( $rows, &$seen ) {
			$k = trim( (string) ( $rows[ $id ]['county'] ?? '' ) );
			$seen[ $k ] = ( $seen[ $k ] ?? 0 ) + 1;
			return $seen[ $k ] <= UKFD_GUIDE_PER_COUNTY;
		} ) );
	}
	$surl0 = ukfd_guide_search_url( $g );
	$cmore = function ( $co ) use ( $capped, $ccount, $surl0, $rows, $ids ) {
		if ( ! $capped || 'County not recorded' === $co ) {
			return '';
		}
		$n   = $ccount[ $co ] ?? 0;
		$cty = '';
		foreach ( $ids as $i ) {
			if ( trim( (string) ( $rows[ $i ]['county'] ?? '' ) ) === $co ) {
				$cty = (string) ( $rows[ $i ]['country'] ?? '' );
				break;
			}
		}
		$out = '<p class="uf-gcmore">';
		if ( $n > UKFD_GUIDE_PER_COUNTY && $surl0 ) {
			$out .= '<a href="' . esc_url( add_query_arg( 'county', rawurlencode( $co ), $surl0 ) ) . '">See all ' . esc_html( number_format_i18n( $n ) . ' in ' . $co ) . '</a> · ';
		}
		return $out . '<a href="' . esc_url( ukfd_county_url( $co, $cty ) ) . '">' . esc_html( 'All fishing venues in ' . $co ) . '</a></p>';
	};
	$cards = '';
	$pnum  = array();
	$n     = 0;
	foreach ( $ids as $id ) {
		if ( ! isset( $rows[ $id ] ) ) {
			continue;
		}
		if ( $bycounty ) {
			$co = trim( (string) ( $rows[ $id ]['county'] ?? '' ) );
			$co = '' === $co ? 'County not recorded' : $co;
			if ( $co !== $cur ) {
				$aid    = 'uf-gc-' . sanitize_title( $co );
				$cards .= ( null === $cur ? '' : '</ol>' . $cmore( $cur ) ) . '<h3 class="uf-gch" id="' . esc_attr( $aid ) . '">' . esc_html( $co ) . '</h3><ol class="uf-list" start="' . ( $n + 1 ) . '">';
				$cnav[ $aid ] = array( $co, 0 );
				$cur    = $co;
			}
			$cnav[ $aid ][1]++;
		}
		$pnum[ $id ] = ++$n;
		$cl   = ukfd_checked_label( $id );
		$chk  = '<p class="uf-gchk">' . ( '' !== $cl ? 'Details checked ' . esc_html( $cl ) : 'Check date not recorded' ) . '</p>';
		$card = ukfd_result_card( $rows[ $id ], $n, $ctx );
		$cards .= preg_replace( '/<div class="uf-rf">/', $chk . '<div class="uf-rf">', $card, 1 );
	}
	$mapdata = array( 'ids' => array_values( $ids ), 'page' => (object) $pnum, 'center' => $geo ? array( $g['geo'][0], $g['geo'][1] ) : null, 'radius' => $geo ? $g['geo'][2] : null, 'q' => 'ids=' . ( $ids ? implode( ',', $ids ) : '0' ), 'hub' => 1 );
	$rules  = '';
	foreach ( ukfd_guide_rules( $g ) as $line ) {
		$rules .= '<li>' . esc_html( $line ) . '</li>';
	}
	$surl    = ukfd_guide_search_url( $g );
	$related = '';
	foreach ( ukfd_guides() as $s => $o ) {
		if ( $s === $slug ) {
			continue;
		}
		if ( $o['group'] === $g['group'] || ( ! empty( $g['area'] ) && ( $o['area'] ?? '' ) === $g['area'] ) ) {
			$related .= '<li><a href="' . esc_url( ukfd_guides_url( $s ) ) . '">' . esc_html( $o['title'] ) . '</a> <span>(' . esc_html( ukfd_venues( count( $o['ids'] ) ) ) . ')</span></li>';
		}
	}
	$cm = ukfd_month_label( $g['checked'] );
	ob_start();
	?>
<div class="uf uf-list-page uf-club-page uf-guide-page">
	<div class="uf-wrap">
		<?php echo ukfd_guide_crumbs( $g['title'] ); // phpcs:ignore ?>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( $geo ? 'pin' : ( 'county-night' === $g['group'] ? 'night' : 'carp' ) ); // phpcs:ignore ?></span><h1><?php echo esc_html( $g['title'] ); ?></h1></div>
		<p class="uf-intro"><?php echo esc_html( ukfd_guide_intro( $g ) ); ?> <?php echo esc_html( ukfd_guide_order_text( $g ) ); ?><?php echo function_exists( 'ukfd_il_guide_intro_link' ) ? ukfd_il_guide_intro_link( $g ) : ''; // 1.6.69.5 E // phpcs:ignore ?></p>
		<?php if ( ! empty( $g['note'] ) ) : // 1.6.45; 1.6.46: real River filter count ?><p class="uf-gnote"><?php echo esc_html( false !== strpos( $g['note'], '%s' ) ? sprintf( $g['note'], number_format_i18n( ukfd_s46_river_filter_count() ) ) : $g['note'] ); ?></p><?php endif; ?>
		<?php if ( $surl ) : // 1.6.35 LINKS (Damon): clear filter button on every guide with a matching /places/ search ?><p class="uf-l35btn"><a class="uf-btn-gold" href="<?php echo esc_url( $surl ); ?>"><?php echo ukfd_icon( 'search' ); // phpcs:ignore ?>Filter these venues</a></p><?php endif; ?>
		<?php if ( ! empty( $g['tips'] ) ) : ?><section class="uf-gtips" aria-labelledby="uf-gtips-h"><h2 id="uf-gtips-h">Tips</h2><ul><?php foreach ( $g['tips'] as $tip ) { echo '<li>' . esc_html( $tip ) . '</li>'; } ?></ul></section><?php endif; ?>
		<?php if ( $cnav ) : ?><nav class="uf-gcnav" aria-label="Jump to a county"><h2>Counties</h2><ul><?php foreach ( $cnav as $aid => $c ) { echo '<li><a href="#' . esc_attr( $aid ) . '">' . esc_html( $c[0] ) . '</a> <span>' . (int) ( $capped ? ( $ccount[ 'County not recorded' === $c[0] ? '' : $c[0] ] ?? $c[1] ) : $c[1] ) . '</span></li>'; } ?></ul></nav><?php endif; ?>
		<details class="uf-ghow">
			<summary>How this list is made</summary>
			<p>Built automatically from the facts on our venue pages, which come from each venue’s own official source. A venue is listed when all of these are true:</p>
			<ul><?php echo $rules; // phpcs:ignore ?></ul>
			<p>No ratings or opinions: order is <?php echo esc_html( ukfd_guide_order_short( $g ) ); ?>.<?php echo $cm ? ' Most recent venue check: ' . esc_html( $cm ) . '.' : ''; ?> Prices and rules change, so check with the venue before you go.</p>
			<?php if ( $surl ) : ?><p><a href="<?php echo esc_url( $surl ); ?>" aria-label="See the same search with all venue filters">See the same search with all venue filters</a></p><?php endif; ?>
		</details>
		<?php
		// 1.6.1 (Damon 16 Oct 2026: "if I click lodges and cabins I don't see the near me link"): the stay guides
		// (Lodges & cabins, Accommodation) are what the menu, footer and homepage tiles link to, but the guide template had
		// no Near me. Same button and JS (ukfd.js [data-uf-near]) as the venue lists; it opens the distance search with the
		// guide's own filters kept (species=carp + roof=yes / stay=yes), so results stay lodges/accommodation only.
		$nm_keep = '';
		if ( ! $geo && ( isset( $g['f']['stay'] ) || 'roof' === ( $g['extra'] ?? '' ) ) ) {
			$nm_keep = http_build_query( array_filter( array( 'species' => $g['f']['species'] ?? '', 'stay' => isset( $g['f']['stay'] ) ? 'yes' : '', 'roof' => 'roof' === ( $g['extra'] ?? '' ) ? 'yes' : '' ) ) );
		}
		?>
		<?php if ( '' !== $nm_keep ) : ?>
		<div class="uf-nearp uf-gnear"><p><b>Want the nearest?</b> Tap Near me to see these venues sorted by distance from you. Your browser asks first, and your location is only used for this search.</p><button type="button" class="uf-btn green" data-uf-near data-uf-keep="<?php echo esc_attr( $nm_keep ); ?>"><?php echo ukfd_icon( 'pin' ); // phpcs:ignore ?>Near me</button></div>
		<p class="uf-msg" role="status" aria-live="polite" hidden></p>
		<?php endif; ?>
		<?php if ( function_exists( 'ukfd_gf_enabled' ) && ukfd_gf_enabled( $g ) ) : ?>
		<?php echo ukfd_gf_chips( $slug, $g, $all, $gf ); // escaped inside ?>
		<?php echo ukfd_gf_form( $slug, $g, $all, $gf ); // escaped inside ?>
		<?php endif; ?>
		<p class="uf-count" id="uf-guide-count"><b><?php echo esc_html( ukfd_venues( $capped ? count( $all ) : count( $ids ) ) ); ?></b><?php echo $capped ? esc_html( sprintf( ' · up to %d shown per county', UKFD_GUIDE_PER_COUNTY ) ) : ''; ?><?php echo $gf ? esc_html( ' of ' . number_format_i18n( count( $all ) ) . ' match your filters' ) : ''; ?></p>
		<?php if ( $gf && ! $ids ) : ?><p class="uf-msg" role="status">No venues in this guide match those filters. <a href="<?php echo esc_url( ukfd_guides_url( $slug ) ); ?>">Clear filters</a></p><?php endif; ?>
		<p class="uf-skipmap"><a href="#uf-guide-list">Skip map · venue list</a></p>
		<aside class="uf-loc-mapwrap" aria-label="Map of the venues in this guide">
			<p class="uf-loc-mapcap">Map of the venues in this guide<?php echo $geo ? esc_html( sprintf( ' (circle: %d miles from %s city centre)', (int) $g['geo'][2], $g['area'] ) ) : ''; ?></p>
			<button type="button" class="uf-keyb" aria-expanded="false" aria-controls="uf-key">Key</button>
			<div class="uf-key" id="uf-key" hidden><span><i class="k1"></i>Venues in this guide (numbered as in the list)</span></div>
			<div class="uf-lmap uf-loc-map" data-uf-lmap><p class="uf-map-ph">Map loads here.</p></div>
		</aside>
		<div id="uf-guide-list" class="uf-loc-list" tabindex="-1">
			<h2>Venues (<?php echo esc_html( number_format_i18n( count( $ids ) ) ); ?>)</h2>
			<?php if ( $bycounty ) : ?><?php echo $cards . ( $cards ? '</ol>' . $cmore( $cur ) : '' ); // phpcs:ignore ?><?php else : ?>
			<ol class="uf-list" aria-labelledby="uf-guide-count"><?php echo $cards; // phpcs:ignore ?></ol>
			<?php endif; ?>
			<?php do_action( 'ukfd_guide_after_list', $slug, $g ); // 1.6.62: extra sections (e.g. hot tubs confirmed on the venue's own website) ?>
		</div>
		<?php if ( $related ) : ?>
		<?php echo function_exists( 'ukfd_sv_nl_box' ) ? ukfd_sv_nl_box( 'guide', 'Get new guides and venues by email' ) : ''; // phpcs:ignore -- 1.6.37 ?>
		<nav class="uf-grel" aria-label="Related guides"><h2>Related guides</h2><ul><?php echo $related; // phpcs:ignore ?></ul><p><a href="<?php echo esc_url( ukfd_guides_url() ); ?>">All guides</a></p></nav>
		<?php endif; ?>
	</div>
	<script type="application/json" id="uf-mapdata"><?php echo wp_json_encode( $mapdata ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

function ukfd_render_guides_index() {
	$by = array();
	foreach ( ukfd_guides() as $slug => $g ) {
		$by[ $g['group'] ][ $slug ] = $g;
	}
	ob_start();
	?>
<div class="uf uf-list-page uf-guide-page uf-guide-index">
	<div class="uf-wrap">
		<?php echo ukfd_guide_crumbs( null ); // phpcs:ignore ?>
		<div class="uf-ttl"><span class="uf-ttl-ic" aria-hidden="true"><?php echo ukfd_icon( 'list' ); // phpcs:ignore ?></span><h1>Carp fishing guides</h1></div>
		<p class="uf-intro">Factual lists built only from the facts on our venue pages: day tickets, night fishing, prices, facilities and map pins. No ratings or opinions. A guide is shown only when at least <?php echo (int) UKFD_GUIDE_MIN; ?> venues qualify, and every listing shows its prices and the month we last checked it.</p>
		<?php foreach ( ukfd_guide_groups() as $gk => $label ) : ?>
			<?php if ( empty( $by[ $gk ] ) ) { continue; } ?>
		<section class="uf-gidx">
			<h2><?php echo esc_html( $label ); ?></h2>
			<ul>
			<?php foreach ( $by[ $gk ] as $slug => $g ) : ?>
				<li><a href="<?php echo esc_url( ukfd_guides_url( $slug ) ); ?>"><?php echo esc_html( $g['title'] ); ?></a> <span><?php echo esc_html( ukfd_venues( count( $g['ids'] ) ) ); ?></span></li>
			<?php endforeach; ?>
			</ul>
		</section>
		<?php endforeach; ?>
		<?php if ( function_exists( 'ukfd_quiz_url' ) ) : // 1.6.38 QUIZ ?><p class="uf-gnote uf-gquiz"><b>Test yourself:</b> <a href="<?php echo esc_url( ukfd_quiz_url() ); ?>">try our free carp fishing quizzes</a> (easy, medium and hard).</p><?php endif; ?>
		<p class="uf-gnote">Prices and rules change. Always check with the venue before you travel. Spotted something out of date? <a href="<?php echo esc_url( home_url( '/report-a-change/' ) ); ?>">Report a change</a>.</p>
	</div>
</div>
	<?php
	return ob_get_clean();
}

/** 1.6.46 (REVIEW-1645): the real count behind /places/?water=river (same SQL as the River filter), cached per version. */
function ukfd_s46_river_filter_count() {
	$k = 'ukfd_s46_rivn_' . UKFD_VER;
	$n = get_transient( $k );
	if ( false === $n ) {
		global $wpdb;
		$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_join() . ' WHERE 1=1' . ukfd_filter_sql( array( 'water' => 'river' ), 'd' ) );
		set_transient( $k, $n, 6 * HOUR_IN_SECONDS );
	}
	return (int) $n;
}
