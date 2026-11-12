<?php
/**
 * 1.6.69.3 TIPS FROM THE BANK (Damon approved the build on the TEST copy, 9 Nov 2026; Fishing Site Reviewer ideas adopted).
 *
 * Angler tips on venue (gd_place) pages, below the official facts, in their own style.
 * 1.6.69.4: compact “Fished here? Share a tip” jump near the title, newest 1–2 tips under Key facts,
 * and an empty-state “Be the first…” prompt. Still gated by ukfd_tips_on / ukfd_tips_visible().
 * - Feature flag: Settings > Everything Carp > "Angler tips" (option ukfd_tips_on, default OFF = ships dark).
 *   While off, the public sees nothing and the handlers refuse; signed-in admins see a "Preview" version.
 * - Posting needs a signed-in account (accounts are 18+). Reading is public.
 * - Every tip starts as pending. Tools: wp-admin > Angler tips (approve / reject with reason / hold as a lead).
 * - Tips are stored in their own table (wp_ukfd_tips). They never touch a venue field, badge, filter, count,
 *   schema, sitemap or the thin/noindex logic, and they have no URL of their own.
 * - Tip text is plain text: links are removed when it is sent and nothing is linked when it is shown.
 * - Photos are re-encoded with GD (drops EXIF, GPS and all other metadata), kept in a private folder until approved.
 * - Venue replies: only users linked to the venue by an admin (user meta ukfd_tips_venue_ids on the user's profile),
 *   shown as "Reply from the venue (verified)", also checked before they appear. Linked users cannot post tips there.
 * - Anyone can report a tip. Reports never hide a tip on their own; a moderator decides.
 * - No helpful votes, ratings, points or rewards in v1. Deferred: "What anglers say" summary, homepage feed.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_TIPS_OPTION = 'ukfd_tips_on';
const UKFD_TIPS_DBVER  = 1;
const UKFD_TIPS_MAX    = 500;

/* ---------------- Switch ---------------- */
function ukfd_tips_on() {
	return '1' === (string) get_option( UKFD_TIPS_OPTION, '0' );
}
/** Public, or an admin preview while the switch is off. */
function ukfd_tips_visible() {
	return ukfd_tips_on() || current_user_can( 'manage_options' );
}
function ukfd_tips_can_moderate() {
	return current_user_can( 'edit_others_posts' );
}

/* The tips policy page (/tips-policy/) gets the automatic "Last updated" line like the other legal pages. */
add_filter( 'ukfd_legal_date_slugs', function ( $s ) {
	$s[] = 'tips-policy';
	return $s;
} );

/* ---------------- Vocab ---------------- */
function ukfd_tips_types() {
	return array(
		'swims'  => 'Swims & pegs',
		'baits'  => 'Baits & rigs',
		'catch'  => 'Catch report',
		'access' => 'Access & parking',
		'bring'  => 'What to bring',
		'times'  => 'Best times',
	);
}
/** Months after the month fished when the tip gets "may be out of date". */
function ukfd_tips_stale_months( $type ) {
	return in_array( $type, array( 'access', 'bring' ), true ) ? 12 : 24;
}
function ukfd_tips_reject_reasons() {
	return array(
		'rules'      => 'Encourages breaking the venue’s rules or the law',
		'abuse'      => 'Abusive, threatening or offensive',
		'names'      => 'Names a bailiff, another angler or a club volunteer',
		'personal'   => 'Phone number, email or other personal details',
		'access'     => 'Describes a private or unofficial access route',
		'photo'      => 'Photo shows other people’s faces or a number plate',
		'offtopic'   => 'Not about fishing this venue',
		'spam'       => 'Advertising or spam',
		'undisclosed'=> 'Connection to the venue not disclosed',
		'duplicate'  => 'Duplicate of another tip',
		'other'      => 'Other (see note)',
	);
}
function ukfd_tips_report_reasons() {
	return array(
		'wrong'    => 'It’s wrong or out of date',
		'rules'    => 'It encourages breaking the rules',
		'personal' => 'It names someone or shares personal details',
		'abuse'    => 'It’s abusive or offensive',
		'fake'     => 'I think it’s fake or from someone connected to the venue',
		'other'    => 'Something else',
	);
}

/* ---------------- Tables ---------------- */
function ukfd_tips_table() {
	return $GLOBALS['wpdb']->prefix . 'ukfd_tips';
}
function ukfd_tips_rtable() {
	return $GLOBALS['wpdb']->prefix . 'ukfd_tip_reports';
}
function ukfd_tips_install() {
	if ( (int) get_option( 'ukfd_tips_db', 0 ) >= UKFD_TIPS_DBVER ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . ukfd_tips_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		venue_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		tip_type varchar(12) NOT NULL,
		month_fished tinyint(3) unsigned NOT NULL,
		year_fished smallint(5) unsigned NOT NULL,
		peg varchar(40) NOT NULL DEFAULT '',
		body text NOT NULL,
		weight_lb smallint(5) unsigned DEFAULT NULL,
		weight_oz tinyint(3) unsigned DEFAULT NULL,
		photo varchar(190) NOT NULL DEFAULT '',
		photo_w smallint(5) unsigned NOT NULL DEFAULT 0,
		photo_h smallint(5) unsigned NOT NULL DEFAULT 0,
		disclosed tinyint(1) NOT NULL DEFAULT 0,
		status varchar(12) NOT NULL DEFAULT 'pending',
		mod_reason varchar(20) NOT NULL DEFAULT '',
		mod_note text NULL,
		mod_by bigint(20) unsigned NOT NULL DEFAULT 0,
		mod_at datetime NULL,
		created_at datetime NOT NULL,
		reply_body text NULL,
		reply_user bigint(20) unsigned NOT NULL DEFAULT 0,
		reply_status varchar(12) NOT NULL DEFAULT '',
		reply_at datetime NULL,
		reports int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY venue_status (venue_id,status),
		KEY user_id (user_id),
		KEY status (status)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . ukfd_tips_rtable() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		tip_id bigint(20) unsigned NOT NULL,
		reason varchar(20) NOT NULL,
		detail varchar(500) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		ip_hash char(16) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		resolved tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY tip_id (tip_id)
	) $c;" );
	update_option( 'ukfd_tips_db', UKFD_TIPS_DBVER, false );
}
add_action( 'admin_init', 'ukfd_tips_install' );

/* ---------------- Settings > Everything Carp row ---------------- */
add_action( 'admin_init', function () {
	register_setting( 'ukfd_settings', UKFD_TIPS_OPTION, array(
		'type'              => 'string',
		'default'           => '0',
		'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; },
	) );
} );
add_action( 'ukfd_settings_rows', function () {
	echo '<tr><th scope="row">Angler tips</th><td><input type="hidden" name="' . esc_attr( UKFD_TIPS_OPTION ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( UKFD_TIPS_OPTION ) . '" value="1"' . checked( ukfd_tips_on(), true, false ) . '> Show “Tips from the bank” on venue pages</label>';
	echo '<p class="description">Off: the public sees nothing and no tips can be sent. Admins still see a preview on venue pages. Tips are moderated under Angler tips.</p></td></tr>';
}, 20 );
add_action( 'update_option_' . UKFD_TIPS_OPTION, 'ukfd_tips_flush_all' );
function ukfd_tips_flush_all() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
function ukfd_tips_flush_venue( $venue_id ) {
	clean_post_cache( (int) $venue_id );
	if ( function_exists( 'wp_cache_post_change' ) ) {
		wp_cache_post_change( (int) $venue_id );
	}
}

/* ---------------- Venue accounts ---------------- */
/** Venue IDs an admin has linked to this user (verified venue account). */
function ukfd_tips_user_venues( $uid ) {
	$v = get_user_meta( (int) $uid, 'ukfd_tips_venue_ids', true );
	return array_values( array_filter( array_map( 'intval', is_array( $v ) ? $v : array() ) ) );
}
function ukfd_tips_is_venue_user( $uid, $venue_id ) {
	return $uid && in_array( (int) $venue_id, ukfd_tips_user_venues( $uid ), true );
}
$ukfd_tips_profile = function ( $user ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$ids  = ukfd_tips_user_venues( $user->ID );
	$name = array_map( function ( $i ) { return $i . ' (' . get_the_title( $i ) . ')'; }, $ids );
	echo '<h2>Angler tips: verified venue account</h2><table class="form-table" role="presentation"><tr><th><label for="ukfd-tips-venues">Venue IDs</label></th><td>';
	wp_nonce_field( 'ukfd_tips_profile', 'ukfd_tips_profile_nonce' );
	echo '<input type="text" class="regular-text" id="ukfd-tips-venues" name="ukfd_tips_venue_ids" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<p class="description">Only after checking this person really speaks for the venue (for example a reply from the venue’s published email). Comma-separated venue post IDs. This account can then reply to tips on those venues, shown as “Reply from the venue (verified)”, and cannot post tips there.' . ( $name ? '<br>Now linked: ' . esc_html( implode( '; ', $name ) ) : '' ) . '</p></td></tr>';
	echo '<tr><th>Tip posting</th><td><label><input type="checkbox" name="ukfd_tips_blocked" value="1"' . checked( (bool) get_user_meta( $user->ID, 'ukfd_tips_blocked', true ), true, false ) . '> Block this account from posting tips</label><p class="description">For fake, undisclosed-connection or repeated rule-breaking tips (tips policy: sanctions). Existing tips are not changed; take them down under Angler tips if needed.</p></td></tr></table>';
};
add_action( 'show_user_profile', $ukfd_tips_profile );
add_action( 'edit_user_profile', $ukfd_tips_profile );
$ukfd_tips_profile_save = function ( $uid ) {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['ukfd_tips_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ukfd_tips_profile_nonce'] ) ), 'ukfd_tips_profile' ) ) {
		return;
	}
	$raw = sanitize_text_field( wp_unslash( $_POST['ukfd_tips_venue_ids'] ?? '' ) );
	$ids = array_values( array_unique( array_filter( array_map( 'intval', preg_split( '/[\s,]+/', $raw ) ), function ( $i ) { return $i > 0 && 'gd_place' === get_post_type( $i ); } ) ) );
	if ( ! empty( $_POST['ukfd_tips_blocked'] ) ) {
		update_user_meta( $uid, 'ukfd_tips_blocked', 1 );
	} else {
		delete_user_meta( $uid, 'ukfd_tips_blocked' );
	}
	if ( $ids ) {
		update_user_meta( $uid, 'ukfd_tips_venue_ids', $ids );
	} else {
		delete_user_meta( $uid, 'ukfd_tips_venue_ids' );
	}
};
add_action( 'personal_options_update', $ukfd_tips_profile_save );
add_action( 'edit_user_profile_update', $ukfd_tips_profile_save );

