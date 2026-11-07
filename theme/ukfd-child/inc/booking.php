<?php
/**
 * "Book online" button (approved by Damon, 29 Sep 2026).
 *
 * Only booking links that were checked by hand are shown. Each entry is post ID => the exact booking_url
 * that was checked, so if the stored URL changes (or a new venue gets one) the button stays hidden until
 * the new link is checked and added here. Checked 29 Sep 2026 (BST): every link below is the venue's own
 * site or a booking provider the venue links to from its own site. Full notes:
 * /workspace/launch/prelaunch/booking-url-check.csv
 */
defined( 'ABSPATH' ) || exit;

function ukfd_booking_vetted() {
	$v = ukfd_booking_vetted_all();
	return ( function_exists( 'ukfd_hide_agg' ) && ukfd_hide_agg() ) ? array_filter( $v, function ( $u ) { return ! ukfd_is_agg_url( $u ); } ) : $v;
}

/** The full hand-checked list, aggregators included (kept for restore). */
function ukfd_booking_vetted_all() {
	return array(
		43  => 'https://sevenlakesfishery.clubmate.co.uk/MemberArea/Bookings',       // Seven Lakes – Clubmate, linked from sevenlakes.co.uk
		44  => 'https://www.thealefisheries.co.uk/tickets-memberships-ts-cs.html',   // Theale – own ticket shop
		46  => 'https://www.gocatch.fish/profile/d91fafe2-db6b-4e57-89ab-1e71aa6854e1', // Linear – Catch, linked from linear-fisheries.co.uk
		47  => 'https://www.upperfarmhenton.co.uk/book-fishing-online',              // Upper Farm – own online booking
		48  => 'https://swimbooker.com/fishery/11667',                               // Panshill – Swimbooker, linked from panshillfishery.co.uk
		49  => 'https://orchid-lakes.co.uk/price-availability/',                     // Orchid Lakes – own page with Swimbooker booking
		56  => 'https://www.embryoangling.org/venue/baulking-lake/',                 // Baulking – Embryo booking calendar + basket (group bookings)
		57  => 'https://partridgelakes.co.uk/shop/day-ticket/',                      // Partridge Lakes – own shop
		109 => 'https://www.bradshawhallfisheries.co.uk/tickets/',                   // Bradshaw Hall – own ticket shop
		125 => 'https://www.cooleacresfishery.co.uk/',                               // Coole Acres – own site with Swimbooker booking widget
		127 => 'https://www.nantwichangling.com/buy-permits/',                       // Hurleston – Nantwich AS online day permits
		148 => 'https://ncfisheries.uk/booking-page/',                               // Moss Nook – own booking page
		159 => 'https://www.wyresidelakes.co.uk/book?category=fishing',              // Wyreside – own booking
		163 => 'https://pheasantswoodfishery.co.uk/booking-form/',                   // Pheasants Wood – own booking form (pay online)
		243 => 'https://www.gocatch.fish/profile/1261feb6-b2bb-46ff-9791-0ee17dc81b82', // Shearwater – Catch, linked from longleat.co.uk
		262 => 'https://www.sandhurstlake.co.uk/',                                   // Sandhurst – own site "Book Tickets" (Swimbooker widget)
		568 => 'https://www.sibsonfisheries.co.uk/book',                             // Sibson – own booking
		626 => 'https://pressmanorfishinglakes.com/book-now/',                       // Press Manor – own booking
		// Booking-link scan, 29 Sep 2026 (BST, approved by Damon): Swimbooker / Catch / Clubmate pages the venue links to from its
		// own site; each target loaded (200) and names the venue or its club. Notes: /workspace/launch/onsite-all/booking-apply.json
		110 => 'https://withnellanglingclub.clubmate.co.uk/memberarea/bookings', // Shales Holes – Clubmate ("Withnell Angling Club"), linked from withnell-angling-club.co.uk; booking scan 29 Sep 2026
		155 => 'https://withnellanglingclub.clubmate.co.uk/memberarea/bookings', // Leeds & Liverpool Canal, Bridges 80-92 – Clubmate ("Withnell Angling Club"), linked from withnell-angling-club.co.uk; booking scan 29 Sep 2026
		164 => 'https://www.gocatch.fish/profile/ab1f34c9-9dd4-45ad-ade4-a0a322c580df', // Wyre Parks Fishery – Catch ("Wyre Parks Fishery"), linked from wyreparksfishery.co.uk; booking scan 29 Sep 2026
		179 => 'https://swimbooker.com/fishery/14143', // Headlands Farm Fishery – Swimbooker ("Headlands Farm Fishery"), linked from headlandsfarm.co.uk; booking scan 29 Sep 2026
		180 => 'https://www.gocatch.fish/profile/9008a772-36ee-41f8-8536-f11597de8343', // Lin Brook Carp Fishery – Catch ("Lin Brook Carp Fishery"), linked from linbrookcarpfishery.co.uk; booking scan 29 Sep 2026
		239 => 'https://www.gocatch.fish/profile/e6fb8fef-6af0-49a9-9a16-4953adc0b003', // The Islands Carp Fishery – Catch ("The Islands Carp Fishery"), linked from cmfisheries.co.uk; booking scan 29 Sep 2026
		317 => 'https://www.gocatch.fish/profile/0b77021e-dc23-47a4-b7fe-921371e33743', // Swanborough Fishing Lakes – Catch ("Swanborough Fishing Lakes"), linked from swanboroughfishinglakes.com; booking scan 29 Sep 2026
		320 => 'https://swimbooker.com/fishery/10356', // Wylands Farm Fishery – Swimbooker ("Wylands Angling Centre"), linked from thefamilyparksgroup.co.uk; booking scan 29 Sep 2026
		322 => 'https://swimbooker.com/fishery/10929', // Hawkhurst Fish Farm – Swimbooker ("Hawkhurst Fish Farm"), linked from hawkhurstfishfarm.co.uk; booking scan 29 Sep 2026
		326 => 'https://swimbooker.com/fishery/11701', // Cottington Lakes – Swimbooker ("Cottington Lakes Fishery"), linked from cottingtonlakes.co.uk; booking scan 29 Sep 2026
		334 => 'https://swimbooker.com/fishery/10201', // Hartley Lands Fishery – Swimbooker ("Hartley Lands Fishery"), linked from hartleylandsfishery.co.uk; booking scan 29 Sep 2026
		337 => 'https://www.gocatch.fish/profile/7f638092-5635-4f7b-a748-4b643c4d8a4f', // Clay Pit Fishery – Catch ("Clay Pit Fishery"), linked from claypitfishery.co.uk; booking scan 29 Sep 2026
		364 => 'https://swimbooker.com/fishery/11341', // Manor Fisheries – Swimbooker ("Manor Fisheries"), linked from manor-fisheries.com; booking scan 29 Sep 2026
		397 => 'https://swimbooker.com/fishery/10468', // Blind Lane Fisheries – Swimbooker ("Blind Lane Fisheries"), linked from blindlanefisheries.co.uk; booking scan 29 Sep 2026
		412 => 'https://www.gocatch.fish/profile/83fc3d8b-7d60-4bf2-b468-4139de0edc8c', // Clavering Fishing Lakes – Catch ("Clavering Lakes"), linked from claveringlakes.co.uk; booking scan 29 Sep 2026
		417 => 'https://www.gocatch.fish/profile/34ce7c1f-c0bc-41e3-bf98-a6f372024296', // Blythe Waters – Catch ("Blythe Waters Fishery"), linked from canalrivertrust.org.uk; booking scan 29 Sep 2026
		419 => 'https://www.gocatch.fish/profile/061a7204-3db6-44a8-b1fb-39aee858f899', // Kingsbury Fishery – Catch ("Kingsbury Fishery"), linked from kingsburyfishery.co.uk; booking scan 29 Sep 2026
		420 => 'https://www.gocatch.fish/profile/8fc9933d-f2ab-43c4-86ee-523eb832e673', // Makins Fishery – Catch ("Makins Fishery"), linked from makinsfishery.co.uk; booking scan 29 Sep 2026
		452 => 'https://coppicelanepools.clubmate.co.uk/', // Coppice Lane Pools – Clubmate ("Coppice Lane Pools"), linked from coppicelanefishery.co.uk; booking scan 29 Sep 2026
		482 => 'https://www.gocatch.fish/profile/fae4f81a-012f-42b4-9df0-b948683b7b9e', // Frisby Lakes Fishery – Catch ("Frisby Lakes Fishery"), linked from frisbylakesfishery.co.uk; booking scan 29 Sep 2026
		483 => 'https://www.gocatch.fish/profile/55506634-26f3-4cfd-9852-e4421665c784', // Lakeside Sporting – Catch ("Lakeside Sporting Fishery"), linked from hadfieldguns.com; booking scan 29 Sep 2026
		493 => 'https://www.gocatch.fish/profile/64b9c690-36e0-4f4b-95d3-2b71e7cf2274', // Whetstone Gorse Fishery – Catch ("Whetstone Gorse Fishery"), linked from whetstonegorsefishery.co.uk; booking scan 29 Sep 2026
		503 => 'https://swimbooker.com/fishery/11929', // Trent View Carp Fishery – Swimbooker ("Trent View Carp Fishery"), linked from trentviewcarpfishery.co.uk; booking scan 29 Sep 2026
		593 => 'https://swimbooker.com/fishery/11599', // Old Mill Lakes – Swimbooker ("Old Mill Lakes"), linked from oldmilllakes.com; booking scan 29 Sep 2026
		608 => 'https://swimbooker.com/fishery/12227', // Lincoln Lane Lakes – Swimbooker ("Lincoln Lane Lakes"), linked from lincolnlanelakes.co.uk; booking scan 29 Sep 2026
		614 => 'https://swimbooker.com/fishery/10858', // Cobbleacre Park – Swimbooker ("Cobbleacre Park Lakes"), linked from cobbleacre.co.uk; booking scan 29 Sep 2026
		616 => 'https://www.gocatch.fish/profile/e678d43f-1aef-4dfd-a9b6-5c2345550708', // Cross Drove Fishery – Catch ("Cross Drove Fishery"), linked from crossdrovefishery.co.uk; booking scan 29 Sep 2026
		689 => 'https://www.gocatch.fish/profile/bfce250d-a301-460e-9c1c-75194b4fa02c', // Longham Lake – Catch ("South West Lakes - Longham Lake"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		690 => 'https://www.gocatch.fish/profile/de404302-b100-4f23-9bbe-77b6caad105c', // Creedy Lakes – Catch ("Creedy Lakes"), linked from creedylakes.com; booking scan 29 Sep 2026
		692 => 'https://www.gocatch.fish/profile/a2403d48-a1f1-4fba-97de-a6f07f59ea80', // Furzebray Carp Lakes – Catch ("Furzebray Lakes"), linked from furzebraylakes.co.uk; booking scan 29 Sep 2026
		699 => 'https://www.gocatch.fish/profile/bec758cf-da61-46f9-8ac4-8b4fbf74a9cb', // Newbarn Farm Fishery & Angling Centre – Catch ("Newbarn Farm Fishery & Holiday cottages"), linked from newbarnfarm.co.uk; booking scan 29 Sep 2026
		704 => 'https://www.gocatch.fish/profile/584cbf90-a5c7-411b-98ea-96b653780490', // Lower Slade Reservoir – Catch ("South West Lakes - Lower Slade Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		705 => 'https://www.gocatch.fish/profile/ada35304-3e3b-4687-b3a7-98a3bd6e1408', // Jennetts Reservoir – Catch ("South West Lakes - Jennetts Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		706 => 'https://www.gocatch.fish/profile/0e105322-bfc9-4c54-ade9-7e4878451212', // Darracott Reservoir – Catch ("South West Lakes - Darracott Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		707 => 'https://www.gocatch.fish/profile/fb60deb7-4c0c-4c6a-ace1-040d2aca4562', // Squabmoor Reservoir – Catch ("South West Lakes - Squabmoor Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		708 => 'https://www.gocatch.fish/profile/e4420e11-8d2d-45a6-af33-535c4a3a659a', // Lower Tamar Lake – Catch ("South West Lakes - Upper Tamar - Lower Tamar"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		721 => 'https://marazionanglingclub.clubmate.co.uk/', // Marazion Angling Club - St Erth Lake – Clubmate ("Marazion Angling Club"), linked from marazionanglingclub.com; booking scan 29 Sep 2026
		722 => 'https://www.gocatch.fish/profile/0a875a93-941c-413b-bf14-8d210d468dad', // Argal Reservoir – Catch ("South West Lakes - Argal Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		723 => 'https://www.gocatch.fish/profile/55f4b4ca-8754-4d2d-8c69-9c0567922531', // Bussow Reservoir – Catch ("South West Lakes - Bussow Reservoir"), linked from swlakestrust.org.uk; booking scan 29 Sep 2026
		724 => 'https://www.gocatch.fish/profile/e6ef29d9-8f80-46f3-846a-90839371a43a', // Kernow Coarse Fishery – Catch ("Kernow Coarse Fishery"), linked from kernowfishery.co.uk; booking scan 29 Sep 2026
		746 => 'https://telfordanglingassociation.clubmate.co.uk/', // Telford Angling Association pools – Clubmate ("Telford Angling Association"), linked from telfordanglingassociation.org; booking scan 29 Sep 2026
		751 => 'https://www.gocatch.fish/profile/3959db03-0f0a-41a6-b053-d3f76bdb5e4d', // The Waters Edge Fishery – Catch ("The Waters Edge Fishery"), linked from watersedgefishery.co.uk; booking scan 29 Sep 2026
		830 => 'https://www.gocatch.fish/profile/7c57a7a1-0005-4e7b-a7bf-b0fe2e7e0d8c', // Avon Springs Fishing Lakes – Catch ("Avon Springs Fishing Lakes"), linked from fishingfly.co.uk; booking scan 29 Sep 2026
		851 => 'https://www.gocatch.fish/profile/f9b41763-bc91-4102-b177-b9e431e5ad66', // Otby Trout Lake – Catch ("Otby House Farm Trout Lake"), linked from otbyfarms.co.uk; booking scan 29 Sep 2026
		853 => 'https://norfolkandsuffolkflyfisherssociety.clubmate.co.uk/', // Norfolk & Suffolk Flyfishers — East Tuddenham Lakes – Clubmate ("Norfolk and Suffolk Flyfishers Society"), linked from norfolkandsuffolkflyfishers.org.uk; booking scan 29 Sep 2026
		854 => 'https://kilnseyparkflyfishery.clubmate.co.uk/MemberArea/Bookings', // Kilnsey Park Fly Fishing Lakes – Clubmate ("Kilnsey Park Fly Fishery"), linked from kilnseypark.co.uk; booking scan 29 Sep 2026
		855 => 'https://bristolwater.clubmate.co.uk/memberarea/bookings', // Chew Valley Lake Trout Fishery – Clubmate ("Bristol Water Fisheries"), linked from bristolwaterfisheries.com; booking scan 29 Sep 2026
		856 => 'https://bristolwater.clubmate.co.uk/memberarea/bookings', // Blagdon Lake Trout Fishery – Clubmate ("Bristol Water Fisheries"), linked from bristolwaterfisheries.com; booking scan 29 Sep 2026
		857 => 'https://www.gocatch.fish/profile/5798c69d-4229-4a7d-ac3b-0182ac6c8ff9', // Wimbleball Fly Fishery – Catch ("Wimbleball Fly Fishery"), linked from wimbleballflyfishery.co.uk; booking scan 29 Sep 2026
		905 => 'https://swimbooker.com/fishery/12141', // Purple Badger Fishing Lakes – Swimbooker ("Purple Badger Camping & Fishing Lakes"), linked from purplebadger.co.uk; booking scan 29 Sep 2026
		906 => 'https://clumberparkangling.clubmate.co.uk/memberarea/bookings', // Clumber Park Lake – Clubmate ("Clumber Park Angling"), linked from clumberparkangling.co.uk; booking scan 29 Sep 2026
		502 => 'https://swimbooker.com/fishery/10525', // Sapphire Lakes – Swimbooker (name, NG23 6JQ and 07393 047709 match; sapphirelakes.co.uk says swims are booked via Swimbooker); approved by Damon 30 Sep 2026, step BOOK-502
		574 => 'https://www.gocatch.fish/profile/3e2461a7-9fbb-4869-be83-449ab9533a7c', // Naseby Reservoir – Catch ("Naseby Reservoir", NN6 6DH), linked from the CRT Naseby page; approved by Damon 30 Sep 2026, step JOIN-BTN
		991 => 'https://www.gocatch.fish/profile/a55895cc-6556-44a5-b3cf-8d40d8fe500e', // Willow Lakes & Fields – Catch ("Willow Lakes and Fields", CV23 0PR), linked from willowlakesandfields.co.uk; step JOIN-BTN
		395 => 'https://swimbooker.com/fishery/13945', // Chigborough – Swimbooker ("Chigborough Fisheries", CM9 4RE); fishery the site's own Swimbooker widget loads; step JOIN-BTN
		585 => 'https://swimbooker.com/fishery/12725', // Langdale Lakes – Swimbooker (LN3 5BB), from the site's widget; step JOIN-BTN
		587 => 'https://swimbooker.com/fishery/13451', // Messingham Sands – Swimbooker (DN17 3PN), from the site's widget; step JOIN-BTN
		602 => 'https://swimbooker.com/fishery/10484', // Waveney Valley Lakes – Swimbooker (IP20 0EJ), from the site's widget; step JOIN-BTN
		731 => 'https://swimbooker.com/fishery/12493', // Combley Carp Fisheries – Swimbooker (PO30 2NY), from the site's widget; step JOIN-BTN
		993 => 'https://swimbooker.com/fishery/14374', // Jeagor Park Lakes – Swimbooker (IP28 8NB), from the site's widget; step JOIN-BTN
		341 => 'https://www.combebankfisheries.co.uk/bookings/', // Combe Bank Fisheries – own ticket booking page ("Combe Bank Lake"); REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		697 => 'https://www.padcac.co.uk/book-fishing/', // Plymouth & District CAC (Filham) – own Book Fishing page; REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		793 => 'https://www.stratfordangling.com/book-online', // Stratford AA – own Book Online page (Seven Meadows day tickets); REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		819 => 'http://avingtontrout.co.uk/booking-prices/', // Avington Trout Fishery – own Booking & Prices page; REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		825 => 'https://www.frenshamtroutfishery.com/tickets', // Frensham Trout Fishery – own Book Fishing page; REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		833 => 'https://www.chalksprings.com/book-online', // Chalk Springs – own Book Online page; REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		865 => 'https://www.bigwellflyfishery.co.uk/book-your-days-fishing/', // Bigwell Fly Fishery – own booking page; REREAD-B3 link, reopened 30 Sep 2026; step JOIN-BTN-ROLLOUT
		727 => 'https://www.gocatch.fish/profile/a695c580-2461-4a4d-ba02-ad42ad7631e1', // Gwinear Fishing Lakes – Catch ("Gwinear Fishery", TR8 5JX, 01637 210045, ticket booking); gwinear.com links only to the gocatch.fish homepage, so approved by Damon as an exception 1 Oct 2026, step DAMON-EXCEPTION
		716 => 'https://www.penvosefarm.co.uk/book-fishing/', // Penvose Farm Fishing Lakes – own Book Fishing page (adult £10, child £7 day tickets), linked from penvosefarm.co.uk; read 1 Oct 2026; Damon approved 2 Oct 2026; step PENVOSE-BOOK
		// Overnight 7 Oct 2026 — nations official booking pages confirmed on venue's own site (no invented deep links)
		1243 => 'https://www.bangourtroutfishery.com/', // Bangour Trout Fishery – own site with Book Now booking calendars; read 7 Oct 2026
		1250 => 'http://harperrig.com/day-permits', // Harperrig Reservoir – own Day Permits page (phone/card); read 7 Oct 2026
		1252 => 'https://www.newmillfishery.com/fishing', // Newmill Trout Fishery – own fishing/prices page; read 7 Oct 2026
		1232 => 'https://www.fishingpassport.co.uk/fishing/reservoirs/llwyn-on-reservoir', // Llwyn On – Fishing Passport reservoir booking; official passport page; read 7 Oct 2026
		1239 => 'https://www.fishingpassport.co.uk/fishing/reservoirs/talybont-reservoir', // Talybont Reservoir – Fishing Passport; read 7 Oct 2026
		1241 => 'https://www.fishingpassport.co.uk/fishing/reservoirs/usk-reservoir', // Usk Reservoir – Fishing Passport; read 7 Oct 2026
		1242 => 'https://www.llyncoronfishery.co.uk/product/day-permit/', // Llyn Coron – own WooCommerce day permit; read 7 Oct 2026
		1140 => 'https://swimbooker.com/fishery/11343', // Heath Pond, Petersfield – Swimbooker, linked from petersfield-tc.gov.uk/fishing/; deep-link audit 7 Oct 2026 Part 8
		// Overnight Part 9 (7 Oct 2026): Telford AA sibling venues — official club pages link Clubmate (same vetted URL as 746)
		1188 => 'https://telfordanglingassociation.clubmate.co.uk/', // Castle, Dandy & Wide Waters (Telford AA) – Clubmate; official site links clubmate; Part 9 audit
		1189 => 'https://telfordanglingassociation.clubmate.co.uk/', // Blue Pool & Randlay Pool (Telford AA)
		1190 => 'https://telfordanglingassociation.clubmate.co.uk/', // Tee Lake & Dothill Pool (Telford AA)
		1191 => 'https://telfordanglingassociation.clubmate.co.uk/', // Holmer Lake (Telford AA)
		1192 => 'https://telfordanglingassociation.clubmate.co.uk/', // Horsehay Pool (Telford AA)
		1193 => 'https://telfordanglingassociation.clubmate.co.uk/', // Little Apley Pool (Telford AA)
		1194 => 'https://telfordanglingassociation.clubmate.co.uk/', // Mad Brook Pools (Telford AA)
		1195 => 'https://telfordanglingassociation.clubmate.co.uk/', // Middle Pool (Telford AA)
		1196 => 'https://telfordanglingassociation.clubmate.co.uk/', // Priorslee Flash (Telford AA)
		1197 => 'https://telfordanglingassociation.clubmate.co.uk/', // Trench Pool (Telford AA)
		// 1.5.64 (7 Oct 2026, approved by Damon): stored booking_url, linked from each venue's official site
		950 => 'https://www.gocatch.fish/profile/1b09f55f-95f4-4ed4-813a-ecab7bde58fb', // Willow Park Fishery – Catch
		956 => 'https://pillatonhallfarm.digitickets.co.uk/event-tickets/59024?catID=57283&', // Pillaton Hall Farm – DigiTickets
		559 => 'https://woldfarmfishing.co.uk/book-fishing/', // Wold Farm – own booking site
		878 => 'https://bookwhen.com/watersideparksnorth', // Balderhead Reservoir – Bookwhen (Waterside Parks)
		952 => 'https://events.liveit.io/chiddingstone-castle/chiddingstone-castle-2026/', // Chiddingstone Castle – 2026 ticket page
	);
}

