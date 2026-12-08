<?php
/**
 * Sichtbarkeit: Solange Daily Draw und Duell versteckt sind, existieren sie für
 * Besucher, Kunden und Suchmaschinen nicht. Nur Administratoren und Shop-Manager
 * sehen die Spielseiten (mit Hinweisbalken) und können testen.
 *
 * Versteckt wird:
 * - Spielseiten (Daily Draw, Duell)      -> 404
 * - Menüpunkte, Seitenlisten, Suche      -> entfernt (auch für Admins)
 * - Shortcodes inkl. Startseiten-Teaser  -> leere Ausgabe
 * - REST-Endpunkte lastdraw/v1           -> existieren nicht (404, nicht im Index)
 * - Abschnitte in AGB und Datenschutz    -> ausgeblendet
 * - Sitemap, Suche                       -> ausgeschlossen, zusätzlich noindex
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ist das Spiel öffentlich sichtbar?
 */
function ldd_is_public() {
	return 'public' === ldd_settings()['visibility'];
}

/**
 * Darf der aktuelle (oder angegebene) Nutzer das Spiel sehen?
 */
function ldd_is_visible( $user_id = null ) {
	if ( ldd_is_public() ) {
		return true;
	}
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && user_can( $user_id, 'manage_woocommerce' );
}

/**
 * IDs der Spielseiten.
 */
function ldd_page_ids() {
	return array_values( array_filter( array(
		(int) get_option( 'ldd_page_id' ),
		(int) get_option( 'ldd_duel_page_id' ),
	) ) );
}

/* ---------------------------------------------------------------------------
 * Spielseiten -> 404
 * ------------------------------------------------------------------------- */

add_action( 'template_redirect', function () {
	$ids = ldd_page_ids();
	if ( ! $ids || ! is_page( $ids ) || ldd_is_visible() ) {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}, 1 );

// Auch für Admins: Spielseiten nie indexieren, solange versteckt.
add_filter( 'wp_robots', function ( $robots ) {
	$ids = ldd_page_ids();
	if ( $ids && ! ldd_is_public() && is_page( $ids ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

/* ---------------------------------------------------------------------------
 * Menüs, Seitenlisten, Suche, Sitemaps
 * ------------------------------------------------------------------------- */

// Menüs, Seitenlisten und Suche: auch für Admins ausblenden, damit die Website
// eingeloggt genau so aussieht wie für Besucher. Admins erreichen die Spielseiten
// über WooCommerce -> Daily Draw.
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	if ( ldd_is_public() ) {
		return $items;
	}
	$ids = ldd_page_ids();
	return array_filter( $items, function ( $item ) use ( $ids ) {
		return ! ( 'page' === $item->object && in_array( (int) $item->object_id, $ids, true ) );
	} );
} );

add_filter( 'wp_list_pages_excludes', function ( $exclude ) {
	return ldd_is_public() ? $exclude : array_merge( (array) $exclude, ldd_page_ids() );
} );

add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || ldd_is_public() ) {
		return;
	}
	$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), ldd_page_ids() ) );
} );

// WordPress-Sitemap
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type && ! ldd_is_public() ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), ldd_page_ids() );
	}
	return $args;
}, 10, 2 );

// Yoast SEO (falls installiert)
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return ldd_is_public() ? $ids : array_merge( (array) $ids, ldd_page_ids() );
} );

// Rank Math (falls installiert)
add_filter( 'rank_math/sitemap/posts_to_exclude', function ( $ids ) {
	return ldd_is_public() ? $ids : array_merge( (array) $ids, ldd_page_ids() );
} );

/* ---------------------------------------------------------------------------
 * REST: Endpunkte für Unberechtigte gar nicht erst anbieten
 * (rest_endpoints läuft nach der Authentifizierung, der Nutzer ist also bekannt)
 * ------------------------------------------------------------------------- */

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ldd_is_visible() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/lastdraw/v1' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
} );

add_filter( 'rest_index', function ( $response ) {
	if ( ldd_is_visible() || ! $response instanceof WP_REST_Response ) {
		return $response;
	}
	$data = $response->get_data();
	if ( isset( $data['namespaces'] ) ) {
		$data['namespaces'] = array_values( array_diff( $data['namespaces'], array( 'lastdraw/v1' ) ) );
		$response->set_data( $data );
	}
	return $response;
} );

/* ---------------------------------------------------------------------------
 * AGB und Datenschutz: angehängte Spiel-Abschnitte ausblenden
 * Entfernt jeweils ab <h2 id="daily-draw"> bzw. <h2 id="duell"> bis zur nächsten <h2>.
 * ------------------------------------------------------------------------- */

add_filter( 'the_content', function ( $content ) {
	if ( ldd_is_public() || false === strpos( $content, 'id="' ) ) {
		return $content;
	}
	$legal_ids = array_filter( array(
		(int) get_option( 'woocommerce_terms_page_id' ),
		(int) get_option( 'wp_page_for_privacy_policy' ),
	) );
	if ( ! in_array( (int) get_the_ID(), $legal_ids, true ) ) {
		return $content;
	}
	return preg_replace( '#<h2[^>]*\bid=["\'](?:daily-draw|duell)["\'][^>]*>.*?(?=<h2\b|\z)#si', '', $content );
}, 20 );

/* ---------------------------------------------------------------------------
 * Hinweis für Admins auf den Spielseiten
 * ------------------------------------------------------------------------- */

function ldd_hidden_notice() {
	if ( ldd_is_public() ) {
		return '';
	}
	$url = admin_url( 'admin.php?page=ldd' );
	return '<p class="ldd-hiddennote">Versteckt: Diese Seite sehen nur Administratoren und Shop-Manager. Für alle anderen existiert sie nicht (404). <a href="' . esc_url( $url ) . '">Einstellungen</a></p>';
}
