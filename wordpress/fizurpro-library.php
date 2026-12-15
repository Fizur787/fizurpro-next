<?php
/**
 * Plugin Name: FizurPro Resource Library Sign-ups
 * Description: Free resource library sign-up for the Next.js front end. Saves each sign-up as a lead in the FizurPro CRM (source "Resource Library"); a repeat email is logged on the existing lead's timeline instead.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-library.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/library', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'fzl_signup',
	) );
} );

function fzl_signup( WP_REST_Request $req ) {
	$no_store = function ( $data, $status = 200 ) {
		$res = new WP_REST_Response( $data, $status );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	};

	// Honeypot: bots fill every field. Pretend it worked.
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return $no_store( array( 'ok' => true ) );
	}

	$name     = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$email    = sanitize_email( (string) $req->get_param( 'email' ) );
	$business = sanitize_text_field( (string) $req->get_param( 'business' ) );
	$consent  = (bool) $req->get_param( 'consent' );

	if ( '' === $name || strlen( $name ) > 120 ) {
		return $no_store( array( 'ok' => false, 'error' => 'Please enter your name.' ), 400 );
	}
	if ( ! is_email( $email ) ) {
		return $no_store( array( 'ok' => false, 'error' => 'Please enter a valid email address.' ), 400 );
	}
	if ( ! $consent ) {
		return $no_store( array( 'ok' => false, 'error' => 'Please tick the box to agree.' ), 400 );
	}

	// At most 5 sign-ups per IP per hour.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'fzl_rate_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) {
		return $no_store( array( 'ok' => false, 'error' => 'Too many sign-ups from this connection. Please try again later.' ), 429 );
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	fzl_save_lead( $name, $email, mb_substr( $business, 0, 190 ) );
	return $no_store( array( 'ok' => true ) );
}

/** Insert into the FizurPro CRM tables if they exist; otherwise email the site admin. */
function fzl_save_lead( $name, $email, $business ) {
	global $wpdb;
	$leads = $wpdb->prefix . 'fizurpro_leads';
	$acts  = $wpdb->prefix . 'fizurpro_activities';
	$now   = current_time( 'mysql' );
	$note  = 'Signed up for the free resource library on fizurpro.com.';

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) ) !== $leads ) {
		wp_mail( get_option( 'admin_email' ), 'New resource library sign-up', "Name: $name\nEmail: $email\nBusiness: $business" );
		return;
	}

	$cols     = $wpdb->get_col( "SHOW COLUMNS FROM `$leads`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$leads` WHERE email = %s ORDER BY id ASC LIMIT 1", $email ) ); // phpcs:ignore

	if ( $existing ) {
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts ) {
			$wpdb->insert( $acts, array(
				'lead_id'       => $existing,
				'user_id'       => 0,
				'activity_type' => 'enquiry',
				'description'   => $note,
				'created_at'    => $now,
			) );
		}
		return;
	}

	$row = array(
		'name'          => $name,
		'email'         => $email,
		'business'      => $business,
		'service'       => 'Free resource library',
		'source'        => 'Resource Library',
		'status'        => 'new',
		'assigned_user' => 0,
		'message'       => $note,
		'created_at'    => $now,
		'updated_at'    => $now,
	);
	$row = array_intersect_key( $row, array_flip( $cols ) );
	if ( $wpdb->insert( $leads, $row ) && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts ) {
		$wpdb->insert( $acts, array(
			'lead_id'       => (int) $wpdb->insert_id,
			'user_id'       => 0,
			'activity_type' => 'created',
			'description'   => 'Lead created from the resource library sign-up.',
			'created_at'    => $now,
		) );
	}
}
