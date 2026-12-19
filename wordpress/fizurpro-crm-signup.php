<?php
/**
 * Plugin Name: FizurPro CRM free sign-ups
 * Description: "Get started free" sign-up for the Next.js front end. Saves each sign-up as a lead in the FizurPro team CRM (source "CRM free sign-up") and, when the FizurPro CRM workspaces plugin is installed, creates the person's own separate CRM workspace and emails them a set-password link. It never gives access to the team CRM.
 * Version: 1.2.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-crm-signup.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/crm-signup', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'fzcs_signup',
	) );
} );

function fzcs_signup( WP_REST_Request $req ) {
	$out = function ( $data, $status = 200 ) {
		$res = new WP_REST_Response( $data, $status );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	};
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) { // honeypot
		return $out( array( 'ok' => true ) );
	}
	$email   = sanitize_email( (string) $req->get_param( 'email' ) );
	$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$company = mb_substr( sanitize_text_field( (string) $req->get_param( 'company' ) ), 0, 190 );
	$phone   = mb_substr( sanitize_text_field( (string) $req->get_param( 'phone' ) ), 0, 40 );
	$country = mb_substr( sanitize_text_field( (string) $req->get_param( 'country' ) ), 0, 60 );
	$team    = mb_substr( sanitize_text_field( (string) $req->get_param( 'team' ) ), 0, 20 );
	if ( ! is_email( $email ) ) { return $out( array( 'ok' => false, 'error' => 'Please enter a valid email address.' ), 400 ); }
	if ( '' === $name || strlen( $name ) > 120 ) { return $out( array( 'ok' => false, 'error' => 'Please enter your name.' ), 400 ); }
	if ( '' === $company ) { return $out( array( 'ok' => false, 'error' => 'Please enter your company name.' ), 400 ); }
	if ( null !== $req->get_param( 'country' ) ) { // the current form sends country; both fields are required there
		if ( '' === $country ) { return $out( array( 'ok' => false, 'error' => 'Please choose your country.' ), 400 ); }
		if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 6 ) { return $out( array( 'ok' => false, 'error' => 'Please enter your phone number.' ), 400 ); }
	}
	if ( ! $req->get_param( 'consent' ) ) { return $out( array( 'ok' => false, 'error' => 'Please tick the box to agree.' ), 400 ); }

	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'fzcs_rate_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) { return $out( array( 'ok' => false, 'error' => 'Too many sign-ups from this connection. Please try again later.' ), 429 ); }
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	fzcs_record_lead( $email, $name, $company, $phone, $team, $country );
	if ( function_exists( 'fpw_create_account' ) ) {
		if ( email_exists( $email ) ) {
			$u = get_user_by( 'email', $email );
			if ( $u ) { retrieve_password( $u->user_login ); }
		} else {
			$uid = fpw_create_account( $email, $name, $company, $phone );
			if ( is_wp_error( $uid ) ) { return $out( array( 'ok' => false, 'error' => 'We could not create your account. Please try again or email aipro@fizur.tech.' ), 500 ); }
			if ( $country ) { update_user_meta( $uid, 'fpw_country', $country ); }
		}
		return $out( array( 'ok' => true, 'account' => true ) );
	}
	return $out( array( 'ok' => true ) );
}

function fzcs_record_lead( $email, $name, $company, $phone, $team, $country = '' ) {
	global $wpdb;
	$leads = $wpdb->prefix . 'fizurpro_leads';
	$acts  = $wpdb->prefix . 'fizurpro_activities';
	$now   = current_time( 'mysql' );
	$note  = sprintf( 'Signed up for the free FizurPro CRM. Company: %s. Country: %s. Team size: %s.', $company, $country ? $country : 'not given', $team ? $team : 'not given' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) ) !== $leads ) {
		wp_mail( get_option( 'admin_email' ), 'New FizurPro CRM sign-up', "Name: $name\nEmail: $email\nPhone: $phone\nCountry: $country\n$note" );
		return;
	}
	$has_acts = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts;
	$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$leads` WHERE email = %s ORDER BY id ASC LIMIT 1", $email ) ); // phpcs:ignore
	if ( $existing ) {
		if ( $has_acts ) {
			$wpdb->insert( $acts, array( 'lead_id' => $existing, 'user_id' => 0, 'activity_type' => 'enquiry', 'description' => $note, 'created_at' => $now ) );
		}
		return;
	}
	$cols = $wpdb->get_col( "SHOW COLUMNS FROM `$leads`" ); // phpcs:ignore
	$row  = array_intersect_key( array(
		'name' => $name, 'email' => $email, 'phone' => $phone, 'business' => $company,
		'service' => 'FizurPro CRM (free)', 'source' => 'CRM free sign-up', 'status' => 'new',
		'assigned_user' => 0, 'message' => $note, 'created_at' => $now, 'updated_at' => $now,
	), array_flip( $cols ) );
	if ( $wpdb->insert( $leads, $row ) && $has_acts ) {
		$wpdb->insert( $acts, array( 'lead_id' => (int) $wpdb->insert_id, 'user_id' => 0, 'activity_type' => 'created', 'description' => 'Lead created from the Get started free sign-up.', 'created_at' => $now ) );
	}
}
