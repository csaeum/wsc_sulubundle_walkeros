# Event-Katalog

Einzige Quelle für Event-Namen und Felder dieses Bundles. Schema von walkerOS:
**Entität + Aktion** (`page view`, `file download`, …). Namen und Felder werden mit den
Mappings im Stack `Docker-Stacks/analytics-walkeros` (`flow.json`, `web/flow.web.json`)
abgestimmt; **Stand heute** mappt der Stack nur `page view` nach Matomo und ignoriert alles
andere. Abweichungen werden dort als eigenes Issue erfasst, nicht hier gelöst.

Die Spalte *Schalter* ist der Key in der Konfiguration und im Admin-Tab „WalkerOS“.
*Status*: ✅ Attribute werden ausgegeben, ⏳ geplant (Issue), 🔒 wartet auf das Headless-Bundle.

## Automatisch durch walker.js

| Event | Auslöser | Status |
|---|---|---|
| `page view` | jeder Seitenaufruf, mit `globals` | ✅ (`walker.js`, kein Schalter) |

## Inhalts-Events

| Schalter | Event | Auslöser | Felder | Weg | Status |
|---|---|---|---|---|---|
| `search` | `search` | Suchergebnisseite beim Laden | `term`, `hits` | Twig | ⏳ #5 |
| `form_submit` | `form submit` | Formular erfolgreich abgesendet | `name` (**keine** Feldinhalte) | Twig | ⏳ #5 |
| `newsletter_signup` | `newsletter signup` | Anmeldung erfolgreich | `name` | Twig | ⏳ #10 |
| `file_download` | `file download` | Klick auf Sulu-Medium | `name`, `type`, `id` | Listener | ⏳ #4 |
| `link_outbound` | `link outbound` | Klick auf fremde Domain | `host` (ohne Pfad und Query) | Listener | ⏳ #4 |
| `contact_click` | `contact click` | Klick auf `mailto:` oder `tel:` | `kind` (`mail` / `tel`), **ohne** Adresse oder Nummer | Listener | ⏳ #10 |
| `cta_click` | `cta click` | Klick auf Button / CTA | `name` | Twig | ⏳ #10 |
| `teaser_click` | `teaser click` | Klick auf Teaser | `name`, `position` | Twig | ⏳ #3 |
| `teaser_impression` | `teaser visible` | Teaser im Sichtbereich | `name`, `position` | Twig | ⏳ #10 |
| `video` | `video start` / `progress` / `complete` | Abspielen, 25/50/75 %, Ende | `title`, `percent` | Twig + Mini-Skript | ⏳ #5 |
| `page_scroll` | `page scroll` | Marker bei 25/50/75/100 % sichtbar | `percent` | Twig | ⏳ #5 |
| `engagement` | `page engaged` | `wait(ms)` / `pulse(ms)` | `seconds` | globals | ⏳ #10 |
| `accordion_toggle` | `accordion toggle` | Klick | `name` | Twig | ⏳ #10 |
| `share_click` | `share click` | Klick auf Teilen-Button | `target` | Twig | ⏳ #10 |

## Shop-Events (Sylius-Headless)

| Schalter | Event | Auslöser | Felder | Status |
|---|---|---|---|---|
| `product_view` | `product view` | Produktseite beim Laden | `id`, `name`, `price`, `category` | 🔒 #9 |
| `list_view` | `list view` | Kategorie-/Listenseite beim Laden | `name` | 🔒 #9 |
| `product_click` | `product click` | Klick auf Produkt in Liste | wie `product view` | 🔒 #9 |
| `cart_add` | `product add` | „In den Warenkorb“ | wie `product view`, `quantity` | 🔒 #9 |
| `cart_remove` | `product remove` | Position entfernt | wie `product view`, `quantity` | 🔒 #9 |
| `cart_view` | `cart view` | Warenkorbseite | `value`, `currency` | 🔒 #9 |
| `checkout_begin` | `cart checkout` | „Zur Kasse“ | `value`, `currency` | 🔒 #9 |
| `order_complete` | `order complete` | Rückkehr-Seite nach dem Checkout, **einmal pro Bestellung** | `id`, `value`, `currency`, je Position `product` | 🔒 #9 |

## Regeln für Werte

- Zahlen mit Punkt, ohne Tausendertrenner und Währungszeichen (`119.9`). Ein deutsches
  `119,90` käme als Text an. Die Funktionen formatieren Zahlen selbst, unabhängig von der Locale.
- `price` ist der Stückpreis, `value` der Umsatz einer Bestellung.
- Keine personenbezogenen Daten in Attributen: keine Formularinhalte (auch nicht gekürzt
  oder gehasht), keine E-Mail-Adressen, Telefonnummern oder Namen.
- Eine Liste ist kein Einzelprodukt: Auf Listenseiten steht **kein** `load:view` je Produktkasten.

## globals

Setzt das Theme einmal im `<body>` (`wsc_elb_globals`), gilt für jedes Event der Seite:

| Key | Quelle |
|---|---|
| `webspace` | automatisch (Webspace-Key) |
| `language` | automatisch (Sprache der Anfrage) |
| `template`, `page`, `pagetype`, `breadcrumb` | vom Theme übergeben |

`pagetype` ist pro Seite genau einer (`product`, `category`, `cart`, …). Der Stack wertet ihn
aus. `breadcrumb` darf eine Liste von Titeln sein, sie wird als `Start/Käse` geschrieben.
