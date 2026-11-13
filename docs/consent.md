# Consent und Laden von walker.js

Dieses Bundle fragt **keine Einwilligung** ab. Es liest den Stand über die JS-Schnittstelle des
Consent-Bundles und lädt `walker.js` erst danach. Die Abhängigkeit geht nur in eine Richtung:
Das Consent-Bundle kennt dieses Bundle nicht.

| Aufgabe | Zuständig |
|---|---|
| Einwilligung einholen, Zustand bereitstellen | `wsc_sulubundle_orestbidacookieconsent` (JS-Schnittstelle Version 1, dort `docs/js-api.md`) |
| Dienst `walkeros` im Banner unter „Analyse“ (Transparenz, einzeln abwählbar) | `wsc_sulubundle_orestbidacookieconsent` ab `v2026-11-4` (#71); Hinweis unter „Marketing“: dort #73 |
| `elb`-Stub, `walker.js` nach Zustimmung laden, Consent weitergeben | dieses Bundle: `wsc_elb_loader()` und `walkeros-consent.js` (#23) |
| Attribute am HTML, Video- und User-Data-Skript | dieses Bundle |

**Warum nicht `scriptUrl` oder `wsc_consent_script` des Consent-Bundles:** Die laden je
Kategorie. `walker.js` soll bei `analytics` **oder** `marketing` laden, und
`elb('walker consent', …)` muss bei jeder Änderung laufen, auch beim Widerruf.

## Ladebedingung (Entscheidung #27, 2026-11-13)

`walker.js` startet, sobald der Besucher **Analyse oder Marketing** erteilt. Der Dienst `walkeros`
steht im Banner unter „Analyse“; wählt der Besucher ihn dort ab, zählt die Analyse-Zustimmung für
walkerOS nicht.

| Zustand | `walker.js` | `elb('walker consent', …)` |
|---|---|---|
| Marketing erteilt (mit oder ohne Analyse) | lädt | `marketing: true`, `analytics` wie unten |
| Nur Analyse, Dienst `walkeros` zugestimmt | lädt | `analytics: true`, `marketing: false` |
| Nur Analyse, Dienst `walkeros` abgewählt | lädt nicht | beides `false` |
| weder Analyse noch Marketing | lädt nicht | beides `false` |

Formal: `analytics = categories.analytics && services.walkeros !== false`,
`marketing = categories.marketing`, laden bei `analytics || marketing`.

- **Warum Marketing allein reicht:** walkerOS beliefert auch Marketing-Ziele (Google Ads, Meta,
  Pinterest). Der Web-Flow speichert Kennungen bei `analytics` oder `marketing` und prüft
  `event.consent` je Ziel; bei reiner Marketing-Zustimmung bekommen Analyse-Ziele nichts.
- **Warum `!== false` statt `=== true`:** Fehlt der Dienst im Banner eines Webspaces (bestehende
  Installation ohne Nachpflege), entscheidet die Kategorie, mit Warnung in der Konsole. Nur eine
  ausdrückliche Abwahl verhindert das Laden.
- **Widerruf nach dem Laden:** `walker.js` bleibt geladen, bekommt aber den neuen Stand; der Flow
  sendet dann an kein Ziel mehr, dessen Kategorie fehlt. Kennungen im Speicher löscht ein Widerruf
  laut walkerOS-Doku nicht (offen, Stack `analytics-walkeros` #11).

## Ablauf

1. Das Theme setzt `{{ wsc_elb_loader() }}` **direkt nach** `{{ wsc_cookie_consent() }}`
   ([theme.md](theme.md)). Ausgabe: `<script defer src="/bundles/wscsuluwalkeros/walkeros-consent.js"
   data-walker="…">`, dazu `data-video` bzw. `data-userdata`, wenn die Events `video` bzw.
   `user_data` eingeschaltet sind. Kein Inline-JavaScript, die Adressen stehen in Attributen.
2. `walkeros-consent.js` setzt den `elb`-Stub (`window.elbLayer`), damit Aufrufe vor dem Laden von
   `walker.js` nicht verloren gehen.
3. `window.wscConsent.subscribe(fn)` liefert den Zustand, auch den gespeicherten eines
   wiederkehrenden Besuchers (`reason: 'init'`), und jede Änderung. `wsc_cookie_consent()` bindet
   die Schnittstelle per `defer` ein, ohne Warteschlange; fehlt sie, lädt das Skript nichts und
   warnt in der Konsole.
4. `fn` ruft **immer** `elb('walker consent', { analytics, marketing, ga4, meta, pinterest, metaServer, pinterestServer })` auf (Tabelle oben), auch
   mit `false`, nur so kommt ein Widerruf an. `ga4` ist der Schalter des GA4-Ziels im Stack: `true`
   nur mit Analyse-Einwilligung **und** einer GA4-Mess-ID des Webspaces (`data-ga4`, wird als `?ga4=` an
   die Adresse von `walker.js` gehängt). Ein einzelner Schlüssel, weil mehrere Schlüssel in der
   `consent`-Angabe eines Ziels als „oder“ gelten. Genauso `meta` und `pinterest`: `true` nur mit
   Marketing-Einwilligung **und** einer Pixel- bzw. Tag-ID des Webspaces (`data-meta`, `data-pinterest`,
   als `?meta=` und `?pinterest=` an der Adresse von `walker.js`). `metaServer` und `pinterestServer` sind die Schalter der
   serverseitigen Ziele im Stack: `true` nur mit Marketing-Einwilligung **und** eingeschaltetem Serverweg des Webspaces (`data-meta-server`,
   `data-pinterest-server`), **ohne** dass eine ID nötig ist. Ist der Serverweg an und der Browser-Pixel nicht (keine ID), setzt das Skript
   mit Marketing-Einwilligung die Cookies `_fbc`/`_fbp` (Meta) bzw. `_epik` (Pinterest) aus `fbclid`/`epik` der Seitenadresse.
5. `walker.js` wird **einmalig** geladen, sobald die Ladebedingung erfüllt ist. Ohne Einwilligung
   geht kein Request an den Collector. Erstbesucher ohne Entscheidung: nichts passiert.
6. **Danach** werden `walkeros-video.js` und `walkeros-userdata.js` geladen (falls übergeben),
   nie vorher. `walkeros-userdata.js` prüft die Marketing-Einwilligung selbst nochmals.

## Kategorien

| Consent-Bundle | walkerOS (`event.consent`) |
|---|---|
| `analytics` | `analytics` |
| `marketing` | `marketing` |
| `necessary`, `comfort`, `socialmedia` | werden nicht weitergegeben |

Die Namen müssen zu den Kategorien im Flow des Stacks (`Docker-Stacks/analytics-walkeros`)
passen. `event.consent` reist mit jedem Event, der Server prüft pro Event.

## Video-Skript

`walkeros-video.js` (Auslieferung nach `bin/console assets:install` unter
`/bundles/wscsuluwalkeros/walkeros-video.js`) ruft nur `elb()` auf. Es setzt voraus, dass
`walker.js` und der Stub vorhanden sind; `walkeros-consent.js` lädt es deshalb erst nach
`walker.js` (nur bei eingeschaltetem Event `video`). YouTube und Vimeo erscheinen ohnehin erst nach Zustimmung; das Skript wartet auf
die Adresse des Frames.

## Skript für Enhanced Conversions

`walkeros-userdata.js` (unter `/bundles/wscsuluwalkeros/walkeros-userdata.js`) wird wie das
Video-Skript **nach** `walker.js` geladen, nur wenn der Webspace `user_data` eingeschaltet hat
(Opt-in, siehe `events.md`). Es sendet nur mit Marketing-Einwilligung und prüft sie selbst über
`window.wscConsent.has('marketing')`. Den Dienst `walkeros` prüft es nicht: Der steht unter
„Analyse“, und Marketing allein reicht laut Ladebedingung.

## Übergang in den Shop

Die Besucher-Kennung reist über die ungecachte Route `/shop-uebergang` dieses Bundles (#24)
in den Shop, als signierter Token und **nur mit Einwilligung** (`analytics` oder
`marketing`). Aufteilung und Gründe: `architecture.md`, Abschnitt „Übergang in den Shop (#6)“.

## Prüfen (Akzeptanz aus #11)

- Ohne Einwilligung: im Netzwerk-Tab kein Request an die Collector-Domain.
- Nach Zustimmung: `walker.js` lädt, `page view` kommt im Collector an, danach die Events dieses Bundles.
- Neuladen mit gespeicherter Einwilligung: `walker.js` lädt wieder (`reason: 'init'`).
- Widerruf: `elb('walker consent', { analytics: false, marketing: false })`, danach keine
  weiteren Events.
- Dienst `walkeros` abgewählt, nur Analyse akzeptiert: kein `walker.js`.
- Nur Marketing akzeptiert: `walker.js` lädt, `event.consent` hat `analytics: false`.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und derselbe Dienst über die
  Sulu-Analytics-Verwaltung oder ein Theme-Skript).

**Stand:** Umgesetzt in #23. Die Ladebedingung ist mit Node gegen die Tabelle oben geprüft, die
Twig-Ausgabe per PHPUnit. Der Echtlauf im DDEV mit Consent-Bundle `v2026-11-4`, `walker.js` und
Collector steht aus (`testmatrix.md`).
