<?php
/**
 * Plugin Name: FizurPro sign-in look
 * Description: Gives the WordPress sign-in, forgot-password and set-password screens the FizurPro look.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) { exit; }

add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return 'FizurPro'; });
add_filter('login_title', function ($t) { return str_replace('WordPress', 'FizurPro', $t); });

add_action('login_enqueue_scripts', function () { ?>
<style>
body.login{background:#0b1018;color:#e8edf3;font-family:Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif}
.login h1 a{background:none!important;width:auto!important;height:auto!important;text-indent:0!important;font-size:30px;font-weight:800;letter-spacing:-.5px;color:#fff!important;text-decoration:none;line-height:1.2;outline:0;box-shadow:none}
.login h1 a::after{content:".";color:#1dbf73}
.login form,.login #login_error,.login .message,.login .notice,.login .success{background:#121a26!important;border:1px solid #223047!important;border-radius:14px!important;box-shadow:none!important;color:#e8edf3}
.login .message,.login .notice,.login .success{border-left:4px solid #1dbf73!important}
.login #login_error{border-left:4px solid #e5484d!important}
.login label{color:#c9d3df}
.login input[type=text],.login input[type=password],.login input[type=email]{background:#0b1018!important;border:1px solid #2a3a54!important;color:#fff!important;border-radius:10px!important}
.login input:focus{border-color:#1dbf73!important;box-shadow:0 0 0 1px #1dbf73!important}
.wp-core-ui .button-primary{background:#1dbf73!important;border-color:#1dbf73!important;color:#04110a!important;border-radius:10px!important;font-weight:700;text-shadow:none!important;box-shadow:none!important}
.wp-core-ui .button-primary:hover{background:#19a864!important;border-color:#19a864!important}
.login .button.wp-hide-pw .dashicons{color:#9fb0c3}
.login #nav a,.login #backtoblog a,.login .privacy-policy-page-link a,.login a{color:#7fd9ad!important}
.login #nav a:hover,.login #backtoblog a:hover{color:#1dbf73!important}
.login .language-switcher{display:none}
.login .indicator-hint,.login .description{color:#9fb0c3}
</style>
<?php });
