<?php
/**
 * "Report a change" (local build, approved by Damon 29 Sep 2026).
 * - Venue pages link to /report-a-change/?venue=ID (under the H1 trust line, in Key facts, and in the "Not yet listed" line).
 * - The page (slug report-a-change, template page-report-a-change.html, block ukfd/report-change) shows a short form.
 * - Reports are saved as the private post type ukfd_report ("Venue reports" in wp-admin) with status
 *   New / Checked / Fixed / Rejected and the venue ID in meta. Venue data is NEVER changed automatically.
 * - Spam: honeypot, signed minimum time-to-submit, per-IP rate limit (only an HMAC hash of the IP is kept, in a
 *   short-lived transient, never on the report), WordPress nonce. Cloudflare Turnstile switches on with the same
 *   UKFD_TURNSTILE_SITE / UKFD_TURNSTILE_SECRET constants as the sign-up form; extra checks can hook
 *   the 'ukfd_report_spam_ok' filter and the 'ukfd_report_form_extra' action.
 * - Each report emails ukfd_report_recipient() (UKFD_REPORT_EMAIL in wp-config.php, else admin email; locally captured by mu-plugins/ukfd-local-mail-log.php).
 */
defined( 'ABSPATH' ) || exit;

/**
 * 1.5.52: who receives report-a-change emails. Set it in wp-config.php on the live site, e.g.
 *   define( 'UKFD_REPORT_EMAIL', 'reports@example.co.uk' );
 * Falls back to the older UKFD_REPORT_TO constant, then the site admin email. Only ever used as the
 * wp_mail() recipient: never printed on a page, in markup, JSON, headers sent to the visitor or the report record.
 */
function ukfd_report_recipient() {
	foreach ( array( 'UKFD_REPORT_EMAIL', 'UKFD_REPORT_TO' ) as $c ) {
		if ( defined( $c ) && is_email( trim( (string) constant( $c ) ) ) ) {
			return trim( (string) constant( $c ) );
		}
	}
	return (string) get_option( 'admin_email' );
}
const UKFD_REPORT_MIN_SECS  = 4;   // minimum time from page load to submit
const UKFD_REPORT_RATE_HOUR = 5;   // reports per IP per hour
const UKFD_REPORT_RATE_DAY  = 15;  // reports per IP per day

function ukfd_report_types() {
	return array(
		'prices'     => 'Prices',
		'rules'      => 'Rules', // 1.5.51: rules and opening times are separate choices (older reports keep 'times')
		'night'      => 'Night fishing',
		'times'      => 'Opening times',
		'contact'    => 'Contact details',
		'membership' => 'Membership or tickets',
		'closed'     => 'Venue closed',
		'pin'        => 'Map pin in the wrong place',
		'other'      => 'Something else',
	);
}
function ukfd_report_statuses() {
	return array( 'ukfd_new' => 'New', 'ukfd_checked' => 'Checked', 'ukfd_fixed' => 'Fixed', 'ukfd_rejected' => 'Rejected' );
}
function ukfd_report_url( $venue_id = 0 ) {
	$u = home_url( '/report-a-change/' );
	return $venue_id ? add_query_arg( 'venue', (int) $venue_id, $u ) : $u;
}
function ukfd_is_report_page() {
	return is_page( 'report-a-change' );
}
/** Published venue post for a report, or null. */
function ukfd_report_venue( $id ) {
	$p = get_post( (int) $id );
	return ( $p && 'gd_place' === $p->post_type && 'publish' === $p->post_status ) ? $p : null;
}

/* ---------------- Post type + statuses ---------------- */
add_action( 'init', function () {
	register_post_type( 'ukfd_report', array(
		'labels'              => array(
			'name'               => 'Venue reports',
			'singular_name'      => 'Venue report',
			'menu_name'          => 'Venue reports',
			'all_items'          => 'All reports',
			'edit_item'          => 'Venue report',
			'search_items'       => 'Search reports',
			'not_found'          => 'No reports yet.',
			'not_found_in_trash' => 'No reports in the bin.',
		),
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
		'menu_position'       => 26,
		'menu_icon'           => 'dashicons-flag',
		'supports'            => array( 'title' ),
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
	) );
	foreach ( ukfd_report_statuses() as $k => $lab ) {
		register_post_status( $k, array(
			'label'                     => $lab,
			'public'                    => false,
			'internal'                  => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of reports */
			'label_count'               => _n_noop( $lab . ' <span class="count">(%s)</span>', $lab . ' <span class="count">(%s)</span>' ),
		) );
	}
	register_block_type( 'ukfd/report-change', array( 'render_callback' => 'ukfd_render_report', 'supports' => array( 'html' => false ) ) );
} );

