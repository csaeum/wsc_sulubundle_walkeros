# Projekt: WSC Sulu WalkerOS Bundle

**Repository:** `Sulu-Bundles/wsc_sulubundle_walkeros` (Forgejo: git.domain.xx)
**Autor:** Christian Säum – Christian.Saeum@Web-SEO-Consulting.eu
**Lizenz:** AGPL-3.0-or-later (GNU Affero General Public License v3)
**Roadmap:** Issue #1, Phasen als Issues #2–#7

---

## Zweck des Projekts

Ein Sulu-3-Bundle, das Sulu-Websites mit **walkerOS-Attributen (`data-elb`)** auszeichnet.
`walker.js` liest diese Attribute im Browser und erzeugt daraus Content-Events, **ohne
eigenes JavaScript im Theme**. Die Events gehen an den walkerOS-Stack
(`Docker-Stacks/analytics-walkeros`) und von dort an GA4, Matomo, Meta, Pinterest usw.
GA4 und Google Ads bedient walkerOS im Browser über `@walkeros/web-destination-gtag`.

Das Bundle ersetzt langfristig den GTM-`dataLayer` des alten `wsc_sulubundle_consentanalytics`.
Das wird nicht weiterentwickelt (Archivierung geplant); für Sulu gibt es nur noch das
Consent-Bundle und dieses Bundle.

