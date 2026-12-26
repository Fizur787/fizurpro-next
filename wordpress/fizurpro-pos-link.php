<?php
/**
 * Plugin Name: FizurPro POS link
 * Description: Keeps the stock of linked WooCommerce products in step with FizurPro POS and saves new POS customers as CRM leads. Only products with the meta _fzpos_link are touched.
 * Version: 1.2.1
 * Author: FizurPro
 *
 * Install as a must-use plugin: wp-content/mu-plugins/fizurpro-pos-link.php
 * Options: fzpos_show_stock (1 = shoppers see "8 in stock" on linked products), fzpos_url (https://pos.example.com/api/fizursync), fzpos_secret (same as FIZURSYNC_SECRET).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fzpos_sign( $time, $body ) { return hash_hmac( 'sha256', $time . '.' . $body, (string) get_option( 'fzpos_secret' ) ); }

function fzpos_allowed( WP_REST_Request $r ) {
	do_action( 'litespeed_control_set_nocache', 'FizurPro POS link' ); // a cached answer would be old, and would skip this check
	if ( ! headers_sent() ) { header( 'X-LiteSpeed-Cache-Control: no-cache' ); header( 'Cache-Control: no-store, private' ); }
	$t = (string) $r->get_header( 'x_fz_time' );
	return strlen( (string) get_option( 'fzpos_secret' ) ) >= 32 && ctype_digit( $t ) && abs( time() - (int) $t ) <= 300
		&& hash_equals( fzpos_sign( $t, (string) $r->get_body() ), (string) $r->get_header( 'x_fz_signature' ) );
}

/** True the first time an event is seen. add_option is a single INSERT on a unique name, so it cannot run twice. */
function fzpos_first_time( $id ) { return add_option( 'fzpos_ev_' . md5( $id ), time(), '', false ); }

add_action( 'rest_api_init', function () {
	$ns = 'fizurpro-pos/v1';
	register_rest_route( $ns, '/products', array( 'methods' => 'GET', 'permission_callback' => 'fzpos_allowed', 'callback' => 'fzpos_products' ) );
	register_rest_route( $ns, '/stock', array( 'methods' => 'POST', 'permission_callback' => 'fzpos_allowed', 'callback' => 'fzpos_stock' ) );
	register_rest_route( $ns, '/customer', array( 'methods' => 'POST', 'permission_callback' => 'fzpos_allowed', 'callback' => 'fzpos_customer' ) );
} );

function fzpos_products() {
	$out = array();
	foreach ( wc_get_products( array( 'limit' => 200, 'status' => 'publish', 'type' => array( 'simple', 'variation' ), 'meta_key' => '_fzpos_link', 'meta_value' => '1' ) ) as $p ) { // phpcs:ignore
		if ( ! $p->get_sku() || ! $p->managing_stock() ) { continue; }
		$parent = $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : null; // a size or colour of a product
		if ( $p->is_type( 'variation' ) && ( ! $parent || 'publish' !== $parent->get_status() ) ) { continue; }
		$option = $parent ? html_entity_decode( wp_strip_all_tags( wc_get_formatted_variation( $p, true, false ) ) ) : '';
		$terms  = wp_get_post_terms( $parent ? $parent->get_id() : $p->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		$out[] = array(
			'sku' => $p->get_sku(), 'barcode' => (string) ( ( method_exists( $p, 'get_global_unique_id' ) ? $p->get_global_unique_id() : '' ) ?: $p->get_meta( '_ks_barcode' ) ), 'name' => $parent ? trim( $parent->get_name() . ' ' . $option ) : $p->get_name(), 'group' => $parent ? $parent->get_name() : '', 'price' => (float) $p->get_price(), 'quantity' => max( 0, (float) $p->get_stock_quantity() ),
			'category' => is_array( $terms ) && $terms ? html_entity_decode( $terms[0] ) : 'Shop',
			'image' => $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'medium' ) : '',
		);
	}
	return new WP_REST_Response( array( 'ok' => true, 'products' => $out ) );
}

function fzpos_stock( WP_REST_Request $r ) {
	$id     = (string) $r->get_param( 'event_id' );
	$change = $r->get_param( 'change' );
	$pid    = wc_get_product_id_by_sku( (string) $r->get_param( 'sku' ) );
	if ( '' === $id || ! is_numeric( $change ) || abs( $change ) > 100000 ) { return new WP_REST_Response( array( 'ok' => false, 'error' => 'Bad request' ), 422 ); }
	$p = $pid ? wc_get_product( $pid ) : null;
	if ( ! $p || '1' !== $p->get_meta( '_fzpos_link' ) ) { return new WP_REST_Response( array( 'ok' => true, 'skipped' => 'not linked' ) ); } // POS-only product
	if ( ! fzpos_first_time( $id ) ) { return new WP_REST_Response( array( 'ok' => true, 'duplicate' => true ) ); }
	$GLOBALS['fzpos_muted'] = true;
	$new = wc_update_product_stock( $p, abs( (float) $change ), $change < 0 ? 'decrease' : 'increase' );
	$GLOBALS['fzpos_muted'] = false;
	if ( false === $new || is_wp_error( $new ) ) {
		delete_option( 'fzpos_ev_' . md5( $id ) );
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Stock not changed' ), 500 );
	}
	return new WP_REST_Response( array( 'ok' => true, 'quantity' => (float) $new ) );
}

