<?php
/**
 * FizurPro CRM user monitor: records log-ins, failed log-ins, last seen and
 * what each workspace owner does (by type only, never record contents), and
 * shows it on an admin page "User activity" under CRM customers.
 * Loaded by fizurpro-workspaces.php on every request. Events older than 90 days are pruned.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FPWM_DB = '1';

add_action( 'init', function () {
	if ( get_option( 'fpwm_db_version' ) === FPWM_DB ) { return; }
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . fpw_t( 'activity' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
user_id bigint(20) unsigned NOT NULL DEFAULT 0,
workspace_id bigint(20) unsigned NOT NULL DEFAULT 0,
event varchar(40) NOT NULL DEFAULT '',
object varchar(40) NOT NULL DEFAULT '',
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY user_id (user_id),
KEY created_at (created_at)
) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'fpwm_db_version', FPWM_DB );
} );

function fpwm_log( $uid, $event, $object = '' ) {
	global $wpdb;
	$ws = (int) get_user_meta( $uid, 'fpw_workspace_id', true );
	$wpdb->insert( fpw_t( 'activity' ), array( 'user_id' => (int) $uid, 'workspace_id' => $ws, 'event' => $event, 'object' => $object, 'created_at' => current_time( 'mysql' ) ) );
	if ( 1 === wp_rand( 1, 100 ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . fpw_t( 'activity' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 90 * DAY_IN_SECONDS ) ) );
	}
}
function fpwm_tracked( $uid ) { return $uid && (int) get_user_meta( $uid, 'fpw_workspace_id', true ) > 0; }
function fpwm_seen( $uid ) {
	$now  = current_time( 'mysql' );
	$last = (string) get_user_meta( $uid, 'fpw_last_seen', true );
	if ( ! $last || strtotime( $now ) - strtotime( $last ) >= 60 ) { update_user_meta( $uid, 'fpw_last_seen', $now ); }
	return $last;
}

add_action( 'wp_login', function ( $login, $user ) {
	if ( ! fpwm_tracked( $user->ID ) ) { return; }
	update_user_meta( $user->ID, 'fpw_last_login', current_time( 'mysql' ) );
	update_user_meta( $user->ID, 'fpw_login_count', (int) get_user_meta( $user->ID, 'fpw_login_count', true ) + 1 );
	update_user_meta( $user->ID, 'fpw_last_seen', current_time( 'mysql' ) );
	fpwm_log( $user->ID, 'login' );
}, 10, 2 );

add_action( 'wp_login_failed', function ( $login ) {
	$u = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
	if ( $u && fpwm_tracked( $u->ID ) ) { fpwm_log( $u->ID, 'login_failed' ); }
} );

add_action( 'wp_logout', function ( $uid ) { if ( fpwm_tracked( $uid ) ) { fpwm_log( $uid, 'logout' ); } } );

/* Using the CRM counts as a visit once per 30 minutes (the CRM app calls the REST API on open). */
function fpwm_visit( $uid ) {
	global $wpdb;
	$since = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - 30 * MINUTE_IN_SECONDS );
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . fpw_t( 'activity' ) . " WHERE user_id = %d AND event = 'visit' AND created_at >= %s LIMIT 1", $uid, $since ) ) ) { fpwm_log( $uid, 'visit' ); }
}

/* Changes made in the CRM: event + object type only. */
add_filter( 'rest_request_after_callbacks', function ( $res, $handler, $req ) {
	$route = (string) $req->get_route();
	if ( 0 !== strpos( $route, '/fizurpro-workspace/v1/' ) ) { return $res; }
	$uid = get_current_user_id();
	if ( ! fpwm_tracked( $uid ) ) { return $res; }
	fpwm_seen( $uid );
	fpwm_visit( $uid );
	$m = $req->get_method();
	if ( 'GET' === $m || is_wp_error( $res ) ) { return $res; }
	if ( $res instanceof WP_REST_Response && $res->get_status() >= 400 ) { return $res; }
	$p = explode( '/', trim( substr( $route, strlen( '/fizurpro-workspace/v1/' ) ), '/' ) );
	$obj = ( 'obj' === $p[0] && isset( $p[1] ) ) ? $p[1] : $p[0];
	$has_id = 'obj' === $p[0] ? isset( $p[2] ) : isset( $p[1] );
	if ( in_array( $obj, array( 'home', 'test-workspace' ), true ) ) { return $res; }
	$ev = 'DELETE' === $m ? 'deleted' : ( $has_id || 'workspace' === $obj ? 'updated' : 'created' );
	fpwm_log( $uid, $ev, sanitize_key( $obj ) );
	return $res;
}, 10, 3 );

