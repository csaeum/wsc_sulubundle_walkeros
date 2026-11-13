# Consent und Laden von walker.js

Dieses Bundle fragt **keine Einwilligung** ab. Es liest den Stand über die JS-Schnittstelle des
Consent-Bundles und lädt `walker.js` erst danach. Die Abhängigkeit geht nur in eine Richtung:
Das Consent-Bundle kennt dieses Bundle nicht.

| Aufgabe | Zuständig |
|---|---|
| Einwilligung einholen, Zustand bereitstellen | `wsc_sulubundle_orestbidacookieconsent` (JS-Schnittstelle Version 1, dort `docs/js-api.md`) |
| Dienst `walkeros` im Banner (Transparenz, einzeln abwählbar) | `wsc_sulubundle_orestbidacookieconsent` #71 (Standard-Datensatz) |
| `elb`-Stub setzen, `walker.js` nach Zustimmung laden, Consent weitergeben | dieses Bundle, #23 (**geplant**) |
| Attribute am HTML, Video- und User-Data-Skript | dieses Bundle |

**Warum nicht `scriptUrl` oder `wsc_consent_script` des Consent-Bundles:** Die laden je
Kategorie. `walker.js` soll bei `analytics` **oder** `marketing` laden, und
`elb('walker consent', …)` muss bei jeder Änderung laufen, auch beim Widerruf.

## Ablauf

1. Im `<head>` zuerst der `elb`-Stub, damit frühe Aufrufe nicht verloren gehen:
   `window.elbLayer = window.elbLayer || []; window.elb = window.elb || function () { window.elbLayer.push(arguments); };`
2. `window.wscConsent.subscribe(fn)` liefert den Zustand, auch den gespeicherten eines
   wiederkehrenden Besuchers (`reason: 'init'`), und jede Änderung. Vorhanden ist
   `window.wscConsent` nur, wenn `wsc-consent-api.js` geladen ist; vor dem Zugriff prüfen.
   `wsc_cookie_consent()` bindet es per `defer` ein, ohne Warteschlange: Das Glue-Skript muss
   ebenfalls `defer` sein und im Dokument **nach** `wsc_cookie_consent()` stehen.
3. Erlaubt ist walkerOS, wenn der Dienst `walkeros` zugestimmt ist (`state.services.walkeros`,
   Besucher können einzelne Dienste einer Kategorie abwählen) **und** `analytics` oder
   `marketing` erteilt ist. Fehlt der Dienst im Banner, wird nichts geladen (Konsolenwarnung).
4. `fn` gibt den Stand **immer** weiter, auch mit `false`, nur so kommt ein Widerruf an:
   `elb('walker consent', { analytics: …, marketing: … })`, bei abgewähltem Dienst beide `false`.
5. `walker.js` wird **einmalig** geladen, sobald walkerOS erlaubt ist. Sonst geht kein Request
   an den Collector.
6. **Danach** werden `walkeros-video.js` und (nur mit `marketing`) `walkeros-userdata.js`
   geladen, nie vorher.

```js
// Skizze, Umsetzung in #23
window.wscConsent && window.wscConsent.subscribe(function (state) {
    var allowed = state.services.walkeros === true;
    var consent = {
        analytics: allowed && state.categories.analytics,
        marketing: allowed && state.categories.marketing,
    };
    elb('walker consent', consent);
    if ((consent.analytics || consent.marketing) && !window.wscWalkerLoaded) {
        window.wscWalkerLoaded = true;
        load(walkerUrl, function () { load('/bundles/wscsuluwalkeros/walkeros-video.js'); });
    }
});
```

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
`walker.js` und der Stub vorhanden sind, und gehört deshalb in den Ladeschritt **nach**
`walker.js`. YouTube und Vimeo erscheinen ohnehin erst nach Zustimmung; das Skript wartet auf
die Adresse des Frames.

## Skript für Enhanced Conversions

`walkeros-userdata.js` (unter `/bundles/wscsuluwalkeros/walkeros-userdata.js`) wird wie das
Video-Skript **nach** `walker.js` geladen, aber nur, wenn `marketing` erteilt ist. Es ist nur
aktiv, wenn der Webspace `user_data` eingeschaltet hat (Opt-in, siehe `events.md`), und prüft
die Marketing-Einwilligung selbst über `window.wscConsent.has('marketing')` nochmals.
Mit #23 kommt die Prüfung des Dienstes `walkeros` dazu.

## Übergang in den Shop

Die Besucher-Kennung reist über die ungecachte Route `/shop-uebergang` dieses Bundles (#24,
**geplant**) in den Shop, als signierter Token und **nur mit Einwilligung** (`analytics` oder
`marketing`). Aufteilung und Gründe: `architecture.md`, Abschnitt „Übergang in den Shop (#6)“.

## Prüfen (Akzeptanz aus #11)

- Ohne Einwilligung: im Netzwerk-Tab kein Request an die Collector-Domain.
- Nach Zustimmung: `walker.js` lädt, `page view` kommt im Collector an, danach die Events dieses Bundles.
- Neuladen mit gespeicherter Einwilligung: `walker.js` lädt wieder (`reason: 'init'`).
- Widerruf: `elb('walker consent', { analytics: false, marketing: false })`, danach keine
  weiteren Events.
- Dienst `walkeros` abgewählt, Kategorie `analytics` akzeptiert: kein `walker.js`.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und derselbe Dienst über die
  Sulu-Analytics-Verwaltung oder ein Theme-Skript).

**Stand:** Die Schnittstelle des Consent-Bundles ist geprüft (2026-11-13, Version 1 mit
`services`). Der Echtlauf mit `walker.js` und Collector steht aus, bis #23 umgesetzt ist.
