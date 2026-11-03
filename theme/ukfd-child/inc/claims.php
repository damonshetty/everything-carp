<?php
/**
 * 1.5.85 CLAIMS (Damon 13 Oct 2026): venue owners can claim a listing; every claim is checked and approved by hand.
 *
 * - Venue pages: "Own or run this venue? Claim this listing" -> form on the same page (?claim=1#uf-claim):
 *   name, role, business email, phone, proof note, consent. Honeypot, signed minimum fill time, 3 claims per IP per hour,
 *   one open claim per email per venue. Stored as "pending" in {prefix}ukfd_claims. Never approved automatically.
 * - wp-admin > Claims: each claim shows the venue's official website, email and phone next to the claimant's details,
 *   with hints (email domain matches the website / venue email, phone matches, free webmail). Approve / Reject.
 * - Approve: claimant gets (or keeps) a user account with the "Venue owner" role (read only: no wp-admin), and becomes
 *   the venue's author so GeoDirectory's front-end editor opens for that venue only. Their saves never go live:
 *   they are held in {prefix}ukfd_owner_edits as pending, and an admin applies or discards each one under Claims.
 * - Emails only via wp_mail (Settings > Newsletter SMTP); nothing sends until SMTP is set up (admin notice).
 */
defined( 'ABSPATH' ) || exit;

const UKFD_CLAIMS_DB       = 1;
const UKFD_CLAIM_MIN_SECS  = 4;
const UKFD_CLAIM_PER_HOUR  = 3;
const UKFD_OWNER_ROLE      = 'ukfd_venue_owner';

function ukfd_claims_table() { global $wpdb; return $wpdb->prefix . 'ukfd_claims'; }
function ukfd_owner_edits_table() { global $wpdb; return $wpdb->prefix . 'ukfd_owner_edits'; }

/* 1.5.87: nothing is created (tables, role) until an admin ticks "Accept claims"; visitors only see the link and form when
   that option is on AND SMTP is set up (ukfd_claims_on). */
function ukfd_claims_installed() {
	return (int) get_option( 'ukfd_claims_db' ) >= UKFD_CLAIMS_DB;
}
function ukfd_claims_on() {
	return (bool) get_option( 'ukfd_claims_enabled', false ) && (bool) apply_filters( 'ukfd_claims_mail_ready', function_exists( 'ukfd_smtp_ready' ) && ukfd_smtp_ready() ) && ukfd_claims_installed(); // venue-growth-1102: filter lets the no-mail test copy show claims
}
add_action( 'init', function () {
	if ( get_option( 'ukfd_claims_enabled', false ) ) {
		ukfd_claims_install();
	}
} );
function ukfd_claims_install() {
	if ( ukfd_claims_installed() ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . ukfd_claims_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		name varchar(120) NOT NULL,
		role varchar(60) NOT NULL,
		email varchar(190) NOT NULL,
		phone varchar(40) NOT NULL DEFAULT '',
		proof text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		created_at datetime NOT NULL,
		decided_at datetime NULL DEFAULT NULL,
		decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		admin_note text NULL,
		PRIMARY KEY  (id),
		KEY post_id (post_id),
		KEY status (status)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . ukfd_owner_edits_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		data longtext NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		created_at datetime NOT NULL,
		decided_at datetime NULL DEFAULT NULL,
		decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY post_id (post_id),
		KEY status (status)
	) $c;" );
	if ( ! get_role( UKFD_OWNER_ROLE ) ) {
		add_role( UKFD_OWNER_ROLE, 'Venue owner', array( 'read' => true ) );
	}
	update_option( 'ukfd_claims_db', UKFD_CLAIMS_DB, false );
}

/** True when $user (default current) is an approved owner of venue $post_id (and the venue's author). */
function ukfd_is_owner_of( $post_id, $user_id = 0 ) {
	$user_id = $user_id ?: get_current_user_id();
	if ( ! $user_id || ! $post_id || 'gd_place' !== get_post_type( $post_id ) ) {
		return false;
	}
	$u = get_userdata( $user_id );
	if ( ! $u || ! in_array( UKFD_OWNER_ROLE, (array) $u->roles, true ) ) {
		return false;
	}
	return (int) get_post_field( 'post_author', $post_id ) === (int) $user_id && in_array( (int) $user_id, array_map( 'intval', (array) get_post_meta( $post_id, '_ukfd_owner_id' ) ), true );
}
function ukfd_venue_claimed( $post_id ) {
	return (bool) get_post_meta( $post_id, '_ukfd_owner_id', true );
}

