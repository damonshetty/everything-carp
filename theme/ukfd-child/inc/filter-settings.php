<?php
/**
 * 1.5.72 FILTER-SETTINGS: "Filters" settings page (wp-admin > Settings > Filters, administrators only).
 *
 * Lets Damon and Daniel change the public listing filters without a code deploy:
 *   - rename section headings, option labels and the yes/no toggles (display only);
 *   - hide / show a whole section, a toggle or a single option;
 *   - reorder options;
 *   - add a species (matched on that word in the venue's Species field).
 *
 * Stored in the WordPress option 'ukfd_filter_settings' (database = content, so a code deploy never overwrites it).
 * What stays in code (inc/filters.php): the URL keys (walk_up, prebook, members, carp, ...), every matching rule (SQL),
 * the venue-type -> category mapping, the facility / accommodation fields and the "Book online" vetted link list
 * (inc/booking.php). Labels are display only: renaming "Walk-up" never changes the stored booking_type value.
 *
 * Hidden option: not offered in the filter panel or by the smart search, but old links (?species=trout) still work and
 * the venues themselves stay listed. Default (no option saved yet): Trout (species) and Trout fishery (venue type) hidden,
 * so the public filters are carp-led at launch; untick to show them again.
 */
defined( 'ABSPATH' ) || exit;

const UKFD_FS_OPTION = 'ukfd_filter_settings';

/** Groups of options: key => array( default heading, has a section that can be hidden ). */
function ukfd_fs_groups() {
	return array(
		'type'    => 'Venue type',
		'species' => 'Species',
		'ticket'  => 'Ticket type',
		'water'   => 'Water type',
		'fac'     => 'Facilities',
		'acc'     => 'Places to stay on site',
	);
}
/** Yes/no toggles: key => default label. Matching rules stay in inc/filters.php (Book online = vetted link list in inc/booking.php). */
function ukfd_fs_toggles() {
	return array(
		'night' => 'Night fishing',
		'match' => 'Matches & comps',
		'stay'  => 'Places to stay',
		'le10'  => '£10 or less day ticket',
		'spec'  => 'Specimen waters',
		'book'  => 'Book online',
	);
}
/** Defaults used until the page is first saved (and by "Reset to defaults"). Trout hidden at launch (Damon, 11 Oct 2026). */
function ukfd_fs_defaults() {
	return array(
		'v'        => 1,
		'headings' => array(),
		'hide_sec' => array(),
		'toggles'  => array(),
		'groups'   => array(
			'species' => array( 'hidden' => array( 'trout' ) ),
			'type'    => array( 'hidden' => array( 'trout' ) ),
		),
		'custom'   => array(), // species: key => array( 'label' => 'Ide', 'match' => 'ide' )
	);
}
function ukfd_fs() {
	static $s = null;
	if ( null !== $s && ! did_action( 'ukfd_fs_saved' ) ) {
		return $s;
	}
	$o = get_option( UKFD_FS_OPTION, null );
	$s = is_array( $o ) ? array_merge( ukfd_fs_defaults(), $o ) : ukfd_fs_defaults();
	return $s;
}
/** Section heading (Species, Ticket type ...). */
function ukfd_fs_heading( $g ) {
	$h = ukfd_fs()['headings'][ $g ] ?? '';
	return '' !== $h ? $h : ukfd_fs_groups()[ $g ];
}
function ukfd_fs_section_hidden( $g ) {
	return in_array( $g, (array) ukfd_fs()['hide_sec'], true );
}
function ukfd_fs_toggle_label( $k ) {
	$l = ukfd_fs()['toggles'][ $k ]['label'] ?? '';
	return '' !== $l ? $l : ukfd_fs_toggles()[ $k ];
}
function ukfd_fs_toggle_hidden( $k ) {
	return ! empty( ukfd_fs()['toggles'][ $k ]['hidden'] );
}
function ukfd_fs_hidden( $g, $k ) {
	return in_array( (string) $k, array_map( 'strval', (array) ( ukfd_fs()['groups'][ $g ]['hidden'] ?? array() ) ), true );
}
/** Added species: key => array( label, match word ). */
function ukfd_fs_custom_species() {
	$out = array();
	foreach ( (array) ukfd_fs()['custom'] as $k => $c ) {
		if ( is_array( $c ) && '' !== ( $c['match'] ?? '' ) ) {
			$out[ (string) $k ] = array( (string) ( $c['label'] ?: $c['match'] ), (string) $c['match'] );
		}
	}
	return $out;
}
/**
 * Code options ($code: key => label) with the saved labels, added species and order applied. Hidden options are kept
 * (old links keep working; the panel drops them with ukfd_fs_visible()).
 */
