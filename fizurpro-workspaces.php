<?php
/**
 * Plugin Name: FizurPro CRM workspaces
 * Description: A separate CRM workspace for each customer who signs up with "Get started free". Each workspace has its own leads, deals, tasks and notes, stored in its own tables and kept apart from the FizurPro team CRM. Customers use it at /workspace/.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-workspaces.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FPW_DB_VERSION = '3';
const FPW_ROLE       = 'fpw_owner';
const FPW_STAGES     = array( 'new' => 'New', 'contacted' => 'Working', 'qualified' => 'Qualification', 'proposal' => 'Proposal', 'won' => 'Closed Won', 'lost' => 'Closed Lost' );

function fpw_t( $name ) { global $wpdb; return $wpdb->prefix . 'fpw_' . $name; }

/* ---------- Tables and role ---------- */
add_action( 'init', function () {
	if ( ! get_role( FPW_ROLE ) ) {
		add_role( FPW_ROLE, 'CRM workspace owner', array( 'read' => true ) );
	}
	if ( get_option( 'fpw_db_version' ) === FPW_DB_VERSION ) { return; }
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . fpw_t( 'workspaces' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(190) NOT NULL DEFAULT '',
owner_id bigint(20) unsigned NOT NULL DEFAULT 0,
currency varchar(8) NOT NULL DEFAULT 'USD',
goal decimal(14,2) NOT NULL DEFAULT 0,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY owner_id (owner_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . fpw_t( 'leads' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
workspace_id bigint(20) unsigned NOT NULL,
name varchar(190) NOT NULL DEFAULT '',
company varchar(190) NOT NULL DEFAULT '',
email varchar(190) NOT NULL DEFAULT '',
phone varchar(60) NOT NULL DEFAULT '',
stage varchar(20) NOT NULL DEFAULT 'new',
amount decimal(14,2) NOT NULL DEFAULT 0,
source varchar(80) NOT NULL DEFAULT '',
close_date date DEFAULT NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY workspace_id (workspace_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . fpw_t( 'tasks' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
workspace_id bigint(20) unsigned NOT NULL,
lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
title varchar(190) NOT NULL DEFAULT '',
due_date date DEFAULT NULL,
done tinyint(1) NOT NULL DEFAULT 0,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY workspace_id (workspace_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . fpw_t( 'notes' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
workspace_id bigint(20) unsigned NOT NULL,
lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
body text NOT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY workspace_id (workspace_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . fpw_t( 'cases' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
workspace_id bigint(20) unsigned NOT NULL,
lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
subject varchar(190) NOT NULL DEFAULT '',
status varchar(20) NOT NULL DEFAULT 'new',
priority varchar(10) NOT NULL DEFAULT 'medium',
origin varchar(20) NOT NULL DEFAULT 'email',
description text NOT NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY workspace_id (workspace_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . fpw_t( 'records' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
workspace_id bigint(20) unsigned NOT NULL,
type varchar(20) NOT NULL DEFAULT '',
lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
data longtext NOT NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY ws_type (workspace_id,type)
) $c;" );
	update_option( 'fpw_db_version', FPW_DB_VERSION );
} );

/* ---------- Who is a workspace user ---------- */
function fpw_workspace_id( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	if ( ! $user || ! $user->exists() ) { return 0; }
	return (int) get_user_meta( $user->ID, 'fpw_workspace_id', true );
}
function fpw_is_owner( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && in_array( FPW_ROLE, (array) $user->roles, true );
}
function fpw_url() { return home_url( '/workspace/' ); }

/** Create an account and an empty workspace (with one example lead) for a new sign-up. Returns user id or WP_Error. */
function fpw_create_account( $email, $name, $company, $phone = '' ) {
	$base = sanitize_user( strtolower( strstr( $email, '@', true ) ), true );
	$base = $base ? $base : 'user';
	$login = $base;
	for ( $i = 2; username_exists( $login ); $i++ ) { $login = $base . $i; }
	$parts = preg_split( '/\s+/', trim( $name ), 2 );
	$uid   = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => wp_generate_password( 32, true, true ),
		'first_name'   => $parts[0],
		'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
		'display_name' => $name,
		'role'         => FPW_ROLE,
	) );
	if ( is_wp_error( $uid ) ) { return $uid; }
	global $wpdb;
	$now = current_time( 'mysql' );
	$wpdb->insert( fpw_t( 'workspaces' ), array( 'name' => $company, 'owner_id' => $uid, 'currency' => 'USD', 'goal' => 0, 'created_at' => $now ) );
	$ws = (int) $wpdb->insert_id;
	update_user_meta( $uid, 'fpw_workspace_id', $ws );
	if ( $phone ) { update_user_meta( $uid, 'fpw_phone', $phone ); }
	$wpdb->insert( fpw_t( 'leads' ), array( 'workspace_id' => $ws, 'name' => 'Sample: Alex Morgan', 'company' => 'Example Co.', 'email' => 'alex@example.com', 'stage' => 'qualified', 'amount' => 2500, 'source' => 'Example', 'close_date' => gmdate( 'Y-m-d', strtotime( '+14 days' ) ), 'created_at' => $now, 'updated_at' => $now ) );
	$lid = (int) $wpdb->insert_id;
	$wpdb->insert( fpw_t( 'tasks' ), array( 'workspace_id' => $ws, 'lead_id' => $lid, 'title' => 'Call Alex to agree next steps', 'due_date' => current_time( 'Y-m-d' ), 'done' => 0, 'created_at' => $now ) );
	wp_new_user_notification( $uid, null, 'user' );
	return $uid;
}

/* Welcome email wording for workspace owners. */
add_filter( 'wp_new_user_notification_email', function ( $mail, $user ) {
	if ( ! fpw_is_owner( $user ) ) { return $mail; }
	if ( ! preg_match( '#https?://\S*action=rp\S*#', $mail['message'], $m ) ) { return $mail; }
	$url  = esc_url( rtrim( $m[0], '>' ) );
	$name = esc_html( '' !== $user->first_name ? $user->first_name : $user->display_name );
	$sign = esc_url( fpw_login_page() );
	$mail['subject'] = 'Your FizurPro CRM workspace is ready';
	$mail['headers'] = array( 'Content-Type: text/html; charset=UTF-8' );
	$mail['message'] = '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#111;max-width:560px">'
		. '<p>Hi ' . $name . ',</p>'
		. '<p>Your free FizurPro CRM workspace is ready. Choose your password to open it:</p>'
		. '<p><a href="' . $url . '" style="display:inline-block;background:#1dbf73;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:bold">Set your password</a></p>'
		. '<p style="font-size:13px;color:#555">If the button does not work, copy this link into your browser:<br><a href="' . $url . '">' . $url . '</a></p>'
		. '<p>After that, log in any time at <a href="' . $sign . '">' . $sign . '</a> with your email address.</p>'
		. '<p>Thanks,<br>FizurPro</p></div>';
	return $mail;
}, 20, 2 );

/* ---------- Keep workspace owners in their workspace ---------- */
add_filter( 'login_redirect', function ( $to, $req, $user ) {
	return ( ! is_wp_error( $user ) && fpw_is_owner( $user ) ) ? fpw_url() : $to;
}, 100, 3 );
add_action( 'admin_init', function () {
	if ( ! fpw_is_owner() || wp_doing_ajax() ) { return; }
	if ( basename( $_SERVER['SCRIPT_NAME'] ?? '' ) === 'admin-post.php' ) { return; }
	wp_safe_redirect( fpw_url() ); exit;
}, 0 );
add_filter( 'show_admin_bar', function ( $show ) { return fpw_is_owner() ? false : $show; }, 20 );

add_action( 'template_redirect', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'client' === $path && fpw_is_owner() ) { wp_safe_redirect( fpw_url() ); exit; }
	if ( 'workspace' !== $path ) { return; }
	if ( ! is_user_logged_in() ) { wp_safe_redirect( fpw_login_page() ); exit; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
	status_header( 200 );
	fpw_render();
	exit;
}, 0 );

/* ---------- REST API (every query is limited to the caller's own workspace) ---------- */
function fpw_ok() { return fpw_workspace_id() > 0; }
/** Staging only: lets a site admin with no workspace make a test workspace for their own log-in. Role is not changed. */
function fpw_test_ok() {
	return is_user_logged_in() && current_user_can( 'manage_options' ) && 0 === strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'staging.' ) && ! fpw_workspace_id();
}
function fpw_lead_row( $id, $ws ) {
	global $wpdb;
	if ( 0 === (int) $ws ) { $l = function_exists( 'fct_lead' ) ? fct_lead( $id ) : null; return $l ? (array) $l : null; } /* workspace 0 is the team CRM */
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fpw_t( 'leads' ) . ' WHERE id = %d AND workspace_id = %d', $id, $ws ), ARRAY_A );
}
function fpw_clean_lead( $p, $partial ) {
	$out = array();
	foreach ( array( 'name' => 190, 'company' => 190, 'phone' => 60, 'source' => 80 ) as $k => $len ) {
		if ( isset( $p[ $k ] ) ) { $out[ $k ] = mb_substr( sanitize_text_field( (string) $p[ $k ] ), 0, $len ); }
	}
	if ( isset( $p['email'] ) ) { $out['email'] = sanitize_email( (string) $p['email'] ); }
	if ( isset( $p['stage'] ) && isset( FPW_STAGES[ $p['stage'] ] ) ) { $out['stage'] = $p['stage']; }
	if ( isset( $p['amount'] ) ) { $out['amount'] = max( 0, round( (float) $p['amount'], 2 ) ); }
	if ( array_key_exists( 'close_date', $p ) ) {
		$d = (string) $p['close_date'];
		$out['close_date'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : null;
	}
	if ( ! $partial && empty( $out['name'] ) ) { return new WP_Error( 'fpw', 'Please enter a name.', array( 'status' => 400 ) ); }
	if ( isset( $out['name'] ) && '' === $out['name'] ) { return new WP_Error( 'fpw', 'Name cannot be empty.', array( 'status' => 400 ) ); }
	return $out;
}

add_action( 'rest_api_init', function () {
	$ns = 'fizurpro-workspace/v1';
	$r  = function ( $route, $methods, $cb ) use ( $ns ) {
		register_rest_route( $ns, $route, array( 'methods' => $methods, 'callback' => $cb, 'permission_callback' => 'fpw_ok' ) );
	};

	$r( '/home', 'GET', function () {
		global $wpdb;
		$ws    = fpw_workspace_id();
		$L     = fpw_t( 'leads' );
		$T     = fpw_t( 'tasks' );
		$today = current_time( 'Y-m-d' );
		$m     = (int) current_time( 'n' );
		$y     = (int) current_time( 'Y' );
		$qs    = sprintf( '%04d-%02d-01', $y, 3 * intdiv( $m - 1, 3 ) + 1 );
		$qe    = gmdate( 'Y-m-t', strtotime( $qs . ' +2 months' ) );
		$old   = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 7 * DAY_IN_SECONDS );
		$open  = "workspace_id=%d AND stage IN ('qualified','proposal')";
		$alerts = array_merge(
			$wpdb->get_results( $wpdb->prepare( "SELECT 'task' k, id, title name, lead_id, due_date d FROM $T WHERE workspace_id=%d AND done=0 AND due_date < %s ORDER BY due_date LIMIT 5", $ws, $today ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT 'closing' k, id, name, id lead_id, close_date d FROM $L WHERE $open AND close_date BETWEEN %s AND %s ORDER BY close_date LIMIT 5", $ws, $today, gmdate( 'Y-m-t', strtotime( $today ) ) ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT 'stale' k, id, name, id lead_id, updated_at d FROM $L WHERE workspace_id=%d AND stage NOT IN ('won','lost') AND updated_at < %s ORDER BY updated_at LIMIT 5", $ws, $old ), ARRAY_A )
		);
		return array(
			'workspace' => $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,currency,goal FROM ' . fpw_t( 'workspaces' ) . ' WHERE id = %d', $ws ), ARRAY_A ),
			'user'      => wp_get_current_user()->first_name,
			'today'     => $today,
			'qs'        => $qs,
			'qe'        => $qe,
			'closed'    => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $L WHERE workspace_id=%d AND stage='won' AND close_date BETWEEN %s AND %s", $ws, $qs, $qe ) ),
			'hot'       => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $L WHERE workspace_id=%d AND stage='proposal'", $ws ) ),
			'wonlist'   => $wpdb->get_results( $wpdb->prepare( "SELECT amount, close_date FROM $L WHERE workspace_id=%d AND stage='won' AND close_date BETWEEN %s AND %s ORDER BY close_date", $ws, $qs, $qe ), ARRAY_A ),
			'tasks'     => $wpdb->get_results( $wpdb->prepare( "SELECT t.*, l.name lead_name FROM $T t LEFT JOIN $L l ON l.id=t.lead_id AND l.workspace_id=t.workspace_id WHERE t.workspace_id=%d AND t.done=0 AND (t.due_date IS NULL OR t.due_date <= %s) ORDER BY t.due_date IS NULL, t.due_date LIMIT 8", $ws, $today ), ARRAY_A ),
			'deals'     => $wpdb->get_results( $wpdb->prepare( "SELECT id,name,company,stage,amount,close_date FROM $L WHERE $open ORDER BY amount DESC LIMIT 5", $ws ), ARRAY_A ),
			'recent'    => $wpdb->get_results( $wpdb->prepare( "SELECT id,name,company,stage,updated_at FROM $L WHERE workspace_id=%d ORDER BY updated_at DESC LIMIT 6", $ws ), ARRAY_A ),
			'alerts'    => $alerts,
		);
	} );

	register_rest_route( $ns, '/test-workspace', array( 'methods' => 'POST', 'permission_callback' => 'fpw_test_ok', 'callback' => function () {
		global $wpdb;
		$uid = get_current_user_id();
		$wpdb->insert( fpw_t( 'workspaces' ), array( 'name' => 'Test workspace', 'owner_id' => $uid, 'currency' => 'USD', 'goal' => 0, 'created_at' => current_time( 'mysql' ) ) );
		update_user_meta( $uid, 'fpw_workspace_id', (int) $wpdb->insert_id );
		return array( 'ok' => true );
	} ) );
	$r( '/workspace', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$d = array();
		if ( null !== $q['name'] ) { $d['name'] = mb_substr( sanitize_text_field( $q['name'] ), 0, 190 ); }
		if ( null !== $q['currency'] && preg_match( '/^[A-Z]{3}$/', (string) $q['currency'] ) ) { $d['currency'] = $q['currency']; }
		if ( null !== $q['goal'] ) { $d['goal'] = max( 0, round( (float) $q['goal'], 2 ) ); }
		if ( $d ) { $wpdb->update( fpw_t( 'workspaces' ), $d, array( 'id' => fpw_workspace_id() ) ); }
		return array( 'ok' => true );
	} );

	$r( '/leads', 'GET', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws = fpw_workspace_id();
		$s  = trim( (string) $q['q'] );
		if ( '' !== $s ) {
			$like = '%' . $wpdb->esc_like( $s ) . '%';
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fpw_t( 'leads' ) . ' WHERE workspace_id=%d AND (name LIKE %s OR company LIKE %s OR email LIKE %s) ORDER BY updated_at DESC LIMIT 500', $ws, $like, $like, $like ), ARRAY_A );
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fpw_t( 'leads' ) . ' WHERE workspace_id=%d ORDER BY updated_at DESC LIMIT 500', $ws ), ARRAY_A );
	} );

	$r( '/leads', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$d = fpw_clean_lead( $q->get_params(), false );
		if ( is_wp_error( $d ) ) { return $d; }
		$now = current_time( 'mysql' );
		$d  += array( 'workspace_id' => fpw_workspace_id(), 'created_at' => $now, 'updated_at' => $now );
		if ( 'won' === ( $d['stage'] ?? '' ) && empty( $d['close_date'] ) ) { $d['close_date'] = current_time( 'Y-m-d' ); }
		$wpdb->insert( fpw_t( 'leads' ), $d );
		$id = (int) $wpdb->insert_id;
		fpw_run_rules( $d['workspace_id'], 'lead_created', $id, $d['name'] ?? '' );
		if ( 'won' === ( $d['stage'] ?? '' ) ) { fpw_run_rules( $d['workspace_id'], 'opp_won', $id, $d['name'] ?? '' ); }
		return array( 'id' => $id );
	} );

	$r( '/leads/(?P<id>\d+)', 'GET', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws   = fpw_workspace_id();
		$lead = fpw_lead_row( (int) $q['id'], $ws );
		if ( ! $lead ) { return new WP_Error( 'fpw', 'Not found.', array( 'status' => 404 ) ); }
		$lead['notes'] = $wpdb->get_results( $wpdb->prepare( 'SELECT id,body,created_at FROM ' . fpw_t( 'notes' ) . ' WHERE workspace_id=%d AND lead_id=%d ORDER BY id DESC', $ws, $lead['id'] ), ARRAY_A );
		$lead['tasks'] = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fpw_t( 'tasks' ) . ' WHERE workspace_id=%d AND lead_id=%d ORDER BY done, due_date IS NULL, due_date', $ws, $lead['id'] ), ARRAY_A );
		return $lead;
	} );

	$r( '/leads/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws   = fpw_workspace_id();
		$lead = fpw_lead_row( (int) $q['id'], $ws );
		if ( ! $lead ) { return new WP_Error( 'fpw', 'Not found.', array( 'status' => 404 ) ); }
		$d = fpw_clean_lead( $q->get_params(), true );
		if ( is_wp_error( $d ) ) { return $d; }
		if ( isset( $d['stage'] ) && 'won' === $d['stage'] && 'won' !== $lead['stage'] && empty( $d['close_date'] ) ) { $d['close_date'] = current_time( 'Y-m-d' ); }
		$d['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fpw_t( 'leads' ), $d, array( 'id' => $lead['id'], 'workspace_id' => $ws ) );
		if ( isset( $d['stage'] ) && 'won' === $d['stage'] && 'won' !== $lead['stage'] ) { fpw_run_rules( $ws, 'opp_won', (int) $lead['id'], $d['name'] ?? $lead['name'] ); }
		return array( 'ok' => true );
	} );

	$r( '/leads/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws = fpw_workspace_id();
		$id = (int) $q['id'];
		if ( ! fpw_lead_row( $id, $ws ) ) { return new WP_Error( 'fpw', 'Not found.', array( 'status' => 404 ) ); }
		foreach ( array( 'notes', 'tasks' ) as $t ) { $wpdb->delete( fpw_t( $t ), array( 'lead_id' => $id, 'workspace_id' => $ws ) ); }
		$wpdb->delete( fpw_t( 'leads' ), array( 'id' => $id, 'workspace_id' => $ws ) );
		return array( 'ok' => true );
	} );

	$r( '/notes', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws   = fpw_workspace_id();
		$lid  = (int) $q['lead_id'];
		$body = trim( sanitize_textarea_field( (string) $q['body'] ) );
		if ( ! fpw_lead_row( $lid, $ws ) || '' === $body ) { return new WP_Error( 'fpw', 'Please write a note.', array( 'status' => 400 ) ); }
		$now = current_time( 'mysql' );
		$wpdb->insert( fpw_t( 'notes' ), array( 'workspace_id' => $ws, 'lead_id' => $lid, 'body' => mb_substr( $body, 0, 5000 ), 'created_at' => $now ) );
		$wpdb->update( fpw_t( 'leads' ), array( 'updated_at' => $now ), array( 'id' => $lid, 'workspace_id' => $ws ) );
		return array( 'ok' => true );
	} );

	$r( '/tasks', 'GET', function () {
		global $wpdb;
		$ws = fpw_workspace_id();
		$L  = fpw_t( 'leads' );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT t.*, l.name lead_name FROM ' . fpw_t( 'tasks' ) . " t LEFT JOIN $L l ON l.id=t.lead_id AND l.workspace_id=t.workspace_id WHERE t.workspace_id=%d ORDER BY t.done, t.due_date IS NULL, t.due_date LIMIT 500", $ws ), ARRAY_A );
	} );

	$r( '/tasks', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$ws    = fpw_workspace_id();
		$title = mb_substr( sanitize_text_field( (string) $q['title'] ), 0, 190 );
		$lid   = (int) $q['lead_id'];
		$due   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $q['due_date'] ) ? $q['due_date'] : null;
		if ( '' === $title ) { return new WP_Error( 'fpw', 'Please name the task.', array( 'status' => 400 ) ); }
		if ( $lid && ! fpw_lead_row( $lid, $ws ) ) { $lid = 0; }
		$wpdb->insert( fpw_t( 'tasks' ), array( 'workspace_id' => $ws, 'lead_id' => $lid, 'title' => $title, 'due_date' => $due, 'done' => 0, 'created_at' => current_time( 'mysql' ) ) );
		return array( 'id' => (int) $wpdb->insert_id );
	} );

	$r( '/tasks/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$wpdb->update( fpw_t( 'tasks' ), array( 'done' => $q['done'] ? 1 : 0 ), array( 'id' => (int) $q['id'], 'workspace_id' => fpw_workspace_id() ) );
		return array( 'ok' => true );
	} );

	$r( '/tasks/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		$wpdb->delete( fpw_t( 'tasks' ), array( 'id' => (int) $q['id'], 'workspace_id' => fpw_workspace_id() ) );
		return array( 'ok' => true );
	} );
	$case_in = function ( WP_REST_Request $q, $ws ) {
		$d = array();
		foreach ( array( 'subject' => 190, 'status' => 20, 'priority' => 10, 'origin' => 20 ) as $k => $n ) {
			if ( null !== $q[ $k ] ) { $d[ $k ] = mb_substr( sanitize_text_field( (string) $q[ $k ] ), 0, $n ); }
		}
		if ( isset( $d['status'] ) && ! in_array( $d['status'], array( 'new', 'working', 'escalated', 'closed' ), true ) ) { $d['status'] = 'new'; }
		if ( isset( $d['priority'] ) && ! in_array( $d['priority'], array( 'low', 'medium', 'high' ), true ) ) { $d['priority'] = 'medium'; }
		if ( null !== $q['description'] ) { $d['description'] = sanitize_textarea_field( (string) $q['description'] ); }
		if ( null !== $q['lead_id'] ) { $l = (int) $q['lead_id']; $d['lead_id'] = ( $l && fpw_lead_row( $l, $ws ) ) ? $l : 0; }
		return $d;
	};

	$r( '/cases', 'GET', function () {
		global $wpdb;
		$L = fpw_t( 'leads' );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT c.*, l.name contact_name FROM ' . fpw_t( 'cases' ) . " c LEFT JOIN $L l ON l.id=c.lead_id AND l.workspace_id=c.workspace_id WHERE c.workspace_id=%d ORDER BY c.id DESC LIMIT 500", fpw_workspace_id() ), ARRAY_A );
	} );

	$r( '/cases', 'POST', function ( WP_REST_Request $q ) use ( $case_in ) {
		global $wpdb;
		$ws = fpw_workspace_id();
		$d  = $case_in( $q, $ws );
		if ( empty( $d['subject'] ) ) { return new WP_Error( 'fpw', 'Please add a subject.', array( 'status' => 400 ) ); }
		$now = current_time( 'mysql' );
		$wpdb->insert( fpw_t( 'cases' ), $d + array( 'workspace_id' => $ws, 'status' => 'new', 'priority' => 'medium', 'origin' => 'email', 'description' => '', 'lead_id' => 0, 'created_at' => $now, 'updated_at' => $now ) );
		$id = (int) $wpdb->insert_id;
		fpw_run_rules( $ws, 'case_created', (int) ( $d['lead_id'] ?? 0 ), $d['subject'] );
		return array( 'id' => $id );
	} );

	$r( '/cases/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) use ( $case_in ) {
		global $wpdb;
		$ws = fpw_workspace_id();
		$d  = $case_in( $q, $ws );
		if ( isset( $d['subject'] ) && '' === $d['subject'] ) { unset( $d['subject'] ); }
		$d['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fpw_t( 'cases' ), $d, array( 'id' => (int) $q['id'], 'workspace_id' => $ws ) );
		return array( 'ok' => true );
	} );

	$r( '/cases/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		$wpdb->delete( fpw_t( 'cases' ), array( 'id' => (int) $q['id'], 'workspace_id' => fpw_workspace_id() ) );
		return array( 'ok' => true );
	} );
} );


