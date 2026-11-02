<?php
/**
 * feat/venue-growth-1102 (Venue Growth ideas, 1 Nov 2026). TEST COPY ONLY until Damon says yes.
 * 1. Badge generator: /for-venues/badge/?venue=ID shows a copy-and-paste snippet linking back to the venue page.
 *    The badge image is a theme file (assets/badge/listed-on-everything-carp.svg), so no upload is needed.
 * 2. /for-venues/ page (block ukfd/for-venues): who we are, claim / badge / report links, and a booking-interest box.
 *    The box ONLY stores the answer in wp_ukfd_venue_interest (venue, interests, consent text + time, optional reply
 *    email). Nothing is emailed; it appears in wp-admin > Venue reports > Booking interest.
 * 3. Report a change: already built (inc/reports.php). Option ukfd_report_mail_off = 1 stops its notice email
 *    (reports still go to the Venue reports queue). Set to 1 on the test copy.
 * 4. "Verified by venue" tick switch (ukfd_claim_tick_on) added to the Listing claims admin page.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_VI_DB = '1';
function ukfd_vi_table() { global $wpdb; return $wpdb->prefix . 'ukfd_venue_interest'; }

add_action( 'init', function () {
	register_block_type( 'ukfd/for-venues', array( 'render_callback' => 'ukfd_render_for_venues', 'supports' => array( 'html' => false ) ) );
	if ( get_option( 'ukfd_vi_db' ) === UKFD_VI_DB ) return;
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . ukfd_vi_table() . " (
		id bigint unsigned NOT NULL AUTO_INCREMENT,
		created datetime NOT NULL,
		venue_id bigint unsigned NOT NULL DEFAULT 0,
		venue_text varchar(190) NOT NULL DEFAULT '',
		role varchar(20) NOT NULL DEFAULT '',
		interests varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		consent_text varchar(400) NOT NULL DEFAULT '',
		consent_at datetime NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'new',
		PRIMARY KEY  (id),
		KEY venue_id (venue_id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'ukfd_vi_db', UKFD_VI_DB, false );
} );

/* Report a change: no email when ukfd_report_mail_off is set (queue only). */
add_filter( 'pre_wp_mail', function ( $r, $atts ) {
	if ( get_option( 'ukfd_report_mail_off' ) && false !== strpos( (string) ( $atts['subject'] ?? '' ), 'Change reported:' ) ) {
		return true;
	}
	return $r;
}, 5, 2 );

function ukfd_fv_url( $sub = '' ) { return home_url( '/for-venues/' . ( $sub ? $sub . '/' : '' ) ); }
function ukfd_badge_img_url() { return get_stylesheet_directory_uri() . '/assets/badge/listed-on-everything-carp.svg'; }
function ukfd_badge_snippet( $id ) {
	$u = get_permalink( $id );
	return '<a href="' . esc_url( $u ) . '" title="Find us on Everything Carp" target="_blank" rel="noopener">'
		. '<img src="' . esc_url( ukfd_badge_img_url() ) . '" alt="' . esc_attr( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) ) . ' is listed on Everything Carp" width="160" height="60"></a>';
}

/* /for-venues/badge/ is served by the for-venues page (?fv=badge). */
add_action( 'init', function () {
	add_rewrite_rule( '^for-venues/badge/?$', 'index.php?pagename=for-venues&fv=badge', 'top' );
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'fv'; return $v; } );