/* ---------------- Admin: menu badge, columns, report box, status box ---------------- */
function ukfd_report_new_count() {
	$c = wp_count_posts( 'ukfd_report' );
	return (int) ( $c->ukfd_new ?? 0 );
}
add_action( 'admin_menu', function () {
	global $menu;
	$n = ukfd_report_new_count();
	if ( ! $n || ! is_array( $menu ) ) {
		return;
	}
	foreach ( $menu as $i => $m ) {
		if ( 'edit.php?post_type=ukfd_report' === ( $m[2] ?? '' ) ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count" aria-hidden="true">' . $n . '</span><span class="screen-reader-text">' . $n . ' new</span></span>';
		}
	}
}, 99 );
add_filter( 'manage_ukfd_report_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Report', 'ukfd_venue' => 'Venue', 'ukfd_types' => "What's changed", 'ukfd_owner' => 'Owner?', 'ukfd_status' => 'Status', 'date' => 'Received' );
} );
add_action( 'manage_ukfd_report_posts_custom_column', function ( $col, $id ) {
	if ( 'ukfd_venue' === $col ) {
		$v = (int) get_post_meta( $id, '_ukfd_venue_id', true );
		echo $v ? '<a href="' . esc_url( get_permalink( $v ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $v ) ) . '</a> <span class="description">(#' . $v . ')</span>' : '–';
	} elseif ( 'ukfd_types' === $col ) {
		echo esc_html( implode( ', ', array_intersect_key( ukfd_report_types(), array_flip( (array) get_post_meta( $id, '_ukfd_types', true ) ) ) ) );
	} elseif ( 'ukfd_owner' === $col ) {
		$o = get_post_meta( $id, '_ukfd_owner', true ); echo 'yes' === $o ? '<b>Yes</b>' : ( 'unsure' === $o ? 'Not sure / fishes here' : ( 'no' === $o ? 'No' : '—' ) );
	} elseif ( 'ukfd_status' === $col ) {
		echo esc_html( ukfd_report_statuses()[ get_post_status( $id ) ] ?? get_post_status( $id ) );
	}
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'ukfd_report' === $post->post_type ) {
		unset( $a['inline hide-if-no-js'], $a['view'] );
	}
	return $a;
}, 10, 2 );
add_filter( 'display_post_states', function ( $states, $post ) {
	return 'ukfd_report' === $post->post_type ? array() : $states;
}, 10, 2 );
add_filter( 'bulk_actions-edit-ukfd_report', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );
add_action( 'add_meta_boxes_ukfd_report', function ( $post ) {
	remove_meta_box( 'submitdiv', 'ukfd_report', 'side' );
	remove_meta_box( 'slugdiv', 'ukfd_report', 'normal' );
	add_meta_box( 'ukfd_report_box', 'Report', 'ukfd_report_admin_box', 'ukfd_report', 'normal', 'high' );
	add_meta_box( 'ukfd_report_status', 'Status', 'ukfd_report_status_box', 'ukfd_report', 'side', 'high' );
} );
function ukfd_report_admin_box( $post ) {
	$v   = (int) get_post_meta( $post->ID, '_ukfd_venue_id', true );
	$src = (string) get_post_meta( $post->ID, '_ukfd_source', true );
	$em  = (string) get_post_meta( $post->ID, '_ukfd_email', true );
	$rows = array(
		'Venue'          => $v ? '<a href="' . esc_url( get_permalink( $v ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $v ) ) . '</a> (#' . $v . ') · <a href="' . esc_url( admin_url( 'post.php?post=' . $v . '&action=edit' ) ) . '">edit venue</a>' : '–',
		"What's changed" => esc_html( implode( ', ', array_intersect_key( ukfd_report_types(), array_flip( (array) get_post_meta( $post->ID, '_ukfd_types', true ) ) ) ) ),
		'Details'        => nl2br( esc_html( $post->post_content ) ),
		'Official source' => $src ? '<a href="' . esc_url( $src ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $src ) . '</a>' : '–',
		'Owner or runs the club' => 'yes' === get_post_meta( $post->ID, '_ukfd_owner', true ) ? 'Yes (not verified)' : 'No',
		'Reply email'    => $em ? '<a href="mailto:' . esc_attr( $em ) . '">' . esc_html( $em ) . '</a>' : '– (none given)',
		'Received'       => esc_html( get_the_date( 'j M Y, H:i', $post ) ),
	);
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $rows as $k => $h ) {
		echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . $h . '</td></tr>'; // phpcs:ignore -- escaped above
	}
	echo '</tbody></table><p class="description">Check the venue\'s official website before changing anything. This report never changes the venue by itself.</p>';
}
function ukfd_report_status_box( $post ) {
	wp_nonce_field( 'ukfd_report_status', '_ukfd_rs' );
	echo '<input type="hidden" name="original_post_status" value="' . esc_attr( $post->post_status ) . '">';
	echo '<p><label for="ukfd-rstatus"><b>Status</b></label><br><select id="ukfd-rstatus" name="post_status" style="width:100%">';
	foreach ( ukfd_report_statuses() as $k => $lab ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $post->post_status, $k, false ) . '>' . esc_html( $lab ) . '</option>';
	}
	echo '</select></p><p><input type="submit" name="save" class="button button-primary" value="Save status"></p>';
	if ( current_user_can( 'delete_post', $post->ID ) ) {
		echo '<p><a class="submitdelete" style="color:#b32d2e" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">Move to bin</a></p>';
	}
}
/* Only our four statuses are allowed for reports (also stops "publish"/"draft" slipping in from the edit form). */
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( 'ukfd_report' !== $data['post_type'] ) {
		return $data;
	}
	if ( in_array( $data['post_status'], array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
		return $data;
	}
	if ( ! isset( ukfd_report_statuses()[ $data['post_status'] ] ) ) {
		$old                 = ! empty( $postarr['ID'] ) ? get_post_status( $postarr['ID'] ) : '';
		$data['post_status'] = isset( ukfd_report_statuses()[ $old ] ) ? $old : 'ukfd_new';
	}
	return $data;
}, 20, 2 );
/* Restoring from the bin goes back to "New"-style status instead of draft. */
add_filter( 'wp_untrash_post_status', function ( $status, $post_id, $previous ) {
	return 'ukfd_report' === get_post_type( $post_id ) ? ( isset( ukfd_report_statuses()[ $previous ] ) ? $previous : 'ukfd_new' ) : $status;
}, 10, 3 );

