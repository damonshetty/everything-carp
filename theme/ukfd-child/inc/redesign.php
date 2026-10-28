<?php
/**
 * 1.5.88 DAN-REDESIGN (Dan's brief, approved by Damon for a local mockup, 14 Oct 2026).
 * - New homepage: full-width real photo hero + section boxes (ukfd/home-landing block).
 * - The old venue-finder homepage lives on the /venues/ page (same ukfd/home-* blocks).
 * - Main menu = WP menu location 'primary' (Appearance > Menus) with a coded default.
 * - Section pages (Latest news, Catch reports, ...) list posts from a matching category; "Coming soon" and noindex while empty.
 * - Contact form [ec_contact_form]: honeypot, signed time token, rate limit, consent line; wp_mail + stored in wp-admin.
 * Pages/categories/menu are created by scripts/maintenance/dan-redesign-setup.php (idempotent).
 */
defined( 'ABSPATH' ) || exit;

/** Pet friendly tile shows from this many venues with dogs = yes (from their official info). */
const UKFD_PETS_MIN = 25;

/** The venue finder page (the old homepage). */
function ukfd_is_venues_page() {
	return is_page( 'venues' );
}
function ukfd_venues_url() {
	$p = get_page_by_path( 'venues' );
	return ( $p && 'publish' === $p->post_status ) ? get_permalink( $p ) : ukfd_places_url();
}

/**
 * Site sections (homepage boxes + main menu). key => label, page slug, post category slug (null = not a post section),
 * short blurb for the homepage box, icon.
 */
function ukfd_sections() {
	return array(
		'venues'    => array( 'Find A Venue', 'venues', null, 'Search UK carp venues by place, ticket type, night fishing and more.', 'carp' ),
		'news'      => array( 'Latest News', 'latest-news', 'news', 'The latest from the carp fishing world.', 'clock' ),
		'catch'     => array( 'Catch Reports', 'catch-reports', 'catch-reports', 'Sessions from the bank: the venue, the swim and what worked.', 'carp' ),
		'reviews'   => array( 'Product & Bait Reviews', 'product-bait-reviews', 'product-bait-reviews', 'Honest reviews of tackle, kit and bait.', 'bait' ),
		'specimen'  => array( 'Specimen Lakes', // 1.5.94: was 'Specimen Hunters' (Dan renamed the page)
			 'specimen-hunters', 'specimen-hunters', 'Big-fish angling: waters, tactics and the stories behind the captures.', 'trophy' ),
		'beginners' => array( 'Carp Fishing For Beginners', 'carp-fishing-for-beginners', 'carp-fishing-for-beginners', 'Everything you need to know to catch your first carp.', 'eye' ),
		'rigs'      => array( 'Rigs & Methods', 'rigs-methods', 'rigs-methods', 'Rigs, end tackle and approaches that put fish on the bank.', 'rods' ), // 1.5.94 (Damon): last box, far right
	);
}
function ukfd_section_url( $key ) {
	$s = ukfd_sections()[ $key ] ?? null;
	if ( ! $s ) {
		return home_url( '/' );
	}
	if ( 'venues' === $key ) {
		return ukfd_venues_url();
	}
	$p = get_page_by_path( $s[1] );
	return $p ? get_permalink( $p ) : home_url( '/' . $s[1] . '/' );
}
/** Published posts in a section's category (0 when the category does not exist). */
function ukfd_section_count( $key ) {
	$s = ukfd_sections()[ $key ] ?? null;
	if ( ! $s || ! $s[2] ) {
		return null;
	}
	$t = get_term_by( 'slug', $s[2], 'category' );
	return $t ? (int) $t->count : 0;
}
/**
 * 1.6.18 TOPIC-PAGES: words Dan has written on the section page itself (shortcodes and tags removed). A page with its
 * own article (Rigs & Methods has a hair-rig guide) is real content: no "Coming soon" and indexable even with no posts.
 */