**Das Bundle fragt keine Einwilligung ab.** Die holt das Consent-Bundle ein (siehe unten).
Dieses Bundle liest den Stand über dessen JS-Schnittstelle `window.wscConsent` und lädt
`walker.js` erst danach (#23). Ohne Einwilligung sind die Attribute nur toter HTML-Text.

```
Sulu-Templates des Projekts ── Twig-Funktionen dieses Bundles ── data-elb-Attribute
Response-Listener dieses Bundles ── Downloads und externe Links automatisch auszeichnen
Consent-Bundle ── window.wscConsent ── Glue-Skript dieses Bundles (#23) ── walker.js nach Einwilligung
walker.js ── POST https://collect.example.com/collect ── walkerOS-Stack ── Matomo, Meta, Pinterest, …
```

Die Templates gehören dem Projekt, nicht dem Bundle. Das Bundle liefert deshalb
**Twig-Funktionen und einen Listener, keine überschriebenen Templates.**

---

## Eckdaten

| Merkmal | Wert |
|---|---|
| Bundle-Klasse | `WSCSuluWalkerOSBundle` |
| Namespace | `WSC\SuluWalkerOSBundle` |
| Composer-Name | `wsc/sulu-walkeros-bundle` |
| Typ | `symfony-bundle` |
| Sulu | ~3.0 (DDEV-Stand: `~3.0.6`) |
| PHP | 8.4 (`strict_types=1`, durchgängige Type-Hints) |
| Framework | Symfony, Twig |
| Datenbank | MariaDB 11.8 (das Bundle selbst legt voraussichtlich keine Tabellen an) |
| walkerOS | Doku-Stand v4.9 (`walker.js`, `@walkeros/*`) |
| Lokale Umgebung | DDEV, Testprojekt `~/Entwicklungsumgebung/ddev/sulu-bundles/` |
| Code-Qualität | PHP-CS-Fixer (@PSR-12 + AGPL-Header), PHPStan Level 8, PHPUnit |
| CI | Forgejo Actions, Self-hosted Runner (siehe `CICD-Actions.md`) |
| Versionsformat | `vYYYY-MM-X` (siehe „Versionierung") |
| Release | Composer-Paket via `git archive` |

---

## Abhängigkeiten und Testumgebung

### Pflicht-Partner im DDEV

Das Bundle wird in einem **aktuellen Sulu** im DDEV getestet, zusammen mit:

| Bundle | Rolle | Quelle |
|---|---|---|
| `wsc/sulu-orestbida-cookie-consent-bundle` | **Consent Manager**, Pflicht. Liefert die Einwilligung und die JS-Schnittstelle, über die `walker.js` erst nach Zustimmung geladen wird | `Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent` (Forgejo) |
| `itech-world/sulu-tailwind-theme-bundle` | Theme-Basis, auf der die meisten Inhalte aufbauen | `steeven-th/SuluTailwindThemeBundle`, Branch `feat/3.0.0` |
| `wsc/sulu-walkeros-bundle` | dieses Bundle | lokales Path-Repository |

### Stand des DDEV-Projekts `sulu-bundles` (geprüft am 2026-11-10)

- PHP 8.4, nginx-fpm, MariaDB 11.8, `sulu/sulu ~3.0.6`
- Bereits eingebunden: `itech-world/sulu-tailwind-theme-bundle` (`@dev`),
  `wsc/sulu-orestbida-cookie-consent-bundle` (`@dev`), `wsc/sulu-sylius-headless-bundle` (`@dev`)
- Unter `packages/` liegen die drei Bundle-Kopien (Path-Repositories). Das Tailwind-Bundle
  ist keine Git-Arbeitskopie, sondern eine Kopie des Branches `feat/3.0.0`
  (Stand 2026-11-10: Commit `b06d581` vom 2026-11-06, per `rsync` eingespielt). Die eigenen
  Dateien `AGENTS.md`, `CLAUDE.md`, `.claude/` und `Projekt.md` bleiben dabei erhalten.
  Erneutes Einspielen: Branch in ein leeres Verzeichnis klonen, per `rsync --delete` mit
  diesen Ausnahmen spiegeln, dann `composer update itech-world/sulu-tailwind-theme-bundle`.
- Der Branch bringt neue Formulare und Controller mit. Ob neue Doctrine-Migrationen
  anstehen, ist noch nicht geprüft und wird nur nach Bestätigung ausgeführt.
- **Dieses Bundle fehlt noch** und wird in Phase 1 (#2) eingebunden.
- Quellcode wird ausschliesslich unter `Forgejo/` editiert und per `rsync` nach `packages/`
  gespiegelt, nie im DDEV bearbeitet.

### Analytics-Stack

`Docker-Stacks/analytics-walkeros` (`flow.json`, `web/flow.web.json`) ist das Gegenstück:
Event-Namen und Felder dieses Bundles müssen zu den Mappings dort passen. Abweichungen im
Stack werden dort als eigenes Issue erfasst, nicht in diesem Repo gelöst.

---

## Event-Katalog (Vorschlag, verbindlich wird `docs/events.md`)

Gleiche Ereignisse wie im alten GTM-`dataLayer`, damit GTM und walkerOS im Parallelbetrieb
vergleichbar sind. Schema von walkerOS: **Entität + Aktion**.

| Event | Ort | Auslöser | Weg |
|---|---|---|---|
| `page view` | jede Seite | automatisch durch `walker.js` | globals |
| `search` | Suchergebnisseite | beim Laden | Twig-Funktion |
| `form submit` | Formulare des Sulu-FormBundle | Absenden | Twig-Funktion |
| `file download` | Links auf Sulu-Medien | Klick | Listener |
| `link outbound` | Links auf fremde Domains | Klick | Listener |
| `video start` / `progress` / `complete` | eingebettete Videos | Abspielen | Twig-Funktion |
| `page scroll` | Lesetiefe 25/50/75/100 % | Sichtbarkeit von Markern | Twig-Funktion |
| `teaser click` | Teaser, Snippets, Navigation | Klick | Twig-Funktion |

---

## Phasen

Jede Phase hat ein Issue (Label `Phase/N`). Die Phasen tragen **keine** festen
Versionsnummern — die Version ergibt sich aus dem Release-Datum (siehe „Versionierung").

| Phase | Issue | Inhalt |
|---|---|---|
| 1 – Grundgerüst | #2 | Bundle-Skeleton, Doku, CI, DDEV-Einbindung, Schalter pro Webspace (Standard: aus) |
| 2 – Grundattribute | #3 | `data-elbglobals`, Twig-Funktionen, `docs/events.md`, `docs/theme.md` |
| 3 – Automatische Auszeichnung | #4 | Response-Listener für Downloads und externe Links |
| 4 – Interaktionen | #5 | Formulare, Suche, Videos, Lesetiefe |
| 5 – Übergang in den Shop | #6 | walkerOS-Besucher-Kennung an Sylius übergeben |
| 6 – Prüfung und Release | #7 | Testmatrix, Datenschutz-Check, Release-Job, GitHub-Mirror |

Dazu ohne eigene Phase: #23 (`walker.js` nach Einwilligung laden) und #24 (Shop-Übergang
mit Token, Umsetzung von #6). Beide kamen am 2026-11-12 aus dem archivierten
`consentanalytics` (#47, #48) hierher.

Abhängigkeiten außerhalb dieses Repos: `wsc_sulubundle_orestbidacookieconsent` #71
(Dienst `walkeros` im Standard-Datensatz), `Docker-Stacks/analytics-walkeros` #11
(Geräte-Kennung als Cookie), `wsc_syliusbundle_consentanalytics` #5 und #17.

---

## walkerOS-Grundlagen für die Umsetzung

Quellen: [walkerOS-Doku](https://www.walkeros.io/docs/) und
[Diskussion #757](https://github.com/elbwalker/walkerOS/discussions/757) mit den Tipps des
Hauptentwicklers.

### Attribute

```html
<div data-elb="ENTITY"
     data-elb-ENTITY="key:value;key2:value2"
     data-elbaction="TRIGGER:ACTION"
     data-elbcontext="key:value"
     data-elbglobals="key:value"></div>
```

- `data-elb` setzt die Entität; erlaubt sind Buchstaben, Ziffern, `_` und `-`
  (`shopping_cart`, nicht `shopping cart`). Ohne `data-elb` ist die Entität `page`.
- `data-elbaction` gilt für die nächste Entität, `data-elbactions` für alle darüber
  (nur `click` und `submit`).
- `data-elbglobals` gilt seitenweit für jedes Event, `data-elbcontext` nur innerhalb des Elements.
- Trigger: `load`, `click`, `impression`, `visible`, `hover`, `submit`, `scroll(depth)`,
  `wait(ms)`, `pulse(ms)`. Es gibt **kein** `data-elbvisible`; Sichtbarkeit ist der Trigger
  `visible` in `data-elbaction`.
- `page view` erzeugt `walker.js` selbst, dafür ist kein Attribut nötig.

### Regeln für Werte (Falle beim Twig-Escaping)

- Zahlen mit Punkt, ohne Tausendertrenner und Währungszeichen. `119,90` kommt als Text an.
- Im Attributwert: `\;` für Semikolon, `\'` für Apostroph, `\\` für Backslash, zusätzlich das
  übliche HTML-Escaping. Ein Doppelpunkt braucht kein Escaping. Die Twig-Funktionen des
  Bundles kapseln das, damit Theme-Entwickler es nicht selbst tun müssen.
- Auf Listenseiten steht kein `load:view` in jedem Teaser, sonst sendet jede Box ein
  eigenes Event.

### Consent

- walkerOS entbindet nicht von der Einwilligung: Geräte-Kennung, Bildschirmgröße, Sprache
  und Zeitzone fallen unter § 25 TDDDG (keine Rechtsberatung).
- `event.consent` reist mit jedem Event; der Server prüft pro Event. Die Kategorienamen
  im Flow müssen zu denen des Consent-Bundles passen (`analytics`, `marketing`).
- Die Anbindung an `elb('walker consent', {...})` liegt in diesem Bundle (#23): Es hängt sich
  an `window.wscConsent` des Consent-Bundles und prüft den Dienst `walkeros`
  (`state.services`), nicht nur die Kategorie. Das Consent-Bundle kennt dieses Bundle nicht.

### Ziele

- **GA4/Google Ads:** im Browser über `@walkeros/web-destination-gtag`. Für GA4 gibt es keine
  Server-Destination.
- **Matomo:** serverseitig über `@walkeros/server-destination-api` (im Stack bestätigt) oder
  im Browser über `@walkeros/web-destination-matomo` (Beta, ohne E-Commerce).
- **Nie dasselbe Ziel doppelt beliefern:** Schickt walkerOS an eine Matomo-Site oder GA4,
  darf derselbe Dienst nicht zusätzlich über die Sulu-Analytics-Verwaltung (vom Consent-Bundle
  consent-gesteuert ausgespielt) oder ein Theme-Skript beliefert werden. Wird in #7 geprüft.

---

## Architektur-Grundsätze (getroffene Entscheidungen)

- **Twig-Funktionen und Listener statt überschriebener Templates** — die Templates gehören
  dem Projekt, das Bundle darf sie nicht anfassen.
- **Keine eigene Einwilligung, Abhängigkeit nur in eine Richtung** — das Consent-Bundle holt
  die Einwilligung ein, dieses Bundle liest sie über `window.wscConsent` und lädt `walker.js`
  erst danach. Eigene Skripte nur als externe Dateien (CSP ohne `unsafe-inline`).
  *Geändert am 2026-11-12:* Bis dahin galt „nur Attribute, kein Skript“, weil
  `consentanalytics` `walker.js` laden sollte. Das wird archiviert; das Consent-Bundle lädt
  per `scriptUrl` nur je Kategorie und gibt keinen Widerruf an walkerOS weiter.
- **Tagging standardmäßig aus, pro Webspace schaltbar, jedes Event einzeln abschaltbar.**
  Bei „aus" geben Twig-Funktionen und Listener nichts aus, das HTML ist identisch mit dem
  ohne Bundle.
- **Datenschutz zuerst:** keine Formularinhalte (auch nicht gekürzt oder gehasht), keine
  E-Mail-Adressen, keine Namen in Attributen; bei Links nur Ziel-Host ohne Pfad und Query.
  Personenbezogene Query-Parameter (Double-Opt-in) werden **in den Zielsystemen** aus der URL
  gefiltert (GA4, Matomo), nicht durch Auslassen der Attribute: `walker.js` sendet den
  `page view` mit URL ohnehin.
- **Ausnahme Enhanced Conversions (`user_data`):** Für GA4 und Google Ads kann je Webspace als
  Opt-in (Standard aus) die gehashte E-Mail und Telefonnummer eines erfolgreich abgesendeten
  Formulars gesendet werden, nur mit Marketing-Einwilligung, nie im Klartext und nie in
  Attributen. Grund: Google verlangt diese Daten für den erweiterten Abgleich, das
  Shopware-Plugin `wsc_swplugin_datalayerga4matomo` verfährt genauso, und zusammen mit dem
  Headless-Bundle (Sylius) soll der Weg einheitlich sein.
- **Vorhandene `data-elb`-Attribute werden nie überschrieben**, damit das Theme gezielt
  abweichen kann.
- **HTML-Parser statt regulärer Ausdrücke** im Listener; er läuft nur für HTML-Antworten der
  Website und vor dem Sulu-HTTP-Cache.
- **`docs/events.md` ist die einzige Quelle** für Event-Namen und Felder, sobald #3 abgeschlossen ist.
- **Keine echten Domains:** Domains, Kundennamen und sonstige Kundendaten erscheinen in Code,
  Doku, Tests, Commits und Issues nur als Platzhalter (`example.com`, `domain.xx`,
  `kunde.xx`, `max@domain.xx`).
- **Keine Secrets im Repo.**
- **Qualitäts-Gates in der CI:** php-cs-fixer (PSR-12 + AGPL-Header), PHPStan Level 8,
  PHPUnit, dazu `composer audit`, Gitleaks, Trivy, Semgrep. Tests laufen gegen Mocks, nie
  gegen eine laufende Sulu-Instanz.
- **Auslieferung als Composer-Paket** (kein ZIP zum Entpacken), Entwicklungsdateien per
  `.gitattributes export-ignore` ausgeschlossen.

---

## Versionierung

- Format: **`vYYYY-MM-X`** — Jahr, Monat, laufende Nummer **innerhalb des Monats**,
  beginnend bei `1` (Beispiel: `v2026-11-1`, `v2026-11-2`, `v2026-12-1`)
- Nach jedem abgeschlossenen Bugfix oder Feature wird `X` um eins erhöht; im neuen Monat
  beginnt `X` wieder bei `1`
- Ersetzt für dieses Projekt das globale Schema `x.x.PATCH`
- Kein `version`-Feld in der `composer.json`, die Version kommt aus dem Git-Tag
- Composer akzeptiert das Format als Tag-Version (zu prüfen mit `composer validate` im DDEV);
  welche Versions-Constraints Projekte zum Einbinden nutzen, wird beim ersten Release
  festgelegt und in der `README.md` dokumentiert

---

## Projektstruktur (Soll-Zustand nach Phase 1)

```
~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_walkeros/   ← Bundle-Quellcode
~/Entwicklungsumgebung/ddev/sulu-bundles/                              ← DDEV-Testumgebung
```

```
composer.json                  # wsc/sulu-walkeros-bundle, AGPL-3.0-or-later
src/
  WSCSuluWalkerOSBundle.php
  DependencyInjection/
  Twig/                        # wsc_elb_* Funktionen
  EventListener/               # Response-Listener (Downloads, externe Links)
  Resources/config/            # services, Konfiguration pro Webspace
  Resources/public/            # optionales Mini-Skript für Videos (nur elb()-Aufrufe)
tests/
docs/                          # setup.md, architecture.md, events.md, theme.md, testmatrix.md
.forgejo/workflows/            # CI-Pipeline (Stufe 1)
.github/workflows/             # Release-Prüfung (Stufe 2, nur Tags)
```

---

## Dokumentation im Repository

| Datei | Inhalt | Status |
|---|---|---|
| `Projekt.md` | diese Datei — Zweck, Eckdaten, Phasen, Entscheidungen | **vorhanden** |
| `AGENTS.md` / `CLAUDE.md` | Verweis auf die globalen Regeln und Projektdateien | **vorhanden** |
| `CICD-Actions.md` | CI/CD-Pipeline (Forgejo Stufe 1, GitHub Stufe 2) | vorhanden, **muss auf dieses Bundle angepasst werden** (enthält noch Texte des Consent-Bundles) |
| `STATUS.md` | Übergabe: aktueller Stand, nächster Schritt, Stolperfallen | fehlt, Phase 1 |
| `README.md` | Zweck, Voraussetzungen, Installation, Konfiguration | geplant (Phase 1) |
| `docs/setup.md` | DDEV-Testprojekt und Einbindung des Bundles | geplant (Phase 1) |
| `docs/architecture.md` | Aufbau und Zusammenspiel mit Consent-Bundle und Stack | geplant (Phase 1) |
| `docs/events.md` | Event-Katalog (Entität, Aktion, Auslöser, Felder) | geplant (Phase 2) |
| `docs/theme.md` | Anleitung für Theme-Entwickler | geplant (Phase 2) |
| `docs/testmatrix.md` | Testmatrix für den Release | geplant (Phase 6) |

Entscheidungen werden **mit Begründung** festgehalten, offene Schritte im jeweiligen Issue —
nicht in dieser Datei. Den lebenden Projektstand liefert immer `STATUS.md`.
