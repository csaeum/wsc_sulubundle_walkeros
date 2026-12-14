# Anleitung für Theme-Entwickler

Das Bundle liefert vier allgemeine Twig-Funktionen und acht für Shop-Events (siehe unten). Sie geben fertige, korrekt escapte Ausgaben zurück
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

## Shop-Events (#9)

Für die Seiten einer Storefront (Produkt, Liste, Warenkorb) gibt es eigene Funktionen. Sie bekommen
**einfache Arrays**, keine Klassen eines Shops, und geben `data-elb`, `data-elb-…` und `data-elbaction`
in einem Zug aus. Bei abgeschaltetem Tagging oder Event bleibt die Ausgabe leer. Sie rufen sich aus jedem
Template auf, das Bundle kennt kein Shop-Bundle.

| Funktion | Event (Schalter) | Gehört auf |
|---|---|---|
| `wsc_elb_product_view(product)` | `product view` (`product_view`), `load` | Element um das Produkt auf der Produktseite |
| `wsc_elb_list_view(name)` | `list view` (`list_view`), `load` | Container der Liste, **einmal**, nie je Produktkasten |
| `wsc_elb_product_click(product, position = null)` | `product click` (`product_click`), `click` | Produktkasten in einer Liste |
| `wsc_elb_product_add(product, quantity = null)` | `product add` (`cart_add`), `click` | Knopf „In den Warenkorb“ |
| `wsc_elb_product_remove(product, quantity = null)` | `product remove` (`cart_remove`), `click` | Knopf „Entfernen“ |
| `wsc_elb_cart_view(cart)` | `cart view` (`cart_view`), `load` | Container des Warenkorbs |
| `wsc_elb_cart_item(product)` | gehört zu `cart_view` | je Position **im** Warenkorb-Container, ohne eigene Aktion |
| `wsc_elb_cart_checkout(cart)` | `cart checkout` (`checkout_begin`), `click` | Knopf „Zur Kasse“ |

```twig
{# Produktseite #}
<section {{ wsc_elb_product_view({id: product.code, name: product.name, price: product.price / 100, category: product.mainTaxon}) }}>
    <button {{ wsc_elb_product_add({id: product.code, name: product.name, price: product.price / 100}, 1) }}>In den Warenkorb</button>
</section>

{# Warenkorb #}
<div {{ wsc_elb_cart_view({value: cart.total / 100, currency: cart.currency}) }}>
    {% for line in cart.lines %}
        <div {{ wsc_elb_cart_item({id: line.code, name: line.name, price: line.price / 100, quantity: line.quantity}) }}>…</div>
    {% endfor %}
    <a href="…" {{ wsc_elb_cart_checkout({value: cart.total / 100, currency: cart.currency}) }}>Zur Kasse</a>
</div>
```

- **Felder Produkt:** `id` (Pflicht, der Produkt-Code), `name`, `price`, `variant`, `category`, `quantity`,
  `position`. **Felder Warenkorb:** `value` und `currency` (ISO-Code, Großbuchstaben). Jedes andere Feld
  (E-Mail, Name, Gutschein-Freitext …) wirft einen Fehler, damit nie versehentlich Personendaten
  in ein Attribut kommen.
- **Beträge in Einheiten mit Punkt, brutto** (`19.90`), nicht in Cent. Ein System, das in Cent rechnet,
  teilt **vor** dem Aufruf durch 100 (`price / 100`). Das Bundle kann einen Betrag in Cent nicht erkennen:
  `11990` wäre ein gültiger, aber falscher Umsatz. Text mit Komma, Währungszeichen oder
  Tausendertrenner (`"119,90"`, `"1.199,90"`) lehnt es ab.
- `quantity` und `position` sind ganze Zahlen ab 1. Das zweite Argument von `product_click`, `product_add` und
  `product_remove` überschreibt den Wert im Array.
- **Warenkorb-Seiten nicht cachen.** Ein Warenkorb-Event darf nie in einer gemeinsamen Cache-Antwort
  landen, sonst bekäme jeder Besucher die Positionen des ersten.
- Dazu pro Seite `pagetype` in `wsc_elb_globals` (`product`, `category`, `cart`).
- `cart checkout` wird im Stack **nicht** auf `begin_checkout` gemappt, das meldet `order start` im Checkout.

## Fehler im Aufruf

Ein ungültiger Aufruf (z. B. Entität mit Leerzeichen, unbekannter Schalter) wirft im Debug-Modus
eine Exception. Auf einer Live-Seite bleibt die Ausgabe leer und der Fehler steht im Log
(`walkerOS attribute skipped: …`). Eine Seite bricht dadurch nie.

## Datenschutz

Keine Formularinhalte, E-Mail-Adressen, Telefonnummern oder Namen in `data`. Seiten mit
personenbezogenen Query-Parametern (z. B. Double-Opt-in) nicht auszeichnen.
