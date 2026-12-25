<?php
/**
 * Plugin Name: FizurPro POS early access
 * Description: Saves POS early-access sign-ups from the Next.js front end as leads in the FizurPro team CRM (source "POS early access"). It does not create an account or start a trial.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-pos-signup.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/pos-signup', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'fzps_signup',
	) );
} );

function fzps_signup( WP_REST_Request $req ) {
	$out = function ( $data, $status = 200 ) {
		$res = new WP_REST_Response( $data, $status );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	};
	$bad = function ( $m, $status = 400 ) use ( $out ) { return $out( array( 'ok' => false, 'error' => $m ), $status ); };
	$txt = function ( $k, $max ) use ( $req ) { return mb_substr( sanitize_text_field( (string) $req->get_param( $k ) ), 0, $max ); };

	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) { return $out( array( 'ok' => true ) ); } // honeypot

	$plans = array( 'solo' => '1 user', 'team' => 'Up to 3 users', 'shop' => 'Up to 10 users', 'multi' => 'More than 10 users', 'domain' => 'Own domain (custom quote)' );
	$kinds = array( 'Retail shop', 'Restaurant or cafe', 'E-commerce store', 'Other' );
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	$name  = $txt( 'name', 120 );
	$biz   = $txt( 'company', 190 );
	$phone = $txt( 'phone', 40 );
	$land  = $txt( 'country', 60 );
	$plan  = $txt( 'plan', 20 );
	$kind  = $txt( 'kind', 40 );
	if ( ! is_email( $email ) ) { return $bad( 'Please enter a valid email address.' ); }
	if ( '' === $name ) { return $bad( 'Please enter your name.' ); }
	if ( '' === $biz ) { return $bad( 'Please enter your business name.' ); }
	if ( '' === $land ) { return $bad( 'Please choose your country.' ); }
	if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 6 ) { return $bad( 'Please enter your phone number.' ); }
	if ( ! isset( $plans[ $plan ] ) || ! in_array( $kind, $kinds, true ) ) { return $bad( 'Please choose your business type and number of users.' ); }
	if ( ! $req->get_param( 'consent' ) ) { return $bad( 'Please tick the box to agree.' ); }

	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'fzps_rate_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) { return $bad( 'Too many sign-ups from this connection. Please try again later.', 429 ); }
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	$note = sprintf( 'Joined POS early access (3 months free, starts at set-up). Business: %s. Type: %s. Users: %s. Country: %s.', $biz, $kind, $plans[ $plan ], $land );
	if ( ! fzps_record_lead( $email, $name, $biz, $phone, $note ) ) {
		return $bad( 'We could not save your details. Please try again or email aipro@fizur.tech.', 500 );
	}
	return $out( array( 'ok' => true ) );
}

/** True when the lead was saved in the CRM, or emailed because the CRM tables are missing. */
function fzps_record_lead( $email, $name, $biz, $phone, $note ) {
	global $wpdb;
	$leads = $wpdb->prefix . 'fizurpro_leads';
	$acts  = $wpdb->prefix . 'fizurpro_activities';
	$now   = current_time( 'mysql' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) ) !== $leads ) {
		return wp_mail( get_option( 'admin_email' ), 'New FizurPro POS early-access sign-up', "Name: $name\nEmail: $email\nPhone: $phone\n$note" );
	}
	$has_acts = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts;
	$id       = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$leads` WHERE email = %s ORDER BY id ASC LIMIT 1", $email ) ); // phpcs:ignore
	if ( $id && $has_acts ) {
		return (bool) $wpdb->insert( $acts, array( 'lead_id' => $id, 'user_id' => 0, 'activity_type' => 'enquiry', 'description' => $note, 'created_at' => $now ) );
	}
	$cols = $wpdb->get_col( "SHOW COLUMNS FROM `$leads`" ); // phpcs:ignore
	$row  = array_intersect_key( array(
		'name' => $name, 'email' => $email, 'phone' => $phone, 'business' => $biz,
		'service' => 'FizurPro POS (3 months free)', 'source' => 'POS early access', 'status' => 'new',
		'assigned_user' => 0, 'message' => $note, 'created_at' => $now, 'updated_at' => $now,
	), array_flip( $cols ) );
	if ( ! $wpdb->insert( $leads, $row ) ) { return false; }
	if ( $has_acts ) {
		$wpdb->insert( $acts, array( 'lead_id' => (int) $wpdb->insert_id, 'user_id' => 0, 'activity_type' => 'created', 'description' => 'Lead created from the POS early-access form.', 'created_at' => $now ) );
	}
	return true;
}
