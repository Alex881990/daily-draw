<?php
defined( 'ABSPATH' ) || exit;

function ldd_table() {
	global $wpdb;
	return $wpdb->prefix . 'ldd_draws';
}

function ldd_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = ldd_table();
	$charset = $wpdb->get_charset_collate();

	// UNIQUE (user_id, draw_date, seq): normaler Zug hat seq 0 -> nur einer pro Tag, auch bei gleichzeitigen Klicks.
	// Testzüge ("Nochmals ziehen") bekommen seq 1, 2, 3 ...
	dbDelta( "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		draw_date date NOT NULL,
		seq smallint(5) unsigned NOT NULL DEFAULT 0,
		card_key varchar(64) NOT NULL,
		rarity varchar(20) NOT NULL,
		prize_key varchar(20) DEFAULT NULL,
		coupon_code varchar(40) DEFAULT NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_day_seq (user_id, draw_date, seq),
		KEY draw_date (draw_date)
	) {$charset};" );

	// Alten Index aus Version 1.0.0 entfernen.
	$old = $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM {$table} WHERE Key_name = %s", 'user_day' ) );
	if ( $old ) {
		$wpdb->query( "ALTER TABLE {$table} DROP INDEX user_day" );
	}

	update_option( 'ldd_db_version', LDD_VERSION );
}

/**
 * Züge eines Kontos löschen, wenn das Konto gelöscht wird.
 */
add_action( 'delete_user', function ( $user_id ) {
	global $wpdb;
	$wpdb->delete( ldd_table(), array( 'user_id' => (int) $user_id ), array( '%d' ) );
} );

function ldd_get_today_draw( $user_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare(
		'SELECT * FROM ' . ldd_table() . ' WHERE user_id = %d AND draw_date = %s ORDER BY seq DESC LIMIT 1',
		$user_id,
		ldd_today()
	), ARRAY_A );
}

function ldd_next_seq( $user_id ) {
	global $wpdb;
	$max = $wpdb->get_var( $wpdb->prepare(
		'SELECT MAX(seq) FROM ' . ldd_table() . ' WHERE user_id = %d AND draw_date = %s',
		$user_id,
		ldd_today()
	) );
	return null === $max ? 0 : (int) $max + 1;
}

function ldd_reset_user( $user_id ) {
	global $wpdb;
	return $wpdb->delete( ldd_table(), array( 'user_id' => (int) $user_id ), array( '%d' ) );
}

function ldd_get_collection( $user_id ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare(
		'SELECT card_key, COUNT(*) AS qty FROM ' . ldd_table() . ' WHERE user_id = %d GROUP BY card_key',
		$user_id
	), ARRAY_A );
	$out = array();
	foreach ( $rows as $row ) {
		$out[ $row['card_key'] ] = (int) $row['qty'];
	}
	return $out;
}

function ldd_get_coupons( $user_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare(
		'SELECT draw_date, prize_key, coupon_code FROM ' . ldd_table() . ' WHERE user_id = %d AND coupon_code IS NOT NULL ORDER BY draw_date DESC LIMIT 20',
		$user_id
	), ARRAY_A );
}

function ldd_count_coupons_today() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT COUNT(*) FROM ' . ldd_table() . ' WHERE draw_date = %s AND coupon_code IS NOT NULL',
		ldd_today()
	) );
}

/**
 * "Heute" nach Zeitzone der Website (Einstellungen → Allgemein, Zürich).
 */
function ldd_today() {
	return wp_date( 'Y-m-d' );
}
