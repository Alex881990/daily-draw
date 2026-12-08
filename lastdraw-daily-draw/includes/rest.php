<?php
defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'lastdraw/v1', '/draw', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // Gäste dürfen einen Probezug machen.
		'callback'            => function ( WP_REST_Request $request ) {
			$user_id = get_current_user_id();
			$redraw  = (bool) $request->get_param( 'redraw' );
			$result  = $user_id ? ldd_draw_for_user( $user_id, $redraw ) : ldd_draw_for_guest();

			if ( is_wp_error( $result ) ) {
				$data = $result->get_error_data();
				return new WP_REST_Response( array(
					'error'   => $result->get_error_code(),
					'message' => $result->get_error_message(),
					'draw'    => $data['draw'] ?? null,
				), $data['status'] ?? 400 );
			}
			return rest_ensure_response( $result );
		},
	) );

	// Testphase: eigene Sammlung zurücksetzen.
	register_rest_route( 'lastdraw/v1', '/reset', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return ldd_can_use_test_tools();
		},
		'callback'            => function () {
			ldd_reset_user( get_current_user_id() );
			return rest_ensure_response( array( 'ok' => true ) );
		},
	) );
} );
