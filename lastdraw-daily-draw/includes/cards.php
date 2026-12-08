<?php
/**
 * Karten, Seltenheiten und Beispielpreise.
 * Neue Karten einfach hier ergänzen. "image" (optional) = Dateiname in assets/img/.
 */

defined( 'ABSPATH' ) || exit;

function ldd_rarities() {
	return array(
		'common'   => array( 'label' => 'Common',       'weight' => 55, 'color' => '#A3A7B3' ),
		'uncommon' => array( 'label' => 'Uncommon',     'weight' => 25, 'color' => '#5B8DEF' ),
		'rare'     => array( 'label' => 'Rare',         'weight' => 13, 'color' => '#E33639' ),
		'super'    => array( 'label' => 'Super Rare',   'weight' => 5,  'color' => '#D9A93F' ),
		'secret'   => array( 'label' => 'Secret Rare',  'weight' => 2,  'color' => '#FBF6EA' ),
	);
}

/**
 * Duell: Stile (Schere-Stein-Papier) und Fähigkeiten.
 */
function ldd_styles() {
	return array(
		'turnier' => array( 'label' => 'Turnier', 'beats' => 'handel' ),
		'handel'  => array( 'label' => 'Handel',  'beats' => 'sammeln' ),
		'sammeln' => array( 'label' => 'Sammeln', 'beats' => 'turnier' ),
	);
}

function ldd_abilities() {
	return array(
		'reroll'      => array( 'label' => 'Neu mischen',   'text' => 'Würfelt eine 1 oder 2 automatisch neu.' ),
		'copy'        => array( 'label' => 'Kopie',         'text' => 'Übernimmt die Kraft der gegnerischen Karte minus 1.' ),
		'curse_die'   => array( 'label' => 'Pech',          'text' => 'Der gegnerische Würfel zeigt immer 1.' ),
		'shield'      => array( 'label' => 'Schutzhülle',   'text' => 'Der Gegner bekommt keinen Stilvorteil.' ),
		'steady'      => array( 'label' => 'Routine',       'text' => 'Der eigene Würfel zeigt immer 2.' ),
		'perfect'     => array( 'label' => 'Perfekt',       'text' => 'Der eigene Würfel zeigt immer 4.' ),
		'counter'     => array( 'label' => 'Meta gelesen',  'text' => 'Bekommt immer den Stilvorteil.' ),
		'swap_dice'   => array( 'label' => 'Tauschgeschäft', 'text' => 'Tauscht die Würfel, wenn der Gegner höher würfelt.' ),
		'first_round' => array( 'label' => 'Früher Vogel',  'text' => '+3 Kraft in der ersten Runde.' ),
		'last_round'  => array( 'label' => 'Letzter Zug',   'text' => '+3 Kraft in der letzten Runde.' ),
		'underdog'    => array( 'label' => 'Glanzmoment',   'text' => '+3 Kraft gegen eine deutlich stärkere Karte.' ),
		'win_ties'    => array( 'label' => 'Last Draw',     'text' => 'Gewinnt jedes Unentschieden.' ),
	);
}

/**
 * Beispielpreise je Seltenheit (Testphase – werden nicht ausgegeben).
 * type: percent = Prozent-Rabatt, fixed_cart = Franken-Gutschein.
 */
function ldd_prizes() {
	return array(
		'rare'   => array( 'label' => '5 % Rabatt auf die nächste Bestellung',  'type' => 'percent',    'amount' => 5 ),
		'super'  => array( 'label' => '10 % Rabatt auf die nächste Bestellung', 'type' => 'percent',    'amount' => 10 ),
		'secret' => array( 'label' => 'Gratis-Booster zur nächsten Bestellung (Gutschein CHF 7)', 'type' => 'fixed_cart', 'amount' => 7 ),
	);
}

