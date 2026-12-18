<?php
/**
 * Plugin Name: FizurPro CRM: one log-in and the new look
 * Description: Joins the team CRM at /crm/ with the FizurPro log-in page (/account/) and gives it the same Salesforce-style look as the customer CRM app (/workspace/). /crm/ no longer shows its own sign-in form: signed-out visitors go to the log-in page and come straight back to the CRM page they asked for. Team members who log in at /account/ land in /crm/. No data, table or handler is changed.
 * Version: 1.2.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-crm-unify.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FCU_COOKIE = 'fcu_back';

if ( is_readable( __DIR__ . '/fizurpro-crm-team.php' ) ) { require_once __DIR__ . '/fizurpro-crm-team.php'; }

function fcu_is_crm_path() {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $path, $base ) ) { $path = trim( substr( $path, strlen( $base ) ), '/' ); }
	$slug = class_exists( 'FPC_Portal' ) ? FPC_Portal::slug() : 'crm';
	return $path === $slug;
}

function fcu_login_page() {
	if ( function_exists( 'fpw_login_page' ) ) { return fpw_login_page(); }
	return 0 === strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'staging.' ) ? home_url( '/preview-crm/account/' ) : home_url( '/account/' );
}

function fcu_can_crm( $user = null ) {
	if ( ! class_exists( 'FPC_Core' ) ) { return false; }
	$user = $user ?: wp_get_current_user();
	return $user && $user->exists() && user_can( $user, FPC_Core::CAP_ACCESS );
}

/* 1. /crm/ signed out: go to the one log-in page, remember where to come back to. */
add_action( 'parse_request', function () {
	if ( ! fcu_is_crm_path() ) { return; }
	if ( ! is_user_logged_in() ) {
		$back = home_url( add_query_arg( array() ) );
		setcookie( FCU_COOKIE, $back, time() + 30 * MINUTE_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
		nocache_headers();
		wp_safe_redirect( fcu_login_page() );
		exit;
	}
	if ( fcu_can_crm() ) {
		// Plain /crm/ shows the /workspace/ app with the team's leads. /crm/?view=... keeps the old screens.
		if ( empty( $_GET ) && function_exists( 'fct_render' ) && function_exists( 'fpw_render' ) ) { nocache_headers(); fct_render(); exit; }
		ob_start( 'fcu_restyle' );
	}
}, -10 );

/* 2. After log-in: team members go to the CRM (or the CRM page they asked for). Customers keep going to /workspace/. */
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	if ( is_wp_error( $user ) || ! fcu_can_crm( $user ) ) { return $to; }
	$crm  = class_exists( 'FPC_Portal' ) ? FPC_Portal::url() : home_url( '/crm/' );
	$back = isset( $_COOKIE[ FCU_COOKIE ] ) ? esc_url_raw( wp_unslash( $_COOKIE[ FCU_COOKIE ] ) ) : '';
	if ( $back ) {
		setcookie( FCU_COOKIE, '', time() - 3600, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
		if ( 0 === strpos( $back, $crm ) ) { return $back; }
	}
	$req = untrailingslashit( (string) $requested );
	if ( '' === $req || untrailingslashit( admin_url() ) === $req || 0 === strpos( (string) $requested, $crm ) ) { return $crm; }
	return $to;
}, 50, 3 );

/* 3. The workspace look, added to the CRM page's own HTML. */
function fcu_restyle( $html ) {
	if ( false === strpos( $html, 'FizurPro CRM' ) ) { return $html; }
	$html = str_replace( '</head>', '<style id="fcu">' . fcu_css() . fcu_sf_css() . '</style></head>', $html );
	$html = fcu_sf_markup( $html );
	if ( current_user_can( 'manage_options' ) ) {
		$html = preg_replace( '#(<details class="um">.*?</strong>)#s', '$1<a href="' . esc_url( admin_url() ) . '">WordPress admin</a>', $html, 1 );
	}
	return $html;
}