/* ---------------- Domain hints ---------------- */
function ukfd_reg_domain( $host ) {
	$host = strtolower( preg_replace( '/^www\./i', '', trim( (string) $host, '. ' ) ) );
	$p    = explode( '.', $host );
	$n    = count( $p );
	if ( $n < 2 ) {
		return $host;
	}
	$two = $p[ $n - 2 ] . '.' . $p[ $n - 1 ];
	$sld = array( 'co.uk', 'org.uk', 'ltd.uk', 'plc.uk', 'me.uk', 'net.uk', 'gov.uk', 'ac.uk', 'com.au', 'co.nz' );
	return ( in_array( $two, $sld, true ) && $n >= 3 ) ? $p[ $n - 3 ] . '.' . $two : $two;
}
function ukfd_email_domain( $e ) {
	$e = strtolower( trim( (string) $e ) );
	return false !== strpos( $e, '@' ) ? substr( strrchr( $e, '@' ), 1 ) : '';
}
function ukfd_free_mail( $dom ) {
	return in_array( ukfd_reg_domain( $dom ), array( 'gmail.com', 'googlemail.com', 'hotmail.com', 'hotmail.co.uk', 'outlook.com', 'live.com', 'live.co.uk', 'yahoo.com', 'yahoo.co.uk', 'icloud.com', 'me.com', 'aol.com', 'btinternet.com', 'sky.com', 'talktalk.net', 'virginmedia.com', 'gmx.com', 'proton.me', 'protonmail.com', 'msn.com', 'ntlworld.com' ), true );
}
function ukfd_phone_digits( $p ) {
	$d = preg_replace( '/\D+/', '', (string) $p );
	if ( 0 === strpos( $d, '44' ) ) {
		$d = '0' . substr( $d, 2 );
	}
	return $d;
}
/** Hints for the admin: array of array( class, text ). Hints only: the admin still checks with the venue. */
function ukfd_claim_hints( $c, $v ) {
	$h   = array();
	$ed  = ukfd_reg_domain( ukfd_email_domain( $c['email'] ) );
	$web = ukfd_reg_domain( (string) wp_parse_url( (string) ( $v['website'] ?? '' ), PHP_URL_HOST ) );
	$vem = ukfd_reg_domain( ukfd_email_domain( $v['email'] ?? '' ) );
	if ( $ed && $web && $ed === $web ) {
		$h[] = array( 'ok', 'Domain match: email domain ' . $ed . ' is the venue website’s domain' );
	} elseif ( $ed && $vem && $ed === $vem && ! ukfd_free_mail( $ed ) ) {
		$h[] = array( 'ok', 'Domain match: email domain ' . $ed . ' matches the venue’s listed email' );
	} else {
		$h[] = array( 'warn', 'No domain match' . ( $web ? ' (website: ' . $web . ')' : ' (no website on file)' ) );
	}
	if ( strtolower( trim( (string) ( $v['email'] ?? '' ) ) ) === strtolower( $c['email'] ) ) {
		$h[] = array( 'ok', 'Same address as the venue’s listed email' );
	}
	if ( ukfd_free_mail( ukfd_email_domain( $c['email'] ) ) ) {
		$h[] = array( 'warn', 'Free webmail address: check with the venue on its official phone or email' );
	}
	$cp = ukfd_phone_digits( $c['phone'] );
	$vp = ukfd_phone_digits( $v['phone'] ?? '' );
	if ( strlen( $cp ) >= 9 && $cp === $vp ) {
		$h[] = array( 'ok', 'Phone matches the venue’s listed phone' );
	}
	if ( ukfd_venue_claimed( (int) $c['post_id'] ) ) {
		$h[] = array( 'warn', 'This venue already has an approved owner' );
	}
	return $h;
}

/* ---------------- Venue page: link + form ---------------- */
function ukfd_claim_url( $id ) {
	return add_query_arg( 'claim', '1', get_permalink( $id ) ) . '#uf-claim';
}
function ukfd_claim_line( $id ) {
	if ( ukfd_is_owner_of( $id ) ) {
		$e = function_exists( 'geodir_edit_post_link' ) ? geodir_edit_post_link( $id ) : '';
		return '<p class="uf-claimline"><b>You manage this listing.</b> ' . ( $e ? '<a href="' . esc_url( $e ) . '">Suggest changes</a> (we check them before they go live).' : '' ) . '</p>';
	}
	if ( ukfd_venue_claimed( $id ) ) {
		return '';
	}
	$own = function_exists( 'ukfd_fv_live' ) && ukfd_fv_live() ? '<a href="' . esc_url( add_query_arg( 'venue', (int) $id, ukfd_fv_url() ) ) . '#interest" rel="nofollow">Own or run this venue?</a>' : 'Own or run this venue?';
	return '<p class="uf-claimline">' . $own . ' <a href="' . esc_url( ukfd_claim_url( $id ) ) . '">Claim this listing</a>' . ( function_exists( 'ukfd_fv_live' ) && ukfd_fv_live() ? ' · <a href="' . esc_url( add_query_arg( 'venue', (int) $id, ukfd_fv_url( 'badge' ) ) ) . '" rel="nofollow">Get a free badge</a>' : '' ) . '</p>';
}

function ukfd_claim_sig( $t ) {
	return hash_hmac( 'sha256', 'claim|' . $t, wp_salt( 'nonce' ) );
}
function ukfd_claim_roles() {
	return array( 'owner' => 'Owner', 'manager' => 'Manager', 'club' => 'Club secretary or committee member', 'staff' => 'Staff member', 'other' => 'Other' );
}