const UKFD_VI_CONSENT = 'I agree that Everything Carp can store this answer and contact me at this email about online booking. I can ask for it to be deleted at any time.';
function ukfd_vi_interest_opts() {
	return array( 'booking' => 'Taking bookings online', 'tickets' => 'Selling day tickets online', 'badge' => 'A badge for our website', 'update' => 'Keeping our listing up to date' );
}

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'vinterest' !== ( $_POST['ukfd_form'] ?? '' ) ) return; // phpcs:ignore
	$err = array();
	if ( ! wp_verify_nonce( $_POST['_ukfd'] ?? '', 'ukfd_vinterest' ) || '' !== (string) ( $_POST['website'] ?? '' ) ) $err['form'] = 'Sorry, please try again.'; // phpcs:ignore
	if ( function_exists( 'ukfd_report_rate_ok' ) && ! ukfd_report_rate_ok() ) $err['form'] = 'Too many tries. Please try again later.';
	$vid   = (int) ( $_POST['venue'] ?? 0 );
	$vtext = mb_substr( sanitize_text_field( wp_unslash( $_POST['venue_text'] ?? '' ) ), 0, 190 );
	if ( $vid && 'gd_place' !== get_post_type( $vid ) ) $vid = 0;
	if ( ! $vid && '' === $vtext ) $err['venue'] = 'Tell us which venue.';
	$ints = array_values( array_intersect( array_keys( ukfd_vi_interest_opts() ), (array) ( $_POST['interests'] ?? array() ) ) );
	if ( ! $ints ) $err['interests'] = 'Choose at least one.';
	$role = in_array( $_POST['role'] ?? '', array( 'owner', 'manager', 'club' ), true ) ? $_POST['role'] : ''; // phpcs:ignore
	if ( ! $role ) $err['role'] = 'Choose one.';
	$em = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	if ( ! is_email( $em ) ) $err['email'] = 'Enter a valid email so we can reply.';
	if ( empty( $_POST['consent'] ) ) $err['consent'] = 'Please tick the box so we can store your answer.';
	if ( $err ) { $GLOBALS['ukfd_vi_err'] = $err; $GLOBALS['ukfd_vi_val'] = compact( 'vid', 'vtext', 'ints', 'role', 'em' ); return; }
	global $wpdb;
	$now = current_time( 'mysql' );
	$wpdb->insert( ukfd_vi_table(), array( 'created' => $now, 'venue_id' => $vid, 'venue_text' => $vtext, 'role' => $role, 'interests' => implode( ',', $ints ), 'email' => $em, 'consent_text' => UKFD_VI_CONSENT, 'consent_at' => $now ) );
	if ( function_exists( 'ukfd_report_rate_ok' ) ) ukfd_report_rate_ok( true );
	wp_safe_redirect( add_query_arg( 'thanks', 1, ukfd_fv_url() ) . '#uf-vi' );
	exit;
}, 9 );

