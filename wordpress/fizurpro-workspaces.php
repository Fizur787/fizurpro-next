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

const FPW_DB_VERSION = '1';
const FPW_ROLE       = 'fpw_owner';
const FPW_STAGES     = array( 'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal', 'won' => 'Won', 'lost' => 'Lost' );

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
		$w     = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,currency,goal FROM ' . fpw_t( 'workspaces' ) . ' WHERE id = %d', $ws ), ARRAY_A );
		return array(
			'workspace' => $w,
			'user'      => wp_get_current_user()->first_name,
			'today'     => $today,
			'closed'    => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $L WHERE workspace_id=%d AND stage='won' AND close_date >= %s", $ws, $qs ) ),
			'open'      => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $L WHERE workspace_id=%d AND stage NOT IN ('won','lost')", $ws ) ),
			'counts'    => $wpdb->get_results( $wpdb->prepare( "SELECT stage, COUNT(*) n, COALESCE(SUM(amount),0) total FROM $L WHERE workspace_id=%d GROUP BY stage", $ws ), ARRAY_A ),
			'tasks'     => $wpdb->get_results( $wpdb->prepare( "SELECT t.*, l.name lead_name FROM $T t LEFT JOIN $L l ON l.id=t.lead_id AND l.workspace_id=t.workspace_id WHERE t.workspace_id=%d AND t.done=0 AND (t.due_date IS NULL OR t.due_date <= %s) ORDER BY t.due_date IS NULL, t.due_date LIMIT 8", $ws, $today ), ARRAY_A ),
			'deals'     => $wpdb->get_results( $wpdb->prepare( "SELECT id,name,company,stage,amount,close_date FROM $L WHERE workspace_id=%d AND stage NOT IN ('won','lost') ORDER BY amount DESC LIMIT 5", $ws ), ARRAY_A ),
			'recent'    => $wpdb->get_results( $wpdb->prepare( "SELECT id,name,company,stage,updated_at FROM $L WHERE workspace_id=%d ORDER BY updated_at DESC LIMIT 6", $ws ), ARRAY_A ),
			'overdue'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $T WHERE workspace_id=%d AND done=0 AND due_date < %s", $ws, $today ) ),
			'stale'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $L WHERE workspace_id=%d AND stage NOT IN ('won','lost') AND updated_at < %s", $ws, gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 7 * DAY_IN_SECONDS ) ) ),
			'closing'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $L WHERE workspace_id=%d AND stage NOT IN ('won','lost') AND close_date BETWEEN %s AND %s", $ws, $today, gmdate( 'Y-m-t', strtotime( $today ) ) ) ),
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
} );

