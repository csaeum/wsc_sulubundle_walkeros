# Testmatrix

Jede Zeile wird im DDEV (`https://sulu-bundles.ddev.site`) mit dem Consent-Bundle durchgespielt,
und zwar dreimal: **mit Einwilligung**, **ohne Einwilligung** und **nach Widerruf**. Die
Einwilligungs-Spalte nennt das erwartete Ergebnis für „ohne“ und „nach Widerruf“.

Voraussetzung für die Zeilen mit `walker.js`: Das Glue-Skript dieses Bundles (#23) lädt das
Skript (Ablauf siehe `consent.md`). Bis dahin sind nur die Spalten *Attribute im HTML*
prüfbar. Der Stand je Zeile steht in der letzten Spalte (`offen`, `ok`, `Fehler #n`).

## Gemeinsame Bedingungen (gelten für jede Zeile)

| Prüfung | Erwartung | Stand |
|---|---|---|
| Tagging aus (Standard) | HTML identisch mit dem ohne Bundle, keine `data-elb`-Attribute | ok (Unit-Tests, DDEV) |
| Ohne Einwilligung | kein Request an die Collector-Subdomain, `walker.js` nicht geladen | offen (#23) |
| Nach Widerruf | ab dem Widerruf keine weiteren Requests an den Collector | offen (#23) |
| Dienst `walkeros` abgewählt, Analyse akzeptiert | `walker.js` nicht geladen | offen (#23, Consent-Bundle #71) |
| Admin / Konsole | kein Tagging, keine Attribute | ok (Unit-Tests) |
| Attributwerte | Anführungszeichen, Semikolon, Umlaute brechen das HTML nicht | ok (Unit-Tests) |
| Datenschutz | keine Formularinhalte, E-Mail-Adressen, Telefonnummern, Namen in Attributen | ok (Unit-Tests, Code-Review) |

## Events

| Schalter | Seite | Schritte | Erwartetes Event | Stand |
|---|---|---|---|---|
| (walker.js) | beliebige Seite | Seite laden | `page view` mit `globals` | offen (#23) |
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
| `page_scroll` | lange Seite | bis ans Ende scrollen | `page scroll_25` bis `scroll_100`, je Stufe einmal | offen |
| `engagement` | beliebige Seite | 60 Sekunden warten | `page engaged_15`, `engaged_30`, `engaged_60` | offen |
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