function ukfd_section_own_words( $key ) {
	static $memo = array();
	if ( isset( $memo[ $key ] ) ) {
		return $memo[ $key ];
	}
	$s = ukfd_sections()[ $key ] ?? null;
	$p = $s ? get_page_by_path( $s[1] ) : null;
	$t = ( $p && 'publish' === $p->post_status ) ? wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( (string) $p->post_content ) ) ) : '';
	return $memo[ $key ] = str_word_count( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) );
}
function ukfd_section_has_content( $key ) {
	return ukfd_section_own_words( $key ) >= (int) apply_filters( 'ukfd_section_min_words', 250 );
}
/** Section key for the current page, or ''. */
function ukfd_current_section() {
	if ( ! is_page() ) {
		return '';
	}
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	foreach ( ukfd_sections() as $k => $s ) {
		if ( $s[1] === $slug ) {
			return $k;
		}
	}
	return '';
}

/* ---------------- Main menu (Appearance > Menus) ---------------- */
add_action( 'after_setup_theme', function () {
	register_nav_menus( array( 'primary' => 'Main menu (black tabs under the logo)' ) );
}, 20 );

/**
 * array( array( label, url, children ), ... ) from the 'primary' menu location, or the coded default.
 * 1.5.90 (REVIEW-1589 NICE-15): one level of drop-downs. In Appearance > Menus, drag items under a parent
 * (e.g. "Magazine") to group them; the parent link may be a Custom Link with URL "#".
 */
function ukfd_main_menu_items() {
	$out  = array();
	$locs = get_nav_menu_locations();
	if ( ! empty( $locs['primary'] ) ) {
		$all = (array) wp_get_nav_menu_items( $locs['primary'] );
		$kid = array();
		foreach ( $all as $it ) {
			if ( ! empty( $it->menu_item_parent ) ) {
				$kid[ (int) $it->menu_item_parent ][] = array( $it->title, $it->url, array() );
			}
		}
		foreach ( $all as $it ) {
			if ( empty( $it->menu_item_parent ) ) {
				$out[] = array( $it->title, $it->url, $kid[ (int) $it->ID ] ?? array() );
			}
		}
	}
	if ( $out ) {
		return $out;
	}
	// 1.6.7 (Dan): no 'Magazine' drop-down in the coded default either; sections sit on the top nav.
	foreach ( ukfd_sections() as $k => $s ) {
		$out[] = array( $s[0], ukfd_section_url( $k ), array() );
	}
	$c     = get_page_by_path( 'contact' );
	$out[] = array( 'Contact us', $c ? get_permalink( $c ) : home_url( '/contact/' ), array() );
	return $out;
}

