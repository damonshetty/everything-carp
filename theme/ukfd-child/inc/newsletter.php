<?php
/**
 * 1.5.81 NEWSLETTER (Damon 13 Oct 2026: "newsletter is a must").
 *
 * - Sign-up box on the homepage (after Recently checked) and a compact one in the footer.
 *   Unticked opt-in checkbox (UK GDPR / PECR consent), privacy line, honeypot + minimum fill time, rate limit per IP.
 * - Double opt-in: sign-ups are stored "pending" in {prefix}ukfd_newsletter; a confirmation email with a one-time
 *   link turns them "confirmed". Every email carries an unsubscribe link. Only confirmed addresses are exported.
 * - Settings > Newsletter: SMTP settings (host, port, encryption, user, from), subscriber list, CSV export for
 *   MailerLite / Brevo, "send confirmation emails to pending sign-ups".
 * - No secrets in the database: the SMTP password is read only from the constant UKFD_SMTP_PASS in wp-config.php.
 *   Until SMTP is configured nothing is mailed (sign-ups wait as pending) and admins see a notice saying so.
 */
defined( 'ABSPATH' ) || exit;

define( 'UKFD_NL_DB', 2 ); // 2 (1.6.61): consent_version column
/* 1.6.61: bump UKFD_NL_CONSENT_VER whenever the wording below changes (v1 = wording used since 1.5.81, 13 Oct 2026). */
define( 'UKFD_NL_CONSENT_VER', 'v1' );
define( 'UKFD_NL_CONSENT', 'Yes, email me the Everything Carp newsletter: new venues, guides and news. I can unsubscribe at any time.' );

function ukfd_nl_table() {
	global $wpdb;
	return $wpdb->prefix . 'ukfd_newsletter';
}

/** Create / upgrade the table (admin only, once per schema version). */
add_action( 'admin_init', 'ukfd_nl_install' );
add_action( 'init', 'ukfd_nl_install', 20 ); // 1.6.61: a sign-up before any admin visit still gets the new column
function ukfd_nl_install() {
	if ( (int) get_option( 'ukfd_nl_db' ) >= UKFD_NL_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . ukfd_nl_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		email varchar(190) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		token char(40) NOT NULL,
		source varchar(20) NOT NULL DEFAULT '',
		consent_text varchar(255) NOT NULL DEFAULT '',
		consent_version varchar(20) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		confirm_sent_at datetime NULL DEFAULT NULL,
		confirmed_at datetime NULL DEFAULT NULL,
		unsubscribed_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY email (email),
		KEY status (status)
	) " . $wpdb->get_charset_collate() . ';' );
	// 1.6.61: rows signed up with the v1 wording get "v1"; any other wording stays blank (unknown version).
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . ukfd_nl_table() . " SET consent_version = 'v1' WHERE consent_version = '' AND consent_text = %s", UKFD_NL_CONSENT ) ); // phpcs:ignore
	update_option( 'ukfd_nl_db', UKFD_NL_DB, false );
}