/* Deleted accounts take their tips, replies, photos and reports with them. */
add_action( 'delete_user', function ( $uid ) {
	global $wpdb;
	if ( (int) get_option( 'ukfd_tips_db', 0 ) < 1 ) {
		return;
	}
	$t    = ukfd_tips_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, venue_id, photo, status FROM $t WHERE user_id = %d", $uid ) );
	foreach ( $rows as $row ) {
		ukfd_tips_delete_photo( $row->photo );
		$wpdb->delete( ukfd_tips_rtable(), array( 'tip_id' => $row->id ) );
		ukfd_tips_flush_venue( $row->venue_id );
	}
	$wpdb->delete( $t, array( 'user_id' => $uid ) );
	$wpdb->update( $t, array( 'reply_body' => null, 'reply_user' => 0, 'reply_status' => '', 'reply_at' => null ), array( 'reply_user' => $uid ) );
	$wpdb->update( ukfd_tips_rtable(), array( 'user_id' => 0 ), array( 'user_id' => $uid ) );
} );

/*
 * Retention (privacy policy): rejected tips (with photos, reports and notes) are deleted 12 months after the decision;
 * resolved reports are deleted after 12 months; the scrambled IP on reports is blanked after 30 days.
 */
add_action( 'init', function () {
	if ( ukfd_tips_on() && ! wp_next_scheduled( 'ukfd_tips_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ukfd_tips_prune' );
	}
} );
add_action( 'ukfd_tips_prune', 'ukfd_tips_prune' );
function ukfd_tips_prune() {
	global $wpdb;
	if ( (int) get_option( 'ukfd_tips_db', 0 ) < 1 ) {
		return;
	}
	$t   = ukfd_tips_table();
	$rt  = ukfd_tips_rtable();
	$y   = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - YEAR_IN_SECONDS );
	$old = $wpdb->get_results( $wpdb->prepare( "SELECT id, photo FROM $t WHERE status = 'rejected' AND mod_at IS NOT NULL AND mod_at < %s LIMIT 500", $y ) );
	foreach ( $old as $o ) {
		ukfd_tips_delete_photo( $o->photo );
		$wpdb->delete( $rt, array( 'tip_id' => $o->id ) );
		$wpdb->delete( $t, array( 'id' => $o->id ) );
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM $rt WHERE resolved = 1 AND created_at < %s", $y ) );
	$wpdb->query( $wpdb->prepare( "UPDATE $rt SET ip_hash = '' WHERE ip_hash <> '' AND created_at < %s", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS ) ) );
}

/* ---------------- Photos ---------------- */
function ukfd_tips_dirs() {
	$u = wp_upload_dir( null, false );
	return array(
		'priv' => trailingslashit( $u['basedir'] ) . 'ukfd-tips-private',
		'pub'  => trailingslashit( $u['basedir'] ) . 'ukfd-tips',
		'url'  => trailingslashit( $u['baseurl'] ) . 'ukfd-tips',
	);
}
function ukfd_tips_ensure_dirs() {
	$d = ukfd_tips_dirs();
	foreach ( array( 'priv', 'pub' ) as $k ) {
		if ( ! is_dir( $d[ $k ] ) ) {
			wp_mkdir_p( $d[ $k ] );
		}
		if ( ! file_exists( $d[ $k ] . '/index.php' ) ) {
			file_put_contents( $d[ $k ] . '/index.php', "<?php // Silence.\n" );
		}
	}
	if ( ! file_exists( $d['priv'] . '/.htaccess' ) ) {
		file_put_contents( $d['priv'] . '/.htaccess', "Require all denied\nDeny from all\n" );
	}
	return $d;
}
/**
 * Re-encode an uploaded image as a fresh JPEG (max 1600px). GD writes no EXIF, GPS, XMP or IPTC.
 * Returns array( file name, width, height ) or WP_Error.
 */
function ukfd_tips_store_photo( $f ) {
	if ( empty( $f['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
		return new WP_Error( 'up', 'The photo did not upload. Please try again, or send the tip without it.' );
	}
	if ( (int) $f['size'] > 8 * MB_IN_BYTES ) {
		return new WP_Error( 'big', 'Photos must be under 8 MB.' );
	}
	$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore
	if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) || ! function_exists( 'imagecreatefromstring' ) ) {
		return new WP_Error( 'type', 'Photos must be JPEG, PNG or WebP.' );
	}
	if ( $info[0] * $info[1] > 40000000 ) {
		return new WP_Error( 'px', 'That photo is too large. Please send a smaller one.' );
	}
	$im = @imagecreatefromstring( file_get_contents( $f['tmp_name'] ) ); // phpcs:ignore
	if ( ! $im ) {
		return new WP_Error( 'read', 'We could not read that photo.' );
	}
	// Keep the picture the right way up before the orientation tag is dropped.
	if ( IMAGETYPE_JPEG === $info[2] && function_exists( 'exif_read_data' ) ) {
		$ex = @exif_read_data( $f['tmp_name'] ); // phpcs:ignore
		$o  = (int) ( $ex['Orientation'] ?? 1 );
		$rot = array( 3 => 180, 6 => -90, 8 => 90 );
		if ( isset( $rot[ $o ] ) ) {
			$r2 = imagerotate( $im, $rot[ $o ], 0 );
			if ( $r2 ) {
				imagedestroy( $im );
				$im = $r2;
			}
		}
	}
	$w = imagesx( $im );
	$h = imagesy( $im );
	$s = min( 1, 1600 / max( $w, $h ) );
	$nw = max( 1, (int) round( $w * $s ) );
	$nh = max( 1, (int) round( $h * $s ) );
	$out = imagecreatetruecolor( $nw, $nh );
	imagefill( $out, 0, 0, imagecolorallocate( $out, 255, 255, 255 ) );
	imagecopyresampled( $out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h );
	imagedestroy( $im );
	$d    = ukfd_tips_ensure_dirs();
	$name = bin2hex( random_bytes( 16 ) ) . '.jpg';
	$ok   = imagejpeg( $out, $d['priv'] . '/' . $name, 82 );
	imagedestroy( $out );
	if ( ! $ok ) {
		return new WP_Error( 'save', 'We could not save that photo.' );
	}
	return array( $name, $nw, $nh );
}
function ukfd_tips_photo_path( $name, $public ) {
	$d = ukfd_tips_dirs();
	return ( $public ? $d['pub'] : $d['priv'] ) . '/' . basename( $name );
}
function ukfd_tips_publish_photo( $name ) {
	if ( ! $name ) {
		return;
	}
	ukfd_tips_ensure_dirs();
	$from = ukfd_tips_photo_path( $name, false );
	if ( file_exists( $from ) ) {
		rename( $from, ukfd_tips_photo_path( $name, true ) );
	}
}
function ukfd_tips_hide_photo( $name ) {
	if ( ! $name ) {
		return;
	}
	ukfd_tips_ensure_dirs();
	$from = ukfd_tips_photo_path( $name, true );
	if ( file_exists( $from ) ) {
		rename( $from, ukfd_tips_photo_path( $name, false ) );
	}
}
function ukfd_tips_delete_photo( $name ) {
	if ( ! $name ) {
		return;
	}
	foreach ( array( true, false ) as $p ) {
		$f = ukfd_tips_photo_path( $name, $p );
		if ( file_exists( $f ) ) {
			wp_delete_file( $f );
		}
	}
}
// Moderators can see photos that are not public yet.
add_action( 'admin_post_ukfd_tip_photo', function () {
	if ( ! ukfd_tips_can_moderate() ) {
		wp_die( 'Not allowed.', 403 );
	}
	$n = basename( sanitize_file_name( wp_unslash( (string) ( $_GET['f'] ?? '' ) ) ) );
	foreach ( array( false, true ) as $p ) {
		$f = ukfd_tips_photo_path( $n, $p );
		if ( $n && preg_match( '/^[a-f0-9]{32}\.jpg$/', $n ) && file_exists( $f ) ) {
			nocache_headers();
			header( 'Content-Type: image/jpeg' );
			header( 'Content-Length: ' . filesize( $f ) );
			readfile( $f ); // phpcs:ignore
			exit;
		}
	}
	wp_die( 'Not found.', 404 );
} );

