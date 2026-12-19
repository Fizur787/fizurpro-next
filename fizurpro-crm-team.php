<?php
/**
 * FizurPro team CRM in the /workspace/ app.
 * /crm/ shows the same screens as /workspace/, filled from the team CRM tables
 * (fizurpro_leads, appointments, activities). Old screens stay at /crm/?view=dashboard.
 * Extra team data (task list, deal amount and close date) lives in the fpw_ tables under workspace 0,
 * which no customer workspace can reach.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FCT_NS = 'fizurpro-crm-team/v1';

function fct_ok() { return class_exists( 'FPC_Core' ) && current_user_can( FPC_Core::CAP_ACCESS ); }
function fct_L() { return FPC_DB::table( 'leads' ); }
function fct_mine_sql() {
	return current_user_can( FPC_Core::CAP_ALL ) ? '1=1' : 'assigned_user=' . (int) get_current_user_id();
}
function fct_lead( $id ) {
	$l = FPC_Core::get_lead( (int) $id );
	return ( $l && FPC_Core::can_access_lead( $l ) ) ? $l : null;
}
function fct_deals( $ids = null ) {
	global $wpdb;
	$sql = $wpdb->prepare( 'SELECT lead_id, data FROM ' . fpw_t( 'records' ) . ' WHERE workspace_id=0 AND type=%s', 'deal' );
	$out = array();
	foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $r ) { $out[ (int) $r['lead_id'] ] = (array) json_decode( $r['data'], true ); }
	return $out;
}
function fct_set_deal( $lid, $d ) {
	global $wpdb;
	$T   = fpw_t( 'records' );
	$now = current_time( 'mysql' );
	$id  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $T WHERE workspace_id=0 AND type='deal' AND lead_id=%d", $lid ) );
	$old = $id ? (array) json_decode( (string) $wpdb->get_var( $wpdb->prepare( "SELECT data FROM $T WHERE id=%d", $id ) ), true ) : array();
	$new = wp_json_encode( array_merge( $old, $d ) );
	if ( $id ) { $wpdb->update( $T, array( 'data' => $new, 'updated_at' => $now ), array( 'id' => $id ) ); }
	else { $wpdb->insert( $T, array( 'workspace_id' => 0, 'type' => 'deal', 'lead_id' => $lid, 'data' => $new, 'created_at' => $now, 'updated_at' => $now ) ); }
}
/* A team lead in the shape the workspace app reads. */
function fct_map( $l, $deals ) {
	$l  = (array) $l;
	$d  = $deals[ (int) $l['id'] ] ?? array();
	return array(
		'id' => (int) $l['id'], 'name' => $l['name'], 'company' => $l['business'], 'email' => $l['email'], 'phone' => $l['phone'],
		'stage' => $l['status'], 'source' => $l['source'], 'service' => $l['service'] ?? '',
		'message' => $l['message'] ?? '', 'follow_up_at' => $l['follow_up_at'] ?? null,
		'owner' => (int) ( $l['assigned_user'] ?? 0 ), 'owner_name' => fct_uname( (int) ( $l['assigned_user'] ?? 0 ) ),
		'handed_at' => fct_handover()[ (int) $l['id'] ] ?? null,
		'amount' => (float) ( $d['amount'] ?? 0 ), 'close_date' => $d['close_date'] ?? null,
		'created_at' => $l['created_at'], 'updated_at' => $l['updated_at'],
	);
}
function fct_uname( $id ) {
	static $c = array();
	if ( ! $id ) { return ''; }
	if ( ! isset( $c[ $id ] ) ) { $u = get_userdata( $id ); $c[ $id ] = $u ? $u->display_name : ''; }
	return $c[ $id ];
}
/* lead_id => first "handed over" date, as the old portal marks it. */
function fct_handover( $reset = false ) {
	static $m = null;
	global $wpdb;
	if ( null === $m || $reset ) {
		$m = array();
		foreach ( (array) $wpdb->get_results( 'SELECT lead_id, MIN(created_at) d FROM ' . FPC_DB::table( 'activities' ) . " WHERE activity_type='handover' GROUP BY lead_id" ) as $r ) { $m[ (int) $r->lead_id ] = $r->d; }
	}
	return $m;
}
function fct_users() {
	if ( ! current_user_can( FPC_Core::CAP_MANAGE ) ) { return array(); }
	return array_map( function ( $u ) { return array( 'id' => (int) $u->ID, 'name' => $u->display_name ); }, get_users( array( 'capability' => FPC_Core::CAP_ACCESS, 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'display_name' ) ) );
}
function fct_settings() {
	return wp_parse_args( (array) get_option( 'fct_ws', array() ), array( 'id' => 0, 'name' => 'FizurPro CRM', 'currency' => 'USD', 'goal' => 0 ) );
}
/* Open tasks plus scheduled appointments (id "a12"), in the task shape. */
function fct_tasks( $lead_id = 0, $open_only = false ) {
	global $wpdb;
	$T  = fpw_t( 'tasks' );
	$L  = fct_L();
	$A  = FPC_DB::table( 'appointments' );
	$mw = fct_mine_sql();
	$w  = $lead_id ? $wpdb->prepare( ' AND t.lead_id=%d', $lead_id ) : '';
	$tasks = $wpdb->get_results( "SELECT t.*, l.name lead_name FROM $T t LEFT JOIN $L l ON l.id=t.lead_id WHERE t.workspace_id=0 $w" . ( $open_only ? ' AND t.done=0' : '' ) . ' ORDER BY t.done, t.due_date IS NULL, t.due_date LIMIT 500', ARRAY_A );
	$w2 = $lead_id ? $wpdb->prepare( ' AND a.lead_id=%d', $lead_id ) : '';
	$ap = $wpdb->get_results( "SELECT CONCAT('a',a.id) id, a.lead_id, CONCAT(a.title, IF(a.appointment_type='', '', CONCAT(' (', a.appointment_type, ')'))) title, DATE(a.appointment_at) due_date, IF(a.status='scheduled',0,1) done, a.created_at, l.name lead_name FROM $A a LEFT JOIN $L l ON l.id=a.lead_id WHERE ($mw OR l.id IS NULL) $w2" . ( $open_only ? " AND a.status='scheduled'" : '' ) . ' ORDER BY a.appointment_at DESC LIMIT 200', ARRAY_A );
	$all = array_merge( $tasks, $ap );
	usort( $all, function ( $a, $b ) { return array( (int) $a['done'], $a['due_date'] ?: '9999' ) <=> array( (int) $b['done'], $b['due_date'] ?: '9999' ); } );
	return $all;
}

