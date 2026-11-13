# Testmatrix

Jede Zeile wird im DDEV (`https://sulu-bundles.ddev.site`) mit dem Consent-Bundle durchgespielt,
und zwar dreimal: **mit Einwilligung**, **ohne Einwilligung** und **nach Widerruf**. Die
Einwilligungs-Spalte nennt das erwartete Ergebnis für „ohne“ und „nach Widerruf“.

Voraussetzung für die Zeilen mit `walker.js`: `{{ wsc_elb_loader() }}` im Template und eine Adresse
von `walker.js` (Admin-Tab oder `walker_url`), Ablauf siehe `consent.md`. Die Ladebedingung lässt
sich mit einer Attrappe von `walker.js` prüfen (protokolliert nur den `elbLayer`); für die Zeilen mit
Collector-Log braucht es den echten Stack. Der Stand je Zeile steht in der letzten Spalte (`offen`, `ok`, `Fehler #n`).

## Gemeinsame Bedingungen (gelten für jede Zeile)

| Prüfung | Erwartung | Stand |
|---|---|---|
| Tagging aus (Standard) | HTML identisch mit dem ohne Bundle, keine `data-elb`-Attribute | ok (Unit-Tests, DDEV) |
| Erstbesuch ohne Entscheidung | kein `elb`-Aufruf, `walker.js` nicht angefragt | ok (DDEV, Attrappe, 2026-11-13) |
| Ohne Einwilligung (nur notwendig) | `walker.js` nicht angefragt, `walker consent` mit `false`/`false` | ok (DDEV, Attrappe, 2026-11-13) |
| Nur Analyse (Dienst `walkeros` fehlt im Banner) | `walker.js` lädt, `analytics: true`, Konsolenwarnung | ok (DDEV, Attrappe, 2026-11-13) |
| Nur Marketing | `walker.js` lädt, `analytics: false`, `marketing: true` | ok (DDEV, Attrappe, 2026-11-13) |
| Ohne Einwilligung, echter Stack | kein Request an die Collector-Subdomain | ok (Stack lokal, 2026-11-13: kein Request an `walker.js` oder `/collect`) |
| Nach Widerruf | `walker consent` mit `false`/`false` kommt an (ok, DDEV, Attrappe); ab dem Widerruf keine weiteren Requests an den Collector | ok (Stack lokal, 2026-11-13: nach Widerruf auch nach 15 s kein `POST /collect`) |
| Dienst `walkeros` abgewählt, nur Analyse | `walker.js` nicht geladen, `walker consent` mit `false`/`false`, auch nach Neuladen (`init`) | ok (DDEV, Consent-Bundle `v2026-11-4`, Attrappe, 2026-11-13) |
| Admin / Konsole | kein Tagging, keine Attribute | ok (Unit-Tests) |
| Admin-Tab „WalkerOS“: Adresse von `walker.js` | speichern, neu laden, ungültige Adresse (z. B. `javascript:`) wird abgelehnt, Admin-Wert vor YAML | ok (DDEV, 2026-11-13: `javascript:` abgelehnt, Admin-Wert vor YAML, nach Neuladen erhalten) |
| Attributwerte | Anführungszeichen, Semikolon, Umlaute brechen das HTML nicht | ok (Unit-Tests) |
| Datenschutz | keine Formularinhalte, E-Mail-Adressen, Telefonnummern, Namen in Attributen | ok (Unit-Tests, Code-Review) |

## Events

