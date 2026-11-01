<?php
/**
 * 1.6.57 Form fixes.
 * - New venue reviews email the admin a moderation notice (venue name + approve link). Skipped when
 *   GeoDirectory's own "admin_moderate_comment" email is switched on, so nobody gets two.
 * - Password reset emails link to our styled sign-in page (?rp=1); core key + login checks are kept
 *   (check_password_reset_key / reset_password). Old wp-login.php reset links are sent there too.
 * - Emails greet people by first name / display name, never the email-derived username.
 * - New accounts get a random "angler-xxxxxxxx" username, not one built from the email address.
 *   Existing usernames are never changed; people sign in with their email address anyway.
 */
defined( 'ABSPATH' ) || exit;

/** Friendly name for emails: first name, then display name, then "there". Never the login. */
function ukfd_greet_name( $user ) {
	if ( ! $user instanceof WP_User ) {
		return 'there';
	}
	$first = trim( (string) $user->first_name );
	$first = '' !== $first ? preg_split( '/\s+/', $first )[0] : ''; // registration stores the full name here; greet by the first word
	foreach ( array( $first, $user->display_name ) as $n ) {
		$n = trim( (string) $n );
		if ( '' !== $n && $n !== $user->user_login && ! is_email( $n ) ) {
			return $n;
		}
	}
	return 'there';
}

/** Our reset page link. */
function ukfd_reset_url( $login, $key ) {
	return ukfd_acct_url( 'signin', array( 'rp' => 1, 'login' => rawurlencode( $login ), 'key' => rawurlencode( $key ) ) );
}

/* ---------------- Reset email ---------------- */
add_filter( 'retrieve_password_title', function () {
	return 'Reset your ' . ukfd_site_name() . ' password';
} );
add_filter( 'retrieve_password_message', function ( $message, $key, $login, $user ) {
	return "Hello " . ukfd_greet_name( $user ) . ",\n\n"
		. "Someone asked to reset the password for the " . ukfd_site_name() . " account that uses this email address.\n\n"
		. "To choose a new password, open this link:\n\n" . ukfd_reset_url( $login, $key ) . "\n\n"
		. "The link works for 24 hours and can only be used once. If you didn't ask for this, ignore this email and nothing will change.\n\n"
		. "– " . ukfd_site_name() . "\n" . home_url( '/' ) . "\n";
}, 10, 4 );

/* Core emails that use ###USERNAME### or the login: use the friendly name instead. */
foreach ( array( 'password_change_email', 'email_change_email' ) as $f ) {
	add_filter( $f, function ( $mail, $user ) {
		$u = get_userdata( (int) ( $user['ID'] ?? 0 ) );
		if ( $u ) {
			$mail['message'] = str_replace( '###USERNAME###', ukfd_greet_name( $u ), $mail['message'] );
		}
		return $mail;
	}, 10, 2 );
}
add_filter( 'wp_password_change_notification_email', function ( $mail, $user ) {
	$mail['message'] = sprintf( "Password changed for %s (%s) on %s.\n", ukfd_greet_name( $user ), $user->user_email, ukfd_site_name() );
	return $mail;
}, 10, 2 );
add_filter( 'wp_new_user_notification_email', function ( $mail, $user ) {
	$mail['message'] = str_replace( $user->user_login, ukfd_greet_name( $user ), $mail['message'] );
	return $mail;
}, 10, 2 );

/* ---------------- Old wp-login.php reset links -> our page ---------------- */
add_action( 'login_init', function () {
	$a = $_REQUEST['action'] ?? '';
	if ( in_array( $a, array( 'rp', 'resetpass' ), true ) && 'GET' === $_SERVER['REQUEST_METHOD'] && ! empty( $_GET['key'] ) && ! empty( $_GET['login'] ) ) {
		wp_safe_redirect( ukfd_reset_url( wp_unslash( $_GET['login'] ), wp_unslash( $_GET['key'] ) ) );
		exit;
	}
}, 5 );

/* Keep the reset key out of Referer headers and caches. */
add_action( 'template_redirect', function () {
	if ( ! empty( $_GET['rp'] ) && function_exists( 'ukfd_is_acct_page' ) && ukfd_is_acct_page( 'signin' ) ) {
		header( 'Referrer-Policy: no-referrer' );
		nocache_headers();
	}
}, 1 );