/* ---------------- Text clean-up ---------------- */
/** Plain text, no links, no markup, at most 500 characters. */
function ukfd_tips_clean_text( $s, $max = UKFD_TIPS_MAX ) {
	$s = wp_strip_all_tags( (string) $s );
	$s = preg_replace( '~\b(?:https?://|www\.)\S+?(?=[.,;:!?)]*(?:\s|$))~iu', '[link removed]', $s );
	$s = preg_replace( '~\b[a-z0-9-]+(?:\.[a-z0-9-]+)*\.(?:co\.uk|com|org\.uk|org|net|uk|info|io)\b(?:/\S*?(?=[.,;:!?)]*(?:\s|$)))?~iu', '[link removed]', $s );
	$s = preg_replace( "/\r\n?/", "\n", $s );
	$s = preg_replace( "/\n{3,}/", "\n\n", $s );
	$s = trim( preg_replace( '/[ \t]+/', ' ', $s ) );
	return mb_substr( $s, 0, $max );
}
/** Spots that a moderator should look at closely (shown on the moderation screen only). */
function ukfd_tips_flags( $body ) {
	$f = array();
	if ( preg_match( '/(?:\+?44|\b0)\s?\d[\d\s-]{8,}\d/', $body ) ) {
		$f[] = 'Looks like a phone number';
	}
	if ( preg_match( '/[^\s@]+@[^\s@]+\.[a-z]{2,}/i', $body ) ) {
		$f[] = 'Looks like an email address';
	}
	if ( preg_match( '/\b(now allowed|now open|no longer|changed|new rule|rules? (?:have|has) changed|nights? (?:are|is) (?:now )?(?:allowed|ok)|price (?:has )?gone up|now £)/i', $body ) ) {
		$f[] = 'Claims a rule, price or access change: hold as a lead and recheck the official source';
	}
	if ( preg_match( '/\b(bailiff|warden|secretary|chairman|owner)\s+(?:is\s+)?[A-Z][a-z]+/u', $body ) ) {
		$f[] = 'May name a bailiff, owner or volunteer';
	}
	if ( preg_match( '/\b(hole in the fence|over the fence|back way|nobody checks|no one checks|without a ticket|don\'?t pay|night fish anyway)\b/i', $body ) ) {
		$f[] = 'May encourage rule-breaking or a private access route';
	}
	if ( false !== strpos( $body, '[link removed]' ) ) {
		$f[] = 'A link was removed';
	}
	return $f;
}

/* ---------------- Reading ---------------- */
function ukfd_tips_approved( $venue_id ) {
	static $cache = array();
	$venue_id = (int) $venue_id;
	if ( isset( $cache[ $venue_id ] ) ) {
		return $cache[ $venue_id ];
	}
	global $wpdb;
	if ( (int) get_option( 'ukfd_tips_db', 0 ) < 1 ) {
		return $cache[ $venue_id ] = array();
	}
	$cache[ $venue_id ] = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ukfd_tips_table() . " WHERE venue_id = %d AND status = 'approved' ORDER BY year_fished DESC, month_fished DESC, created_at DESC, id DESC LIMIT 200", $venue_id ) );
	return $cache[ $venue_id ];
}
function ukfd_tips_month_name( $m ) {
	return gmdate( 'M', gmmktime( 0, 0, 0, max( 1, min( 12, (int) $m ) ), 1, 2000 ) );
}
function ukfd_tips_is_stale( $t ) {
	$now  = (int) current_time( 'Y' ) * 12 + (int) current_time( 'n' );
	$then = (int) $t->year_fished * 12 + (int) $t->month_fished;
	return ( $now - $then ) > ukfd_tips_stale_months( $t->tip_type );
}
function ukfd_tips_author( $uid ) {
	$u = get_userdata( (int) $uid );
	if ( ! $u ) {
		return 'Former member';
	}
	$n = trim( (string) $u->first_name ) !== '' ? $u->first_name : $u->display_name;
	$n = preg_split( '/\s+/', trim( $n ) )[0] ?? '';
	return '' !== $n && false === strpos( $n, '@' ) ? $n : 'An angler';
}
function ukfd_tips_weight( $t ) {
	if ( null === $t->weight_lb || '' === (string) $t->weight_lb ) {
		return '';
	}
	return (int) $t->weight_lb . 'lb' . ( (int) $t->weight_oz ? ' ' . (int) $t->weight_oz . 'oz' : '' );
}

/* ---------------- Venue page section ---------------- */
function ukfd_tips_signin_url( $venue_id ) {
	$to = get_permalink( $venue_id ) . '#uf-tips';
	return array(
		'in'  => function_exists( 'ukfd_acct_url' ) ? ukfd_acct_url( 'signin', array( 'redirect_to' => rawurlencode( $to ) ) ) : wp_login_url( $to ),
		'reg' => function_exists( 'ukfd_acct_url' ) ? ukfd_acct_url( 'register' ) : wp_registration_url(),
	);
}
function ukfd_tips_msg() {
	$k = isset( $_GET['uf_tip'] ) ? sanitize_key( $_GET['uf_tip'] ) : '';
	$m = array(
		'sent'     => array( 'ok', 'Thanks, your tip has been sent. We check every tip before it appears, usually within a few days.' ),
		'replied'  => array( 'ok', 'Thanks, your reply has been sent. We check replies before they appear.' ),
		'reported' => array( 'ok', 'Thanks, we have been told about that tip and will look at it. Reports never remove a tip on their own.' ),
		'limit'    => array( 'err', 'You have sent a lot of tips today. Please try again tomorrow.' ),
		'own'      => array( 'err', 'Your account is linked to this venue, so you can reply to tips here but not post them.' ),
		'off'      => array( 'err', 'Tips are not open yet.' ),
		'blocked'  => array( 'err', 'Your account can no longer post tips. Please contact us if you think this is a mistake.' ),
		'err'      => array( 'err', 'Sorry, that did not work. Please check the form and try again.' ),
	);
	if ( ! isset( $m[ $k ] ) ) {
		return '';
	}
	$err = get_transient( 'ukfd_tip_err_' . get_current_user_id() );
	$txt = $m[ $k ][1];
	if ( 'err' === $k && $err && is_user_logged_in() ) {
		$txt = $err;
		delete_transient( 'ukfd_tip_err_' . get_current_user_id() );
	}
	return '<div class="uf-note-box ' . esc_attr( $m[ $k ][0] ) . '" role="' . ( 'err' === $m[ $k ][0] ? 'alert' : 'status' ) . '">' . esc_html( $txt ) . '</div>';
}

