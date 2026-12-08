<?php
/**
 * Gutscheine (erst aktiv, wenn die Testphase beendet ist) und Missbrauchsschutz im Checkout.
 */

defined( 'ABSPATH' ) || exit;

function ldd_create_coupon( $user_id, $prize_key ) {
	if ( ! class_exists( 'WC_Coupon' ) ) {
		return null;
	}
	$prizes = ldd_prizes();
	$user   = get_userdata( $user_id );
	if ( ! $user || ! isset( $prizes[ $prize_key ] ) ) {
		return null;
	}
	$prize    = $prizes[ $prize_key ];
	$settings = ldd_settings();

	for ( $i = 0; $i < 5; $i++ ) {
		$code = 'LD-' . strtoupper( wp_generate_password( 8, false, false ) );
		if ( ! wc_get_coupon_id_by_code( $code ) ) {
			break;
		}
	}

	$coupon = new WC_Coupon();
	$coupon->set_code( $code );
	$coupon->set_description( 'Daily Draw: ' . $prize['label'] );
	$coupon->set_discount_type( $prize['type'] );
	$coupon->set_amount( $prize['amount'] );
	$coupon->set_individual_use( true );
	$coupon->set_usage_limit( 1 );
	$coupon->set_usage_limit_per_user( 1 );
	$coupon->set_email_restrictions( array( $user->user_email ) );
	$coupon->set_minimum_amount( (float) $settings['min_amount'] );
	$coupon->set_date_expires( time() + (int) $settings['valid_days'] * DAY_IN_SECONDS );
	$coupon->update_meta_data( '_ldd_coupon', 1 );
	$coupon->save();

	return $coupon->get_id() ? $code : null;
}

function ldd_is_draw_coupon( $code ) {
	$id = wc_get_coupon_id_by_code( $code );
	return $id && get_post_meta( $id, '_ldd_coupon', true );
}

function ldd_normalize_address( $street, $postcode ) {
	return strtolower( preg_replace( '/[^a-z0-9]/i', '', remove_accents( $street . $postcode ) ) );
}

/**
 * Wurde an diese Adresse in den letzten X Tagen schon ein Daily-Draw-Gutschein eingelöst?
 */
function ldd_address_already_used( $street, $postcode ) {
	$needle = ldd_normalize_address( $street, $postcode );
	if ( '' === $needle ) {
		return false;
	}
	$days   = (int) ldd_settings()['address_days'];
	$orders = wc_get_orders( array(
		'limit'        => -1,
		'status'       => array( 'wc-processing', 'wc-completed', 'wc-on-hold' ),
		'date_created' => '>' . ( time() - $days * DAY_IN_SECONDS ),
	) );
	foreach ( $orders as $order ) {
		$uses_draw = false;
		foreach ( $order->get_coupon_codes() as $code ) {
			if ( ldd_is_draw_coupon( $code ) ) {
				$uses_draw = true;
				break;
			}
		}
		if ( ! $uses_draw ) {
			continue;
		}
		$street_o = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
		$zip_o    = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
		if ( ldd_normalize_address( $street_o, $zip_o ) === $needle ) {
			return true;
		}
	}
	return false;
}

function ldd_cart_has_draw_coupon() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		if ( ldd_is_draw_coupon( $code ) ) {
			return true;
		}
	}
	return false;
}

$ldd_address_message = 'An diese Adresse wurde kürzlich bereits ein Daily-Draw-Gutschein eingelöst. Pro Adresse ist ein Gutschein innerhalb von %d Tagen möglich.';

// Klassischer Checkout.
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) use ( $ldd_address_message ) {
	if ( ! ldd_cart_has_draw_coupon() ) {
		return;
	}
	$street = ! empty( $data['ship_to_different_address'] ) ? ( $data['shipping_address_1'] ?? '' ) : ( $data['billing_address_1'] ?? '' );
	$zip    = ! empty( $data['ship_to_different_address'] ) ? ( $data['shipping_postcode'] ?? '' ) : ( $data['billing_postcode'] ?? '' );
	if ( ldd_address_already_used( $street, $zip ) ) {
		$errors->add( 'ldd_address', sprintf( $ldd_address_message, (int) ldd_settings()['address_days'] ) );
	}
}, 10, 2 );

// Block-Checkout (Standard in neuen WooCommerce-Installationen).
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order ) use ( $ldd_address_message ) {
	$uses = false;
	foreach ( $order->get_coupon_codes() as $code ) {
		if ( ldd_is_draw_coupon( $code ) ) {
			$uses = true;
			break;
		}
	}
	if ( ! $uses ) {
		return;
	}
	$street = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
	$zip    = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
	if ( ldd_address_already_used( $street, $zip ) && class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
			'ldd_address',
			sprintf( $ldd_address_message, (int) ldd_settings()['address_days'] ),
			400
		);
	}
} );
