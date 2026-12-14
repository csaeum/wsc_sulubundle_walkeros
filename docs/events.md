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
| `search` | `search view` | Suchfeld mit ausgefülltem Wert beim Laden (Auszeichnung am Formular) | `term` (`hits` nur per Twig) | Listener | ✅ #5 |
| `form_submit` | `form submit` | Bestätigungsbox nach erfolgreichem Absenden sichtbar (`load`) | keine (**keine** Feldinhalte) | Regel | ✅ #5 |
| `newsletter_signup` | `newsletter signup` | Bestätigung nach Anmeldung | frei per Regel | Regel (Projekt) | ✅ #10 (Regel im Projekt) |
| `file_download` | `file download` | Klick auf Sulu-Medium | `name`, `type`, `id` | Listener | ✅ #4 |
| `link_outbound` | `link outbound` | Klick auf fremde Domain | `host` (ohne Pfad und Query) | Listener | ✅ #4 |
| `contact_click` | `contact click` | Klick auf `mailto:` oder `tel:` | `kind` (`mail` / `tel`), **ohne** Adresse oder Nummer | Listener | ✅ #4 |
| `cta_click` | `cta click` | Klick auf Button / CTA | `name` | Regel | ✅ #10 |
| `teaser_click` | `teaser click` | Klick auf Teaser | `name` | Regel | ✅ #10 |
| `teaser_impression` | `teaser visible` | Teaser im Sichtbereich | `name` | Regel | ✅ #10 |
| `video` | `video start` / `progress` / `complete` | Abspielen, 25/50/75 %, Ende | `provider` (`youtube`/`vimeo`/`file`), `id`, bei `progress` `percent` | Listener + Skript | ✅ #5 |
| `page_scroll` | `page scroll_25` / `scroll_50` / `scroll_75` / `scroll_100` | Seite zu 25/50/75/100 % gescrollt (Marker je Stufe, einmal je Stufe) | Stufe im Aktionsnamen | Listener | ✅ #5 |
| `engagement` | `page engaged_15` / `engaged_30` / `engaged_60` | 15/30/60 Sekunden nach dem Laden (`wait`, Marker je Stufe) | Stufe im Aktionsnamen | Listener | ✅ #10 |
| `accordion_toggle` | `accordion toggle` | Klick auf `<summary>` | `name` | Listener | ✅ #10 |
| `share_click` | `share click` | Klick auf Teilen-Button | keine | Regel | ✅ #10 |
| `user_data` | `user data` | Erfolgsbox nach dem Absenden eines Formulars, nur mit Marketing-Einwilligung (**Opt-in, Standard aus**) | `email`, `phone_number` als SHA-256 | Listener + Skript | ✅ |

## Shop-Events (Katalog für Sulu-Headless und Sylius-Checkout)