function ukfd_fs_apply( $g, $code ) {
	$s    = ukfd_fs()['groups'][ $g ] ?? array();
	$opts = $code;
	if ( 'species' === $g ) {
		foreach ( ukfd_fs_custom_species() as $k => $c ) {
			if ( ! isset( $opts[ $k ] ) ) {
				$opts[ $k ] = $c[0];
			}
		}
	}
	foreach ( (array) ( $s['labels'] ?? array() ) as $k => $l ) {
		if ( isset( $opts[ $k ] ) && '' !== trim( (string) $l ) ) {
			$opts[ $k ] = (string) $l;
		}
	}
	$ord = (array) ( $s['order'] ?? array() );
	$pos = array();
	$i   = 0;
	foreach ( $opts as $k => $l ) {
		$pos[ $k ] = array( isset( $ord[ $k ] ) ? (int) $ord[ $k ] : ( $i + 1 ) * 10, $i ); // stable: ties keep code order
		$i++;
	}
	uksort( $opts, function ( $a, $b ) use ( $pos ) {
		return $pos[ $a ] <=> $pos[ $b ];
	} );
	return $opts;
}
/** Options shown in the panel: not hidden, plus any currently active one (so a hidden filter reached by an old link still shows as selected). */
function ukfd_fs_visible( $g, $opts, $active = array() ) {
	$active = array_map( 'strval', (array) $active );
	return array_filter( $opts, function ( $k ) use ( $g, $active ) {
		if ( 'acc' === $g && ukfd_acc_auto_hidden( $k ) && ! in_array( (string) $k, $active, true ) ) {
			return false; // 1.5.77: Hot tub held back below UKFD_HOT_TUB_MIN confirmed venues
		}
		return ! ukfd_fs_hidden( $g, $k ) || in_array( (string) $k, $active, true );
	}, ARRAY_FILTER_USE_KEY );
}
/** Hidden keys for the suggestion row in assets/js/search.js (same idea as the server's intent table). */
function ukfd_fs_js_hidden() {
	$sp = array();
	foreach ( array_keys( ukfd_species_options() ) as $k ) {
		if ( ukfd_fs_hidden( 'species', $k ) || ukfd_fs_section_hidden( 'species' ) ) {
			$sp[] = $k;
		}
	}
	$ty = array();
	foreach ( array_keys( ukfd_type_map() ) as $k ) {
		if ( ukfd_fs_hidden( 'type', $k ) || ukfd_fs_section_hidden( 'type' ) ) {
			$ty[] = $k;
		}
	}
	$acc = array();
	foreach ( array_keys( ukfd_acc_map() ) as $k ) { // 1.5.77: Hot tub (and any hidden stay type) not suggested when hidden
		if ( ukfd_fs_hidden( 'acc', $k ) || ukfd_fs_section_hidden( 'acc' ) || ukfd_acc_auto_hidden( $k ) ) {
			$acc[] = $k;
		}
	}
	return array( 'sp' => $sp, 'ty' => $ty, 'acc' => $acc );
}
/** Is a smart-search intent (kind, value) hidden? Hidden filters are not applied by typed words; the word stays a plain keyword. */
function ukfd_fs_intent_hidden( $kind, $value ) {
	$map = array( 'sp' => 'species', 'spc' => 'species', 'ty' => 'type', 'tk' => 'ticket', 'wt' => 'water', 'fac' => 'fac', 'acc' => 'acc' );
	if ( isset( $map[ $kind ] ) ) {
		$g = $map[ $kind ];
		if ( 'spc' === $kind && ukfd_fs_toggle_hidden( 'spec' ) ) {
			return true;
		}
		return ukfd_fs_section_hidden( $g ) || ukfd_fs_hidden( $g, $value ) || ( 'acc' === $g && ukfd_acc_auto_hidden( $value ) );
	}
	if ( 'yes' === $kind ) {
		return isset( ukfd_fs_toggles()[ $value ] ) && ukfd_fs_toggle_hidden( $value );
	}
	return false;
}