/** Handles the POST on the venue page; PRG on success. */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ukfd_claim'] ) || ! is_singular( 'gd_place' ) || ! ukfd_claims_on() ) {
		return;
	}
	global $wpdb, $ukfd_claim_state;
	$id  = (int) get_queried_object_id();
	$v   = array(
		'name'  => trim( sanitize_text_field( wp_unslash( $_POST['c_name'] ?? '' ) ) ),
		'role'  => sanitize_key( $_POST['c_role'] ?? '' ),
		'email' => strtolower( trim( sanitize_email( wp_unslash( $_POST['c_email'] ?? '' ) ) ) ),
		'phone' => trim( sanitize_text_field( wp_unslash( $_POST['c_phone'] ?? '' ) ) ),
		'proof' => trim( sanitize_textarea_field( wp_unslash( $_POST['c_proof'] ?? '' ) ) ),
		'ok'    => ! empty( $_POST['c_consent'] ),
	);
	$t   = (int) ( $_POST['c_t'] ?? 0 );
	$err = array();
	$bot = '' !== trim( (string) ( $_POST['c_website'] ?? '' ) ) || ! hash_equals( ukfd_claim_sig( $t ), (string) ( $_POST['c_s'] ?? '' ) ) || time() - $t < UKFD_CLAIM_MIN_SECS || time() - $t > DAY_IN_SECONDS;
	if ( $bot ) { // pretend it worked; store nothing
		wp_safe_redirect( add_query_arg( 'claim', 'sent', get_permalink( $id ) ) . '#uf-claim', 303 );
		exit;
	}
	if ( '' === $v['name'] || mb_strlen( $v['name'] ) > 120 ) { $err['name'] = 'Please enter your name.'; }
	if ( ! isset( ukfd_claim_roles()[ $v['role'] ] ) ) { $err['role'] = 'Please choose your role at the venue.'; }
	if ( ! is_email( $v['email'] ) ) { $err['email'] = 'Please enter a valid email address.'; }
	if ( strlen( ukfd_phone_digits( $v['phone'] ) ) < 9 || strlen( $v['phone'] ) > 40 ) { $err['phone'] = 'Please enter a phone number we can call to check.'; }
	if ( mb_strlen( $v['proof'] ) < 20 || mb_strlen( $v['proof'] ) > 2000 ) { $err['proof'] = 'Please tell us a little more (at least 20 characters).'; }
	if ( ! $v['ok'] ) { $err['consent'] = 'Please tick the box to continue.'; }
	$rk = 'ukfd_claim_rl_' . substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt( 'nonce' ) ), 0, 20 );
	$rn = (int) get_transient( $rk );
	if ( ! $err && $rn >= UKFD_CLAIM_PER_HOUR ) {
		$err['form'] = 'Too many claims from your connection. Please try again in an hour.';
	}
	if ( ! $err ) {
		$dup = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ukfd_claims_table() . " WHERE post_id = %d AND email = %s AND status = 'pending'", $id, $v['email'] ) ); // phpcs:ignore
		if ( $dup ) {
			wp_safe_redirect( add_query_arg( 'claim', 'sent', get_permalink( $id ) ) . '#uf-claim', 303 ); // already waiting; same answer
			exit;
		}
	}
	if ( $err ) {
		$ukfd_claim_state = array( 'err' => $err, 'v' => $v );
		return;
	}
	set_transient( $rk, $rn + 1, HOUR_IN_SECONDS );
	$wpdb->insert( ukfd_claims_table(), array( 'post_id' => $id, 'name' => $v['name'], 'role' => $v['role'], 'email' => $v['email'], 'phone' => $v['phone'], 'proof' => $v['proof'], 'status' => 'pending', 'created_at' => current_time( 'mysql', true ) ) );
	$cid   = (int) $wpdb->insert_id;
	$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
	$site  = ukfd_site_name();
	wp_mail( $v['email'], "We've received your claim for {$title}", "Hello {$v['name']},\n\nThanks for claiming {$title} on {$site}. We check every claim by hand, usually by contacting the venue on the phone number or email shown on its official website. We'll email you when it's been reviewed.\n\nIf you didn't send this, you can ignore this email.\n\n{$site}\n" . home_url( '/' ) . "\n" );
	wp_mail( function_exists( 'ukfd_report_recipient' ) ? ukfd_report_recipient() : get_option( 'admin_email' ), "New listing claim: {$title}", "{$v['name']} ({$v['email']}, {$v['phone']}) says they are: " . ukfd_claim_roles()[ $v['role'] ] . "\n\nProof:\n{$v['proof']}\n\nReview it (nothing happens until you approve):\n" . admin_url( 'admin.php?page=ukfd-claims&claim=' . $cid ) . "\n" );
	wp_safe_redirect( add_query_arg( 'claim', 'sent', get_permalink( $id ) ) . '#uf-claim', 303 );
	exit;
}, 5 );