/* ---------------- Front end: page setup ---------------- */
add_filter( 'wp_robots', function ( $r ) {
	if ( ukfd_is_report_page() ) {
		$r['noindex'] = true;
	}
	return $r;
} );
add_action( 'template_redirect', function () {
	if ( ukfd_is_report_page() ) {
		nocache_headers();
	}
}, 0 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ukfd_turnstile_on() && ukfd_is_report_page() ) {
		wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'async', 'in_footer' => true ) );
	}
}, 30 );

/* ---------------- Submit handler ---------------- */
$GLOBALS['ukfd_report_err'] = array();
$GLOBALS['ukfd_report_val'] = array();
function ukfd_report_ip_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	return substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 ); // hash only; the IP itself is never stored
}
function ukfd_report_rate_ok( $bump = false ) {
	$k  = ukfd_report_ip_key();
	$h  = (int) get_transient( 'ukfd_rr_h_' . $k );
	$d  = (int) get_transient( 'ukfd_rr_d_' . $k );
	if ( $bump ) {
		set_transient( 'ukfd_rr_h_' . $k, $h + 1, HOUR_IN_SECONDS );
		set_transient( 'ukfd_rr_d_' . $k, $d + 1, DAY_IN_SECONDS );
		return true;
	}
	return $h < UKFD_REPORT_RATE_HOUR && $d < UKFD_REPORT_RATE_DAY;
}
function ukfd_report_time_ok( $v ) {
	$p = explode( '.', (string) $v );
	if ( 2 !== count( $p ) || ! hash_equals( substr( hash_hmac( 'sha256', $p[0], wp_salt( 'nonce' ) ), 0, 20 ), $p[1] ) ) {
		return false;
	}
	$age = time() - (int) $p[0];
	return $age >= UKFD_REPORT_MIN_SECS && $age <= DAY_IN_SECONDS;
}
function ukfd_report_e( $field, $msg ) {
	$GLOBALS['ukfd_report_err'][ $field ] = $msg;
}
add_action( 'template_redirect', function () {
	if ( ! ukfd_is_report_page() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'report' !== ( $_POST['ukfd_form'] ?? '' ) ) {
		return;
	}
	$vid   = (int) ( $_POST['venue'] ?? 0 );
	$venue = ukfd_report_venue( $vid );
	$types = array_values( array_intersect( array_keys( ukfd_report_types() ), array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ?? array() ) ) ) );
	$det   = trim( sanitize_textarea_field( wp_unslash( $_POST['details'] ?? '' ) ) );
	$src   = trim( sanitize_text_field( wp_unslash( $_POST['source'] ?? '' ) ) );
	$own   = sanitize_key( wp_unslash( $_POST['owner'] ?? '' ) );
	$em    = trim( sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) );
	$GLOBALS['ukfd_report_val'] = compact( 'types', 'det', 'src', 'own', 'em' );

	// Honeypot filled in: act as if it worked, save nothing.
	if ( '' !== trim( (string) ( $_POST['website'] ?? '' ) ) ) {
		wp_safe_redirect( add_query_arg( array( 'venue' => $vid, 'sent' => 1 ), ukfd_report_url() ) );
		exit;
	}
	if ( ! $venue ) {
		ukfd_report_e( 'form', 'We could not find that venue. Please go back to the venue page and use its "Report a change" link.' );
		return;
	}
	if ( ! wp_verify_nonce( $_POST['_ukfd'] ?? '', 'ukfd_report_' . $vid ) ) {
		ukfd_report_e( 'form', 'This form has expired. Please check your report and send it again.' );
		return;
	}
	if ( ! ukfd_report_rate_ok() ) {
		ukfd_report_e( 'form', 'You have sent several reports in a short time. Please try again later.' );
		return;
	}
	if ( ! ukfd_report_time_ok( $_POST['ukfd_t'] ?? '' ) ) {
		ukfd_report_e( 'form', 'That was sent very quickly. Please check your report and send it again.' );
		return;
	}
	if ( ! $types ) {
		ukfd_report_e( 'types', "Choose at least one thing that has changed." );
	}
	if ( mb_strlen( $det ) < 10 ) {
		ukfd_report_e( 'details', 'Tell us what has changed (at least 10 characters).' );
	} elseif ( mb_strlen( $det ) > 3000 ) {
		ukfd_report_e( 'details', 'Please keep the details under 3,000 characters.' );
	}
	if ( '' !== $src && ( ! ukfd_url_ok( $src ) || ! preg_match( '#^https?://#i', $src ) || mb_strlen( $src ) > 500 ) ) {
		ukfd_report_e( 'source', 'Enter a full web address starting with https://, or leave this empty.' );
	}
	if ( '' !== $own && ! in_array( $own, array( 'yes', 'no', 'unsure' ), true ) ) {
		ukfd_report_e( 'owner', 'Choose yes or no.' );
	}
	if ( '' !== $em && ! is_email( $em ) ) {
		ukfd_report_e( 'email', 'Enter a valid email address, or leave this empty.' );
	}
	if ( ! apply_filters( 'ukfd_report_spam_ok', ukfd_turnstile_ok(), $_POST ) ) {
		ukfd_report_e( 'form', 'Please confirm you are not a robot and send the report again.' );
	}
	if ( $GLOBALS['ukfd_report_err'] ) {
		return;
	}
	$labels = array_intersect_key( ukfd_report_types(), array_flip( $types ) );
	$title  = html_entity_decode( get_the_title( $venue ), ENT_QUOTES ) . ' – ' . implode( ', ', $labels );
	$rid    = wp_insert_post( array(
		'post_type'    => 'ukfd_report',
		'post_status'  => 'ukfd_new',
		'post_title'   => mb_substr( $title, 0, 180 ),
		'post_content' => $det,
		'post_author'  => get_current_user_id(),
		'meta_input'   => array(
			'_ukfd_venue_id' => $vid,
			'_ukfd_types'    => $types,
			'_ukfd_source'   => $src,
			'_ukfd_owner'    => $own,
			'_ukfd_email'    => $em,
		),
	), true );
	if ( is_wp_error( $rid ) || ! $rid ) {
		ukfd_report_e( 'form', 'Sorry, something went wrong saving your report. Please try again.' );
		return;
	}
	ukfd_report_rate_ok( true );
	ukfd_mail( ukfd_report_recipient(), '[' . ukfd_site_name() . '] Change reported: ' . html_entity_decode( get_the_title( $venue ), ENT_QUOTES ), array(
		'Someone has reported a change on a venue page. Check it against the venue\'s official website before changing anything.',
		'Venue: ' . html_entity_decode( get_the_title( $venue ), ENT_QUOTES ) . ' (#' . $vid . ")\n" . get_permalink( $venue ),
		"What's changed: " . implode( ', ', $labels ),
		"Details:\n" . $det,
		'Official source: ' . ( $src ? $src : '(none given)' ),
		'Owner or runs the club: ' . ( 'yes' === $own ? 'yes (not verified)' : ( $own ? $own : 'not answered' ) ),
		'Reply email: ' . ( $em ? $em : '(none given)' ),
		"Open the report in wp-admin:\n" . admin_url( 'post.php?post=' . $rid . '&action=edit' ),
	) );
	wp_safe_redirect( add_query_arg( array_filter( array( 'venue' => $vid, 'sent' => 1, 'own' => 'yes' === $own ? 1 : 0 ) ), ukfd_report_url() ) );
	exit;
}, 5 );

