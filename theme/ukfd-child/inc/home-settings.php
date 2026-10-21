<?php
/**
 * 1.5.91 HOME-EDITABLE.
 * - The theme never overrides an SEO plugin (Yoast, Rank Math, AIOSEO, SEOPress): when one is active it owns the
 *   homepage and /venues/ title, meta description, canonical, Open Graph and WebSite schema. Theme text is a fallback only.
 * - Settings > Homepage: hero headline, intro, button labels, section box titles/text (blank = coded default), plus
 *   fallback SEO title/description used only when no SEO plugin is active. Design and live counts stay automatic.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}
/** True on the homepage and /venues/ when an SEO plugin should own the head tags. */
function ukfd_seo_yield() {
	return ukfd_seo_plugin_active() && ( is_front_page() || ( function_exists( 'ukfd_is_venues_page' ) && ukfd_is_venues_page() ) );
}

function ukfd_home_opts() {
	$o = get_option( 'ukfd_home', array() );
	return is_array( $o ) ? $o : array();
}
/** One homepage setting, or $default when blank. */
function ukfd_home_opt( $k, $default = '' ) {
	$v = trim( (string) ( ukfd_home_opts()[ $k ] ?? '' ) );
	return '' === $v ? $default : $v;
}
function ukfd_home_text_defaults() {
	return array(
		'h1a'  => 'Everything Carp',
		'h1b'  => 'Carp fishing lakes & venues in the UK', // 1.6.18 SEO-H1 (was 'Covering all aspects of carp fishing')
		'lead' => 'Find carp fishing venues across the UK, from day-ticket lakes to venues with lodges and cabins. Every fact comes from the venue\'s own website or official source.',
		'cta1' => 'Find a venue',
		'cta2' => 'Lodges & cabins', // 1.6.7: no longer shown (Dan removed the hero lodges button); kept so old saved text is harmless
		// 1.6.7 DAN-ALT: alt text for theme images (logo and hero photo are theme files, so they are not in the Media Library).
		'logo_alt' => 'Everything Carp',
		'hero_alt' => 'Carp fishing',
		// 1.6.8 DAN-SEARCH-TITLE: venue search results title ({search} = words searched, {count} = venues found).
		'search_title' => 'Results for “{search}”: {count} venues',
	);
}
/**
 * 1.6.20 HERO-B: alt text of the homepage photo. Dan's Settings > Homepage > "Homepage photo" wins, except when it is
 * blank or still the old generic 'Carp fishing' (live today): then the photo is described. The saved setting is not changed.
 */
function ukfd_hero_alt() {
	$v = trim( (string) ukfd_home_text( 'hero_alt' ) );
	return ( '' === $v || 'Carp fishing' === $v ) ? 'Carp rods on bite alarms beside a misty lake in autumn' : $v;
}

function ukfd_home_text( $k ) {
	$v = ukfd_home_opt( $k, ukfd_home_text_defaults()[ $k ] ?? '' );
	// 1.6.18 SEO-H1: a saved copy of the OLD default heading counts as blank, so the new default shows without touching
	// the database. Any other wording Dan saves in Settings > Homepage still wins.
	if ( 'h1b' === $k && 0 === strcasecmp( trim( $v ), 'Covering all aspects of carp fishing' ) ) {
		$v = ukfd_home_text_defaults()['h1b'];
	}
	return $v;
}

/**
 * 1.6.8 DAN-SEARCH-TITLE: title of the venue search results page (/search/?s=…), without the " | Everything Carp"
 * suffix (ukfd_listing_title adds it, plus " (page N)"). Settings > Homepage > Search results title; blank = default.
 * {search} = the words searched, {count} = venues found ("1,234"; "{count} venues" reads "1 venue" for one).
 * Plain text: tags stripped here; the title is escaped when printed (Yoast / ukfd_search_title_esc).
 */