add_action( 'rest_api_init', function () {
	if ( ! class_exists( 'FPC_Core' ) || ! function_exists( 'fpw_t' ) ) { return; }
	$r = function ( $route, $methods, $cb ) {
		register_rest_route( FCT_NS, $route, array( 'methods' => $methods, 'callback' => $cb, 'permission_callback' => 'fct_ok' ) );
	};

	$r( '/home', 'GET', function () {
		global $wpdb;
		$L     = fct_L();
		$mw    = fct_mine_sql();
		$today = current_time( 'Y-m-d' );
		$m     = (int) current_time( 'n' );
		$y     = (int) current_time( 'Y' );
		$qs    = sprintf( '%04d-%02d-01', $y, 3 * intdiv( $m - 1, 3 ) + 1 );
		$qe    = gmdate( 'Y-m-t', strtotime( $qs . ' +2 months' ) );
		$old   = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 7 * DAY_IN_SECONDS );
		$deals = fct_deals();
		$rows  = array_map( function ( $l ) use ( $deals ) { return fct_map( $l, $deals ); }, $wpdb->get_results( "SELECT * FROM $L WHERE $mw ORDER BY updated_at DESC LIMIT 2000" ) );
		$closed = 0; $hot = 0; $won = array(); $open = array(); $alerts = array();
		foreach ( $rows as $x ) {
			$in_q = $x['close_date'] && $x['close_date'] >= $qs && $x['close_date'] <= $qe;
			if ( 'won' === $x['stage'] && $in_q ) { $closed += $x['amount']; $won[] = array( 'amount' => $x['amount'], 'close_date' => $x['close_date'] ); }
			if ( 'proposal' === $x['stage'] ) { $hot += $x['amount']; }
			if ( in_array( $x['stage'], array( 'qualified', 'proposal' ), true ) ) {
				$open[] = $x;
				if ( $x['close_date'] && $x['close_date'] >= $today && $x['close_date'] <= gmdate( 'Y-m-t', strtotime( $today ) ) ) { $alerts[] = array( 'k' => 'closing', 'id' => $x['id'], 'name' => $x['name'], 'lead_id' => $x['id'], 'd' => $x['close_date'] ); }
			}
			if ( ! in_array( $x['stage'], array( 'won', 'lost' ), true ) && $x['updated_at'] < $old && count( array_filter( $alerts, function ( $a ) { return 'stale' === $a['k']; } ) ) < 5 ) { $alerts[] = array( 'k' => 'stale', 'id' => $x['id'], 'name' => $x['name'], 'lead_id' => $x['id'], 'd' => $x['updated_at'] ); }
		}
		usort( $open, function ( $a, $b ) { return $b['amount'] <=> $a['amount']; } );
		usort( $won, function ( $a, $b ) { return strcmp( $a['close_date'], $b['close_date'] ); } );
		$tasks = array_values( array_filter( fct_tasks( 0, true ), function ( $t ) use ( $today ) { return ! $t['due_date'] || $t['due_date'] <= $today; } ) );
		foreach ( $tasks as $t ) { if ( $t['due_date'] && $t['due_date'] < $today ) { array_unshift( $alerts, array( 'k' => 'task', 'id' => $t['id'], 'name' => $t['title'], 'lead_id' => $t['lead_id'], 'd' => $t['due_date'] ) ); } }
		return array(
			'workspace' => fct_settings(), 'user' => wp_get_current_user()->first_name, 'today' => $today, 'qs' => $qs, 'qe' => $qe,
			'closed' => $closed, 'hot' => $hot, 'wonlist' => $won, 'tasks' => array_slice( $tasks, 0, 20 ),
			'deals' => array_slice( $open, 0, 5 ), 'recent' => array_slice( $rows, 0, 6 ), 'alerts' => array_slice( $alerts, 0, 15 ),
			'meetings' => $wpdb->get_results( $wpdb->prepare( 'SELECT a.id, a.lead_id, a.title, a.appointment_at, l.name FROM ' . FPC_DB::table( 'appointments' ) . " a JOIN $L l ON l.id=a.lead_id WHERE " . str_replace( 'assigned_user', 'l.assigned_user', $mw ) . " AND a.status='scheduled' AND a.appointment_at >= %s ORDER BY a.appointment_at LIMIT 5", current_time( 'mysql' ) ), ARRAY_A ),
		);
	} );
	$r( '/workspace', 'POST', function ( WP_REST_Request $q ) {
		if ( ! current_user_can( FPC_Core::CAP_MANAGE ) ) { return new WP_Error( 'fct', 'Only a CRM manager can change this.', array( 'status' => 403 ) ); }
		$s = fct_settings();
		if ( null !== $q['name'] ) { $s['name'] = mb_substr( sanitize_text_field( $q['name'] ), 0, 190 ) ?: 'FizurPro CRM'; }
		if ( null !== $q['currency'] && preg_match( '/^[A-Z]{3}$/', (string) $q['currency'] ) ) { $s['currency'] = $q['currency']; }
		if ( null !== $q['goal'] ) { $s['goal'] = max( 0, round( (float) $q['goal'], 2 ) ); }
		update_option( 'fct_ws', $s, false );
		return array( 'ok' => true );
	} );

	$r( '/leads', 'GET', function ( WP_REST_Request $q ) {
		global $wpdb;
		$L  = fct_L();
		$mw = fct_mine_sql();
		$s  = trim( (string) $q['q'] );
		$w  = '';
		if ( '' !== $s ) {
			$like = '%' . $wpdb->esc_like( $s ) . '%';
			$w    = $wpdb->prepare( ' AND (name LIKE %s OR business LIKE %s OR email LIKE %s OR phone LIKE %s)', $like, $like, $like, $like );
		}
		$deals = fct_deals();
		return array_map( function ( $l ) use ( $deals ) { return fct_map( $l, $deals ); }, $wpdb->get_results( "SELECT * FROM $L WHERE $mw $w ORDER BY updated_at DESC LIMIT 1000" ) );
	} );
	$r( '/leads', 'POST', function ( WP_REST_Request $q ) {
		$p = $q->get_params();
		if ( '' === trim( (string) ( $p['name'] ?? '' ) ) ) { return new WP_Error( 'fct', 'Please enter a name.', array( 'status' => 400 ) ); }
		$id = FPC_Core::insert_lead( array(
			'name' => $p['name'], 'email' => $p['email'] ?? '', 'phone' => $p['phone'] ?? '', 'business' => $p['company'] ?? '',
			'source' => ( $p['source'] ?? '' ) ?: 'Manual', 'status' => $p['stage'] ?? 'new', 'assigned_user' => ( isset( $p['owner'] ) && current_user_can( FPC_Core::CAP_MANAGE ) ) ? (int) $p['owner'] : get_current_user_id(), '_user' => get_current_user_id(),
			'service' => sanitize_text_field( (string) ( $p['service'] ?? '' ) ), 'message' => sanitize_textarea_field( (string) ( $p['message'] ?? '' ) ),
		) );
		if ( ! $id ) { return new WP_Error( 'fct', 'The lead could not be saved.', array( 'status' => 400 ) ); }
		$d = fpw_clean_lead( $p, true );
		$deal = array_intersect_key( $d, array( 'amount' => 1, 'close_date' => 1 ) );
		if ( 'won' === ( $p['stage'] ?? '' ) && empty( $deal['close_date'] ) ) { $deal['close_date'] = current_time( 'Y-m-d' ); }
		if ( $deal ) { fct_set_deal( $id, $deal ); }
		fpw_run_rules( 0, 'lead_created', (int) $id, (string) $p['name'] );
		if ( 'won' === ( $p['stage'] ?? '' ) ) { fpw_run_rules( 0, 'opp_won', (int) $id, (string) $p['name'] ); }
		return array( 'id' => $id );
	} );
	$r( '/leads/(?P<id>\d+)', 'GET', function ( WP_REST_Request $q ) {
		global $wpdb;
		$l = fct_lead( $q['id'] );
		if ( ! $l ) { return new WP_Error( 'fct', 'Not found.', array( 'status' => 404 ) ); }
		$x = fct_map( $l, fct_deals() );
		$types = array( 'note' => '', 'call' => 'Call: ', 'email' => 'Email: ', 'status' => '', 'created' => '', 'assigned' => 'Owner: ', 'appointment' => 'Appointment: ', 'handover' => '', 'update' => '' );
		$x['notes'] = array_map( function ( $a ) use ( $types ) {
			$p = $types[ $a['activity_type'] ] ?? ( ucfirst( str_replace( '_', ' ', $a['activity_type'] ) ) . ': ' );
			return array( 'id' => (int) $a['id'], 'body' => $p . $a['description'], 'created_at' => $a['created_at'] );
		}, $wpdb->get_results( $wpdb->prepare( 'SELECT id, activity_type, description, created_at FROM ' . FPC_DB::table( 'activities' ) . ' WHERE lead_id=%d ORDER BY id DESC LIMIT 200', $x['id'] ), ARRAY_A ) );
		if ( '' !== trim( (string) $l->message ) ) { $x['notes'][] = array( 'id' => 0, 'body' => 'Message: ' . $l->message, 'created_at' => $l->created_at ); }
		$x['tasks'] = fct_tasks( $x['id'] );
		return $x;
	} );
	$r( '/leads/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$l = fct_lead( $q['id'] );
		if ( ! $l ) { return new WP_Error( 'fct', 'Not found.', array( 'status' => 404 ) ); }
		$d = fpw_clean_lead( $q->get_params(), true );
		if ( is_wp_error( $d ) ) { return $d; }
		$up = array();
		foreach ( array( 'name' => 'name', 'company' => 'business', 'email' => 'email', 'phone' => 'phone', 'source' => 'source', 'stage' => 'status' ) as $k => $col ) {
			if ( isset( $d[ $k ] ) && $d[ $k ] !== $l->$col ) { $up[ $col ] = $d[ $k ]; }
		}
		if ( $up ) {
			$up['updated_at'] = current_time( 'mysql' );
			$wpdb->update( fct_L(), $up, array( 'id' => (int) $l->id ) );
			if ( isset( $up['status'] ) ) { FPC_Core::log( $l->id, 'status', sprintf( 'Status changed from %s to %s.', FPC_Core::status_label( $l->status ), FPC_Core::status_label( $up['status'] ) ) ); }
		}
		$p  = $q->get_params();
		$up = array();
		if ( isset( $p['service'] ) ) { $up['service'] = mb_substr( sanitize_text_field( (string) $p['service'] ), 0, 190 ); }
		if ( isset( $p['message'] ) ) { $up['message'] = sanitize_textarea_field( (string) $p['message'] ); }
		if ( array_key_exists( 'follow_up_at', $p ) ) {
			$f = str_replace( 'T', ' ', (string) $p['follow_up_at'] );
			$up['follow_up_at'] = preg_match( '/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2})?/', $f, $mm ) ? $mm[0] . ( strlen( $mm[0] ) > 10 ? ':00' : ' 09:00:00' ) : null;
		}
		if ( isset( $p['owner'] ) && current_user_can( FPC_Core::CAP_MANAGE ) && (int) $p['owner'] !== (int) $l->assigned_user ) {
			$up['assigned_user'] = (int) $p['owner'];
			FPC_Core::log( $l->id, 'assigned', $up['assigned_user'] ? 'Assigned to ' . fct_uname( $up['assigned_user'] ) . '.' : 'Unassigned.' );
		}
		foreach ( $up as $k => $v ) { if ( (string) $v === (string) $l->$k ) { unset( $up[ $k ] ); } }
		if ( $up ) { $up['updated_at'] = current_time( 'mysql' ); $wpdb->update( fct_L(), $up, array( 'id' => (int) $l->id ) ); }
		if ( isset( $p['handover'] ) ) {
			$done = isset( fct_handover()[ (int) $l->id ] );
			$st   = $d['stage'] ?? $l->status;
			if ( $p['handover'] && ! $done && 'won' === $st ) { FPC_Core::log( $l->id, 'handover', 'Project successfully handed over to the client.' ); FPC_Core::touch_lead( $l->id ); }
			elseif ( ! $p['handover'] && $done ) {
				if ( ! current_user_can( FPC_Core::CAP_MANAGE ) ) { return new WP_Error( 'fct', 'Only a CRM manager can undo a handover.', array( 'status' => 403 ) ); }
				$wpdb->delete( FPC_DB::table( 'activities' ), array( 'lead_id' => (int) $l->id, 'activity_type' => 'handover' ) );
				FPC_Core::log( $l->id, 'update', 'Handover mark removed.' );
			}
		}
		$deal = array_intersect_key( $d, array( 'amount' => 1, 'close_date' => 1 ) );
		if ( isset( $d['stage'] ) && 'won' === $d['stage'] && 'won' !== $l->status && empty( $deal['close_date'] ) ) { $deal['close_date'] = current_time( 'Y-m-d' ); }
		if ( $deal ) { fct_set_deal( (int) $l->id, $deal ); FPC_Core::touch_lead( $l->id ); }
		if ( isset( $d['stage'] ) && 'won' === $d['stage'] && 'won' !== $l->status ) { fpw_run_rules( 0, 'opp_won', (int) $l->id, (string) $l->name ); }
		return array( 'ok' => true );
	} );
	$r( '/leads/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		if ( ! current_user_can( FPC_Core::CAP_MANAGE ) ) { return new WP_Error( 'fct', 'Only a CRM manager can delete leads.', array( 'status' => 403 ) ); }
		$l = fct_lead( $q['id'] );
		if ( ! $l ) { return new WP_Error( 'fct', 'Not found.', array( 'status' => 404 ) ); }
		$id = (int) $l->id;
		$wpdb->delete( FPC_DB::table( 'activities' ), array( 'lead_id' => $id ) );
		$wpdb->delete( FPC_DB::table( 'appointments' ), array( 'lead_id' => $id ) );
		$wpdb->delete( fpw_t( 'tasks' ), array( 'workspace_id' => 0, 'lead_id' => $id ) );
		$wpdb->delete( fpw_t( 'records' ), array( 'workspace_id' => 0, 'type' => 'deal', 'lead_id' => $id ) );
		$wpdb->update( fpw_t( 'records' ), array( 'lead_id' => 0 ), array( 'workspace_id' => 0, 'lead_id' => $id ) );
		$wpdb->update( fpw_t( 'cases' ), array( 'lead_id' => 0 ), array( 'workspace_id' => 0, 'lead_id' => $id ) );
		$wpdb->delete( fct_L(), array( 'id' => $id ) );
		return array( 'ok' => true );
	} );
	$r( '/notes', 'POST', function ( WP_REST_Request $q ) {
		$l    = fct_lead( $q['lead_id'] );
		$body = trim( sanitize_textarea_field( (string) $q['body'] ) );
		if ( ! $l || '' === $body ) { return new WP_Error( 'fct', 'Please write a note.', array( 'status' => 400 ) ); }
		$type = 0 === strpos( $body, 'Call: ' ) ? 'call' : 'note';
		FPC_Core::log( $l->id, $type, 'call' === $type ? substr( $body, 6 ) : $body );
		FPC_Core::touch_lead( $l->id );
		return array( 'ok' => true );
	} );
	$r( '/tasks', 'GET', function () { return fct_tasks(); } );
	$r( '/tasks', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$title = mb_substr( sanitize_text_field( (string) $q['title'] ), 0, 190 );
		$lid   = (int) $q['lead_id'];
		$due   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $q['due_date'] ) ? $q['due_date'] : null;
		if ( '' === $title ) { return new WP_Error( 'fct', 'Please name the task.', array( 'status' => 400 ) ); }
		if ( $lid && ! fct_lead( $lid ) ) { $lid = 0; }
		$wpdb->insert( fpw_t( 'tasks' ), array( 'workspace_id' => 0, 'lead_id' => $lid, 'title' => $title, 'due_date' => $due, 'done' => 0, 'created_at' => current_time( 'mysql' ) ) );
		return array( 'id' => (int) $wpdb->insert_id );
	} );
	$r( '/tasks/(?P<id>a?\d+)', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$id = (string) $q['id'];
		if ( 'a' === $id[0] ) {
			$A = FPC_DB::table( 'appointments' );
			$a = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $A WHERE id=%d", (int) substr( $id, 1 ) ) );
			if ( ! $a || ( $a->lead_id && ! fct_lead( $a->lead_id ) ) ) { return new WP_Error( 'fct', 'Not found.', array( 'status' => 404 ) ); }
			$st = $q['done'] ? 'completed' : 'scheduled';
			if ( $st !== $a->status ) {
				$wpdb->update( $A, array( 'status' => $st ), array( 'id' => (int) $a->id ) );
				if ( $a->lead_id ) { FPC_Core::log( $a->lead_id, 'appointment', sprintf( '"%s" marked %s.', $a->title, $st ) ); }
			}
			return array( 'ok' => true );
		}
		$wpdb->update( fpw_t( 'tasks' ), array( 'done' => $q['done'] ? 1 : 0 ), array( 'id' => (int) $id, 'workspace_id' => 0 ) );
		return array( 'ok' => true );
	} );
	$r( '/tasks/(?P<id>a?\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		if ( 'a' === ( (string) $q['id'] )[0] ) { return new WP_Error( 'fct', 'Appointments are changed in Calendly or on the old Appointments page.', array( 'status' => 400 ) ); }
		$wpdb->delete( fpw_t( 'tasks' ), array( 'id' => (int) $q['id'], 'workspace_id' => 0 ) );
		return array( 'ok' => true );
	} );
	/* Cases, campaigns, products, orders and flows: kept in the fpw_ tables under workspace 0. */
	$case_in = function ( WP_REST_Request $q ) {
		$d = array();
		foreach ( array( 'subject' => 190, 'status' => 20, 'priority' => 10, 'origin' => 20 ) as $k => $n ) {
			if ( null !== $q[ $k ] ) { $d[ $k ] = mb_substr( sanitize_text_field( (string) $q[ $k ] ), 0, $n ); }
		}
		if ( isset( $d['status'] ) && ! in_array( $d['status'], array( 'new', 'working', 'escalated', 'closed' ), true ) ) { $d['status'] = 'new'; }
		if ( isset( $d['priority'] ) && ! in_array( $d['priority'], array( 'low', 'medium', 'high' ), true ) ) { $d['priority'] = 'medium'; }
		if ( null !== $q['description'] ) { $d['description'] = sanitize_textarea_field( (string) $q['description'] ); }
		if ( null !== $q['lead_id'] ) { $l = (int) $q['lead_id']; $d['lead_id'] = ( $l && fct_lead( $l ) ) ? $l : 0; }
		return $d;
	};
	$r( '/cases', 'GET', function () {
		global $wpdb;
		return $wpdb->get_results( 'SELECT c.*, l.name contact_name FROM ' . fpw_t( 'cases' ) . ' c LEFT JOIN ' . fct_L() . ' l ON l.id=c.lead_id WHERE c.workspace_id=0 ORDER BY c.id DESC LIMIT 500', ARRAY_A );
	} );
	$r( '/cases', 'POST', function ( WP_REST_Request $q ) use ( $case_in ) {
		global $wpdb;
		$d = $case_in( $q );
		if ( empty( $d['subject'] ) ) { return new WP_Error( 'fct', 'Please add a subject.', array( 'status' => 400 ) ); }
		$now = current_time( 'mysql' );
		$wpdb->insert( fpw_t( 'cases' ), $d + array( 'workspace_id' => 0, 'status' => 'new', 'priority' => 'medium', 'origin' => 'email', 'description' => '', 'lead_id' => 0, 'created_at' => $now, 'updated_at' => $now ) );
		$id = (int) $wpdb->insert_id;
		if ( ! empty( $d['lead_id'] ) ) { FPC_Core::log( $d['lead_id'], 'note', 'Case opened: ' . $d['subject'] ); }
		fpw_run_rules( 0, 'case_created', (int) ( $d['lead_id'] ?? 0 ), $d['subject'] );
		return array( 'id' => $id );
	} );
	$r( '/cases/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) use ( $case_in ) {
		global $wpdb;
		$d = $case_in( $q );
		if ( isset( $d['subject'] ) && '' === $d['subject'] ) { unset( $d['subject'] ); }
		$d['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fpw_t( 'cases' ), $d, array( 'id' => (int) $q['id'], 'workspace_id' => 0 ) );
		return array( 'ok' => true );
	} );
	$r( '/cases/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		$wpdb->delete( fpw_t( 'cases' ), array( 'id' => (int) $q['id'], 'workspace_id' => 0 ) );
		return array( 'ok' => true );
	} );
	$ty = '(?P<type>campaigns|products|orders|rules)';
	$r( '/obj/' . $ty, 'GET', function ( WP_REST_Request $q ) { return fpw_rec_rows( 0, $q['type'] ); } );
	$r( '/obj/' . $ty, 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$t = $q['type'];
		$d = fpw_rec_clean( $t, $q->get_params(), 0, null );
		if ( is_wp_error( $d ) ) { return $d; }
		$now = current_time( 'mysql' );
		$wpdb->insert( fpw_t( 'records' ), array( 'workspace_id' => 0, 'type' => $t, 'lead_id' => (int) ( $d['lead_id'] ?? 0 ), 'data' => wp_json_encode( $d ), 'created_at' => $now, 'updated_at' => $now ) );
		$id = (int) $wpdb->insert_id;
		if ( 'orders' === $t && 'activated' === $d['status'] ) { fpw_run_rules( 0, 'order_activated', (int) $d['lead_id'], 'Order ' . str_pad( (string) $id, 5, '0', STR_PAD_LEFT ) ); }
		return array( 'id' => $id );
	} );
	$r( '/obj/' . $ty . '/(?P<id>\d+)', 'POST', function ( WP_REST_Request $q ) {
		global $wpdb;
		$t   = $q['type'];
		$row = fpw_rec_get( 0, $t, (int) $q['id'] );
		if ( ! $row ) { return new WP_Error( 'fct', 'Not found.', array( 'status' => 404 ) ); }
		$old = json_decode( $row['data'], true );
		$d   = fpw_rec_clean( $t, $q->get_params(), 0, is_array( $old ) ? $old : array() );
		if ( is_wp_error( $d ) ) { return $d; }
		$wpdb->update( fpw_t( 'records' ), array( 'lead_id' => (int) ( $d['lead_id'] ?? 0 ), 'data' => wp_json_encode( $d ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $row['id'] ) );
		if ( 'orders' === $t && 'activated' === $d['status'] && 'activated' !== ( $old['status'] ?? '' ) ) { fpw_run_rules( 0, 'order_activated', (int) $d['lead_id'], 'Order ' . str_pad( (string) $row['id'], 5, '0', STR_PAD_LEFT ) ); }
		return array( 'ok' => true );
	} );
	$r( '/obj/' . $ty . '/(?P<id>\d+)', 'DELETE', function ( WP_REST_Request $q ) {
		global $wpdb;
		$wpdb->delete( fpw_t( 'records' ), array( 'id' => (int) $q['id'], 'workspace_id' => 0, 'type' => $q['type'] ) );
		return array( 'ok' => true );
	} );
} );

/* The /workspace/ app at /crm/, pointed at the team data. */
function fct_render() {
	ob_start();
	fpw_render( array(
		'api'    => esc_url_raw( rest_url( FCT_NS ) ),
		'testws' => false,
		'objs'   => fpw_objs(),
		'team'   => true,
		'uid'    => get_current_user_id(),
		'users'  => fct_users(),
		'logout' => html_entity_decode( wp_logout_url( fcu_login_page() ) ),
	) );
	$html  = ob_get_clean();
	$extra = '<a href="' . esc_url( add_query_arg( 'view', 'dashboard', FPC_Portal::url() ) ) . '">Old CRM screens</a>';
	if ( current_user_can( 'manage_options' ) ) { $extra .= '<a href="' . esc_url( admin_url() ) . '">WordPress admin</a>'; }
	echo str_replace( '<a id="mo"', $extra . '<a id="mo"', $html ); // phpcs:ignore
}