/* ---------------- New homepage ---------------- */
add_action( 'init', function () {
	register_block_type( 'ukfd/home-landing', array(
		'title'           => 'Everything Carp homepage', // 1.5.91: words are edited in Settings > Homepage
		'render_callback' => 'ukfd_render_home_landing',
		'supports'        => array( 'html' => false ),
	) );
} );
function ukfd_render_home_landing() {
	$im    = UKFD_URI . '/assets/img/';
	$boxes = '';
	foreach ( ukfd_sections() as $k => $s ) {
		if ( ukfd_home_box_hidden( $k ) ) { // 1.5.93 Settings > Homepage "Show this box"
			continue;
		}
		$n    = ukfd_section_count( $k );
		$tag  = ( null !== $n && 0 === $n && ! ukfd_section_has_content( $k ) && ! ( 'specimen' === $k && function_exists( 'ukfd_specimen_has_list' ) && ukfd_specimen_has_list() ) ) ? '<span class="ec-soon">Coming soon</span>' : ''; // 1.6.10: Specimen Lakes has its 30lb+ list
		$boxes .= sprintf(
			'<a class="ec-box ec-box-%1$s" href="%2$s"><span class="ec-bi" aria-hidden="true">%3$s</span><span class="ec-bt">%4$s</span><span class="ec-bd">%5$s</span>%6$s%7$s</a>',
			esc_attr( $k ), esc_url( ukfd_section_url( $k ) ), ukfd_icon( $s[4] ), esc_html( ukfd_home_opt( 'bt_' . $k, $s[0] ) ), esc_html( ukfd_home_opt( 'bd_' . $k, $s[3] ) ), // 1.5.91 Settings > Homepage
			 $tag, $tag ? '' : '<span class="ec-go" aria-hidden="true">›</span>' // 1.5.90 (REVIEW-1589 NICE-14): no arrow on Coming soon
		);
	}
	if ( function_exists( 'ukfd_quiz_url' ) ) { // 1.6.38 QUIZ: last tile
		$boxes .= '<a class="ec-box ec-box-quiz" href="' . esc_url( ukfd_quiz_url() ) . '"><span class="ec-bi" aria-hidden="true">' . ukfd_icon( 'trophy' ) . '</span><span class="ec-bt">Test your carp knowledge</span><span class="ec-bd">Easy, medium or hard quiz</span><span class="ec-go" aria-hidden="true">›</span></a>';
	}
	if ( function_exists( 'ukfd_games_url' ) ) { // 1.6.49 GAMES: homepage tile (Damon 27 Oct 2026: homepage only, not the main menu)
		$boxes .= '<a class="ec-box ec-box-games" href="' . esc_url( ukfd_games_url() ) . '"><span class="ec-bi" aria-hidden="true">' . ukfd_icon( 'carp' ) . '</span><span class="ec-bt">Play carp games</span><span class="ec-bd">Daily Weigh-In and Guess the Species. Free, no sign-up.</span><span class="ec-go" aria-hidden="true">›</span></a>';
	}
	if ( function_exists( 'ukfd_learn_url' ) ) { // 1.6.50 LEARN: homepage tile (Damon: homepage card, not the main menu)
		$boxes .= '<a class="ec-box ec-box-learn" href="' . esc_url( ukfd_learn_url() ) . '"><span class="ec-bi" aria-hidden="true">' . ukfd_icon( 'eye' ) . '</span><span class="ec-bt">Learn carp fishing</span><span class="ec-bd">Free interactive lessons: beginner, moderate and advanced.</span><span class="ec-go" aria-hidden="true">›</span></a>';
	}
	if ( function_exists( 'ukfd_trip_url' ) && UKFD_TRIP_TRIAL ) { // TRIAL trip planner: homepage tile only on the test copy (not the main menu)
		$boxes .= '<a class="ec-box ec-box-trip" href="' . esc_url( ukfd_trip_url() ) . '"><span class="ec-bi" aria-hidden="true">' . ukfd_icon( 'clock' ) . '</span><span class="ec-bt">Plan a fishing trip</span><span class="ec-bd">1 to 5 days: venues, prices, tackle shops and stays. Trial.</span><span class="ec-go" aria-hidden="true">›</span></a>';
	}
	ob_start();
	?>
<section class="ec-hero" aria-labelledby="ec-h1">
	<picture>
		<source media="(max-width: 760px)" srcset="<?php echo esc_url( $im . 'home-hero-m-480.webp?v=' . UKFD_VER ); ?> 480w, <?php echo esc_url( $im . 'home-hero-m-800.webp?v=' . UKFD_VER ); ?> 800w" sizes="100vw" width="800" height="1000">
		<img class="ec-hero-bg" src="<?php echo esc_url( $im . 'home-hero-1280.webp?v=' . UKFD_VER ); ?>" srcset="<?php echo esc_url( $im . 'home-hero-960.webp?v=' . UKFD_VER ); ?> 960w, <?php echo esc_url( $im . 'home-hero-1280.webp?v=' . UKFD_VER ); ?> 1280w, <?php echo esc_url( $im . 'home-hero-1920.webp?v=' . UKFD_VER ); ?> 1920w" sizes="100vw" width="1920" height="1275" alt="<?php echo esc_attr( ukfd_hero_alt() ); // 1.6.7 DAN-ALT, 1.6.20 fallback ?>" fetchpriority="high" decoding="async">
	</picture>
	<div class="ec-hero-in">
		<?php /* 1.6.18 SEO-H1 (Damon 21 Oct 2026): the brand line stays as big as before but sits outside the H1, so the H1 is
		   the search phrase ("Carp fishing lakes & venues in the UK"), not "Everything Carp Covering all aspects…". */ ?>
		<p class="ec-h1a ec-brand"><?php echo esc_html( ukfd_home_text( 'h1a' ) ); ?></p>
		<h1 id="ec-h1"><span class="ec-h1b"><?php echo esc_html( ukfd_home_text( 'h1b' ) ); ?></span></h1>
		<?php $tot = ukfd_home_data()['total']; // 1.5.90 (REVIEW-1589 MUST-3/4): lead with the venue finder and lodges ?>
		<p class="ec-lead"><?php echo esc_html( ukfd_home_text( 'lead' ) ); ?></p>
		<div class="ec-ctas">
			<a class="ec-cta" href="<?php echo esc_url( ukfd_venues_url() ); ?>"><?php echo ukfd_icon( 'search' ); ?><?php echo esc_html( ukfd_home_text( 'cta1' ) ); ?><span class="ec-cn"><?php echo esc_html( number_format_i18n( $tot ) ); ?></span></a>
			<?php /* 1.6.7 (Dan): Lodges & cabins hero button removed; Find a venue runs the full width of the text. Lodges stay in the tiles below. */ ?>
		</div>
		<p class="uf-l35home"><a class="uf-btn-gold" href="<?php echo esc_url( ukfd_places_url() ); ?>"><?php echo ukfd_icon( 'search' ); // phpcs:ignore ?>Search all venues with filters</a></p><?php // 1.6.35 LINKS (Damon): the full /places/ list with every filter ?>
	</div>
</section>
<?php echo ukfd_render_stay_tiles(); // phpcs:ignore -- 1.5.90 Where to stay row ?>
<section class="uf ec-sections" aria-labelledby="ec-sec-h">
	<div class="uf-wrap">
		<h2 id="ec-sec-h" class="uf-sr">Explore Everything Carp</h2>
		<div class="ec-boxes"><?php echo $boxes; // phpcs:ignore ?></div>
	</div>
</section>
<?php echo function_exists( 'ukfd_render_specimen_block' ) ? ukfd_render_specimen_block() : ''; // phpcs:ignore -- 1.6.10 SPECIMEN-30 (escaped inside) ?>
	<?php
	return ob_get_clean();
}

