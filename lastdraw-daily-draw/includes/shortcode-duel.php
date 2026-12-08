<?php
/**
 * [lastdraw_duel] – Boss der Woche
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'lastdraw_duel', function () {
	if ( ! ldd_is_visible() ) {
		return '';
	}
	wp_enqueue_style( 'ldd', LDD_URL . 'assets/css/daily-draw.css', array(), LDD_VERSION );
	wp_enqueue_script( 'ldd-common', LDD_URL . 'assets/js/ldd-common.js', array(), LDD_VERSION, true );
	wp_enqueue_script( 'ldd-duel', LDD_URL . 'assets/js/duel.js', array( 'ldd-common' ), LDD_VERSION, true );

	$user_id  = get_current_user_id();
	$boss_key = ldd_current_boss_key();
	$boss     = ldd_bosses()[ $boss_key ];
	$settings = ldd_settings();

	$boss_cards = array();
	foreach ( $boss['cards'] as $key => $card ) {
		$boss_cards[] = ldd_boss_card_payload( $key, $card );
	}

	$collection = $user_id ? ldd_get_collection( $user_id ) : array();
	$pool       = array();
	foreach ( ldd_available_duel_cards( $user_id ) as $key => $card ) {
		$payload = isset( ldd_cards()[ $key ] ) ? ldd_card_payload( $key ) : ldd_loaner_payload( $key, $card );
		$payload['qty'] = $collection[ $key ] ?? 0;
		$pool[] = $payload;
	}

	$today    = $user_id ? ldd_get_today_duel( $user_id ) : null;
	$draw_url = get_option( 'ldd_page_id' ) ? get_permalink( (int) get_option( 'ldd_page_id' ) ) : '';

	wp_add_inline_script( 'ldd-duel', 'window.LDDDUEL = ' . wp_json_encode( array(
		'endpoint'   => esc_url_raw( rest_url( 'lastdraw/v1/duel' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'loggedIn'   => (bool) $user_id,
		'accountUrl' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url(),
		'drawUrl'    => $draw_url,
		'backImage'  => LDD_URL . 'assets/img/ld-icon.png',
		'boss'       => array( 'name' => $boss['name'], 'cards' => $boss_cards ),
		'pool'       => $pool,
		'today'      => $today ? ldd_duel_response( $today, $user_id ) : null,
		'testTools'  => ldd_can_use_test_tools( $user_id ),
		'wonWeek'    => $user_id ? ldd_has_won_this_week( $user_id ) : false,
	) ) . ';', 'before' );

	$leaders = ldd_leaderboard( 10 );
	$monday  = wp_date( 'j.n.', strtotime( 'next monday', current_time( 'timestamp' ) ) );

	ob_start();
	?>
	<div class="ldd ldd-duel" id="ldd-duel">
		<?php echo ldd_hidden_notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<header class="ldd-head">
			<h1 class="ldd-title">Duell</h1>
			<p class="ldd-lead">Stell drei Karten aus deiner Sammlung gegen den Boss der Woche. Wer zwei von drei Runden gewinnt, gewinnt das Duell.</p>
			<?php if ( $settings['test_mode'] ) : ?>
				<p class="ldd-testnote">Testphase: Es werden noch keine echten Preise vergeben.</p>
			<?php endif; ?>
		</header>

		<section class="ldd-boss" style="--hue: <?php echo (int) $boss['hue']; ?>">
			<div class="ldd-boss__intro">
				<p class="ldd-boss__label">Boss der Woche, bis <?php echo esc_html( $monday ); ?></p>
				<h2 class="ldd-boss__name"><?php echo esc_html( $boss['name'] ); ?></h2>
				<p class="ldd-boss__text"><?php echo esc_html( $boss['text'] ); ?></p>
				<p class="ldd-boss__hint">Der Boss spielt diese drei Karten. In welcher Reihenfolge, entscheidet er erst beim Duell.</p>
			</div>
			<div class="ldd-boss__cards" data-duel-boss></div>
		</section>

		<section class="ldd-block ldd-setup" data-duel-setup>
			<h2>Deine Aufstellung</h2>
			<ol class="ldd-lineup" data-duel-lineup>
				<li class="ldd-lineup__slot"><span>Runde 1</span></li>
				<li class="ldd-lineup__slot"><span>Runde 2</span></li>
				<li class="ldd-lineup__slot"><span>Runde 3</span></li>
			</ol>
			<div class="ldd-setup__actions">
				<button type="button" class="button ldd-draw-btn" data-duel-start disabled>Duell starten</button>
				<?php if ( ldd_can_use_test_tools( $user_id ) ) : ?>
					<div class="ldd-testtools">
						<span class="ldd-testtools__label">Testwerkzeuge (nur Testphase)</span>
						<button type="button" class="ldd-tool" data-duel-redo hidden>Nochmals kämpfen</button>
					</div>
				<?php endif; ?>
			</div>
			<p class="ldd-setup__hint" data-duel-hint>
				<?php if ( ! $user_id ) : ?>
					Ohne Konto spielst du ein Probeduell mit Leihkarten. <a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() ); ?>">Mit Konto</a> kämpfst du mit deiner eigenen Sammlung.
				<?php elseif ( count( $collection ) < 3 ) : ?>
					Du hast noch weniger als drei Karten, deshalb leiht dir der Laden drei Leihkarten. <?php if ( $draw_url ) : ?><a href="<?php echo esc_url( $draw_url ); ?>">Zieh täglich eine Karte</a>, um deine Sammlung aufzubauen.<?php endif; ?>
				<?php else : ?>
					Tippe auf drei Karten, um sie in die Aufstellung zu legen. Nochmals tippen entfernt sie.
				<?php endif; ?>
			</p>
			<h3 class="ldd-pool__title">Deine Karten</h3>
			<ul class="ldd-pool" data-duel-pool></ul>
		</section>

		<section class="ldd-arena" data-duel-arena hidden>
			<div class="ldd-arena__score">
				<span class="ldd-arena__who">Du</span>
				<span class="ldd-arena__points" data-duel-score>0 : 0</span>
				<span class="ldd-arena__who"><?php echo esc_html( $boss['name'] ); ?></span>
			</div>
			<p class="ldd-arena__round" data-duel-round></p>
			<div class="ldd-arena__field">
				<div class="ldd-arena__side ldd-arena__side--player" data-duel-player></div>
				<div class="ldd-arena__vs">VS</div>
				<div class="ldd-arena__side ldd-arena__side--boss" data-duel-bossslot></div>
			</div>
			<div class="ldd-arena__calc">
				<div data-duel-calc-player></div>
				<div data-duel-calc-boss></div>
			</div>
			<button type="button" class="ldd-tool ldd-arena__skip" data-duel-skip>Überspringen</button>
			<div class="ldd-arena__end" data-duel-end></div>
			<ol class="ldd-arena__log" data-duel-log></ol>
		</section>

		<section class="ldd-block">
			<h2>So funktioniert's</h2>
			<p class="ldd-rules">Jede Runde zählt <strong>Kraft + Bonus + Würfel (1 bis 4)</strong>. Der höhere Wert gewinnt die Runde. Jede Karte hat einen Stil, und wie bei Schere-Stein-Papier gibt der passende Stil +2 Kraft:</p>
			<p class="ldd-styles">
				<span class="ldd-style-turnier">Turnier</span> schlägt <span class="ldd-style-handel">Handel</span>,
				<span class="ldd-style-handel">Handel</span> schlägt <span class="ldd-style-sammeln">Sammeln</span>,
				<span class="ldd-style-sammeln">Sammeln</span> schlägt <span class="ldd-style-turnier">Turnier</span>.
			</p>
			<p class="ldd-rules">Seltenere Karten haben Fähigkeiten, die auf der Karte stehen. Ein Duell pro Tag. Wer den Boss in einer Woche zum ersten Mal besiegt, bekommt einen <strong>Bonus-Zug für Daily Draw</strong>.</p>
		</section>

		<section class="ldd-block">
			<h2>Rangliste dieser Woche</h2>
			<?php if ( $leaders ) : ?>
				<ol class="ldd-leaders">
					<?php foreach ( $leaders as $i => $l ) : ?>
						<li><span class="ldd-leaders__pos"><?php echo (int) $i + 1; ?></span><span class="ldd-leaders__name"><?php echo esc_html( ldd_public_name( $l['user_id'] ) ); ?></span><span class="ldd-leaders__val"><?php echo esc_html( sprintf( 1 === $l['attempts'] ? '%d Versuch' : '%d Versuche', $l['attempts'] ) ); ?></span></li>
					<?php endforeach; ?>
				</ol>
			<?php else : ?>
				<p class="ldd-rules">Diese Woche hat noch niemand den Boss besiegt. Sei der Erste.</p>
			<?php endif; ?>
		</section>
	</div>
	<?php
	return ob_get_clean();
} );
