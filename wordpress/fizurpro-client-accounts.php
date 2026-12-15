<?php
/**
 * Plugin Name: FizurPro client accounts
 * Description: When a CRM lead is marked Won, creates a WordPress account for that client and emails them a link to set a password. Leads already Won when this was installed are skipped.
 * Version: 1.2.0
 */
if (!defined('ABSPATH')) { exit; }

const FZC_DONE = 'fzc_won_done';      // lead ids already handled
const FZC_BASE = 'fzc_won_baseline';  // set once at install

function fzc_table($t) { global $wpdb; return $wpdb->prefix . 'fizurpro_' . $t; }

function fzc_log($lead_id, $text) {
    if (class_exists('FPC_Core') && method_exists('FPC_Core', 'log')) {
        FPC_Core::log($lead_id, 'account', $text, get_current_user_id());
        return;
    }
    global $wpdb;
    $wpdb->insert(fzc_table('activities'), array(
        'lead_id' => $lead_id, 'user_id' => get_current_user_id(),
        'activity_type' => 'account', 'description' => $text,
        'created_at' => current_time('mysql'),
    ));
}

function fzc_run() {
    global $wpdb;
    $L = fzc_table('leads');
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $L)) !== $L) { return; }
    if (get_transient('fzc_lock')) { return; }
    set_transient('fzc_lock', 1, 60);

    $won = $wpdb->get_results("SELECT id, name, email FROM {$L} WHERE status = 'won' ORDER BY id ASC");
    $ids = array_map('intval', wp_list_pluck($won, 'id'));

    // First run: remember who was already Won so they are not emailed.
    if (get_option(FZC_BASE, null) === null) {
        add_option(FZC_BASE, $ids, '', 'no');
        add_option(FZC_DONE, $ids, '', 'no');
        delete_transient('fzc_lock');
        return;
    }

    $done = array_map('intval', (array) get_option(FZC_DONE, array()));
    $n = 0;
    foreach ($won as $lead) {
        $id = (int) $lead->id;
        if (in_array($id, $done, true) || $n >= 10) { continue; }
        $n++;
        $done[] = $id;
        update_option(FZC_DONE, $done, 'no');

        $email = sanitize_email($lead->email);
        if (!is_email($email)) { fzc_log($id, 'No client account created: the lead has no valid email.'); continue; }
        if ($uid = email_exists($email)) { fzc_log($id, 'Client already has an account (user #' . $uid . '). No email sent.'); continue; }

        $base = sanitize_user(strstr($email, '@', true), true);
        if ($base === '') { $base = 'client'; }
        $login = $base; $i = 2;
        while (username_exists($login)) { $login = $base . $i++; }

        $name = trim((string) $lead->name);
        $parts = preg_split('/\s+/', $name, 2);
        $uid = wp_insert_user(array(
            'user_login'   => $login,
            'user_email'   => $email,
            'user_pass'    => wp_generate_password(24, true, true),
            'display_name' => $name !== '' ? $name : $login,
            'first_name'   => $parts[0] ?? '',
            'last_name'    => $parts[1] ?? '',
            'role'         => 'subscriber',
        ));
        if (is_wp_error($uid)) { fzc_log($id, 'Could not create client account: ' . $uid->get_error_message()); continue; }
        update_user_meta($uid, 'fizurpro_lead_id', $id);
        wp_new_user_notification($uid, null, 'user');
        fzc_log($id, 'Client account created (' . $login . ') and a set-password email sent to ' . $email . '.');
    }
    delete_transient('fzc_lock');
}

// Run right after a CRM user's request (e.g. marking a lead Won)...
add_action('shutdown', function () {
    if (is_user_logged_in() && (current_user_can('fpc_access_crm') || current_user_can('manage_options'))) { fzc_run(); }
});
// ...and every 5 minutes for leads changed any other way.
add_filter('cron_schedules', function ($s) { $s['fzc_5min'] = array('interval' => 300, 'display' => 'Every 5 minutes'); return $s; });
add_action('fzc_cron', 'fzc_run');
add_action('init', function () { if (get_option(FZC_BASE, null) === null) { fzc_run(); } if (!wp_next_scheduled('fzc_cron')) { wp_schedule_event(time() + 60, 'fzc_5min', 'fzc_cron'); } });

// Clear HTML welcome email with a "Set your password" button (the plain WordPress
// email can lose its password link in some mail apps).
add_filter('wp_new_user_notification_email', function ($mail, $user) {
    if (!get_user_meta($user->ID, 'fizurpro_lead_id', true)) { return $mail; }
    if (!preg_match('#https?://\S*action=rp\S*#', $mail['message'], $m)) { return $mail; }
    $url   = esc_url(rtrim($m[0], '>'));
    $name  = esc_html($user->first_name !== '' ? $user->first_name : $user->display_name);
    $login = esc_html($user->user_login);
    $sign  = esc_url(home_url('/account/'));
    $mail['subject'] = 'Your FizurPro client account is ready';
    $mail['headers'] = array('Content-Type: text/html; charset=UTF-8');
    $mail['message'] = '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#111;max-width:560px">'
        . '<p>Hi ' . $name . ',</p>'
        . '<p>Your FizurPro client account is ready. Your username is <strong>' . $login . '</strong>.</p>'
        . '<p>Please choose your password using the button below:</p>'
        . '<p><a href="' . $url . '" style="display:inline-block;background:#1dbf73;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:bold">Set your password</a></p>'
        . '<p style="font-size:13px;color:#555">If the button does not work, copy this link into your browser:<br><a href="' . $url . '">' . $url . '</a></p>'
        . '<p>After that, sign in any time at <a href="' . $sign . '">' . $sign . '</a>.</p>'
        . '<p>Thanks,<br>FizurPro</p></div>';
    return $mail;
}, 10, 2);

// One-time self-test requested by the owner on 2026-12-15: add a test lead for
// aipro@fizur.tech, mark it Won, and let the normal flow create the account.
add_action('init', function () {
    if (get_option('fzc_selftest_1')) { return; }
    update_option('fzc_selftest_1', 1, 'no');
    global $wpdb;
    $L = fzc_table('leads'); $now = current_time('mysql');
    $wpdb->insert($L, array(
        'name' => 'Account test (delete me)', 'email' => 'aipro@fizur.tech', 'phone' => '',
        'business' => 'FizurPro test', 'service' => 'Test', 'source' => 'Test', 'status' => 'new',
        'assigned_user' => 0, 'message' => 'Test lead for the client-account email.',
        'created_at' => $now, 'updated_at' => $now,
    ));
    $id = (int) $wpdb->insert_id;
    if (!$id) { update_option('fzc_selftest_result', 'insert failed: ' . $wpdb->last_error, 'no'); return; }
    fzc_log($id, 'Test lead added to check the client-account email.');
    $wpdb->update($L, array('status' => 'won', 'updated_at' => current_time('mysql')), array('id' => $id));
    fzc_log($id, 'Status: New → Won (test).');
    delete_transient('fzc_lock');
    fzc_run();
    update_option('fzc_selftest_result', 'lead ' . $id . ', user ' . (int) email_exists('aipro@fizur.tech'), 'no');
}, 30);