function ukfd_claim_form_html( $id ) {
	global $ukfd_claim_state;
	$st = isset( $_GET['claim'] ) ? sanitize_key( $_GET['claim'] ) : '';
	if ( 'sent' === $st ) {
		return '<section class="uf-acard uf-claim" id="uf-claim" aria-labelledby="uf-claim-h"><h2 id="uf-claim-h">Thanks, we’ve got your claim</h2><p role="status">We check every claim by hand, usually by contacting the venue on the phone number or email on its official website. We’ll email you once it’s been reviewed.</p><h3>What happens next</h3><ol><li>We check your claim by hand, usually within [TURNAROUND TBC].</li>' . ukfd_tick_promise_li() . '<li>You can then suggest updates to your listing. We check them before they go live.</li></ol></section>';
	}
	if ( '1' !== $st && empty( $ukfd_claim_state ) ) {
		return '';
	}
	if ( ukfd_venue_claimed( $id ) ) {
		return '<section class="uf-acard uf-claim" id="uf-claim"><h2>This listing is already managed by the venue</h2><p>If you think that’s wrong, please <a href="' . esc_url( function_exists( 'ukfd_report_url' ) ? ukfd_report_url( $id ) : home_url( '/' ) ) . '">tell us</a>.</p></section>';
	}
	$v   = $ukfd_claim_state['v'] ?? array();
	$err = $ukfd_claim_state['err'] ?? array();
	$t   = time();
	$e   = function ( $k ) use ( $err ) { return isset( $err[ $k ] ) ? '<span class="uf-ferr" id="uf-c-' . $k . '-e">' . esc_html( $err[ $k ] ) . '</span>' : ''; };
	$inv = function ( $k ) use ( $err ) { return isset( $err[ $k ] ) ? ' aria-invalid="true" aria-describedby="uf-c-' . $k . '-e"' : ''; };
	$fld = function ( $k, $label, $help, $input ) use ( $err, $e ) {
		return '<p class="uf-fld' . ( isset( $err[ $k ] ) ? ' has-err' : '' ) . '"><label for="uf-c-' . $k . '">' . $label . '</label>' . ( $help ? '<span class="uf-help">' . $help . '</span>' : '' ) . $e( $k ) . $input . '</p>';
	};
	$ro = '<option value="">Choose…</option>';
	foreach ( ukfd_claim_roles() as $k => $l ) {
		$ro .= '<option value="' . esc_attr( $k ) . '"' . selected( $v['role'] ?? '', $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	$ppu  = ukfd_page_url_if_live( 'privacy-policy' ); // 1.5.90
	$pl   = $ppu ? '<a href="' . esc_url( $ppu ) . '">privacy notice</a>' : 'privacy notice';
	$name = esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) );
	return '<section class="uf-acard uf-claim" id="uf-claim" aria-labelledby="uf-claim-h">'
		. '<h2 id="uf-claim-h">Claim this listing: ' . $name . '</h2>'
		. '<p>For venue owners, managers and club officials. We check every claim by hand before anything changes, usually by contacting the venue on the phone number or email shown on its official website. Once approved you can suggest changes to this listing, and we check those before they go live.</p><h3>What happens next</h3><ol><li>We check your claim by hand, usually within [TURNAROUND TBC].</li>' . ukfd_tick_promise_li() . '<li>You can then suggest updates to your listing. We check them before they go live.</li></ol>'
		. ( isset( $err['form'] ) ? '<p class="uf-ferr" role="alert">' . esc_html( $err['form'] ) . '</p>' : ( $err ? '<p class="uf-ferr" role="alert">Please fix the highlighted fields.</p>' : '' ) )
		. '<form class="uf-aform" method="post" action="' . esc_url( add_query_arg( 'claim', '1', get_permalink( $id ) ) ) . '#uf-claim" novalidate>'
		. '<input type="hidden" name="ukfd_claim" value="1"><input type="hidden" name="c_t" value="' . $t . '"><input type="hidden" name="c_s" value="' . esc_attr( ukfd_claim_sig( $t ) ) . '">'
		. $fld( 'name', 'Your name', '', '<input id="uf-c-name" name="c_name" required maxlength="120" autocomplete="name" value="' . esc_attr( $v['name'] ?? '' ) . '"' . $inv( 'name' ) . '>' )
		. $fld( 'role', 'Your role at the venue', '', '<select id="uf-c-role" name="c_role" required' . $inv( 'role' ) . '>' . $ro . '</select>' )
		. $fld( 'email', 'Business email', 'Ideally an address at the venue’s own website domain.', '<input id="uf-c-email" type="email" name="c_email" required maxlength="190" autocomplete="email" value="' . esc_attr( $v['email'] ?? '' ) . '"' . $inv( 'email' ) . '>' )
		. $fld( 'phone', 'Phone', 'A number we can call to check.', '<input id="uf-c-phone" type="tel" name="c_phone" required maxlength="40" autocomplete="tel" value="' . esc_attr( $v['phone'] ?? '' ) . '"' . $inv( 'phone' ) . '>' )
		. $fld( 'proof', 'How can we confirm you run this venue?', 'For example: “I’m listed as owner on our website’s contact page” or “call the office number and ask for me”.', '<textarea id="uf-c-proof" name="c_proof" rows="4" required maxlength="2000"' . $inv( 'proof' ) . '>' . esc_textarea( $v['proof'] ?? '' ) . '</textarea>' )
		. '<div class="uf-hp" aria-hidden="true"><label for="uf-c-website">Leave this empty</label><input id="uf-c-website" type="text" name="c_website" value="" tabindex="-1" autocomplete="off"></div>'
		. '<p class="uf-fld' . ( isset( $err['consent'] ) ? ' has-err' : '' ) . '">' . $e( 'consent' ) . '<span class="uf-chk"><input id="uf-c-consent" type="checkbox" name="c_consent" value="1"' . checked( ! empty( $v['ok'] ), true, false ) . $inv( 'consent' ) . '><label for="uf-c-consent">I&rsquo;m 18 or over, I run or am authorised to act for this venue, and I agree that Everything Carp can store these details and contact me and the venue to check this claim. See our ' . $pl . '.</label></span></p>'
		. '<button type="submit" class="uf-btn green">Send claim for review</button>'
		. '</form></section>';
}

/** Link under the Save / Compare / Share row, form at the end of the venue block. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'ukfd/venue' !== ( $block['blockName'] ?? '' ) || ! is_singular( 'gd_place' ) || ! ukfd_claims_on() ) {
		return $html;
	}
	$id = (int) get_queried_object_id();
	$ln = ukfd_claim_line( $id );
	if ( $ln ) {
		$html = preg_replace( '/(<div class="uf-vtools">.*?<\/a><\/div>)/s', '$1' . $ln, $html, 1 );
	}
	$f = ukfd_claim_form_html( $id );
	if ( $f ) {
		$html .= '<div class="uf-wrap uf-claimwrap">' . $f . '</div>';
	}
	return $html;
}, 20, 2 );
add_action( 'wp_head', function () {
	if ( isset( $_GET['claim'] ) && is_singular( 'gd_place' ) && ukfd_claims_on() ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}
}, 1 );

/* ---------------- Owner edits: held for review ---------------- */
add_filter( 'geodir_ajax_save_post_override', function ( $override, $data ) {
	if ( ! empty( $override ) || current_user_can( 'edit_others_posts' ) || ! empty( $GLOBALS['ukfd_applying_owner_edit'] ) ) {
		return $override;
	}
	$id = ! empty( $data['post_parent'] ) ? (int) $data['post_parent'] : (int) ( $data['ID'] ?? 0 );
	if ( ! $id || ! ukfd_claims_installed() || ! ukfd_is_owner_of( $id ) ) {
		return $override;
	}
	global $wpdb;
	$keep = $data;
	unset( $keep['security'], $keep['action'], $keep['_wpnonce'], $keep['_wp_http_referer'] );
	$wpdb->insert( ukfd_owner_edits_table(), array( 'post_id' => $id, 'user_id' => get_current_user_id(), 'data' => wp_json_encode( wp_unslash( $keep ) ), 'status' => 'pending', 'created_at' => current_time( 'mysql', true ) ) );
	$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
	wp_mail( function_exists( 'ukfd_report_recipient' ) ? ukfd_report_recipient() : get_option( 'admin_email' ), "Owner changes to review: {$title}", "The approved owner of {$title} has suggested changes. Nothing is live until you apply them:\n" . admin_url( 'admin.php?page=ukfd-claims&tab=edits' ) . "\n" );
	return '<div class="alert alert-info">Thanks. Your changes have been sent to the Everything Carp team, and we’ll check them before they go live. <a href="' . esc_url( get_permalink( $id ) ) . '">Back to the listing</a></div>';
}, 10, 2 );

