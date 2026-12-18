<?php
/**
 * Plugin Name: FizurPro Newsletter Sign-ups
 * Description: Newsletter sign-up for the Next.js blog (band + pop-up). Saves each sign-up as a lead in the FizurPro CRM (source "Newsletter"); a repeat email is logged on the existing lead's timeline instead.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-newsletter.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/subscribe', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'fzn_subscribe',
	) );
} );

function fzn_subscribe( WP_REST_Request $req ) {
	$out = function ( $data, $status = 200 ) {
		$res = new WP_REST_Response( $data, $status );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	};

	// Honeypot: bots fill every field. Pretend it worked.
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return $out( array( 'ok' => true ) );
	}

	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	$page  = mb_substr( sanitize_text_field( (string) $req->get_param( 'page' ) ), 0, 190 );
	if ( ! is_email( $email ) ) {
		return $out( array( 'ok' => false, 'error' => 'Please enter a valid email address.' ), 400 );
	}

	// At most 5 sign-ups per IP per hour.
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'fzn_rate_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) {
		return $out( array( 'ok' => false, 'error' => 'Too many sign-ups from this connection. Please try again later.' ), 429 );
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	fzn_save( $email, $page );
	return $out( array( 'ok' => true ) );
}

/** Insert into the FizurPro CRM tables if they exist; otherwise email the site admin. */
function fzn_save( $email, $page ) {
	global $wpdb;
	$leads = $wpdb->prefix . 'fizurpro_leads';
	$acts  = $wpdb->prefix . 'fizurpro_activities';
	$now   = current_time( 'mysql' );
	$note  = 'Subscribed to FizurPro News & Insights' . ( $page ? " from $page" : '' ) . '.';

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) ) !== $leads ) {
		wp_mail( get_option( 'admin_email' ), 'New newsletter sign-up', "Email: $email\nPage: $page" );
		return;
	}
	$has_acts = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $acts ) ) === $acts;

	$cols     = $wpdb->get_col( "SHOW COLUMNS FROM `$leads`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$leads` WHERE email = %s ORDER BY id ASC LIMIT 1", $email ) ); // phpcs:ignore

	if ( $existing ) {
		if ( $has_acts ) {
			$wpdb->insert( $acts, array( 'lead_id' => $existing, 'user_id' => 0, 'activity_type' => 'enquiry', 'description' => $note, 'created_at' => $now ) );
		}
		return;
	}

	$row = array(
		'name'          => 'Newsletter subscriber',
		'email'         => $email,
		'business'      => '',
		'service'       => 'Newsletter',
		'source'        => 'Newsletter',
		'status'        => 'new',
		'assigned_user' => 0,
		'message'       => $note,
		'created_at'    => $now,
		'updated_at'    => $now,
	);
	$row = array_intersect_key( $row, array_flip( $cols ) );
	if ( $wpdb->insert( $leads, $row ) && $has_acts ) {
		$wpdb->insert( $acts, array( 'lead_id' => (int) $wpdb->insert_id, 'user_id' => 0, 'activity_type' => 'created', 'description' => 'Lead created from the newsletter sign-up.', 'created_at' => $now ) );
	}
}