/** Checked booking URL for a venue row, or '' (unchecked, changed, invalid, or venue fully closed). */
function ukfd_booking_url( $r ) {
	$id  = (int) ( $r['post_id'] ?? 0 );
	$url = trim( (string) ( $r['booking_url'] ?? '' ) );
	$v   = ukfd_booking_vetted();
	if ( ! $id || '' === $url || ! isset( $v[ $id ] ) || $v[ $id ] !== $url || ! ukfd_url_ok( $url ) ) {
		return '';
	}
	if ( function_exists( 'ukfd_closure_info' ) ) {
		$ci = ukfd_closure_info( $r );
		if ( $ci && 'full' === $ci['scope'] ) {
			return '';
		}
	}
	return $url;
}

/** Small line under the button: who takes the booking. */
function ukfd_booking_note( $r, $url ) {
	$bd = preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$providers = array( 'swimbooker.com' => 'Swimbooker', 'gocatch.fish' => 'Catch', 'clubmate.co.uk' => 'Clubmate' );
	foreach ( $providers as $dom => $name ) {
		if ( $bd === $dom || substr( $bd, -strlen( '.' . $dom ) ) === '.' . $dom ) {
			return sprintf( 'Books through %s, the venue’s booking partner', $name );
		}
	}
	return 'Books on the venue’s own site';
}