/* ---------------- Admin: Claims ---------------- */
add_action( 'admin_menu', function () {
	global $wpdb;
	$n = ! ukfd_claims_installed() ? 0 : (int) $wpdb->get_var( 'SELECT (SELECT COUNT(*) FROM ' . ukfd_claims_table() . " WHERE status = 'pending') + (SELECT COUNT(*) FROM " . ukfd_owner_edits_table() . " WHERE status = 'pending')" ); // phpcs:ignore
	add_menu_page( 'Claims', 'Claims' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_options', 'ukfd-claims', 'ukfd_claims_admin_page', 'dashicons-id', 26 );
} );
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ! ukfd_claims_installed() ) {
		return;
	}
	global $wpdb;
	$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_claims_table() . " WHERE status = 'pending'" ); // phpcs:ignore
	if ( $n && ( $_GET['page'] ?? '' ) !== 'ukfd-claims' ) {
		printf( '<div class="notice notice-info"><p><b>%d listing claim%s waiting for review.</b> <a href="%s">Open Claims</a></p></div>', $n, 1 === $n ? '' : 's', esc_url( admin_url( 'admin.php?page=ukfd-claims' ) ) );
	}
	if ( ( $_GET['page'] ?? '' ) === 'ukfd-claims' && function_exists( 'ukfd_smtp_ready' ) && ! ukfd_smtp_ready() ) {
		echo '<div class="notice notice-warning"><p><b>Email is not set up yet</b>, so claimants won’t get the receipt, approval (with their password link) or rejection emails. Set up SMTP under <a href="' . esc_url( admin_url( 'options-general.php?page=ukfd-newsletter' ) ) . '">Settings &rarr; Newsletter</a> before approving claims.</p></div>';
	}
} );

function ukfd_claim_venue( $id ) {
	global $wpdb;
	return (array) $wpdb->get_row( $wpdb->prepare( 'SELECT website, email, phone, city, county FROM ' . ukfd_table() . ' WHERE post_id = %d', $id ), ARRAY_A ); // phpcs:ignore
}

add_action( 'admin_post_ukfd_claim_decide', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed', 403 );
	}
	check_admin_referer( 'ukfd_claim_decide' );
	$r = ukfd_claim_decide( (int) ( $_POST['id'] ?? 0 ), sanitize_key( $_POST['do'] ?? '' ), sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
	wp_safe_redirect( admin_url( 'admin.php?page=ukfd-claims&tab=' . ( 0 === strpos( (string) ( $_POST['do'] ?? '' ), 'edit_' ) ? 'edits' : 'claims' ) . '&m=' . rawurlencode( $r ) ) );
	exit;
} );

/** Approve / reject a claim, or apply / discard an owner edit. Returns a message. Admin only (checked by callers). */
function ukfd_claim_decide( $id, $do, $note = '' ) {
	global $wpdb;
	$now  = current_time( 'mysql', true );
	$site = ukfd_site_name();
	if ( in_array( $do, array( 'edit_apply', 'edit_discard' ), true ) ) {
		$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ukfd_owner_edits_table() . " WHERE id = %d AND status = 'pending'", $id ), ARRAY_A ); // phpcs:ignore
		if ( ! $e ) {
			return 'That change was already handled.';
		}
		if ( 'edit_apply' === $do ) {
			$data = json_decode( $e['data'], true );
			unset( $data['revision_ID'] );
			$data['ID'] = (int) $e['post_id'];
			unset( $data['post_parent'] );
			$data['post_status'] = get_post_status( (int) $e['post_id'] );
			$GLOBALS['ukfd_applying_owner_edit'] = true;
			$res = GeoDir_Post_Data::ajax_save_post( $data );
			unset( $GLOBALS['ukfd_applying_owner_edit'] );
			if ( is_wp_error( $res ) ) {
				return 'Could not apply: ' . $res->get_error_message();
			}
			if ( function_exists( 'ukfd_flush_cache' ) ) {
				ukfd_flush_cache();
			}
		}
		$wpdb->update( ukfd_owner_edits_table(), array( 'status' => 'edit_apply' === $do ? 'applied' : 'discarded', 'decided_at' => $now, 'decided_by' => get_current_user_id() ), array( 'id' => $id ) );
		return 'edit_apply' === $do ? 'Changes applied and live.' : 'Changes discarded.';
	}
	$c = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ukfd_claims_table() . " WHERE id = %d AND status = 'pending'", $id ), ARRAY_A ); // phpcs:ignore
	if ( ! $c ) {
		return 'That claim was already handled.';
	}
	$pid   = (int) $c['post_id'];
	$title = html_entity_decode( get_the_title( $pid ), ENT_QUOTES );
	if ( 'reject' === $do ) {
		$wpdb->update( ukfd_claims_table(), array( 'status' => 'rejected', 'decided_at' => $now, 'decided_by' => get_current_user_id(), 'admin_note' => $note ), array( 'id' => $id ) );
		wp_mail( $c['email'], "Your claim for {$title}", "Hello {$c['name']},\n\nThanks for your claim for {$title}. We weren't able to confirm it with the venue, so we haven't approved it." . ( '' !== $note ? "\n\n{$note}" : '' ) . "\n\nIf you do run this venue, reply from an email address at the venue's own website, or ask us to call the number on its official website.\n\n{$site}\n" );
		return 'Claim rejected.';
	}
	if ( 'approve' !== $do ) {
		return 'Unknown action.';
	}
	if ( ukfd_venue_claimed( $pid ) ) {
		return 'Not approved: this venue already has an approved owner. Reject this claim or remove the current owner first.';
	}
	$u   = get_user_by( 'email', $c['email'] );
	$new = false;
	if ( $u && ( user_can( $u, 'edit_posts' ) ) ) {
		return 'Not approved: that email belongs to a site team account. Use a different address for the venue owner.';
	}
	if ( ! $u ) {
		$base  = sanitize_user( strstr( $c['email'], '@', true ), true ) ?: 'owner';
		$login = $base;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$uid = wp_insert_user( array( 'user_login' => $login, 'user_email' => $c['email'], 'display_name' => $c['name'], 'first_name' => $c['name'], 'user_pass' => wp_generate_password( 32, true, true ), 'role' => UKFD_OWNER_ROLE ) );
		if ( is_wp_error( $uid ) ) {
			return 'Could not create the account: ' . $uid->get_error_message();
		}
		$u   = get_user_by( 'id', $uid );
		$new = true;
		update_user_meta( $uid, 'show_admin_bar_front', 'false' );
	} else {
		$u->add_role( UKFD_OWNER_ROLE );
	}
	add_post_meta( $pid, '_ukfd_prev_author', (int) get_post_field( 'post_author', $pid ), true );
	add_post_meta( $pid, '_ukfd_owner_id', (int) $u->ID );
	$wpdb->update( $wpdb->posts, array( 'post_author' => (int) $u->ID ), array( 'ID' => $pid ) ); // author only; content untouched
	clean_post_cache( $pid );
	$wpdb->update( ukfd_claims_table(), array( 'status' => 'approved', 'decided_at' => $now, 'decided_by' => get_current_user_id(), 'user_id' => (int) $u->ID, 'admin_note' => $note ), array( 'id' => $id ) );
	$key  = get_password_reset_key( $u );
	$link = is_wp_error( $key ) ? wp_lostpassword_url() : network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $u->user_login ), 'login' );
	wp_mail( $c['email'], "Your claim for {$title} is approved", "Hello {$c['name']},\n\nGood news: we've confirmed your claim, and you now manage the {$title} listing on {$site}.\n\n" . ( $new ? "Set your password here (the link works once):\n{$link}\n\n" : "Sign in with your existing account.\n\n" ) . "Then open your listing and choose \"Suggest changes\":\n" . get_permalink( $pid ) . "\n\nWe check every change before it goes live, so we only ever show facts the venue stands behind.\n\n{$site}\n" );
	return 'Claim approved. ' . ( $new ? 'Account created (' . $u->user_login . ').' : 'Existing account ' . $u->user_login . ' given the Venue owner role.' );
}