/** Short plain excerpt of tip body for the Key-facts teaser (no HTML). */
function ukfd_tips_excerpt( $body, $max = 140 ) {
	$t = trim( preg_replace( '/\s+/u', ' ', (string) $body ) );
	if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
		if ( mb_strlen( $t ) <= $max ) {
			return $t;
		}
		$cut = mb_substr( $t, 0, $max );
		$sp  = mb_strrpos( $cut, ' ' );
		if ( false !== $sp && $sp > (int) ( $max * 0.6 ) ) {
			$cut = mb_substr( $cut, 0, $sp );
		}
		return rtrim( $cut, '.,;: ' ) . '…';
	}
	if ( strlen( $t ) <= $max ) {
		return $t;
	}
	$cut = substr( $t, 0, $max );
	$sp  = strrpos( $cut, ' ' );
	if ( false !== $sp && $sp > (int) ( $max * 0.6 ) ) {
		$cut = substr( $cut, 0, $sp );
	}
	return rtrim( $cut, '.,;: ' ) . '…';
}

/**
 * Compact jump near the venue title: “Fished here? Share a tip” → #uf-tips.
 * Hidden when tips are off for the public (admins still see it via ukfd_tips_visible).
 */
function ukfd_tips_jump( $r ) {
	if ( ! ukfd_tips_visible() ) {
		return '';
	}
	$vid = (int) ( $r['post_id'] ?? 0 );
	if ( ! $vid ) {
		return '';
	}
	$GLOBALS['ukfd_tips_used'] = true;
	return '<p class="uf-tips-jump"><a class="uf-tips-jump-a" href="#uf-tips">Fished here? Share a tip</a></p>';
}

/**
 * Newest 1–2 approved tips under Key facts (excerpt + “see all tips”). Empty when none / hidden.
 * Approved only; same escaping as the main tips list; no Review schema.
 */
function ukfd_tips_teaser( $r ) {
	if ( ! ukfd_tips_visible() ) {
		return '';
	}
	$vid = (int) ( $r['post_id'] ?? 0 );
	if ( ! $vid ) {
		return '';
	}
	$tips = ukfd_tips_approved( $vid );
	if ( ! $tips ) {
		return '';
	}
	$GLOBALS['ukfd_tips_used'] = true;
	$types = ukfd_tips_types();
	$show  = array_slice( $tips, 0, 2 );
	$n     = count( $tips );
	$items = '';
	foreach ( $show as $t ) {
		$items .= '<li class="uf-tips-teaser-i">'
			. '<p class="uf-tip-lbl">Angler tip — not checked by Everything Carp. The venue’s own rules apply.</p>'
			. '<p class="uf-tips-teaser-meta"><span class="uf-tip-type t-' . esc_attr( $t->tip_type ) . '">' . esc_html( $types[ $t->tip_type ] ?? 'Tip' ) . '</span>'
			. ( ukfd_tips_is_stale( $t ) ? '<span class="uf-tip-old">May be out of date</span>' : '' ) . '</p>'
			. '<p class="uf-tips-teaser-b">' . esc_html( ukfd_tips_excerpt( $t->body ) ) . '</p>'
			. ( (int) $t->disclosed ? '<p class="uf-tip-disc">Connected or incentivised: the person who posted this works for or owns this venue, or was given something by it (for example a free ticket or bait).</p>' : '' )
			. '<p class="uf-tips-teaser-by">' . esc_html( ukfd_tips_author( $t->user_id ) )
			. ' · ' . esc_html( ukfd_tips_month_name( $t->month_fished ) . ' ' . (int) $t->year_fished ) . '</p>'
			. '</li>';
	}
	$more = $n > 2
		? '<a class="uf-tips-teaser-all" href="#uf-tips">See all ' . (int) $n . ' tips</a>'
		: '<a class="uf-tips-teaser-all" href="#uf-tips">See all tips</a>';
	return '<aside class="uf-tips-teaser" aria-labelledby="uf-tips-teaser-h">'
		. '<h2 id="uf-tips-teaser-h" class="uf-tips-teaser-h">Tips from the bank</h2>'
		. '<ol class="uf-tips-teaser-list">' . $items . '</ol>'
		. '<p class="uf-tips-teaser-foot">' . $more
		. ' <span aria-hidden="true">·</span> <a class="uf-tips-teaser-share" href="#uf-tips">Share a tip</a></p>'
		. '</aside>';
}

/** HTML for the tips area on a venue page ($r = venue row with post_id). Empty when the feature is hidden. */
function ukfd_tips_section( $r ) {
	if ( ! ukfd_tips_visible() ) {
		return '';
	}
	$vid  = (int) ( $r['post_id'] ?? 0 );
	if ( ! $vid ) {
		return '';
	}
	$GLOBALS['ukfd_tips_used'] = true;
	$tips    = ukfd_tips_approved( $vid );
	$uid     = get_current_user_id();
	$isvenue = ukfd_tips_is_venue_user( $uid, $vid );
	$links   = ukfd_tips_signin_url( $vid );
	$msg     = ukfd_tips_msg();
	$prev    = ukfd_tips_on() ? '' : '<p class="uf-tips-preview">Admin preview: tips are switched off for the public (Settings › Everything Carp).</p>';

	// Share line / form.
	if ( ! $uid ) {
		$share = '<p class="uf-tips-cta">' . ukfd_icon( 'rules' ) . '<span><b>Fished here?</b> <a href="' . esc_url( $links['in'] ) . '">Sign in to share a tip</a> or <a href="' . esc_url( $links['reg'] ) . '">register</a> (free, 18+). <a class="uf-tips-how" href="' . esc_url( home_url( '/tips-policy/' ) ) . '">How tips work</a></span></p>';
	} elseif ( get_user_meta( $uid, 'ukfd_tips_blocked', true ) ) {
		$share = '';
	} elseif ( $isvenue ) {
		$share = '<p class="uf-tips-cta"><span>Your account is linked to this venue, so you can reply to tips here but not post them.</span></p>';
	} else {
		$share = ukfd_tips_form( $vid, (bool) $tips );
	}

	if ( ! $tips ) {
		// 1.6.69.7: compact empty state so this repeated box takes less of the page; links and the form stay.
		$first = '<p class="uf-tips-first"><b>Be the first to share a tip about this venue.</b> <a class="uf-tips-how" href="' . esc_url( home_url( '/tips-policy/' ) ) . '">How tips work</a></p>';
		return '<section class="uf-tips uf-tips-empty uf-tips-compact" id="uf-tips" tabindex="-1" aria-labelledby="uf-tips-h">' . $prev
			. '<h2 id="uf-tips-h">Tips from the bank</h2>'
			. $msg . $first . $share . '</section>';
	}

	$types   = ukfd_tips_types();
	$present = array_values( array_unique( wp_list_pluck( $tips, 'tip_type' ) ) );
	$filt    = '';
	if ( count( $tips ) > 1 && count( $present ) > 1 ) {
		$filt = '<div class="uf-tipfilter" role="group" aria-label="Show tips about"><button type="button" aria-pressed="true" data-tf="">All (' . count( $tips ) . ')</button>';
		foreach ( $types as $k => $l ) {
			if ( in_array( $k, $present, true ) ) {
				$n     = count( array_filter( $tips, function ( $t ) use ( $k ) { return $t->tip_type === $k; } ) );
				$filt .= '<button type="button" aria-pressed="false" data-tf="' . esc_attr( $k ) . '">' . esc_html( $l ) . ' (' . $n . ')</button>';
			}
		}
		$filt .= '</div>';
	}
	$list = '';
	foreach ( $tips as $t ) {
		$list .= ukfd_tips_item( $t, $isvenue );
	}
	return '<section class="uf-tips" id="uf-tips" tabindex="-1" aria-labelledby="uf-tips-h">' . $prev . '<h2 id="uf-tips-h">Tips from the bank</h2>'
		. '<p class="uf-tips-sub">Shared by anglers who have fished here, newest first. Every tip is checked before it appears, but the facts in them are the anglers’ own.</p>'
		. $msg . $filt . '<ol class="uf-tiplist">' . $list . '</ol>' . $share
		. '<p class="uf-tips-pol"><a href="' . esc_url( home_url( '/tips-policy/' ) ) . '">How tips work</a></p></section>';
}

