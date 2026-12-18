<?php
/**
 * Plugin Name: FizurPro CRM free sign-ups
 * Description: "Get started free" sign-up for the Next.js front end. Saves each sign-up as a lead in the FizurPro CRM (source "CRM free sign-up"). It does NOT create a WordPress account and gives no access to the CRM.
 * Version: 1.0.0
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
	$team    = mb_substr( sanitize_text_field( (string) $req->get_param( 'team' ) ), 0, 20 );
	if ( ! is_email( $email ) ) { return $out( array( 'ok' => false, 'error' => 'Please enter a valid email address.' ), 400 ); }
	if ( '' === $name || strlen( $name ) > 120 ) { return $out( array( 'ok' => false, 'error' => 'Please enter your name.' ), 400 ); }
	if ( '' === $company ) { return $out( array( 'ok' => false, 'error' => 'Please enter your company name.' ), 400 ); }
	if ( ! $req->get_param( 'consent' ) ) { return $out( array( 'ok' => false, 'error' => 'Please tick the box to agree.' ), 400 ); }

	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'fzcs_rate_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) { return $out( array( 'ok' => false, 'error' => 'Too many sign-ups from this connection. Please try again later.' ), 429 ); }
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	global $wpdb;
	$leads = $wpdb->prefix . 'fizurpro_leads';
	$acts  = $wpdb->prefix . 'fizurpro_activities';
	$now   = current_time( 'mysql' );
	$note  = sprintf( 'Signed up for the free FizurPro CRM. Company: %s. Team size: %s.', $company, $team ? $team : 'not given' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) ) !== $leads ) {
		wp_mail( get_option( 'admin_email' ), 'New FizurPro CRM sign-up', "Name: $name\nEmail: $email\nPhone: $phone\n$note" );
		return $out( array( 'ok' => true ) );
	}
	$has_acts = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts;
	$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$leads` WHERE email = %s ORDER BY id ASC LIMIT 1", $email ) ); // phpcs:ignore
	if ( $existing ) {
		if ( $has_acts ) {
			$wpdb->insert( $acts, array( 'lead_id' => $existing, 'user_id' => 0, 'activity_type' => 'enquiry', 'description' => $note, 'created_at' => $now ) );
		}
		return $out( array( 'ok' => true ) );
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
	return $out( array( 'ok' => true ) );
}
