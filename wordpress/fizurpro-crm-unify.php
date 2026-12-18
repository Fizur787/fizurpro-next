<?php
/**
 * Plugin Name: FizurPro CRM: one log-in and the new look
 * Description: Joins the team CRM at /crm/ with the FizurPro log-in page (/account/) and gives it the same Salesforce-style look as the customer CRM app (/workspace/). /crm/ no longer shows its own sign-in form: signed-out visitors go to the log-in page and come straight back to the CRM page they asked for. Team members who log in at /account/ land in /crm/. No data, table or handler is changed.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-crm-unify.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FCU_COOKIE = 'fcu_back';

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
	if ( fcu_can_crm() ) { ob_start( 'fcu_restyle' ); }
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
	$html = str_replace( '</head>', '<style id="fcu">' . fcu_css() . '</style></head>', $html );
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
