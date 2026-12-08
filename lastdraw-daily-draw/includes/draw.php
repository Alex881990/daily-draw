<?php
/**
 * Der eigentliche Zug – ausschliesslich serverseitig.
 */

defined( 'ABSPATH' ) || exit;

function ldd_pick_card() {
	$rarities = ldd_rarities();
	$total    = array_sum( wp_list_pluck( $rarities, 'weight' ) );
	$roll     = random_int( 1, $total );
	$rarity   = 'common';
	foreach ( $rarities as $key => $r ) {
		$roll -= $r['weight'];
		if ( $roll <= 0 ) {
			$rarity = $key;
			break;
		}
	}

	$pool = array_keys( array_filter( ldd_cards(), fn( $c ) => $c['rarity'] === $rarity ) );
	if ( ! $pool ) {
		$pool = array_keys( ldd_cards() );
	}
	return $pool[ random_int( 0, count( $pool ) - 1 ) ];
}

/**
 * Zug für eingeloggte Nutzer. Gibt Antwort-Array oder WP_Error zurück.
 */
function ldd_draw_for_user( $user_id, $redraw = false ) {
	global $wpdb;

	$redraw   = $redraw && ldd_can_use_test_tools( $user_id );
	$existing = ldd_get_today_draw( $user_id );
	$bonus    = false;
	if ( $existing && ! $redraw && ldd_get_bonus_draws( $user_id ) > 0 ) {
		// Bonus-Zug aus dem Duell einlösen.
		ldd_add_bonus_draw( $user_id, -1 );
		$bonus = true;
	}
	if ( $existing && ! $redraw && ! $bonus ) {
		return new WP_Error( 'already_drawn', 'Du hast heute schon gezogen. Der nächste Zug ist ab Mitternacht möglich.', array(
			'status' => 409,
			'draw'   => ldd_draw_response( $existing, $user_id ),
		) );
	}

	$card_key = ldd_pick_card();
	$card     = ldd_cards()[ $card_key ];
	$prizes   = ldd_prizes();
	$prize    = isset( $prizes[ $card['rarity'] ] ) ? $card['rarity'] : null;

	$inserted = $wpdb->insert( ldd_table(), array(
		'user_id'    => $user_id,
		'draw_date'  => ldd_today(),
		'seq'        => ( $redraw || $bonus ) ? ldd_next_seq( $user_id ) : 0,
		'card_key'   => $card_key,
		'rarity'     => $card['rarity'],
		'prize_key'  => $prize,
		'created_at' => current_time( 'mysql' ),
	), array( '%d', '%s', '%d', '%s', '%s', '%s', '%s' ) );

	// Parallel-Klick: die Datenbank hat den zweiten Eintrag abgelehnt.
	if ( ! $inserted ) {
		$existing = ldd_get_today_draw( $user_id );
		return new WP_Error( 'already_drawn', 'Du hast heute schon gezogen.', array(
			'status' => 409,
			'draw'   => $existing ? ldd_draw_response( $existing, $user_id ) : null,
		) );
	}

	$row_id = (int) $wpdb->insert_id;

	// Echter Gutschein nur ausserhalb der Testphase und unter dem Tageslimit.
	$settings  = ldd_settings();
	$cap_hit   = false;
	if ( $prize && ! $settings['test_mode'] ) {
		if ( ldd_count_coupons_today() >= (int) $settings['daily_cap'] ) {
			$cap_hit = true;
		} else {
			$code = ldd_create_coupon( $user_id, $prize );
			if ( $code ) {
				$wpdb->update( ldd_table(), array( 'coupon_code' => $code ), array( 'id' => $row_id ), array( '%s' ), array( '%d' ) );
			}
		}
	}

	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ldd_table() . ' WHERE id = %d', $row_id ), ARRAY_A );
	$response            = ldd_draw_response( $row, $user_id );
	$response['cap_hit'] = $cap_hit;
	return $response;
}

/**
 * Probezug ohne Konto: keine Speicherung, keine Preise. 1x pro Tag und (gehashter) IP.
 */
function ldd_draw_for_guest() {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'ldd_guest_' . substr( hash_hmac( 'sha256', $ip . '|' . ldd_today(), wp_salt( 'nonce' ) ), 0, 32 );

	$card_key = get_transient( $key );
	$repeat   = (bool) $card_key;
	if ( ! $card_key ) {
		$card_key = ldd_pick_card();
		set_transient( $key, $card_key, DAY_IN_SECONDS );
	}

	return array(
		'card'      => ldd_card_payload( $card_key ),
		'guest'     => true,
		'repeat'    => $repeat,
		'prize'     => null,
		'test_mode' => (bool) ldd_settings()['test_mode'],
	);
}

function ldd_draw_response( $row, $user_id ) {
	$prizes = ldd_prizes();
	$prize  = null;
	if ( ! empty( $row['prize_key'] ) && isset( $prizes[ $row['prize_key'] ] ) ) {
		$prize = array(
			'label'  => $prizes[ $row['prize_key'] ]['label'],
			'coupon' => $row['coupon_code'] ?: null,
		);
	}

	return array(
		'card'       => ldd_card_payload( $row['card_key'] ),
		'guest'      => false,
		'prize'      => $prize,
		'test_mode'  => (bool) ldd_settings()['test_mode'],
		'collection' => ldd_get_collection( $user_id ),
		'test_tools' => ldd_can_use_test_tools( $user_id ),
		'bonus_draws' => ldd_get_bonus_draws( $user_id ),
	);
}