/* ---------------- SMTP (wp_mail) ---------------- */
function ukfd_smtp_opts() {
	return wp_parse_args( (array) get_option( 'ukfd_smtp', array() ), array( 'host' => '', 'port' => '587', 'secure' => 'tls', 'user' => '', 'from' => '', 'from_name' => 'Everything Carp' ) );
}
/** True when wp_mail can really send: host + from address set, and a password constant when a user name is set. */
function ukfd_smtp_ready() {
	$o = ukfd_smtp_opts();
	return '' !== $o['host'] && is_email( $o['from'] ) && ( '' === $o['user'] || ( defined( 'UKFD_SMTP_PASS' ) && '' !== (string) UKFD_SMTP_PASS ) );
}
add_action( 'phpmailer_init', function ( $m ) {
	if ( ! ukfd_smtp_ready() ) {
		return;
	}
	$o = ukfd_smtp_opts();
	$m->isSMTP();
	$m->Host       = $o['host'];
	$m->Port       = (int) $o['port'];
	$m->SMTPSecure = in_array( $o['secure'], array( 'tls', 'ssl' ), true ) ? $o['secure'] : '';
	$m->SMTPAutoTLS = 'none' !== $o['secure'];
	if ( '' !== $o['user'] ) {
		$m->SMTPAuth = true;
		$m->Username = $o['user'];
		$m->Password = (string) UKFD_SMTP_PASS;
	}
	$m->setFrom( $o['from'], $o['from_name'], false );
} );
add_filter( 'wp_mail_from', function ( $v ) { $o = ukfd_smtp_opts(); return is_email( $o['from'] ) ? $o['from'] : $v; } );
add_filter( 'wp_mail_from_name', function ( $v ) { $o = ukfd_smtp_opts(); return '' !== $o['from_name'] ? $o['from_name'] : $v; } );

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ukfd_smtp_ready() ) {
		return;
	}
	global $wpdb;
	$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ukfd_nl_table() . " WHERE status = 'pending'" ); // phpcs:ignore
	printf(
		'<div class="notice notice-warning"><p><b>Email is not set up yet.</b> Newsletter confirmation emails (and password resets) are not being sent until SMTP is configured under <a href="%s">Settings &rarr; Newsletter</a>.%s</p></div>',
		esc_url( admin_url( 'options-general.php?page=ukfd-newsletter' ) ),
		$n ? ' ' . esc_html( sprintf( '%d sign-up%s waiting for a confirmation email.', $n, 1 === $n ? ' is' : 's are' ) ) : ''
	);
} );

/* ---------------- Front end ---------------- */
/** 1.5.82: the public sign-up boxes show only when switched on (Settings > Newsletter, off by default) AND SMTP is ready. */
function ukfd_nl_public() {
	return (bool) apply_filters( 'ukfd_nl_public', (bool) get_option( 'ukfd_nl_enabled', false ) && ukfd_smtp_ready() ); // 1.6.37: filter for the local mockup only
}
function ukfd_nl_form( $where = 'home' ) {
	$msgs = array(
		'ok'        => 'Thanks! Check your inbox for an email from us and click the link to confirm your sign-up.',
		'confirmed' => 'You’re subscribed. Thanks for confirming your email.',
		'unsub'     => 'You’ve been unsubscribed and won’t get any more newsletters.',
		'email'     => 'Please enter a valid email address.',
		'consent'   => 'Please tick the box to say you’d like the newsletter.',
		'slow'      => 'Too many tries. Please wait a while and try again.',
		'bad'       => 'That link has expired or was already used.',
	);
	$st   = isset( $_GET['uf_nl'] ) ? sanitize_key( $_GET['uf_nl'] ) : '';
	$show = isset( $msgs[ $st ] ) && ( ( $_GET['uf_nlw'] ?? 'home' ) === $where );
	$id   = 'uf-nl-' . $where;
	$ppu   = ukfd_page_url_if_live( 'privacy-policy' ); // 1.5.90
	$plink = $ppu ? '<a href="' . esc_url( $ppu ) . '">privacy notice</a>' : 'privacy notice';
	ob_start();
	?>
<form class="uf-nl-form" id="<?php echo esc_attr( $id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ukfd_nl_subscribe">
	<input type="hidden" name="uf_nlw" value="<?php echo esc_attr( $where ); ?>">
	<input type="hidden" name="uf_nlt" value="<?php echo esc_attr( time() ); ?>">
	<div class="uf-nl-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="uf_website" tabindex="-1" autocomplete="off"></label></div>
	<?php if ( $show ) : ?><p class="uf-nl-msg <?php echo in_array( $st, array( 'ok', 'confirmed', 'unsub' ), true ) ? 'good' : 'bad'; ?>" role="status"><?php echo esc_html( $msgs[ $st ] ); ?></p><?php endif; ?>
	<div class="uf-nl-row">
		<label class="uf-sr" for="<?php echo esc_attr( $id ); ?>-e">Email address</label>
		<input type="email" id="<?php echo esc_attr( $id ); ?>-e" name="uf_email" required autocomplete="email" placeholder="Your email address" maxlength="190">
		<button type="submit" class="uf-btn-gold">Sign up</button>
	</div>
	<label class="uf-nl-ok"><input type="checkbox" name="uf_consent" value="1" required> <?php echo esc_html( UKFD_NL_CONSENT ); ?></label>
	<p class="uf-nl-priv">We’ll send you an email to confirm first. We only use your email for the newsletter and never share or sell it. See our <?php echo $plink; // phpcs:ignore ?>.</p>
</form>
	<?php
	return ob_get_clean();
}

