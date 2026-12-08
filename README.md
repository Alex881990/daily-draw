# Last Draw – Daily Draw

WordPress-Plugin für den Onlineshop [lastdraw.ch](https://lastdraw.ch) (WooCommerce): ein kleines Sammelkartenspiel, das Kundinnen und Kunden täglich auf die Seite zurückholt. Entwickelt von Alex Sierra.

> Testphase: Es werden keine echten Preise vergeben.

| Täglicher Zug | Sammlung | Boss-Duell |
|---|---|---|
| ![Daily Draw](docs/daily-draw.jpg) | ![Sammlung](docs/sammlung.jpg) | ![Duell](docs/duell.jpg) |

## Funktionen

**Daily Draw**
- Pro Kundenkonto ein Kartenzug pro Tag (Schweizer Zeit), Gäste können einen Probezug machen
- Fünf Seltenheiten mit gewichteter Ziehung (Common 55 %, Uncommon 25 %, Rare 13 %, Super Rare 5 %, Secret Rare 2 %), animiertes Aufdecken
- Persönliche Sammlung pro Konto
- Gutscheine über WooCommerce (`WC_Coupon`) für seltene Karten, mit Tageslimit, Mindestbestellwert, Gültigkeit und einer Einlösung pro Lieferadresse (für den Livebetrieb vorbereitet, in der Testphase deaktiviert)

**Duell**
- Wöchentlich wechselnder Boss, gegen den man mit Karten aus der eigenen Sammlung antritt; Gäste spielen mit Leihkarten
- Kampfsystem mit Kraft, Würfel, drei Stilen nach dem Prinzip Schere-Stein-Papier und zwölf Fähigkeiten; die Berechnung läuft serverseitig
- Wöchentliche Rangliste (Vorname und Initiale oder anonyme Spielernummer), Bonuszug für den ersten Sieg gegen den Boss

**Betrieb**
- Sichtbarkeit umschaltbar: in der Testphase nur für Admins und Shop-Manager, später öffentlich
- Einstellungsseite im WordPress-Backend, Testwerkzeuge (nochmals ziehen, zurücksetzen)
- Bei Aktivierung: eigene Datenbanktabellen, Spielseiten, Menüeintrag sowie passende Abschnitte für AGB und Datenschutzerklärung

## Technik

- PHP 8, WordPress-Plugin-API, WooCommerce
- REST-Endpunkte unter `lastdraw/v1` (`/draw`, `/duel`, `/reset`), Absicherung über WordPress-Nonces und Berechtigungsprüfungen
- Eigene Tabellen über `dbDelta`, alle Abfragen mit `$wpdb->prepare`
- Probezüge von Gästen begrenzt über einen nicht rückrechenbaren Hash der IP-Adresse (24 h, ohne die IP zu speichern)
- Frontend in Vanilla JavaScript und CSS, Shortcodes `[lastdraw_daily_draw]`, `[lastdraw_daily_draw_teaser]` und `[lastdraw_duel]`

## Aufbau

```
lastdraw-daily-draw/
├── lastdraw-daily-draw.php   Plugin-Header, Einstellungen
├── includes/
│   ├── cards.php             Karten, Seltenheiten, Stile, Fähigkeiten
│   ├── draw.php, db.php      Ziehung und Datenzugriff
│   ├── duel.php              Duell-Logik, Bosse, Rangliste
│   ├── coupons.php           WooCommerce-Gutscheine
│   ├── rest.php              REST-Endpunkte
│   ├── shortcode*.php        Ausgabe im Frontend
│   ├── visibility.php        Sichtbarkeit und Testphase
│   ├── admin.php, setup.php  Backend und Aktivierung
│   └── legal-*.html          Texte für AGB und Datenschutz
└── assets/                   CSS, JavaScript, Bilder
```

## Installation

Ordner `lastdraw-daily-draw` nach `wp-content/plugins/` kopieren und im WordPress-Backend aktivieren. WooCommerce wird vorausgesetzt.

## Entstehung

Entwickelt im September 2026 für den Onlineshop lastdraw.ch: zuerst das tägliche Kartenziehen, danach das Boss-Duell und die Sichtbarkeitssteuerung für die Testphase. Bis zur Veröffentlichung auf GitHub im Dezember 2026 lief die Entwicklung ohne Versionsverwaltung, deshalb beginnt der Verlauf erst hier.
