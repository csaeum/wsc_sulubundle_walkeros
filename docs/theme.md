# Anleitung für Theme-Entwickler

Das Bundle liefert vier Twig-Funktionen. Sie geben fertige, korrekt escapte Ausgaben zurück
und bei abgeschaltetem Tagging oder Event **nichts**. Die Templates gehören dem Projekt,
das Bundle überschreibt keines.

| Funktion | Ausgabe |
|---|---|
| `wsc_elb_globals(extra = {})` | `data-elbglobals="webspace:…;language:…;…"` |
| `wsc_elb_entity(entity, data = {}, event = null)` | `data-elb="entity" data-elb-entity="k:v;…"` |
| `wsc_elb_action(action, event = null)` | `data-elbaction="trigger:action"` |
| `wsc_elb_loader()` | `<script defer src="…/walkeros-consent.js" data-walker="…">` (lädt `walker.js` nach Einwilligung) |

`event` ist der Schalter aus dem Admin-Tab (siehe [events.md](events.md)). Ist er gesetzt,
prüft die Funktion zusätzlich, ob das Event für den Webspace eingeschaltet ist.

## Loader: einmal, direkt nach dem Consent-Banner

```twig
    {{ wsc_cookie_consent() }}   {# Consent-Bundle: stellt window.wscConsent bereit #}
    {{ wsc_elb_loader() }}       {# danach: lädt walker.js erst nach Einwilligung #}
</body>
```

Ob im `<head>` oder am Ende des `<body>` ist egal, die Reihenfolge ist Pflicht: Beide Skripte
laufen mit `defer` in Dokument-Reihenfolge, und der Loader braucht `window.wscConsent`. Steht er
davor, lädt er nichts und schreibt eine Warnung in die Konsole. Ohne Tagging oder ohne Adresse von `walker.js` (Admin-Tab bzw. `walker_url`) gibt die
Funktion nichts aus. Ablauf und Ladebedingung: [consent.md](consent.md).

**Cache-Busting:** Die Adressen der Bundle-Skripte (`walkeros-consent.js`, `walkeros-video.js`, `walkeros-userdata.js`) tragen einen Inhalts-Hash, z. B. `walkeros-consent.js?v=8f63ef4bbe`. Er wird beim Aufbau des Containers aus der Datei berechnet und ändert sich mit jeder Änderung der Datei, Browser holen nach einem Update also die neue Fassung. Die Adresse von `walker.js` selbst bleibt wie konfiguriert, sie gehört dem Projekt bzw. dem Stack. Nach einem Update `bin/console assets:install` und den Cache leeren.

**CSP:** Die Collector-Subdomain muss in `script-src` und `connect-src` erlaubt sein,
`cdn.walkeros.io` **nicht** (`walker.js` kann sonst über seinen Tag-Mode-Loader Fremdcode
nachladen).

## globals: einmal im `<body>`

```twig
<body {{ wsc_elb_globals({
    template: 'default',
    page: uuid,
    breadcrumb: sulu_page_breadcrumb(uuid)|map(item => item.title),
}) }}>
```

Webspace und Sprache setzt das Bundle selbst. Ist das Tagging aus, bleibt von `{{ … }}` nur
ein Leerzeichen im Tag (`<body >`); das ist gültiges HTML.

## Entität und Aktion

```twig
<article {{ wsc_elb_entity('teaser', {name: item.title, position: loop.index}, 'teaser_click') }}
         {{ wsc_elb_action('click', 'teaser_click') }}>
```

Ergebnis (Tagging an): `data-elb="teaser" data-elb-teaser="name:Titel;position:1" data-elbaction="click"`.

- Werte: Text, Zahl, Wahrheitswert oder eine **Liste** davon (`size: ['s', 'l']` →
  `size[]:s;size[]:l`). `null` wird übersprungen, verschachtelte Strukturen sind nicht erlaubt.
- Sonderzeichen (`"`, `'`, `;`, `\`, Umlaute, Zeilenumbrüche) brechen weder HTML noch die
  walkerOS-Syntax. Das erledigt das Bundle, nicht das Template.
- Trigger in `wsc_elb_action`: `load`, `click`, `impression`, `visible`, `hover`, `submit`,
  `scroll(75)`, `wait(10000)`, `pulse(15000)`; mehrere mit `;`: `'visible:view;click:open'`.
- Entität und Keys: Buchstaben, Ziffern, `_` und `-`, beginnend mit einem Buchstaben
  (`shopping_cart`, nicht `shopping cart`).

## Fehler im Aufruf

Ein ungültiger Aufruf (z. B. Entität mit Leerzeichen, unbekannter Schalter) wirft im Debug-Modus
eine Exception. Auf einer Live-Seite bleibt die Ausgabe leer und der Fehler steht im Log
(`walkerOS attribute skipped: …`). Eine Seite bricht dadurch nie.

## Datenschutz

Keine Formularinhalte, E-Mail-Adressen, Telefonnummern oder Namen in `data`. Seiten mit
personenbezogenen Query-Parametern (z. B. Double-Opt-in) nicht auszeichnen.
