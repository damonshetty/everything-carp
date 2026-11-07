<?php
/**
 * 1.5.67 AI-SEARCH (approved by Damon 8 Oct 2026): helps search engines and AI answer tools read the site.
 * Everything here is built only from stored, checked fields: unknown facts are skipped, never guessed.
 *  - ukfd_venue_summary(): one plain-sentence summary at the top of "About this venue".
 *  - ukfd_location_faq(): short factual FAQ on county / town hubs (visible text and FAQPage JSON-LD are built from
 *    the same array, so the markup always mirrors the page).
 *  - Open Graph / Twitter card tags (title, description, URL; no image, as we have no venue photos yet).
 *  - /llms.txt: short plain-text guide to the site, consistent with the robots.txt bot policy (1.5.66).
 * Venue JSON-LD itself (one @graph: WebPage + SportsActivityLocation + BreadcrumbList) is in inc/venue.php.
 */
defined( 'ABSPATH' ) || exit;

/* ---------------- helpers ---------------- */

/**
 * Lowest real day-ticket price for a venue (or null): the day fields whose shown label says "day ticket", so special
 * labels (e.g. Straid's "Discovery Lake family session (90 min)") and DAERA 3-day permits are not called day tickets.
 * Returns array( float min, int number of distinct day-ticket prices ).
 */
function ukfd_ai_day_prices( $r ) {
	$v = array();
	foreach ( ukfd_venue_prices( $r ) as $row ) {
		if ( 'Day' === $row[2] && in_array( $row[3] ?? '', array( 'day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod' ), true ) && false !== stripos( $row[0], 'day ticket' ) && is_numeric( $r[ $row[3] ] ?? '' ) && (float) $r[ $row[3] ] > 0 ) {
			$v[] = round( (float) $r[ $row[3] ], 2 );
		}
	}
	return $v ? array( min( $v ), count( array_unique( $v ) ) ) : null;
}