/* ---------- Marketing, Commerce and Automation: simple records kept in one table ---------- */
function fpw_objs() {
	return array(
		'campaigns' => array( 'app' => 'marketing', 'one' => 'Campaign', 'many' => 'Campaigns', 'ico' => 'cmp', 'fields' => array(
			array( 'name', 'Campaign Name', 'text', 190, 1 ),
			array( 'type', 'Type', 'select', array( 'email' => 'Email', 'social' => 'Social Media', 'ads' => 'Advertisement', 'event' => 'Event', 'webinar' => 'Webinar', 'other' => 'Other' ) ),
			array( 'status', 'Status', 'select', array( 'planned' => 'Planned', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'aborted' => 'Aborted' ) ),
			array( 'start_date', 'Start Date', 'date' ), array( 'end_date', 'End Date', 'date' ),
			array( 'budget', 'Budgeted Cost', 'money' ), array( 'actual', 'Actual Cost', 'money' ), array( 'revenue', 'Expected Revenue', 'money' ),
			array( 'leads', 'Leads Generated', 'number' ),
			array( 'description', 'Description', 'textarea' ),
		) ),
		'products'  => array( 'app' => 'commerce', 'one' => 'Product', 'many' => 'Products', 'ico' => 'prd', 'fields' => array(
			array( 'name', 'Product Name', 'text', 190, 1 ),
			array( 'code', 'Product Code', 'text', 60 ),
			array( 'family', 'Product Family', 'select', array( 'service' => 'Service', 'software' => 'Software', 'subscription' => 'Subscription', 'hardware' => 'Hardware', 'other' => 'Other' ) ),
			array( 'price', 'List Price', 'money' ),
			array( 'active', 'Active', 'check' ),
			array( 'description', 'Product Description', 'textarea' ),
		) ),
		'orders'    => array( 'app' => 'commerce', 'one' => 'Order', 'many' => 'Orders', 'ico' => 'ord', 'fields' => array(
			array( 'lead_id', 'Customer', 'lead', 0, 1 ),
			array( 'product_id', 'Product', 'ref', 'products' ),
			array( 'quantity', 'Quantity', 'number' ),
			array( 'amount', 'Order Amount', 'money' ),
			array( 'status', 'Status', 'select', array( 'draft' => 'Draft', 'activated' => 'Activated', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled' ) ),
			array( 'order_date', 'Order Start Date', 'date' ),
			array( 'description', 'Description', 'textarea' ),
		) ),
		'rules'     => array( 'app' => 'automation', 'one' => 'Flow', 'many' => 'Flows', 'ico' => 'flw', 'fields' => array(
			array( 'name', 'Flow Name', 'text', 190, 1 ),
			array( 'trigger_on', 'When', 'select', array( 'lead_created' => 'A lead is created', 'opp_won' => 'An opportunity is won', 'case_created' => 'A case is created', 'order_activated' => 'An order is activated' ) ),
			array( 'action', 'Then', 'select', array( 'task' => 'Create a task', 'note' => 'Add a note to the record' ) ),
			array( 'text', 'Task subject or note ({name} = record name)', 'text', 190, 1 ),
			array( 'due_days', 'Task due in (days)', 'number' ),
			array( 'active', 'Active', 'check' ),
			array( 'runs', 'Times Run', 'ro' ),
		) ),
	);
}

function fpw_rec_rows( $ws, $type ) {
	global $wpdb;
	$L    = ( 0 === (int) $ws && function_exists( 'fct_L' ) ) ? fct_L() : fpw_t( 'leads' );
	$on   = 0 === (int) $ws ? 'l.id=r.lead_id' : 'l.id=r.lead_id AND l.workspace_id=r.workspace_id';
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT r.*, l.name lead_name FROM ' . fpw_t( 'records' ) . " r LEFT JOIN $L l ON $on WHERE r.workspace_id=%d AND r.type=%s ORDER BY r.id DESC LIMIT 500", $ws, $type ), ARRAY_A );
	return array_map( function ( $r ) {
		$d = json_decode( $r['data'], true );
		unset( $r['data'] );
		return array_merge( is_array( $d ) ? $d : array(), $r );
	}, $rows );
}

function fpw_rec_get( $ws, $type, $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fpw_t( 'records' ) . ' WHERE id=%d AND workspace_id=%d AND type=%s', $id, $ws, $type ), ARRAY_A );
}