/** Remove an approved owner (admin): author goes back, role removed if they own nothing else. */
function ukfd_claim_remove_owner( $pid ) {
	global $wpdb;
	foreach ( (array) get_post_meta( $pid, '_ukfd_owner_id' ) as $uid ) {
		delete_post_meta( $pid, '_ukfd_owner_id', $uid );
		$left = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_ukfd_owner_id' AND meta_value = %d", $uid ) );
		if ( ! $left && ( $u = get_userdata( (int) $uid ) ) ) {
			$u->remove_role( UKFD_OWNER_ROLE );
			if ( ! $u->roles ) {
				$u->add_role( 'subscriber' );
			}
		}
	}
	$prev = (int) get_post_meta( $pid, '_ukfd_prev_author', true );
	if ( $prev ) {
		$wpdb->update( $wpdb->posts, array( 'post_author' => $prev ), array( 'ID' => $pid ) );
		clean_post_cache( $pid );
	}
	delete_post_meta( $pid, '_ukfd_prev_author' );
}
add_action( 'admin_post_ukfd_claims_toggle', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed', 403 );
	}
	check_admin_referer( 'ukfd_claim_decide' );
	$on = ! empty( $_POST['on'] );
	update_option( 'ukfd_claims_enabled', $on ? 1 : 0, false );
	if ( $on ) {
		ukfd_claims_install();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ukfd-claims&m=' . rawurlencode( $on ? 'Accept claims is on.' : 'Accept claims is off.' ) ) );
	exit;
} );
add_action( 'admin_post_ukfd_claim_unown', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed', 403 );
	}
	check_admin_referer( 'ukfd_claim_decide' );
	ukfd_claim_remove_owner( (int) ( $_POST['pid'] ?? 0 ) );
	wp_safe_redirect( admin_url( 'admin.php?page=ukfd-claims&tab=owners&m=' . rawurlencode( 'Owner removed.' ) ) );
	exit;
} );

function ukfd_claim_edit_diff( $e ) {
	global $wpdb;
	$data = json_decode( $e['data'], true ) ?: array();
	$pid  = (int) $e['post_id'];
	$row  = (array) $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ukfd_table() . ' WHERE post_id = %d', $pid ), ARRAY_A ); // phpcs:ignore
	$p    = get_post( $pid );
	$cur  = array_merge( $row, array( 'post_title' => $p->post_title, 'post_content' => $p->post_content ) );
	$skip = array( 'ID', 'post_parent', 'post_type', 'post_status', 'revision_ID', 'post_author', 'post_date', 'post_name', 'target', 'geodir_auto_save_post_error', 'tax_input', 'post_images', 'post_category', 'default_category' );
	$out  = array();
	foreach ( $data as $k => $nv ) {
		if ( in_array( $k, $skip, true ) || 0 === strpos( $k, '_' ) || ! array_key_exists( $k, $cur ) ) {
			continue;
		}
		$nv = is_array( $nv ) ? implode( ', ', $nv ) : (string) $nv;
		if ( trim( $nv ) !== trim( (string) $cur[ $k ] ) ) {
			$out[ $k ] = array( (string) $cur[ $k ], $nv );
		}
	}
	return $out;
}