function ukfd_tips_item( $t, $isvenue ) {
	$types = ukfd_tips_types();
	$h  = '<li class="uf-tip" data-type="' . esc_attr( $t->tip_type ) . '" id="uf-tip-' . (int) $t->id . '">';
	$h .= '<p class="uf-tip-lbl">Angler tip — not checked by Everything Carp. The venue’s own rules apply.</p>';
	$h .= '<p class="uf-tip-meta"><span class="uf-tip-type t-' . esc_attr( $t->tip_type ) . '">' . esc_html( $types[ $t->tip_type ] ?? 'Tip' ) . '</span>'
		. '<span>Fished ' . esc_html( ukfd_tips_month_name( $t->month_fished ) . ' ' . (int) $t->year_fished ) . '</span>'
		. ( '' !== $t->peg ? '<span>' . esc_html( preg_match( '/^(peg|swim)\b/i', $t->peg ) ? $t->peg : 'Peg/swim: ' . $t->peg ) . '</span>' : '' )
		. ( ukfd_tips_is_stale( $t ) ? '<span class="uf-tip-old">May be out of date</span>' : '' ) . '</p>';
	$h .= '<p class="uf-tip-body">' . nl2br( esc_html( $t->body ), false ) . '</p>';
	if ( '' !== ( $w = ukfd_tips_weight( $t ) ) ) {
		$h .= '<p class="uf-tip-w">Catch: <b>' . esc_html( $w ) . '</b> <span>(angler reported)</span></p>';
	}
	if ( $t->photo ) {
		$d  = ukfd_tips_dirs();
		$h .= '<p class="uf-tip-ph"><img src="' . esc_url( $d['url'] . '/' . $t->photo ) . '" alt="Angler’s photo, ' . esc_attr( $types[ $t->tip_type ] ?? 'tip' ) . '" loading="lazy" decoding="async" width="' . (int) $t->photo_w . '" height="' . (int) $t->photo_h . '"></p>';
	}
	if ( (int) $t->disclosed ) {
		$h .= '<p class="uf-tip-disc">Connected or incentivised: the person who posted this works for or owns this venue, or was given something by it (for example a free ticket or bait).</p>';
	}
	$h .= '<p class="uf-tip-by">' . esc_html( ukfd_tips_author( $t->user_id ) ) . ' · posted ' . esc_html( mysql2date( 'j M Y', $t->created_at ) ) . '</p>';
	if ( 'approved' === $t->reply_status && '' !== (string) $t->reply_body ) {
		$h .= '<div class="uf-tip-reply"><p class="uf-tip-rl">Reply from the venue (verified)</p><p>' . nl2br( esc_html( $t->reply_body ), false ) . '</p></div>';
	} elseif ( $isvenue && ukfd_tips_on() && in_array( $t->reply_status, array( '', 'rejected' ), true ) ) {
		$h .= '<details class="uf-tip-rf"><summary>Reply as the venue</summary><form method="post" action="' . esc_url( get_permalink( $t->venue_id ) ) . '">'
			. wp_nonce_field( 'ukfd_tip_reply_' . (int) $t->id, '_wpnonce', true, false )
			. '<input type="hidden" name="ukfd_tips_do" value="reply"><input type="hidden" name="uf_t_tip" value="' . (int) $t->id . '">'
			. '<label for="uf-rb-' . (int) $t->id . '">Your reply (shown as “Reply from the venue (verified)” after we check it)</label>'
			. '<textarea id="uf-rb-' . (int) $t->id . '" name="uf_t_body" maxlength="' . UKFD_TIPS_MAX . '" rows="3" required data-uf-count></textarea><span class="uf-tip-count" aria-live="polite"></span>'
			. '<button type="submit" class="uf-btn">Send reply</button></form></details>';
	} elseif ( $isvenue && 'pending' === $t->reply_status ) {
		$h .= '<p class="uf-tip-by">Your reply is waiting to be checked.</p>';
	}
	// Report (anyone). No nonce, as the page may be cached for visitors; a honeypot and a per-IP limit instead.
	$h .= '<details class="uf-tip-rep"><summary>Report this tip</summary><form method="post" action="' . esc_url( get_permalink( $t->venue_id ) ) . '">'
		. '<input type="hidden" name="ukfd_tips_do" value="report"><input type="hidden" name="uf_t_tip" value="' . (int) $t->id . '">'
		. '<p class="uf-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="uf_hp" tabindex="-1" autocomplete="off"></label></p>'
		. '<label for="uf-rr-' . (int) $t->id . '">What’s the problem?</label><select id="uf-rr-' . (int) $t->id . '" name="uf_t_reason" required><option value="">Choose…</option>';
	foreach ( ukfd_tips_report_reasons() as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
	}
	$h .= '</select><label for="uf-rd-' . (int) $t->id . '">More detail (optional)</label><textarea id="uf-rd-' . (int) $t->id . '" name="uf_t_detail" maxlength="500" rows="2"></textarea>'
		. '<button type="submit" class="uf-btn">Send report</button></form></details>';
	return $h . '</li>';
}

