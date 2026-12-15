<?php
/**
 * Plugin Name: FizurPro Front-End Switch
 * Description: Serves the Next.js static front end (a folder inside the WordPress root) at the site root, while WordPress keeps wp-admin, the REST API, forms, the CRM and anything the front end does not have. Adds one marked block to the top of .htaccess and keeps a copy of the original file. Set FZS_STATE to 'off' to remove the block again.
 * Version: 1.0.0
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-front-switch.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 'on' adds the rules, 'off' removes them. */
const FZS_STATE = 'on';
/** Folder inside the WordPress root that holds the static front end. */
const FZS_FOLDER = 'fp-front';
/** While set, only visitors with this cookie (=1) see the new front end. Empty string = everyone. */
const FZS_TEST_COOKIE = '';
/** Old addresses that moved: old path (no slashes) => new path. */
const FZS_REDIRECTS = array(
	'ai-automation' => '/services/ai-workflow-automation/',
	'blog'          => '/insights/',
	'category/blog' => '/insights/',
);

function fzs_rules() {
	$dir = rtrim( ABSPATH, '/' ) . '/' . FZS_FOLDER;
	$f   = preg_quote( FZS_FOLDER, '/' );
	$host = preg_quote( preg_replace( '/^www\\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '/' );
	$skip = 'RewriteCond %{HTTP_HOST} ^(www\\.)?' . $host . '$ [NC]' . "\n" . 'RewriteCond %{REQUEST_URI} !^/(' . $f . '|wp-admin|wp-json|wp-content|wp-includes)/';
	if ( '' !== FZS_TEST_COOKIE ) {
		$skip .= "\n" . 'RewriteCond %{HTTP_COOKIE} (^|;\\s*)' . FZS_TEST_COOKIE . '=1';
	}
	$lines = array(
		'# BEGIN FizurPro Next',
		'<IfModule mod_rewrite.c>',
		'RewriteEngine On',
		// Direct visits to the folder go to the clean address.
		'RewriteCond %{THE_REQUEST} \s/' . $f . '/([^\s?]*)',
		'RewriteRule ^' . $f . '/ /%1 [R=301,L]',
	);
	foreach ( FZS_REDIRECTS as $old => $new ) {
		$lines[] = 'RewriteRule ^' . preg_quote( $old, '/' ) . '/?$ ' . $new . ' [R=301,L]';
	}
	$lines = array_merge( $lines, array(
		// Pages: /about/ -> /next/about/index.html when the front end has that page.
		'RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$',
		$skip,
		'RewriteCond %{QUERY_STRING} !(^|&)(p|page_id|s|preview|preview_id)=',
		'RewriteCond ' . $dir . '%{REQUEST_URI}index.html -f',
		'RewriteRule ^ /' . FZS_FOLDER . '%{REQUEST_URI}index.html [L]',
		// Files: scripts, styles, images, robots.txt, sitemap.xml.
		'RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$',
		$skip,
		'RewriteCond %{REQUEST_URI} !/$',
		'RewriteCond ' . $dir . '%{REQUEST_URI} -f',
		'RewriteRule ^ /' . FZS_FOLDER . '%{REQUEST_URI} [L]',
		'</IfModule>',
		'# END FizurPro Next',
	) );
	return implode( "\n", $lines ) . "\n";
}

function fzs_sync() {
	$file = ABSPATH . '.htaccess';
	if ( ! is_file( $file ) || ! is_writable( $file ) ) {
		return;
	}
	$cur  = (string) file_get_contents( $file );
	$has  = false !== strpos( $cur, '# BEGIN FizurPro Next' );
	$want = ( 'on' === FZS_STATE ) && is_file( ABSPATH . FZS_FOLDER . '/index.html' );
	if ( $want === $has && ( ! $want || false !== strpos( $cur, fzs_rules() ) ) ) {
		return;
	}
	if ( get_transient( 'fzs_lock' ) ) {
		return;
	}
	set_transient( 'fzs_lock', 1, 30 );
	$clean = preg_replace( '/# BEGIN FizurPro Next.*?# END FizurPro Next\n?/s', '', $cur );
	if ( $want && ! is_file( $file . '.fizurpro-bak' ) ) {
		copy( $file, $file . '.fizurpro-bak' );
	}
	file_put_contents( $file, $want ? fzs_rules() . "\n" . $clean : $clean, LOCK_EX );
	delete_transient( 'fzs_lock' );
}
add_action( 'init', 'fzs_sync', 1 );

/** Visit any WordPress address with ?fzs_test=1 (or 0) to see the new front end during the test. */
add_action( 'init', function () {
	if ( '' !== FZS_TEST_COOKIE && isset( $_GET['fzs_test'] ) ) {
		$on = '1' === $_GET['fzs_test'];
		setcookie( FZS_TEST_COOKIE, $on ? '1' : '', $on ? time() + DAY_IN_SECONDS : time() - 3600, '/', '', true, true );
	}
}, 2 );

/** Read-only status for checking the switch. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'fizurpro-headless/v1', '/switch-status', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$ht = (string) @file_get_contents( ABSPATH . '.htaccess' );
			return array(
				'state'        => FZS_STATE,
				'test_cookie'  => FZS_TEST_COOKIE,
				'folder_ready' => is_file( ABSPATH . FZS_FOLDER . '/index.html' ),
				'block'        => false !== strpos( $ht, '# BEGIN FizurPro Next' ),
				'block_first'  => 0 === strpos( ltrim( $ht ), '# BEGIN FizurPro Next' ),
				'backup'       => is_file( ABSPATH . '.htaccess.fizurpro-bak' ),
				'writable'     => is_writable( ABSPATH . '.htaccess' ),
			);
		},
	) );
} );