/** Clean one record's fields; $old is the stored data when editing. */
function fpw_rec_clean( $type, $p, $ws, $old ) {
	$o = fpw_objs()[ $type ];
	$d = $old;
	foreach ( $o['fields'] as $f ) {
		list( $k, $label, $t ) = $f;
		if ( 'ro' === $t ) { if ( ! isset( $d[ $k ] ) ) { $d[ $k ] = 0; } continue; }
		$has = array_key_exists( $k, $p ) && null !== $p[ $k ];
		if ( ! $has && null !== $old ) { continue; }
		$v = $has ? $p[ $k ] : null;
		switch ( $t ) {
			case 'text': $v = mb_substr( sanitize_text_field( (string) $v ), 0, $f[3] ); break;
			case 'textarea': $v = mb_substr( sanitize_textarea_field( (string) $v ), 0, 5000 ); break;
			case 'select': $v = isset( $f[3][ (string) $v ] ) ? (string) $v : array_keys( $f[3] )[0]; break;
			case 'date': $v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : ''; break;
			case 'money': $v = round( max( 0, (float) $v ), 2 ); break;
			case 'number': $v = max( 0, (int) $v ); break;
			case 'check': $v = ( $has ? ( $v && '0' !== $v ) : true ) ? 1 : 0; break;
			case 'lead': $v = (int) $v; if ( $v && ! fpw_lead_row( $v, $ws ) ) { $v = 0; } break;
			case 'ref': $v = (int) $v; if ( $v && ! fpw_rec_get( $ws, $f[3], $v ) ) { $v = 0; } break;
		}
		if ( ! empty( $f[4] ) && ( '' === $v || 0 === $v ) ) { return new WP_Error( 'fpw', 'Please fill in ' . $label . '.', array( 'status' => 400 ) ); }
		$d[ $k ] = $v;
	}
	if ( 'orders' === $type ) {
		if ( ! $d['quantity'] ) { $d['quantity'] = 1; }
		if ( ! $d['amount'] && $d['product_id'] ) {
			$pr = fpw_rec_get( $ws, 'products', $d['product_id'] );
			$pd = $pr ? json_decode( $pr['data'], true ) : array();
			$d['amount'] = round( (float) ( $pd['price'] ?? 0 ) * $d['quantity'], 2 );
		}
		if ( ! $d['order_date'] ) { $d['order_date'] = current_time( 'Y-m-d' ); }
	}
	return $d;
}