/* ---------- Admin page ---------- */
add_action( 'admin_menu', function () {
	$hook = add_submenu_page( 'fpw-customers', 'User activity', 'User activity', 'manage_options', 'fpw-activity', 'fpwm_page' );
	if ( function_exists( 'fpwc_css' ) ) { add_action( 'admin_print_styles-' . $hook, 'fpwc_css' ); }
	add_action( 'admin_print_styles-' . $hook, 'fpwm_css' );
}, 20 );

function fpwm_css() {
	echo '<style>
#fpwc .fc-stats.five{grid-template-columns:repeat(5,1fr)}
.fm-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:#d0d5dd;margin-right:6px;vertical-align:middle}.fm-dot.on{background:#12b76a;box-shadow:0 0 0 3px #d1fadf}
.fm-chart{display:flex;align-items:flex-end;gap:6px;height:150px;padding:8px 0 0}.fm-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end}
.fm-bars{display:flex;align-items:flex-end;gap:2px;height:120px;width:100%;justify-content:center}.fm-bars i{display:block;width:40%;border-radius:4px 4px 0 0;background:#1dbf73;min-height:2px}.fm-bars i.s{background:#2e90fa}
.fm-col span{font-size:11px;color:#667085}.fm-leg{display:flex;gap:14px;color:#667085;font-size:12px}.fm-leg b{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.fm-two{display:grid;grid-template-columns:1.4fr 1fr;gap:14px;margin-top:14px}
.fm-feed{list-style:none;margin:0;padding:0;max-height:520px;overflow:auto}.fm-feed li{display:flex;gap:10px;padding:10px 16px;border-bottom:1px solid #f0f2f5;align-items:flex-start}.fm-feed li:last-child{border-bottom:0}
.fm-ic{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;font-size:13px;flex:none;background:#f2f4f7}.fm-ic.login{background:#e7f8ef}.fm-ic.login_failed{background:#fee4e2}.fm-ic.created{background:#eef4ff}.fm-ic.deleted{background:#fff1e6}
.fm-head{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #e4e7ec}.fm-head h2{font-size:15px;margin:0;flex:1}
.fm-warn{color:#b42318;font-weight:600}
@media(max-width:1100px){#fpwc .fc-stats.five{grid-template-columns:repeat(2,1fr)}.fm-two{grid-template-columns:1fr}}
</style>';
}

function fpwm_label( $ev, $obj ) {
	$names = array( 'leads' => 'a lead', 'tasks' => 'a task', 'notes' => 'a note', 'cases' => 'a case', 'campaigns' => 'a campaign', 'products' => 'a product', 'orders' => 'an order', 'rules' => 'an automation flow', 'workspace' => 'workspace settings' );
	switch ( $ev ) {
		case 'login': return array( '&#8594;', 'Logged in' );
		case 'logout': return array( '&#8592;', 'Logged out' );
		case 'login_failed': return array( '!', 'Failed log-in attempt' );
		case 'visit': return array( '&#9673;', 'Opened the CRM' );
		case 'signup': return array( '&#9733;', 'Signed up' );
	}
	$what = $names[ $obj ] ?? ( $obj ? $obj : 'a record' );
	$icon = 'created' === $ev ? '+' : ( 'deleted' === $ev ? '&#215;' : '&#9998;' );
	return array( $icon, ucfirst( $ev ) . ' ' . $what );
}

function fpwm_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb;
	$A   = fpw_t( 'activity' );
	$W   = fpw_t( 'workspaces' );
	$now = strtotime( current_time( 'mysql' ) );
	$fmt = function ( $t ) { return gmdate( 'Y-m-d H:i:s', $t ); };
	$day0 = gmdate( 'Y-m-d 00:00:00', $now );

	$owners = $wpdb->get_results( "SELECT w.id ws, w.name wsname, w.created_at signed, u.ID uid, u.display_name, u.user_email FROM $W w JOIN {$wpdb->users} u ON u.ID = w.owner_id", ARRAY_A );
	$acts7 = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, COUNT(*) n FROM $A WHERE created_at >= %s AND event IN ('created','updated','deleted') GROUP BY user_id", $fmt( $now - 7 * DAY_IN_SECONDS ) ), ARRAY_A ) as $a ) { $acts7[ (int) $a['user_id'] ] = (int) $a['n']; }
	$online = 0; $today = 0; $week = 0;
	foreach ( $owners as &$o ) {
		$o['seen']   = (string) get_user_meta( $o['uid'], 'fpw_last_seen', true );
		$o['login']  = (string) get_user_meta( $o['uid'], 'fpw_last_login', true );
		$o['logins'] = (int) get_user_meta( $o['uid'], 'fpw_login_count', true );
		$o['acts']   = $acts7[ (int) $o['uid'] ] ?? 0;
		$t = $o['seen'] ? strtotime( $o['seen'] ) : 0;
		$o['on'] = $t && $now - $t <= 5 * MINUTE_IN_SECONDS;
		if ( $o['on'] ) { $online++; }
		if ( $t >= strtotime( $day0 ) ) { $today++; }
		if ( $t && $now - $t <= 7 * DAY_IN_SECONDS ) { $week++; }
	}
	unset( $o );
	usort( $owners, function ( $a, $b ) { return strcmp( $b['seen'] ?: $b['signed'], $a['seen'] ?: $a['signed'] ); } );
	$logins_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $A WHERE event='login' AND created_at >= %s", $day0 ) );
	$failed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $A WHERE event='login_failed' AND created_at >= %s", $fmt( $now - DAY_IN_SECONDS ) ) );

	/* 14-day chart: active users per day, and sign-ups per day */
	$from = gmdate( 'Y-m-d', $now - 13 * DAY_IN_SECONDS );
	$dau = array(); $sig = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT DATE(created_at) d, COUNT(DISTINCT user_id) n FROM $A WHERE created_at >= %s GROUP BY DATE(created_at)", $from . ' 00:00:00' ), ARRAY_A ) as $r ) { $dau[ $r['d'] ] = (int) $r['n']; }
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT DATE(created_at) d, COUNT(*) n FROM $W WHERE created_at >= %s GROUP BY DATE(created_at)", $from . ' 00:00:00' ), ARRAY_A ) as $r ) { $sig[ $r['d'] ] = (int) $r['n']; }
	$max = max( 1, max( $dau ?: array( 0 ) ), max( $sig ?: array( 0 ) ) );

	/* Feed: activity plus sign-ups */
	$uf   = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
	$feed = $wpdb->get_results( "SELECT a.user_id, a.event, a.object, a.created_at, u.display_name, w.name wsname FROM $A a LEFT JOIN {$wpdb->users} u ON u.ID=a.user_id LEFT JOIN $W w ON w.id=a.workspace_id" . ( $uf ? $wpdb->prepare( ' WHERE a.user_id=%d', $uf ) : '' ) . ' ORDER BY a.id DESC LIMIT 60', ARRAY_A );
	foreach ( $owners as $o ) {
		if ( $uf && (int) $o['uid'] !== $uf ) { continue; }
		$feed[] = array( 'user_id' => $o['uid'], 'event' => 'signup', 'object' => '', 'created_at' => $o['signed'], 'display_name' => $o['display_name'], 'wsname' => $o['wsname'] );
	}
	usort( $feed, function ( $a, $b ) { return strcmp( $b['created_at'], $a['created_at'] ); } );
	$feed = array_slice( $feed, 0, 60 );

	$base = admin_url( 'admin.php?page=fpw-activity' );
	$auto = ! isset( $_GET['live'] ) || '0' !== $_GET['live'];
	echo '<div id="fpwc"><div class="fc-hero"><div class="fc-mark">FP</div><div><h1>User activity</h1><p>Who is using the FizurPro CRM right now, and what they do. Updated ' . esc_html( date_i18n( 'g:i a', $now ) ) . '.</p></div><div class="fc-sp"></div>';
	echo '<a class="fc-btn" href="' . esc_url( add_query_arg( 'live', $auto ? '0' : '1', $base ) ) . '">' . ( $auto ? 'Pause live refresh' : 'Turn on live refresh' ) . '</a> <a class="fc-btn pri" href="' . esc_url( admin_url( 'admin.php?page=fpw-customers' ) ) . '">CRM customers</a></div>';

	echo '<div class="fc-stats five">';
	echo '<div class="fc-st"><span><i class="fm-dot' . ( $online ? ' on' : '' ) . '"></i>Online now</span><b>' . esc_html( $online ) . '</b><small>Seen in the last 5 minutes</small></div>';
	echo '<div class="fc-st"><span>Active today</span><b>' . esc_html( $today ) . '</b><small>of ' . esc_html( count( $owners ) ) . ' customers</small></div>';
	echo '<div class="fc-st"><span>Active this week</span><b>' . esc_html( $week ) . '</b><small>Last 7 days</small></div>';
	echo '<div class="fc-st"><span>Log-ins today</span><b>' . esc_html( $logins_today ) . '</b><small>Since midnight</small></div>';
	echo '<div class="fc-st"><span>Failed log-ins</span><b class="' . ( $failed ? 'fm-warn' : '' ) . '">' . esc_html( $failed ) . '</b><small>Last 24 hours</small></div>';
	echo '</div>';

	echo '<div class="fc-card"><div class="fm-head"><h2>Last 14 days</h2><div class="fm-leg"><span><b style="background:#1dbf73"></b>Active users</span><span><b style="background:#2e90fa"></b>Sign-ups</span></div></div><div class="fc-pad"><div class="fm-chart">';
	for ( $i = 13; $i >= 0; $i-- ) {
		$d = gmdate( 'Y-m-d', $now - $i * DAY_IN_SECONDS );
		$a = $dau[ $d ] ?? 0; $s = $sig[ $d ] ?? 0;
		echo '<div class="fm-col" title="' . esc_attr( date_i18n( 'M j', strtotime( $d ) ) . ': ' . $a . ' active, ' . $s . ' sign-ups' ) . '"><div class="fm-bars"><i style="height:' . esc_attr( round( 100 * $a / $max ) ) . '%"></i><i class="s" style="height:' . esc_attr( round( 100 * $s / $max ) ) . '%"></i></div><span>' . esc_html( date_i18n( 'j M', strtotime( $d ) ) ) . '</span></div>';
	}
	echo '</div></div></div>';

	echo '<div class="fm-two"><div class="fc-card"><div class="fm-head"><h2>Users</h2>' . ( $uf ? '<a href="' . esc_url( $base ) . '">Show everyone</a>' : '' ) . '</div>';
	if ( ! $owners ) {
		echo '<div class="fc-empty"><b>No users yet</b>People appear here once they sign up for the free CRM.</div>';
	} else {
		echo '<table class="fc-t"><thead><tr><th>User</th><th>Last seen</th><th>Last log-in</th><th class="n">Log-ins</th><th class="n">Changes (7d)</th></tr></thead><tbody>';
		foreach ( $owners as $o ) {
			echo '<tr><td><div class="fc-ws">' . ( function_exists( 'fpwc_av' ) ? fpwc_av( $o['display_name'] ) : '' ) . '<div><a href="' . esc_url( add_query_arg( 'user', (int) $o['uid'], $base ) ) . '">' . esc_html( $o['display_name'] ) . '</a><div class="fc-m">' . esc_html( $o['wsname'] ) . ' &middot; ' . esc_html( $o['user_email'] ) . '</div></div></div></td>';
			echo '<td><i class="fm-dot' . ( $o['on'] ? ' on' : '' ) . '"></i>' . esc_html( $o['on'] ? 'Online now' : ( function_exists( 'fpwc_ago' ) ? fpwc_ago( $o['seen'] ) : $o['seen'] ) ) . '</td>';
			echo '<td>' . esc_html( $o['login'] ? date_i18n( 'M j, g:i a', strtotime( $o['login'] ) ) : 'Never' ) . '</td><td class="n">' . esc_html( $o['logins'] ) . '</td><td class="n">' . esc_html( $o['acts'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div><div class="fc-card"><div class="fm-head"><h2>Activity feed</h2></div>';
	if ( ! $feed ) {
		echo '<div class="fc-empty"><b>Nothing yet</b>Log-ins and changes show here as they happen.</div>';
	} else {
		echo '<ul class="fm-feed">';
		foreach ( $feed as $f ) {
			list( $ic, $txt ) = fpwm_label( $f['event'], $f['object'] );
			$cls = in_array( $f['event'], array( 'created', 'deleted', 'login', 'login_failed' ), true ) ? $f['event'] : '';
			echo '<li><span class="fm-ic ' . esc_attr( $cls ) . '">' . $ic . '</span><div><b>' . esc_html( $f['display_name'] ?: 'Unknown user' ) . '</b> ' . esc_html( lcfirst( $txt ) ) . '<div class="fc-m">' . esc_html( $f['wsname'] ?: '' ) . ' &middot; ' . esc_html( function_exists( 'fpwc_ago' ) ? fpwc_ago( $f['created_at'] ) : $f['created_at'] ) . '</div></div></li>';
		}
		echo '</ul>';
	}
	echo '</div></div><p class="fc-m" style="margin-top:12px">Shows the kind of change only, never the contents of a customer\'s records. History is kept for 90 days.</p></div>';
	if ( $auto ) { echo '<script>setTimeout(function(){if(!document.hidden)location.reload()},60000);document.addEventListener("visibilitychange",function(){if(!document.hidden)setTimeout(function(){location.reload()},60000)});</script>'; }
}
