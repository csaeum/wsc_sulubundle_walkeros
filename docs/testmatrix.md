# Testmatrix

Jede Zeile wird im DDEV (`https://sulu-bundles.ddev.site`) mit dem Consent-Bundle durchgespielt,
und zwar dreimal: **mit Einwilligung**, **ohne Einwilligung** und **nach Widerruf**. Die
Einwilligungs-Spalte nennt das erwartete Ergebnis für „ohne“ und „nach Widerruf“.

Voraussetzung für die Zeilen mit `walker.js`: `{{ wsc_elb_loader() }}` im Template und eine Adresse
von `walker.js` (Admin-Tab oder `walker_url`), Ablauf siehe `consent.md`. Die Ladebedingung lässt
sich mit einer Attrappe von `walker.js` prüfen (protokolliert nur den `elbLayer`); für die Zeilen mit
Collector-Log braucht es den echten Stack.

Die Events dieser Tabelle laufen im DDEV über eine Testseite mit allen Elementen (`/walkeros-testseite`), Vorlage und Route in `docs/testseite.html.twig.txt` und `docs/testseite-route.yaml.txt` (nur Testprojekt, nicht Teil des Pakets). Ein kleiner Spion in der Seite merkt sich die per `sendBeacon` gesendeten Events in `sessionStorage`, damit man Nutzdaten auch über Seitenwechsel hinweg lesen kann, denn der Demo-Logger des Stacks zeigt nur Name und Titel. Der Stand je Zeile steht in der letzten Spalte (`offen`, `ok`, `Fehler #n`).