/** The button (venue page). */
function ukfd_booking_button( $r, $cls = '' ) {
	$url = ukfd_booking_url( $r );
	if ( ! $url ) {
		return '';
	}
	$note = ukfd_booking_note( $r, $url );
	return '<span class="uf-bookw ' . esc_attr( $cls ) . '"><a class="uf-btn uf-btn-book" href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank">' . ukfd_icon( 'ticket' ) . 'Book online<span class="uf-sr"> (' . esc_html( $note ) . ', opens in a new tab)</span></a><span class="uf-booknote" aria-hidden="true">' . esc_html( $note ) . '</span></span>';
}

/**
 * "Join the club online" (approved by Damon, 29 Sep 2026, step JOIN-ONLINE).
 * Members-only venues whose club lets you join online: join_online_url is the club's own Clubmate sign-up page
 * (/register, the "Sign up" link on the Clubmate site the club links from its own site) or a Swimbooker venue page with
 * "Become a member". Not a booking link: never used by the Book online chip, the ticket filters or any "fish now" feature.
 * Hidden when the club says membership is closed / full, when the venue is fully closed, or when a Book online button shows.
 * Notes: /workspace/launch/join-online/apply.json
 */
function ukfd_join_url( $r, $field = 'join_online_url' ) {
	$url = trim( (string) ukfd_agg_url( $r[ $field ] ?? '' ) );
	if ( '' === $url || 'members_only' !== ( $r['booking_type'] ?? '' ) || ! ukfd_url_ok( $url ) ) {
		return '';
	}
	$h = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( 'swimbooker.com' !== preg_replace( '/^www\./', '', $h ) && '.clubmate.co.uk' !== substr( $h, -15 ) ) {
		return '';
	}
	if ( function_exists( 'ukfd_membership_status' ) && ukfd_membership_status( $r ) ) {
		return ''; // closed / full / syndicate / residents
	}
	if ( function_exists( 'ukfd_closure_info' ) ) {
		$ci = ukfd_closure_info( $r );
		if ( $ci && 'full' === $ci['scope'] ) {
			return '';
		}
	}
	return $url;
}

