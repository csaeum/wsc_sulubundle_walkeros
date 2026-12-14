# WSC Sulu WalkerOS Bundle

Zeichnet **Sulu-3-Websites** mit **walkerOS-Attributen (`data-elb`)** aus. `walker.js` liest
diese Attribute im Browser und erzeugt daraus Content-Events, **ohne eigenes JavaScript im
Theme**. Von dort gehen die Events über den walkerOS-Stack an GA4, Matomo, Meta, Pinterest
und weitere Ziele.

- **Twig-Funktionen** für Theme-Entwickler (`wsc_elb_globals`, `wsc_elb_entity`, `wsc_elb_action`): fertige, korrekt escapte Attribute, siehe [docs/theme.md](docs/theme.md)
- **Response-Listener**: Downloads, externe Links, `mailto:`/`tel:`, Akkordeons, Suche und per CSS-Regel beliebige weitere Elemente werden im fertigen HTML ausgezeichnet, **ohne Template-Änderung**
- **Schalter pro Webspace**: Tagging ist standardmäßig **aus**, jedes Event ist einzeln abschaltbar

Das Bundle lädt **kein** Skript und fragt **keine** Einwilligung ab. Dafür ist ein Consent
Manager nötig, der `walker.js` erst nach Zustimmung lädt, z. B.
[`wsc/sulu-orestbida-cookie-consent-bundle`](https://git.domain.xx/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent).
Ohne Einwilligung sind die Attribute wirkungslos.

> **Stand:** Grundgerüst (Phase 1). Der Schalter pro Webspace (Konfiguration und Sulu-Admin)
> und die Twig-Funktionen und der Listener für Links sind fertig, die übrigen Events folgen in den nächsten Phasen (Stand je Event: [docs/events.md](docs/events.md)). Roadmap: Issue #1 im Forgejo-Repository.

---

## Anforderungen

- PHP >= 8.4
- Sulu ^3.0 (Symfony 7)

## Installation

Das Paket liegt im Forgejo-Repository und wird als VCS-Repository eingetragen
(`git.domain.xx` durch die eigene Forgejo-Adresse ersetzen):

```bash
composer config repositories.wsc-walkeros vcs \
    https://git.domain.xx/Sulu-Bundles/wsc_sulubundle_walkeros.git
composer require wsc/sulu-walkeros-bundle
```

Ohne Symfony Flex das Bundle in `config/bundles.php` eintragen:

```php
return [
    // ...
    WSC\SuluWalkerOSBundle\WSCSuluWalkerOSBundle::class => ['all' => true],
];
```

## Einbindung

Admin-API-Routen einbinden (`config/routes/sulu_admin.yaml`):

```yaml
wsc_walkeros_admin_api:
    resource: "@WSCSuluWalkerOSBundle/Resources/config/routing_admin_api.yaml"
    prefix: /admin/api/wsc
```

Die Tabelle für die Admin-Schalter legen die Migrationen an: `bin/console doctrine:migrations:migrate`
(auch nach einem Update, z. B. die Spalten `walker_url`, `ga4_measurement_id`, `meta_pixel_id`, `pinterest_tag_id`, `meta_server` und `pinterest_server`).
Das Admin-JS wird wie bei anderen Sulu-Bundles eingebunden, Schritte in [docs/setup.md](docs/setup.md).

## Schalter pro Webspace

Im Sulu-Admin unter **Webspace-Einstellungen → WalkerOS** lässt sich das Tagging je Webspace
ein- und ausschalten, jedes Event einzeln. Dort steht auch die Adresse von `walker.js`. *Standard* übernimmt den Wert aus der Konfiguration.
Die Rechte werden pro Webspace vergeben (`wsc.walkeros.webspaces.<key>`).

## Konfiguration (Standardwerte)

`config/packages/wsc_sulu_walkeros.yaml`:

```yaml
wsc_sulu_walkeros:
    internal_hosts: [shop.example.com]
    defaults:
        enabled: false          # Standard: aus
        walker_url: ~           # Adresse von walker.js, z. B. https://collect.example.com/walker.js (leer: nicht laden)
        ga4_measurement_id: ~   # GA4-Mess-ID, z. B. G-XXXXXXXXXX (leer: GA4 wird für den Webspace nicht bedient)
        meta_pixel_id: ~        # Pixel-ID von Meta, nur Ziffern (leer: Meta wird nicht bedient)
        pinterest_tag_id: ~     # Tag-ID von Pinterest, nur Ziffern (leer: Pinterest wird nicht bedient)
        meta_server: false      # Meta serverseitig (Conversions API) senden, auch ohne Pixel-ID im Browser
        pinterest_server: false # Pinterest serverseitig senden, auch ohne Tag-ID im Browser
        events:                 # alle Events sind an, sobald das Tagging an ist (außer Opt-in "user_data")
            page_scroll: true
    default_rules: true         # fertige Regeln für das Tailwind-Theme
    # webspaces:
    #     website:
    #         events:
    #             user_data: true   # Opt-in: gehashte Formulardaten für Enhanced Conversions
    rules:                      # eigene Regeln: Element per CSS-Selektor auszeichnen
        - event: cta_click      # gehört zu diesem Schalter
          selector: 'a.my-button'
          entity: cta
          action: click
          data: { name: '@text' }   # fester Text, @text, @text:<css> oder @attr:<name>
    webspaces:
        example:                # Webspace-Key
            enabled: true       # nur dieser Webspace wird ausgezeichnet
            walker_url: https://collect.example.com/walker.js
            ga4_measurement_id: G-XXXXXXXXXX
            meta_pixel_id: '1234567890'
            pinterest_tag_id: '2612345678901'
            events:
                video: false    # einzelnes Event abschalten
```

`walker_url` ist die Adresse von `walker.js` (absolute http(s)-Adresse oder absoluter Pfad, sonst
bricht der Container-Build ab). Das Bundle lädt sie erst nach Einwilligung, siehe
[docs/consent.md](docs/consent.md); den Loader bindet das Theme mit `{{ wsc_elb_loader() }}` ein
([docs/theme.md](docs/theme.md)). Im Admin-Tab lässt sie sich je Webspace überschreiben.

`ga4_measurement_id` ist die GA4-Mess-ID des Webspaces (Form `G-` plus 4 bis 20 Großbuchstaben oder
Ziffern, sonst bricht der Container-Build ab). Der Loader hängt sie als `?ga4=G-…` an die Adresse von
`walker.js`; der Stack setzt sie dort ein, so bedient ein gemeinsames `walker.js` jede Website mit ihrer
eigenen Property. GA4 läuft nur mit Einwilligung in Analyse (Schlüssel `ga4`, siehe
[docs/consent.md](docs/consent.md)). Die ID ist öffentlich; **API-Schlüssel und Tokens gehören nie hierher**,
sie stehen im Stack (`.env.local`). Im Admin-Tab lässt sich die ID je Webspace überschreiben.

`meta_pixel_id` (Meta) und `pinterest_tag_id` (Pinterest) funktionieren genauso: nur Ziffern (5 bis 20),
der Loader hängt sie als `?meta=` und `?pinterest=` an die Adresse von `walker.js`. Beide Ziele laufen nur mit
Einwilligung in Marketing (Schlüssel `meta` und `pinterest`). Auch diese IDs sind öffentlich; Tokens für
die Conversions API gehören in den Stack.

`meta_server` und `pinterest_server` schalten den **Serverweg** (Conversions API über den Collector im Stack, siehe
`docs/capi.md` dort) je Webspace ein, **unabhängig von der ID**: Mit ID und Schalter laufen Browser und Server parallel (die Event-ID führt
beide zusammen), nur mit dem Schalter und ohne ID läuft ausschließlich der Serverweg, der Browser lädt dann weder `fbq` noch `pintrk`.
Beide brauchen Marketing-Einwilligung (Schlüssel `metaServer`, `pinterestServer`). Im reinen Serverweg setzt das Skript mit Marketing-Einwilligung
die Cookies `_fbc`, `_fbp` und `_epik` selbst (90 Tage, auf der Elterndomain des Collectors), damit die Klick-Kennung beim späteren Kauf noch da ist.

`internal_hosts` (Liste) nennt eigene Hosts neben dem aktuellen, z. B. eine Shop-Domain
(Platzhalter `shop.example.com`); Links dorthin gelten nicht als externe Links.

Ein nicht gesetzter Wert erbt den Standard. Werte aus dem Admin haben Vorrang vor der Konfiguration. Ist das Tagging eines Webspaces aus, ist auch
jedes seiner Events aus. Außerhalb einer Website-Anfrage (Admin, Konsole) ist es immer aus.

Events in zwei Gruppen (im Admin getrennt dargestellt):

- **Inhalts-Events:** `search`, `form_submit`, `newsletter_signup`, `file_download`,
  `link_outbound`, `contact_click`, `cta_click`, `teaser_click`, `teaser_impression`, `video`,
  `page_scroll`, `engagement`, `accordion_toggle`, `share_click`
- **Shop-Events** (für `wsc_sulubundle_syliusheadless`): `product_view`, `list_view`,
  `product_click`, `cart_add`, `cart_remove`, `cart_view`, `checkout_begin`, `order_complete`

Die walkerOS-Eventnamen, Felder und der Umsetzungsstand stehen in [docs/events.md](docs/events.md);
die Schalter sind vorab angelegt.

## Übergang in den Shop

Optional leitet die Route `/shop-uebergang?ziel=<Shop-Adresse>` Besucher mit einem signierten Token
in einen Shop auf anderer Domain (Einwilligung und walkerOS-Kennung, nur mit Einwilligung). Standard: aus.
Konfiguration in `config/packages/wsc_sulu_walkeros.yaml`:

```yaml
wsc_sulu_walkeros:
    shop_handover:
        enabled: true
        hosts: [shop.example.eu]
        secret: '%env(WSC_WALKEROS_HANDOVER_SECRET)%'   # in .env.local, nie im Repo
```

Dazu `config/routes/wsc_walkeros_website.yaml` mit
`resource: '@WSCSuluWalkerOSBundle/Resources/config/routing_website.yaml'` und im Theme Links über
`{{ wsc_shop_url('https://shop.example.eu/produkt/123') }}`. Details: `docs/architecture.md`.

## Versionen

Format `vYYYY-MM-X` (Jahr, Monat, laufende Nummer im Monat), z. B. `v2026-11-1`. Die
Version kommt ausschließlich aus dem Git-Tag. Eine empfohlene Versionsangabe für
`composer require` folgt mit dem ersten Release.

## Entwicklung

Setup, Tests und Prüfungen: [docs/setup.md](docs/setup.md). Aufbau:
[docs/architecture.md](docs/architecture.md).

## Lizenz

AGPL-3.0-or-later, siehe [LICENSE](LICENSE).