/* ---------------- Section pages: [ec_section_posts category="catch-reports"] ---------------- */
add_shortcode( 'ec_section_posts', function ( $atts ) {
	$a = shortcode_atts( array( 'category' => '', 'number' => 12 ), $atts );
	$t = $a['category'] ? get_term_by( 'slug', sanitize_title( $a['category'] ), 'category' ) : null;
	$q = $t ? new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'cat'                 => (int) $t->term_id,
		'posts_per_page'      => max( 1, min( 48, (int) $a['number'] ) ),
		'paged'               => max( 1, (int) get_query_var( 'paged' ) ),
		'ignore_sticky_posts' => true,
	) ) : null;
	if ( ! $q || ! $q->have_posts() ) {
		if ( ukfd_current_section() && ukfd_section_has_content( ukfd_current_section() ) ) {
			return ''; // 1.6.18 TOPIC-PAGES: the page has its own article, so no "Coming soon" box under it
		}
		return '<div class="ec-empty"><span class="ec-soon">Coming soon</span><p>Nothing posted here yet. The first articles will appear on this page as soon as they are published.</p></div>';
	}
	$h = '';
	while ( $q->have_posts() ) {
		$q->the_post();
		$img = has_post_thumbnail() ? get_the_post_thumbnail( null, 'medium_large', array( 'loading' => 'lazy', 'class' => 'ec-pimg' ) ) : '';
		$h  .= sprintf(
			'<article class="ec-post">%s<div class="ec-pb"><h2><a href="%s">%s</a></h2><p class="ec-pd"><time datetime="%s">%s</time></p><p>%s</p></div></article>',
			$img, esc_url( get_permalink() ), esc_html( get_the_title() ), esc_attr( get_the_date( 'c' ) ), esc_html( get_the_date() ), esc_html( wp_trim_words( get_the_excerpt(), 30 ) )
		);
	}
	$pages = paginate_links( array( 'total' => $q->max_num_pages, 'current' => max( 1, (int) get_query_var( 'paged' ) ), 'type' => 'plain' ) );
	wp_reset_postdata();
	return '<div class="ec-posts">' . $h . '</div>' . ( $pages ? '<nav class="ec-pages" aria-label="More posts">' . $pages . '</nav>' : '' );
} );