function ldd_cards() {
	// Schlüssel (links) nie ändern – daran hängen die Sammlungen der Spieler.
	return array(
		// Common (10)
		'mulligan'         => array( 'name' => 'Mulligan',          'rarity' => 'common',   'hue' => 215, 'text' => 'Neu mischen, neues Glück.' , 'power' => 3, 'style' => 'turnier', 'ability' => 'reroll' ),
		'sleeve-profi'     => array( 'name' => 'Sleeve-Profi',      'rarity' => 'common',   'hue' => 190, 'text' => 'Keine Karte ohne Hülle. Niemals.' , 'power' => 4, 'style' => 'sammeln', 'ability' => '' ),
		'booster-duft'     => array( 'name' => 'Booster-Duft',      'rarity' => 'common',   'hue' => 30,  'text' => 'Du kennst ihn. Du liebst ihn.' , 'power' => 4, 'style' => 'handel', 'ability' => '' ),
		'bulk-berg'        => array( 'name' => 'Bulk-Berg',         'rarity' => 'common',   'hue' => 260, 'text' => 'Irgendwo da drin ist eine Holo. Bestimmt.' , 'power' => 5, 'style' => 'handel', 'ability' => '' ),
		'tischnachbar'     => array( 'name' => 'Tischnachbar',      'rarity' => 'common',   'hue' => 150, 'text' => 'Kennt jede Regel und erklärt sie gern. Auch ungefragt.' , 'power' => 3, 'style' => 'turnier', 'ability' => '' ),
		'karton-burg'      => array( 'name' => 'Karton-Burg',       'rarity' => 'common',   'hue' => 25,  'text' => 'Zu viele Displays, zu wenig Platz.' , 'power' => 5, 'style' => 'sammeln', 'ability' => '' ),
		'proxy'            => array( 'name' => 'Proxy',             'rarity' => 'common',   'hue' => 225, 'text' => 'Nur zum Testen. Ehrenwort.' , 'power' => 2, 'style' => 'handel', 'ability' => 'copy' ),
		'wuerfel-pech'     => array( 'name' => 'Würfel-Pech',       'rarity' => 'common',   'hue' => 300, 'text' => 'Eine Eins. Schon wieder.' , 'power' => 3, 'style' => 'turnier', 'ability' => 'curse_die' ),
		'energie'          => array( 'name' => 'Energie',           'rarity' => 'common',   'hue' => 55,  'text' => 'Unscheinbar. Unverzichtbar.' , 'power' => 4, 'style' => 'turnier', 'ability' => '' ),
		'deckbox'          => array( 'name' => 'Deckbox',           'rarity' => 'common',   'hue' => 170, 'text' => 'Hält alles zusammen. Meistens.' , 'power' => 3, 'style' => 'sammeln', 'ability' => 'shield' ),
		// Uncommon (7)
		'shuffle-gott'     => array( 'name' => 'Shuffle-Gott',      'rarity' => 'uncommon', 'hue' => 225, 'text' => 'Riffle, Overhand, Pile. Alles gleichzeitig.' , 'power' => 5, 'style' => 'turnier', 'ability' => 'reroll' ),
		'binder-hueter'    => array( 'name' => 'Binder-Hüter',      'rarity' => 'uncommon', 'hue' => 280, 'text' => 'Jede Seite sortiert. Jede Lücke schmerzt.' , 'power' => 5, 'style' => 'sammeln', 'ability' => 'shield' ),
		'turnier-veteran'  => array( 'name' => 'Turnier-Veteran',   'rarity' => 'uncommon', 'hue' => 200, 'text' => 'Hat schon jedes Meta überlebt.' , 'power' => 6, 'style' => 'turnier', 'ability' => 'steady' ),
		'meta-leser'       => array( 'name' => 'Meta-Leser',        'rarity' => 'uncommon', 'hue' => 240, 'text' => 'Weiss schon heute, was am Samstag gespielt wird.' , 'power' => 5, 'style' => 'turnier', 'ability' => 'counter' ),
		'tausch-profi'     => array( 'name' => 'Tausch-Profi',      'rarity' => 'uncommon', 'hue' => 130, 'text' => 'Zwei gegen eine. Fairer Deal. Sagt er.' , 'power' => 5, 'style' => 'handel', 'ability' => 'swap_dice' ),
		'prerelease-held'  => array( 'name' => 'Prerelease-Held',   'rarity' => 'uncommon', 'hue' => 15,  'text' => 'Erster am Tisch, letzter beim Aufräumen.' , 'power' => 4, 'style' => 'turnier', 'ability' => 'first_round' ),
		'sortier-maschine' => array( 'name' => 'Sortier-Maschine',  'rarity' => 'uncommon', 'hue' => 185, 'text' => 'Nach Set, Nummer und Farbe. Natürlich.' , 'power' => 5, 'style' => 'sammeln', 'ability' => 'steady' ),
		// Rare (4)
		'top-decker'       => array( 'name' => 'Top-Decker',        'rarity' => 'rare',     'hue' => 355, 'text' => 'Genau die Karte, die du gebraucht hast.' , 'power' => 6, 'style' => 'turnier', 'ability' => 'last_round' ),
		'pack-fresh'       => array( 'name' => 'Pack-Fresh',        'rarity' => 'rare',     'hue' => 10,  'text' => 'Direkt aus dem Booster in die Hülle.' , 'power' => 7, 'style' => 'sammeln', 'ability' => '' ),
		'full-art'         => array( 'name' => 'Full-Art',          'rarity' => 'rare',     'hue' => 320, 'text' => 'Randlos schön.' , 'power' => 6, 'style' => 'sammeln', 'ability' => 'underdog' ),
		'promo-jaeger'     => array( 'name' => 'Promo-Jäger',       'rarity' => 'rare',     'hue' => 5,   'text' => 'Kein Event ohne Stempelkarte.' , 'power' => 6, 'style' => 'handel', 'ability' => 'curse_die' ),
		// Super Rare (3)
		'display-waechter' => array( 'name' => 'Display-Wächter',   'rarity' => 'super',    'hue' => 42,  'text' => 'Bewacht jedes Display bis zum Release.' , 'power' => 8, 'style' => 'sammeln', 'ability' => 'shield' ),
		'graded-10'        => array( 'name' => 'Graded 10',         'rarity' => 'super',    'hue' => 48,  'text' => 'Perfekt zentriert. Kein Kratzer. Kein Zweifel.' , 'power' => 7, 'style' => 'sammeln', 'ability' => 'perfect' ),
		'alt-art-legende'  => array( 'name' => 'Alt-Art-Legende',   'rarity' => 'super',    'hue' => 275, 'text' => 'Für diese Karte wurden Displays geöffnet.' , 'power' => 7, 'style' => 'handel', 'ability' => 'counter' ),
		// Secret Rare (1)
		'last-draw'        => array( 'name' => 'Last Draw',         'rarity' => 'secret',   'hue' => 0,   'text' => 'Der letzte Zug entscheidet alles.' , 'power' => 9, 'style' => 'turnier', 'ability' => 'win_ties' ),
	);
}

