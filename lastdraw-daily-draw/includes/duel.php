<?php
/**
 * Duell: "Boss der Woche".
 * Alles wird serverseitig berechnet. Der Browser schickt nur die Aufstellung.
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------
 * Daten
 * ------------------------------------------------------------------------- */

function ldd_bosses() {
	return array(
		'golem' => array(
			'name'  => 'Bulk-Berg-Golem',
			'text'  => 'Geformt aus zehntausend Commons. Riecht nach Keller.',
			'hue'   => 30,
			'cards' => array(
				'kartonlawine' => array( 'name' => 'Kartonlawine', 'hue' => 30,  'power' => 5, 'style' => 'handel',  'ability' => '',       'text' => 'Kommt ohne Vorwarnung.' ),
				'staubschicht' => array( 'name' => 'Staubschicht', 'hue' => 40,  'power' => 4, 'style' => 'sammeln', 'ability' => 'shield', 'text' => 'Seit 2003 nicht bewegt.' ),
				'golem-faust'  => array( 'name' => 'Golem-Faust',  'hue' => 20,  'power' => 5, 'style' => 'handel',  'ability' => '',       'text' => 'Schwer. Sehr schwer.' ),
			),
		),
		'tyrann' => array(
			'name'  => 'Meta-Tyrann',
			'text'  => 'Spielt nur, was im Internet oben steht.',
			'hue'   => 250,
			'cards' => array(
				'netdeck'   => array( 'name' => 'Netdeck',   'hue' => 250, 'power' => 5, 'style' => 'turnier', 'ability' => 'counter', 'text' => 'Kopiert, eingefügt, gewonnen.' ),
				'sideboard' => array( 'name' => 'Sideboard', 'hue' => 220, 'power' => 4, 'style' => 'sammeln', 'ability' => '',        'text' => 'Für jeden Gegner die Antwort.' ),
				'tier-null' => array( 'name' => 'Tier 0',    'hue' => 270, 'power' => 6, 'style' => 'turnier', 'ability' => '',        'text' => 'Bis zum nächsten Bann.' ),
			),
		),
		'hydra' => array(
			'name'  => 'Scalper-Hydra',
			'text'  => 'Kauft alles leer, bevor du aufwachst.',
			'hue'   => 140,
			'cards' => array(
				'bot-kauf'     => array( 'name' => 'Bot-Kauf',     'hue' => 140, 'power' => 5, 'style' => 'handel',  'ability' => 'curse_die', 'text' => '0,3 Sekunden nach Release.' ),
				'preiswucher'  => array( 'name' => 'Preiswucher',  'hue' => 120, 'power' => 5, 'style' => 'handel',  'ability' => '',          'text' => 'Dreifacher Preis. Mindestens.' ),
				'leeres-regal' => array( 'name' => 'Leeres Regal', 'hue' => 160, 'power' => 4, 'style' => 'sammeln', 'ability' => '',          'text' => 'Hier stand mal ein Display.' ),
			),
		),
		'daemon' => array(
			'name'  => 'Shuffle-Dämon',
			'text'  => 'Mischt so, dass immer die falsche Karte oben liegt.',
			'hue'   => 330,
			'cards' => array(
				'chaos-mischen'    => array( 'name' => 'Chaos-Mischen',    'hue' => 330, 'power' => 4, 'style' => 'turnier', 'ability' => 'reroll',  'text' => 'Alles durcheinander.' ),
				'gezinkter-wuerfel' => array( 'name' => 'Gezinkter Würfel', 'hue' => 350, 'power' => 3, 'style' => 'handel',  'ability' => 'perfect', 'text' => 'Zeigt immer, was er will.' ),
				'letzte-hand'      => array( 'name' => 'Letzte Hand',      'hue' => 310, 'power' => 6, 'style' => 'sammeln', 'ability' => '',        'text' => 'Die Karte, die du nie ziehst.' ),
			),
		),
	);
}

/**
 * Leihkarten für Spieler mit weniger als 3 eigenen Karten (und für Probeduelle ohne Konto).
 */
