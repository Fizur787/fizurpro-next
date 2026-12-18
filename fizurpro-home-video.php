<?php
/**
 * Homepage CRM video: a YouTube link set in wp-admin (Settings > Homepage CRM video)
 * and read by the homepage's "FizurPro CRM" section through
 * GET /wp-json/fizurpro-headless/v1/home-video. Only the 11-character video id is stored.
 * Loaded by fizurpro-workspaces.php.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const FPHV_OPT = 'fizurpro_home_crm_video';

/** YouTube video id from a watch, youtu.be, shorts, embed or live link (or a bare id). */
function fphv_id( $url ) {
	$url = trim( (string) $url );
	if ( preg_match( '~^[A-Za-z0-9_-]{11}$~', $url ) ) { return $url; }
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m ) ) { return $m[1]; }
	return '';
}

// First video, given by Mostafizur on Dec 18: stored once, then wp-admin settings rule.
add_action( 'init', function () {
	if ( false === get_option( FPHV_OPT ) ) { add_option( FPHV_OPT, array( 'id' => 'SZMoaVwCiR4', 'title' => '' ) ); }
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/home-video', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$v = get_option( FPHV_OPT, array() );
			$r = new WP_REST_Response( array(
				'id'    => isset( $v['id'] ) ? (string) $v['id'] : '',
				'title' => isset( $v['title'] ) ? (string) $v['title'] : '',
			) );
			// Never let page or CDN caches hold an old link: a new one shows at once.
			do_action( 'litespeed_control_set_nocache', 'fizurpro home video' );
			$r->header( 'Cache-Control', 'no-cache, max-age=0' );
			return $r;
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Homepage CRM video', 'Homepage CRM video', 'manage_options', 'fizurpro-home-video', 'fphv_page' );
} );

function fphv_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$msg = '';
	if ( isset( $_POST['fphv_save'] ) && check_admin_referer( 'fphv_save' ) ) {
		$raw   = isset( $_POST['fphv_url'] ) ? sanitize_text_field( wp_unslash( $_POST['fphv_url'] ) ) : '';
		$title = isset( $_POST['fphv_title'] ) ? sanitize_text_field( wp_unslash( $_POST['fphv_title'] ) ) : '';
		$id    = fphv_id( $raw );
		if ( '' !== $raw && '' === $id ) {
			$msg = '<div class="notice notice-error"><p>That doesn&rsquo;t look like a YouTube link. Paste a link like https://www.youtube.com/watch?v=&hellip; or https://youtu.be/&hellip;</p></div>';
		} else {
			update_option( FPHV_OPT, array( 'id' => $id, 'title' => mb_substr( $title, 0, 120 ) ), false );
			do_action( 'litespeed_purge_all' );
			$msg = '<div class="notice notice-success"><p>' . ( $id ? 'Saved. The homepage shows this video within a few minutes.' : 'Video removed. The homepage shows the CRM preview instead.' ) . '</p></div>';
		}
	}
	$v  = get_option( FPHV_OPT, array() );
	$id = isset( $v['id'] ) ? $v['id'] : '';
	echo '<div class="wrap"><h1>Homepage CRM video</h1>' . $msg;
	echo '<p>Paste a YouTube link. It plays in the <b>FizurPro CRM</b> section of the homepage. Leave it empty to show the CRM preview card instead.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'fphv_save' );
	echo '<table class="form-table"><tr><th><label for="fphv_url">YouTube link</label></th><td><input type="url" class="regular-text" id="fphv_url" name="fphv_url" placeholder="https://www.youtube.com/watch?v=..." value="' . esc_attr( $id ? 'https://www.youtube.com/watch?v=' . $id : '' ) . '"></td></tr>';
	echo '<tr><th><label for="fphv_title">Video title (optional)</label></th><td><input type="text" class="regular-text" id="fphv_title" name="fphv_title" maxlength="120" value="' . esc_attr( isset( $v['title'] ) ? $v['title'] : '' ) . '"><p class="description">Used for screen readers and as the caption under the video.</p></td></tr></table>';
	submit_button( 'Save video', 'primary', 'fphv_save' );
	echo '</form>';
	if ( $id ) {
		echo '<h2>Current video</h2><img src="' . esc_url( 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg' ) . '" width="320" alt="" style="border-radius:8px">';
	}
	echo '</div>';
}