/** Empty sections and empty categories stay out of Google until they have content (site-wide noindex is separate). */
add_filter( 'wp_robots', function ( $r ) {
	$k = ukfd_current_section();
	$empty = ( $k && 0 === ukfd_section_count( $k ) && ! ukfd_section_has_content( $k ) && ! ( 'specimen' === $k && function_exists( 'ukfd_specimen_has_list' ) && ukfd_specimen_has_list() ) ) || ( is_category() && 0 === (int) get_queried_object()->count ); // 1.6.10: Specimen Lakes page has its list
	if ( $empty ) {
		$r['noindex'] = true;
		unset( $r['max-image-preview'] );
	}
	return $r;
}, 20 );

/* ---------------- Contact form ---------------- */
const UKFD_CONTACT_RATE_HOUR = 3;
const UKFD_CONTACT_RATE_DAY  = 8;

add_action( 'init', function () {
	register_post_type( 'ukfd_contact', array(
		'labels'              => array( 'name' => 'Contact messages', 'singular_name' => 'Contact message', 'menu_name' => 'Contact messages', 'all_items' => 'All messages', 'edit_item' => 'Contact message', 'not_found' => 'No messages yet.' ),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_admin_bar'   => false,
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'menu_position'       => 27,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => array( 'title' ),
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
	) );
} );
/* Show the message fields on the edit screen (read only). */
add_action( 'add_meta_boxes_ukfd_contact', function () {
	add_meta_box( 'ukfd_contact_msg', 'Message', function ( $post ) {
		$m = get_post_meta( $post->ID, '_ukfd_contact', true );
		$m = is_array( $m ) ? $m : array();
		echo '<table class="form-table"><tbody>';
		foreach ( array( 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'subject' => 'Subject', 'comments' => 'Comments', 'mail' => 'Email notification' ) as $k => $l ) {
			printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $l ), nl2br( esc_html( (string) ( $m[ $k ] ?? '' ) ) ) );
		}
		echo '</tbody></table>';
	}, 'ukfd_contact', 'normal', 'high' );
} );
add_filter( 'manage_ukfd_contact_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Subject', 'from' => 'From', 'date' => 'Received' );
} );
add_action( 'manage_ukfd_contact_posts_custom_column', function ( $col, $id ) {
	if ( 'from' === $col ) {
		$m = get_post_meta( $id, '_ukfd_contact', true );
		echo esc_html( ( $m['name'] ?? '' ) . ' <' . ( $m['email'] ?? '' ) . '>' );
	}
}, 10, 2 );