/** The reset page body (inside ukfd_acct_shell). */
function ukfd_render_resetpass() {
	$login = sanitize_user( wp_unslash( $_REQUEST['login'] ?? '' ) );
	$key   = preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_REQUEST['key'] ?? '' ) );
	$user  = ( $login && $key ) ? check_password_reset_key( $key, $login ) : new WP_Error( 'invalid_key' );
	if ( is_wp_error( $user ) ) {
		$h = ukfd_notice( 'err', 'That reset link is not valid or has run out. Links work for 24 hours and only once.' )
			. '<p class="uf-aalt"><a class="uf-btn green" href="' . esc_url( wp_lostpassword_url() ) . '">Send a new reset link</a></p>';
		return ukfd_acct_shell( 'Choose a new password', $h, 'is-signin' );
	}
	$h = ukfd_form_errors( 'resetpass' )
		. '<p class="uf-lead">Hello ' . esc_html( ukfd_greet_name( $user ) ) . '. Choose a new password for your account.</p>'
		. '<form class="uf-acard uf-aform" method="post" action="' . esc_url( ukfd_acct_url( 'signin', array( 'rp' => 1 ) ) ) . '" novalidate>'
		. '<input type="hidden" name="ukfd_form" value="resetpass">' . wp_nonce_field( 'ukfd_resetpass', '_ukfd', false, false )
		. '<input type="hidden" name="login" value="' . esc_attr( $login ) . '"><input type="hidden" name="key" value="' . esc_attr( $key ) . '">'
		. '<input type="text" name="username" value="' . esc_attr( $user->user_email ) . '" autocomplete="username" hidden>'
		. ukfd_field( 'pass1', 'New password', 'password', '', 'required minlength="' . UKFD_PW_MIN . '" autocomplete="new-password"', 'At least ' . UKFD_PW_MIN . ' characters.' )
		. ukfd_field( 'pass2', 'Type it again', 'password', '', 'required minlength="' . UKFD_PW_MIN . '" autocomplete="new-password"' )
		. '<button type="submit" class="uf-btn green uf-abig">Save new password</button></form>'
		. '<p class="uf-aalt"><a href="' . esc_url( ukfd_acct_url( 'signin' ) ) . '">Back to sign in</a></p>';
	return ukfd_acct_shell( 'Choose a new password', $h, 'is-signin' );
}

/** POST handler, called from the account form switch. Returns only on error (page re-renders). */
function ukfd_handle_resetpass( $P ) {
	$login = sanitize_user( (string) ( $P['login'] ?? '' ) );
	$key   = preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $P['key'] ?? '' ) );
	$user  = ( $login && $key ) ? check_password_reset_key( $key, $login ) : new WP_Error( 'invalid_key' );
	if ( is_wp_error( $user ) ) {
		wp_safe_redirect( ukfd_acct_url( 'signin', array( 'msg' => 'badlink' ) ) );
		exit;
	}
	$_REQUEST['login'] = $login;
	$_REQUEST['key']   = $key;
	$p1 = (string) ( $P['pass1'] ?? '' );
	$p2 = (string) ( $P['pass2'] ?? '' );
	if ( strlen( $p1 ) < UKFD_PW_MIN ) {
		ukfd_err( 'resetpass', 'Please choose a password of at least ' . UKFD_PW_MIN . ' characters.' );
		return;
	}
	if ( $p1 !== $p2 ) {
		ukfd_err( 'resetpass', 'The two passwords do not match.' );
		return;
	}
	$errors = new WP_Error();
	do_action( 'validate_password_reset', $errors, $user ); // core hook, as wp-login.php does
	if ( $errors->has_errors() ) {
		ukfd_err( 'resetpass', wp_strip_all_tags( $errors->get_error_message() ) );
		return;
	}
	reset_password( $user, $p1 ); // core: sets password, clears the key, fires after_password_reset
	wp_safe_redirect( ukfd_acct_url( 'signin', array( 'msg' => 'resetdone' ) ) );
	exit;
}

/* ---------------- New usernames: random, not from the email ---------------- */
function ukfd_new_login() {
	do {
		$l = 'angler-' . strtolower( wp_generate_password( 8, false ) );
	} while ( username_exists( $l ) );
	return $l;
}

/* ---------------- Review moderation notice ---------------- */
add_action( 'comment_post', function ( $cid, $approved ) {
	if ( 0 !== $approved && '0' !== $approved ) {
		return; // approved straight away, or spam/trash
	}
	$c = get_comment( $cid );
	if ( ! $c || 'gd_place' !== get_post_type( $c->comment_post_ID ) || ! empty( $c->comment_type ) && 'review' !== $c->comment_type && 'comment' !== $c->comment_type ) {
		return;
	}
	if ( class_exists( 'GeoDir_Email' ) && GeoDir_Email::is_email_enabled( 'admin_moderate_comment' ) ) {
		return; // GeoDirectory's own notice is on; don't send two
	}
	$venue  = wp_specialchars_decode( get_the_title( $c->comment_post_ID ), ENT_QUOTES );
	$rating = function_exists( 'geodir_get_comment_rating' ) ? (int) geodir_get_comment_rating( $cid ) : 0;
	$to     = function_exists( 'ukfd_report_recipient' ) ? ukfd_report_recipient() : get_option( 'admin_email' );
	$body   = "A new review is waiting for approval.\n\n"
		. "Venue: {$venue}\n" . get_permalink( $c->comment_post_ID ) . "\n\n"
		. 'From: ' . $c->comment_author . "\n"
		. ( $rating ? "Rating: {$rating} out of 5\n" : '' )
		. "\n\"" . wp_trim_words( wp_strip_all_tags( $c->comment_content ), 80 ) . "\"\n\n"
		. 'Approve it: ' . admin_url( 'comment.php?action=approve&c=' . $cid ) . "\n"
		. 'Bin it: ' . admin_url( 'comment.php?action=trash&c=' . $cid ) . "\n"
		. 'All reviews waiting: ' . admin_url( 'edit-comments.php?comment_status=moderated' ) . "\n\n"
		. "Nothing is shown on the site until you approve it.\n";
	wp_mail( $to, '[' . ukfd_site_name() . '] New review to approve: ' . $venue, $body );
}, 20, 2 );
