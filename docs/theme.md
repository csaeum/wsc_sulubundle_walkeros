# Anleitung für Theme-Entwickler

Das Bundle liefert drei Twig-Funktionen. Sie geben fertige, korrekt escapte Attribute aus
und bei abgeschaltetem Tagging oder Event **nichts**. Die Templates gehören dem Projekt,
das Bundle überschreibt keines.

| Funktion | Ausgabe |
|---|---|
| `wsc_elb_globals(extra = {})` | `data-elbglobals="webspace:…;language:…;…"` |
| `wsc_elb_entity(entity, data = {}, event = null)` | `data-elb="entity" data-elb-entity="k:v;…"` |
| `wsc_elb_action(action, event = null)` | `data-elbaction="trigger:action"` |

`event` ist der Schalter aus dem Admin-Tab (siehe [events.md](events.md)). Ist er gesetzt,
prüft die Funktion zusätzlich, ob das Event für den Webspace eingeschaltet ist.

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