function ukfd_tips_form( $vid, $has_tips ) {
	if ( ! ukfd_tips_on() && ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$types = ukfd_tips_types();
	$cy    = (int) current_time( 'Y' );
	$cm    = (int) current_time( 'n' );
	$chips = '';
	foreach ( $types as $k => $l ) {
		$chips .= '<input type="radio" name="uf_t_tip_type" id="uf-tt-' . esc_attr( $k ) . '" value="' . esc_attr( $k ) . '" required><label for="uf-tt-' . esc_attr( $k ) . '">' . esc_html( $l ) . '</label>';
	}
	$mo = '';
	for ( $m = 1; $m <= 12; $m++ ) {
		$mo .= '<option value="' . $m . '"' . selected( $m, $cm, false ) . '>' . esc_html( gmdate( 'F', gmmktime( 0, 0, 0, $m, 1, 2000 ) ) ) . '</option>';
	}
	$yo = '';
	for ( $y = $cy; $y >= $cy - 5; $y-- ) {
		$yo .= '<option value="' . $y . '">' . $y . '</option>';
	}
	$tt = function_exists( 'ukfd_timetrap' ) ? ukfd_timetrap() : (string) time();
	return '<details class="uf-tipform"' . ( isset( $_GET['uf_tip'] ) && 'err' === $_GET['uf_tip'] ? ' open' : '' ) . '><summary>' . ( $has_tips ? 'Fished here? Share a tip' : '<b>Fished here?</b> <span class="uf-tips-lnk">Share a tip</span>' ) . '</summary>'
		. '<form method="post" enctype="multipart/form-data" action="' . esc_url( get_permalink( $vid ) ) . '" novalidate>'
		. wp_nonce_field( 'ukfd_tip_add_' . $vid, '_wpnonce', true, false )
		. '<input type="hidden" name="ukfd_tips_do" value="add"><input type="hidden" name="uf_t_venue" value="' . (int) $vid . '"><input type="hidden" name="uf_tt" value="' . esc_attr( $tt ) . '">'
		. '<p class="uf-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="uf_hp" tabindex="-1" autocomplete="off"></label></p>'
		. '<fieldset class="uf-tipchips"><legend>What is your tip about?</legend><div>' . $chips . '</div></fieldset>'
		. '<fieldset class="uf-tipwhen"><legend>When did you fish here?</legend><div><label class="uf-sr" for="uf-tm">Month</label><select id="uf-tm" name="uf_t_month">' . $mo . '</select><label class="uf-sr" for="uf-ty">Year</label><select id="uf-ty" name="uf_t_year">' . $yo . '</select></div></fieldset>'
		. '<p class="uf-fld"><label for="uf-tpeg">Peg or swim <span>(optional)</span></label><input id="uf-tpeg" name="uf_t_peg" type="text" maxlength="40" autocomplete="off" placeholder="e.g. Peg 12"></p>'
		. '<p class="uf-fld"><label for="uf-tbody">Your tip</label><textarea id="uf-tbody" name="uf_t_body" maxlength="' . UKFD_TIPS_MAX . '" rows="5" required data-uf-count aria-describedby="uf-tbody-h"></textarea><span class="uf-tip-count" aria-live="polite">0 / ' . UKFD_TIPS_MAX . '</span>'
		. '<span class="uf-help" id="uf-tbody-h">Practical and about this venue: swims, baits that worked, what to bring. Please no names of bailiffs, other anglers or club volunteers, no phone numbers and no private ways in. Links are removed.</span></p>'
		. '<fieldset class="uf-tipw" data-uf-weight><legend>Catch weight <span>(optional, shown as “angler reported”)</span></legend><div><label for="uf-tlb">lb</label><input id="uf-tlb" name="uf_t_lb" type="number" inputmode="numeric" min="0" max="99"><label for="uf-toz">oz</label><input id="uf-toz" name="uf_t_oz" type="number" inputmode="numeric" min="0" max="15"></div></fieldset>'
		. '<p class="uf-fld"><label for="uf-tph">Photo <span>(optional)</span></label><input id="uf-tph" name="uf_t_photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="uf-tph-h"><span class="uf-help" id="uf-tph-h">JPEG, PNG or WebP, up to 8 MB. No faces of other people and no car number plates. We remove location and camera data from every photo.</span></p>'
		. '<p class="uf-chk"><input id="uf-tdisc" type="checkbox" name="uf_t_disclosed" value="1"><label for="uf-tdisc">I work for or own this venue, or was given something by it (an incentivised tip)</label></p>'
		. '<p class="uf-help">If you tick this, your tip is shown labelled “Connected or incentivised”. We never pay or reward anyone for tips.</p>'
		. '<p class="uf-tipsend"><button type="submit" class="uf-btn-gold">Send tip for checking</button></p>'
		. '<p class="uf-help">Every tip is checked before it appears. <a href="' . esc_url( home_url( '/tips-policy/' ) ) . '">How tips work</a></p>'
		. '</form></details>';
}

/* Hook into the venue page: after the official sections, before Reviews/Nearby. Needs the one-line call in inc/venue.php. */

/* ---------------- Assets ---------------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'gd_place' ) || ! ukfd_tips_visible() ) {
		return;
	}
	$v = defined( 'UKFD_VER' ) ? UKFD_VER : '1';
	wp_enqueue_style( 'ukfd-tips', get_stylesheet_directory_uri() . '/assets/css/tips.css', array( 'ukfd' ), $v );
	wp_enqueue_script( 'ukfd-tips', get_stylesheet_directory_uri() . '/assets/js/tips.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
}, 40 );

/* ---------------- Handlers ---------------- */
function ukfd_tips_back( $vid, $msg, $err = '' ) {
	if ( $err && get_current_user_id() ) {
		set_transient( 'ukfd_tip_err_' . get_current_user_id(), $err, 10 * MINUTE_IN_SECONDS );
	}
	$u = $vid && 'gd_place' === get_post_type( $vid ) ? get_permalink( $vid ) : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'uf_tip', $msg, $u ) . '#uf-tips', 303 );
	exit;
}
/*
 * Front-end forms post to the venue page itself (not admin-post.php): GeoDirectory sends signed-in subscribers
 * away from anything under /wp-admin/, so admin-post.php only works here for moderators.
 */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ukfd_tips_do'] ) || ! is_singular( 'gd_place' ) ) {
		return;
	}
	$do = sanitize_key( $_POST['ukfd_tips_do'] );
	if ( 'add' === $do ) {
		ukfd_tips_handle_add();
	} elseif ( 'reply' === $do ) {
		ukfd_tips_handle_reply();
	} elseif ( 'report' === $do ) {
		ukfd_tips_handle_report();
	}
}, 1 );
function ukfd_tips_handle_add() {
	global $wpdb;
	ukfd_tips_install();
	$vid = absint( $_POST['uf_t_venue'] ?? 0 );
	$uid = get_current_user_id();
	if ( ! $uid ) {
		$l = ukfd_tips_signin_url( $vid );
		wp_safe_redirect( $l['in'] );
		exit;
	}
	if ( ! $vid || 'gd_place' !== get_post_type( $vid ) || 'publish' !== get_post_status( $vid ) ) {
		wp_die( 'Unknown venue.', 400 );
	}
	if ( ! ukfd_tips_on() && ! current_user_can( 'manage_options' ) ) {
		ukfd_tips_back( $vid, 'off' );
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'ukfd_tip_add_' . $vid ) ) {
		ukfd_tips_back( $vid, 'err', 'Your session ran out. Please send the tip again.' );
	}
	if ( '' !== (string) ( $_POST['uf_hp'] ?? '' ) || ( function_exists( 'ukfd_timetrap_ok' ) && ! ukfd_timetrap_ok( wp_unslash( $_POST['uf_tt'] ?? '' ) ) ) ) {
		ukfd_tips_back( $vid, 'err', 'Please wait a moment before sending, then try again.' );
	}
	if ( ukfd_tips_is_venue_user( $uid, $vid ) ) {
		ukfd_tips_back( $vid, 'own' );
	}
	if ( get_user_meta( $uid, 'ukfd_tips_blocked', true ) ) {
		ukfd_tips_back( $vid, 'blocked' ); // sanction (tips policy): account may no longer post tips
	}
	$t = ukfd_tips_table();
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND created_at > %s", $uid, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	if ( $n >= 5 ) {
		ukfd_tips_back( $vid, 'limit' );
	}
	$type = sanitize_key( $_POST['uf_t_tip_type'] ?? '' );
	$m    = absint( $_POST['uf_t_month'] ?? 0 );
	$y    = absint( $_POST['uf_t_year'] ?? 0 );
	$body = ukfd_tips_clean_text( wp_unslash( $_POST['uf_t_body'] ?? '' ) );
	$peg  = ukfd_tips_clean_text( wp_unslash( $_POST['uf_t_peg'] ?? '' ), 40 );
	$cy   = (int) current_time( 'Y' );
	$errs = array();
	if ( ! isset( ukfd_tips_types()[ $type ] ) ) {
		$errs[] = 'choose what your tip is about';
	}
	if ( $m < 1 || $m > 12 || $y < $cy - 5 || $y > $cy || ( $y * 12 + $m ) > ( $cy * 12 + (int) current_time( 'n' ) ) ) {
		$errs[] = 'choose the month and year you fished (not in the future)';
	}
	if ( mb_strlen( $body ) < 20 ) {
		$errs[] = 'write a tip of at least 20 characters';
	}
	$lb = '' === trim( (string) ( $_POST['uf_t_lb'] ?? '' ) ) ? null : absint( $_POST['uf_t_lb'] );
	$oz = '' === trim( (string) ( $_POST['uf_t_oz'] ?? '' ) ) ? null : absint( $_POST['uf_t_oz'] );
	if ( 'catch' !== $type ) {
		$lb = null;
		$oz = null;
	}
	if ( null !== $lb && $lb > 99 || null !== $oz && $oz > 15 ) {
		$errs[] = 'check the catch weight (up to 99lb 15oz)';
	}
	if ( null === $lb && null !== $oz ) {
		$lb = 0;
	}
	if ( null !== $lb && null === $oz ) {
		$oz = 0;
	}
	$ph = array( '', 0, 0 );
	if ( ! $errs && ! empty( $_FILES['uf_t_photo']['name'] ) ) {
		$res = ukfd_tips_store_photo( $_FILES['uf_t_photo'] );
		if ( is_wp_error( $res ) ) {
			$errs[] = rtrim( lcfirst( $res->get_error_message() ), '.' );
		} else {
			$ph = $res;
		}
	}
	if ( $errs ) {
		ukfd_tips_back( $vid, 'err', 'Please ' . implode( ', ', $errs ) . '.' );
	}
	$wpdb->insert( $t, array(
		'venue_id'     => $vid,
		'user_id'      => $uid,
		'tip_type'     => $type,
		'month_fished' => $m,
		'year_fished'  => $y,
		'peg'          => $peg,
		'body'         => $body,
		'weight_lb'    => $lb,
		'weight_oz'    => $oz,
		'photo'        => $ph[0],
		'photo_w'      => $ph[1],
		'photo_h'      => $ph[2],
		'disclosed'    => empty( $_POST['uf_t_disclosed'] ) ? 0 : 1,
		'status'       => 'pending',
		'created_at'   => current_time( 'mysql' ),
	) );
	ukfd_tips_back( $vid, 'sent' );
}