function ldd_loaners() {
	return array(
		'leih-turnier' => array( 'name' => 'Leihkarte Turnier', 'hue' => 0,   'power' => 4, 'style' => 'turnier', 'ability' => '', 'text' => 'Vom Laden ausgeliehen.' ),
		'leih-handel'  => array( 'name' => 'Leihkarte Handel',  'hue' => 0,   'power' => 4, 'style' => 'handel', 'ability' => '', 'text' => 'Vom Laden ausgeliehen.' ),
		'leih-sammeln' => array( 'name' => 'Leihkarte Sammeln', 'hue' => 0,   'power' => 4, 'style' => 'sammeln', 'ability' => '', 'text' => 'Vom Laden ausgeliehen.' ),
	);
}

function ldd_week_key() {
	return wp_date( 'o-W' );
}

function ldd_current_boss_key() {
	$keys = array_keys( ldd_bosses() );
	return $keys[ ( (int) wp_date( 'W' ) ) % count( $keys ) ];
}

function ldd_boss_card_payload( $key, $card ) {
	return array(
		'key'          => $key,
		'name'         => $card['name'],
		'text'         => $card['text'],
		'hue'          => $card['hue'],
		'rarity'       => 'boss',
		'rarity_label' => 'Boss',
		'number'       => '',
		'image'        => LDD_URL . 'assets/img/ld-icon.png',
	) + ldd_stats_payload( $card );
}

function ldd_loaner_payload( $key, $card ) {
	return array(
		'key'          => $key,
		'name'         => $card['name'],
		'text'         => $card['text'],
		'hue'          => $card['hue'],
		'rarity'       => 'loaner',
		'rarity_label' => 'Leihkarte',
		'number'       => '',
		'image'        => LDD_URL . 'assets/img/ld-icon.png',
	) + ldd_stats_payload( $card );
}

/**
 * Karten, die ein Spieler im Duell einsetzen darf: eigene Karten + ggf. Leihkarten.
 *
 * @return array key => card (Rohdaten mit power/style/ability)
 */
function ldd_available_duel_cards( $user_id ) {
	$out        = array();
	$collection = $user_id ? ldd_get_collection( $user_id ) : array();
	$cards      = ldd_cards();
	foreach ( $collection as $key => $qty ) {
		if ( $qty > 0 && isset( $cards[ $key ] ) ) {
			$out[ $key ] = $cards[ $key ];
		}
	}
	if ( count( $out ) < 3 ) {
		$out += ldd_loaners();
	}
	return $out;
}

/* ---------------------------------------------------------------------------
 * Datenbank
 * ------------------------------------------------------------------------- */

function ldd_duel_table() {
	global $wpdb;
	return $wpdb->prefix . 'ldd_duels';
}

function ldd_install_duel_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = ldd_duel_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		duel_date date NOT NULL,
		week varchar(8) NOT NULL,
		seq smallint(5) unsigned NOT NULL DEFAULT 0,
		boss_key varchar(40) NOT NULL,
		outcome varchar(10) NOT NULL,
		log longtext NOT NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY user_day_seq (user_id, duel_date, seq),
		KEY week (week)
	) {$charset};" );
}

add_action( 'delete_user', function ( $user_id ) {
	global $wpdb;
	$wpdb->delete( ldd_duel_table(), array( 'user_id' => (int) $user_id ), array( '%d' ) );
} );

function ldd_get_today_duel( $user_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare(
		'SELECT * FROM ' . ldd_duel_table() . ' WHERE user_id = %d AND duel_date = %s ORDER BY seq DESC LIMIT 1',
		$user_id,
		ldd_today()
	), ARRAY_A );
}

function ldd_has_won_this_week( $user_id ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM " . ldd_duel_table() . " WHERE user_id = %d AND week = %s AND outcome = 'win'",
		$user_id,
		ldd_week_key()
	) );
}

function ldd_get_bonus_draws( $user_id ) {
	return (int) get_user_meta( $user_id, 'ldd_bonus_draws', true );
}

function ldd_add_bonus_draw( $user_id, $delta = 1 ) {
	update_user_meta( $user_id, 'ldd_bonus_draws', max( 0, ldd_get_bonus_draws( $user_id ) + $delta ) );
}