function ukfd_search_title( $kw, $n, $tpl = null ) {
	$d   = ukfd_home_text_defaults()['search_title'];
	$tpl = trim( wp_strip_all_tags( (string) ( null === $tpl ? ukfd_home_text( 'search_title' ) : $tpl ) ) );
	if ( '' === $tpl ) {
		$tpl = $d;
	}
	$n = (int) $n;
	if ( 1 === $n ) {
		$tpl = preg_replace( '/\{count\}(\s+)venues\b/u', '{count}$1venue', $tpl );
	}
	$kw  = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $kw ) ) );
	$out = trim( preg_replace( '/\s+/u', ' ', str_replace( array( '{search}', '{count}' ), array( $kw, number_format_i18n( $n ) ), $tpl ) ) );
	return '' === $out ? trim( str_replace( array( '{search}', '{count}' ), array( $kw, number_format_i18n( $n ) ), $d ) ) : $out;
}

/**
 * 1.5.93: "Show this box" per homepage section box. Stored in its own option (ukfd_home_hide = list of hidden keys),
 * never inside ukfd_home. Missing option = every box shows.
 */
function ukfd_home_hidden_boxes() {
	$h = get_option( 'ukfd_home_hide', array() );
	return is_array( $h ) ? array_values( array_map( 'strval', $h ) ) : array();
}
function ukfd_home_box_hidden( $k ) {
	return in_array( (string) $k, ukfd_home_hidden_boxes(), true );
}

