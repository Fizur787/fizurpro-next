<?php
/**
 * Plugin Name: FizurPro Reach Opt-in
 * Description: Adds a contact-form sender to Hostinger Reach only if they ticked the "tips and updates" box. CRM leads, Calendly bookings and outreach contacts are never sent. The opt-in is noted on the lead's CRM timeline.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-reach-optin.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Priority 2: after the rate limit (0) and CRM capture (1), before the theme emails and redirects (10).
add_action( 'admin_post_nopriv_fizurpro_contact', 'fzr_optin', 2 );
add_action( 'admin_post_fizurpro_contact', 'fzr_optin', 2 );

function fzr_optin() {
	if ( empty( $_POST['marketing_optin'] ) || '1' !== $_POST['marketing_optin'] || ! empty( $_POST['website'] ) ) {
		return;
	}
	$nonce = isset( $_POST['fizurpro_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fizurpro_contact_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'fizurpro_contact' ) ) {
		return;
	}
	$name  = isset( $_POST['name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 190 ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) ) {
		return;
	}
	// Send after the visitor has been redirected, so Reach can't slow down or break the form.
	register_shutdown_function( 'fzr_send', $name, $email );
}

function fzr_send( $name, $email ) {
	if ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	} elseif ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}

	$sent = false;
	$mark = function () use ( &$sent ) {
		$sent = true;
	};
	add_action( 'hostinger_reach_contact_submitted', $mark );
	try {
		do_action( 'hostinger_reach_submit', array(
			'email'    => $email,
			'name'     => $name,
			'group'    => 'Contact form opt-in',
			'metadata' => array( 'plugin' => 'fizurpro-reach-optin' ),
		) );
	} catch ( Throwable $e ) {
		error_log( 'FizurPro Reach opt-in: ' . $e->getMessage() );
	}
	remove_action( 'hostinger_reach_contact_submitted', $mark );

	if ( class_exists( 'FPC_Core' ) ) {
		$lead = FPC_Core::find_lead_by_email( $email );
		if ( $lead ) {
			FPC_Core::log( (int) $lead->id, 'note', 'Ticked "Send me tips and updates from FizurPro by email" on the contact form. ' . ( $sent ? 'Added to Hostinger Reach.' : 'Could NOT be added to Hostinger Reach - add by hand.' ), 0 );
		}
	}
}
