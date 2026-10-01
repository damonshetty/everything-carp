<?php
/**
 * Plugin Name: UKFD local mail logger (LOCAL ONLY)
 * Description: The local box cannot send email. On http://localhost every wp_mail() call is written to
 *              /var/www/ukfd-mail/mail.log (outside the web root) instead of being sent.
 *              REMOVE this file on a real host and set up proper sending (SMTP / transactional email service).
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'pre_wp_mail', function ( $return, $atts ) {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! in_array( $host, array( 'localhost', '127.0.0.1' ), true ) ) {
		return $return; // not the local box: leave sending to WordPress
	}
	$to   = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'];
	$line = str_repeat( '=', 70 ) . "\n"
		. 'Date: ' . wp_date( 'Y-m-d H:i:s T' ) . "\n"
		. 'To: ' . $to . "\n"
		. 'Subject: ' . $atts['subject'] . "\n\n"
		. $atts['message'] . "\n";
	$dir = '/var/www/ukfd-mail';
	if ( is_dir( $dir ) && is_writable( $dir ) ) {
		file_put_contents( $dir . '/mail.log', $line, FILE_APPEND | LOCK_EX );
	}
	return true; // treat as sent
}, 10, 2 );
