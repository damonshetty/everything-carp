<?php
/**
 * 1.6.17 STAY-WORDS review check (Fishing Site Reviewer MUST-2, 21 Oct 2026). Read-only.
 *   php stay-words-check.php /path/to/wp-root [out.csv]
 * Lists published venues whose own text (accommodation, post content, onsite notes) mentions a stay word but whose
 * accommodation_types is empty, or mentions a roofed / glamping word that its types do not cover. Every row is a
 * lead for a person to check on the venue's OWN website (fishing-venue-fact-check skill); nothing is changed here.
 * Exit code 1 when there are rows, so it can run before a data deploy.
 */
$root = $argv[1] ?? getcwd();
$out  = $argv[2] ?? 'stay-words-review.csv';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require $root . '/wp-load.php';
global $wpdb;
$t    = ukfd_table();
$rows = $wpdb->get_results( "SELECT d.post_id, p.post_title, p.post_name, d.accommodation, d.accommodation_types, p.post_content FROM {$t} d JOIN {$wpdb->posts} p ON p.ID = d.post_id WHERE p.post_type = 'gd_place' AND p.post_status = 'publish'", ARRAY_A );
$words = array(
	'roof'  => '/\b(?:lodges?|log cabins?|cabins?|cottages?|holiday (?:lets?|homes?)|b ?& ?b|bed and breakfast|static (?:caravans?|homes?)|chalets?)\b/i',
	'glamp' => '/\b(?:glamping|pods?|shepherd\'?s? huts?|yurts?|bell tents?)\b/i',
	'camp'  => '/\b(?:camping|campsite|camp site|touring (?:pitch(?:es)?|caravans?|park)|tourers?|motorhomes?|campervans?|hook[- ]?ups?|tent pitch(?:es)?)\b/i',
);
$neg  = '/\b(?:no (?:camping|accommodation|caravans?)|not (?:on site|at the (?:lake|fishery))|nearby|near by|within \d|miles? away)\b/i';
$fh   = fopen( $out, 'w' );
fputcsv( $fh, array( 'venue_id', 'name', 'slug', 'group_missing', 'matched_words', 'current_types', 'snippet' ) );
$n = 0;
foreach ( $rows as $r ) {
	$txt   = wp_strip_all_tags( (string) $r['accommodation'] . ' ' . (string) $r['post_content'] );
	$txt   = str_ireplace( html_entity_decode( $r['post_title'], ENT_QUOTES ), ' ', $txt ); // "Platts Lodge" is a pond's name, not a lodge to stay in
	$txt   = preg_replace( '/\b(?:mill )?lodge (?:pond|lake|reservoir|water)s?\b|\bfishing lodges?\b|\bclub ?lodge\b/i', ' ', $txt ); // northern mill lodges are ponds
	$types = strtolower( (string) $r['accommodation_types'] );
	$tn    = str_replace( ' ', '', $types );
	foreach ( $words as $g => $re ) {
		if ( ! preg_match_all( $re, $txt, $m ) ) {
			continue;
		}
		$have = false;
		foreach ( ukfd_stay_groups()[ $g ] as $w ) {
			if ( in_array( $w, array_map( 'trim', explode( ',', $tn ) ), true ) ) {
				$have = true;
			}
		}
		if ( $have ) {
			continue;
		}
		preg_match( '/.{0,80}' . trim( $re, '/i' ) . '.{0,80}/is', $txt, $s );
		if ( $s && preg_match( $neg, $s[0] ) ) {
			continue; // "no camping", "B&B nearby": not a stay on site
		}
		fputcsv( $fh, array( $r['post_id'], html_entity_decode( $r['post_title'], ENT_QUOTES ), $r['post_name'], '' === $types ? 'ANY (no stay type)' : $g, implode( '|', array_unique( array_map( 'strtolower', $m[0] ) ) ), $types, trim( preg_replace( '/\s+/', ' ', $s[0] ?? '' ) ) ) );
		$n++;
	}
}
fclose( $fh );
echo "{$n} rows to review -> {$out}\n";
exit( $n ? 1 : 0 );