/**
 * Karte für die Ausgabe an den Browser aufbereiten.
 */
function ldd_card_payload( $key ) {
	$cards = ldd_cards();
	if ( ! isset( $cards[ $key ] ) ) {
		return null;
	}
	$card     = $cards[ $key ];
	$rarities = ldd_rarities();
	$keys     = array_keys( $cards );

	return array(
		'key'          => $key,
		'name'         => $card['name'],
		'text'         => $card['text'],
		'hue'          => $card['hue'],
		'rarity'       => $card['rarity'],
		'rarity_label' => $rarities[ $card['rarity'] ]['label'],
		'number'       => sprintf( '%02d/%02d', array_search( $key, $keys, true ) + 1, count( $keys ) ),
		'image'        => ! empty( $card['image'] ) ? LDD_URL . 'assets/img/' . $card['image'] : LDD_URL . 'assets/img/ld-icon.png',
	) + ldd_stats_payload( $card );
}

function ldd_stats_payload( $card ) {
	$styles    = ldd_styles();
	$abilities = ldd_abilities();
	$ability   = $card['ability'] ?? '';
	return array(
		'power'        => (int) ( $card['power'] ?? 0 ),
		'style'        => $card['style'] ?? '',
		'style_label'  => $styles[ $card['style'] ?? '' ]['label'] ?? '',
		'ability'      => $ability,
		'ability_label' => $ability ? $abilities[ $ability ]['label'] : '',
		'ability_text' => $ability ? $abilities[ $ability ]['text'] : '',
	);
}