/** Run the workspace's active flows for one event. */
function fpw_run_rules( $ws, $trigger, $lead_id, $name ) {
	global $wpdb;
	foreach ( fpw_rec_rows( $ws, 'rules' ) as $r ) {
		if ( empty( $r['active'] ) || ( $r['trigger_on'] ?? '' ) !== $trigger ) { continue; }
		$text = str_replace( '{name}', (string) $name, (string) ( $r['text'] ?? '' ) );
		$now  = current_time( 'mysql' );
		if ( 'note' === ( $r['action'] ?? '' ) ) {
			if ( ! $lead_id ) { continue; }
			if ( 0 === (int) $ws && class_exists( 'FPC_Core' ) ) { FPC_Core::log( $lead_id, 'note', mb_substr( $text, 0, 5000 ) ); FPC_Core::touch_lead( $lead_id ); }
			else $wpdb->insert( fpw_t( 'notes' ), array( 'workspace_id' => $ws, 'lead_id' => $lead_id, 'body' => mb_substr( $text, 0, 5000 ), 'created_at' => $now ) );
		} else {
			$due = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +' . (int) ( $r['due_days'] ?? 0 ) . ' days' ) );
			$wpdb->insert( fpw_t( 'tasks' ), array( 'workspace_id' => $ws, 'lead_id' => $lead_id, 'title' => mb_substr( $text, 0, 190 ), 'due_date' => $due, 'done' => 0, 'created_at' => $now ) );
		}
		$row  = fpw_rec_get( $ws, 'rules', (int) $r['id'] );
		$data = json_decode( $row['data'], true );
		$data['runs'] = (int) ( $data['runs'] ?? 0 ) + 1;
		$wpdb->update( fpw_t( 'records' ), array( 'data' => wp_json_encode( $data ) ), array( 'id' => $row['id'] ) );
	}
}