/**
 * "Get a permit online" (approved by Damon, 29 Sep 2026, step PERMIT-ONLINE): permit-only waters (e.g. City of London,
 * Hampstead Heath 546), permit_online_url = the permit page exactly as linked from the owner's official site. Same rules
 * and styling as Join online, own label; used only when there is no join_online_url.
 */
function ukfd_join_button( $r, $cls = '' ) {
	$url   = ukfd_join_url( $r );
	$label = 'Join the club online';
	if ( $url ) {
		$note = false !== strpos( $url, 'swimbooker.com' ) ? 'Membership through Swimbooker, the venue’s booking partner' : 'Sign up through Clubmate, the club’s membership system';
	} else {
		$url   = ukfd_join_url( $r, 'permit_online_url' );
		$label = 'Get a permit online';
		$note  = false !== strpos( $url, 'swimbooker.com' ) ? 'Permits through Swimbooker, linked from the official site' : 'Permits through Clubmate, linked from the official site';
	}
	if ( ! $url ) {
		return '';
	}
	static $n = 0;
	$id = 'uf-joinn-' . ( ++$n ); // the button can print twice (desktop row + phone slot), so each copy has its own id
	// Name: label + "(opens in a new tab)"; the visible helper line is the description (read once, not twice).
	return '<span class="uf-bookw uf-joinw ' . esc_attr( $cls ) . '"><a class="uf-btn uf-btn-join" href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank" aria-describedby="' . $id . '">' . ukfd_icon( 'user' ) . esc_html( $label ) . '<span class="uf-sr"> (opens in a new tab)</span></a><span class="uf-booknote" id="' . $id . '">' . esc_html( $note ) . '</span></span>';
}