function fcu_css() {
	return <<<'CSS'
:root{--bg:#f3f3f3;--sf:#fff;--fld:#fff;--line:#e5e5e5;--line2:#c9c9c9;--tx:#181818;--mut:#444;--ac:#0176d3;--btn:#0176d3;--hdr:#fff;--sh:0 2px 2px rgba(0,0,0,.1)}
body{font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif}
html:not([data-theme="night"]) body{background:#f3f3f3 linear-gradient(180deg,#b0c4df 0,#d8e4f2 140px,#f3f3f3 320px) no-repeat}
h1{font-size:1.5rem;font-weight:700;letter-spacing:0}h2{font-size:1rem;font-weight:700;letter-spacing:0;margin-bottom:12px}
.main>.eyebrow{display:none}
.hdr{backdrop-filter:none;-webkit-backdrop-filter:none;border-bottom:3px solid #0176d3;box-shadow:0 2px 3px rgba(0,0,0,.1)}
html[data-theme="night"] .hdr{border-bottom-color:#22d3ee}
.in{height:56px;width:calc(100% - 32px);max-width:none}
.brand{font-size:1.1rem;letter-spacing:-.02em}.brand img{width:28px;height:28px}
.nav{align-self:stretch;gap:0;margin-right:auto;margin-left:12px;font-size:.92rem}
.nav a{display:flex;align-items:center;gap:8px;padding:0 12px;border-bottom:3px solid transparent;margin-bottom:-3px;color:#03234d}
html[data-theme="night"] .nav a{color:var(--tx)}
.nav a.on{border-bottom-color:#066afe;color:#0250d9}.nav a:hover{background:#f3f6fb;color:#0250d9}
html[data-theme="night"] .nav a:hover{background:var(--fld)}
.nav svg{display:block;flex:none;width:22px;height:22px;padding:3px;border-radius:6px;color:#fff;background:var(--ti);box-shadow:inset 0 -2px 0 rgba(0,0,0,.12)}
.nav a:nth-child(1){--ti:#0176d3}.nav a:nth-child(2){--ti:#f88962}.nav a:nth-child(3){--ti:#ff5d2d}.nav a:nth-child(4){--ti:#eb7092}.nav a:nth-child(5){--ti:#04844b}
.nav a.on b{font-weight:600}
.tt{min-height:32px;padding:0 12px;border-radius:4px;font-size:.84rem}
.av{width:32px;height:32px;font-size:.76rem}
.um>div{top:42px;border-radius:4px;padding:4px 0;box-shadow:0 2px 8px rgba(0,0,0,.16)}.um strong{padding:8px 16px}.um a{border-radius:0;padding:8px 16px}
.main{width:calc(100% - 32px);max-width:1440px;padding:20px 0 32px}
.top{background:var(--sf);border:1px solid var(--line);border-radius:4px;box-shadow:var(--sh);padding:14px 16px;margin-bottom:12px;align-items:center}
.top h1{font-size:1.25rem}
.btn{min-height:32px;padding:0 16px;border-radius:4px;font-weight:400;font-size:.9rem;color:#0176d3;border-color:#c9c9c9}
.btn:hover{transform:none;background:#f3f3f3;color:#014486;border-color:#c9c9c9}
.btn.pri{background:#0176d3;border-color:#0176d3}.btn.pri:hover{background:#014486;border-color:#014486;box-shadow:none}
html[data-theme="night"] .btn{color:var(--tx)}html[data-theme="night"] .btn:hover{background:var(--fld)}
.card,.stat,.col,.authbox,.kpis>div,.tip{border-radius:4px}
.card{padding:16px;margin-bottom:12px}
.stats{gap:12px;margin-bottom:12px}.stat{padding:14px 16px;box-shadow:var(--sh)}.stat small{font-family:inherit;font-size:.78rem;font-weight:400;line-height:1.4;letter-spacing:0;text-transform:none;color:var(--mut)}.stat b{font-size:1.6rem;font-weight:700;letter-spacing:0}
a.stat:hover{transform:none}
.cols{gap:12px}
.rt th{font:600 .76rem/1.4 inherit;letter-spacing:0;text-transform:none;padding:8px 12px;background:#fafaf9;color:#444}
html[data-theme="night"] .rt th{background:var(--bg);color:var(--mut)}
.rt td{padding:8px 12px;font-size:.9rem}.rt tbody tr:hover{background:#f3f6fb}
html[data-theme="night"] .rt tbody tr:hover{background:var(--fld)}
.who strong,.list strong{color:#0176d3;font-weight:400}html[data-theme="night"] .who strong,html[data-theme="night"] .list strong{color:var(--ac)}
input,select,textarea{min-height:36px;padding:6px 12px;border-radius:4px;font-size:.92rem}
.fg label{font-weight:400;color:var(--mut);font-size:.8rem}
.pill{border-radius:4px;font-weight:600}
.tabs{border-radius:4px;padding:2px}.tabs a{border-radius:4px;padding:5px 14px}
.pager a,.pager b{border-radius:4px;height:32px;min-width:32px}
.col{padding:10px;background:#fafaf9}html[data-theme="night"] .col{background:var(--sf)}
.kc{background:var(--sf);border-radius:4px;box-shadow:var(--sh)}.kc:hover{transform:none}
.note{border-radius:4px}
.foot{margin-top:20px}
@media(max-width:820px){
.in{height:52px;width:calc(100% - 24px)}.main{width:calc(100% - 24px);padding:12px 0 20px}
.hdr{border-bottom-width:2px}
.nav{margin:0;border-top:1px solid var(--line);box-shadow:0 -2px 6px rgba(0,0,0,.08)}
.nav a{border-bottom:0;margin:0;padding:6px 2px;color:var(--mut)}.nav a:hover{background:none}
.nav svg{width:24px;height:24px}.nav a.on{background:#eef4ff;color:#0250d9}
html[data-theme="night"] .nav a.on{background:var(--fld);color:var(--ac)}
.top{padding:12px}.top .btn.pri{width:100%}.top .acts{display:flex;gap:8px;width:100%}.top .acts .btn{flex:1;width:auto;text-align:center}.top>div:first-child{width:100%}
.card{border-radius:4px;padding:14px}.stats{gap:8px}.stat b{font-size:1.35rem}
input,select,textarea{font-size:16px}
}
CSS;
}

/* 4. Closer to Salesforce Lightning: global search, app bar, object icons, record path and highlights. */
function fcu_icon( $k ) {
	$p = array(
		'dashboard' => 'M3 3h8v10H3zM13 3h8v6h-8zM13 11h8v10h-8zM3 15h8v6H3z',
		'leads'     => 'M12 12a4 4 0 100-8 4 4 0 000 8zm-8 9a8 8 0 0116 0z',
		'board'     => 'M3 4h5v16H3zM10 4h5v10h-5zM17 4h4v13h-4z',
		'appts'     => 'M5 5h14v15H5zM5 9h14M9 3v4M15 3v4',
		'new'       => 'M12 5v14M5 12h14',
		'search'    => 'M11 18a7 7 0 100-14 7 7 0 000 14zM21 21l-5-5',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $p[ $k ] . '"/></svg>';
}

function fcu_sf_markup( $html ) {
	$crm  = class_exists( 'FPC_Portal' ) ? FPC_Portal::url() : home_url( '/crm/' );
	$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'dashboard';
	$q    = ( 'leads' === $view && isset( $_GET['s'] ) ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

	/* Global search in the header, like Salesforce's search bar. */
	$search = '<form class="gs" role="search" method="get" action="' . esc_url( $crm ) . '"><input type="hidden" name="view" value="leads">'
		. fcu_icon( 'search' ) . '<input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="Search leads..." aria-label="Search leads"></form>';
	$html = preg_replace( '#<nav class="nav"#', $search . '<nav class="nav"', $html, 1 );

	/* Object icon tile beside each page title. */
	$tiles = array( 'dashboard' => 'dashboard', 'leads' => 'leads', 'board' => 'board', 'appts' => 'appts', 'new' => 'leads' );
	if ( isset( $tiles[ $view ] ) ) {
		$html = preg_replace( '#<header class="top"><div>#', '<header class="top"><span class="oi oi-' . $view . '">' . fcu_icon( $tiles[ $view ] ) . '</span><div>', $html, 1 );
	}

	/* Lead record: path of stages and a highlights row, like a Salesforce lead page. */
	if ( 'lead' === $view && class_exists( 'FPC_Core' ) ) {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$l  = $id ? FPC_Core::get_lead( $id ) : null;
		if ( $l && FPC_Core::can_access_lead( $l ) ) {
			$st   = FPC_Core::statuses();
			$keys = array_keys( $st );
			$cur  = array_search( $l->status, $keys, true );
			$path = '<section class="card sfpath"><ol class="path">';
			foreach ( $keys as $i => $k ) {
				$cls  = $k === $l->status ? ( 'lost' === $k ? 'cur lost' : 'cur' ) : ( ( false !== $cur && $i < $cur && 'lost' !== $l->status ) ? 'done' : '' );
				$path .= '<li class="' . $cls . '"><button type="button" data-s="' . esc_attr( $k ) . '" title="' . esc_attr( $st[ $k ] ) . '"><span>' . esc_html( $st[ $k ] ) . '</span></button></li>';
			}
			$next  = ( false !== $cur && isset( $keys[ $cur + 1 ] ) && ! in_array( $l->status, array( 'won', 'lost' ), true ) && 'lost' !== $keys[ $cur + 1 ] ) ? $keys[ $cur + 1 ] : '';
			$path .= '</ol>' . ( $next ? '<button type="button" class="btn pri" data-s="' . esc_attr( $next ) . '">Mark as ' . esc_html( $st[ $next ] ) . '</button>' : '' ) . '</section>';

			$owner = $l->assigned_user ? get_userdata( (int) $l->assigned_user ) : null;
			$hl    = array(
				'Business' => $l->business ?? '',
				'Phone'    => $l->phone ?? '',
				'Email'    => $l->email ?? '',
				'Source'   => $l->source ?? '',
				'Owner'    => $owner ? $owner->display_name : 'Unassigned',
			);
			$row = '<dl class="hl">';
			foreach ( $hl as $k => $v ) { $row .= '<div><dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( '' !== (string) $v ? $v : '-' ) . '</dd></div>'; }
			$row .= '</dl>';

			$html = preg_replace( '#(<header class="top"><div class="who big">.*?</header>)#s', '<div class="rec">$1' . $row . '</div>' . $path, $html, 1 );
			$js   = "document.addEventListener('click',function(e){var b=e.target.closest('[data-s]');if(!b||!b.closest('.sfpath'))return;var a=document.querySelector('input[name=action][value=fpc_save_lead]');if(!a)return;var f=a.form,s=f.querySelector('select[name=status]');if(!s)return;s.value=b.getAttribute('data-s');b.disabled=true;f.requestSubmit?f.requestSubmit():f.submit();});";
			$html = str_replace( '</body>', '<script id="fcu-path">' . $js . '</script></body>', $html );
		}
	}
	return $html;
}

function fcu_sf_css() {
	return <<<'CSS'
.gs{position:relative;display:flex;align-items:center}
.gs svg{position:absolute;left:10px;width:16px;height:16px;color:#747474;pointer-events:none}
.gs input{width:100%;min-height:32px;padding:4px 12px 4px 34px;border:1px solid #c9c9c9;border-radius:4px;background:var(--fld);font-size:.88rem}
.gs input:focus{border-color:#0176d3;box-shadow:0 0 3px #0176d3;outline:0}
.oi{display:inline-flex;align-items:center;justify-content:center;flex:none;width:32px;height:32px;border-radius:4px;color:#fff;background:#0176d3;margin-right:12px}
.oi svg{width:20px;height:20px}
.oi-dashboard{background:#ef6e64}.oi-leads,.oi-new{background:#f88962}.oi-board{background:#fcb95b}.oi-appts{background:#cb65ff}
.top{justify-content:flex-start}.top>div:first-of-type{margin-right:auto}
.top h1{font-size:1.15rem;line-height:1.25}.top .mut{font-size:.8rem;margin:0}
.who.big .av{border-radius:4px;background:#f88962;color:#fff;width:40px;height:40px;font-size:.85rem}
.who.big h1::before{content:"Lead";display:block;font-size:.78rem;font-weight:400;color:var(--mut)}
.rec{background:var(--sf);border:1px solid var(--line);border-radius:4px;box-shadow:var(--sh);margin-bottom:12px}
.rec .top{border:0;box-shadow:none;margin:0;border-radius:4px 4px 0 0}
.hl{display:flex;flex-wrap:wrap;gap:8px 32px;margin:0;padding:10px 16px 14px;border-top:1px solid var(--line);background:#fafaf9;border-radius:0 0 4px 4px}
html[data-theme="night"] .hl{background:var(--sf)}
.hl div{min-width:0}.hl dt{font-size:.75rem;color:var(--mut)}.hl dd{margin:0;font-size:.88rem;overflow-wrap:anywhere}
.sfpath{display:flex;gap:12px;align-items:center;padding:12px 16px}
.path{display:flex;flex:1;min-width:0;margin:0;padding:0;list-style:none}
.path li{flex:1;min-width:0;margin-right:-2px}
.path button{position:relative;width:100%;height:32px;border:0;padding:0 18px 0 22px;background:#ecebea;color:#181818;font:inherit;font-size:.84rem;cursor:pointer;clip-path:polygon(0 0,calc(100% - 12px) 0,100% 50%,calc(100% - 12px) 100%,0 100%,12px 50%)}
.path li:first-child button{clip-path:polygon(0 0,calc(100% - 12px) 0,100% 50%,calc(100% - 12px) 100%,0 100%);border-radius:16px 0 0 16px;padding-left:16px}
.path li:last-child button{clip-path:polygon(0 0,100% 0,100% 100%,0 100%,12px 50%);border-radius:0 16px 16px 0}
.path button span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.path button:hover{background:#dddbda}
.path .done button{background:#3ba755;color:#fff}.path .done button:hover{background:#2e844a}
.path .cur button{background:#014486;color:#fff;font-weight:600}
.path .cur.lost button{background:#ba0517}
html[data-theme="night"] .path button{background:var(--fld);color:var(--tx)}
.rt{border-collapse:collapse}
.rt th{font-family:inherit;letter-spacing:0;text-transform:none;background:#f3f3f3;font-weight:400;font-size:.78rem;color:#444;border-bottom:1px solid var(--line2);border-right:1px solid var(--line);white-space:nowrap}
.rt th:last-child{border-right:0}
.rt td{border-bottom:1px solid var(--line)}
.rt tbody tr:hover{background:#f3f3f3}
.card>h2,.card>.top h2{font-size:.95rem}
.col{border-top:3px solid #0176d3}
@media(min-width:821px){
.hdr .in{display:grid;grid-template-columns:minmax(150px,1fr) minmax(240px,560px) minmax(150px,1fr);grid-template-rows:52px 40px;height:auto;min-height:0;padding:0;row-gap:0;align-items:center;column-gap:16px}
.hdr .brand{grid-column:1;grid-row:1}
.hdr .gs{grid-column:2;grid-row:1}
.hdr .ha{grid-column:3;grid-row:1;justify-self:end}
.hdr .nav{grid-column:1/-1;grid-row:2;align-self:stretch;margin:0 -16px;padding:0 16px;border-top:1px solid var(--line);display:flex;align-items:stretch}
.hdr .nav::before{content:"CRM";display:flex;align-items:center;padding:0 20px 0 30px;margin-right:4px;font-size:1.05rem;font-weight:700;color:var(--tx);background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 18 18' fill='%23706e6b'%3E%3Ccircle cx='3' cy='3' r='2'/%3E%3Ccircle cx='9' cy='3' r='2'/%3E%3Ccircle cx='15' cy='3' r='2'/%3E%3Ccircle cx='3' cy='9' r='2'/%3E%3Ccircle cx='9' cy='9' r='2'/%3E%3Ccircle cx='15' cy='9' r='2'/%3E%3Ccircle cx='3' cy='15' r='2'/%3E%3Ccircle cx='9' cy='15' r='2'/%3E%3Ccircle cx='15' cy='15' r='2'/%3E%3C/svg%3E") left center/18px no-repeat}
.hdr .nav svg{display:none}
.hdr .nav a{padding:0 14px;color:#181818;font-size:.88rem}
.hdr .nav a.on{border-bottom-color:#0176d3;color:#181818;background:rgba(1,118,211,.06)}
.hdr .nav a.on b{font-weight:700}
html[data-theme="night"] .hdr .nav a,html[data-theme="night"] .hdr .nav a.on{color:var(--tx)}
.top .acts{display:flex;gap:0}
.top .acts>.btn,.top .acts>form .btn{border-radius:0;margin-left:-1px}
.top .acts>:first-child,.top .acts>:first-child .btn{border-radius:4px 0 0 4px;margin-left:0}
.top .acts>:last-child,.top .acts>:last-child .btn{border-radius:0 4px 4px 0}
.top .acts>:only-child,.top .acts>:only-child .btn{border-radius:4px}
}
@media(max-width:820px){
.hdr .in{flex-wrap:wrap;height:auto;padding:8px 0;row-gap:8px}
.hdr .gs{order:3;flex:1 0 100%}
.oi{width:28px;height:28px;margin-right:10px}
.sfpath{flex-direction:column;align-items:stretch;padding:10px}
.path{overflow-x:auto;scrollbar-width:none}.path::-webkit-scrollbar{display:none}.path li{flex:0 0 auto}.path button{min-width:96px}
.hl{gap:6px 20px}
.rec .top{flex-wrap:wrap}
}
CSS;
}