function ukfd_render_home_newsletter() {
	if ( ! ukfd_nl_public() ) {
		return '';
	}
	return '<section class="uf-sec uf-nl" id="uf-nl" aria-labelledby="uf-nl-h"><div class="uf-wrap"><div class="uf-nl-box">'
		. '<div class="uf-nl-txt"><h2 id="uf-nl-h">Get the Everything Carp newsletter</h2><p>New venues, lodge and night-fishing guides and news from the bank, straight to your inbox. Free, and no spam.</p></div>'
		. ukfd_nl_form( 'home' ) . '</div></div></section>';
}
/** Homepage: straight after Recently checked, without editing the stored homepage content (code-only deploy). */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'ukfd/home-recent' !== ( $block['blockName'] ?? '' ) || ! ukfd_is_venues_page() ) {
		return $html;
	}
	return $html . ukfd_render_home_newsletter();
}, 10, 2 );

/* ---------------- Sign-up handling ---------------- */
function ukfd_nl_back( $st, $where ) {
	$ref = wp_get_referer();
	$url = $ref && wp_validate_redirect( $ref, false ) ? $ref : home_url( '/' );
	$url = remove_query_arg( array( 'uf_nl', 'uf_nlw' ), $url );
	wp_safe_redirect( add_query_arg( array( 'uf_nl' => $st, 'uf_nlw' => $where ), $url ) . '#uf-nl-' . $where, 303 );
	exit;
}
function ukfd_nl_ip_key() {
	return 'ukfd_nl_rl_' . substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt( 'nonce' ) ), 0, 20 ); // hashed, never stored
}
add_action( 'admin_post_nopriv_ukfd_nl_subscribe', 'ukfd_nl_subscribe' );
add_action( 'admin_post_ukfd_nl_subscribe', 'ukfd_nl_subscribe' );
function ukfd_nl_subscribe() {
	global $wpdb;
	$where = in_array( ( $_POST['uf_nlw'] ?? '' ), array( 'footer', 'venue', 'guide' ), true ) ? $_POST['uf_nlw'] : 'home'; // 1.6.37: venue + guide boxes
	// Honeypot or filled in faster than a person could: pretend it worked, store nothing.
	$t = (int) ( $_POST['uf_nlt'] ?? 0 );
	if ( '' !== trim( (string) ( $_POST['uf_website'] ?? '' ) ) || ( $t && time() - $t < 3 ) ) {
		ukfd_nl_back( 'ok', $where );
	}
	$rk = ukfd_nl_ip_key();
	$rn = (int) get_transient( $rk );
	if ( $rn >= 5 ) { // 5 sign-up attempts per IP per hour
		ukfd_nl_back( 'slow', $where );
	}
	set_transient( $rk, $rn + 1, HOUR_IN_SECONDS );
	$email = strtolower( sanitize_email( wp_unslash( $_POST['uf_email'] ?? '' ) ) );
	if ( ! is_email( $email ) ) {
		ukfd_nl_back( 'email', $where );
	}
	if ( empty( $_POST['uf_consent'] ) ) {
		ukfd_nl_back( 'consent', $where );
	}
	ukfd_nl_install();
	$T   = ukfd_nl_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$T} WHERE email = %s", $email ), ARRAY_A ); // phpcs:ignore
	$now = current_time( 'mysql', true );
	if ( $row && 'confirmed' === $row['status'] ) {
		ukfd_nl_back( 'ok', $where ); // same answer either way: don't reveal who is subscribed
	}
	$token = bin2hex( random_bytes( 20 ) );
	$data  = array( 'email' => $email, 'status' => 'pending', 'token' => $token, 'source' => $where, 'consent_text' => UKFD_NL_CONSENT, 'consent_version' => UKFD_NL_CONSENT_VER, 'created_at' => $now, 'unsubscribed_at' => null, 'confirmed_at' => null );
	if ( $row ) {
		// Re-sign-up: at most one confirmation email per address every 10 minutes.
		if ( $row['confirm_sent_at'] && strtotime( $row['confirm_sent_at'] . ' UTC' ) > time() - 600 ) {
			ukfd_nl_back( 'ok', $where );
		}
		$wpdb->update( $T, $data, array( 'id' => $row['id'] ) );
	} else {
		$wpdb->insert( $T, $data );
	}
	ukfd_nl_send_confirm( $email );
	ukfd_nl_back( 'ok', $where );
}