**Einzige Quelle für alle Shop-Events.** Der Shop besteht aus zwei Teilen: Die Storefront läuft headless
in Sulu (Bundle `wsc_sulubundle_syliusheadless`, Events erzeugt **dieses** Bundle, #9), der Checkout
läuft in Sylius selbst (Bundle `wsc_syliusbundle_walkeros`, Events erzeugt **dieses** Bundle nicht).
Beide nutzen dieselben Namen und Felder, damit der Stack (`Docker-Stacks/analytics-walkeros`) **ein** Mapping
je Ziel hat. Das Sylius-Bundle übernimmt diesen Katalog, Abweichungen werden hier entschieden.

Orte: **Sulu** = Seite in der Sulu-Website, **Sylius** = Checkout im Shop, **Server** = Backend des
Shops an den Collector (nur `order complete`, mit Token, Stack #1).

| Schalter | Event | Ort | Auslöser | Felder | Status |
|---|---|---|---|---|---|
| `product_view` | `product view` | Sulu | Produktseite beim Laden | Produkt | ✅ #9 `wsc_elb_product_view` |
| `list_view` | `list view` | Sulu | Kategorie-/Listenseite beim Laden | `name` | ✅ #9 `wsc_elb_list_view` |
| `product_impression` | `product impression` | Sulu, Sylius | Produktkarte in einer Liste zur Hälfte sichtbar, einmal je Karte und Seite | Produkt, `position` | ✅ im Shop-Bundle (`wsc_syliusbundle_walkeros`), Sulu-Karten mit `position` wie `product click` |
| `product_click` | `product click` | Sulu | Klick auf Produkt in Liste | Produkt, `position` | ✅ #9 `wsc_elb_product_click` |
| `cart_add` | `product add` | Sulu | „In den Warenkorb“ | Produkt, `quantity` | ✅ #9 `wsc_elb_product_add` |
| `cart_remove` | `product remove` | Sulu | Position entfernt | Produkt, `quantity` | ✅ #9 `wsc_elb_product_remove` |
| `cart_view` | `cart view` | Sulu | Warenkorbseite beim Laden | `value`, `currency`, Positionen | ✅ #9 `wsc_elb_cart_view`, `wsc_elb_cart_item` |
| `checkout_begin` | `cart checkout` | Sulu | Klick „Zur Kasse“ | `value`, `currency` | ✅ #9 `wsc_elb_cart_checkout` |
| – | `order start` | Sylius | erster Checkout-Schritt (Adresse) beim Laden | `value`, `currency`, Positionen | Sylius #5 |
| – | `checkout step` | Sylius | Zahlungsseite beim Laden (Versandart gewählt) = `shipping`; Zusammenfassung beim Laden (Zahlart gewählt) = `payment` | `step`, `method`, `value`, `currency`, Positionen | Sylius #5 |
| `order_complete` | `order complete` | Sylius, Server | Danke-Seite, **einmal pro Bestellung**; zusätzlich serverseitig bei „bezahlt“ | `id`, `value`, `tax`, `shipping`, `currency`, `coupon`, Positionen | Sylius #5, Stack #1 |

### Felder

Alle Beträge: Zahl mit Punkt in Einheiten (nicht Cent), **brutto**, ohne Tausendertrenner und Währungszeichen.
Währung als ISO-Code (`EUR`). Keine personenbezogenen Daten in keinem Event (keine E-Mail, Namen, Adressen,
Kundennummern, Gutschein-Freitext).

| Feld | Typ | Beispiel | Bedeutung |
|---|---|---|---|
| Produkt: `id` | Text | `TSHIRT-001` | **Produkt-Code** aus Sylius, derselbe Wert wie `id` im Produkt-Feed für Meta und Pinterest |
| Produkt: `name` | Text | `T-Shirt` | Anzeigename |
| Produkt: `price` | Zahl | `19.90` | Einzelpreis, brutto |
| Produkt: `variant` | Text | `TSHIRT-001-M` | Varianten-Code, nur wenn gewählt |
| Produkt: `category` | Text | `Shirts` | Hauptkategorie (Taxon-Name) |
| Produkt: `quantity` | Zahl | `2` | Menge |
| Produkt: `position` | Zahl | `3` | Platz in der Liste, ab 1 |
| `step` | Text | `shipping` | Die Angabe, die **gerade gemacht wurde** (GA4 `add_shipping_info` gehört nach der Wahl, nicht zur Anzeige der Auswahl): `shipping` kommt beim Laden der Zahlungsseite, `payment` beim Laden der Zusammenfassung. `address` ist `order start`. Einen Schritt `confirm` gibt es nicht, die Bestätigung ist `order complete` (Stand Sylius-Bundle 2026-11-14) |
| `method` | Text | `dhl` | Code der gewählten Versand- oder Zahlungsart, nicht die Bezeichnung |
| `id` (Bestellung) | Text | `SO-000000123` | Bestellnummer, dieselbe im Browser- und im Server-Event. **Muss ein Nicht-Ziffern-Zeichen enthalten:** `walker.js` wandelt reine Ziffern in eine Zahl um, aus `000000123` wird `123` (im Echtlauf gefunden), und die Nummer passt dann nicht mehr zum Server-Event |
| `value`, `tax`, `shipping` | Zahl | `119.90` | Summe, Steuer, Versand |
| `coupon` | Text | `SOMMER10` | Gutschein-**Code**, nur wenn gültig |
| Positionen | Entität `product` | – | je Position ein verschachteltes `product` mit den Feldern oben |

### Zuordnung zu den Zielen (Vorgabe für die Mappings im Stack)

| Event | GA4 / Google Ads | Meta | Pinterest |
|---|---|---|---|
| `product view` | `view_item` | `ViewContent` | `page_visit` mit Produkt |
| `list view` | `view_item_list` | – | `view_category` |
| `product impression` | `view_item_list` (Positionen als `items`) | – | – |
| `product click` | `select_item` | – | – |
| `product add` | `add_to_cart` | `AddToCart` | `add_to_cart` |
| `cart view` | `view_cart` | – | – |
| `order start` | `begin_checkout` | `InitiateCheckout` | – |
| `checkout step` `shipping` | `add_shipping_info` | – | – |
| `checkout step` `payment` | `add_payment_info` | `AddPaymentInfo` | – |
| `order complete` | `purchase` | `Purchase` (serverseitig, mit `event_id` = Bestellnummer) | `checkout` (so heißt der Kauf bei Pinterest) |

- **`cart checkout`** (Klick in Sulu) wird **nicht** auf `begin_checkout` gemappt: Den Beginn meldet
  `order start` im Checkout. Sonst würde jede Kasse doppelt gezählt. Matomo darf es als Ereignis führen.
- **Entdopplung `order complete`:** Browser- und Server-Event tragen dieselbe Bestellnummer, der Stack zählt
  eine Bestellung je Ziel nur einmal (Stack #1). Browser-Events lassen sich fälschen, für Umsätze gilt
  das Server-Event.
- Welche Ziele welche Events bekommen, bleibt Sache des Stacks (Stack #10). Hier steht nur die Zuordnung der Namen. Die Namen der Ziel-Schnittstellen vor dem Bau der Mappings gegen deren aktuelle Doku prüfen.
- **Offen:** Ob `id` der Produkt-Code oder der Varianten-Code ist, entscheidet der Produkt-Feed für Meta und
  Pinterest. Vorgabe bis dahin: Produkt-Code in `id`, Varianten-Code in `variant`.

## Regeln statt Template-Änderungen

Listener und Regeln zeichnen das fertige HTML aus, **die Templates des Projekts und des
Themes bleiben unverändert**. Eingebaut sind Links, `<details><summary>` und Suchfelder.
Für das Tailwind-Theme liefert das Bundle fertige Regeln mit (`default_rules`, Klassen
`iw-article-card`, `iw-button--*`, `iw-share`, `iw-form-success`). Eigene Regeln stehen in
der Konfiguration (Beispiel in der `README.md`). Elemente mit eigenem `data-elb*`-Attribut
werden nie überschrieben; so kann ein Template gezielt abweichen.

Beispiel für `newsletter_signup` (das Bundle kennt keine Newsletter-Vorlage, die Regel
gehört deshalb ins Projekt):

```yaml
wsc_sulu_walkeros:
    rules:
        - { event: newsletter_signup, selector: '.my-newsletter-success', entity: newsletter, action: 'load:signup' }
```

`page_scroll` und `engagement` hängen je Stufe an einem eigenen, versteckten Marker am Ende des
`<body>` (`data-wsc-elb-marker`), das `<body>` des Themes bleibt unverändert. Mehrere Stufen an
einem Element gehen nicht: `walker.js` löst bei jedem `scroll`- bzw. `wait`-Zeitpunkt alle
Aktionen dieses Trigger-Typs am Element aus (#32). Die Scroll-Marker positioniert
`walkeros-consent.js` bei 25/50/75/100 % der Seitenhöhe (1 px, unsichtbar, per CSSOM), ihr
Trigger `scroll(100)` feuert, sobald der Marker beim Scrollen im Viewport ankommt. Auf einer Seite,
die nicht scrollt, entstehen keine Scroll-Events. Marker gibt es nur in vollständigen Dokumenten
mit `<body>`, nicht in Fragmenten (Debug-Toolbar, ESI). Ein Trigger kann keine Felder mitgeben,
deshalb steckt die Stufe im Aktionsnamen. Das Mapping im Stack
(`Docker-Stacks/analytics-walkeros` #10) muss diese Namen kennen.

## Video-Skript

walker.js kennt keine Video-Player. Der Listener markiert deshalb eingebettete Videos
(YouTube, Vimeo, eigene Datei) mit `data-elb="video"` und `data-elb-video="provider:…;id:…"`
und hängt an YouTube-Adressen `enablejsapi=1`. Die Events erzeugt das mitgelieferte Skript
`walkeros-video.js`, das nur `elb()` aufruft und selbst nichts sendet. Es liegt nach
`bin/console assets:install` unter `/bundles/wscsuluwalkeros/walkeros-video.js` und muss
**nach `walker.js` und nach der Einwilligung** geladen werden. Das Laden übernimmt das
Consent-Bundle (siehe #11), dieses Bundle lädt es nicht. Der YouTube- oder Vimeo-Frame
erscheint ohnehin erst nach Zustimmung; das Skript wartet auf dessen Adresse.
`id` ist bei `provider:file` der Dateiname ohne Endung, bei einer YouTube-Playlist die
Listen-Kennung.

## Regeln für Werte

- Zahlen mit Punkt, ohne Tausendertrenner und Währungszeichen (`119.9`). Ein deutsches
  `119,90` käme als Text an. Die Funktionen formatieren Zahlen selbst, unabhängig von der Locale.
- `price` ist der Stückpreis, `value` der Umsatz einer Bestellung.
- Keine personenbezogenen Daten in Attributen: keine Formularinhalte (auch nicht gekürzt
  oder gehasht), keine E-Mail-Adressen, Telefonnummern oder Namen. **Einzige Ausnahme:**
  das Opt-in-Event `user_data` (siehe unten), das nicht über Attribute läuft.
- Eine Liste ist kein Einzelprodukt: Auf Listenseiten steht **kein** `load:view` je Produktkasten.

## Enhanced Conversions (`user_data`)

Für GA4 und Google Ads, die für den erweiterten Abgleich E-Mail oder Telefonnummer **gehasht**
erwarten (Gegenstück zu `user_data` im Shopware-Plugin `wsc_swplugin_datalayerga4matomo`).

- **Opt-in je Webspace, standardmäßig aus.** Einschalten: Admin-Tab „WalkerOS“ (Event
  „Gehashte Formulardaten“) oder in der Konfiguration `webspaces.<key>.events.user_data: true`.
  Das Tagging des Webspaces muss an sein.
- Das Bundle setzt dann nur `data-wsc-userdata` am `<body>` (ohne Daten). Das Skript
  `walkeros-userdata.js` wird vom Consent-Glue nach `walker.js` geladen und ist **nur bei
  Marketing-Einwilligung** aktiv.
- Beim Absenden eines Formulars werden `input[type=email]` und `input[type=tel]` gelesen,
  normalisiert und mit SHA-256 gehasht. E-Mail: trimmen, Kleinbuchstaben. Telefon: nur mit
  Ländervorwahl (`+49…` oder `0049…`), Ziffern, sonst verworfen. **Klartext wird nie gespeichert
  oder gesendet**, nur der Hash liegt bis zu 10 Minuten im `sessionStorage`.
- Auf der Folgeseite wird, sobald dort eine Erfolgsbox steht (Element mit `data-elb="form"` oder
  `"newsletter"` und `load`-Aktion), `elb('user data', { email, phone_number })` gesendet und der
  Hash gelöscht. Ohne Erfolgsbox, bei Widerruf oder nach Ablauf wird nichts gesendet.
- Serverweg: Der Collector im Stack merkt sich den E-Mail-Hash 30 Minuten im Arbeitsspeicher zur Geräte-Kennung und hängt ihn an die
  folgenden Events an Meta und Pinterest (erweiterter Abgleich), das `user data`-Event selbst geht dort nicht hin. Nur die E-Mail,
  nicht die Telefonnummer: Ihr Hash ist für Google normalisiert (`+49…`), Meta und Pinterest erwarten Ziffern ohne `+`.
- Gehashte Daten bleiben **personenbezogen** (Pseudonymisierung). Der Webspace braucht dafür
  eine passende Rechtsgrundlage und Datenschutzerklärung (keine Rechtsberatung).
- Formulare ohne Seitenwechsel (AJAX) und der Sylius-Checkout sind nicht abgedeckt; der Shop
  bekommt die Daten über das Headless-Bundle (#6, #9).

## globals

Setzt das Theme einmal im `<body>` (`wsc_elb_globals`), gilt für jedes Event der Seite:

| Key | Quelle |
|---|---|
| `webspace` | automatisch (Webspace-Key) |
| `language` | automatisch (Sprache der Anfrage) |
| `template`, `page`, `pagetype`, `breadcrumb` | vom Theme übergeben |

`pagetype` ist pro Seite genau einer (`product`, `category`, `cart`, …). Der Stack wertet ihn
aus. `breadcrumb` darf eine Liste von Titeln sein, sie wird als `Start/Käse` geschrieben.
