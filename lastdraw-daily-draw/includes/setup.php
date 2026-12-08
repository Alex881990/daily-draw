<?php
/**
 * Aktivierung: Tabelle, Spielseite, Menüpunkt, Abschnitte in AGB und Datenschutz.
 */

defined( 'ABSPATH' ) || exit;

function ldd_activate() {
	ldd_install_table();
	ldd_install_duel_table();
	ldd_create_page();
	ldd_create_duel_page();
	// Menüpunkte und AGB-Abschnitte erst, wenn das Spiel öffentlich ist.
	if ( ldd_is_public() ) {
		ldd_add_menu_item();
		ldd_append_legal();
		ldd_append_legal_duel();
	}
}

// Falls AGB/Datenschutz bei der Aktivierung noch nicht existierten: später nachholen.
add_action( 'admin_init', function () {
	if ( get_option( 'ldd_db_version' ) !== LDD_VERSION ) {
		ldd_install_table();
		ldd_install_duel_table();
		ldd_create_duel_page();
		if ( ldd_is_public() ) {
			ldd_add_menu_item();
		}
	}
	if ( ! ldd_is_public() ) {
		return; // Versteckt: nichts an Menü, AGB oder Datenschutz anhängen.
	}
	if ( ! get_option( 'ldd_legal_done' ) && current_user_can( 'manage_options' ) ) {
		ldd_append_legal();
	}
	if ( ! get_option( 'ldd_legal_duel_done' ) && current_user_can( 'manage_options' ) ) {
		ldd_append_legal_duel();
	}
} );

function ldd_create_page() {
	$page_id = (int) get_option( 'ldd_page_id' );
	if ( $page_id && get_post( $page_id ) ) {
		return;
	}
	$page_id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Daily Draw',
		'post_name'    => 'daily-draw',
		'post_content' => '<!-- wp:shortcode -->[lastdraw_daily_draw]<!-- /wp:shortcode -->',
	) );
	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}
	update_option( 'ldd_page_id', $page_id );
	// Kadence: Seitentitel ausblenden (das Spiel hat einen eigenen), volle Breite.
	update_post_meta( $page_id, '_kad_post_title', 'hide' );
	update_post_meta( $page_id, '_kad_post_layout', 'fullwidth' );
	update_post_meta( $page_id, '_kad_post_content_style', 'unboxed' );
}

function ldd_create_duel_page() {
	$page_id = (int) get_option( 'ldd_duel_page_id' );
	if ( $page_id && get_post( $page_id ) ) {
		return;
	}
	$page_id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Duell',
		'post_name'    => 'duell',
		'post_content' => '<!-- wp:shortcode -->[lastdraw_duel]<!-- /wp:shortcode -->',
	) );
	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}
	update_option( 'ldd_duel_page_id', $page_id );
	update_post_meta( $page_id, '_kad_post_title', 'hide' );
	update_post_meta( $page_id, '_kad_post_layout', 'fullwidth' );
	update_post_meta( $page_id, '_kad_post_content_style', 'unboxed' );
}

function ldd_add_menu_item() {
	$menu = wp_get_nav_menu_object( 'Hauptmenü' );
	if ( ! $menu ) {
		return;
	}
	$present = array();
	foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
		if ( 'page' === $item->object ) {
			$present[] = (int) $item->object_id;
		}
	}
	foreach ( array( 'ldd_page_id', 'ldd_duel_page_id' ) as $opt ) {
		$page_id = (int) get_option( $opt );
		if ( ! $page_id || in_array( $page_id, $present, true ) ) {
			continue;
		}
		wp_update_nav_menu_item( $menu->term_id, 0, array(
			'menu-item-object-id' => $page_id,
			'menu-item-object'    => 'page',
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		) );
	}
}

/**
 * Hängt die Daily-Draw-Abschnitte an AGB und Datenschutzerklärung an (einmalig).
 */
function ldd_append_legal() {
	$agb_id     = (int) get_option( 'woocommerce_terms_page_id' );
	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $agb_id || ! $privacy_id ) {
		return; // später erneut versuchen
	}

	$sections = array(
		$agb_id     => file_get_contents( LDD_DIR . 'includes/legal-agb.html' ),
		$privacy_id => file_get_contents( LDD_DIR . 'includes/legal-privacy.html' ),
	);

	foreach ( $sections as $post_id => $html ) {
		$post = get_post( $post_id );
		if ( ! $post || false !== strpos( $post->post_content, 'id="daily-draw"' ) ) {
			continue;
		}
		wp_update_post( array(
			'ID'           => $post_id,
			'post_content' => $post->post_content . "\n\n" . $html,
		) );
	}
	update_option( 'ldd_legal_done', 1 );
}

/**
 * Abschnitte zum Duell an AGB und Datenschutz anhängen (einmalig).
 */
function ldd_append_legal_duel() {
	$agb_id     = (int) get_option( 'woocommerce_terms_page_id' );
	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $agb_id || ! $privacy_id ) {
		return;
	}
	$sections = array(
		$agb_id     => file_get_contents( LDD_DIR . 'includes/legal-agb-duel.html' ),
		$privacy_id => file_get_contents( LDD_DIR . 'includes/legal-privacy-duel.html' ),
	);
	foreach ( $sections as $post_id => $html ) {
		$post = get_post( $post_id );
		if ( ! $post || false !== strpos( $post->post_content, 'id="duell"' ) ) {
			continue;
		}
		wp_update_post( array(
			'ID'           => $post_id,
			'post_content' => $post->post_content . "\n\n" . $html,
		) );
	}
	update_option( 'ldd_legal_duel_done', 1 );
}
