<?php
/**
 * Einstellungen und Übersicht: WooCommerce → Daily Draw
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Daily Draw', 'Daily Draw', 'manage_woocommerce', 'ldd', 'ldd_admin_page' );
}, 60 );

add_action( 'admin_post_ldd_save', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'ldd_save' );

	$settings = array(
		'visibility'   => ( isset( $_POST['visibility'] ) && 'public' === $_POST['visibility'] ) ? 'public' : 'hidden',
		'test_mode'    => empty( $_POST['test_mode'] ) ? 0 : 1,
		'daily_cap'    => max( 0, absint( $_POST['daily_cap'] ?? 3 ) ),
		'min_amount'   => max( 0, (float) ( $_POST['min_amount'] ?? 30 ) ),
		'valid_days'   => max( 1, absint( $_POST['valid_days'] ?? 30 ) ),
		'address_days' => max( 1, absint( $_POST['address_days'] ?? 30 ) ),
		'test_tools_all' => empty( $_POST['test_tools_all'] ) ? 0 : 1,
	);
	$was_public = ldd_is_public();
	update_option( 'ldd_settings', $settings );
	// Beim Veröffentlichen: Menüpunkte und AGB-/Datenschutz-Abschnitte ergänzen.
	if ( ! $was_public && 'public' === $settings['visibility'] ) {
		ldd_add_menu_item();
		ldd_append_legal();
		ldd_append_legal_duel();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ldd&saved=1' ) );
	exit;
} );

function ldd_admin_page() {
	global $wpdb;
	$s     = ldd_settings();
	$table = ldd_table();

	$stats = $wpdb->get_results( "SELECT rarity, COUNT(*) AS n FROM {$table} GROUP BY rarity", ARRAY_A );
	$today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE draw_date = %s", ldd_today() ) );
	$rows  = $wpdb->get_results( "SELECT d.*, u.user_email FROM {$table} d LEFT JOIN {$wpdb->users} u ON u.ID = d.user_id ORDER BY d.id DESC LIMIT 50", ARRAY_A );
	$cards = ldd_cards();
	?>
	<div class="wrap">
		<h1>Daily Draw</h1>
		<?php if ( isset( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success"><p>Gespeichert.</p></div>
		<?php endif; ?>

		<?php if ( 'public' !== $s['visibility'] ) : ?>
			<div class="notice notice-error"><p><strong>Versteckt:</strong> Daily Draw und Duell sind für Besucher, Kunden und Suchmaschinen unsichtbar (Seiten 404, keine Menüpunkte, kein Teaser, keine Abschnitte in AGB/Datenschutz, keine API). Nur Administratoren und Shop-Manager sehen die Spielseiten:
				<?php foreach ( ldd_page_ids() as $pid ) : ?>
					<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></a>
				<?php endforeach; ?>
			</p></div>
		<?php endif; ?>
		<?php if ( $s['test_mode'] ) : ?>
			<div class="notice notice-info"><p><strong>Testphase aktiv:</strong> Es werden keine echten Gutscheine erstellt. Die Preise auf der Spielseite sind als Beispiele markiert.</p></div>
		<?php else : ?>
			<div class="notice notice-warning"><p><strong>Echte Preise aktiv:</strong> Seltene Züge erzeugen einlösbare WooCommerce-Gutscheine. Passt vorher die Teilnahmebedingungen in den AGB an.</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ldd_save">
			<?php wp_nonce_field( 'ldd_save' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Sichtbarkeit</th><td>
					<label><input type="radio" name="visibility" value="hidden" <?php checked( 'public' !== $s['visibility'] ); ?>> Versteckt (nur Admins und Shop-Manager)</label><br>
					<label><input type="radio" name="visibility" value="public" <?php checked( 'public', $s['visibility'] ); ?>> Öffentlich</label>
					<p class="description">Beim Wechsel auf „Öffentlich“ werden Menüpunkte sowie die Abschnitte in AGB und Datenschutz ergänzt, falls sie noch fehlen.</p>
				</td></tr>
				<tr><th>Testphase</th><td><label><input type="checkbox" name="test_mode" value="1" <?php checked( $s['test_mode'] ); ?>> Keine echten Preise vergeben</label></td></tr>
				<tr><th>Testwerkzeuge</th><td><label><input type="checkbox" name="test_tools_all" value="1" <?php checked( $s['test_tools_all'] ); ?>> „Nochmals ziehen“ und „Zurücksetzen“ für alle eingeloggten Konten freigeben</label><p class="description">Sonst nur für Administratoren und Shop-Manager. Funktioniert nur, solange die Testphase aktiv ist.</p></td></tr>
				<tr><th>Max. Gutscheine pro Tag</th><td><input type="number" min="0" name="daily_cap" value="<?php echo esc_attr( $s['daily_cap'] ); ?>" class="small-text"> <span class="description">über alle Spieler zusammen</span></td></tr>
				<tr><th>Mindestbestellwert</th><td>CHF <input type="number" min="0" step="0.05" name="min_amount" value="<?php echo esc_attr( $s['min_amount'] ); ?>" class="small-text"></td></tr>
				<tr><th>Gültigkeit Gutschein</th><td><input type="number" min="1" name="valid_days" value="<?php echo esc_attr( $s['valid_days'] ); ?>" class="small-text"> Tage</td></tr>
				<tr><th>Sperrfrist pro Adresse</th><td><input type="number" min="1" name="address_days" value="<?php echo esc_attr( $s['address_days'] ); ?>" class="small-text"> Tage <span class="description">1 Gutschein pro Lieferadresse in diesem Zeitraum</span></td></tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>

		<h2>Statistik</h2>
		<p>Züge heute: <strong><?php echo (int) $today; ?></strong></p>
		<ul>
			<?php foreach ( $stats as $st ) : ?>
				<li><?php echo esc_html( ldd_rarities()[ $st['rarity'] ]['label'] ?? $st['rarity'] ); ?>: <?php echo (int) $st['n']; ?></li>
			<?php endforeach; ?>
		</ul>

		<h2>Letzte 50 Züge</h2>
		<table class="widefat striped">
			<thead><tr><th>Datum</th><th>Konto</th><th>Karte</th><th>Seltenheit</th><th>Gutschein</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5">Noch keine Züge.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['created_at'] ); ?></td>
					<td><?php echo esc_html( $r['user_email'] ?: '#' . $r['user_id'] ); ?></td>
					<td><?php echo esc_html( $cards[ $r['card_key'] ]['name'] ?? $r['card_key'] ); ?></td>
					<td><?php echo esc_html( ldd_rarities()[ $r['rarity'] ]['label'] ?? $r['rarity'] ); ?></td>
					<td><?php echo $r['coupon_code'] ? '<code>' . esc_html( $r['coupon_code'] ) . '</code>' : '–'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