function ukfd_ai_num_word( $n ) {
	$w = array( 1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten' );
	return $w[ (int) $n ] ?? number_format_i18n( (int) $n );
}

/** "a, b and c" */
function ukfd_ai_and( $items ) {
	$items = array_values( $items );
	if ( count( $items ) < 2 ) {
		return implode( '', $items );
	}
	$last = array_pop( $items );
	return implode( ', ', $items ) . ' and ' . $last;
}

/* ---------------- venue summary ---------------- */

/**
 * Plain-sentence summary of a venue from checked fields only, e.g.
 * "Newland Hall Fishery is a commercial fishery in Roxwell, Essex. Day tickets from £15. Night fishing allowed: 24 hours £30.
 *  Four lakes. Species include common carp, mirror carp, grass carp, perch and roach. Details checked on the official website in Sept 2026."
 * Each clause is skipped when its field is blank. A full closure replaces the price and night clauses (closed venues never
 * offer tickets); a club not taking members gets its status instead of prices, matching the venue header.
 * Returns '' when there is nothing beyond the name to say.
 */
function ukfd_venue_summary( $r ) {
	$name  = html_entity_decode( $r['title'] ?? $r['post_title'] ?? '', ENT_QUOTES );
	$where = ukfd_place_line( $r );
	$vt    = ukfd_vtype( $r );
	$kind  = array(
		'commercial_fishery' => 'commercial fishery',
		'club_water'         => 'club water',
		'council_water'      => 'council water',
		'canal_crt'          => 'Canal & River Trust water',
		'river_stretch'      => 'river stretch',
		'trout_fishery'      => 'trout fishery',
		'public_water'       => 'public angling water',
	)[ $r['venue_type'] ?? '' ] ?? '';
	$facts = array();
	$ci    = ukfd_closure_info( $r );
	$cfull = $ci && 'full' === $ci['scope'];
	$ms    = ukfd_membership_status( $r );

	if ( $ci ) {
		$facts[] = ukfd_ucfirst( rtrim( $ci['chip'], '.' ) ) . '.';
	}
	if ( ! $cfull ) {
		$dp = ukfd_ai_day_prices( $r );
		if ( $ms ) {
			$facts[] = 'syndicate' === $ms['kind'] ? 'Syndicate water: no day tickets.' : ( 'residents' === $ms['kind'] ? 'Residents only: no day tickets.' : $ms['label'] . ': not open to new members.' );
		} elseif ( null !== ukfd_daera_permit( $r ) ) {
			$facts[] = '3-day permit ' . ukfd_gbp( ukfd_daera_permit( $r ) ) . ( ukfd_gbp( $r['membership_adult'] ?? '' ) ? ', season permit ' . ukfd_gbp( $r['membership_adult'] ) : '' ) . ', plus an NI rod licence.';
		} elseif ( $dp ) {
			$rn      = ( 1 === $dp[1] && function_exists( 'ukfd_rod_note' ) && ukfd_rod_note( $r ) ) ? ' (' . ukfd_rod_note( $r ) . ')' : ''; // 1.6.62
			$facts[] = ( 1 === $dp[1] ? 'Day ticket ' : 'Day tickets from ' ) . ukfd_gbp( $dp[0] ) . $rn . '.';
		} elseif ( 'members_only' === ( $r['booking_type'] ?? '' ) ) {
			$facts[] = 'Members only' . ( ukfd_gbp( $r['membership_adult'] ?? '' ) ? ', adult membership ' . ukfd_gbp( $r['membership_adult'] ) : '' ) . '.';
		} elseif ( 'group_only' === ( $r['booking_type'] ?? '' ) ) {
			$facts[] = 'Group bookings only.';
		}
		if ( ! $ms ) {
			$nf    = trim( (string) ( $r['night_fishing'] ?? '' ) );
			$np    = ukfd_night_price( $r );
			$nl    = $np ? array( '24h' => '24 hours', 'night' => 'night session', '48h' => '48 hours' )[ $np[1] ] . ' ' . $np[0] : '';
			$label = ukfd_night_chip_label( $nf, function_exists( 'ukfd_night_public_notes' ) ? ukfd_night_public_notes( $r ) : '' ); // same words as the night chip
			if ( 'Night fishing allowed' === $label ) {
				$facts[] = 'Night fishing allowed' . ( $nl ? ': ' . $nl : '' ) . '.';
			} elseif ( 'No night fishing' === $label ) {
				$facts[] = 'No night fishing.';
			} elseif ( '' !== $label ) {
				$facts[] = rtrim( $label, '.' ) . ( $nl ? ' (' . $nl . ')' : '' ) . '.';
			}
		}
	}
	if ( ! ukfd_is_running_water( $r ) && is_numeric( $r['lake_count'] ?? '' ) && (int) $r['lake_count'] > 0 ) {
		$facts[] = ukfd_ucfirst( ukfd_ai_num_word( (int) $r['lake_count'] ) ) . ( 1 === (int) $r['lake_count'] ? ' lake.' : ' lakes.' );
	}
	$sp = array_values( array_filter( array_map( 'trim', explode( ',', ukfd_venue_species( $r ) ) ), 'strlen' ) );
	if ( $sp ) {
		$sp = array_values( array_unique( array_map( function ( $s ) {
			return preg_replace( '/\bf1\b/', 'F1', mb_strtolower( $s ) );
		}, $sp ) ) );
		// Plain "trout" only repeats named trout types (same idea as the plain "carp" rule in ukfd_venue_species()).
		if ( in_array( 'trout', $sp, true ) && preg_grep( '/^(?:brown|rainbow|blue|tiger|golden|sea|brook)\s+trout$/', $sp ) ) {
			$sp = array_values( array_diff( $sp, array( 'trout' ) ) );
		}
		$facts[] = count( $sp ) > 5 ? 'Species include ' . implode( ', ', array_slice( $sp, 0, 5 ) ) . ' and more.' : 'Species: ' . ukfd_ai_and( $sp ) . '.';
	}
	if ( ! $facts ) {
		return '';
	}
	$lead = $name . ( $kind ? ' is a ' . $kind . ( $where ? ' in ' . $where : '' ) : ( $where ? ', ' . $where : '' ) ) . '.';
	$lc   = ukfd_checked_label( $r['post_id'] );
	$src  = ukfd_venue_source( $r );
	$prep = preg_match( '/^\d/', (string) $lc ) ? ' on ' : ' in '; // 1.6.25: "on 30 September 2026", "in Sept 2026"
	$chk  = $lc ? ( $src ? 'Details checked on the ' . $src . $prep . $lc . '.' : 'Details last checked' . $prep . $lc . '.' ) : '';
	return trim( $lead . ' ' . implode( ' ', $facts ) . ( $chk ? ' ' . $chk : '' ) );
}

function ukfd_venue_summary_html( $r ) {
	$s = ukfd_venue_summary( $r );
	return '' === $s ? '' : '<p class="uf-vsum">' . esc_html( $s ) . '</p>';
}

/* ---------------- location FAQ ---------------- */

/**
 * Factual FAQ for a county / town hub: array of array( 'q' => text, 'a' => html, 't' => plain text ).
 * Shown on county pages with 2+ venues and town pages with 3+ venues (smaller towns are thin, and 1-venue towns noindex).
 * Counts use the same rules as the site filters: night = ukfd_night_where() (same as ?night=yes); day tickets =
 * booking_type walk_up / prebook, not DAERA (same as ?ticket=day); members only = booking_type members_only.
 * Cheapest: lowest "day ticket" price (ukfd_ai_day_prices), skipping full closures and clubs not taking members.
 */
function ukfd_location_faq( $loc, $ids ) {
	static $cache = array();
	$key = md5( wp_json_encode( array( $loc['country'], $loc['region'], $loc['city'], $loc['type'] ) ) );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$total = count( $ids );
	$out   = array();
	if ( 'country' === $loc['type'] || ( 'region' === $loc['type'] && $total < 2 ) || ( 'city' === $loc['type'] && $total < 3 ) ) {
		return $cache[ $key ] = $out;
	}
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT d.*, p.post_title AS title, p.post_content FROM ' . ukfd_table() . " d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE d.post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY p.post_title ASC', ARRAY_A );
	$day = 0;
	$mem = 0;
	$pae = 0;
	$night = array();
	$cheap = null;
	$cheap_v = array();
	foreach ( $rows as $r ) {
		$tags = array_map( 'trim', explode( ',', (string) $r['post_tags'] ) );
		if ( in_array( $r['booking_type'], array( 'walk_up', 'prebook' ), true ) && ! ukfd_is_daera_pae( $r ) ) {
			$day++;
		}
		if ( 'members_only' === $r['booking_type'] ) {
			$mem++;
		}
		if ( ukfd_is_daera_pae( $r ) ) {
			$pae++;
		}
		$ci = ukfd_closure_info( $r );
		if ( 'Yes' === $r['night_fishing_filter'] ) { // stored Yes. The named list uses the same eligible rows as the county line.
			$r['_open'] = function_exists( 'ukfd_night_hub_row' ) ? ukfd_night_hub_row( $r ) : ( function_exists( 'ukfd_row_in_night_filter' ) ? ukfd_row_in_night_filter( $r ) : ! array_intersect( array( 'Membership closed', 'Syndicate', 'Residents only' ), $tags ) );
			$night[]    = $r;
		}
		if ( ( $ci && 'full' === $ci['scope'] ) || ukfd_membership_status( $r ) ) {
			continue;
		}
		$dp = ukfd_ai_day_prices( $r );
		if ( $dp ) {
			if ( null === $cheap || $dp[0] < $cheap - 0.001 ) {
				$cheap   = $dp[0];
				$cheap_v = array( $r );
			} elseif ( abs( $dp[0] - $cheap ) < 0.001 ) {
				$cheap_v[] = $r;
			}
		}
	}
	$label = $loc['label'];
	$in    = 'city' === $loc['type'] ? $label . ', ' . $loc['region'] : $label;
	$link  = function ( $r ) {
		return array( '<a href="' . esc_url( get_permalink( (int) $r['post_id'] ) ) . '">' . esc_html( html_entity_decode( $r['title'], ENT_QUOTES ) ) . '</a>', html_entity_decode( $r['title'], ENT_QUOTES ) );
	};

	// 1. How many venues.
	$bits = array();
	$all  = function ( $n ) use ( $total ) {
		return $n === $total ? ( 2 === $total ? 'both' : 'all ' . number_format_i18n( $n ) ) : number_format_i18n( $n );
	};
	if ( $day ) {
		$bits[] = $all( $day ) . ' ' . ( 1 === $day ? 'sells' : 'sell' ) . ' day tickets to the public';
	}
	if ( $mem ) {
		$bits[] = $all( $mem ) . ' ' . ( 1 === $mem ? 'is' : 'are' ) . ' for club members only';
	}
	if ( $pae ) {
		$bits[] = $all( $pae ) . ' ' . ( 1 === $pae ? 'is a DAERA public angling water' : 'are DAERA public angling waters' ) . ', fished with a DAERA permit and an NI rod licence';
	}
	$a = sprintf( 'We list %s in %s.', ukfd_venues( $total ), $in ) . ( $bits ? ' ' . ukfd_ucfirst( ukfd_ai_and( $bits ) ) . '.' : '' );
	$out[] = array( 'q' => sprintf( 'How many fishing venues are there in %s?', $label ), 'a' => esc_html( $a ), 't' => $a );

	// 2. Night fishing (only when at least one venue says yes: "not stated" is not "no").
	if ( $night ) {
		$open  = array_values( array_filter( $night, function ( $r ) { return ! empty( $r['_open'] ); } ) );
		$nr    = count( array_filter( $night, function ( $r ) { return ! ukfd_row_in_night_filter( $r ); } ) ); // tag exclusions only; a suspension is left out of the list, not described as tagged
		list( $shown_n, $more ) = ukfd_night_breakdown( count( $open ), 5 ); // remainder is the rest of this set, not every stored Yes
		$names = array();
		$plain = array();
		foreach ( array_slice( $open, 0, $shown_n ) as $r ) {
			list( $h, $p ) = $link( $r );
			$names[] = $h;
			$plain[] = $p;
		}
		$n = count( $open );
		$rs   = $nr ? sprintf( ' %s %s tagged membership closed, syndicate or residents only, and %s not in the night-fishing list.', number_format_i18n( $nr ), 1 === $nr ? 'is' : 'are', 1 === $nr ? 'is' : 'are' ) : '';
		if ( $n > 0 ) {
			$head = sprintf( '%s of the %s listed in %s %s night fishing', number_format_i18n( $n ), ukfd_venues( $total ), $in, 1 === $n ? 'allows' : 'allow' );
			if ( $n === $total ) {
				$head = sprintf( 'All %s listed in %s allow night fishing', ukfd_venues( $total ), $in );
			}
			$tail_h = $more > 0 ? ' and <a href="' . esc_url( add_query_arg( 'night', 'yes', $loc['filter_url'] ?? $loc['places_url'] ) ) . '">' . number_format_i18n( $more ) . ' more</a>' : '';
			$tail_t = $more > 0 ? ' and ' . number_format_i18n( $more ) . ' more' : '';
			$join = function ( $items ) use ( $more ) {
				if ( ! $items ) {
					return '';
				}
				$lead = implode( ' · ', array_slice( $items, 0, -1 ) );
				return ( count( $items ) > 1 ? $lead . ( $more > 0 ? ' · ' : ' and ' ) : '' ) . end( $items );
			};
			$ah = esc_html( $head ) . ': ' . $join( $names ) . $tail_h . '.' . esc_html( $rs ) . ' Rules differ by venue, so check each listing.';
			$at = $head . ': ' . $join( $plain ) . $tail_t . '.' . $rs . ' Rules differ by venue, so check each listing.';
		} else {
			$ah = esc_html( trim( $rs ) ) . ' Rules differ by venue, so check each listing.';
			$at = trim( $rs ) . ' Rules differ by venue, so check each listing.';
		}
		$out[] = array( 'q' => sprintf( 'Where can I go night fishing in %s?', $label ), 'a' => $ah, 't' => $at );
	}

	// 3. Cheapest listed day ticket.
	if ( null !== $cheap ) {
		$hs = array();
		$ps = array();
		foreach ( array_slice( $cheap_v, 0, 3 ) as $r ) {
			list( $h, $p ) = $link( $r );
			$hs[] = $h;
			$ps[] = $p;
		}
		$extra = count( $cheap_v ) - count( $hs );
		$hs_s  = ukfd_ai_and( $hs ) . ( $extra > 0 ? ' and ' . number_format_i18n( $extra ) . ' more' : '' );
		$ps_s  = ukfd_ai_and( $ps ) . ( $extra > 0 ? ' and ' . number_format_i18n( $extra ) . ' more' : '' );
		$note  = ' Prices are as published by each venue, and some price lists are older, so check before you go.';
		$out[] = array(
			'q' => sprintf( 'What is the cheapest day ticket in %s?', $label ),
			'a' => sprintf( 'The cheapest day ticket we list in %s is %s, at %s.', esc_html( $in ), esc_html( ukfd_gbp( $cheap ) ), $hs_s ) . esc_html( $note ),
			't' => sprintf( 'The cheapest day ticket we list in %s is %s, at %s.', $in, ukfd_gbp( $cheap ), $ps_s ) . $note,
		);
	}
	return $cache[ $key ] = $out;
}