/** Email-setup branch: strip anything that could start a new mail header (CR, LF, NUL, angle brackets, quotes, commas). */
function ukfd_hdr_clean( $s, $max = 100 ) {
	$s = preg_replace( '/[\r\n\0<>",;]+/', ' ', (string) $s );
	return mb_substr( trim( preg_replace( '/\s+/', ' ', $s ) ), 0, $max );
}
/** Admin notification. Reply-To only when the address is a clean, valid email, so "Reply" in your inbox goes to the visitor. */
function ukfd_contact_notify_admin( $to, $v ) {
	$email = sanitize_email( $v['email'] );
	$name  = ukfd_hdr_clean( $v['name'] );
	$subj  = ukfd_hdr_clean( $v['subject'], 120 );
	$hdrs  = array();
	if ( is_email( $email ) && $email === $v['email'] ) {
		$hdrs[] = 'Reply-To: ' . ( '' !== $name ? '"' . $name . '" ' : '' ) . '<' . $email . '>';
	}
	$body = "New message from the Everything Carp contact form.\n\n"
		. "Name: {$v['name']}\nEmail: {$v['email']}\nPhone: " . ( '' !== $v['phone'] ? $v['phone'] : '(not given)' ) . "\nSubject: {$v['subject']}\n\n"
		. "Message:\n{$v['comments']}\n\n"
		. "Press Reply to answer them directly. All messages are also saved in the dashboard under Contact messages:\n"
		. admin_url( 'edit.php?post_type=ukfd_contact' ) . "\n";
	return wp_mail( $to, '[Everything Carp] Contact: ' . $subj, $body, $hdrs );
}
/**
 * Short auto-reply to the visitor. Only when real sending is set up (or on the local box, where mail is captured),
 * and it never repeats what they typed, so the form can't be used to send someone else spam.
 */
function ukfd_contact_autoreply( $v ) {
	$local = in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true );
	if ( ! is_email( $v['email'] ) || ! ( $local || ( function_exists( 'ukfd_smtp_ready' ) && ukfd_smtp_ready() ) ) ) {
		return false;
	}
	$first = ukfd_hdr_clean( strtok( $v['name'], ' ' ), 40 );
	$body  = 'Hi' . ( '' !== $first ? ' ' . $first : '' ) . ",\n\n"
		. "Thanks for getting in touch with Everything Carp. This is an automatic reply to let you know we've got your message.\n\n"
		. "We read every message and we'll get back to you by email as soon as we can. If you're asking about a particular venue's prices, rules or bookings, the venue itself is always the best place to check.\n\n"
		. "If you didn't send this message, you can ignore this email.\n\n"
		. "Tight lines,\nEverything Carp\n" . home_url( '/' ) . "\n";
	return wp_mail( $v['email'], 'Thanks for your message to Everything Carp', $body, array( 'Auto-Submitted: auto-replied' ) );
}

