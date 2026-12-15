<?php
/**
 * Plugin Name: FizurPro client area
 * Description: Clients (subscribers) land on a FizurPro-styled page at /client/ after signing in, instead of the WordPress dashboard. Hides the admin bar and keeps them out of wp-admin.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) { exit; }

function fzp_is_client($user = null) {
    $user = $user ?: wp_get_current_user();
    return $user && $user->exists() && !user_can($user, 'edit_posts') && !user_can($user, 'fpc_access_crm');
}
function fzp_url() { return home_url('/client/'); }

// After sign-in, clients go to /client/.
add_filter('login_redirect', function ($to, $req, $user) {
    return (!is_wp_error($user) && fzp_is_client($user)) ? fzp_url() : $to;
}, 99, 3);

// No admin bar, no wp-admin for clients (AJAX and form posts still work).
add_filter('show_admin_bar', function ($show) { return fzp_is_client() ? false : $show; });
add_action('admin_init', function () {
    if (!fzp_is_client() || wp_doing_ajax()) { return; }
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'admin-post.php') { return; }
    wp_safe_redirect(fzp_url()); exit;
});

// The /client/ page.
add_action('template_redirect', function () {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path !== 'client') { return; }
    if (!is_user_logged_in()) { wp_safe_redirect(home_url('/account/')); exit; }
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
    nocache_headers();
    status_header(200);
    fzp_render(wp_get_current_user());
    exit;
});

function fzp_render($u) {
    global $wpdb;
    $name = $u->first_name !== '' ? $u->first_name : $u->display_name;
    $lead = null;
    $lid = (int) get_user_meta($u->ID, 'fizurpro_lead_id', true);
    $L = $wpdb->prefix . 'fizurpro_leads';
    if ($lid) { $lead = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$L} WHERE id = %d", $lid)); }
    if (!$lead) { $lead = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$L} WHERE email = %s ORDER BY id DESC LIMIT 1", $u->user_email)); }
    $status = $lead ? (class_exists('FPC_Core') && method_exists('FPC_Core', 'status_label') ? FPC_Core::status_label($lead->status) : ucfirst($lead->status)) : '';
    $owner = ($lead && $lead->assigned_user) ? get_the_author_meta('display_name', (int) $lead->assigned_user) : '';
    $lib = home_url('/library/fp-k7q2/');
    $h = 'esc_html';
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Your account | FizurPro</title>
<link rel="icon" href="<?php echo esc_url(home_url('/favicon.ico')); ?>">
<style>
*{box-sizing:border-box}body{margin:0;background:#0b1018;color:#e8edf3;font:16px/1.6 Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif}
a{color:#7fd9ad}a:hover{color:#1dbf73}
.top{display:flex;align-items:center;justify-content:space-between;max-width:1080px;margin:0 auto;padding:22px 20px}
.logo{font-size:24px;font-weight:800;color:#fff;text-decoration:none;letter-spacing:-.4px}.logo span{color:#1dbf73}
.top nav a{margin-left:18px;text-decoration:none;font-size:15px}
.wrap{max-width:1080px;margin:0 auto;padding:10px 20px 60px}
h1{font-size:34px;line-height:1.2;margin:18px 0 6px;color:#fff}.sub{color:#9fb0c3;margin:0 0 30px}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}@media(max-width:900px){.grid{grid-template-columns:1fr}}
.card{background:#121a26;border:1px solid #223047;border-radius:16px;padding:22px}
.card h2{font-size:13px;text-transform:uppercase;letter-spacing:.08em;color:#1dbf73;margin:0 0 12px}
.big{font-size:22px;font-weight:700;color:#fff;margin:0 0 6px}.muted{color:#9fb0c3;font-size:14px}
.card ul{list-style:none;padding:0;margin:0}.card li{padding:8px 0;border-top:1px solid #1c2738}.card li:first-child{border-top:0}
.btn{display:inline-block;background:#1dbf73;color:#04110a!important;font-weight:700;text-decoration:none;padding:11px 18px;border-radius:10px;margin-top:12px}
.btn.alt{background:transparent;color:#7fd9ad!important;border:1px solid #2a3a54;margin-left:6px}
</style></head><body>
<header class="top"><a class="logo" href="<?php echo esc_url(home_url('/')); ?>">FizurPro<span>.</span></a>
<nav><a href="<?php echo esc_url(home_url('/services/')); ?>">Services</a><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a><a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Sign out</a></nav></header>
<main class="wrap">
<h1>Welcome, <?php echo $h($name); ?></h1>
<p class="sub">This is your FizurPro client area.</p>
<div class="grid">
<section class="card"><h2>Your project</h2>
<?php if ($lead) : ?>
<p class="big"><?php echo $h($lead->service ?: 'FizurPro project'); ?></p>
<p class="muted">Status: <strong style="color:#fff"><?php echo $h($status); ?></strong><?php if ($owner) : ?><br>Your contact: <?php echo $h($owner); ?><?php endif; ?></p>
<?php else : ?>
<p class="muted">We'll show your project here once it's set up.</p>
<?php endif; ?>
<a class="btn" href="https://calendly.com/aiprofizur/consultation" target="_blank" rel="noopener">Book a call</a>
</section>
<section class="card"><h2>Free resources</h2><ul>
<li><a href="<?php echo esc_url($lib . 'n8n-lead-capture-workflow.json'); ?>" download>n8n lead capture workflow</a></li>
<li><a href="<?php echo esc_url($lib . 'ai-prompts-small-business.pdf'); ?>" target="_blank">30 AI prompts for small business</a></li>
<li><a href="<?php echo esc_url($lib . 'automation-readiness-checklist.pdf'); ?>" target="_blank">Automation readiness checklist</a></li>
</ul></section>
<section class="card"><h2>Your account</h2>
<p class="muted">Signed in as <?php echo $h($u->user_email); ?></p>
<p class="muted">Questions? Email <a href="mailto:aipro@fizur.tech">aipro@fizur.tech</a></p>
<a class="btn alt" style="margin-left:0" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Change password</a>
</section>
</div></main></body></html><?php
}