add_action( 'rest_api_init', function () {
	$ns   = 'fizurpro-workspace/v1';
	$type = '(?P<type>campaigns|products|orders|rules)';
	$base = array( 'permission_callback' => 'fpw_ok' );
	register_rest_route( $ns, '/obj/' . $type, array(
		$base + array( 'methods' => 'GET', 'callback' => function ( WP_REST_Request $q ) { return fpw_rec_rows( fpw_workspace_id(), $q['type'] ); } ),
		$base + array( 'methods' => 'POST', 'callback' => function ( WP_REST_Request $q ) {
			global $wpdb;
			$ws = fpw_workspace_id();
			$t  = $q['type'];
			$d  = fpw_rec_clean( $t, $q->get_params(), $ws, null );
			if ( is_wp_error( $d ) ) { return $d; }
			$now = current_time( 'mysql' );
			$wpdb->insert( fpw_t( 'records' ), array( 'workspace_id' => $ws, 'type' => $t, 'lead_id' => (int) ( $d['lead_id'] ?? 0 ), 'data' => wp_json_encode( $d ), 'created_at' => $now, 'updated_at' => $now ) );
			$id = (int) $wpdb->insert_id;
			if ( 'orders' === $t && 'activated' === $d['status'] ) { fpw_run_rules( $ws, 'order_activated', (int) $d['lead_id'], 'Order ' . str_pad( (string) $id, 5, '0', STR_PAD_LEFT ) ); }
			return array( 'id' => $id );
		} ),
	) );
	register_rest_route( $ns, '/obj/' . $type . '/(?P<id>\d+)', array(
		$base + array( 'methods' => 'POST', 'callback' => function ( WP_REST_Request $q ) {
			global $wpdb;
			$ws  = fpw_workspace_id();
			$t   = $q['type'];
			$row = fpw_rec_get( $ws, $t, (int) $q['id'] );
			if ( ! $row ) { return new WP_Error( 'fpw', 'Not found.', array( 'status' => 404 ) ); }
			$old = json_decode( $row['data'], true );
			$d   = fpw_rec_clean( $t, $q->get_params(), $ws, is_array( $old ) ? $old : array() );
			if ( is_wp_error( $d ) ) { return $d; }
			$wpdb->update( fpw_t( 'records' ), array( 'lead_id' => (int) ( $d['lead_id'] ?? 0 ), 'data' => wp_json_encode( $d ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $row['id'] ) );
			if ( 'orders' === $t && 'activated' === $d['status'] && 'activated' !== ( $old['status'] ?? '' ) ) { fpw_run_rules( $ws, 'order_activated', (int) $d['lead_id'], 'Order ' . str_pad( (string) $row['id'], 5, '0', STR_PAD_LEFT ) ); }
			return array( 'ok' => true );
		} ),
		$base + array( 'methods' => 'DELETE', 'callback' => function ( WP_REST_Request $q ) {
			global $wpdb;
			$wpdb->delete( fpw_t( 'records' ), array( 'id' => (int) $q['id'], 'workspace_id' => fpw_workspace_id(), 'type' => $q['type'] ) );
			return array( 'ok' => true );
		} ),
	) );
} );

/* FizurPro log-in page (Salesforce-style). Staging keeps it under /preview-crm/ because /account/ there is the shop's. */
function fpw_login_page() {
	return 0 === strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'staging.' ) ? home_url( '/preview-crm/account/' ) : home_url( '/account/' );
}