/* ---------------- Admin page ---------------- */

add_action( 'admin_menu', function () {
	add_options_page( 'Filters', 'Filters', 'manage_options', 'ukfd-filters', 'ukfd_fs_page' );
} );

/** Code options per group (key => label), before settings. */
function ukfd_fs_code_options( $g ) {
	switch ( $g ) {
		case 'species':
			return ukfd_species_options_code();
		case 'ticket':
			return ukfd_ticket_options_code();
		case 'water':
			return ukfd_water_options_code();
		case 'fac':
			return ukfd_fac_options_code();
		case 'type':
			return array_map( function ( $x ) { return $x[0]; }, ukfd_type_map_code() );
		case 'acc':
			return array_map( function ( $x ) { return $x[0]; }, ukfd_acc_map_code() );
	}
	return array();
}
/** Venue counts per option, for the admin page only (same SQL as the public filters). */
function ukfd_fs_count( $g, $k ) {
	global $wpdb;
	$f = array();
	if ( in_array( $g, array( 'fac', 'acc', 'type' ), true ) ) {
		$f[ $g ] = array( $k );
	} else {
		$f[ $g ] = $k;
	}
	$t = ukfd_table();
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} JOIN {$wpdb->posts} p ON p.ID = {$t}.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'" . ukfd_filter_sql( $f, $t ) ); // phpcs:ignore -- built from code-only SQL
}

add_action( 'admin_post_ukfd_filters_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'ukfd_filters_save' );
	$back = admin_url( 'options-general.php?page=ukfd-filters' );
	if ( isset( $_POST['ukfd_reset'] ) ) {
		delete_option( UKFD_FS_OPTION );
		ukfd_flush_cache();
		do_action( 'ukfd_fs_saved' );
		wp_safe_redirect( add_query_arg( 'ukfd_msg', 'reset', $back ) );
		exit;
	}
	$in  = wp_unslash( $_POST['fs'] ?? array() );
	$txt = function ( $v ) {
		return mb_substr( trim( sanitize_text_field( (string) $v ) ), 0, 60 );
	};
	$new = array( 'v' => 1, 'headings' => array(), 'hide_sec' => array(), 'toggles' => array(), 'groups' => array(), 'custom' => array() );
	// Added species first (so their labels/order rows below are kept).
	$old_custom = ukfd_fs_custom_species();
	foreach ( (array) ( $in['custom_keep'] ?? array() ) as $k => $on ) {
		$k = sanitize_key( $k );
		if ( $on && isset( $old_custom[ $k ] ) ) {
			$new['custom'][ $k ] = array( 'label' => $old_custom[ $k ][0], 'match' => $old_custom[ $k ][1] );
		}
	}
	$add = $txt( $in['add_species'] ?? '' );
	$msg = 'saved';
	if ( '' !== $add ) {
		$word = mb_strtolower( preg_replace( '/[^\p{L} \-]/u', '', $add ) );
		$key  = str_replace( '-', '_', sanitize_title( $word ) );
		if ( mb_strlen( $word ) < 3 || '' === $key ) {
			$msg = 'short';
		} elseif ( isset( ukfd_species_options_code()[ $key ] ) || isset( $new['custom'][ $key ] ) ) {
			$msg = 'exists';
		} else {
			$new['custom'][ $key ] = array( 'label' => ukfd_ucfirst( $add ), 'match' => $word );
		}
	}
	foreach ( ukfd_fs_groups() as $g => $def ) {
		$h = $txt( $in['heading'][ $g ] ?? '' );
		if ( '' !== $h && $h !== $def ) {
			$new['headings'][ $g ] = $h;
		}
		if ( ! empty( $in['hide_sec'][ $g ] ) ) {
			$new['hide_sec'][] = $g;
		}
		$code = ukfd_fs_code_options( $g );
		$keys = array_keys( $code );
		if ( 'species' === $g ) {
			$keys = array_merge( $keys, array_keys( $new['custom'] ) );
		}
		$grp = array( 'labels' => array(), 'hidden' => array(), 'order' => array() );
		foreach ( $keys as $i => $k ) {
			$row = (array) ( $in['opt'][ $g ][ $k ] ?? array() );
			$l   = $txt( $row['label'] ?? '' );
			if ( '' !== $l && $l !== ( $code[ $k ] ?? ( $new['custom'][ $k ]['label'] ?? '' ) ) ) {
				$grp['labels'][ $k ] = $l;
			}
			if ( ! empty( $row['hide'] ) ) {
				$grp['hidden'][] = (string) $k;
			}
			$grp['order'][ $k ] = isset( $row['order'] ) && '' !== $row['order'] ? max( 0, min( 9999, (int) $row['order'] ) ) : ( $i + 1 ) * 10;
		}
		$new['groups'][ $g ] = $grp;
	}
	foreach ( ukfd_fs_toggles() as $k => $def ) {
		$row = (array) ( $in['tog'][ $k ] ?? array() );
		$l   = $txt( $row['label'] ?? '' );
		$new['toggles'][ $k ] = array( 'label' => ( '' !== $l && $l !== $def ) ? $l : '', 'hidden' => ! empty( $row['hide'] ) );
	}
	update_option( UKFD_FS_OPTION, $new, true );
	ukfd_flush_cache(); // same as a venue save: homepage counts, map points, search index, guides
	do_action( 'ukfd_fs_saved' );
	wp_safe_redirect( add_query_arg( 'ukfd_msg', $msg, $back ) );
	exit;
} );