/**
 * "Join the club" button, v1.5.8 (JOIN-BTN, 30 Sep 2026); rolled out to every venue in v1.5.9 (JOIN-BTN-ROLLOUT).
 * Replaces the older "Join the club online" header button wherever it shows (that one remains only for "Get a permit online"). Shown next to Book online /
 * Official website in the header button row for any venue with a join_online_url (the club's own join / membership page,
 * Clubmate or Swimbooker). Book online, when there is one, stays the first and main button. Hidden when the club says
 * membership is closed / full or the venue is fully closed. Not a booking link: never used by chips or ticket filters.
 */
function ukfd_joinclub_preview( $r ) {
	return true; // rolled out to every venue with a join_online_url (approved by Damon 30 Sep 2026, step JOIN-BTN-ROLLOUT)
}

function ukfd_joinclub_url( $r ) {
	$url = trim( (string) ukfd_agg_url( $r['join_online_url'] ?? '' ) );
	// 1.5.43 (JOIN-BTN-MEMBERSHIP): no join_online_url on file, so fall back to the club's official membership page for
	// members-only or club waters, so they get the same "Join the club" button. Permit / ticket / shop pages stay as the
	// "Club permits page" button in the Tickets box.
	if ( ( '' === $url || 'NULL' === $url ) && ( 'members_only' === ( $r['booking_type'] ?? '' ) || 'club_water' === ( $r['venue_type'] ?? '' ) ) ) {
		$mu = trim( (string) ukfd_agg_url( $r['membership_url'] ?? '' ) );
		if ( '' !== $mu && ! ukfd_url_is_permit( $mu ) && ! preg_match( '/ticket|product|shop|basket|cart/i', (string) wp_parse_url( $mu, PHP_URL_PATH ) ) ) {
			$url = $mu;
		}
	}
	if ( '' === $url || ! ukfd_url_ok( $url ) || ! preg_match( '#^https?://#i', $url ) ) {
		return '';
	}
	if ( function_exists( 'ukfd_membership_status' ) && ukfd_membership_status( $r ) ) {
		return ''; // closed / full / syndicate / residents
	}
	if ( function_exists( 'ukfd_closure_info' ) ) {
		$ci = ukfd_closure_info( $r );
		if ( $ci && 'full' === $ci['scope'] ) {
			return '';
		}
	}
	return $url;
}

