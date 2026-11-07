<?php
/**
 * 1.6.71 display checks. No WordPress and no database.
 *   php scripts/qa/venue-display-1671.php
 */
define( 'ABSPATH', __DIR__ );
$root = dirname( __DIR__, 2 );
require $root . '/theme/ukfd-child/inc/notes.php';
require $root . '/theme/ukfd-child/inc/venue-display.php';
require $root . '/theme/ukfd-child/inc/location-display.php';
require $root . '/theme/ukfd-child/inc/data.php';

$fail = 0;
$ok   = function ( $cond, $name ) use ( &$fail ) {
	if ( $cond ) {
		echo "PASS\t{$name}\n";
		return;
	}
	$fail++;
	echo "FAIL\t{$name}\n";
};

$guest = array(
	array( 'Guest ticket', '£10', 'Guest', 'guest_ticket' ),
	array( 'Day ticket (per angler)', '£8', 'Day', 'day_per_angler' ),
);
$row = array( 'night_fishing' => 'yes', 'night_fishing_notes' => '', 'guest_ticket' => 10, 'day_per_angler' => 8, 'concession_price' => 15, 'night_24h' => 30 );
$offers = ukfd_venue_public_offers( $row, array(
	array( 'Guest ticket', '£10', 'Guest', 'guest_ticket' ),
	array( 'Day ticket (per angler)', '£8', 'Day', 'day_per_angler' ),
	array( 'Concession ticket', '£15', 'Day', 'concession_price' ),
	array( '24 hours', '£30', 'Night', 'night_24h' ),
) );
$names = array_column( $offers, 'name' );
$ok( ! in_array( 'Guest ticket', $names, true ), 'member guest ticket is not a public offer' );
$ok( in_array( 'Day ticket (per angler)', $names, true ), 'a real day ticket stays an offer' );
$ok( ! in_array( 'Concession ticket', $names, true ), 'a concession with no day duration is not a day offer' );
$ok( in_array( '24 hours', $names, true ), 'an open night price keeps its duration name' );
$season = ukfd_venue_public_offers(
	array( 'night_fishing' => 'yes', 'concession_price' => 15 ),
	array( array( 'Season concession', '£15', 'Day', 'concession_price' ) )
);
$ok( array() === $season, 'a season concession is not emitted as a day offer' );
$junior = ukfd_venue_public_offers(
	array( 'concession_price' => 5 ),
	array( array( 'Junior day ticket (12–16)', '£5', 'Day', 'concession_price' ) )
);
$ok( 'Junior day ticket (12–16)' === ( $junior[0]['name'] ?? '' ) && '5.00' === ( $junior[0]['price'] ?? '' ), 'a labelled day concession keeps its name and price' );
$held = ukfd_venue_public_offers(
	array( 'night_fishing' => 'yes', 'night_fishing_notes' => 'Night-season ticket holders only', 'night_24h' => 82 ),
	array( array( '24 hours', '£82', 'Night', 'night_24h' ) ),
	'Night-season ticket holders only'
);
$ok( array() === $held, 'a restricted night price is not an unqualified offer' );

$ok( 'Night fishing: members only' === ukfd_night_chip_label( 'Allowed Members', '' ), 'members wording is members only' );
$j = ukfd_night_chip_label( 'Allowed Members', 'Juniors must fish with an adult.' );
$ok( false !== strpos( $j, 'members only' ) && false !== strpos( $j, 'Juniors must fish with an adult' ), 'a stored junior clause is kept' );
$ok( false === stripos( ukfd_night_chip_label( 'Allowed Members', 'Bivvies only.' ), 'junior' ), 'no junior clause is invented' );
$ok( false === strpos( file_get_contents( $root . '/theme/ukfd-child/inc/venue-display.php' ), '449' ), 'no venue id is hardcoded for night' );