function ukfd_fs_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msgs = array(
		'saved'  => array( 'success', 'Filters saved. The public filters use them straight away.' ),
		'reset'  => array( 'success', 'Filters reset to the defaults (Trout hidden).' ),
		'short'  => array( 'warning', 'Saved, but the new species was not added: use at least 3 letters.' ),
		'exists' => array( 'warning', 'Saved, but that species is already in the list.' ),
	);
	$m = sanitize_key( $_GET['ukfd_msg'] ?? '' );
	echo '<div class="wrap"><h1>Filters</h1>';
	if ( isset( $msgs[ $m ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $msgs[ $m ][0] ), esc_html( $msgs[ $m ][1] ) );
	}
	echo '<p>Change the filters on <a href="' . esc_url( ukfd_places_url() ) . '" target="_blank" rel="noopener">the venue list</a> without a code update. Changes are live as soon as you save.</p>';
	echo '<ul style="list-style:disc;margin-left:20px"><li><b>Labels are display only.</b> Renaming “Walk-up” changes the words visitors see, not the venues it matches.</li>'
		. '<li><b>Hide</b> takes a filter out of the panel and the search box. The venues stay listed and their data is kept; untick to show it again.</li>'
		. '<li><b>Order</b>: lower numbers come first (10, 20, 30 ...).</li>'
		. '<li>Which venues a filter matches (night fishing rules, day ticket rules, Book online links, and so on) is set in the theme code. Ask for a code change for that.</li></ul>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'ukfd_filters_save' );
	echo '<input type="hidden" name="action" value="ukfd_filters_save">';
	echo '<style>.ukfd-fs td,.ukfd-fs th{padding:6px 10px;vertical-align:middle}.ukfd-fs input.ord{width:70px}.ukfd-fs .hid td{opacity:.6}.ukfd-fs code{font-size:12px}</style>';

	// Yes/no toggles.
	echo '<h2>Yes/no filters</h2><table class="widefat striped ukfd-fs" style="max-width:900px"><thead><tr><th>Filter</th><th>Label on the site</th><th>Hide</th></tr></thead><tbody>';
	foreach ( ukfd_fs_toggles() as $k => $def ) {
		$cur = ukfd_fs()['toggles'][ $k ]['label'] ?? '';
		$hid = ukfd_fs_toggle_hidden( $k );
		printf( '<tr%s><td><code>%s</code>%s</td><td><input type="text" class="regular-text" name="fs[tog][%s][label]" value="%s" placeholder="%s"></td><td><label><input type="checkbox" name="fs[tog][%s][hide]" value="1"%s> Hidden</label></td></tr>',
			$hid ? ' class="hid"' : '', esc_html( $k ), 'book' === $k ? '<br><span class="description">Venues come from the checked booking-link list in code.</span>' : '',
			esc_attr( $k ), esc_attr( '' !== $cur ? $cur : $def ), esc_attr( $def ), esc_attr( $k ), checked( $hid, true, false ) );
	}
	echo '</tbody></table>';

	foreach ( ukfd_fs_groups() as $g => $def ) {
		$code = ukfd_fs_code_options( $g );
		$opts = ukfd_fs_apply( $g, $code );
		$cus  = 'species' === $g ? ukfd_fs_custom_species() : array();
		$ord  = ukfd_fs()['groups'][ $g ]['order'] ?? array();
		printf( '<h2 style="margin-top:28px">%s</h2>', esc_html( ukfd_fs_heading( $g ) ) );
		printf( '<p><label>Section heading <input type="text" name="fs[heading][%1$s]" value="%2$s" placeholder="%3$s"></label> &nbsp; <label><input type="checkbox" name="fs[hide_sec][%1$s]" value="1"%4$s> Hide the whole section</label></p>',
			esc_attr( $g ), esc_attr( ukfd_fs_heading( $g ) ), esc_attr( $def ), checked( ukfd_fs_section_hidden( $g ), true, false ) );
		echo '<table class="widefat striped ukfd-fs" style="max-width:900px"><thead><tr><th>Order</th><th>Label on the site</th><th>Stored value (do not change)</th><th>Venues</th><th>Hide</th>' . ( 'species' === $g ? '<th>Added</th>' : '' ) . '</tr></thead><tbody>';
		$i = 0;
		foreach ( $opts as $k => $label ) {
			$i++;
			$hid  = ukfd_fs_hidden( $g, $k );
			$o    = isset( $ord[ $k ] ) ? (int) $ord[ $k ] : ( array_search( $k, array_keys( $code + $cus ), true ) + 1 ) * 10;
			$base = $code[ $k ] ?? ( $cus[ $k ][0] ?? $k );
			printf( '<tr%s><td><input type="number" class="ord" min="0" max="9999" name="fs[opt][%2$s][%3$s][order]" value="%4$d"></td><td><input type="text" class="regular-text" name="fs[opt][%2$s][%3$s][label]" value="%5$s" placeholder="%6$s"></td><td><code>%7$s</code></td><td>%8$s</td><td><label><input type="checkbox" name="fs[opt][%2$s][%3$s][hide]" value="1"%9$s> Hidden</label></td>%10$s</tr>',
				$hid ? ' class="hid"' : '', esc_attr( $g ), esc_attr( $k ), $o, esc_attr( $label ), esc_attr( $base ),
				esc_html( isset( $cus[ $k ] ) ? 'matches “' . $cus[ $k ][1] . '”' : $k ), esc_html( number_format_i18n( ukfd_fs_count( $g, $k ) ) ) . ( 'acc' === $g && 'hottub' === $k ? '<br><span class="description">' . esc_html( ukfd_acc_auto_hidden( $k ) ? sprintf( 'Held back until %d venues are confirmed', UKFD_HOT_TUB_MIN ) : 'Venue’s own website confirms a hot tub' ) . '</span>' : '' ),
				checked( $hid, true, false ),
				'species' === $g ? '<td>' . ( isset( $cus[ $k ] ) ? '<label><input type="hidden" name="fs[custom_keep][' . esc_attr( $k ) . ']" value="0"><input type="checkbox" name="fs[custom_keep][' . esc_attr( $k ) . ']" value="1" checked> Keep</label>' : '' ) . '</td>' : '' );
		}
		echo '</tbody></table>';
		if ( 'species' === $g ) {
			echo '<p><label><b>Add a species</b> <input type="text" name="fs[add_species]" value="" placeholder="e.g. Ide"></label><br><span class="description">Matches venues whose Species field has that word (e.g. “Ide” matches “Carp; Ide; Roach”). Check the venue count after saving; 0 means no venue lists it yet. Untick Keep and save to remove an added species.</span></p>';
		}
	}
	echo '<p class="submit"><button type="submit" class="button button-primary">Save filters</button> &nbsp; <button type="submit" name="ukfd_reset" value="1" class="button" onclick="return confirm(\'Reset every filter label, order and hide setting to the defaults (Trout hidden)?\')">Reset to defaults</button></p>';
	echo '</form></div>';
}
