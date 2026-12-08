<?php
/**
 * [lastdraw_daily_draw]        – das Spiel mit Sammlung und Preisliste
 * [lastdraw_daily_draw_teaser] – kleiner Hinweis, z. B. für die Startseite
 */

defined( 'ABSPATH' ) || exit;

function ldd_enqueue() {
	wp_enqueue_style( 'ldd', LDD_URL . 'assets/css/daily-draw.css', array(), LDD_VERSION );
	wp_enqueue_script( 'ldd-common', LDD_URL . 'assets/js/ldd-common.js', array(), LDD_VERSION, true );
	wp_enqueue_script( 'ldd', LDD_URL . 'assets/js/daily-draw.js', array( 'ldd-common' ), LDD_VERSION, true );
}

add_shortcode( 'lastdraw_daily_draw', function () {
	if ( ! ldd_is_visible() ) {
		return '';
	}
	ldd_enqueue();

	$user_id = get_current_user_id();
	$today   = $user_id ? ldd_get_today_draw( $user_id ) : null;
	$cards   = array();
	foreach ( array_keys( ldd_cards() ) as $key ) {
		$cards[] = ldd_card_payload( $key );
	}

	$config = array(
		'endpoint'   => esc_url_raw( rest_url( 'lastdraw/v1/draw' ) ),
		'resetEndpoint' => esc_url_raw( rest_url( 'lastdraw/v1/reset' ) ),
		'testTools'  => ldd_can_use_test_tools( $user_id ),
		'bonusDraws' => $user_id ? ldd_get_bonus_draws( $user_id ) : 0,
		'duelUrl'    => get_option( 'ldd_duel_page_id' ) ? get_permalink( (int) get_option( 'ldd_duel_page_id' ) ) : '',
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'loggedIn'   => (bool) $user_id,
		'accountUrl' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url(),
		'backImage'  => LDD_URL . 'assets/img/ld-icon.png',
		'cards'      => $cards,
		'today'      => $today ? ldd_draw_response( $today, $user_id ) : null,
		'collection' => $user_id ? ldd_get_collection( $user_id ) : new stdClass(),
	);
	wp_add_inline_script( 'ldd', 'window.LDD = ' . wp_json_encode( $config ) . ';', 'before' );

	$rarities = ldd_rarities();
	$total    = array_sum( wp_list_pluck( $rarities, 'weight' ) );
	$prizes   = ldd_prizes();
	$coupons  = $user_id ? ldd_get_coupons( $user_id ) : array();
	$settings = ldd_settings();
	$agb_id   = (int) get_option( 'woocommerce_terms_page_id' );

	ob_start();
	?>
	<div class="ldd" id="ldd">
		<?php echo ldd_hidden_notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<header class="ldd-head">
			<h1 class="ldd-title">Daily Draw</h1>
			<p class="ldd-lead">Jeden Tag eine Karte. Sammle alle <?php echo count( $cards ); ?> Last-Draw-Karten.</p>
			<?php if ( $settings['test_mode'] ) : ?>
				<p class="ldd-testnote">Testphase: Es werden noch keine echten Preise vergeben.</p>
			<?php endif; ?>
		</header>

		<section class="ldd-stage" aria-live="polite">
			<div class="ldd-deck" data-ldd-deck>
				<div class="ldd-card ldd-card--stack" aria-hidden="true"></div>
				<div class="ldd-card ldd-card--stack" aria-hidden="true"></div>
				<div class="ldd-flip" data-ldd-flip>
					<div class="ldd-flip__inner">
						<div class="ldd-card ldd-card--back"><img src="<?php echo esc_url( LDD_URL . 'assets/img/ld-icon.png' ); ?>" alt=""></div>
						<div class="ldd-flip__front" data-ldd-front></div>
					</div>
				</div>
			</div>
			<div class="ldd-panel">
				<button type="button" class="button ldd-draw-btn" data-ldd-draw>Karte ziehen</button>
				<?php if ( ldd_can_use_test_tools( $user_id ) ) : ?>
					<div class="ldd-testtools">
						<span class="ldd-testtools__label">Testwerkzeuge (nur Testphase)</span>
						<button type="button" class="ldd-tool" data-ldd-redraw hidden>Nochmals ziehen</button>
						<button type="button" class="ldd-tool ldd-tool--danger" data-ldd-reset>Sammlung zurücksetzen</button>
					</div>
				<?php endif; ?>
				<div class="ldd-result" data-ldd-result></div>
			</div>
		</section>

		<?php if ( $user_id ) : ?>
		<section class="ldd-block">
			<h2>Deine Sammlung <span class="ldd-count" data-ldd-count></span></h2>
			<ul class="ldd-collection" data-ldd-collection></ul>
		</section>
		<?php if ( $coupons ) : ?>
		<section class="ldd-block">
			<h2>Deine Gutscheine</h2>
			<ul class="ldd-coupons">
				<?php foreach ( $coupons as $c ) : ?>
					<li><code><?php echo esc_html( $c['coupon_code'] ); ?></code> <?php echo esc_html( $prizes[ $c['prize_key'] ]['label'] ?? '' ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php endif; ?>
		<?php endif; ?>

		<section class="ldd-block">
			<h2>Seltenheiten und Preise</h2>
			<table class="ldd-odds">
				<thead><tr><th>Seltenheit</th><th>Chance</th><th>Preis</th></tr></thead>
				<tbody>
				<?php foreach ( $rarities as $key => $r ) : ?>
					<tr>
						<td><span class="ldd-dot" style="--c: <?php echo esc_attr( $r['color'] ); ?>"></span><?php echo esc_html( $r['label'] ); ?></td>
						<td><?php echo esc_html( round( $r['weight'] / $total * 100, 1 ) ); ?> %</td>
						<td>
							<?php if ( isset( $prizes[ $key ] ) ) : ?>
								<?php echo esc_html( $prizes[ $key ]['label'] ); ?>
								<?php if ( $settings['test_mode'] ) : ?><span class="ldd-example">(Beispiel, Testphase: keine echten Preise)</span><?php endif; ?>
							<?php else : ?>
								Karte für die Sammlung
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="ldd-rules">
				Ein Zug pro Tag und Kundenkonto, gratis und ohne Kaufpflicht. Ohne Konto ist ein Probezug ohne Gewinnchance möglich.
				<?php if ( ! $settings['test_mode'] ) : ?>
					Gutscheine gelten <?php echo (int) $settings['valid_days']; ?> Tage ab einem Bestellwert von CHF <?php echo esc_html( $settings['min_amount'] ); ?>, einmal pro Lieferadresse innerhalb von <?php echo (int) $settings['address_days']; ?> Tagen.
				<?php endif; ?>
				<?php if ( $agb_id ) : ?>
					Es gelten die <a href="<?php echo esc_url( get_permalink( $agb_id ) ); ?>#daily-draw">Teilnahmebedingungen in den AGB</a>.
				<?php endif; ?>
			</p>
		</section>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'lastdraw_daily_draw_teaser', function () {
	// Teaser nur, wenn das Spiel öffentlich ist (auch Admins sehen ihn sonst nicht,
	// damit die Startseite so aussieht wie für Besucher).
	if ( ! ldd_is_public() ) {
		return '';
	}
	$page_id = (int) get_option( 'ldd_page_id' );
	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return '';
	}
	wp_enqueue_style( 'ldd', LDD_URL . 'assets/css/daily-draw.css', array(), LDD_VERSION );

	$user_id = get_current_user_id();
	$done    = $user_id && ldd_get_today_draw( $user_id );

	ob_start();
	?>
	<a class="ldd-teaser" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">
		<span class="ldd-teaser__card" aria-hidden="true"><img src="<?php echo esc_url( LDD_URL . 'assets/img/ld-icon.png' ); ?>" alt=""></span>
		<span class="ldd-teaser__text">
			<strong>Daily Draw</strong>
			<span><?php echo $done ? 'Heute schon gezogen. Morgen wartet die nächste Karte.' : 'Deine Karte für heute liegt bereit. Zieh sie.'; ?></span>
		</span>
		<span class="ldd-teaser__cta"><?php echo $done ? 'Zur Sammlung' : 'Jetzt ziehen'; ?></span>
	</a>
	<?php
	return ob_get_clean();
} );