/* ---------- The /workspace/ app ---------- */
function fpw_render() {
	$u  = wp_get_current_user();
	$ws = fpw_workspace_id( $u );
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
	?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Home | FizurPro CRM</title>
<link rel="icon" href="<?php echo esc_url( home_url( '/favicon.ico' ) ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;background:#eef1f5;color:#16202e;font:14px/1.5 Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif}
a{color:#0f8a52;text-decoration:none}a:hover{text-decoration:underline}button,input,select,textarea{font:inherit}
.gh{position:sticky;top:0;z-index:20;background:#0b1018;color:#fff}
.gh1{display:flex;align-items:center;gap:16px;padding:10px 20px}
.logo{display:flex;align-items:center;gap:9px;color:#fff;font:700 17px Sora,Inter,sans-serif}.logo i{display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#1dbf73;color:#04110a;font-style:normal;font-size:14px}
.gh1 .app{color:#9fb0c3;font-size:13px;border-left:1px solid #26344a;padding-left:14px}
.search{flex:1;max-width:520px;margin:0 auto}.search input{width:100%;background:#151e2c;border:1px solid #26344a;border-radius:8px;padding:8px 12px;color:#fff}
.me{position:relative}.me>button{width:34px;height:34px;border-radius:50%;border:0;background:#1dbf73;color:#04110a;font-weight:700;cursor:pointer}
.menu{display:none;position:absolute;right:0;top:42px;background:#fff;color:#16202e;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.25);min-width:220px;padding:8px}.menu.on{display:block}
.menu a,.menu button{display:block;width:100%;text-align:left;padding:8px 10px;border:0;background:none;color:#16202e;cursor:pointer;border-radius:6px}.menu a:hover,.menu button:hover{background:#eef1f5;text-decoration:none}.menu small{display:block;padding:6px 10px;color:#6b7a8c}
.tabs{display:flex;gap:2px;padding:0 20px;background:#111a27;overflow-x:auto}.tabs a{color:#c9d4e2;padding:11px 16px;border-bottom:3px solid transparent;white-space:nowrap}.tabs a.on{color:#fff;border-color:#1dbf73;text-decoration:none}.tabs a:hover{text-decoration:none;color:#fff}
main{max-width:1280px;margin:0 auto;padding:18px 20px 60px}
.grid{display:grid;grid-template-columns:2fr 1fr;gap:16px}@media(max-width:960px){.grid{grid-template-columns:1fr}}
.card{background:#fff;border:1px solid #dde3ea;border-radius:12px;padding:16px 18px;margin-bottom:16px}
.card h2{display:flex;align-items:center;justify-content:space-between;font:600 15px Inter,sans-serif;margin:0 0 12px}
.hello{font:700 22px Sora,Inter,sans-serif;margin:2px 0 14px}
.kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:14px}.kpi{background:#f6f8fb;border-radius:10px;padding:10px 12px}.kpi b{display:block;font-size:20px}.kpi span{color:#6b7a8c;font-size:12px}
.bar{height:14px;background:#e6ebf1;border-radius:7px;overflow:hidden;display:flex}.bar i{display:block;height:100%}
.legend{display:flex;gap:14px;color:#6b7a8c;font-size:12px;margin-top:8px}.legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.list{list-style:none;margin:0;padding:0}.list li{display:flex;align-items:center;gap:10px;padding:9px 0;border-top:1px solid #eef1f5}.list li:first-child{border-top:0}.list .grow{flex:1;min-width:0}.muted{color:#6b7a8c;font-size:12px}
.pill{display:inline-block;font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;background:#eef1f5;color:#3a4a5e}.pill.won{background:#dff6ea;color:#0f7a48}.pill.lost{background:#fde7e7;color:#b33a3a}.pill.proposal{background:#fff3d6;color:#8a6200}
.btn{display:inline-flex;align-items:center;gap:6px;background:#1dbf73;color:#04110a;border:0;border-radius:8px;padding:8px 14px;font-weight:600;cursor:pointer}.btn:hover{background:#19a463;text-decoration:none}.btn.ghost{background:#fff;border:1px solid #cfd8e3;color:#16202e}.btn.ghost:hover{background:#f6f8fb}.btn.del{background:#fff;border:1px solid #f1c4c4;color:#b33a3a}
.head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.head h1{font:700 20px Sora,Inter,sans-serif;margin:0}
table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:left;padding:10px 12px;border-bottom:1px solid #eef1f5;white-space:nowrap}th{font-size:12px;color:#6b7a8c;font-weight:600;background:#f6f8fb}td.wrap{white-space:normal}
.tbl{border:1px solid #dde3ea;border-radius:12px;overflow:auto;background:#fff}
.path{display:flex;margin:4px 0 16px;overflow-x:auto}.path button{flex:1;min-width:96px;border:0;background:#e6ebf1;color:#3a4a5e;padding:9px 6px;font-weight:600;cursor:pointer;clip-path:polygon(0 0,calc(100% - 12px) 0,100% 50%,calc(100% - 12px) 100%,0 100%,12px 50%);margin-right:-6px}.path button:first-child{clip-path:polygon(0 0,calc(100% - 12px) 0,100% 50%,calc(100% - 12px) 100%,0 100%);border-radius:8px 0 0 8px}.path button.done{background:#bfe9d4;color:#0f5e39}.path button.on{background:#1dbf73;color:#04110a}
.form{display:grid;grid-template-columns:1fr 1fr;gap:10px 14px}.form label{display:block;font-size:12px;color:#6b7a8c;font-weight:600}.form input,.form select,textarea{width:100%;margin-top:4px;border:1px solid #cfd8e3;border-radius:8px;padding:8px 10px;background:#fff}.form .full{grid-column:1/-1}@media(max-width:640px){.form{grid-template-columns:1fr}}
.board{display:grid;grid-template-columns:repeat(4,minmax(220px,1fr));gap:12px;overflow-x:auto}.col{background:#e6ebf1;border-radius:12px;padding:10px}.col h3{font-size:13px;margin:2px 4px 10px;display:flex;justify-content:space-between}.deal{background:#fff;border-radius:10px;padding:10px 12px;margin-bottom:8px;border:1px solid #dde3ea}.deal b{display:block}
.modal{position:fixed;inset:0;background:rgba(11,16,24,.55);display:grid;place-items:center;z-index:50;padding:16px}.modal .card{width:min(640px,100%);margin:0;max-height:90vh;overflow:auto}
.err{background:#fde7e7;color:#8a2222;border-radius:8px;padding:8px 10px;margin-bottom:10px}
.empty{color:#6b7a8c;padding:6px 0}
.chk{width:18px;height:18px;accent-color:#1dbf73;cursor:pointer}
.done-t{text-decoration:line-through;color:#8b97a6}
.tip{background:#f0fbf5;border:1px solid #c5ecd8;border-radius:10px;padding:10px 12px;margin-bottom:8px}
</style></head><body>
<header class="gh"><div class="gh1"><a class="logo" href="#home"><i>FP</i>FizurPro</a><span class="app">CRM</span>
<form class="search" id="sf"><input id="sq" type="search" placeholder="Search leads and deals" aria-label="Search"></form>
<div class="me"><button id="mb" aria-label="Your account"></button><div class="menu" id="mn"><small id="me"></small><button id="ms">Workspace settings</button><a id="mp" href="#">Change password</a><a id="mh" href="#">FizurPro website</a><a id="mo" href="#">Log out</a></div></div></div>
<nav class="tabs" id="tabs"><a href="#home">Home</a><a href="#leads">Leads</a><a href="#deals">Deals</a><a href="#tasks">Tasks</a></nav></header>
<main id="app"><p class="muted">Loading…</p></main>
<div id="md"></div>
<script>window.FPW=<?php echo wp_json_encode( $cfg ); ?>;</script>
<script>
(function(){
var C=window.FPW,S=C.stages,app=document.getElementById('app'),md=document.getElementById('md'),ws=null;
function e(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function api(p,o){o=o||{};o.headers={'X-WP-Nonce':C.nonce,'Content-Type':'application/json'};o.credentials='same-origin';if(o.body&&typeof o.body!=='string')o.body=JSON.stringify(o.body);
 return fetch(C.api+p,o).then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j&&j.message||'Something went wrong. Please try again.');return j})})}
function money(n){try{return new Intl.NumberFormat(undefined,{style:'currency',currency:(ws&&ws.currency)||'USD',maximumFractionDigits:0}).format(+n||0)}catch(x){return '$'+Math.round(+n||0)}}
function day(d){if(!d)return '';var t=new Date(d.replace(' ','T'));return isNaN(t)?d:t.toLocaleDateString(undefined,{day:'numeric',month:'short',year:'numeric'})}
function pill(s){return '<span class="pill '+e(s)+'">'+e(S[s]||s)+'</span>'}
function fail(x){app.innerHTML='<div class="card"><div class="err">'+e(x.message)+'</div></div>'}
function setTab(t){[].forEach.call(document.querySelectorAll('#tabs a'),function(a){a.classList.toggle('on',a.getAttribute('href')==='#'+t)})}
document.getElementById('mb').textContent=(C.name||'?').charAt(0).toUpperCase();document.getElementById('me').textContent=C.email;
document.getElementById('mo').href=C.logout;document.getElementById('mp').href=C.pass;document.getElementById('mh').href=C.home;
document.getElementById('mb').onclick=function(ev){ev.stopPropagation();document.getElementById('mn').classList.toggle('on')};
document.addEventListener('click',function(){document.getElementById('mn').classList.remove('on')});
document.getElementById('ms').onclick=settings;
document.getElementById('sf').onsubmit=function(ev){ev.preventDefault();location.hash='#leads?q='+encodeURIComponent(document.getElementById('sq').value)};

function home(){setTab('home');api('/home').then(function(h){ws=h.workspace;document.title='Home | '+(ws.name||'FizurPro CRM');
 var goal=+ws.goal||0,closed=+h.closed,open=+h.open,max=Math.max(goal,closed+open,1);
 var tips=[];if(h.overdue)tips.push(h.overdue+' task'+(h.overdue>1?'s are':' is')+' overdue.');if(h.closing)tips.push(h.closing+' deal'+(h.closing>1?'s close':' closes')+' this month.');if(h.stale)tips.push(h.stale+' open lead'+(h.stale>1?'s have':' has')+' had no update in 7 days.');
 app.innerHTML='<p class="hello">Welcome, '+e(h.user||C.name)+'</p><div class="grid"><div>'+
 '<section class="card"><h2>Quarterly performance <button class="btn ghost" data-act="goal">'+(goal?'Edit goal':'Set a goal')+'</button></h2><div class="kpis"><div class="kpi"><b>'+money(closed)+'</b><span>Won this quarter</span></div><div class="kpi"><b>'+money(open)+'</b><span>Open pipeline</span></div><div class="kpi"><b>'+(goal?money(goal):'Not set')+'</b><span>Quarter goal</span></div></div>'+
 '<div class="bar"><i style="width:'+(closed/max*100)+'%;background:#1dbf73"></i><i style="width:'+(open/max*100)+'%;background:#9fd8bd"></i></div><div class="legend"><span><i style="background:#1dbf73"></i>Won</span><span><i style="background:#9fd8bd"></i>Open</span>'+(goal?'<span>Goal '+Math.round(closed/goal*100)+'% reached</span>':'')+'</div></section>'+
 '<section class="card"><h2>Key deals <a href="#deals">View all</a></h2>'+(h.deals.length?'<ul class="list">'+h.deals.map(function(d){return '<li><div class="grow"><a href="#lead/'+d.id+'">'+e(d.name)+'</a><div class="muted">'+e(d.company)+(d.close_date?' · closes '+day(d.close_date):'')+'</div></div>'+pill(d.stage)+'<b>'+money(d.amount)+'</b></li>'}).join('')+'</ul>':'<p class="empty">No open deals yet.</p>')+'</section>'+
 '<section class="card"><h2>Recent records</h2>'+(h.recent.length?'<ul class="list">'+h.recent.map(function(d){return '<li><div class="grow"><a href="#lead/'+d.id+'">'+e(d.name)+'</a><div class="muted">'+e(d.company)+'</div></div>'+pill(d.stage)+'<span class="muted">'+day(d.updated_at)+'</span></li>'}).join('')+'</ul>':'<p class="empty">Nothing yet.</p>')+'</section>'+
 '</div><div><section class="card"><h2>Assistant</h2>'+(tips.length?tips.map(function(t){return '<div class="tip">'+e(t)+'</div>'}).join(''):'<p class="empty">You\'re all caught up.</p>')+'<button class="btn" data-act="newlead">New lead</button></section>'+
 '<section class="card"><h2>Today\'s tasks <a href="#tasks">View all</a></h2>'+(h.tasks.length?'<ul class="list">'+h.tasks.map(taskLi).join('')+'</ul>':'<p class="empty">Nothing due today.</p>')+'</section></div></div>';
 bind(home)}).catch(fail)}

function taskLi(t){var late=t.due_date&&!+t.done&&t.due_date<new Date().toISOString().slice(0,10);
 return '<li><input class="chk" type="checkbox" data-task="'+t.id+'" '+(+t.done?'checked':'')+' aria-label="Mark done"><div class="grow"><span class="'+(+t.done?'done-t':'')+'">'+e(t.title)+'</span><div class="muted">'+(t.lead_name?'<a href="#lead/'+t.lead_id+'">'+e(t.lead_name)+'</a> · ':'')+(t.due_date?'<span style="'+(late?'color:#b33a3a':'')+'">Due '+day(t.due_date)+'</span>':'No date')+'</div></div><button class="btn ghost" data-deltask="'+t.id+'" aria-label="Delete task">✕</button></li>'}

function leads(q){setTab('leads');api('/leads'+(q?'?q='+encodeURIComponent(q):'')).then(function(rows){
 app.innerHTML='<div class="head"><h1>'+(q?'Search: '+e(q):'Leads')+'</h1><button class="btn" data-act="newlead">New lead</button></div>'+
 (rows.length?'<div class="tbl"><table><thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Stage</th><th>Amount</th><th>Updated</th></tr></thead><tbody>'+rows.map(function(r){return '<tr><td><a href="#lead/'+r.id+'">'+e(r.name)+'</a></td><td>'+e(r.company)+'</td><td>'+e(r.email)+'</td><td>'+e(r.phone)+'</td><td>'+pill(r.stage)+'</td><td>'+money(r.amount)+'</td><td class="muted">'+day(r.updated_at)+'</td></tr>'}).join('')+'</tbody></table></div>':'<div class="card"><p class="empty">'+(q?'No matches.':'No leads yet. Add your first one.')+'</p></div>');
 bind(function(){leads(q)})}).catch(fail)}

function deals(){setTab('deals');api('/leads').then(function(rows){var cols=['new','contacted','qualified','proposal','won','lost'];
 app.innerHTML='<div class="head"><h1>Deals</h1><button class="btn" data-act="newlead">New deal</button></div><div class="board" style="grid-template-columns:repeat(6,minmax(210px,1fr))">'+cols.map(function(c){var rs=rows.filter(function(r){return r.stage===c}),tot=rs.reduce(function(a,r){return a+(+r.amount||0)},0);
 return '<div class="col"><h3><span>'+e(S[c])+' ('+rs.length+')</span><span>'+money(tot)+'</span></h3>'+rs.map(function(r){return '<div class="deal"><a href="#lead/'+r.id+'"><b>'+e(r.name)+'</b></a><span class="muted">'+e(r.company)+'</span><div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px"><b>'+money(r.amount)+'</b><select data-stage="'+r.id+'" aria-label="Stage">'+cols.map(function(s){return '<option value="'+s+'"'+(s===c?' selected':'')+'>'+e(S[s])+'</option>'}).join('')+'</select></div></div>'}).join('')+'</div>'}).join('')+'</div>';
 bind(deals)}).catch(fail)}

function tasks(){setTab('tasks');api('/tasks').then(function(rows){
 app.innerHTML='<div class="head"><h1>Tasks</h1></div><div class="card"><form id="tf" class="form" style="grid-template-columns:2fr 1fr auto;align-items:end"><label>New task<input name="title" required maxlength="190" placeholder="e.g. Send the proposal"></label><label>Due date<input name="due_date" type="date"></label><button class="btn">Add task</button></form></div>'+
 '<div class="card">'+(rows.length?'<ul class="list">'+rows.map(taskLi).join('')+'</ul>':'<p class="empty">No tasks yet.</p>')+'</div>';
 document.getElementById('tf').onsubmit=function(ev){ev.preventDefault();var f=ev.target;api('/tasks',{method:'POST',body:{title:f.title.value,due_date:f.due_date.value}}).then(tasks).catch(alertErr)};
 bind(tasks)}).catch(fail)}

function lead(id){setTab('leads');api('/leads/'+id).then(function(l){var keys=Object.keys(S),idx=keys.indexOf(l.stage);
 app.innerHTML='<div class="head"><div><span class="muted">Lead</span><h1>'+e(l.name)+'</h1><span class="muted">'+e(l.company)+'</span></div><div><button class="btn ghost" data-act="edit">Edit</button> <button class="btn del" data-act="dellead">Delete</button></div></div>'+
 '<div class="path">'+keys.map(function(k,i){return '<button data-path="'+k+'" class="'+(k===l.stage?'on':(i<idx&&l.stage!=='lost'?'done':''))+'">'+e(S[k])+'</button>'}).join('')+'</div>'+
 '<div class="grid"><div><section class="card"><h2>Details</h2><div class="form"><div><label>Email</label>'+(l.email?'<a href="mailto:'+e(l.email)+'">'+e(l.email)+'</a>':'<span class="muted">Not set</span>')+'</div><div><label>Phone</label>'+(e(l.phone)||'<span class="muted">Not set</span>')+'</div><div><label>Amount</label>'+money(l.amount)+'</div><div><label>Close date</label>'+(l.close_date?day(l.close_date):'<span class="muted">Not set</span>')+'</div><div><label>Source</label>'+(e(l.source)||'<span class="muted">Not set</span>')+'</div><div><label>Created</label>'+day(l.created_at)+'</div></div></section>'+
 '<section class="card"><h2>Notes</h2><form id="nf"><textarea name="body" rows="3" placeholder="Log a call, meeting or anything to remember"></textarea><p><button class="btn">Add note</button></p></form>'+(l.notes.length?'<ul class="list">'+l.notes.map(function(n){return '<li><div class="grow"><div style="white-space:pre-wrap">'+e(n.body)+'</div><div class="muted">'+day(n.created_at)+'</div></div></li>'}).join('')+'</ul>':'')+'</section></div>'+
 '<div><section class="card"><h2>Tasks</h2><form id="tf" class="form" style="grid-template-columns:1fr"><label>New task<input name="title" required maxlength="190"></label><label>Due date<input name="due_date" type="date"></label><button class="btn">Add task</button></form>'+(l.tasks.length?'<ul class="list" style="margin-top:10px">'+l.tasks.map(function(t){t.lead_name='';return taskLi(t)}).join('')+'</ul>':'')+'</section></div></div>';
 var again=function(){lead(id)};
 [].forEach.call(app.querySelectorAll('[data-path]'),function(b){b.onclick=function(){api('/leads/'+id,{method:'POST',body:{stage:b.getAttribute('data-path')}}).then(again).catch(alertErr)}});
 document.getElementById('nf').onsubmit=function(ev){ev.preventDefault();api('/notes',{method:'POST',body:{lead_id:id,body:ev.target.body.value}}).then(again).catch(alertErr)};
 document.getElementById('tf').onsubmit=function(ev){ev.preventDefault();var f=ev.target;api('/tasks',{method:'POST',body:{lead_id:id,title:f.title.value,due_date:f.due_date.value}}).then(again).catch(alertErr)};
 app.querySelector('[data-act=edit]').onclick=function(){leadForm(l,again)};
 app.querySelector('[data-act=dellead]').onclick=function(){if(confirm('Delete this lead with its notes and tasks? This cannot be undone.'))api('/leads/'+id,{method:'DELETE'}).then(function(){location.hash='#leads'}).catch(alertErr)};
 bind(again)}).catch(fail)}

function alertErr(x){alert(x.message)}
function bind(reload){
 [].forEach.call(app.querySelectorAll('[data-task]'),function(c){c.onchange=function(){api('/tasks/'+c.getAttribute('data-task'),{method:'POST',body:{done:c.checked}}).then(reload).catch(alertErr)}});
 [].forEach.call(app.querySelectorAll('[data-deltask]'),function(b){b.onclick=function(){api('/tasks/'+b.getAttribute('data-deltask'),{method:'DELETE'}).then(reload).catch(alertErr)}});
 [].forEach.call(app.querySelectorAll('[data-stage]'),function(s){s.onchange=function(){api('/leads/'+s.getAttribute('data-stage'),{method:'POST',body:{stage:s.value}}).then(reload).catch(alertErr)}});
 var n=app.querySelector('[data-act=newlead]');if(n)n.onclick=function(){leadForm(null,function(id){location.hash='#lead/'+id})};
 var g=app.querySelector('[data-act=goal]');if(g)g.onclick=settings;}

function modal(html,onsubmit){md.innerHTML='<div class="modal"><div class="card"><form id="mf">'+html+'<div class="err" id="merr" hidden></div><p style="text-align:right;margin:14px 0 0"><button type="button" class="btn ghost" id="mc">Cancel</button> <button class="btn">Save</button></p></form></div></div>';
 document.getElementById('mc').onclick=function(){md.innerHTML=''};
 document.getElementById('mf').onsubmit=function(ev){ev.preventDefault();onsubmit(ev.target).then(function(r){md.innerHTML='';return r}).catch(function(x){var m=document.getElementById('merr');m.hidden=false;m.textContent=x.message})};}

function leadForm(l,done){l=l||{stage:'new'};
 modal('<h2>'+(l.id?'Edit lead':'New lead')+'</h2><div class="form"><label>Name *<input name="name" required maxlength="190" value="'+e(l.name)+'"></label><label>Company<input name="company" maxlength="190" value="'+e(l.company)+'"></label><label>Email<input name="email" type="email" value="'+e(l.email)+'"></label><label>Phone<input name="phone" maxlength="60" value="'+e(l.phone)+'"></label><label>Stage<select name="stage">'+Object.keys(S).map(function(k){return '<option value="'+k+'"'+(k===l.stage?' selected':'')+'>'+e(S[k])+'</option>'}).join('')+'</select></label><label>Amount<input name="amount" type="number" min="0" step="0.01" value="'+e(l.amount||'')+'"></label><label>Close date<input name="close_date" type="date" value="'+e(l.close_date||'')+'"></label><label>Source<input name="source" maxlength="80" placeholder="e.g. Website, Referral" value="'+e(l.source)+'"></label></div>',
 function(f){var b={};['name','company','email','phone','stage','amount','close_date','source'].forEach(function(k){b[k]=f[k].value});
  return l.id?api('/leads/'+l.id,{method:'POST',body:b}).then(function(){done(l.id)}):api('/leads',{method:'POST',body:b}).then(function(r){done(r.id)})})}

function settings(){var w=ws||{};var cur=['USD','EUR','GBP','BDT','INR','AED','CAD','AUD'];if(w.currency&&cur.indexOf(w.currency)<0)cur.push(w.currency);
 modal('<h2>Workspace settings</h2><div class="form"><label class="full">Workspace name<input name="name" maxlength="190" value="'+e(w.name)+'"></label><label>Currency<select name="currency">'+cur.map(function(c){return '<option'+(c===w.currency?' selected':'')+'>'+c+'</option>'}).join('')+'</select></label><label>Quarter sales goal<input name="goal" type="number" min="0" step="1" value="'+e(+w.goal||'')+'"></label></div>',
 function(f){return api('/workspace',{method:'POST',body:{name:f.name.value,currency:f.currency.value,goal:f.goal.value||0}}).then(route)})}

function route(){var h=location.hash.replace(/^#/,'')||'home',m;
 if((m=h.match(/^lead\/(\d+)/)))return lead(+m[1]);
 if(h.indexOf('leads')===0){var q=(h.split('?q=')[1]||'');return leads(decodeURIComponent(q))}
 if(h==='deals')return deals();if(h==='tasks')return tasks();return home()}
window.addEventListener('hashchange',route);
api('/home').then(function(h){ws=h.workspace;route()}).catch(function(x){app.innerHTML='<div class="card"><h2>No workspace on this account</h2><p class="muted">This log-in doesn\'t have a CRM workspace. <a href="'+e(C.home)+'get-started/">Get started free</a> to create one.</p></div>'});
})();
</script></body></html><?php
}