/** Send (or skip, when SMTP is not configured) the confirmation email. True when wp_mail accepted it. */
function ukfd_nl_send_confirm( $email ) {
	global $wpdb;
	if ( ! ukfd_smtp_ready() ) {
		return false; // stays pending; Settings > Newsletter can send later
	}
	$T   = ukfd_nl_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$T} WHERE email = %s AND status = 'pending'", $email ), ARRAY_A ); // phpcs:ignore
	if ( ! $row ) {
		return false;
	}
	$c    = add_query_arg( 'uf_nl_confirm', $row['token'], home_url( '/' ) );
	$u    = add_query_arg( 'uf_nl_unsub', $row['token'], home_url( '/' ) );
	$body = "Hello,\n\nPlease confirm you'd like the Everything Carp newsletter by opening this link:\n\n{$c}\n\n"
		. "If you didn't sign up, ignore this email and you won't hear from us again.\n\nTo remove your address at any time: {$u}\n\nEverything Carp\n" . home_url( '/' ) . "\n";
	$ok   = wp_mail( $email, 'Please confirm your Everything Carp newsletter sign-up', $body );
	if ( $ok ) {
		$wpdb->update( $T, array( 'confirm_sent_at' => current_time( 'mysql', true ) ), array( 'id' => $row['id'] ) );
	}
	return $ok;
}

/** Confirm / unsubscribe links (?uf_nl_confirm=token, ?uf_nl_unsub=token). */
add_action( 'template_redirect', function () {
	foreach ( array( 'uf_nl_confirm' => 'confirmed', 'uf_nl_unsub' => 'unsub' ) as $q => $st ) {
		if ( empty( $_GET[ $q ] ) ) {
			continue;
		}
		global $wpdb;
		$tok = preg_replace( '/[^a-f0-9]/', '', (string) $_GET[ $q ] );
		$T   = ukfd_nl_table();
		$row = 40 === strlen( $tok ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$T} WHERE token = %s", $tok ), ARRAY_A ) : null; // phpcs:ignore
		$res = 'bad';
		if ( $row && 'uf_nl_confirm' === $q && 'pending' === $row['status'] && strtotime( $row['created_at'] . ' UTC' ) > time() - 14 * DAY_IN_SECONDS ) {
			$wpdb->update( $T, array( 'status' => 'confirmed', 'confirmed_at' => current_time( 'mysql', true ) ), array( 'id' => $row['id'] ) );
			$res = $st;
		} elseif ( $row && 'uf_nl_confirm' === $q && 'confirmed' === $row['status'] ) {
			$res = $st;
		} elseif ( $row && 'uf_nl_unsub' === $q ) {
			$wpdb->update( $T, array( 'status' => 'unsubscribed', 'unsubscribed_at' => current_time( 'mysql', true ) ), array( 'id' => $row['id'] ) );
			$res = $st;
		}
		nocache_headers();
		wp_safe_redirect( add_query_arg( array( 'uf_nl' => $res, 'uf_nlw' => 'home' ), home_url( '/' ) ) . '#uf-nl-home', 303 );
		exit;
	}
} );