$parts = ukfd_checked_link_parts( 'Details last checked: October 2026 against the venue\'s official website' );
$ok( 'Details last checked' === $parts[0] && false !== strpos( $parts[1], 'October 2026' ), 'check date text is unchanged' );
$ok( null === ukfd_checked_link_parts( '' ), 'no check date means no link phrase' );

$ok( ukfd_dog_note_is_condition( 'under the full control of the owner' ), 'owner-control note is a dog condition' );
$ok( ! ukfd_dog_note_is_condition( 'Dogs welcome' ), 'a welcome note is not a restriction' );
$ok( 'no on site parking' === ukfd_parking_no_wording( 'toilets; no on site parking' ), 'on-site parking note is kept' );
$ok( '' === ukfd_parking_no_wording( 'no parking' ), 'a bare no stays the No parking label' );
$ok( '' === ukfd_parking_no_wording( 'cafe on site' ), 'unrelated notes do not change parking' );

$tariff = 'Official 2021 tariff: day only season £85, day and night season £150.';
$line   = ukfd_price_scope_line( $tariff );
$ok( $line === $tariff, 'dated day-only and day-and-night wording is kept whole' );
$ok( false !== strpos( $line, '2021' ) && false !== strpos( $line, '£85' ) && false !== strpos( $line, '£150' ), 'tariff year and both amounts stay in the sentence' );
$ok( '' === ukfd_price_scope_line( 'Day ticket £10.' ), 'an ordinary day price does not grow a tariff line' );
$split = ukfd_price_scope_line( 'Day only season £85. Day and night season £150. 2021 tariff.' );
$ok( false !== strpos( $split, 'Day only season £85' ) && false !== strpos( $split, 'Day and night season £150' ) && false !== strpos( $split, '2021 tariff' ), 'day-only, day-and-night and the year stay when split' );
$ok( 'Get a permit' === ukfd_join_action_label( 'https://example.com/buy?type=permit' ), 'a permit URL is not Join the club' );
$ok( 'Join the club' === ukfd_join_action_label( 'https://example.com/membership' ), 'a membership URL stays Join the club' );
$heath = 'https://cityoflondon.clubmate.co.uk/home';
$ok( 'Get a permit' === ukfd_join_action_label( $heath, $heath ), 'a permit field is a permit even with no word permit in the URL' );
$ok( 'Join the club' === ukfd_join_action_label( $heath, '' ), 'the same Clubmate home stays Join the club when it is not the permit field' );
$ok( 'Permits through Clubmate' === ukfd_joinclub_note_text( $heath, $heath ), 'permit field on Clubmate is not Joins through Clubmate' );
$ok( 'Joins through Clubmate' === ukfd_joinclub_note_text( $heath, 'https://example.com/other-permit' ), 'a different permit URL does not relabel this Clubmate join link' );
$ok( 'day only' === ukfd_season_amount_kind( $tariff, 85 ), 'the £85 season row is day only' );
$ok( 'day and night' === ukfd_season_amount_kind( $tariff, 150 ), 'the £150 season row is day and night' );
$ok( 'day only' !== ukfd_season_amount_kind( $tariff, 150 ) && 'day and night' !== ukfd_season_amount_kind( $tariff, 85 ), 'each amount keeps its own duration' );
$ok( ' Adult membership £40.' === ukfd_members_fee_sentence( 'Club water, members only', '£40' ), 'members-only opening keeps the fee once' );
$ok( '' === ukfd_members_fee_sentence( 'Club water, members only', '' ), 'no second members-only sentence when there is no fee' );
$ok( ' Members only, adult membership £40.' === ukfd_members_fee_sentence( 'Club water', '£40' ), 'members only is said when the opening did not say it' );
$night_same = ukfd_night_meta_clause( 'Allowed Members', 'Juniors must fish with an adult.' );
$ok( $night_same === ' ' . rtrim( ukfd_night_chip_label( 'Allowed Members', 'Juniors must fish with an adult.' ), '.' ) . '.', 'meta night sentence uses the chip label' );
$ok( ' Night fishing allowed.' === ukfd_night_meta_clause( 'yes', '' ), 'a plain yes stays the short night sentence' );
$ok( '' === ukfd_night_desc_sentence( 'Allowed Members', '' ), 'the old yes/no helper still omits free text' );
$ok( 'Permits page' === ukfd_membership_page_label( 'https://example.com/fishing/permits' ), 'tickets label for a permit URL' );
$ok( 'Club membership page' === ukfd_membership_page_label( 'https://club.example/join' ), 'tickets label for a membership URL' );
$book = file_get_contents( $root . '/theme/ukfd-child/inc/booking.php' );
$ok( false !== strpos( $book, 'ukfd_join_action_label' ) && false !== strpos( $book, 'ukfd_link_is_permit' ), 'join button uses the permit field, not only the word permit' );