/** Caption under the button: who handles the membership. */
function ukfd_joinclub_note( $url ) {
	if ( ukfd_url_is_permit( $url ) ) {
		return 'Permit page linked from the venue';
	}
	$h = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	if ( 'clubmate.co.uk' === $h || '.clubmate.co.uk' === substr( $h, -15 ) ) {
		return 'Joins through Clubmate';
	}
	if ( 'swimbooker.com' === $h || '.swimbooker.com' === substr( $h, -15 ) ) {
		return 'Membership through Swimbooker';
	}
	return 'Membership on the club’s site';
}

function ukfd_joinclub_button( $r, $cls = '' ) {
	if ( ! ukfd_joinclub_preview( $r ) ) {
		return '';
	}
	$url = ukfd_joinclub_url( $r );
	if ( ! $url ) {
		return '';
	}
	$note = ukfd_joinclub_note( $url );
	static $n = 0;
	$id = 'uf-clubn-' . ( ++$n );
	return '<span class="uf-bookw uf-clubw ' . esc_attr( $cls ) . '"><a class="uf-btn uf-btn-club" href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank" aria-describedby="' . $id . '">' . ukfd_icon( 'card' ) . esc_html( ukfd_join_action_label( $url ) ) . '<span class="uf-sr"> (opens in a new tab)</span></a><span class="uf-booknote" id="' . $id . '">' . esc_html( $note ) . '</span></span>';
}