| Schalter | Seite | Schritte | Erwartetes Event | Stand |
|---|---|---|---|---|
| (walker.js) | beliebige Seite | Seite laden | `page view` mit `globals` | `page view` ok (Stack lokal, mit `session start`); `globals` am `<body>` vorhanden, im Log nicht sichtbar (Demo-Logger zeigt nur Name und Titel) |
| `search` | Suchergebnisseite | `?search=Begriff` laden | `search view` mit `term`, **nicht** bei leerem Feld | offen |
| `form_submit` | Seite mit Formular | Formular absenden, Bestätigung erscheint | `form submit` ohne Feldinhalte | offen |
| `newsletter_signup` | Seite mit Projektregel | Anmeldung absenden | `newsletter signup` | offen |
| `file_download` | Seite mit Sulu-Medienlink | Link klicken | `file download` mit `name`, `type`, `id` | offen |
| `link_outbound` | Seite mit externem Link | Link klicken | `link outbound` mit `host`, ohne Pfad und Query | offen |
| `link_outbound` | Link auf `internal_hosts` | Link klicken | kein Event | offen |
| `link_outbound` | Link auf `/shop-uebergang?ziel=…` | HTML ansehen | Link ohne `data-elb*` (#6) | offen |
| `contact_click` | Seite mit `mailto:` und `tel:` | beide klicken | `contact click` mit `kind`, ohne Adresse und Nummer | offen |
| `cta_click` | Seite mit Button | Button klicken | `cta click` mit `name` | offen |
| `teaser_click` | Seite mit Teaser | Teaser klicken | `teaser click` mit `name` | offen |
| `teaser_impression` | Seite mit Teaser | Teaser in den Sichtbereich scrollen | `teaser visible`, je Teaser einmal | offen |
| `video` | Seite mit YouTube, Vimeo, Datei-Video | abspielen, bis 25/50/75 %, Ende | `video start`, `progress` mit `percent`, `complete` | offen |
| `page_scroll` | lange Seite | bis ans Ende scrollen | `page scroll_25` bis `scroll_100`, je Stufe einmal | ok (Stack lokal, 2026-11-13, nach #32: je Stufe ein Event beim Erreichen) |
| `engagement` | beliebige Seite | 60 Sekunden warten | `page engaged_15`, `engaged_30`, `engaged_60` | ok (Stack lokal, 2026-11-13, nach #32: 15,0 s / 30,0 s / 60,4 s, je einmal) |
| `accordion_toggle` | Seite mit `<details>` | `<summary>` klicken | `accordion toggle` mit `name` | offen |
| `share_click` | Seite mit Teilen-Buttons | Button klicken | `share click` | offen |
| `user_data` | Seite mit Formular, E-Mail-Feld, `user_data` an | mit Marketing-Einwilligung absenden, Erfolgsbox | `user data` mit gehashter `email` (SHA-256 der Kleinbuchstaben-Adresse), kein Klartext im Request | offen (#23) |
| `user_data` | wie oben | ohne Marketing-Einwilligung oder nach Widerruf absenden | kein `user data`, nichts im `sessionStorage` | offen (#23) |
| `user_data` | wie oben, Schalter aus (Standard) | absenden | kein `data-wsc-userdata` am `<body>`, kein Event | ok (DDEV) |

## Schalter und Webspaces

| Prüfung | Erwartung | Stand |
|---|---|---|
| Einzelnes Event im Admin-Tab „WalkerOS“ aus | nur dieses Event verschwindet, die anderen bleiben | ok (DDEV, „Reading depth“ aus: Verweildauer bleibt) |
| Webspace A an, Webspace B aus | B ohne Attribute | offen |
| Reihenfolge der Einstellungen | Admin-Datenbank vor YAML-Webspace vor YAML-Standard | ok (Unit-Tests) |
| Sulu-HTTP-Cache (nicht Dev) | zweiter Aufruf liefert dasselbe ausgezeichnete HTML | ok (DDEV `prod`, `Age` > 0, HTML identisch) |
| Speichern im Admin-Tab „WalkerOS“ (nicht Dev) | gecachte Seiten fallen sofort aus dem Cache, nächster Aufruf zeigt die neue Einstellung | ok (DDEV `prod`, `Age` 0 nach dem Speichern) |

## Doppelte Belieferung

| Prüfung | Erwartung | Stand |
|---|---|---|
| Ziele im Stack (Matomo-Site, GA4) gegen die Sulu-Analytics-Verwaltung und Theme-Skripte | kein Ziel wird doppelt beliefert | offen |