$ok( 'https://example/places/england/kent/?night=yes' === ukfd_night_filter_path( 'https://example/location/england/kent/' ), 'night link uses the places filter' );
$ok( false === strpos( ukfd_night_filter_path( 'https://example/location/england/kent/' ), '/location/' ), 'night link does not stay on /location/' );
list( $pg, $pages ) = ukfd_location_page_num( 'region', 61, 2 );
$ok( 2 === $pg && 7 === $pages, 'page 2 of a 61-venue county stays page 2' );
$ok( '' === ukfd_location_list_label( 61, 7 ), 'a paginated county has no View all label' );
$ok( 'View all 4 venues' === ukfd_location_list_label( 4, 1 ), 'a single page may say view all' );
$ok( false !== strpos( ukfd_county_guide_scope( 'Kent' ), 'other species' ), 'county guide scope is not the same list' );
$ok( false !== strpos( ukfd_guide_county_scope( 'Kent' ), 'not this guide' ), 'guide scope says the county list is broader' );

$piece = array( '@type' => 'WebPage', '@id' => 'https://example/location/#webpage', 'url' => 'https://example/location/', 'name' => 'Location | Example' );
$fixed = ukfd_location_schema_webpage( $piece, 'https://example/location/england/kent/', 'Fishing in Kent | Example' );
$ok( 'https://example/location/england/kent/' === $fixed['url'], 'WebPage url is the county page' );
$ok( 'https://example/location/england/kent/#webpage' === $fixed['@id'], 'WebPage id is the county page' );
$ok( 'Fishing in Kent | Example' === $fixed['name'], 'WebPage name is the county title' );
$ok( ! isset( $fixed['aggregateRating'] ), 'no rating is added' );
$other = ukfd_location_schema_webpage( array( '@type' => 'Place', 'name' => 'Kent' ), 'https://example/location/england/kent/', 'X' );
$ok( 'Kent' === $other['name'] && ! isset( $other['url'] ), 'non-WebPage schema is left alone' );

$open = ukfd_row_in_night_filter( array( 'night_fishing_filter' => 'Yes', 'post_tags' => 'Night fishing' ) );
$shut = ukfd_row_in_night_filter( array( 'night_fishing_filter' => 'Yes', 'post_tags' => 'Night fishing, Syndicate' ) );
$mem  = ukfd_row_in_night_filter( array( 'night_fishing_filter' => 'Yes', 'post_tags' => 'Members only', 'booking_type' => 'members_only' ) );
$ok( $open && ! $shut && $mem, 'night count matches the public filter, and a members-only night stays in' );
list( $shown, $rest ) = ukfd_night_breakdown( 29, 5 );
$ok( 5 === $shown && 24 === $rest && 29 === $shown + $rest, 'five names and 24 more are the 29 eligible venues' );
list( $shown6, $rest6 ) = ukfd_night_breakdown( 29, 6 );
$ok( 29 === $shown6 + $rest6 && 30 !== $shown6 + $rest6, 'the remainder is not taken from the larger stored Yes count' );
$ok( true === ukfd_night_hub_row( array( 'night_fishing_filter' => 'Yes', 'post_tags' => 'Members only', 'post_id' => 8, 'booking_type' => 'members_only' ) ), 'a members-only night stays in the county list' );
$ok( false === ukfd_night_hub_row( array( 'night_fishing_filter' => 'Yes', 'post_tags' => 'Syndicate', 'post_id' => 9 ) ), 'a syndicate Yes stays out of the county night list' );
$faq = file_get_contents( $root . '/theme/ukfd-child/inc/ai-search.php' );
$ok( false !== strpos( $faq, 'ukfd_night_breakdown( count( $open ), 5 )' ), 'the night-name remainder uses the eligible count' );
$ok( false === strpos( $faq, 'count( $night ) - count( $names )' ), 'the remainder is not every stored Yes minus the names' );

