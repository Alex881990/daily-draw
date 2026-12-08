<?php
/**
 * Plugin Name: Last Draw – Daily Draw
 * Description: Tägliches Kartenziehen mit Sammlung, Boss-Duell und (später) Gutscheinen. Testphase: keine echten Preise.
 * Version:     1.3.0
 * Author:      Alex Sierra
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: lastdraw-daily-draw
 */

defined( 'ABSPATH' ) || exit;

define( 'LDD_VERSION', '1.3.0' );
define( 'LDD_FILE', __FILE__ );
define( 'LDD_DIR', plugin_dir_path( __FILE__ ) );
define( 'LDD_URL', plugin_dir_url( __FILE__ ) );

require_once LDD_DIR . 'includes/visibility.php';
require_once LDD_DIR . 'includes/cards.php';
require_once LDD_DIR . 'includes/db.php';
require_once LDD_DIR . 'includes/draw.php';
require_once LDD_DIR . 'includes/duel.php';
require_once LDD_DIR . 'includes/rest.php';
require_once LDD_DIR . 'includes/shortcode.php';
require_once LDD_DIR . 'includes/shortcode-duel.php';
require_once LDD_DIR . 'includes/coupons.php';
require_once LDD_DIR . 'includes/admin.php';
require_once LDD_DIR . 'includes/setup.php';

register_activation_hook( __FILE__, 'ldd_activate' );

/**
 * Einstellungen mit Standardwerten.
 */
function ldd_settings() {
	$defaults = array(
		'visibility'     => 'hidden', // hidden = nur Admins/Shop-Manager sehen das Spiel, public = alle
		'test_mode'      => 1,   // Testphase: keine echten Gutscheine
		'daily_cap'      => 3,   // max. echte Gutscheine pro Tag (alle Spieler)
		'min_amount'     => 30,  // Mindestbestellwert für Gutscheine (CHF)
		'valid_days'     => 30,  // Gültigkeit der Gutscheine
		'address_days'   => 30,  // 1 Gutschein pro Lieferadresse in diesem Zeitraum
		'test_tools_all' => 0,   // Testwerkzeuge auch für normale Konten (sonst nur Admins/Shop-Manager)
	);
	return wp_parse_args( get_option( 'ldd_settings', array() ), $defaults );
}

/**
 * Darf der aktuelle Nutzer die Testwerkzeuge (Nochmals ziehen, Zurücksetzen) benutzen?
 * Nur in der Testphase.
 */
function ldd_can_use_test_tools( $user_id = 0 ) {
	$user_id  = $user_id ?: get_current_user_id();
	$settings = ldd_settings();
	if ( ! $user_id || ! $settings['test_mode'] ) {
		return false;
	}
	return $settings['test_tools_all'] || user_can( $user_id, 'manage_woocommerce' );
}
