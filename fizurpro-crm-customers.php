<?php
/**
 * FizurPro CRM customers: an admin page listing every free CRM workspace,
 * its owner, sign-up date, last activity and usage counts.
 * Loaded by fizurpro-workspaces.php in wp-admin only. Site admins only.
 * Counts only: customers' own contacts and deals are not shown here.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fpwc_data() {
	global $wpdb;
	$W  = fpw_t( 'workspaces' );
	$rows = $wpdb->get_results( "SELECT w.id, w.name, w.owner_id, w.currency, w.created_at, u.display_name owner_name, u.user_email owner_email FROM $W w LEFT JOIN {$wpdb->users} u ON u.ID = w.owner_id ORDER BY w.created_at DESC", ARRAY_A );
	$by = array();
	foreach ( (array) $rows as $r ) {
		$oid = (int) $r['owner_id'];
		$r['owner_phone']   = $oid ? (string) get_user_meta( $oid, 'fpw_phone', true ) : '';
		$r['owner_country'] = $oid ? (string) get_user_meta( $oid, 'fpw_country', true ) : '';
		$r += array( 'leads' => 0, 'opps' => 0, 'pipeline' => 0, 'won' => 0, 'tasks' => 0, 'tasks_open' => 0, 'cases' => 0, 'cases_open' => 0, 'notes' => 0, 'records' => 0, 'types' => array(), 'last' => '' );
		$by[ (int) $r['id'] ] = $r;
	}
	if ( ! $by ) { return array(); }
	$touch = function ( $id, $d ) use ( &$by ) { if ( isset( $by[ $id ] ) && $d && $d > $by[ $id ]['last'] ) { $by[ $id ]['last'] = $d; } };
	$L = fpw_t( 'leads' );
	foreach ( (array) $wpdb->get_results( "SELECT workspace_id ws, SUM(stage IN ('new','contacted')) leads, SUM(stage IN ('qualified','proposal')) opps, SUM(CASE WHEN stage IN ('qualified','proposal') THEN amount ELSE 0 END) pipeline, SUM(CASE WHEN stage='won' THEN amount ELSE 0 END) won, MAX(updated_at) last FROM $L WHERE name NOT LIKE 'Sample:%' GROUP BY workspace_id", ARRAY_A ) as $a ) {
		$id = (int) $a['ws']; if ( ! isset( $by[ $id ] ) ) { continue; }
		foreach ( array( 'leads', 'opps', 'pipeline', 'won' ) as $k ) { $by[ $id ][ $k ] = (float) $a[ $k ]; }
		$touch( $id, $a['last'] );
	}
	foreach ( (array) $wpdb->get_results( 'SELECT workspace_id ws, COUNT(*) n, SUM(done=0) open, MAX(created_at) last FROM ' . fpw_t( 'tasks' ) . " WHERE title <> 'Call Alex to agree next steps' GROUP BY workspace_id", ARRAY_A ) as $a ) {
		$id = (int) $a['ws']; if ( ! isset( $by[ $id ] ) ) { continue; }
		$by[ $id ]['tasks'] = (int) $a['n']; $by[ $id ]['tasks_open'] = (int) $a['open']; $touch( $id, $a['last'] );
	}
	foreach ( (array) $wpdb->get_results( 'SELECT workspace_id ws, COUNT(*) n, SUM(status NOT IN (\'closed\')) open, MAX(updated_at) last FROM ' . fpw_t( 'cases' ) . ' GROUP BY workspace_id', ARRAY_A ) as $a ) {
		$id = (int) $a['ws']; if ( ! isset( $by[ $id ] ) ) { continue; }
		$by[ $id ]['cases'] = (int) $a['n']; $by[ $id ]['cases_open'] = (int) $a['open']; $touch( $id, $a['last'] );
	}
	foreach ( (array) $wpdb->get_results( 'SELECT workspace_id ws, COUNT(*) n, MAX(created_at) last FROM ' . fpw_t( 'notes' ) . ' GROUP BY workspace_id', ARRAY_A ) as $a ) {
		$id = (int) $a['ws']; if ( ! isset( $by[ $id ] ) ) { continue; }
		$by[ $id ]['notes'] = (int) $a['n']; $touch( $id, $a['last'] );
	}
	foreach ( (array) $wpdb->get_results( 'SELECT workspace_id ws, type, COUNT(*) n, MAX(updated_at) last FROM ' . fpw_t( 'records' ) . ' GROUP BY workspace_id, type', ARRAY_A ) as $a ) {
		$id = (int) $a['ws']; if ( ! isset( $by[ $id ] ) ) { continue; }
		$by[ $id ]['records'] += (int) $a['n']; $by[ $id ]['types'][ $a['type'] ] = (int) $a['n']; $touch( $id, $a['last'] );
	}
	$now = strtotime( current_time( 'mysql' ) );
	foreach ( $by as &$r ) {
		$age  = $now - strtotime( $r['created_at'] );
		$idle = $r['last'] ? $now - strtotime( $r['last'] ) : PHP_INT_MAX;
		$r['status'] = $idle <= 14 * DAY_IN_SECONDS ? 'active' : ( $age <= 7 * DAY_IN_SECONDS ? 'new' : 'quiet' );
		$r['items']  = (int) ( $r['leads'] + $r['opps'] + $r['tasks'] + $r['cases'] + $r['notes'] + $r['records'] );
	}
	unset( $r );
	return $by;
}

function fpwc_ago( $d ) {
	if ( ! $d ) { return 'No activity yet'; }
	$s = strtotime( current_time( 'mysql' ) ) - strtotime( $d );
	if ( $s < 3600 ) { return 'Just now'; }
	if ( $s < DAY_IN_SECONDS ) { return floor( $s / 3600 ) . 'h ago'; }
	if ( $s < 30 * DAY_IN_SECONDS ) { return floor( $s / DAY_IN_SECONDS ) . 'd ago'; }
	return date_i18n( 'M j, Y', strtotime( $d ) );
}
function fpwc_money( $n, $cur = 'USD' ) { return ( 'USD' === $cur ? '$' : $cur . ' ' ) . number_format_i18n( (float) $n, 0 ); }

add_action( 'admin_menu', function () {
	$hook = add_menu_page( 'CRM customers', 'CRM customers', 'manage_options', 'fpw-customers', 'fpwc_page', 'dashicons-groups', 3 );
	add_action( 'admin_print_styles-' . $hook, 'fpwc_css' );
} );

add_action( 'admin_post_fpw_customers_csv', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
	check_admin_referer( 'fpw_customers_csv' );
	$safe = function ( $v ) { $v = (string) $v; return ( '' !== $v && false !== strpos( "=+-@\t\r", $v[0] ) ) ? "'" . $v : $v; };
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=fizurpro-crm-customers-' . current_time( 'Y-m-d' ) . '.csv' );
	$o = fopen( 'php://output', 'w' );
	fputcsv( $o, array( 'Workspace', 'Owner', 'Email', 'Phone', 'Country', 'Signed up', 'Last active', 'Status', 'Leads', 'Open deals', 'Pipeline', 'Won', 'Tasks', 'Cases', 'Other records' ) );
	foreach ( fpwc_data() as $r ) {
		fputcsv( $o, array_map( $safe, array( $r['name'], $r['owner_name'], $r['owner_email'], $r['owner_phone'], $r['owner_country'], $r['created_at'], $r['last'], ucfirst( $r['status'] ), $r['leads'], $r['opps'], $r['pipeline'], $r['won'], $r['tasks'], $r['cases'], $r['records'] ) ) );
	}
	fclose( $o );
	exit;
} );

function fpwc_css() {
	echo '<style>
#fpwc{--g:#1dbf73;--gd:#0e8a50;--ink:#101828;--mut:#667085;--ln:#e4e7ec;margin:20px 20px 0 0;color:var(--ink);font-size:13px}
#fpwc *{box-sizing:border-box}#fpwc a{text-decoration:none}
.fc-hero{background:linear-gradient(120deg,#0b1220,#13233d 60%,#0e3a2a);color:#fff;border-radius:14px;padding:22px 26px;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.fc-hero h1{color:#fff;font-size:22px;margin:0 0 4px;padding:0;font-weight:700}.fc-hero p{margin:0;color:#c7d2e1}
.fc-mark{width:44px;height:44px;border-radius:11px;background:var(--g);color:#04110a;display:grid;place-items:center;font-weight:800;font-size:16px}
.fc-hero .fc-sp{flex:1}.fc-btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 14px;border-radius:8px;border:1px solid var(--ln);background:#fff;color:var(--ink);font-weight:600;cursor:pointer}
.fc-btn:hover{border-color:var(--g);color:var(--gd)}.fc-btn.pri{background:var(--g);border-color:var(--g);color:#04110a}.fc-btn.pri:hover{background:#18a964;color:#04110a}
.fc-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:16px 0}
.fc-st{background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px 18px}.fc-st b{display:block;font-size:26px;line-height:1.2;margin-top:4px}.fc-st span{color:var(--mut)}.fc-st small{color:var(--gd);font-weight:600}
.fc-card{background:#fff;border:1px solid var(--ln);border-radius:12px;overflow:hidden}
.fc-bar{display:flex;gap:10px;align-items:center;padding:12px 14px;border-bottom:1px solid var(--ln);flex-wrap:wrap}
.fc-tabs{display:flex;gap:4px;background:#f2f4f7;border-radius:8px;padding:3px}.fc-tabs a{padding:5px 12px;border-radius:6px;color:var(--mut);font-weight:600}.fc-tabs a.on{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.fc-tabs i{font-style:normal;margin-left:4px;color:var(--mut);font-weight:500}
.fc-bar input[type=search]{height:34px;min-width:260px;border:1px solid var(--ln);border-radius:8px;padding:0 12px}.fc-bar .fc-sp{flex:1}
table.fc-t{width:100%;border-collapse:collapse}.fc-t th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--mut);padding:10px 14px;background:#f9fafb;border-bottom:1px solid var(--ln)}
.fc-t td{padding:12px 14px;border-bottom:1px solid #f0f2f5;vertical-align:middle}.fc-t tr:hover td{background:#f7fdf9}.fc-t tr:last-child td{border-bottom:0}.fc-t .n{text-align:right;font-variant-numeric:tabular-nums}
.fc-ws{display:flex;align-items:center;gap:10px}.fc-av{width:34px;height:34px;border-radius:9px;display:grid;place-items:center;font-weight:700;color:#fff;flex:none}
.fc-ws a{color:var(--ink);font-weight:600}.fc-ws a:hover{color:var(--gd)}.fc-m{color:var(--mut);font-size:12px}
.fc-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600}.fc-pill.active{background:#e7f8ef;color:#067647}.fc-pill.new{background:#eef4ff;color:#3538cd}.fc-pill.quiet{background:#f2f4f7;color:#475467}
.fc-use{display:flex;align-items:center;gap:8px}.fc-use em{display:block;width:70px;height:6px;border-radius:9px;background:#eef0f3;overflow:hidden}.fc-use em i{display:block;height:100%;background:var(--g)}
.fc-empty{padding:56px 20px;text-align:center;color:var(--mut)}.fc-empty b{display:block;color:var(--ink);font-size:16px;margin-bottom:4px}
.fc-grid{display:grid;grid-template-columns:320px 1fr;gap:14px;margin-top:16px}.fc-pad{padding:18px}.fc-pad h2{font-size:15px;margin:0 0 12px}
.fc-kv{display:grid;grid-template-columns:110px 1fr;gap:8px 10px}.fc-kv span{color:var(--mut)}
.fc-mini{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.fc-mini div{border:1px solid var(--ln);border-radius:10px;padding:12px}.fc-mini b{display:block;font-size:20px}.fc-mini span{color:var(--mut)}
.fc-back{color:#c7d2e1}.fc-back:hover{color:#fff}
@media(max-width:1100px){.fc-stats{grid-template-columns:repeat(2,1fr)}.fc-grid{grid-template-columns:1fr}.fc-hide{display:none}}
</style>';
}

function fpwc_av( $name ) {
	$c = array( '#1dbf73', '#2e90fa', '#7a5af8', '#ee46bc', '#f79009', '#15b79e', '#f04438' );
	$i = abs( crc32( (string) $name ) ) % count( $c );
	return '<span class="fc-av" style="background:' . esc_attr( $c[ $i ] ) . '">' . esc_html( strtoupper( mb_substr( trim( (string) $name ) ?: '?', 0, 1 ) ) ) . '</span>';
}

function fpwc_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$all = fpwc_data();
	$id  = isset( $_GET['ws'] ) ? absint( $_GET['ws'] ) : 0;
	echo '<div id="fpwc">';
	if ( $id && isset( $all[ $id ] ) ) { fpwc_detail( $all[ $id ] ); echo '</div>'; return; }

	$week = 0; $act = 0; $pipe = 0; $max = 1;
	$now  = strtotime( current_time( 'mysql' ) );
	foreach ( $all as $r ) {
		if ( $now - strtotime( $r['created_at'] ) <= 7 * DAY_IN_SECONDS ) { $week++; }
		if ( 'active' === $r['status'] ) { $act++; }
		$pipe += $r['pipeline']; $max = max( $max, $r['items'] );
	}
	$tab = isset( $_GET['show'] ) ? sanitize_key( $_GET['show'] ) : 'all';
	$q   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$cnt = array( 'all' => count( $all ), 'active' => 0, 'new' => 0, 'quiet' => 0 );
	foreach ( $all as $r ) { $cnt[ $r['status'] ]++; }
	$list = array_filter( $all, function ( $r ) use ( $tab, $q ) {
		if ( 'all' !== $tab && $r['status'] !== $tab ) { return false; }
		if ( '' === $q ) { return true; }
		return false !== stripos( $r['name'] . ' ' . $r['owner_name'] . ' ' . $r['owner_email'] . ' ' . $r['owner_country'], $q );
	} );
	$base = admin_url( 'admin.php?page=fpw-customers' );
	$csv  = wp_nonce_url( admin_url( 'admin-post.php?action=fpw_customers_csv' ), 'fpw_customers_csv' );

	echo '<div class="fc-hero"><div class="fc-mark">FP</div><div><h1>CRM customers</h1><p>Everyone who signed up for the free FizurPro CRM, and how much they use it.</p></div><div class="fc-sp"></div>';
	echo '<a class="fc-btn" href="' . esc_url( home_url( '/get-started/' ) ) . '" target="_blank" rel="noopener">View sign-up page</a> <a class="fc-btn pri" href="' . esc_url( $csv ) . '">Export CSV</a></div>';

	echo '<div class="fc-stats">';
	echo '<div class="fc-st"><span>Customers</span><b>' . esc_html( number_format_i18n( count( $all ) ) ) . '</b><small>' . esc_html( $week ) . ' new this week</small></div>';
	echo '<div class="fc-st"><span>Active in last 14 days</span><b>' . esc_html( $act ) . '</b><small>' . esc_html( count( $all ) ? round( 100 * $act / count( $all ) ) : 0 ) . '% of customers</small></div>';
	echo '<div class="fc-st"><span>Open pipeline in their CRMs</span><b>' . esc_html( fpwc_money( $pipe ) ) . '</b><small>Qualification and Proposal</small></div>';
	echo '<div class="fc-st"><span>Not used yet</span><b>' . esc_html( count( array_filter( $all, function ( $r ) { return 0 === $r['items']; } ) ) ) . '</b><small>Signed up, nothing added</small></div>';
	echo '</div>';

	echo '<div class="fc-card"><form class="fc-bar" method="get"><input type="hidden" name="page" value="fpw-customers"><div class="fc-tabs">';
	foreach ( array( 'all' => 'All', 'active' => 'Active', 'new' => 'New', 'quiet' => 'Quiet' ) as $k => $lbl ) {
		echo '<a class="' . ( $tab === $k ? 'on' : '' ) . '" href="' . esc_url( add_query_arg( array( 'show' => $k, 's' => $q ?: null ), $base ) ) . '">' . esc_html( $lbl ) . '<i>' . esc_html( $cnt[ $k ] ) . '</i></a>';
	}
	echo '</div><div class="fc-sp"></div><input type="hidden" name="show" value="' . esc_attr( $tab ) . '"><input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="Search workspace, name or email"><button class="fc-btn" type="submit">Search</button></form>';

	if ( ! $list ) {
		echo '<div class="fc-empty"><b>' . ( $all ? 'No customers match' : 'No customers yet' ) . '</b>' . ( $all ? 'Try another search or tab.' : 'When someone signs up on your Get started page, they appear here.' ) . '</div></div></div>';
		return;
	}
	echo '<table class="fc-t"><thead><tr><th>Workspace</th><th class="fc-hide">Owner</th><th>Signed up</th><th>Last active</th><th>Status</th><th class="n fc-hide">Leads</th><th class="n fc-hide">Open deals</th><th class="n">Pipeline</th><th>Usage</th></tr></thead><tbody>';
	foreach ( $list as $r ) {
		$url = add_query_arg( 'ws', (int) $r['id'], $base );
		echo '<tr><td><div class="fc-ws">' . fpwc_av( $r['name'] ) . '<div><a href="' . esc_url( $url ) . '">' . esc_html( $r['name'] ?: 'Untitled workspace' ) . '</a><div class="fc-m">#' . (int) $r['id'] . '</div></div></div></td>';
		echo '<td class="fc-hide">' . esc_html( $r['owner_name'] ?: '(deleted user)' ) . '<div class="fc-m">' . ( $r['owner_email'] ? '<a href="mailto:' . esc_attr( $r['owner_email'] ) . '">' . esc_html( $r['owner_email'] ) . '</a>' : '' ) . ( $r['owner_country'] || $r['owner_phone'] ? '<div class="fc-m">' . esc_html( implode( ' · ', array_filter( array( $r['owner_country'], $r['owner_phone'] ) ) ) ) . '</div>' : '' ) . '</div></td>';
		echo '<td>' . esc_html( date_i18n( 'M j, Y', strtotime( $r['created_at'] ) ) ) . '</td><td>' . esc_html( fpwc_ago( $r['last'] ) ) . '</td>';
		echo '<td><span class="fc-pill ' . esc_attr( $r['status'] ) . '">' . esc_html( ucfirst( $r['status'] ) ) . '</span></td>';
		echo '<td class="n fc-hide">' . esc_html( (int) $r['leads'] ) . '</td><td class="n fc-hide">' . esc_html( (int) $r['opps'] ) . '</td><td class="n">' . esc_html( fpwc_money( $r['pipeline'], $r['currency'] ) ) . '</td>';
		echo '<td><div class="fc-use"><em><i style="width:' . esc_attr( round( 100 * $r['items'] / $max ) ) . '%"></i></em><span class="fc-m">' . esc_html( $r['items'] ) . ' items</span></div></td></tr>';
	}
	echo '</tbody></table></div></div>';
}

function fpwc_detail( $r ) {
	$base = admin_url( 'admin.php?page=fpw-customers' );
	$labels = array( 'campaigns' => 'Campaigns', 'products' => 'Products', 'orders' => 'Orders', 'rules' => 'Automation flows' );
	echo '<div class="fc-hero">' . fpwc_av( $r['name'] ) . '<div><a class="fc-back" href="' . esc_url( $base ) . '">&larr; All customers</a><h1>' . esc_html( $r['name'] ?: 'Untitled workspace' ) . '</h1><p>Signed up ' . esc_html( date_i18n( 'M j, Y \a\t g:i a', strtotime( $r['created_at'] ) ) ) . ' &middot; Last active: ' . esc_html( fpwc_ago( $r['last'] ) ) . '</p></div><div class="fc-sp"></div>';
	if ( $r['owner_email'] ) { echo '<a class="fc-btn pri" href="mailto:' . esc_attr( $r['owner_email'] ) . '">Email owner</a>'; }
	echo '</div><div class="fc-grid"><div class="fc-card fc-pad"><h2>Owner</h2><div class="fc-kv">';
	echo '<span>Name</span><div>' . esc_html( $r['owner_name'] ?: '(deleted user)' ) . '</div>';
	echo '<span>Email</span><div>' . esc_html( $r['owner_email'] ) . '</div>';
	echo '<span>Phone</span><div>' . esc_html( $r['owner_phone'] ?: 'Not given' ) . '</div>';
	echo '<span>Country</span><div>' . esc_html( $r['owner_country'] ?: 'Not given' ) . '</div>';
	echo '<span>Status</span><div><span class="fc-pill ' . esc_attr( $r['status'] ) . '">' . esc_html( ucfirst( $r['status'] ) ) . '</span></div>';
	echo '<span>Currency</span><div>' . esc_html( $r['currency'] ) . '</div></div>';
	if ( $r['owner_id'] && get_userdata( (int) $r['owner_id'] ) ) { echo '<p style="margin:16px 0 0"><a class="fc-btn" href="' . esc_url( get_edit_user_link( (int) $r['owner_id'] ) ) . '">Open user profile</a></p>'; }
	echo '</div><div class="fc-card fc-pad"><h2>What they use</h2><div class="fc-mini">';
	$cells = array(
		array( 'Leads', (int) $r['leads'] ),
		array( 'Open deals', (int) $r['opps'] ),
		array( 'Open pipeline', fpwc_money( $r['pipeline'], $r['currency'] ) ),
		array( 'Closed won', fpwc_money( $r['won'], $r['currency'] ) ),
		array( 'Tasks', (int) $r['tasks'] . ' (' . (int) $r['tasks_open'] . ' open)' ),
		array( 'Cases', (int) $r['cases'] . ' (' . (int) $r['cases_open'] . ' open)' ),
		array( 'Notes', (int) $r['notes'] ),
	);
	foreach ( $labels as $k => $lbl ) { $cells[] = array( $lbl, (int) ( $r['types'][ $k ] ?? 0 ) ); }
	foreach ( $cells as $c ) { echo '<div><span>' . esc_html( $c[0] ) . '</span><b>' . esc_html( $c[1] ) . '</b></div>'; }
	echo '</div><p class="fc-m" style="margin:14px 0 0">Counts leave out the sample lead and task that every new workspace starts with. Their contacts and deals stay private to them.</p></div></div>';
}
