<?php
/**
 * Plugin Name: FizurPro Headless Bridge
 * Description: Lets the Next.js front end use the existing FizurPro contact form handler (theme + FizurPro CRM). Gives the static pages a fresh form token and allows redirects back to the front end. No data is stored here.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-headless.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Front-end origins that may use the form bridge. */
function fzh_origins() {
	return apply_filters( 'fzh_origins', array( 'https://fizurpro.com', 'https://www.fizurpro.com', 'https://staging.fizurpro.com' ) );
}

/**
 * The nonce action the contact handler verifies for the field `fizurpro_contact_nonce`.
 * Read from the FizurPro CRM capture code and the active theme, so it always matches them.
 */
function fzh_contact_action() {
	$cached = get_transient( 'fzh_contact_action2' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$files = array_merge(
		glob( WP_PLUGIN_DIR . '/fizurpro-crm/includes/*.php' ) ?: array(),
		glob( get_stylesheet_directory() . '/{*.php,inc/*.php,includes/*.php}', GLOB_BRACE ) ?: array(),
		glob( get_template_directory() . '/{*.php,inc/*.php,includes/*.php}', GLOB_BRACE ) ?: array()
	);
	$action = '';
	foreach ( $files as $file ) {
		$src = (string) file_get_contents( $file );
		if ( preg_match( "/wp_verify_nonce\(\s*[^;]*?fizurpro_contact_nonce[^;]*?,\s*['\"]([A-Za-z0-9_\-]+)['\"]\s*\)/", $src, $m )
			|| preg_match( "/check_admin_referer\(\s*['\"]([A-Za-z0-9_\-]+)['\"]\s*,\s*['\"]fizurpro_contact_nonce['\"]/", $src, $m )
			|| preg_match( "/wp_nonce_field\(\s*['\"]([A-Za-z0-9_\-]+)['\"]\s*,\s*['\"]fizurpro_contact_nonce['\"]/", $src, $m ) ) {
			$action = $m[1];
			break;
		}
	}
	if ( '' === $action ) {
		$action = 'fizurpro_contact';
	}
	set_transient( 'fzh_contact_action2', $action, DAY_IN_SECONDS );
	return $action;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/contact-token', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			// REST ignores login cookies without a REST nonce, but admin-post.php does not:
			// make the token for the same user the form handler will see.
			$uid = wp_validate_auth_cookie( '', 'logged_in' );
			if ( $uid ) {
				wp_set_current_user( $uid );
			}
			$res = new WP_REST_Response( array( 'nonce' => wp_create_nonce( fzh_contact_action() ) ) );
			$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			return $res;
		},
	) );
} );

// CORS for the token request when the front end runs on another host.
add_filter( 'rest_pre_serve_request', function ( $served, $result, $request ) {
	if ( 0 === strpos( $request->get_route(), '/fizurpro-headless/' ) ) {
		$origin = get_http_origin();
		if ( $origin && in_array( $origin, fzh_origins(), true ) ) {
			header( 'Access-Control-Allow-Origin: ' . $origin );
			header( 'Vary: Origin' );
		}
	}
	return $served;
}, 10, 3 );

// Let the contact handler redirect back to the front end (?contact=sent).
add_filter( 'allowed_redirect_hosts', function ( $hosts ) {
	foreach ( fzh_origins() as $o ) {
		$hosts[] = wp_parse_url( $o, PHP_URL_HOST );
	}
	return array_unique( $hosts );
} );