/**
 * 1.5.45 (REVIEW-1544 SHOULD-2): "Day tickets" header button + mobile bar action for club venues that sell day tickets
 * through the club's own ticket page. Uses only URLs already on file (booking_url / membership_url) whose path is a
 * ticket page; never builds one. Not shown when a checked "Book online" button exists or the venue is fully closed.
 */
function ukfd_dayticket_url( $r ) {
	if ( ! in_array( $r['booking_type'] ?? '', array( 'prebook', 'walk_up' ), true ) ) {
		return '';
	}
	$club = (string) ( $r['club_or_owner'] ?? '' );
	if ( 'club_water' !== ( $r['venue_type'] ?? '' ) && ! preg_match( '/\b(?:club|society|association|anglers|AA|AC|AS)\b/i', $club ) ) {
		return '';
	}
	if ( ukfd_booking_url( $r ) ) {
		return '';
	}
	$cands = array();
	foreach ( array( 'booking_url', 'membership_url' ) as $k ) {
		$u = trim( (string) ukfd_agg_url( $r[ $k ] ?? '' ) );
		if ( '' !== $u && 'NULL' !== $u && preg_match( '#^https?://#i', $u ) && ukfd_url_ok( $u ) ) {
			$cands[ $k ] = array( $u, (string) wp_parse_url( $u, PHP_URL_PATH ) );
		}
	}
	$url = '';
	foreach ( $cands as $c ) { // a day-ticket page first
		if ( preg_match( '/day-?tickets?/i', $c[1] ) ) {
			$url = $c[0];
			break;
		}
	}
	if ( '' === $url ) { // then the club's tickets page (where to buy: outlets and online), then any ticket page
		foreach ( array( 'membership_url', 'booking_url' ) as $k ) {
			if ( isset( $cands[ $k ] ) && preg_match( '/tickets?/i', $cands[ $k ][1] ) ) {
				$url = $cands[ $k ][0];
				break;
			}
		}
	}
	if ( '' === $url ) {
		return '';
	}
	if ( function_exists( 'ukfd_closure_info' ) ) {
		$ci = ukfd_closure_info( $r );
		if ( $ci && 'full' === $ci['scope'] ) {
			return '';
		}
	}
	return $url;
}

function ukfd_dayticket_button( $r, $cls = '' ) {
	$url = ukfd_dayticket_url( $r );
	if ( ! $url ) {
		return '';
	}
	static $n = 0;
	$id = 'uf-dayn-' . ( ++$n );
	return '<span class="uf-bookw uf-dayw ' . esc_attr( $cls ) . '"><a class="uf-btn uf-btn-day" href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank" aria-describedby="' . $id . '">' . ukfd_icon( 'ticket' ) . 'Day tickets<span class="uf-sr"> (opens in a new tab)</span></a><span class="uf-booknote" id="' . $id . '">On the club’s site</span></span>';
}