function fzpos_customer( WP_REST_Request $r ) {
	global $wpdb;
	$t = $wpdb->prefix . 'fizurpro_leads';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) !== $t ) { return new WP_REST_Response( array( 'ok' => false, 'error' => 'CRM not found' ), 500 ); }
	$email = sanitize_email( (string) $r->get_param( 'email' ) );
	$phone = mb_substr( sanitize_text_field( (string) $r->get_param( 'phone' ) ), 0, 40 );
	if ( ! $email && ! $phone ) { return new WP_REST_Response( array( 'ok' => true, 'skipped' => 'no contact' ) ); }
	$col = $email ? 'email' : 'phone';
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$t` WHERE `$col` = %s LIMIT 1", $email ? $email : $phone ) ) ) { return new WP_REST_Response( array( 'ok' => true, 'exists' => true ) ); } // phpcs:ignore
	$now = current_time( 'mysql' );
	$row = array(
		'name' => mb_substr( sanitize_text_field( (string) $r->get_param( 'name' ) ), 0, 120 ), 'email' => $email, 'phone' => $phone, 'business' => '',
		'service' => 'POS customer', 'source' => 'FizurPro POS', 'status' => 'new', 'assigned_user' => 0, 'message' => 'Added at the till in FizurPro POS.', 'created_at' => $now, 'updated_at' => $now,
	);
	$ok = $wpdb->insert( $t, array_intersect_key( $row, array_flip( $wpdb->get_col( "SHOW COLUMNS FROM `$t`" ) ) ) ); // phpcs:ignore
	return new WP_REST_Response( array( 'ok' => (bool) $ok ), $ok ? 200 : 500 );
}

/**
 * Shop -> POS. WooCommerce reports the new quantity, not the change, so the last known quantity is kept in _fzpos_qty.
 */
function fzpos_stock_changed( $p ) {
	if ( '1' !== (string) get_post_meta( $p->get_id(), '_fzpos_link', true ) ) { return; }
	$now = (float) $p->get_stock_quantity();
	$old = get_post_meta( $p->get_id(), '_fzpos_qty', true );
	update_post_meta( $p->get_id(), '_fzpos_qty', $now );
	if ( ! empty( $GLOBALS['fzpos_muted'] ) || '' === $old || (float) $old === $now ) { return; }
	fzpos_queue( array( 'event_id' => 'shop-' . wp_generate_uuid4(), 'sku' => $p->get_sku(), 'change' => $now - (float) $old, 'reason' => 'shop' ) );
}
add_action( 'woocommerce_product_set_stock', 'fzpos_stock_changed' );
add_action( 'woocommerce_variation_set_stock', 'fzpos_stock_changed' ); // sizes and colours

/**
 * Links a product, or every size and colour of it, to the POS: wp eval 'print_r( fzpos_link( 130 ) );'
 * Then run "php artisan fizursync:import" on the POS. Items without a SKU or a tracked stock number are left out.
 */
function fzpos_link( $id ) {
	$p    = wc_get_product( $id );
	$done = array( 'linked' => array(), 'left_out' => array() );
	foreach ( $p && $p->is_type( 'variable' ) ? array_map( 'wc_get_product', $p->get_children() ) : array( $p ) as $item ) {
		if ( ! $item ) { continue; }
		if ( ! $item->get_sku( 'edit' ) || true !== $item->get_manage_stock() ) { $done['left_out'][] = $item->get_id(); continue; }
		update_post_meta( $item->get_id(), '_fzpos_qty', (float) $item->get_stock_quantity() );
		update_post_meta( $item->get_id(), '_fzpos_link', '1' );
		$done['linked'][ $item->get_sku() ] = $item->get_stock_quantity();
	}
	return $done;
}

function fzpos_queue( $msg ) {
	if ( empty( $GLOBALS['fzpos_out'] ) ) { add_action( 'shutdown', 'fzpos_send_all', 100 ); }
	$GLOBALS['fzpos_out'][] = $msg;
}

function fzpos_send_all() {
	$out = $GLOBALS['fzpos_out'] ?? array();
	$GLOBALS['fzpos_out'] = array();
	if ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } elseif ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); }
	foreach ( $out as $m ) { fzpos_send( $m, 0 ); }
}

/** Sends one change. A failed one is tried again after 1, 2, 4 ... minutes, up to 10 times; the POS ignores repeats. */
function fzpos_send( $msg, $tries = 0 ) {
	$body = wp_json_encode( $msg );
	$time = (string) time();
	$res  = wp_remote_post( rtrim( (string) get_option( 'fzpos_url' ), '/' ) . '/stock', array(
		'timeout' => 12, 'body' => $body,
		'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json', 'X-FZ-Time' => $time, 'X-FZ-Signature' => fzpos_sign( $time, $body ) ),
	) );
	$ok = ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res );
	if ( ! $ok && $tries < 10 && function_exists( 'as_schedule_single_action' ) ) {
		as_schedule_single_action( time() + 60 * pow( 2, $tries ), 'fzpos_retry', array( $msg, $tries + 1 ), 'fizurpro-pos' );
	}
	return $ok;
}
add_action( 'fzpos_retry', 'fzpos_send', 10, 2 );

/** For testing: show the stock number on linked products, even where the shop's design hides it. */
add_filter( 'woocommerce_get_stock_html', function ( $html, $p = null ) {
	if ( ! get_option( 'fzpos_show_stock' ) || ! $p instanceof WC_Product || '1' !== (string) $p->get_meta( '_fzpos_link' ) || ! $p->is_in_stock() || ! $p->managing_stock() ) { return $html; }
	return '<p class="stock in-stock fzpos-stock" style="font-weight:700">' . esc_html( wc_stock_amount( $p->get_stock_quantity() ) . ' in stock' ) . '</p>';
}, 99, 2 );
