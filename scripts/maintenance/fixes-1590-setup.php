<?php
/**
 * 1.5.90 data step (REVIEW-1589). Idempotent: safe to run more than once, locally (wp eval-file) or on live (deploy runner).
 * Never publishes anything and never touches venue data.
 *  1. Disclaimer: UK-wide licensing line (EA, NRW, SEPA, DAERA, local byelaws) + contact placeholder -> Contact page link.
 *  2. Privacy Policy (/privacy-policy/) and About (/about/): draft text with [PLACEHOLDERS]. Only written while the page
 *     is NOT published (a published page is never overwritten); status forced to draft.
 *  3. Main menu: groups the six magazine sections under a "Magazine" drop-down (Custom Link "#"), still editable in
 *     Appearance > Menus. Skipped if a "Magazine" item already exists.
 *  The Straid Fishery duplicate paragraph is fixed in the theme (inc/venue.php), so no venue data changes here.
 */
defined( 'ABSPATH' ) || exit;
$log = array();

/* 1. Disclaimer */
$d = get_page_by_path( 'disclaimer' );
if ( $d ) {
	$c   = $d->post_content;
	$new = str_replace(
		'<li>Follow Environment Agency guidelines and local bylaws</li>',
		'<li>Hold the right rod licence or permit for where you fish. In England you need a rod licence from the Environment Agency, and in Wales from Natural Resources Wales. In Northern Ireland you need a licence from DAERA (or the Loughs Agency in its area). In Scotland there is no rod licence for coarse fishing, but you still need the owner\'s permission or a permit. Scotland\'s environment regulator is SEPA.</li><li>Follow local byelaws and the venue\'s own rules</li>',
		$c
	);
	$cu  = get_page_by_path( 'contact' );
	$new = str_replace(
		'<p><mark class="uf-ph">[Contact details to be added once the business/legal details are decided]</mark></p>',
		'<p>Please use our <a href="' . esc_url( $cu ? wp_make_link_relative( get_permalink( $cu ) ) : '/contact/' ) . '">contact form</a>. If you are reporting a mistake on a venue page, include a link to the venue\'s official page if you can.</p>',
		$new
	);
	if ( $new !== $c ) {
		wp_update_post( array( 'ID' => $d->ID, 'post_content' => $new ) );
		$log[] = 'disclaimer updated';
	} else {
		$log[] = 'disclaimer unchanged';
	}
}

/* 2. Draft pages */
$ph = function ( $t ) { return '<mark class="uf-ph">[' . $t . ']</mark>'; };
$box = '<!-- wp:paragraph --><p><mark class="uf-ph">DRAFT for Damon and Dan to review. Not published. Fill in every [PLACEHOLDER], check every statement is still true, then delete this line before publishing.</mark></p><!-- /wp:paragraph -->';
$P = function ( $h ) { return '<!-- wp:paragraph --><p>' . $h . '</p><!-- /wp:paragraph -->'; };
$H = function ( $h, $id = '' ) { return '<!-- wp:heading --><h2' . ( $id ? ' id="' . $id . '"' : '' ) . '>' . $h . '</h2><!-- /wp:heading -->'; };
$L = function ( $items ) { return '<!-- wp:list --><ul><li>' . implode( '</li><li>', $items ) . '</li></ul><!-- /wp:list -->'; };

$about = $box .
	$P( 'Everything Carp is an independent directory of carp fishing venues across England, Wales, Scotland and Northern Ireland: commercial fisheries, day-ticket lakes, club waters and venues with lodges, cabins and other accommodation.' ) .
	$H( 'Official facts only' ) .
	$L( array(
		'We take venue details only from official sources: the venue\'s own website, the website of the club that runs it, or the official body that manages the water.',
		'We don\'t copy details from other directories, forums or social media.',
		'Each venue page shows where the details came from and when we last checked them.',
		'If the official source doesn\'t say something, such as a price or night fishing rules, we leave it out rather than guess.',
		'Prices, rules and opening times can change, so always check with the venue before you go.',
	) ) .
	$H( 'Corrections and venue owners' ) .
	$P( 'If you run a venue or club, or spot a mistake, use "Report a change" on the venue\'s page or our <a href="/contact/">contact form</a>. Please include a link to the official page that shows the right details. We check it against the official source before we change anything. Venue owners can also ask us to remove a listing.' ) .
	$H( 'Who runs Everything Carp' ) .
	$P( 'Everything Carp is run as a partnership by ' . $ph( 'OWNER NAMES' ) . ', based in ' . $ph( 'TOWN / AREA' ) . '. It is independent and not connected to any venue, club, angling body or tackle company.' ) .
	$P( 'Contact: please use our <a href="/contact/">contact form</a>. Postal address: ' . $ph( 'CONTACT ADDRESS' ) . '.' );