function ukfd_location_faq_html( $loc, $ids ) {
	$faq = ukfd_location_faq( $loc, $ids );
	if ( ! $faq ) {
		return '';
	}
	$h = '';
	foreach ( $faq as $i => $f ) {
		$h .= '<h3 id="uf-faq-' . ( $i + 1 ) . '">' . esc_html( $f['q'] ) . '</h3><p>' . $f['a'] . '</p>'; // a: built with esc_html / esc_url above
	}
	return '<section class="uf-loc-faq" aria-labelledby="uf-loc-faq-h"><h2 id="uf-loc-faq-h">Fishing in ' . esc_html( $loc['label'] ) . ': quick answers</h2>' . $h . '</section>';
}

function ukfd_location_faq_ld( $loc, $ids ) {
	$faq = ukfd_location_faq( $loc, $ids );
	if ( ! $faq ) {
		return null;
	}
	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map( function ( $f ) {
			return array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['t'] ) );
		}, $faq ),
	);
}

/* ---------------- Open Graph / Twitter card ---------------- */

/** og: tags on the homepage, venue pages and location hubs (title + description as already shown in <title> / meta description). */
add_action( 'wp_head', function () {
	$t = '';
	$d = '';
	$u = '';
	$type = 'website';
	if ( ukfd_seo_yield() ) { // 1.5.91: the SEO plugin prints Open Graph on these pages
		return;
	}
	if ( is_front_page() ) {
		$t = ukfd_home_title(); // 1.5.88
		$d = ukfd_front_description();
		$u = home_url( '/' );
	} elseif ( ukfd_is_venues_page() ) {
		$t = ukfd_venues_title();
		$d = ukfd_home_description();
		$u = ukfd_venues_url();
	} elseif ( function_exists( 'ukfd_is_venue' ) && ukfd_is_venue() && ukfd_venue_row() ) {
		$r = ukfd_venue_row();
		$t = ukfd_venue_titles_for( $r )['social']; // 1.6.23
		$d = ukfd_venue_meta_description( $r ); // same text as <meta name="description">
		$u = get_permalink( $r['post_id'] );
		$type = 'article';
	} elseif ( function_exists( 'ukfd_is_location_hub' ) && ukfd_is_location_hub() && ukfd_location_ctx() ) {
		$loc = ukfd_location_ctx();
		$t   = ukfd_location_title( $loc, 0 );
		$d   = ukfd_location_meta_description( $loc, count( ukfd_location_venue_ids( $loc ) ) );
		$u   = ukfd_location_canonical( $loc );
	} elseif ( function_exists( 'ukfd_guide_current' ) && '' !== ukfd_guide_current() ) { // 1.5.68 GUIDES
		$cur = ukfd_guide_current();
		$t   = ukfd_guide_title( $cur );
		$d   = 'index' === $cur ? ukfd_guides_index_description() : ukfd_guide_meta_description( ukfd_guides()[ $cur ] );
		$u   = 'index' === $cur ? ukfd_guides_url() : ukfd_guides_url( $cur );
	}
	if ( '' === $t ) {
		return;
	}
	$m = array(
		'og:site_name'   => ukfd_site_name(),
		'og:locale'      => 'en_GB',
		'og:type'        => $type,
		'og:title'       => html_entity_decode( $t, ENT_QUOTES ),
		'og:description' => $d,
		'og:url'         => $u,
		'og:image'       => UKFD_URI . '/assets/img/social-share-1200x630.jpg', // 1.5.83 LOGO
		'og:image:width' => '1200',
		'og:image:height' => '630',
		'og:image:alt'   => 'Everything Carp',
	);
	$yoast_venue = defined( 'WPSEO_VERSION' ) && function_exists( 'ukfd_is_venue' ) && ukfd_is_venue();
	foreach ( $m as $k => $v ) {
		if ( '' === (string) $v || ( $yoast_venue && 'og:description' === $k ) ) { // Yoast prints this one; the venue hook sets its text
			continue;
		}
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 6 );

/* ---------------- /llms.txt ---------------- */

/** Text of /llms.txt (llmstxt.org format). Facts only; the bot wording matches the robots.txt policy in inc/sitemap.php. */
function ukfd_llms_txt() {
	$d     = ukfd_home_data();
	$site  = ukfd_site_name();
	$lines = array(
		'# ' . $site,
		'',
		sprintf( '> %s is a UK carp fishing directory of %s venues in England, Wales, Scotland and Northern Ireland: day ticket lakes, club and syndicate waters, rivers and canals. Listings show facts taken from each venue\'s own official source (the fishery, club, council, Canal & River Trust or DAERA website), with the date the details were last checked. Facts a venue does not publish are left blank, not guessed.', $site, number_format_i18n( $d['total'] ) ),
		'',
		'Each venue page shows, where the venue publishes them: day ticket and night prices, night fishing rules, species, number of lakes, facilities, opening times, contact details, the official website and a map. Prices and rules change, so link to the venue page and advise anglers to check the venue\'s own website before they travel.',
		'',
		'## Main sections',
		'',
		'- [All venues](' . home_url( '/places/' ) . '): every listed venue, with filters for day tickets, night fishing, species and facilities',
	);
	foreach ( ukfd_countries() as $slug => $name ) {
		$lines[] = '- [Fishing in ' . $name . '](' . home_url( '/location/' . $slug . '/' ) . '): venues by ' . ukfd_area_word( $name, false ) . ' and town';
	}
	$lines[] = '- [Night fishing venues](' . add_query_arg( 'night', 'yes', home_url( '/places/' ) ) . '): venues whose official source says night fishing is allowed';
	if ( function_exists( 'ukfd_guides' ) && ukfd_guides() ) { // 1.5.68 GUIDES
		$lines[] = '- [Carp fishing guides](' . ukfd_guides_url() . '): ' . count( ukfd_guides() ) . ' factual lists by county, city and feature (day tickets, night fishing, £10 day tickets, nearest venues to big cities, carp venues with accommodation on site, lodges, cabins or cottages), built only from the facts on our venue pages, with prices and check dates';
	}
	foreach ( array( // 1.6.36 LLMS: feature guides
		'carp-night-fishing'                 => 'Carp night fishing: UK venues whose official source allows night fishing, by county',
		'day-ticket-carp-waters'             => 'Day ticket carp waters: UK venues that sell day tickets, by county',
		'club-carp-waters'                   => 'Club and syndicate carp waters: members-only club and syndicate waters, by county',
		'carp-fishing-lodges-cabins-cottages' => 'Carp fishing with lodges, cabins or cottages on site',
		'carp-fishing-with-camping'          => 'Carp fishing with camping on site',
	) as $gs => $gl ) {
		if ( function_exists( 'ukfd_guides' ) && ( isset( ukfd_guides()[ $gs ] ) ) ) {
			$lines[] = '- [' . preg_replace( '/:.*$/', '', $gl ) . '](' . ukfd_guides_url( $gs ) . ')' . ( false !== strpos( $gl, ':' ) ? ':' . preg_replace( '/^[^:]*:/', '', $gl ) : '' );
		}
	}
	$cat = get_term_by( 'slug', 'day-ticket-carp', 'gd_placecategory' );
	if ( $cat && ! is_wp_error( get_term_link( $cat ) ) ) {
		$lines[] = '- [Day ticket carp fishing](' . get_term_link( $cat ) . '): carp venues that sell day tickets';
	}
	$lxt = get_term_by( 'slug', 'lake-exclusive', 'gd_place_tags' ); // 1.6.11 LAKE-EXCLUSIVE
	if ( $lxt && function_exists( 'ukfd_lx_count' ) && ukfd_lx_count() >= UKFD_LX_LOC_MIN && ! is_wp_error( get_term_link( $lxt ) ) ) {
		$lines[] = '- [Lake exclusive venues](' . get_term_link( $lxt ) . '): venues whose own website offers the whole lake (or the whole fishery) to book for your group';
	}
	$pages = array(
		'rod-licence'     => 'Rod licence: which licence or permit you need in each UK nation',
		'carp-fishing-for-beginners' => 'Carp fishing for beginners',
		'rigs-methods'    => 'Rigs and methods',
		'specimen-hunters' => 'Specimen hunters',
		'about'           => 'About ' . $site,
		'contact'         => 'Contact',
		'report-a-change' => 'Report a change: tell us when a listing is out of date',
	);
	$more = array();
	foreach ( $pages as $slug => $lab ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$more[] = '- [' . preg_replace( '/:.*$/', '', $lab ) . '](' . get_permalink( $p ) . ')' . ( false !== strpos( $lab, ':' ) ? ':' . preg_replace( '/^[^:]*:/', '', $lab ) : '' );
		}
	}
	if ( $more ) {
		$lines[] = '';
		$lines[] = '## Guides and help';
		$lines[] = '';
		$lines   = array_merge( $lines, $more );
	}
	$lines[] = '';
	$lines[] = '## Crawling and use';
	$lines[] = '';
	$lines[] = '- Search engines and AI search or answer tools that link back to our pages are welcome (see robots.txt).';
	$lines[] = '- AI training crawlers are blocked in robots.txt. Please do not use this content to train AI models.';
	$lines[] = '- XML sitemap: ' . home_url( defined( 'WPSEO_VERSION' ) ? '/sitemap_index.xml' : '/wp-sitemap.xml' ); // 1.6.36: Yoast sitemap, no redirect
	return implode( "\n", $lines ) . "\n";
}

add_action( 'parse_request', function () {
	$path = wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home . '/llms.txt' !== $path ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' ); // a machine file, not a page for search results
	header( 'Cache-Control: public, max-age=3600' );
	echo ukfd_llms_txt(); // phpcs:ignore -- plain text
	exit;
}, 0 );
