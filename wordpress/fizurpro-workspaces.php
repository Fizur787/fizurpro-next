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

const FPW_DB_VERSION = '2';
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
	$sign = esc_url( home_url( '/account/' ) );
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
	if ( ! is_user_logged_in() ) { wp_safe_redirect( home_url( '/account/' ) ); exit; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
	status_header( 200 );
	fpw_render();
	exit;
}, 0 );

/* ---------- REST API (every query is limited to the caller's own workspace) ---------- */
function fpw_ok() { return fpw_workspace_id() > 0; }
function fpw_lead_row( $id, $ws ) {
	global $wpdb;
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
		return array( 'id' => (int) $wpdb->insert_id );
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
		return array( 'id' => (int) $wpdb->insert_id );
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


/* ---------- The /workspace/ app ---------- */
function fpw_render() {
	$u   = wp_get_current_user();
	$cfg = array(
		'api'    => esc_url_raw( rest_url( 'fizurpro-workspace/v1' ) ),
		'nonce'  => wp_create_nonce( 'wp_rest' ),
		'stages' => FPW_STAGES,
		'name'   => $u->first_name ? $u->first_name : $u->display_name,
		'email'  => $u->user_email,
		'logout' => wp_logout_url( home_url( '/' ) ),
		'pass'   => wp_lostpassword_url(),
		'home'   => home_url( '/' ),
	);
	$dir = __DIR__ . '/workspace-app/';
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Home | FizurPro CRM</title>';
	echo '<style>' . file_get_contents( $dir . 'app.css' ) . '</style></head><body>';
	$ic = array( 'home' => 'M12 3 2 12h3v8h5v-6h4v6h5v-8h3z', 'leads' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z', 'opps' => 'M3 18h18v2H3zM3 7l4.5 4L12 4l4.5 7L21 7l-2 9H5z', 'accounts' => 'M4 21V3h10v4h6v14h-6v-4h-4v4zM7 6v2h2V6zm4 0v2h2V6zM7 10v2h2v-2zm4 0v2h2v-2zm5 1v2h2v-2zM7 14v2h2v-2zm9 0v2h2v-2z', 'tasks' => 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z' );
	echo '<nav class="rail" aria-label="Apps">';
	$ic['contacts'] = 'M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 2c-2.7 0-6 1.3-6 3.5V19h12v-2.5C14 14.3 10.7 13 8 13zm8 0c-.3 0-.6 0-1 .1 1.2.8 2 1.9 2 3.4V19h5v-2.5c0-2.2-3.3-3.5-6-3.5z';
	$ic['sales']    = 'M3 3h2v16h16v2H3zm4 12 4-5 3 3 5-6 1.5 1.3-6.4 7.7-3-3-2.6 3.3z';
	$ic['service']  = 'M12 21 10.6 19.7C5.4 15 2 12 2 8.3 2 5.3 4.3 3 7.3 3c1.7 0 3.4.8 4.7 2.1C13.3 3.8 15 3 16.7 3 19.7 3 22 5.3 22 8.3c0 3.7-3.4 6.7-8.6 11.4z';
	foreach ( array( 'home' => array( 'home', 'Home' ), 'contacts' => array( 'contacts', 'Contacts' ), 'accounts' => array( 'accounts', 'Accounts' ), 'sales' => array( 'leads', 'Sales' ), 'service' => array( 'cases', 'Service' ) ) as $k => $v ) {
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