Die Shop-Events (Katalog in `docs/events.md`) prüft die Testseite `/walkeros-shop` mit von Hand gesetzten Attributen, Vorlage und Route in `docs/testseite-shop.html.twig.txt` und `docs/testseite-shop-route.yaml.txt`. Jede Gruppe löst per Klick aus. Geprüft gegen das GA4-Ziel des Stacks (Stack-PR #16): alle Events kommen mit Positionen und Summen an, `cart checkout` und `checkout step` gehen bewusst nicht an GA4. Gefunden: Bestellnummern aus reinen Ziffern verlieren führende Nullen.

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
| (walker.js) | beliebige Seite | Seite laden | `page view` mit `globals` | ok (Testseite, Stack lokal, 2026-11-13: `page view` mit `globals` `webspace` und `language`, dazu `session start`) |
| `search` | Suchergebnisseite | `?search=Begriff` laden | `search view` mit `term`, **nicht** bei leerem Feld | ok (Testseite, Stack lokal, 2026-11-13: `search view` mit `term` inkl. Sonderzeichen, ohne Suchbegriff kein Event) |
| `form_submit` | Seite mit Formular | Formular absenden, Bestätigung erscheint | `form submit` ohne Feldinhalte | ok (Testseite, Stack lokal, 2026-11-13: `form submit` mit Erfolgsbox `.iw-form-success`, ohne Feldinhalte; echtes Sulu-FormBundle-Formular 2026-11-13 ok: Seite `/walkeros-formular`, Absenden mit Einwilligung, Weiterleitung auf `?send=true`, Erfolgsbox `.iw-form-success` mit `data-elb="form"`, in Matomo `Form/submit`, Eintrag in `fo_dynamics` gespeichert) (2026-11-13 auch mit der echten Erfolgsbox des Tailwind-Themes `forms/_success.html.twig`; FormBundle ist seit 2026-11-13 im DDEV installiert, siehe `docs/setup.md`) |
| `newsletter_signup` | Seite mit Projektregel | Anmeldung absenden | `newsletter signup` | ok (Testseite, Stack lokal, 2026-11-13: `newsletter signup` nach Projektregel) |
| `file_download` | Seite mit Sulu-Medienlink | Link klicken | `file download` mit `name`, `type`, `id` | ok (Testseite, Stack lokal, 2026-11-13: `file download` mit `name`, `type`, `id`) |
| `link_outbound` | Seite mit externem Link | Link klicken | `link outbound` mit `host`, ohne Pfad und Query | ok (Testseite, Stack lokal, 2026-11-13: `link outbound` nur `host`, Pfad und Query fehlen) |
| `link_outbound` | Link auf `internal_hosts` | Link klicken | kein Event | ok (Testseite, Stack lokal, 2026-11-13: kein Event) |
| `link_outbound` | Link auf `/shop-uebergang?ziel=…` | HTML ansehen | Link ohne `data-elb*` (#6) | ok (Testseite, Stack lokal, 2026-11-13: Link ohne `data-elb*`, Klick ohne Event) |
| `contact_click` | Seite mit `mailto:` und `tel:` | beide klicken | `contact click` mit `kind`, ohne Adresse und Nummer | ok (Testseite, Stack lokal, 2026-11-13: `kind` mail und tel, ohne Adresse und Nummer) |
| `cta_click` | Seite mit Button | Button klicken | `cta click` mit `name` | ok (Testseite, Stack lokal, 2026-11-13: `cta click` mit `name`) |
| `teaser_click` | Seite mit Teaser | Teaser klicken | `teaser click` mit `name` | ok (Testseite, Stack lokal, 2026-11-13: `teaser click` mit `name`) |
| `teaser_impression` | Seite mit Teaser | Teaser in den Sichtbereich scrollen | `teaser visible`, je Teaser einmal | ok (Testseite, Stack lokal, 2026-11-13: `teaser visible` einmal) |
| `video` | Seite mit YouTube, Vimeo, Datei-Video | abspielen, bis 25/50/75 %, Ende | `video start`, `progress` mit `percent`, `complete` | ok (Testseite, Stack lokal, echtes Matomo, 2026-11-13: Datei-Video, YouTube und Vimeo liefern `start`, `progress` 25/50/75 und `complete`; Abspielen per Klick auf den Player, Springen per `postMessage`). Dabei Fehler gefunden und behoben: Vimeo meldet den Fortschritt als `playProgress`, das Skript wertete nur `timeupdate` aus |
| `page_scroll` | lange Seite | bis ans Ende scrollen | `page scroll_25` bis `scroll_100`, je Stufe einmal | ok (Stack lokal, 2026-11-13, nach #32: je Stufe ein Event beim Erreichen) |
| `engagement` | beliebige Seite | 60 Sekunden warten | `page engaged_15`, `engaged_30`, `engaged_60` | ok (Stack lokal, 2026-11-13, nach #32: 15,0 s / 30,0 s / 60,4 s, je einmal) |
| `accordion_toggle` | Seite mit `<details>` | `<summary>` klicken | `accordion toggle` mit `name` | ok (Testseite, Stack lokal, 2026-11-13: `accordion toggle` mit `name`) |
| `share_click` | Seite mit Teilen-Buttons | Button klicken | `share click` | ok (Testseite, Stack lokal, 2026-11-13: `share click`, ohne Felder wie in `events.md`) |
| `user_data` | Seite mit Formular, E-Mail-Feld, `user_data` an | mit Marketing-Einwilligung absenden, Erfolgsbox | `user data` mit gehashter `email` (SHA-256 der Kleinbuchstaben-Adresse), kein Klartext im Request | ok (Testseite, Stack lokal, 2026-11-13: `user data` mit `email` und `phone_number` als SHA-256 der normalisierten Werte, kein Klartext im Request; Newsletter nur `email`; Hash nach dem Senden aus `sessionStorage` entfernt) |
| `user_data` | wie oben | ohne Marketing-Einwilligung oder nach Widerruf absenden | kein `user data`, nichts im `sessionStorage` | ok (Testseite, Stack lokal, 2026-11-13: nur Analyse erteilt, kein `user data`, kein Hash im `sessionStorage`) |
| `user_data` | wie oben, Schalter aus (Standard) | absenden | kein `data-wsc-userdata` am `<body>`, kein Event | ok (DDEV) |

## Schalter und Webspaces

| Prüfung | Erwartung | Stand |
|---|---|---|
| Einzelnes Event im Admin-Tab „WalkerOS“ aus | nur dieses Event verschwindet, die anderen bleiben | ok (DDEV, „Reading depth“ aus: Verweildauer bleibt) |
| Webspace A an, Webspace B aus | B ohne Attribute | ok (DDEV, 2026-11-13: zweiter Webspace `website_b` auf `b.sulu-bundles.ddev.site`; A 37 `data-elb` mit `webspace:website`, B ohne Attribute und ohne Loader; B per YAML an: `webspace:website_b`) |
| Reihenfolge der Einstellungen | Admin-Datenbank vor YAML-Webspace vor YAML-Standard | ok (Unit-Tests) |
| Sulu-HTTP-Cache (nicht Dev) | zweiter Aufruf liefert dasselbe ausgezeichnete HTML | ok (DDEV `prod`, `Age` > 0, HTML identisch) |
| Speichern im Admin-Tab „WalkerOS“ (nicht Dev) | gecachte Seiten fallen sofort aus dem Cache, nächster Aufruf zeigt die neue Einstellung | ok (DDEV `prod`, `Age` 0 nach dem Speichern) |

## Echtlauf mit Matomo (lokal)

Stack und Matomo laufen lokal (`docs/lokal.md` im Stack-Repo). Geprüft am 2026-11-13 im Browser auf der Testseite, gelesen aus Matomo Live (Site 12):

| Prüfung | Erwartung | Stand |
|---|---|---|
| Alle Events der Tabelle „Events“ | je ein Ereignis in Matomo mit Kategorie, Aktion und Name | ok (CTA, Accordion, Share, Teaser click/visible, Contact mail/tel, Download pdf mit Dateiname, Search query, Form submit, Newsletter signup, Scroll 25–100, Engagement 15/30/60, Video start/progress/complete) |
| Externer Link | Outlink nur mit Host | ok (`https://example.org`, ohne Pfad und Query) |
| Link auf `internal_hosts` und Shop-Übergang | kein Event | ok |
| Seitenaufrufe | ein `page view` je Seite, keine Doppelzählung durch die Suche | ok (die Seite mit `?search=` zählt Matomo als einen Suchaufruf, dazu das Ereignis `Search`) |
| Widerruf der Einwilligung | danach kein Event mehr in Matomo | ok (nach `acceptCategory([])` kein Klick, kein Akkordeon, keine weitere Verweildauerstufe über 80 s) |
| Fremde Herkunft, Event ohne `analytics` | erreicht Matomo nicht | ok (Stack-Test, PR #13 im Stack-Repo) |

## Doppelte Belieferung

| Prüfung | Erwartung | Stand |
|---|---|---|
| Ziele im Stack (Matomo-Site, GA4) gegen die Sulu-Analytics-Verwaltung und Theme-Skripte | kein Ziel wird doppelt beliefert | ok im Testprojekt (2026-11-13): Tabelle `we_analytics` leer, das Tailwind-Theme enthält kein Tracking-Skript (nur das Consent-Bundle überschreibt die Sulu-Analytics-Vorlagen, consent-gesteuert). **Vor dem Live-Gang je Webspace erneut prüfen:** Steht in der Sulu-Analytics-Verwaltung ein Matomo-Eintrag für dieselbe Site wie im Stack, den Eintrag entfernen. GA4 bleibt im GTM-Stack |

## Datenschutz

| Prüfung | Erwartung | Stand |
|---|---|---|
| Personenbezogene Query-Parameter | Matomo speichert sie nicht | ok lokal (Site 12 mit „Ausgeschlossene Abfrageparameter“ `token,email,wsc_t,confirm,hash`: Seitenaufruf mit `?token=…&email=…&wsc_t=…&keep=1` erscheint als `?keep=1`). **Live in Matomo gleich einstellen** (Website verwalten → Ausgeschlossene Abfrageparameter), dazu die Parameter der eigenen Double-Opt-in-Links. Die Attribute der Seiten bleiben, die Entscheidung dazu steht in `Projekt.md` |
| Formularinhalte, E-Mail-Adressen, Namen | nicht in Attributen oder Events | ok (Events tragen nur Name und Art, geprüft in den Matomo-Echtläufen) |
| Übergangs-Token (#24) | ohne Einwilligung keine Kennung, nie im Cache | ok (`ShopHandoverTest`, DDEV mit Browser-Consent) |

### GA4-Mess-ID je Webspace (Stack-PR #16)

Geprüft im DDEV mit dem lokalen Stack, GA4-Test-Property und Testseite `/walkeros-shop` (Stand 2026-11-13):

| Fall | Erwartung | Stand |
|---|---|---|
| Webspace mit ID, Analyse erteilt | `walker.js?ga4=G-…`, gtag lädt mit dieser ID, Events kommen an | ok |
| Widerruf (nur notwendige Cookies) | kein weiteres Event an GA4 | ok |
| Danach nur Analyse erteilt | GA4 läuft wieder | ok |
| Webspace ohne ID | Adresse ohne Parameter, gtag lädt nicht, kein Event | ok |
| Tab im Admin (Feld „GA4-Mess-ID“, Speichern, ungültige ID abgelehnt) | Wert gespeichert und in Großbuchstaben normalisiert, Fehlermeldung bei `UA-…` | ok |

### Meta Pixel und Pinterest Tag je Webspace (Stack-PR #16)

Geprüft im DDEV mit dem lokalen Stack, Test-Pixel und Test-Tag, Testseite `/walkeros-shop` (Stand 2026-11-13):

| Fall | Erwartung | Stand |
|---|---|---|
| Webspace mit IDs, Marketing erteilt | `walker.js?…&meta=…&pinterest=…`, `fbq` und `pintrk` laden mit diesen IDs | ok |
| Meta-Events | `PageView`, `ViewContent`, `AddToCart`, `InitiateCheckout`, `Purchase` mit Wert, Währung, `contents` und Event-ID | ok |
| Pinterest-Events | `viewcategory`, `pagevisit`, `addtocart`, `checkout` mit `line_items`, Wert, Währung, `order_id` | ok |
| Widerruf (Marketing aus) | keine weitere Anfrage an Meta oder Pinterest, nach erneuter Zustimmung kommen die zurückgehaltenen Events nach | ok |
| Tab im Admin (Felder „Meta-Pixel-ID“, „Pinterest-Tag-ID“) | Felder sichtbar, gespeicherte IDs angezeigt | ok |
| Ankunft in Meta Events Manager und Pinterest Tag Helper | Events sichtbar | offen (Christian) |

### Serverweg ohne Browser-Pixel (Schalter `meta_server`, `pinterest_server`)

| Fall | Erwartung | Stand |
|---|---|---|
| Schalter an, keine ID, Marketing erteilt | `fbq`/`pintrk` laden nicht, `walker.js` sendet an den Collector, Cookies `_fbc`/`_fbp`/`_epik` gesetzt | ok (DDEV, Mock-Server, 2026-11-13) |
| Schalter an, ID gesetzt | beide Wege parallel, kein doppeltes Cookie | ok (DDEV: gleiche Event-ID bei Browser und Server, Mock-Server) |
| Marketing widerrufen | kein Event an die Conversions APIs, keine neuen Cookies | ok (DDEV: nach Widerruf nichts Neues am Mock-Server) |
| E-Mail-Hash nach Formular | folgendes Event trägt `em` (Attrappe im Stack) | im Stack lokal ok |

## Wiederholung 2026-12-06 (sulu-walkeros, Stack mit Matomo-Zuordnung für `video`)

- **Video:** Echter Klick auf den Player, Datei-Video bis zum Ende: `video start`, `progress` 25/50/75 und `complete` kommen in Matomo als `Video` / Aktion / `file:test` an. YouTube und Vimeo: `video start` per Klick auf den Player (der Rest ist derselbe Code wie beim Datei-Video, die Teilstücke eines langen Videos dauern zu lange zum Abwarten).
- **Testdatei:** `public/walkeros-test/test.mp4` ist nicht im Repo. Erzeugen: `ffmpeg -f lavfi -i testsrc=duration=8:size=320x180:rate=15 -f lavfi -i sine=frequency=440:duration=8 -c:v libx264 -pix_fmt yuv420p -c:a aac -shortest -movflags +faststart public/walkeros-test/test.mp4`.
- **Newsletter:** `newsletter signup` hat bewusst keine Standardregel (das Bundle kennt keine Newsletter-Vorlage). Jedes Projekt setzt die Regel nach `docs/events.md` (Abschnitt „Beispiel für `newsletter_signup`“). Im Stack ist `newsletter signup` seit `v2026-12-1` für Matomo zugeordnet.
- **`internal_hosts`:** Ohne Eintrag zählt jede fremde Domain als extern, auch der eigene Shop. Für einen Shop desselben Betreibers gehört seine Domain in `internal_hosts` (`README.md`, `docs/setup.md`).