$priv = $box .
	$P( 'Last updated: ' . $ph( 'DATE PUBLISHED' ) ) .
	$P( 'This policy explains what personal data Everything Carp collects, why, how long we keep it and your rights. It follows the UK GDPR, the Data Protection Act 2018 and the Privacy and Electronic Communications Regulations (PECR).' ) .
	$H( 'Who we are' ) .
	$P( 'Everything Carp (everythingcarp.co.uk) is run as a partnership by ' . $ph( 'OWNER NAMES' ) . '. Together we are the data controller.' ) .
	$P( 'Address: ' . $ph( 'CONTACT ADDRESS' ) . '<br>Email: ' . $ph( 'CONTACT EMAIL' ) . '<br>ICO registration number: ' . $ph( 'ICO REFERENCE' ) ) .
	$H( 'Summary' ) .
	$L( array(
		'You can use the site without an account and without telling us your name or email.',
		'We don\'t show adverts, we don\'t use advertising or social media tracking, and we never sell your data.',
		'Detailed analytics only run if you press Accept on the banner. You can change your mind with "Cookie settings" at the bottom of any page.',
	) ) .
	$H( 'Hosting and server logs' ) .
	$P( 'The site is hosted by IONOS (' . $ph( 'IONOS CONTRACTING ENTITY AND DATA CENTRE LOCATION – check the IONOS contract' ) . '). Their servers log your IP address, the date and time, the page requested, your browser details and the page you came from. We use these logs to run the site and keep it secure (legitimate interests). They are kept for ' . $ph( 'IONOS LOG PERIOD' ) . '.' ) .
	$H( 'Contact form' ) .
	$P( 'When you use the contact form we collect your name, email address, optional phone number, subject and message. The message is emailed to us and saved in the site\'s admin area so we can reply. To stop spam we keep a scrambled code made from your IP address (not the address itself) for up to a day. Lawful basis: legitimate interests (answering you). We keep messages for ' . $ph( 'RETENTION PERIOD, e.g. 2 years after the matter is closed' ) . '.' ) .
	$H( 'Newsletter (not active yet)' ) .
	$P( 'We plan to offer an email newsletter. It is switched off at the moment. When it starts, you will only be added if you tick the box and then click the link in a confirmation email (double opt-in). We will store your email address, the date you signed up and confirmed, and use it only for the newsletter. You can unsubscribe at any time from any newsletter email. Lawful basis: consent. Unconfirmed sign-ups are removed after 14 days.' ) .
	$H( 'Venue claims (not active yet)' ) .
	$P( 'Venue owners will be able to claim their listing. This is switched off at the moment. When it starts, a claim will collect your name, email address, your role at the venue and any evidence you give, so we can check it against the venue\'s official website. Every claim is checked by hand by the people who run the site. Lawful basis: legitimate interests (keeping listings accurate). We keep claim records for ' . $ph( 'RETENTION PERIOD' ) . '.' ) .
	$H( 'Accounts, reviews and "Report a change"' ) .
	$P( 'If you create an account we store your name, email address and password (scrambled), and any venues you suggest. You can delete your account on your Account page. If you post a review we store your name (shown), email address (not shown), review, rating and IP address to stop abuse. "Report a change" saves your description and, only if you give it, your email address.' ) .
	$H( 'Analytics', 'analytics' ) .
	$P( 'Daily visitor totals: our own counter on our server adds up page views per day. It sets no cookies and stores no IP addresses or record of individual visits.' ) .
	$P( 'Detailed analytics (Independent Analytics): only if you press Accept. It runs on our own server and records the pages you view, where you came from, your device and browser type and your rough town and country, worked out on our server. Your IP address is not stored. Lawful basis: consent. Kept for ' . $ph( 'RETENTION PERIOD, e.g. 14 months' ) . '. If your browser sends Do Not Track or Global Privacy Control, we treat that as "no".' ) .
	$H( 'Cookies' ) .
	$P( 'We set one cookie to remember whether you accepted or declined analytics, and sign-in cookies only if you sign in. "My saved venues" is stored in your own browser and is not sent to us. We use no advertising cookies.' ) .
	$H( 'Other services' ) .
	$L( array(
		'Maps: map pictures load from OpenStreetMap\'s tile servers, which see your IP address.',
		'Place searches: our server may look up a town name at postcodes.io. Only the place name is sent.',
		'Weather on venue pages comes from Open-Meteo to our server and is cached there, so your browser does not contact them.',
		$ph( 'CLOUDFLARE – add only if Cloudflare is switched on' ),
	) ) .
	$H( 'Your rights' ) .
	$P( 'You can ask for a copy of your data, or ask us to correct or delete it, restrict or object to its use, or (where we rely on consent) withdraw consent at any time. Contact us using the details above. If you are unhappy with how we handle your data, you can complain to the Information Commissioner\'s Office (ico.org.uk).' );