function ukfd_render_for_venues() {
	$css = '<style>.uf-fv h2{margin-top:1.6em}.uf-fv-cards{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}.uf-fv-cards .uf-acard{margin:0}.uf-fv pre{white-space:pre-wrap;word-break:break-all;background:#f4f6f4;border:1px solid #cfd8d2;padding:10px;border-radius:6px;font-size:13px}.uf-fv textarea.uf-snip{width:100%;font:13px monospace;min-height:110px}.uf-fvshell .uf-rrad{flex-wrap:wrap}.uf-fv .uf-badgeprev{padding:12px;background:#fff;border:1px dashed #9ab;display:inline-block;border-radius:6px}</style>';
	$sh = function ( $t, $b ) { return function_exists( 'ukfd_acct_shell' ) ? ukfd_acct_shell( $t, $b, 'is-report uf-fvshell' ) : '<h1>' . esc_html( $t ) . '</h1>' . $b; };
	if ( 'badge' === get_query_var( 'fv' ) ) return $sh( 'Make your free badge', $css . ukfd_render_badge_gen() );
	$e = $GLOBALS['ukfd_vi_err'] ?? array();
	$v = $GLOBALS['ukfd_vi_val'] ?? array();
	$h = '<div class="uf-fv"><p class="uf-lead">Everything Carp is a free UK carp venue directory. Every listing is checked against the venue\'s own official website. Listings are free and always will be.</p>'
		. '<div class="uf-fv-cards">'
		. '<div class="uf-acard"><h3>Claim your listing</h3><p>Open your venue\'s page and use <b>Claim this listing</b>. We check each claim by hand before anything changes.</p><p><a class="uf-btn" href="' . esc_url( ukfd_places_url() ) . '">Find your venue</a></p></div>'
		. '<div class="uf-acard"><h3>Get a free badge</h3><p>Add a small "Listed on Everything Carp" badge to your website. It links to your listing.</p><p><a class="uf-btn" href="' . esc_url( ukfd_fv_url( 'badge' ) ) . '">Make your badge</a></p></div>'
		. '<div class="uf-acard"><h3>Something out of date?</h3><p>Use <b>Report a change</b> on your venue\'s page. We check it against your official website, then update it.</p></div>'
		. '</div>';
	$h .= '<h2 id="uf-vi">Interested in online booking?</h2>';
	if ( ! empty( $_GET['thanks'] ) ) { // phpcs:ignore
		return $sh( 'For venues', $css . $h . '<div class="uf-acard" role="status"><p><b>Thank you.</b> We\'ve saved your answer. We\'ll be in touch when online booking is ready. Nothing has been signed up or charged.</p></div></div>' );
	}
	$fe = function ( $k ) use ( $e ) { return isset( $e[ $k ] ) ? '<span class="uf-ferr">' . esc_html( $e[ $k ] ) . '</span>' : ''; };
	$cb = '';
	foreach ( ukfd_vi_interest_opts() as $k => $l ) {
		$cb .= '<span class="uf-chk"><input id="uf-vi-' . $k . '" type="checkbox" name="interests[]" value="' . $k . '"' . checked( in_array( $k, $v['ints'] ?? array(), true ), true, false ) . '><label for="uf-vi-' . $k . '">' . esc_html( $l ) . '</label></span>';
	}
	$rb = '';
	foreach ( array( 'owner' => 'Owner', 'manager' => 'Manager or bailiff', 'club' => 'Club secretary or committee' ) as $k => $l ) {
		$rb .= '<span class="uf-chk"><input id="uf-vi-r-' . $k . '" type="radio" name="role" value="' . $k . '"' . checked( $k, $v['role'] ?? '', false ) . '><label for="uf-vi-r-' . $k . '">' . esc_html( $l ) . '</label></span>';
	}
	$pre = (int) ( $v['vid'] ?? ( $_GET['venue'] ?? 0 ) ); // phpcs:ignore
	$pre = $pre && 'gd_place' === get_post_type( $pre ) ? $pre : 0;
	$h  .= '<p>We\'re building simple online booking for venues. Tell us if you\'d like to hear about it. This only saves your answer: we won\'t send anything until it\'s ready.</p>'
		. ( $e ? '<div class="uf-note-box err" role="alert">Please check the form below.' . ( isset( $e['form'] ) ? ' ' . esc_html( $e['form'] ) : '' ) . '</div>' : '' )
		. '<form class="uf-acard uf-aform" method="post" action="' . esc_url( ukfd_fv_url() ) . '#uf-vi" novalidate>'
		. '<input type="hidden" name="ukfd_form" value="vinterest">' . wp_nonce_field( 'ukfd_vinterest', '_ukfd', false, false ) . '<input type="hidden" name="venue" value="' . $pre . '">'
		. '<p class="uf-fld"><label for="uf-vi-v">Venue name</label>' . $fe( 'venue' ) . '<input id="uf-vi-v" name="venue_text" maxlength="190" value="' . esc_attr( $pre ? html_entity_decode( get_the_title( $pre ), ENT_QUOTES ) : ( $v['vtext'] ?? '' ) ) . '"></p>'
		. '<fieldset class="uf-rfs"><legend>You are the</legend>' . $fe( 'role' ) . '<div class="uf-rrad">' . $rb . '</div></fieldset>'
		. '<fieldset class="uf-rfs"><legend>Interested in <span class="uf-req">(choose one or more)</span></legend>' . $fe( 'interests' ) . '<div class="uf-rgrid">' . $cb . '</div></fieldset>'
		. '<p class="uf-fld"><label for="uf-vi-em">Venue email</label><span class="uf-help">A venue or club address, please (not a personal one if you can).</span>' . $fe( 'email' ) . '<input id="uf-vi-em" name="email" type="email" autocomplete="email" maxlength="190" value="' . esc_attr( $v['em'] ?? '' ) . '"></p>'
		. '<p class="uf-chk">' . $fe( 'consent' ) . '<input id="uf-vi-c" type="checkbox" name="consent" value="1"><label for="uf-vi-c">' . esc_html( UKFD_VI_CONSENT ) . '</label></p>'
		. '<div class="uf-hp" aria-hidden="true"><label for="uf-vi-w">Leave this empty</label><input id="uf-vi-w" type="text" name="website" tabindex="-1" autocomplete="off"></div>'
		. '<button type="submit" class="uf-btn green uf-abig">Save my interest</button></form>'
		. '<p class="uf-meta">See our <a href="' . esc_url( home_url( '/privacy-policy/' ) ) . '">privacy policy</a>.</p></div>';
	return $sh( 'For venues', $css . $h );
}

