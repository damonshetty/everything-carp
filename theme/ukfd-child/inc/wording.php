<?php
/**
 * 1.5.84 WORDING (Damon 13 Oct 2026): visitors see "Edit your listing", never "Claim listing".
 * Checked 13 Oct 2026: no claim wording in this theme, the local DB (pages, options, email settings) or on the live
 * venue / home / report-a-change / add-listing pages; the GeoDirectory Claim Listings add-on is not installed. This filter
 * makes sure that if the add-on (text domain geodir-claim) or a GeoDirectory claim string ever appears, it reads
 * as an owner-only "Edit your listing" instead. Wording only: claim links, forms and the approval flow are unchanged.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_claim_wording_map() {
	return array(
		'claim listing'                  => 'Edit your listing',
		'claim this listing'             => 'Edit your listing',
		'claim this listing.'            => 'Edit your listing.',
		'claim me'                       => 'Edit your listing',
		'claim'                          => 'Edit your listing',
		'claim listings'                 => 'Edit your listing',
		'claim business'                 => 'Edit your listing',
		'claim this business'            => 'Edit your listing',
		'claim your listing'             => 'Edit your listing',
		'claim your business'            => 'Edit your listing',
		'claim this venue'               => 'Edit your listing',
		'is this your business?'         => 'Own or run this venue? Edit your listing',
		'is this your listing?'          => 'Own or run this venue? Edit your listing',
		'own this business?'             => 'Own or run this venue? Edit your listing',
		'claim listing request'          => 'Edit your listing request',
		'claim request'                  => 'Edit your listing request',
		'claim listing form'             => 'Edit your listing (venue owners)',
		'claim listing request received' => 'Edit your listing request received',
		'claim request approved'         => 'Edit your listing request approved',
		'claim request rejected'         => 'Edit your listing request not approved',
		'listing claimed'                => 'Listing managed by the venue',
		'claimed'                        => 'Managed by the venue',
	);
}
function ukfd_claim_wording( $t, $text, $domain ) {
	if ( 0 !== strpos( (string) $domain, 'geodir' ) || ( false === stripos( (string) $t, 'claim' ) && false === stripos( (string) $t, 'your business' ) && false === stripos( (string) $t, 'your listing' ) ) ) {
		return $t;
	}
	$m = ukfd_claim_wording_map();
	$k = strtolower( trim( wp_strip_all_tags( (string) $t ) ) );
	return isset( $m[ $k ] ) ? $m[ $k ] : $t;
}
add_filter( 'gettext', 'ukfd_claim_wording', 20, 3 );
add_filter( 'gettext_with_context', function ( $t, $text, $ctx, $domain ) { return ukfd_claim_wording( $t, $text, $domain ); }, 20, 4 );
/* Email subjects / page titles that bypass gettext (stored settings): same map on the final text. */
add_filter( 'wp_mail', function ( $a ) {
	if ( isset( $a['subject'] ) && false !== stripos( $a['subject'], 'claim' ) ) {
		$a['subject'] = preg_replace( '/\bclaim(ed)? (this |your )?(listing|business|venue)\b/i', 'Edit your listing', $a['subject'] );
	}
	return $a;
} );
add_filter( 'the_title', function ( $t ) {
	return ( is_string( $t ) && false !== stripos( $t, 'claim' ) ) ? preg_replace( '/\bclaim (this |your )?(listing|business|venue)\b/i', 'Edit your listing', $t ) : $t;
} );