/* ---------------- Page output ---------------- */
function ukfd_report_ferr( $f ) {
	$e = $GLOBALS['ukfd_report_err'][ $f ] ?? '';
	return $e ? '<span class="uf-ferr" id="uf-r-' . esc_attr( $f ) . '-e"><span class="uf-sr">Error: </span>' . esc_html( $e ) . '</span>' : '';
}
function ukfd_report_inv( $f, $help = '' ) {
	$e  = ! empty( $GLOBALS['ukfd_report_err'][ $f ] );
	$ds = trim( ( $help ? $help . ' ' : '' ) . ( $e ? 'uf-r-' . $f . '-e' : '' ) );
	return ( $e ? ' aria-invalid="true"' : '' ) . ( $ds ? ' aria-describedby="' . esc_attr( $ds ) . '"' : '' );
}
function ukfd_render_report() {
	$vid   = (int) ( $_REQUEST['venue'] ?? 0 );
	$venue = ukfd_report_venue( $vid );
	if ( ! $venue ) {
		$h = ukfd_notice( 'info', 'To report a change, open the venue\'s page and use its <b>Report a change</b> link.' )
			. '<p class="uf-aalt"><a href="' . esc_url( ukfd_places_url() ) . '">Find a venue</a></p>';
		return ukfd_acct_shell( 'Report a change', $h, 'is-report' );
	}
	$vname = html_entity_decode( get_the_title( $venue ), ENT_QUOTES );
	$vurl  = get_permalink( $venue );
	$row   = function_exists( 'ukfd_venue_row' ) ? ukfd_venue_row( $vid ) : null;
	$vloc  = $row ? implode( ', ', array_filter( array( $row['city'] ?? '', $row['county'] ?? '' ) ) ) : '';
	$vbox  = '<div class="uf-rvenue"><span class="uf-rv-l">Venue</span><b>' . esc_html( $vname ) . '</b>' . ( $vloc ? '<span class="uf-rv-loc">' . esc_html( $vloc ) . '</span>' : '' ) . '</div>';

	if ( ! empty( $_GET['sent'] ) && 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$h = '<div class="uf-acard uf-rthanks" role="status"><h2>Thanks, we\'ll check this against the official website</h2><p>Your report about <b>' . esc_html( $vname ) . '</b> is saved. We check every report against the venue\'s official website before changing anything, so it may take a little while to show on the site.</p>'
			. ( ! empty( $_GET['own'] ) && function_exists( 'ukfd_claims_on' ) && ukfd_claims_on() && ! ukfd_venue_claimed( $vid ) ? '<p><b>Run this venue?</b> <a href="' . esc_url( ukfd_claim_url( $vid ) ) . '">Claim this listing</a> so you can suggest updates directly.</p>' : '' )
			. '<p class="uf-abtns"><a class="uf-btn green" href="' . esc_url( $vurl ) . '">Back to ' . esc_html( $vname ) . '</a><a class="uf-btn" href="' . esc_url( ukfd_places_url() ) . '">Find another venue</a></p></div>';
		return ukfd_acct_shell( 'Report a change', $h, 'is-report' );
	}

	$v   = $GLOBALS['ukfd_report_val'];
	$err = $GLOBALS['ukfd_report_err'];
	$h   = '';
	if ( $err ) {
		$names = array( 'types' => "What's changed", 'details' => 'Details', 'source' => 'Link to the official source', 'owner' => 'Owner or club', 'email' => 'Email', 'form' => '' );
		$ids   = array( 'types' => 'uf-r-t-prices', 'details' => 'uf-r-details', 'source' => 'uf-r-source', 'owner' => 'uf-r-own-yes', 'email' => 'uf-r-email' );
		$li    = '';
		foreach ( $err as $f => $m ) {
			$li .= 'form' === $f ? '<li>' . esc_html( $m ) . '</li>' : '<li><a href="#' . esc_attr( $ids[ $f ] ) . '">' . esc_html( $names[ $f ] ) . ': ' . esc_html( $m ) . '</a></li>';
		}
		$h .= '<div class="uf-note-box err uf-rerrs" role="alert" tabindex="-1" id="uf-r-errs"><b>Please fix ' . ( count( $err ) > 1 ? 'these' : 'this' ) . ':</b><ul>' . $li . '</ul></div>';
	}
	$h .= '<p class="uf-lead">Spotted something out of date? Tell us what has changed. We check every report against the venue\'s official website before changing anything.</p>';
	$cb = '';
	foreach ( ukfd_report_types() as $k => $lab ) {
		$cb .= '<span class="uf-chk"><input id="uf-r-t-' . esc_attr( $k ) . '" type="checkbox" name="types[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $v['types'] ?? array(), true ), true, false ) . '><label for="uf-r-t-' . esc_attr( $k ) . '">' . esc_html( $lab ) . '</label></span>';
	}
	$own = $v['own'] ?? '';
	$h  .= '<style>.uf-rform .uf-chk{align-items:center;min-height:44px}.uf-rform .uf-chk label{display:flex;align-items:center;min-height:44px;flex:1;cursor:pointer}.uf-rform .uf-chk input{margin:0}</style>' . '<form class="uf-acard uf-aform uf-rform" method="post" action="' . esc_url( ukfd_report_url( $vid ) ) . '" novalidate>'
		. '<input type="hidden" name="ukfd_form" value="report"><input type="hidden" name="venue" value="' . (int) $vid . '">'
		. wp_nonce_field( 'ukfd_report_' . $vid, '_ukfd', false, false )
		. '<input type="hidden" name="ukfd_t" value="' . esc_attr( ukfd_timetrap() ) . '">'
		. $vbox
		. '<fieldset class="uf-rfs' . ( isset( $err['types'] ) ? ' has-err' : '' ) . '"' . ( isset( $err['types'] ) ? ' aria-describedby="uf-r-types-e"' : '' ) . '><legend>What has changed? <span class="uf-req">(choose one or more)</span></legend>' . ukfd_report_ferr( 'types' ) . '<div class="uf-rgrid">' . $cb . '</div></fieldset>'
		. '<p class="uf-fld' . ( isset( $err['details'] ) ? ' has-err' : '' ) . '"><label for="uf-r-details">Details <span class="uf-req">(required)</span></label><span class="uf-help" id="uf-r-details-h">For example the new price, the new opening times, or what the venue says now.</span>' . ukfd_report_ferr( 'details' )
		. '<textarea id="uf-r-details" name="details" rows="5" required maxlength="3000"' . ukfd_report_inv( 'details', 'uf-r-details-h' ) . '>' . esc_textarea( $v['det'] ?? '' ) . '</textarea></p>'
		. '<p class="uf-fld' . ( isset( $err['source'] ) ? ' has-err' : '' ) . '"><label for="uf-r-source">Link to the official source <span class="uf-opt">(optional)</span></label><span class="uf-help" id="uf-r-source-h">The venue or club page that shows the change, if there is one.</span>' . ukfd_report_ferr( 'source' )
		. '<input id="uf-r-source" name="source" type="url" inputmode="url" autocomplete="url" placeholder="https://" maxlength="500" value="' . esc_attr( $v['src'] ?? '' ) . '"' . ukfd_report_inv( 'source', 'uf-r-source-h' ) . '></p>'
		. '<fieldset class="uf-rfs' . ( isset( $err['owner'] ) ? ' has-err' : '' ) . '"' . ( isset( $err['owner'] ) ? ' aria-describedby="uf-r-owner-e"' : '' ) . '><legend>Are you the owner, or do you run the club? <span class="uf-opt">(optional)</span></legend>' . ukfd_report_ferr( 'owner' )
		. '<div class="uf-rrad"><span class="uf-chk"><input id="uf-r-own-yes" type="radio" name="owner" value="yes"' . checked( 'yes', $own, false ) . '><label for="uf-r-own-yes">Yes</label></span><span class="uf-chk"><input id="uf-r-own-no" type="radio" name="owner" value="no"' . checked( 'no', $own, false ) . '><label for="uf-r-own-no">No</label></span><span class="uf-chk"><input id="uf-r-own-unsure" type="radio" name="owner" value="unsure"' . checked( 'unsure', $own, false ) . '><label for="uf-r-own-unsure">Not sure / I fish here</label></span></div></fieldset>'
		. '<p class="uf-fld' . ( isset( $err['email'] ) ? ' has-err' : '' ) . '"><label for="uf-r-email">Your email <span class="uf-opt">(optional)</span></label><span class="uf-help" id="uf-r-email-h">Only if you would like a reply. We don\'t use it for anything else. Only give an email if you\'re 18 or over.' . ( ( $ppu_r = ukfd_page_url_if_live( 'privacy-policy' ) ) ? ' See our <a href="' . esc_url( $ppu_r ) . '">privacy notice</a>.' : '' ) . '</span>' . ukfd_report_ferr( 'email' )
		. '<input id="uf-r-email" name="email" type="email" inputmode="email" autocomplete="email" maxlength="190" value="' . esc_attr( $v['em'] ?? '' ) . '"' . ukfd_report_inv( 'email', 'uf-r-email-h' ) . '></p>'
		// Honeypot: hidden from people and screen readers; bots tend to fill it in.
		. '<div class="uf-hp" aria-hidden="true"><label for="uf-r-website">Leave this empty</label><input id="uf-r-website" type="text" name="website" value="" tabindex="-1" autocomplete="off"></div>'
		. ( ukfd_turnstile_on() ? '<div class="cf-turnstile" data-sitekey="' . esc_attr( UKFD_TURNSTILE_SITE ) . '" data-appearance="interaction-only"></div>' : '' );
	ob_start();
	do_action( 'ukfd_report_form_extra', $vid ); // e.g. a future Turnstile widget or other check
	$h .= ob_get_clean()
		. '<button type="submit" class="uf-btn green uf-abig">Send report</button>'
		. '</form>'
		. '<p class="uf-aalt"><a href="' . esc_url( $vurl ) . '">Back to ' . esc_html( $vname ) . '</a></p>';
	if ( $err ) {
		$h .= '<script>document.getElementById("uf-r-errs")&&document.getElementById("uf-r-errs").focus();</script>';
	}
	return ukfd_acct_shell( 'Report a change', $h, 'is-report' );
}