function ukfd_claims_admin_page() {
	global $wpdb;
	$tab  = in_array( $_GET['tab'] ?? '', array( 'claims', 'edits', 'owners', 'done' ), true ) ? $_GET['tab'] : 'claims';
	$act  = esc_url( admin_url( 'admin-post.php' ) );
	$nf   = wp_nonce_field( 'ukfd_claim_decide', '_wpnonce', true, false );
	$nc   = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_claims_table() . " WHERE status = 'pending'" ); // phpcs:ignore
	$ne   = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_owner_edits_table() . " WHERE status = 'pending'" ); // phpcs:ignore
	echo '<div class="wrap ukfd-claims"><h1>Claims</h1>';
	if ( ! empty( $_GET['m'] ) ) {
		echo '<div class="notice notice-info"><p>' . esc_html( wp_unslash( $_GET['m'] ) ) . '</p></div>';
	}
	$smtp = function_exists( 'ukfd_smtp_ready' ) && ukfd_smtp_ready();
	echo '<form method="post" action="' . $act . '" style="background:#fff;border:1px solid #c3c4c7;padding:10px 16px;max-width:1100px">' . $nf . '<input type="hidden" name="action" value="ukfd_claims_toggle"><p><label><input type="checkbox" name="on" value="1"' . checked( (bool) get_option( 'ukfd_claims_enabled', false ), true, false ) . '> <b>Accept claims</b> (shows “Claim this listing” on venue pages)</label> <button class="button">Save</button><br>'
		. ( ukfd_claims_on() ? 'Claims are <b>open</b> to visitors.' : 'Claims are <b>hidden</b> from visitors' . ( $smtp ? '' : ': they only show once SMTP is set up under <a href="' . esc_url( admin_url( 'options-general.php?page=ukfd-newsletter' ) ) . '">Settings &rarr; Newsletter</a> and this box is ticked' ) . '.' ) . '</p></form>';
	if ( ! ukfd_claims_installed() ) {
		echo '<p><i>Claims have never been switched on, so there is nothing to review yet.</i></p></div>';
		return;
	}
	echo '<style>.ukfd-claims .uc{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #dba617;padding:12px 16px;margin:14px 0;max-width:1100px}.ukfd-claims .uc-g{display:grid;grid-template-columns:1fr 1fr;gap:18px}.ukfd-claims h3{margin:.2em 0 .5em}.ukfd-claims .hint{display:inline-block;margin:2px 6px 2px 0;padding:2px 8px;border-radius:10px;font-weight:600}.ukfd-claims .hint.ok{background:#d7f0dc;color:#145a2a}.ukfd-claims .hint.warn{background:#fcf0d0;color:#6b4b00}.ukfd-claims dt{font-weight:600;margin-top:6px}.ukfd-claims dd{margin:0}.ukfd-claims .acts{display:flex;gap:10px;align-items:flex-start;margin-top:12px;flex-wrap:wrap}.ukfd-claims .acts textarea{width:340px}.ukfd-claims table.diff td{vertical-align:top;max-width:420px;word-break:break-word}@media(max-width:900px){.ukfd-claims .uc-g{grid-template-columns:1fr}}</style>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( array( 'claims' => "Waiting ($nc)", 'edits' => "Owner changes ($ne)", 'owners' => 'Approved owners', 'done' => 'Decided' ) as $k => $l ) {
		echo '<a class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=ukfd-claims&tab=' . $k ) ) . '">' . esc_html( $l ) . '</a>';
	}
	echo '</nav>';
	if ( 'claims' === $tab || 'done' === $tab ) {
		echo '<p>Check each claim with the venue itself before approving: call the phone number or email the address on the venue’s <b>official website</b> (not the details the claimant gave). The hints are only hints. Nothing is ever approved automatically.</p>';
		$rows = $wpdb->get_results( 'SELECT * FROM ' . ukfd_claims_table() . ( 'claims' === $tab ? " WHERE status = 'pending' ORDER BY id ASC" : " WHERE status <> 'pending' ORDER BY id DESC LIMIT 100" ), ARRAY_A ); // phpcs:ignore
		if ( ! $rows ) {
			echo '<p><i>' . ( 'claims' === $tab ? 'No claims waiting.' : 'Nothing decided yet.' ) . '</i></p>';
		}
		foreach ( $rows as $c ) {
			$v   = ukfd_claim_venue( (int) $c['post_id'] );
			$web = (string) ( $v['website'] ?? '' );
			echo '<div class="uc" id="claim-' . (int) $c['id'] . '"><h3>#' . (int) $c['id'] . ' · <a href="' . esc_url( get_permalink( $c['post_id'] ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $c['post_id'] ) ) . '</a> <small>(' . esc_html( trim( ( $v['city'] ?? '' ) . ', ' . ( $v['county'] ?? '' ), ', ' ) ) . ')</small></h3>';
			foreach ( ukfd_claim_hints( $c, $v ) as $h ) {
				echo '<span class="hint ' . esc_attr( $h[0] ) . '">' . esc_html( $h[1] ) . '</span>';
			}
			echo '<div class="uc-g"><dl><dt>Venue’s official website</dt><dd>' . ( $web ? '<a href="' . esc_url( $web ) . '" target="_blank" rel="noopener">' . esc_html( $web ) . '</a> <code>' . esc_html( ukfd_reg_domain( (string) wp_parse_url( $web, PHP_URL_HOST ) ) ) . '</code>' : '<i>none on file</i>' ) . '</dd>'
				. '<dt>Venue email (on file)</dt><dd>' . ( ! empty( $v['email'] ) ? esc_html( $v['email'] ) . ' <code>' . esc_html( ukfd_email_domain( $v['email'] ) ) . '</code>' : '<i>none on file</i>' ) . '</dd>'
				. '<dt>Venue phone (on file)</dt><dd>' . ( ! empty( $v['phone'] ) ? esc_html( $v['phone'] ) : '<i>none on file</i>' ) . '</dd></dl>'
				. '<dl><dt>Claimant</dt><dd>' . esc_html( $c['name'] ) . ' · ' . esc_html( ukfd_claim_roles()[ $c['role'] ] ?? $c['role'] ) . '</dd>'
				. '<dt>Business email</dt><dd>' . esc_html( $c['email'] ) . ' <code>' . esc_html( ukfd_email_domain( $c['email'] ) ) . '</code></dd>'
				. '<dt>Phone</dt><dd>' . esc_html( $c['phone'] ) . '</dd>'
				. '<dt>How to confirm</dt><dd>' . nl2br( esc_html( $c['proof'] ) ) . '</dd>'
				. '<dt>Received</dt><dd>' . esc_html( get_date_from_gmt( $c['created_at'], 'j M Y, H:i' ) ) . '</dd></dl></div>';
			if ( 'pending' === $c['status'] ) {
				echo '<div class="acts"><form method="post" action="' . $act . '" onsubmit="return confirm(\'Approve this claim? Only do this if you have confirmed it with the venue.\')">' . $nf . '<input type="hidden" name="action" value="ukfd_claim_decide"><input type="hidden" name="id" value="' . (int) $c['id'] . '"><input type="hidden" name="do" value="approve"><label><input type="checkbox" required> I’ve confirmed this with the venue’s official contact details</label><br><button class="button button-primary">Approve</button></form>'
					. '<form method="post" action="' . $act . '">' . $nf . '<input type="hidden" name="action" value="ukfd_claim_decide"><input type="hidden" name="id" value="' . (int) $c['id'] . '"><input type="hidden" name="do" value="reject"><textarea name="note" rows="2" placeholder="Optional note to the claimant"></textarea><br><button class="button">Reject</button></form></div>';
			} else {
				$by = get_userdata( (int) $c['decided_by'] );
				echo '<p><b>' . esc_html( ucfirst( $c['status'] ) ) . '</b> ' . esc_html( get_date_from_gmt( (string) $c['decided_at'], 'j M Y, H:i' ) ) . ( $by ? ' by ' . esc_html( $by->display_name ) : '' ) . ( $c['admin_note'] ? ' · ' . esc_html( $c['admin_note'] ) : '' ) . '</p>';
			}
			echo '</div>';
		}
	} elseif ( 'edits' === $tab ) {
		echo '<p>Changes suggested by approved venue owners. Nothing is live until you apply it. Check against the venue’s official website as usual.</p>';
		$rows = $wpdb->get_results( 'SELECT * FROM ' . ukfd_owner_edits_table() . " WHERE status = 'pending' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore
		if ( ! $rows ) {
			echo '<p><i>No owner changes waiting.</i></p>';
		}
		foreach ( $rows as $e ) {
			$u = get_userdata( (int) $e['user_id'] );
			echo '<div class="uc"><h3>' . esc_html( get_the_title( $e['post_id'] ) ) . ' <small>by ' . esc_html( $u ? $u->display_name . ' (' . $u->user_email . ')' : '?' ) . ', ' . esc_html( get_date_from_gmt( $e['created_at'], 'j M Y, H:i' ) ) . '</small></h3>';
			$d = ukfd_claim_edit_diff( $e );
			if ( $d ) {
				echo '<table class="widefat striped diff"><thead><tr><th>Field</th><th>Now</th><th>Suggested</th></tr></thead><tbody>';
				foreach ( $d as $k => $pair ) {
					echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . nl2br( esc_html( wp_trim_words( $pair[0], 80 ) ) ) . '</td><td>' . nl2br( esc_html( wp_trim_words( $pair[1], 80 ) ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
			} else {
				echo '<p><i>No field differences found.</i></p>';
			}
			echo '<div class="acts"><form method="post" action="' . $act . '" onsubmit="return confirm(\'Apply these changes to the live listing?\')">' . $nf . '<input type="hidden" name="action" value="ukfd_claim_decide"><input type="hidden" name="id" value="' . (int) $e['id'] . '"><input type="hidden" name="do" value="edit_apply"><button class="button button-primary">Apply changes</button></form>'
				. '<form method="post" action="' . $act . '">' . $nf . '<input type="hidden" name="action" value="ukfd_claim_decide"><input type="hidden" name="id" value="' . (int) $e['id'] . '"><input type="hidden" name="do" value="edit_discard"><button class="button">Discard</button></form></div></div>';
		}
	} else {
		$rows = $wpdb->get_results( "SELECT post_id, meta_value AS uid FROM {$wpdb->postmeta} WHERE meta_key = '_ukfd_owner_id' ORDER BY post_id", ARRAY_A );
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Venue</th><th>Owner</th><th></th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="3"><i>No approved owners yet.</i></td></tr>';
		}
		foreach ( $rows as $r ) {
			$u = get_userdata( (int) $r['uid'] );
			echo '<tr><td><a href="' . esc_url( get_permalink( $r['post_id'] ) ) . '">' . esc_html( get_the_title( $r['post_id'] ) ) . '</a></td><td>' . esc_html( $u ? $u->display_name . ' (' . $u->user_email . ')' : '#' . $r['uid'] ) . '</td><td><form method="post" action="' . $act . '" onsubmit="return confirm(\'Remove this owner?\')">' . $nf . '<input type="hidden" name="action" value="ukfd_claim_unown"><input type="hidden" name="pid" value="' . (int) $r['post_id'] . '"><button class="button-link-delete button-link">Remove owner</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

/* ideas-1101: "Verified by venue" tick. Shown only when the site flag ukfd_claim_tick_on is 1 (off by default; no UI
   switch yet, Damon to decide) AND an admin has approved a claim for the venue (_ukfd_owner_id set by ukfd_claim_decide). */
function ukfd_verified_tick( $post_id ) {
	if ( ! get_option( 'ukfd_claim_tick_on', 0 ) || ! ukfd_venue_claimed( $post_id ) ) {
		return '';
	}
	return '<p class="uf-vtick"><span aria-hidden="true">&#10004;</span> Verified by venue</p>';
}

/* release 1.6.62 (REVIEW M3): the "Verified by venue" promise is only shown while the tick itself is switched on. */
function ukfd_tick_promise_li() {
	return get_option( 'ukfd_claim_tick_on', 0 ) ? '<li>Once approved, your listing shows a <b>Verified by venue</b> tick.</li>' : '';
}