foreach ( array( 'about' => array( 'About', $about ), 'privacy-policy' => array( 'Privacy Policy', $priv ) ) as $slug => $x ) {
	$p = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $p && 'publish' === $p->post_status ) {
		$log[] = "$slug is published: left alone";
		continue;
	}
	$arr = array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $x[0], 'post_name' => $slug, 'post_content' => $x[1] );
	if ( $p ) {
		$arr['ID'] = $p->ID;
		if ( $p->post_content === $x[1] && 'draft' === $p->post_status ) {
			$log[] = "$slug draft unchanged";
			continue;
		}
	}
	$id = wp_insert_post( $arr, true );
	if ( ! is_wp_error( $id ) ) {
		// wp_insert_post leaves post_name empty on drafts; set it so /about/ and /privacy-policy/ resolve once published.
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_name' => $slug ), array( 'ID' => $id ) );
		clean_post_cache( $id );
	}
	$log[] = is_wp_error( $id ) ? "$slug error: " . $id->get_error_message() : "$slug draft saved (ID $id)";
}

/* 3. Menu */
$locs = get_nav_menu_locations();
if ( ! empty( $locs['primary'] ) ) {
	$mid   = (int) $locs['primary'];
	$items = (array) wp_get_nav_menu_items( $mid );
	$have  = false;
	foreach ( $items as $it ) {
		if ( 'Magazine' === $it->title && empty( $it->menu_item_parent ) ) {
			$have = true;
		}
	}
	if ( $have ) {
		$log[] = 'menu: Magazine already there';
	} else {
		$slugs = array( 'latest-news', 'catch-reports', 'rigs-methods', 'product-bait-reviews', 'specimen-hunters', 'carp-fishing-for-beginners' );
		$pos   = 2;
		foreach ( $items as $it ) {
			if ( 'page' === $it->object && 'Find A Venue' !== $it->title && in_array( get_post_field( 'post_name', (int) $it->object_id ), array( 'venues' ), true ) ) {
				$pos = (int) $it->menu_order + 1;
			}
		}
		$mag = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => 'Magazine', 'menu-item-url' => '#', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish', 'menu-item-position' => $pos ) );
		$n   = 0;
		foreach ( $items as $it ) {
			$slug = 'page' === $it->object ? get_post_field( 'post_name', (int) $it->object_id ) : basename( untrailingslashit( (string) wp_parse_url( $it->url, PHP_URL_PATH ) ) );
			if ( in_array( $slug, $slugs, true ) ) {
				update_post_meta( $it->ID, '_menu_item_menu_item_parent', (string) $mag );
				$n++;
			}
		}
		$log[] = "menu: Magazine added (item $mag), $n sections moved under it";
	}
} else {
	$log[] = 'menu: no primary menu assigned (coded default already groups Magazine)';
}
echo implode( "\n", $log ) . "\n";