/**
 * Rangliste der Woche: wer den Boss mit den wenigsten Versuchen besiegt hat.
 */
function ldd_leaderboard( $limit = 10 ) {
	global $wpdb;
	$table = ldd_duel_table();
	$rows  = $wpdb->get_results( $wpdb->prepare(
		"SELECT user_id, outcome, created_at FROM {$table} WHERE week = %s ORDER BY user_id, id",
		ldd_week_key()
	), ARRAY_A );

	$attempts = array();
	$result   = array();
	foreach ( $rows as $r ) {
		$uid = (int) $r['user_id'];
		if ( isset( $result[ $uid ] ) ) {
			continue; // schon gewonnen
		}
		$attempts[ $uid ] = ( $attempts[ $uid ] ?? 0 ) + 1;
		if ( 'win' === $r['outcome'] ) {
			$result[ $uid ] = array( 'user_id' => $uid, 'attempts' => $attempts[ $uid ], 'at' => $r['created_at'] );
		}
	}
	usort( $result, fn( $a, $b ) => array( $a['attempts'], $a['at'] ) <=> array( $b['attempts'], $b['at'] ) );
	return array_slice( $result, 0, $limit );
}

/**
 * Anzeigename für die Rangliste: Vorname + Initiale, sonst "Spieler #ID".
 */
function ldd_public_name( $user_id ) {
	$first = trim( (string) get_user_meta( $user_id, 'first_name', true ) );
	$last  = trim( (string) get_user_meta( $user_id, 'last_name', true ) );
	if ( '' !== $first ) {
		return $first . ( '' !== $last ? ' ' . mb_substr( $last, 0, 1 ) . '.' : '' );
	}
	return 'Spieler #' . $user_id;
}

/* ---------------------------------------------------------------------------
 * Kampfberechnung
 * ------------------------------------------------------------------------- */

function ldd_roll_die( $card ) {
	$ability = $card['ability'] ?? '';
	if ( 'perfect' === $ability ) {
		return array( 4, 'Perfekt: Würfel 4' );
	}
	if ( 'steady' === $ability ) {
		return array( 2, 'Routine: Würfel 2' );
	}
	$d = random_int( 1, 4 );
	if ( 'reroll' === $ability && $d <= 2 ) {
		$d = random_int( 1, 4 );
		return array( $d, 'Neu gemischt: Würfel ' . $d );
	}
	return array( $d, null );
}

/**
 * @param array $player 3 Karten (Rohdaten mit key)
 * @param array $boss   3 Karten (Rohdaten mit key), bereits in zufälliger Reihenfolge
 */