add_action( 'admin_menu', function () {
	add_options_page( 'Homepage', 'Homepage', 'manage_options', 'ukfd-homepage', 'ukfd_home_settings_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'ukfd_home', 'ukfd_home', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$out = array();
			foreach ( (array) $in as $k => $v ) {
				$k = sanitize_key( $k );
				$out[ $k ] = in_array( $k, array( 'lead', 'seo_desc' ), true ) || 0 === strpos( $k, 'bd_' ) ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
				if ( 'search_title' === $k ) { // 1.6.8: one line, at most 120 characters
					$out[ $k ] = mb_substr( $out[ $k ], 0, 120 );
				}
			}
			return $out;
		},
	) );
	register_setting( 'ukfd_home', 'ukfd_home_hide', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			if ( ! is_array( $in ) || ! isset( $in['_form'] ) ) {
				return ukfd_home_hidden_boxes(); // not from our form: keep as is
			}
			$show = array_map( 'sanitize_key', (array) ( $in['show'] ?? array() ) );
			$out  = array();
			foreach ( array_keys( ukfd_sections() ) as $k ) {
				if ( ! in_array( $k, $show, true ) ) {
					$out[] = $k;
				}
			}
			return $out;
		},
	) );
} );
function ukfd_home_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o   = ukfd_home_opts();
	$d   = ukfd_home_text_defaults();
	$fld = function ( $k, $label, $ph, $area = false ) use ( $o ) {
		$v = esc_attr( (string) ( $o[ $k ] ?? '' ) );
		echo '<tr><th scope="row"><label for="uh-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( $area ) {
			echo '<textarea class="large-text" rows="3" id="uh-' . esc_attr( $k ) . '" name="ukfd_home[' . esc_attr( $k ) . ']" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( (string) ( $o[ $k ] ?? '' ) ) . '</textarea>';
		} else {
			echo '<input class="regular-text" style="width:100%;max-width:40em" id="uh-' . esc_attr( $k ) . '" name="ukfd_home[' . esc_attr( $k ) . ']" value="' . $v . '" placeholder="' . esc_attr( $ph ) . '">';
		}
		echo '</td></tr>';
	};
	echo '<div class="wrap"><h1>Homepage</h1><p>Change the words on the homepage here. Leave a box blank to use the text shown in grey. The design, photo and the live venue counts stay automatic.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'ukfd_home' );
	echo '<h2>Search engines (title and description)</h2>';
	if ( ukfd_seo_plugin_active() ) {
		$id = (int) get_option( 'page_on_front' );
		echo '<div class="notice notice-info inline"><p>An SEO plugin is active, so the homepage title and meta description come <strong>only</strong> from it. Edit them in the SEO box under the homepage editor' . ( $id ? ' (<a href="' . esc_url( get_edit_post_link( $id ) ) . '">Edit homepage</a>)' : '' ) . ', or in the plugin\'s own settings. The theme does not add or change them.</p></div>';
	} else {
		echo '<table class="form-table" role="presentation">';
		$fld( 'seo_title', 'Homepage title tag', ukfd_site_name() . ' – covering all aspects of carp fishing' );
		$fld( 'seo_desc', 'Homepage meta description', 'Automatic: venue and lodge counts', true );
		echo '</table>';
	}
	echo '<h2>Hero</h2><table class="form-table" role="presentation">';
	$fld( 'h1a', 'Headline (large)', $d['h1a'] );
	$fld( 'h1b', 'Headline (second line)', $d['h1b'] );
	$fld( 'lead', 'Intro text', $d['lead'], true );
	$fld( 'cta1', 'Button 1 (venue finder)', $d['cta1'] );
	echo '</table><p class="description">The venue count on the button (e.g. 1,290) is added automatically.</p>';
	// 1.6.7 DAN-ALT: the logo and hero photo are part of the theme, not the Media Library, so their alt text is set here.
	echo '<h2>Image alt text</h2><p>The logo and the homepage photo are built into the theme, so they do not appear in Media → Library. Change their alt text here.</p><table class="form-table" role="presentation">';
	$fld( 'logo_alt', 'Logo (header and footer)', $d['logo_alt'] );
	$fld( 'hero_alt', 'Homepage photo', $d['hero_alt'] );
	echo '</table>';
	// 1.6.8 DAN-SEARCH-TITLE: the venue search results title is built by the theme, so it is set here (not in Yoast).
	echo '<h2>Search results page</h2><p>The title of the venue search results page (for example a search for “Warrington” from Find a venue). It is the browser tab title and the title used when the page is shared (og:title and twitter:title). Use <code>{search}</code> for the words searched and <code>{count}</code> for the number of venues found. “ | ' . esc_html( ukfd_site_name() ) . '” is added on the end automatically. Leave blank to use the default shown in grey. Search results pages stay hidden from Google (noindex, follow) whatever this says.</p><table class="form-table" role="presentation">';
	$fld( 'search_title', 'Search results title', $d['search_title'] );
	echo '</table><p class="description">Example: “' . esc_html( ukfd_search_title( 'Warrington', 39 ) ) . ' | ' . esc_html( ukfd_site_name() ) . '”. Titles over 60 characters are shortened automatically. The plain site search (/?s=) title is set in Yoast SEO → Settings → Special pages → Search pages.</p>';
	echo '<h2>Section boxes</h2><table class="form-table" role="presentation">';
	echo '<input type="hidden" name="ukfd_home_hide[_form]" value="1">';
	foreach ( ukfd_sections() as $k => $s ) {
		echo '<tr><th scope="row">' . esc_html( $s[0] ) . '</th><td><label><input type="checkbox" name="ukfd_home_hide[show][]" value="' . esc_attr( $k ) . '"' . checked( ! ukfd_home_box_hidden( $k ), true, false ) . '> Show this box on the homepage</label></td></tr>';
		$fld( 'bt_' . $k, $s[0] . ': title', $s[0] );
		$fld( 'bd_' . $k, $s[0] . ': text', $s[3], true );
	}
	echo '</table><p class="description">"Coming soon" shows by itself while a section has no posts. Untick "Show this box" to hide a box; its page and words are kept, so ticking it again brings it straight back. Menu labels are changed under Appearance → Menus.</p>';
	submit_button();
	echo '</form></div>';
}

/* Link from the homepage editor so Dan finds it. */
add_action( 'admin_notices', function () {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $s || 'page' !== $s->id || ! isset( $_GET['post'] ) || (int) $_GET['post'] !== (int) get_option( 'page_on_front' ) ) { // phpcs:ignore
		return;
	}
	echo '<div class="notice notice-info"><p>Homepage words (headline, intro, buttons, section boxes) are edited under <a href="' . esc_url( admin_url( 'options-general.php?page=ukfd-homepage' ) ) . '">Settings → Homepage</a>. You can also add your own blocks above or below the “Everything Carp homepage” block here.</p></div>';
} );

/* Block editor: show a clear panel for the homepage block instead of "Your site doesn't include support". */
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_script( 'ukfd-home-landing-editor', UKFD_URI . '/assets/js/home-landing-editor.js', array( 'wp-blocks', 'wp-element' ), UKFD_VER, true );
	wp_localize_script( 'ukfd-home-landing-editor', 'ukfdHome', array( 'settings' => admin_url( 'options-general.php?page=ukfd-homepage' ) ) );
} );
