# Consent und Laden von walker.js

Dieses Bundle lädt **kein Skript** und fragt **keine Einwilligung** ab. Es erzeugt nur
`data-elb`-Attribute (tot, solange `walker.js` fehlt). Den Rest erledigen zwei andere Stellen,
die Abhängigkeit geht nur in eine Richtung:

| Aufgabe | Zuständig |
|---|---|
| Einwilligung einholen, Zustand bereitstellen | `wsc_sulubundle_orestbidacookieconsent` (JS-Schnittstelle Version 1, dort `docs/js-api.md`) |
| `elb`-Stub setzen, `walker.js` nach Zustimmung laden, Consent weitergeben | `wsc_sulubundle_consentanalytics` #47 |
| Attribute am HTML, Video-Skript | dieses Bundle |

## Ablauf

1. Im `<head>` zuerst der `elb`-Stub, damit frühe Aufrufe nicht verloren gehen:
   `window.elbLayer = window.elbLayer || []; window.elb = window.elb || function () { window.elbLayer.push(arguments); };`
2. `window.wscConsent.subscribe(fn)` liefert den Zustand, auch den gespeicherten eines
   wiederkehrenden Besuchers (`reason: 'init'`), und jede Änderung. Vorhanden ist
   `window.wscConsent` nur, wenn `wsc-consent-api.js` geladen ist; vor dem Zugriff prüfen.
3. `fn` gibt den Stand **immer** weiter, auch mit `false`, nur so kommt ein Widerruf an:
   `elb('walker consent', { analytics: state.categories.analytics, marketing: state.categories.marketing })`
4. `walker.js` wird **einmalig** geladen, sobald `analytics` **oder** `marketing` erteilt ist.
   Ohne beides geht kein Request an den Collector.
5. **Danach** wird `walkeros-video.js` geladen (siehe unten), nie vorher.

```js
// Skizze des Glue-Codes, den consentanalytics #47 ausliefert (nicht Teil dieses Bundles)
window.wscConsent && window.wscConsent.subscribe(function (state) {
    elb('walker consent', { analytics: state.categories.analytics, marketing: state.categories.marketing });
    if ((state.categories.analytics || state.categories.marketing) && !window.wscWalkerLoaded) {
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

## Übergang in den Shop

Die Besucher-Kennung reist über die ungecachte Route `/shop-uebergang` aus
`consentanalytics` #48 in den Shop, als signierter Token und **nur mit Einwilligung**
(`analytics` oder `marketing`). Dieses Bundle liefert dafür nichts aus. Aufteilung und Gründe:
`architecture.md`, Abschnitt „Übergang in den Shop (#6)“.

## Prüfen (Akzeptanz aus #11)

- Ohne Einwilligung: im Netzwerk-Tab kein Request an die Collector-Domain.
- Nach Zustimmung: `walker.js` lädt, `page view` kommt im Collector an, danach die Events dieses Bundles.
- Neuladen mit gespeicherter Einwilligung: `walker.js` lädt wieder (`reason: 'init'`).
- Widerruf: `elb('walker consent', { analytics: false, marketing: false })`, danach keine
  weiteren Events.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics` #34).

**Stand:** Der Ablauf ist abgestimmt (Kommentar in `consentanalytics` #47). Der Echtlauf mit
`walker.js` und Collector steht aus, bis #47 umgesetzt ist.