function ldd_resolve_duel( $player, $boss ) {
	$styles = ldd_styles();
	$rounds = array();
	$pw     = 0;
	$bw     = 0;

	for ( $i = 0; $i < 3; $i++ ) {
		$p = $player[ $i ];
		$b = $boss[ $i ];
		$p_notes = array();
		$b_notes = array();

		// Würfel
		list( $pd, $note ) = ldd_roll_die( $p );
		if ( $note ) { $p_notes[] = $note; }
		list( $bd, $note ) = ldd_roll_die( $b );
		if ( $note ) { $b_notes[] = $note; }

		if ( 'curse_die' === $p['ability'] ) { $bd = 1; $p_notes[] = 'Pech: gegnerischer Würfel 1'; }
		if ( 'curse_die' === $b['ability'] ) { $pd = 1; $b_notes[] = 'Pech: dein Würfel 1'; }

		if ( 'swap_dice' === $p['ability'] && $bd > $pd ) { list( $pd, $bd ) = array( $bd, $pd ); $p_notes[] = 'Tauschgeschäft: Würfel getauscht'; }
		elseif ( 'swap_dice' === $b['ability'] && $pd > $bd ) { list( $pd, $bd ) = array( $bd, $pd ); $b_notes[] = 'Tauschgeschäft: Würfel getauscht'; }

		// Grundkraft
		$pb = (int) $p['power'];
		$bb = (int) $b['power'];
		if ( 'copy' === $p['ability'] && $bb - 1 > $pb ) { $pb = $bb - 1; $p_notes[] = 'Kopie: Kraft ' . $pb; }
		if ( 'copy' === $b['ability'] && $p['power'] - 1 > $bb ) { $bb = (int) $p['power'] - 1; $b_notes[] = 'Kopie: Kraft ' . $bb; }

		// Stilvorteil
		$p_style = ( $styles[ $p['style'] ]['beats'] === $b['style'] ) || 'counter' === $p['ability'];
		$b_style = ( $styles[ $b['style'] ]['beats'] === $p['style'] ) || 'counter' === $b['ability'];
		if ( 'shield' === $b['ability'] && $p_style ) { $p_style = false; $b_notes[] = 'Schutzhülle: kein Stilvorteil für dich'; }
		if ( 'shield' === $p['ability'] && $b_style ) { $b_style = false; $p_notes[] = 'Schutzhülle: kein Stilvorteil für den Boss'; }
		$p_bonus = $p_style ? 2 : 0;
		$b_bonus = $b_style ? 2 : 0;
		if ( $p_style ) { $p_notes[] = 'Stilvorteil +2'; }
		if ( $b_style ) { $b_notes[] = 'Stilvorteil +2'; }

		// Rundenfähigkeiten
		foreach ( array( 'p', 'b' ) as $side ) {
			$card  = 'p' === $side ? $p : $b;
			$own   = 'p' === $side ? $pb : $bb;
			$other = 'p' === $side ? $bb : $pb;
			$add   = 0;
			$n     = null;
			if ( 'first_round' === $card['ability'] && 0 === $i ) { $add = 3; $n = 'Früher Vogel +3'; }
			if ( 'last_round' === $card['ability'] && 2 === $i ) { $add = 3; $n = 'Letzter Zug +3'; }
			if ( 'underdog' === $card['ability'] && $other >= $own + 2 ) { $add = 3; $n = 'Glanzmoment +3'; }
			if ( $add ) {
				if ( 'p' === $side ) { $p_bonus += $add; $p_notes[] = $n; } else { $b_bonus += $add; $b_notes[] = $n; }
			}
		}

		$pt = $pb + $p_bonus + $pd;
		$bt = $bb + $b_bonus + $bd;

		if ( $pt > $bt ) {
			$winner = 'player';
		} elseif ( $bt > $pt ) {
			$winner = 'boss';
		} elseif ( 'win_ties' === $p['ability'] ) {
			$winner = 'player';
			$p_notes[] = 'Last Draw: gewinnt das Unentschieden';
		} elseif ( 'win_ties' === $b['ability'] ) {
			$winner = 'boss';
		} else {
			$winner = 'tie';
		}

		if ( 'player' === $winner ) { $pw++; }
		if ( 'boss' === $winner ) { $bw++; }

		$rounds[] = array(
			'player' => array( 'key' => $p['key'], 'base' => $pb, 'bonus' => $p_bonus, 'die' => $pd, 'total' => $pt, 'notes' => $p_notes ),
			'boss'   => array( 'key' => $b['key'], 'base' => $bb, 'bonus' => $b_bonus, 'die' => $bd, 'total' => $bt, 'notes' => $b_notes ),
			'winner' => $winner,
		);
	}

	$outcome = $pw > $bw ? 'win' : ( $bw > $pw ? 'loss' : 'draw' );
	return array( 'rounds' => $rounds, 'score' => array( $pw, $bw ), 'outcome' => $outcome );
}

/**
 * Duell ausführen.
 *
 * @param int   $user_id 0 = Gast (Probeduell mit Leihkarten, nicht gespeichert)
 * @param array $lineup  3 Kartenschlüssel in gewählter Reihenfolge
 */