function ukfd_contact_token() {
	$t = (string) time();
	return $t . '.' . substr( hash_hmac( 'sha256', $t, wp_salt( 'nonce' ) ), 0, 20 );
}
function ukfd_contact_ip_key() {
	return function_exists( 'ukfd_report_ip_key' ) ? ukfd_report_ip_key() : substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt( 'auth' ) ), 0, 32 );
}
$GLOBALS['ukfd_contact_err'] = array();
$GLOBALS['ukfd_contact_val'] = array();

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'contact' !== ( $_POST['ukfd_form'] ?? '' ) || ! is_page() ) {
		return;
	}
	$err = array();
	$v   = array();
	foreach ( array( 'name' => 100, 'email' => 200, 'phone' => 40, 'subject' => 150 ) as $k => $max ) {
		$v[ $k ] = mb_substr( sanitize_text_field( wp_unslash( $_POST[ 'ec_' . $k ] ?? '' ) ), 0, $max );
	}
	$v['comments'] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['ec_comments'] ?? '' ) ), 0, 5000 );
	$v['consent']  = ! empty( $_POST['ec_consent'] );
	$GLOBALS['ukfd_contact_val'] = $v;

	$spam = '' !== trim( (string) ( $_POST['ec_website'] ?? '' ) ); // honeypot
	$tok  = explode( '.', (string) ( $_POST['ec_t'] ?? '' ) );
	$ok_t = 2 === count( $tok ) && hash_equals( substr( hash_hmac( 'sha256', $tok[0], wp_salt( 'nonce' ) ), 0, 20 ), $tok[1] ) && ( time() - (int) $tok[0] ) >= 4 && ( time() - (int) $tok[0] ) <= DAY_IN_SECONDS;
	if ( ! wp_verify_nonce( $_POST['ec_nonce'] ?? '', 'ukfd_contact' ) || ! $ok_t ) {
		$err['form'] = 'Sorry, the form timed out. Please send it again.';
	}
	if ( '' === $v['name'] ) {
		$err['name'] = 'Please enter your name.';
	}
	if ( ! is_email( $v['email'] ) ) {
		$err['email'] = 'Please enter a valid email address so we can reply.';
	}
	if ( '' !== $v['phone'] && ! preg_match( '/^[0-9 +()\-]{6,40}$/', $v['phone'] ) ) {
		$err['phone'] = 'Please enter a phone number using digits only, or leave it blank.';
	}
	if ( '' === $v['subject'] ) {
		$err['subject'] = 'Please add a subject.';
	}
	if ( mb_strlen( trim( $v['comments'] ) ) < 5 ) {
		$err['comments'] = 'Please tell us a little more.';
	}
	if ( ! $v['consent'] ) {
		$err['consent'] = 'Please tick the box so we can use your details to reply.';
	}
	$k = ukfd_contact_ip_key();
	$h = (int) get_transient( 'ukfd_cf_h_' . $k );
	$d = (int) get_transient( 'ukfd_cf_d_' . $k );
	if ( $h >= UKFD_CONTACT_RATE_HOUR || $d >= UKFD_CONTACT_RATE_DAY ) {
		$err['form'] = 'You have sent several messages recently. Please try again later.';
	}
	$back = get_permalink( get_queried_object_id() );
	if ( $spam ) { // pretend it worked, store nothing
		wp_safe_redirect( add_query_arg( 'sent', '1', $back ) . '#ec-contact' );
		exit;
	}
	if ( $err ) {
		$GLOBALS['ukfd_contact_err'] = $err;
		return;
	}
	set_transient( 'ukfd_cf_h_' . $k, $h + 1, HOUR_IN_SECONDS );
	set_transient( 'ukfd_cf_d_' . $k, $d + 1, DAY_IN_SECONDS );

	$to   = function_exists( 'ukfd_report_recipient' ) ? ukfd_report_recipient() : get_option( 'admin_email' );
	$sent = ukfd_contact_notify_admin( $to, $v );
	ukfd_contact_autoreply( $v );
	$id   = wp_insert_post( array( 'post_type' => 'ukfd_contact', 'post_status' => 'private', 'post_title' => $v['subject'] ), true );
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_ukfd_contact', array(
			'name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone'], 'subject' => $v['subject'], 'comments' => $v['comments'],
			'mail' => $sent ? 'Sent to the site inbox' : 'Not sent (site email not set up yet). Reply from your own email.',
		) );
	}
	wp_safe_redirect( add_query_arg( 'sent', '1', $back ) . '#ec-contact' );
	exit;
} );