/* ---------------- Settings > Newsletter ---------------- */
add_action( 'admin_menu', function () {
	add_options_page( 'Newsletter', 'Newsletter', 'manage_options', 'ukfd-newsletter', 'ukfd_nl_admin_page' );
} );

add_action( 'admin_post_ukfd_nl_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'ukfd_nl_admin' );
	global $wpdb;
	$T  = ukfd_nl_table();
	$do = sanitize_key( $_POST['do'] ?? $_GET['do'] ?? '' );
	$m  = '';
	if ( 'show' === $do ) {
		update_option( 'ukfd_nl_enabled', ! empty( $_POST['on'] ) ? 1 : 0, false );
		$m = 'saved';
	} elseif ( 'smtp' === $do ) {
		$sec = sanitize_key( $_POST['secure'] ?? 'tls' );
		update_option( 'ukfd_smtp', array(
			'host'      => sanitize_text_field( wp_unslash( $_POST['host'] ?? '' ) ),
			'port'      => (string) max( 0, min( 65535, (int) ( $_POST['port'] ?? 587 ) ) ),
			'secure'    => in_array( $sec, array( 'tls', 'ssl', 'none' ), true ) ? $sec : 'tls',
			'user'      => sanitize_text_field( wp_unslash( $_POST['user'] ?? '' ) ),
			'from'      => sanitize_email( wp_unslash( $_POST['from'] ?? '' ) ),
			'from_name' => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ),
		), false );
		$m = 'saved';
	} elseif ( 'test' === $do ) {
		$to = wp_get_current_user()->user_email;
		$m  = ukfd_smtp_ready() && wp_mail( $to, 'Everything Carp test email', "SMTP is working.\n" ) ? 'testok' : 'testfail';
	} elseif ( 'send' === $do ) {
		$n = 0;
		foreach ( $wpdb->get_col( "SELECT email FROM {$T} WHERE status = 'pending' AND confirm_sent_at IS NULL LIMIT 200" ) as $e ) { // phpcs:ignore
			$n += ukfd_nl_send_confirm( $e ) ? 1 : 0;
		}
		$m = 'sent' . $n;
	} elseif ( 'delete' === $do ) {
		$wpdb->delete( $T, array( 'id' => (int) ( $_POST['id'] ?? 0 ) ) );
		$m = 'deleted';
	} elseif ( 'export' === $do ) {
		$st   = in_array( $_GET['status'] ?? '', array( 'pending', 'unsubscribed', 'all' ), true ) ? $_GET['status'] : 'confirmed';
		$rows = $wpdb->get_results( 'all' === $st ? "SELECT * FROM {$T} ORDER BY id" : $wpdb->prepare( "SELECT * FROM {$T} WHERE status = %s ORDER BY id", $st ), ARRAY_A ); // phpcs:ignore
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="everything-carp-newsletter-' . $st . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$o = fopen( 'php://output', 'w' );
		fputcsv( $o, array( 'email', 'status', 'signed_up_utc', 'confirmed_utc', 'unsubscribed_utc', 'source', 'consent', 'consent_version' ) ); // "email" column: MailerLite and Brevo map it automatically
		foreach ( $rows as $r ) {
			fputcsv( $o, array( $r['email'], $r['status'], $r['created_at'], $r['confirmed_at'], $r['unsubscribed_at'], $r['source'], $r['consent_text'], $r['consent_version'] ?? '' ) );
		}
		fclose( $o );
		exit;
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=ukfd-newsletter&m=' . $m ) );
	exit;
} );