/* ---------- The /workspace/ app ---------- */
function fpw_render( $over = array() ) {
	$u   = wp_get_current_user();
	$cfg = array(
		'api'    => esc_url_raw( rest_url( 'fizurpro-workspace/v1' ) ),
		'nonce'  => wp_create_nonce( 'wp_rest' ),
		'stages' => FPW_STAGES,
		'name'   => $u->first_name ? $u->first_name : $u->display_name,
		'email'  => $u->user_email,
		'logout' => html_entity_decode( wp_logout_url( fpw_login_page() ) ), // raw & for JS; one click, no confirm page
		'pass'   => site_url( 'wp-login.php?action=lostpassword', 'login' ), // not the shop's lost-password page
		'home'   => home_url( '/' ),
		'objs'   => fpw_objs(),
		'testws' => fpw_test_ok(),
	);
	$cfg = array_merge( $cfg, $over ); // the team CRM at /crm/ points the app at its own data
	$dir = __DIR__ . '/workspace-app/';
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Home | FizurPro CRM</title>';
	echo '<style>' . file_get_contents( $dir . 'app.css' ) . '</style></head><body>';
	$ic = array( 'home' => 'M12 3 2 12h3v8h5v-6h4v6h5v-8h3z', 'leads' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z', 'opps' => 'M3 18h18v2H3zM3 7l4.5 4L12 4l4.5 7L21 7l-2 9H5z', 'accounts' => 'M4 21V3h10v4h6v14h-6v-4h-4v4zM7 6v2h2V6zm4 0v2h2V6zM7 10v2h2v-2zm4 0v2h2v-2zm5 1v2h2v-2zM7 14v2h2v-2zm9 0v2h2v-2z', 'tasks' => 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z' );
	echo '<nav class="rail" aria-label="Apps">';
	$ic['contacts'] = 'M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.7 0-6 1.3-6 3.5V19h12v-2.5C14 14.3 10.7 13 8 13zm8 0c-.3 0-.6 0-1 .1 1.2.8 2 1.9 2 3.4V19h5v-2.5c0-2.2-3.3-3.5-6-3.5z';
	$ic['sales']    = 'M3 3h2v16h16v2H3zm4 12 4-5 3 3 5-6 1.5 1.3-6.4 7.7-3-3-2.6 3.3z';
	$ic['service']  = 'M12 21 10.6 19.7C5.4 15 2 12 2 8.3 2 5.3 4.3 3 7.3 3c1.7 0 3.4.8 4.7 2.1C13.3 3.8 15 3 16.7 3 19.7 3 22 5.3 22 8.3c0 3.7-3.4 6.7-8.6 11.4z';
	$ic['marketing']  = 'M3 10v4h3l5 4V6L6 10zm13.5 2A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z';
	$ic['commerce']   = 'M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4H2V2h4.5l1 2H21l-3.6 8H8.1l-1 2H19v2H4l2.2-4.3z';
	$ic['automation'] = 'M13 2 4 14h7l-1 8 9-12h-7z';
	foreach ( array( 'home' => array( 'home', 'Home' ), 'contacts' => array( 'contacts', 'Contacts' ), 'accounts' => array( 'accounts', 'Accounts' ), 'sales' => array( 'leads', 'Sales' ), 'service' => array( 'cases', 'Service' ), 'marketing' => array( 'campaigns', 'Marketing' ), 'commerce' => array( 'orders', 'Commerce' ), 'automation' => array( 'rules', 'Automation' ) ) as $k => $v ) {
		echo '<a data-r="' . $k . '" href="#' . $v[0] . '"><span><svg viewBox="0 0 24 24"><path d="' . $ic[ $k ] . '"/></svg></span>' . $v[1] . '</a>';
	}
	echo '<button type="button" id="ms2"><span><svg viewBox="0 0 24 24"><path d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7.6 7.6 0 0 0-1.7-1L15 3h-4l-.4 2.7a7.6 7.6 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1a7.6 7.6 0 0 0 1.7 1L11 21h4l.4-2.7a7.6 7.6 0 0 0 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z"/></svg></span>Your Account</button></nav>';
	echo '<header class="gh"><a class="logo" id="wh" href="#home" aria-label="FizurPro CRM home"><img src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="FizurPro" width="36" height="36"></a>'
		. '<form class="gs" id="sf" role="search"><span>All</span><svg class="si" viewBox="0 0 24 24"><path d="M10 2a8 8 0 0 1 6.3 12.9l5.4 5.4-1.4 1.4-5.4-5.4A8 8 0 1 1 10 2zm0 2a6 6 0 1 0 0 12 6 6 0 0 0 0-12z"/></svg><input id="sq" type="search" placeholder="Search..." aria-label="Search"></form>'
		. '<div class="gi"><a class="ib" href="#tasks" title="To Do List"><svg viewBox="0 0 24 24"><path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm6-6V11a6 6 0 0 0-5-5.9V4a1 1 0 0 0-2 0v1.1A6 6 0 0 0 6 11v5l-2 2v1h16v-1z"/></svg></a><div class="me"><button class="av" id="mb" aria-label="Your profile"></button><div class="menu" id="mn"><div class="mh"><b id="mnm"></b><span id="me"></span></div>'
		. '<button id="ms" type="button">Workspace settings</button><a id="mp" href="#">Change password</a><a id="mh" href="#">FizurPro website</a><a id="mo" href="#">Log out</a></div></div></div></header>';
	echo '<nav class="nb"><button class="waffle" id="wb" aria-label="App launcher"></button><div class="menu" id="wm"></div><span class="appn" id="appn">Sales</span><div class="tabs" id="tabs">';
	echo '</div></nav><main id="app"><div class="card"><div class="empty">Loading...</div></div></main><div class="ub"><a href="#tasks"><svg width="16" height="16" viewBox="0 0 24 24" fill="#444"><path d="M3 5h2v2H3zm4 0h14v2H7zM3 11h2v2H3zm4 0h14v2H7zm-4 6h2v2H3zm4 0h14v2H7z"/></svg>To Do List</a></div><div id="md"></div><div id="toast" aria-live="polite"></div>';
	echo '<script>window.FPW=' . wp_json_encode( $cfg ) . ';</script><script>' . file_get_contents( $dir . 'app.js' ) . '</script></body></html>';
}

/* ---------- Admin: CRM customers page ---------- */
if ( is_admin() && is_readable( __DIR__ . '/fizurpro-crm-customers.php' ) ) { require_once __DIR__ . '/fizurpro-crm-customers.php'; }

/* ---------- User activity monitor (tracking + admin page) ---------- */
if ( is_readable( __DIR__ . '/fizurpro-crm-monitor.php' ) ) { require_once __DIR__ . '/fizurpro-crm-monitor.php'; }

/* ---------- Homepage CRM video setting + REST ---------- */
if ( is_readable( __DIR__ . '/fizurpro-home-video.php' ) ) { require_once __DIR__ . '/fizurpro-home-video.php'; }

/* ---------- Team CRM at /crm/: one log-in (/account/) and the workspace look ---------- */
if ( is_readable( __DIR__ . '/fizurpro-crm-unify.php' ) ) { require_once __DIR__ . '/fizurpro-crm-unify.php'; }