$venue = file_get_contents( $root . '/theme/ukfd-child/inc/venue.php' );
$list  = file_get_contents( $root . '/theme/ukfd-child/inc/listings.php' );
$foot  = file_get_contents( $root . '/theme/ukfd-child/inc/render.php' );
$bounce = file_get_contents( $root . '/theme/ukfd-child/inc/bounce-1639.php' );
$ok( false === strpos( $venue, 'Species not yet listed' ), 'species filler is gone from the venue page' );
$ok( false === strpos( $list, 'not yet listed' ), 'species filler is gone from result cards' );
$ok( false !== strpos( $foot, "ukfd_footer_link( 'How we check', 'how-we-check' )" ), 'footer links How we check when that page is live' );
$ok( false === strpos( $bounce, "add_query_arg( 'night', 'yes', \$cu )" ), 'venue night link is not the unfiltered location URL' );
$ok( 'Fishing is suspended.' === ukfd_explicit_fishing_suspension( 'Council water. Fishing is suspended. One lake.' ), 'explicit fishing suspension is kept for meta' );
$ok( 'All fishing has been suspended until further notice.' === ukfd_explicit_fishing_suspension( 'All fishing has been suspended until further notice.' ), 'all-fishing suspension sentence is unchanged' );
$ok( '' === ukfd_explicit_fishing_suspension( 'Night fishing is suspended until spring.' ), 'a night-only suspension is not a venue closure' );
$ok( '' === ukfd_explicit_fishing_suspension( 'No day ticket price is listed. Checked in 2021.' ), 'missing prices and a stale check are not a closure' );
$doctor = 'Fishing at the Doctor’s Pond in Great Dunmow is currently suspended.';
$ok( "Fishing at the Doctor's Pond in Great Dunmow is currently suspended." === ukfd_explicit_fishing_suspension( $doctor, "The Doctor's Pond" ), 'this water named in the sentence is kept for meta' );
$ok( '' === ukfd_explicit_fishing_suspension( $doctor, 'The Inn Fishery' ), 'the same sentence is not used for a different water' );
$ok( '' === ukfd_explicit_fishing_suspension( 'Fishing at the Main Lake is currently suspended.', 'The Inn Fishery' ), 'a named part is not a whole-venue suspension' );
$ok( '' === ukfd_explicit_fishing_suspension( 'Fishing at the Inn on the Main Lake is currently suspended.', 'The Inn Fishery' ), 'a part named with the venue is not a whole-venue suspension' );
$ok( false === strpos( $venue, 'currently suspended' ), 'the closure matcher is not widened' );
$ok( false === strpos( $venue, '383' ), 'Doctor Pond is not hardcoded' );
$search = file_get_contents( $root . '/theme/ukfd-child/inc/ai-search.php' );
$ok( false !== strpos( $search, 'ukfd_venue_meta_description( $r )' ), 'theme social text uses the meta description' );
$ok( false !== strpos( $search, "yoast_venue && 'og:description'" ), 'theme does not print a second og:description when Yoast is on' );
$ok( false !== strpos( $venue, 'wpseo_twitter_description' ), 'twitter description uses the same venue text' );

echo $fail ? "FAILED {$fail}\n" : "ALL PASS\n";
exit( $fail ? 1 : 0 );