function ukfd_nl_admin_page() {
	global $wpdb;
	ukfd_nl_install();
	$T    = ukfd_nl_table();
	$o    = ukfd_smtp_opts();
	$cnt  = array_column( $wpdb->get_results( "SELECT status, COUNT(*) n FROM {$T} GROUP BY status", ARRAY_A ), 'n', 'status' ); // phpcs:ignore
	$st   = in_array( $_GET['status'] ?? '', array( 'confirmed', 'pending', 'unsubscribed' ), true ) ? $_GET['status'] : '';
	$rows = $wpdb->get_results( $st ? $wpdb->prepare( "SELECT * FROM {$T} WHERE status = %s ORDER BY id DESC LIMIT 500", $st ) : "SELECT * FROM {$T} ORDER BY id DESC LIMIT 500", ARRAY_A ); // phpcs:ignore
	$act  = admin_url( 'admin-post.php' );
	$nf   = wp_nonce_field( 'ukfd_nl_admin', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="ukfd_nl_admin">';
	$msgs = array( 'saved' => 'SMTP settings saved.', 'testok' => 'Test email sent to your admin address.', 'testfail' => 'Test email failed. Check the SMTP settings and UKFD_SMTP_PASS.', 'deleted' => 'Subscriber deleted.' );
	$m    = sanitize_key( $_GET['m'] ?? '' );
	if ( 0 === strpos( $m, 'sent' ) ) {
		$msgs[ $m ] = (int) substr( $m, 4 ) . ' confirmation email(s) sent.';
	}
	$exp = function ( $s ) { return esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ukfd_nl_admin&do=export&status=' . $s ), 'ukfd_nl_admin' ) ); };
	?>
<div class="wrap">
	<h1>Newsletter</h1>
	<?php if ( isset( $msgs[ $m ] ) ) : ?><div class="notice notice-info"><p><?php echo esc_html( $msgs[ $m ] ); ?></p></div><?php endif; ?>
	<p>Sign-ups from the homepage and footer box. People get a confirmation email and only count once they click the link (double opt-in). Export confirmed subscribers to CSV and import them into MailerLite or Brevo.</p>
	<form method="post" action="<?php echo esc_url( $act ); ?>"><?php echo $nf; // phpcs:ignore ?><input type="hidden" name="do" value="show">
	<p><label><input type="checkbox" name="on" value="1" <?php checked( (bool) get_option( 'ukfd_nl_enabled', false ) ); ?>> <b>Show the sign-up box on the website</b> (homepage and footer)</label> <button class="button">Save</button><br>
	<?php echo ukfd_nl_public() ? 'The sign-up boxes are <b>showing</b>.' : 'The sign-up boxes are <b>hidden</b>' . ( ukfd_smtp_ready() ? '.' : ': they only show once SMTP below is set up <i>and</i> this box is ticked.' ); ?></p></form>
	<p><b><?php echo (int) ( $cnt['confirmed'] ?? 0 ); ?></b> confirmed · <b><?php echo (int) ( $cnt['pending'] ?? 0 ); ?></b> waiting to confirm · <b><?php echo (int) ( $cnt['unsubscribed'] ?? 0 ); ?></b> unsubscribed</p>
	<p>
		<a class="button button-primary" href="<?php echo $exp( 'confirmed' ); // phpcs:ignore ?>">Export confirmed (CSV)</a>
		<a class="button" href="<?php echo $exp( 'unsubscribed' ); // phpcs:ignore ?>">Export unsubscribed (CSV, to suppress)</a>
		<a class="button" href="<?php echo $exp( 'all' ); // phpcs:ignore ?>">Export all</a>
	</p>
	<form method="post" action="<?php echo esc_url( $act ); ?>" style="display:inline"><?php echo $nf; // phpcs:ignore ?><input type="hidden" name="do" value="send"><button class="button" <?php disabled( ! ukfd_smtp_ready() ); ?>>Send confirmation emails to pending sign-ups</button></form>

	<h2>Subscribers</h2>
	<p><a href="?page=ukfd-newsletter">All</a> | <a href="?page=ukfd-newsletter&status=confirmed">Confirmed</a> | <a href="?page=ukfd-newsletter&status=pending">Pending</a> | <a href="?page=ukfd-newsletter&status=unsubscribed">Unsubscribed</a></p>
	<table class="widefat striped"><thead><tr><th>Email</th><th>Status</th><th>Signed up (UTC)</th><th>Confirmed (UTC)</th><th>Confirmation email</th><th>From</th><th></th></tr></thead><tbody>
	<?php if ( ! $rows ) : ?><tr><td colspan="7">No sign-ups yet.</td></tr><?php endif; ?>
	<?php foreach ( $rows as $r ) : ?>
		<tr><td><?php echo esc_html( $r['email'] ); ?></td><td><?php echo esc_html( $r['status'] ); ?></td><td><?php echo esc_html( $r['created_at'] ); ?></td><td><?php echo esc_html( (string) $r['confirmed_at'] ); ?></td><td><?php echo esc_html( $r['confirm_sent_at'] ? 'sent ' . $r['confirm_sent_at'] : ( 'pending' === $r['status'] ? 'not sent yet' : '' ) ); ?></td><td><?php echo esc_html( $r['source'] ); ?></td>
		<td><form method="post" action="<?php echo esc_url( $act ); ?>" onsubmit="return confirm('Delete this subscriber for good?')"><?php echo $nf; // phpcs:ignore ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="button-link-delete button-link">Delete</button></form></td></tr>
	<?php endforeach; ?>
	</tbody></table>

	<h2>Email sending (SMTP)</h2>
	<p>Status: <?php echo ukfd_smtp_ready() ? '<b style="color:#2f7a4a">ready</b>' : '<b style="color:#b32d2e">not set up: no emails are being sent</b>'; ?>.
	The password is never stored here. Add it to <code>wp-config.php</code> as <code>define( 'UKFD_SMTP_PASS', '…' );</code>.<?php if ( '' !== $o['user'] && ! defined( 'UKFD_SMTP_PASS' ) ) : ?> <b>UKFD_SMTP_PASS is missing.</b><?php endif; ?></p>
	<form method="post" action="<?php echo esc_url( $act ); ?>"><?php echo $nf; // phpcs:ignore ?><input type="hidden" name="do" value="smtp">
	<table class="form-table">
		<tr><th><label for="h">SMTP host</label></th><td><input id="h" name="host" class="regular-text" value="<?php echo esc_attr( $o['host'] ); ?>" placeholder="e.g. smtp.ionos.co.uk"></td></tr>
		<tr><th><label for="p">Port</label></th><td><input id="p" name="port" type="number" class="small-text" value="<?php echo esc_attr( $o['port'] ); ?>"></td></tr>
		<tr><th><label for="s">Encryption</label></th><td><select id="s" name="secure"><?php foreach ( array( 'tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['secure'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></td></tr>
		<tr><th><label for="u">User name</label></th><td><input id="u" name="user" class="regular-text" value="<?php echo esc_attr( $o['user'] ); ?>" autocomplete="off"></td></tr>
		<tr><th><label for="f">From address</label></th><td><input id="f" name="from" type="email" class="regular-text" value="<?php echo esc_attr( $o['from'] ); ?>" placeholder="e.g. hello@everythingcarp.co.uk"></td></tr>
		<tr><th><label for="fn">From name</label></th><td><input id="fn" name="from_name" class="regular-text" value="<?php echo esc_attr( $o['from_name'] ); ?>"></td></tr>
	</table>
	<?php submit_button( 'Save SMTP settings' ); ?></form>
	<form method="post" action="<?php echo esc_url( $act ); ?>"><?php echo $nf; // phpcs:ignore ?><input type="hidden" name="do" value="test"><button class="button" <?php disabled( ! ukfd_smtp_ready() ); ?>>Send a test email to me</button></form>
</div>
	<?php
}