function ukfd_tips_handle_reply() {
	global $wpdb;
	$id  = absint( $_POST['uf_t_tip'] ?? 0 );
	$t   = ukfd_tips_table();
	$tip = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) );
	if ( ! $tip || 'approved' !== $tip->status ) {
		wp_die( 'Unknown tip.', 400 );
	}
	$vid = (int) $tip->venue_id;
	if ( ! ukfd_tips_on() || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'ukfd_tip_reply_' . $id ) || ! ukfd_tips_is_venue_user( get_current_user_id(), $vid ) ) {
		ukfd_tips_back( $vid, 'err', 'Only the verified venue account can reply to tips here.' );
	}
	$body = ukfd_tips_clean_text( wp_unslash( $_POST['uf_t_body'] ?? '' ) );
	if ( mb_strlen( $body ) < 5 ) {
		ukfd_tips_back( $vid, 'err', 'Please write a reply.' );
	}
	$wpdb->update( $t, array( 'reply_body' => $body, 'reply_user' => get_current_user_id(), 'reply_status' => 'pending', 'reply_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
	ukfd_tips_back( $vid, 'replied' );
}

function ukfd_tips_handle_report() {
	global $wpdb;
	$id  = absint( $_POST['uf_t_tip'] ?? 0 );
	$t   = ukfd_tips_table();
	$tip = $id && (int) get_option( 'ukfd_tips_db', 0 ) ? $wpdb->get_row( $wpdb->prepare( "SELECT id, venue_id, status FROM $t WHERE id = %d", $id ) ) : null;
	if ( ! $tip || 'approved' !== $tip->status ) {
		wp_die( 'Unknown tip.', 400 );
	}
	$vid = (int) $tip->venue_id;
	if ( ! ukfd_tips_visible() || '' !== (string) ( $_POST['uf_hp'] ?? '' ) ) {
		ukfd_tips_back( $vid, 'reported' );
	}
	$reason = sanitize_key( $_POST['uf_t_reason'] ?? '' );
	if ( ! isset( ukfd_tips_report_reasons()[ $reason ] ) ) {
		ukfd_tips_back( $vid, 'err', 'Please choose what the problem is.' );
	}
	$ip   = substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . gmdate( 'Y-m-d' ), wp_salt( 'nonce' ) ), 0, 16 ); // daily-salted, not reversible
	$key  = 'ukfd_tiprep_' . $ip;
	$hits = (int) get_transient( $key );
	if ( $hits >= 10 ) {
		ukfd_tips_back( $vid, 'reported' );
	}
	set_transient( $key, $hits + 1, DAY_IN_SECONDS );
	$wpdb->insert( ukfd_tips_rtable(), array(
		'tip_id'     => $id,
		'reason'     => $reason,
		'detail'     => ukfd_tips_clean_text( wp_unslash( $_POST['uf_t_detail'] ?? '' ), 500 ),
		'user_id'    => get_current_user_id(),
		'ip_hash'    => $ip,
		'created_at' => current_time( 'mysql' ),
	) );
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET reports = reports + 1 WHERE id = %d", $id ) );
	ukfd_tips_back( $vid, 'reported' );
}

/* Redirect-back pages (?uf_tip=…) are not separate pages for search engines: noindex,follow (Yoast and core). */
function ukfd_tips_msg_url() {
	return isset( $_GET['uf_tip'] ) && is_singular( 'gd_place' );
}
add_filter( 'wpseo_robots', function ( $s ) {
	return ukfd_tips_msg_url() ? 'noindex, follow' : $s;
}, 999 );
add_filter( 'wpseo_robots_array', function ( $r ) {
	if ( ukfd_tips_msg_url() ) {
		$r['index']  = 'noindex';
		$r['follow'] = 'follow';
	}
	return $r;
}, 999 );
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_tips_msg_url() ) {
		unset( $r['index'] );
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
}, 999 );

/* ---------------- Moderation screen ---------------- */
function ukfd_tips_counts() {
	global $wpdb;
	if ( (int) get_option( 'ukfd_tips_db', 0 ) < 1 ) {
		return array();
	}
	$t   = ukfd_tips_table();
	$out = array();
	foreach ( $wpdb->get_results( "SELECT status, COUNT(*) n FROM $t GROUP BY status" ) as $row ) {
		$out[ $row->status ] = (int) $row->n;
	}
	$out['replies'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE reply_status = 'pending'" );
	$out['reports'] = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT tip_id) FROM ' . ukfd_tips_rtable() . ' WHERE resolved = 0' );
	return $out;
}
add_action( 'admin_menu', function () {
	$c = ukfd_tips_counts();
	$n = ( $c['pending'] ?? 0 ) + ( $c['replies'] ?? 0 ) + ( $c['reports'] ?? 0 );
	add_menu_page( 'Angler tips', 'Angler tips' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'edit_others_posts', 'ukfd-tips', 'ukfd_tips_admin_page', 'dashicons-format-chat', 27 );
} );

add_action( 'admin_post_ukfd_tip_mod', function () {
	global $wpdb;
	if ( ! ukfd_tips_can_moderate() ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'ukfd_tip_mod' );
	$id  = absint( $_POST['tip'] ?? 0 );
	$t   = ukfd_tips_table();
	$tip = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) );
	$tab = sanitize_key( $_POST['tab'] ?? 'pending' );
	if ( ! $tip ) {
		wp_die( 'Unknown tip.', 400 );
	}
	$do     = sanitize_key( $_POST['do'] ?? '' );
	$note   = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	$reason = sanitize_key( $_POST['reason'] ?? '' );
	$base   = array( 'mod_by' => get_current_user_id(), 'mod_at' => current_time( 'mysql' ) );
	$done   = '';
	switch ( $do ) {
		case 'approve':
			$wpdb->update( $t, $base + array( 'status' => 'approved', 'mod_reason' => '', 'mod_note' => $note ), array( 'id' => $id ) );
			ukfd_tips_publish_photo( $tip->photo );
			$done = 'approved';
			break;
		case 'lead':
			$wpdb->update( $t, $base + array( 'status' => 'lead', 'mod_reason' => '', 'mod_note' => $note ), array( 'id' => $id ) );
			ukfd_tips_hide_photo( $tip->photo );
			$done = 'held';
			break;
		case 'reject':
			if ( ! isset( ukfd_tips_reject_reasons()[ $reason ] ) || ( 'other' === $reason && '' === $note ) ) {
				wp_safe_redirect( add_query_arg( array( 'page' => 'ukfd-tips', 'tab' => $tab, 'done' => 'needreason' ), admin_url( 'admin.php' ) ) );
				exit;
			}
			$wpdb->update( $t, $base + array( 'status' => 'rejected', 'mod_reason' => $reason, 'mod_note' => $note ), array( 'id' => $id ) );
			ukfd_tips_hide_photo( $tip->photo );
			$done = 'rejected';
			break;
		case 'delphoto':
			ukfd_tips_delete_photo( $tip->photo );
			$wpdb->update( $t, array( 'photo' => '', 'photo_w' => 0, 'photo_h' => 0 ), array( 'id' => $id ) );
			$done = 'photo';
			break;
		case 'reply_ok':
			$wpdb->update( $t, array( 'reply_status' => 'approved' ), array( 'id' => $id ) );
			$done = 'reply';
			break;
		case 'reply_no':
			$wpdb->update( $t, array( 'reply_status' => 'rejected' ), array( 'id' => $id ) );
			$done = 'reply';
			break;
		case 'reports_done':
			$wpdb->update( ukfd_tips_rtable(), array( 'resolved' => 1 ), array( 'tip_id' => $id ) );
			$done = 'reports';
			break;
	}
	ukfd_tips_flush_venue( $tip->venue_id );
	wp_safe_redirect( add_query_arg( array( 'page' => 'ukfd-tips', 'tab' => $tab, 'done' => $done ), admin_url( 'admin.php' ) ) );
	exit;
} );