function ukfd_render_badge_gen() {
	$id = (int) ( $_GET['venue'] ?? 0 ); // phpcs:ignore
	$ok = $id && 'gd_place' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	$q  = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ); // phpcs:ignore
	$h  = '<div class="uf-fv"><p><a href="' . esc_url( ukfd_fv_url() ) . '">&larr; For venues</a></p>';
	if ( ! $ok ) {
		$h .= '<form class="uf-acard uf-aform" method="get" action="' . esc_url( ukfd_fv_url( 'badge' ) ) . '"><p class="uf-fld"><label for="uf-bq">Your venue name</label><input id="uf-bq" name="q" value="' . esc_attr( $q ) . '"></p><button class="uf-btn green">Find</button></form>';
		if ( '' !== $q ) {
			$ps = get_posts( array( 'post_type' => 'gd_place', 'post_status' => 'publish', 's' => $q, 'posts_per_page' => 10, 'orderby' => 'title', 'order' => 'ASC' ) );
			$h .= $ps ? '<ul>' : '<p>No venue found. Try a shorter name.</p>';
			foreach ( $ps as $p ) $h .= '<li><a href="' . esc_url( add_query_arg( 'venue', $p->ID, ukfd_fv_url( 'badge' ) ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
			$h .= $ps ? '</ul>' : '';
		}
		return $h . '</div>';
	}
	$snip = ukfd_badge_snippet( $id );
	$txt  = '<a href="' . esc_url( get_permalink( $id ) ) . '">Listed on Everything Carp</a>';
	return $h . '<p>For <b>' . esc_html( get_the_title( $id ) ) . '</b>. Copy the code below into your website. The badge links to <a href="' . esc_url( get_permalink( $id ) ) . '">your listing</a>.</p>'
		. '<p class="uf-badgeprev">' . $snip . '</p>'
		. '<p class="uf-fld"><label for="uf-snip">Badge code</label><textarea id="uf-snip" class="uf-snip" readonly onclick="this.select()">' . esc_textarea( $snip ) . '</textarea></p>'
		. '<p><button type="button" class="uf-btn green" onclick="var t=document.getElementById(\'uf-snip\');t.select();navigator.clipboard&&navigator.clipboard.writeText(t.value);this.textContent=\'Copied\'">Copy code</button></p>'
		. '<p class="uf-fld"><label for="uf-snip2">Text-only version</label><textarea id="uf-snip2" class="uf-snip" readonly onclick="this.select()" style="min-height:50px">' . esc_textarea( $txt ) . '</textarea></p>'
		. '<p class="uf-meta">Free, no sign-up. You can remove it any time.</p></div>';
}

/* Badge link on venue pages, next to the claim line. */

/* wp-admin: Booking interest list (under Venue reports). */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ukfd_report', 'Booking interest', 'Booking interest', 'manage_options', 'ukfd-vinterest', function () {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . ukfd_vi_table() . ' ORDER BY id DESC LIMIT 200' ); // phpcs:ignore
		echo '<div class="wrap"><h1>Booking interest</h1><p>Saved from /for-venues/. Nothing was emailed. Each row stores the consent wording shown and when it was given.</p><table class="widefat striped"><thead><tr><th>Date</th><th>Venue</th><th>Role</th><th>Interested in</th><th>Email</th><th>Consent</th></tr></thead><tbody>';
		$o = ukfd_vi_interest_opts();
		foreach ( $rows as $r ) {
			$ints = array_map( function ( $k ) use ( $o ) { return $o[ $k ] ?? $k; }, array_filter( explode( ',', $r->interests ) ) );
			echo '<tr><td>' . esc_html( $r->created ) . '</td><td>' . ( $r->venue_id ? '<a href="' . esc_url( get_permalink( $r->venue_id ) ) . '">' . esc_html( get_the_title( $r->venue_id ) ) . '</a>' : esc_html( $r->venue_text ) ) . '</td><td>' . esc_html( $r->role ) . '</td><td>' . esc_html( implode( ', ', $ints ) ) . '</td><td>' . esc_html( $r->email ) . '</td><td>' . esc_html( $r->consent_at ) . '</td></tr>';
		}
		if ( ! $rows ) echo '<tr><td colspan="6">None yet.</td></tr>';
		echo '</tbody></table></div>';
	} );
} );

/* Verified tick switch on the Listing claims page. */
add_action( 'admin_post_ukfd_tick_toggle', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ukfd_tick_toggle' ) ) wp_die( 'No' );
	update_option( 'ukfd_claim_tick_on', empty( $_POST['on'] ) ? 0 : 1 );
	wp_safe_redirect( admin_url( 'admin.php?page=ukfd-claims' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	if ( 'ukfd-claims' !== ( $_GET['page'] ?? '' ) || ! current_user_can( 'manage_options' ) ) return; // phpcs:ignore
	echo '<div class="notice notice-info"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'ukfd_tick_toggle', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="ukfd_tick_toggle"><p><label><input type="checkbox" name="on" value="1"' . checked( (bool) get_option( 'ukfd_claim_tick_on', 0 ), true, false ) . '> Show the <b>Verified by venue</b> tick on venues with an approved claim</label> <button class="button">Save</button></p></form></div>';
} );