function ldd_run_duel( $user_id, $lineup, $redo = false ) {
	global $wpdb;

	$lineup = array_values( array_unique( array_map( 'sanitize_key', (array) $lineup ) ) );
	if ( 3 !== count( $lineup ) ) {
		return new WP_Error( 'lineup', 'Wähle genau drei verschiedene Karten.', array( 'status' => 400 ) );
	}

	$available = ldd_available_duel_cards( $user_id );
	$player    = array();
	foreach ( $lineup as $key ) {
		if ( ! isset( $available[ $key ] ) ) {
			return new WP_Error( 'lineup', 'Diese Karte gehört nicht zu deiner Sammlung.', array( 'status' => 400 ) );
		}
		$player[] = array( 'key' => $key ) + $available[ $key ];
	}

	$redo = $redo && $user_id && ldd_can_use_test_tools( $user_id );
	if ( $user_id && ! $redo ) {
		$existing = ldd_get_today_duel( $user_id );
		if ( $existing ) {
			return new WP_Error( 'already_fought', 'Du hast heute schon gegen den Boss gekämpft. Morgen hast du den nächsten Versuch.', array(
				'status' => 409,
				'duel'   => ldd_duel_response( $existing, $user_id ),
			) );
		}
	}

	$boss_key = ldd_current_boss_key();
	$boss     = array();
	foreach ( ldd_bosses()[ $boss_key ]['cards'] as $key => $card ) {
		$boss[] = array( 'key' => $key ) + $card;
	}
	// Reihenfolge des Bosses erst jetzt zufällig festlegen.
	for ( $i = count( $boss ) - 1; $i > 0; $i-- ) {
		$j = random_int( 0, $i );
		list( $boss[ $i ], $boss[ $j ] ) = array( $boss[ $j ], $boss[ $i ] );
	}

	$result = ldd_resolve_duel( $player, $boss );

	if ( ! $user_id ) {
		$result['guest']   = true;
		$result['reward']  = null;
		return $result;
	}

	$first_win_this_week = 'win' === $result['outcome'] && ! ldd_has_won_this_week( $user_id );

	$seq = 0;
	if ( $redo ) {
		$seq = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COALESCE(MAX(seq), -1) + 1 FROM ' . ldd_duel_table() . ' WHERE user_id = %d AND duel_date = %s',
			$user_id,
			ldd_today()
		) );
	}

	$ok = $wpdb->insert( ldd_duel_table(), array(
		'user_id'    => $user_id,
		'duel_date'  => ldd_today(),
		'week'       => ldd_week_key(),
		'seq'        => $seq,
		'boss_key'   => $boss_key,
		'outcome'    => $result['outcome'],
		'log'        => wp_json_encode( $result ),
		'created_at' => current_time( 'mysql' ),
	), array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ) );

	if ( ! $ok ) {
		$existing = ldd_get_today_duel( $user_id );
		return new WP_Error( 'already_fought', 'Du hast heute schon gekämpft.', array(
			'status' => 409,
			'duel'   => $existing ? ldd_duel_response( $existing, $user_id ) : null,
		) );
	}

	if ( $first_win_this_week ) {
		ldd_add_bonus_draw( $user_id, 1 );
	}

	$result['guest']  = false;
	$result['reward'] = $first_win_this_week ? 'Bonus-Zug für Daily Draw' : null;
	$result['bonus_draws'] = ldd_get_bonus_draws( $user_id );
	$result['test_tools']  = ldd_can_use_test_tools( $user_id );
	return $result;
}

function ldd_duel_response( $row, $user_id ) {
	$result                = json_decode( $row['log'], true );
	$result['guest']       = false;
	$result['reward']      = null;
	$result['replay']      = true;
	$result['bonus_draws'] = ldd_get_bonus_draws( $user_id );
	$result['test_tools']  = ldd_can_use_test_tools( $user_id );
	return $result;
}

/* ---------------------------------------------------------------------------
 * REST
 * ------------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'lastdraw/v1', '/duel', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // Gäste: Probeduell mit Leihkarten
		'callback'            => function ( WP_REST_Request $request ) {
			$result = ldd_run_duel( get_current_user_id(), $request->get_param( 'lineup' ), (bool) $request->get_param( 'redo' ) );
			if ( is_wp_error( $result ) ) {
				$data = $result->get_error_data();
				return new WP_REST_Response( array(
					'error'   => $result->get_error_code(),
					'message' => $result->get_error_message(),
					'duel'    => $data['duel'] ?? null,
				), $data['status'] ?? 400 );
			}
			return rest_ensure_response( $result );
		},
	) );
} );