function ukfd_tips_admin_page() {
	global $wpdb;
	if ( ! ukfd_tips_can_moderate() ) {
		return;
	}
	ukfd_tips_install();
	$t    = ukfd_tips_table();
	$c    = ukfd_tips_counts();
	$tabs = array(
		'pending'  => 'Waiting (' . ( $c['pending'] ?? 0 ) . ')',
		'lead'     => 'Held as leads (' . ( $c['lead'] ?? 0 ) . ')',
		'reports'  => 'Reported (' . ( $c['reports'] ?? 0 ) . ')',
		'replies'  => 'Venue replies (' . ( $c['replies'] ?? 0 ) . ')',
		'approved' => 'Live (' . ( $c['approved'] ?? 0 ) . ')',
		'rejected' => 'Rejected (' . ( $c['rejected'] ?? 0 ) . ')',
	);
	$tab = sanitize_key( $_GET['tab'] ?? 'pending' );
	$tab = isset( $tabs[ $tab ] ) ? $tab : 'pending';
	echo '<div class="wrap ukfd-tips-admin"><h1>Angler tips</h1>';
	echo '<style>.ukfd-tips-admin .tipcard{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #2f7a4a;padding:12px 16px;margin:12px 0;max-width:980px}.ukfd-tips-admin .tipcard.flagged{border-left-color:#d63638}.ukfd-tips-admin .tipbody{font-size:15px;white-space:pre-wrap;background:#f6f7f7;padding:8px 10px}.ukfd-tips-admin .flags li{color:#b32d2e;font-weight:600}.ukfd-tips-admin .acts{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-top:8px}.ukfd-tips-admin .acts textarea{width:320px;height:52px}.ukfd-tips-admin img{max-width:240px;height:auto;border:1px solid #ccc}.ukfd-tips-admin .acts .button-primary{background:#2271b1;border-color:#2271b1;color:#fff}.ukfd-tips-admin .guide{max-width:980px;background:#fff8e5;border:1px solid #dba617;padding:8px 16px}</style>';
	if ( ! ukfd_tips_on() ) {
		echo '<div class="notice notice-info"><p>Tips are switched <b>off</b> for the public (Settings › Everything Carp). Admins see a preview on venue pages.</p></div>';
	}
	$done = sanitize_key( $_GET['done'] ?? '' );
	$dm   = array( 'approved' => 'Tip approved and now on the venue page.', 'held' => 'Tip held as a lead. Recheck the official source before changing any venue fact.', 'rejected' => 'Tip rejected with a reason.', 'photo' => 'Photo removed.', 'reply' => 'Venue reply updated.', 'reports' => 'Reports marked as dealt with.', 'needreason' => 'Choose a reason to reject (and add a note for “Other”).' );
	if ( isset( $dm[ $done ] ) ) {
		echo '<div class="notice ' . ( 'needreason' === $done ? 'notice-error' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( $dm[ $done ] ) . '</p></div>';
	}
	echo '<details class="guide" open><summary><b>How to moderate</b></summary><ul style="list-style:disc;margin-left:20px">'
		. '<li><b>Approve</b> genuine, practical tips, including negative ones. Never remove a genuine tip just because it is critical or the venue dislikes it.</li>'
		. '<li><b>Hold as a lead</b> when a tip says a rule, price, night policy or access has changed. Recheck the venue’s official source; never change a venue fact from a tip. Approve later only if it does not contradict the official rules.</li>'
		. '<li><b>Reject</b> (with a reason) tips that encourage breaking rules or the law, abuse, name bailiffs/anglers/club volunteers, share phone numbers or other personal details, describe private or unofficial access routes, or have photos showing other people’s faces or number plates. Remove just the photo if only the photo is the problem.</li>'
		. '<li>Check the “connected or incentivised” tick. If a tip looks like it comes from the venue or a rival but is not disclosed, reject it as “Connection not disclosed”.</li>'
		. '<li>Reports never hide a tip on their own. Look at the tip again and decide.</li></ul></details>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $k => $l ) {
		echo '<a class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'ukfd-tips', 'tab' => $k ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $l ) . '</a>';
	}
	echo '</nav>';
	if ( 'replies' === $tab ) {
		$rows = $wpdb->get_results( "SELECT * FROM $t WHERE reply_status = 'pending' ORDER BY reply_at ASC LIMIT 100" );
	} elseif ( 'reports' === $tab ) {
		$rows = $wpdb->get_results( "SELECT t.* FROM $t t WHERE t.id IN (SELECT tip_id FROM " . ukfd_tips_rtable() . ' WHERE resolved = 0) ORDER BY t.id DESC LIMIT 100' );
	} else {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = %s ORDER BY created_at " . ( 'pending' === $tab ? 'ASC' : 'DESC' ) . ' LIMIT 100', $tab ) );
	}
	if ( ! $rows ) {
		echo '<p>Nothing here.</p></div>';
		return;
	}
	$types = ukfd_tips_types();
	foreach ( $rows as $r ) {
		$u     = get_userdata( (int) $r->user_id );
		$flags = ukfd_tips_flags( $r->body . ' ' . $r->peg );
		$vlink = get_permalink( $r->venue_id );
		echo '<div class="tipcard' . ( $flags ? ' flagged' : '' ) . '">';
		echo '<p><b><a href="' . esc_url( $vlink ) . '#uf-tips" target="_blank">' . esc_html( get_the_title( $r->venue_id ) ) . '</a></b> · ' . esc_html( $types[ $r->tip_type ] ?? $r->tip_type ) . ' · fished ' . esc_html( ukfd_tips_month_name( $r->month_fished ) . ' ' . $r->year_fished ) . ( $r->peg ? ' · ' . esc_html( $r->peg ) : '' ) . ' · sent ' . esc_html( mysql2date( 'j M Y H:i', $r->created_at ) ) . ' · #' . (int) $r->id . '</p>';
		echo '<p>By ' . ( $u ? '<a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a> (' . esc_html( $u->user_email ) . ', registered ' . esc_html( mysql2date( 'j M Y', $u->user_registered ) ) . ')' : 'deleted account' ) . ( (int) $r->disclosed ? ' · <b>Ticked: connected or incentivised</b> (shown labelled)' : '' ) . '</p>';
		echo '<div class="tipbody">' . esc_html( $r->body ) . '</div>';
		if ( '' !== ( $w = ukfd_tips_weight( $r ) ) ) {
			echo '<p>Catch weight: ' . esc_html( $w ) . ' (angler reported)</p>';
		}
		if ( $r->photo ) {
			echo '<p><img src="' . esc_url( add_query_arg( array( 'action' => 'ukfd_tip_photo', 'f' => $r->photo ), admin_url( 'admin-post.php' ) ) ) . '" alt="Photo sent with tip ' . (int) $r->id . '"><br><small>Check for other people’s faces and number plates. Location and camera data were removed on upload.</small></p>';
		}
		if ( $flags ) {
			echo '<ul class="flags">';
			foreach ( $flags as $f ) {
				echo '<li>' . esc_html( $f ) . '</li>';
			}
			echo '</ul>';
		}
		if ( $r->mod_reason || $r->mod_note ) {
			echo '<p><i>' . esc_html( trim( ( ukfd_tips_reject_reasons()[ $r->mod_reason ] ?? '' ) . ( $r->mod_note ? ' — ' . $r->mod_note : '' ), ' —' ) ) . '</i></p>';
		}
		if ( $r->reports ) {
			$reps = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ukfd_tips_rtable() . ' WHERE tip_id = %d ORDER BY id DESC LIMIT 20', $r->id ) );
			echo '<p><b>Reports (' . (int) $r->reports . '):</b></p><ul style="list-style:disc;margin-left:20px">';
			foreach ( $reps as $rp ) {
				echo '<li>' . esc_html( ( ukfd_tips_report_reasons()[ $rp->reason ] ?? $rp->reason ) . ( $rp->detail ? ': ' . $rp->detail : '' ) . ' (' . mysql2date( 'j M Y', $rp->created_at ) . ( $rp->resolved ? ', dealt with' : '' ) . ')' ) . '</li>';
			}
			echo '</ul>';
		}
		if ( $r->reply_body ) {
			$ru = get_userdata( (int) $r->reply_user );
			echo '<p><b>Venue reply</b> (' . esc_html( $r->reply_status ) . ', by ' . esc_html( $ru ? $ru->display_name : 'deleted account' ) . '):</p><div class="tipbody">' . esc_html( $r->reply_body ) . '</div>';
		}
		$form = function ( $inner ) use ( $r, $tab ) {
			return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'ukfd_tip_mod', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="ukfd_tip_mod"><input type="hidden" name="tip" value="' . (int) $r->id . '"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">' . $inner . '</form>';
		};
		echo '<div class="acts">';
		if ( 'replies' === $tab ) {
			echo $form( '<button class="button button-primary" name="do" value="reply_ok">Approve reply</button> <button class="button" name="do" value="reply_no">Reject reply</button>' ); // phpcs:ignore
		} else {
			if ( 'approved' !== $r->status ) {
				echo $form( '<button class="button button-primary" name="do" value="approve">Approve</button>' ); // phpcs:ignore
			}
			if ( 'lead' !== $r->status ) {
				echo $form( '<label>Lead note<br><textarea name="note" placeholder="What to recheck, and where"></textarea></label> <button class="button" name="do" value="lead">Hold as lead</button>' ); // phpcs:ignore
			}
			if ( 'rejected' !== $r->status ) {
				$opts = '<option value="">Reason…</option>';
				foreach ( ukfd_tips_reject_reasons() as $k => $l ) {
					$opts .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
				}
				echo $form( '<label>Reject reason<br><select name="reason" required>' . $opts . '</select></label> <label>Note<br><textarea name="note"></textarea></label> <button class="button" name="do" value="reject">' . ( 'approved' === $r->status ? 'Take down' : 'Reject' ) . '</button>' ); // phpcs:ignore
			}
			if ( $r->photo ) {
				echo $form( '<button class="button" name="do" value="delphoto">Remove photo only</button>' ); // phpcs:ignore
			}
			if ( 'reports' === $tab ) {
				echo $form( '<button class="button" name="do" value="reports_done">Reports dealt with (keep tip as it is)</button>' ); // phpcs:ignore
			}
		}
		echo '</div></div>';
	}
	echo '</div>';
}