add_shortcode( 'ec_contact_form', function () {
	if ( isset( $_GET['sent'] ) ) {
		return '<div id="ec-contact" class="ec-cf-ok" role="status"><strong>Thanks, your message has been sent.</strong> We\'ll reply by email as soon as we can.</div>';
	}
	$e   = $GLOBALS['ukfd_contact_err'];
	$v   = $GLOBALS['ukfd_contact_val'];
	$val = function ( $k ) use ( $v ) { return esc_attr( (string) ( $v[ $k ] ?? '' ) ); };
	$msg = function ( $k ) use ( $e ) { return isset( $e[ $k ] ) ? '<span class="ec-err" id="ec-e-' . $k . '">' . esc_html( $e[ $k ] ) . '</span>' : ''; };
	$inv = function ( $k ) use ( $e ) { return isset( $e[ $k ] ) ? ' aria-invalid="true" aria-describedby="ec-e-' . $k . '"' : ''; };
	$ppu = function_exists( 'ukfd_legal_url_if_ready' ) ? ukfd_legal_url_if_ready( 'privacy-policy' ) : ''; // 1.6.5: plain text until a finished Privacy page is published
	$ppl = $ppu ? '<a href="' . esc_url( $ppu ) . '">Privacy Policy</a>' : 'Privacy Policy';
	ob_start();
	?>
<?php $em = function_exists( 'ukfd_email_link' ) ? ukfd_email_link( 'ec-mail' ) : ''; if ( $em ) : ?><p class="ec-cf-email">Prefer email? <?php echo $em; // phpcs:ignore -- 1.6.5 entity-encoded ?></p><?php endif; ?>
<form id="ec-contact" class="ec-cf" method="post" action="<?php echo esc_url( get_permalink() ); ?>#ec-contact" novalidate>
	<?php if ( isset( $e['form'] ) ) : ?><p class="ec-err ec-err-top" role="alert"><?php echo esc_html( $e['form'] ); ?></p><?php elseif ( $e ) : ?><p class="ec-err ec-err-top" role="alert">Please check the highlighted fields.</p><?php endif; ?>
	<input type="hidden" name="ukfd_form" value="contact">
	<input type="hidden" name="ec_t" value="<?php echo esc_attr( ukfd_contact_token() ); ?>">
	<?php wp_nonce_field( 'ukfd_contact', 'ec_nonce' ); ?>
	<p class="ec-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="ec_website" tabindex="-1" autocomplete="off"></label></p>
	<div class="ec-row">
		<p><label for="ec-name">Name</label><input id="ec-name" name="ec_name" type="text" autocomplete="name" required value="<?php echo $val( 'name' ); ?>"<?php echo $inv( 'name' ); ?>><?php echo $msg( 'name' ); ?></p>
		<p><label for="ec-email">Email</label><input id="ec-email" name="ec_email" type="email" autocomplete="email" required value="<?php echo $val( 'email' ); ?>"<?php echo $inv( 'email' ); ?>><?php echo $msg( 'email' ); ?></p>
	</div>
	<div class="ec-row">
		<p><label for="ec-phone">Phone number <span class="ec-opt">(optional)</span></label><input id="ec-phone" name="ec_phone" type="tel" autocomplete="tel" value="<?php echo $val( 'phone' ); ?>"<?php echo $inv( 'phone' ); ?>><?php echo $msg( 'phone' ); ?></p>
		<p><label for="ec-subject">Subject</label><input id="ec-subject" name="ec_subject" type="text" required value="<?php echo $val( 'subject' ); ?>"<?php echo $inv( 'subject' ); ?>><?php echo $msg( 'subject' ); ?></p>
	</div>
	<p><label for="ec-comments">Additional comments</label><textarea id="ec-comments" name="ec_comments" rows="6" required<?php echo $inv( 'comments' ); ?>><?php echo esc_textarea( (string) ( $v['comments'] ?? '' ) ); ?></textarea><?php echo $msg( 'comments' ); ?></p>
	<p class="ec-consent"><label><input type="checkbox" name="ec_consent" value="1"<?php checked( ! empty( $v['consent'] ) ); ?><?php echo $inv( 'consent' ); ?>> I agree that Everything Carp can use these details to reply to my message. We keep them only as long as we need to and never share or sell them. See our <?php echo $ppl; // phpcs:ignore ?>.</label><?php echo $msg( 'consent' ); ?></p>
	<p><button type="submit" class="ec-send">Send message</button></p>
</form>
	<?php
	return ob_get_clean();
} );

/* Contact + section pages: theme CSS is already loaded everywhere (ukfd.css). */
