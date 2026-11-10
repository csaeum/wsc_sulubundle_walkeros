# WSC Sulu WalkerOS Bundle

Zeichnet **Sulu-3-Websites** mit **walkerOS-Attributen (`data-elb`)** aus. `walker.js` liest
diese Attribute im Browser und erzeugt daraus Content-Events, **ohne eigenes JavaScript im
Theme**. Von dort gehen die Events über den walkerOS-Stack an GA4, Matomo, Meta, Pinterest
und weitere Ziele.

- **Twig-Funktionen** für Theme-Entwickler (geplant, #3): fertige, korrekt escapte Attribute
- **Response-Listener** (geplant, #4): Downloads und externe Links werden automatisch ausgezeichnet
- **Schalter pro Webspace**: Tagging ist standardmäßig **aus**, jedes Event ist einzeln abschaltbar

Das Bundle lädt **kein** Skript und fragt **keine** Einwilligung ab. Dafür ist ein Consent
Manager nötig, der `walker.js` erst nach Zustimmung lädt, z. B.
[`wsc/sulu-orestbida-cookie-consent-bundle`](https://git.domain.xx/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent).
Ohne Einwilligung sind die Attribute wirkungslos.

> **Stand:** Grundgerüst (Phase 1). Der Schalter pro Webspace ist fertig, Twig-Funktionen
> und Listener folgen in den nächsten Phasen. Roadmap: Issue #1 im Forgejo-Repository.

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

## Konfiguration

`config/packages/wsc_sulu_walkeros.yaml`:

```yaml
wsc_sulu_walkeros:
    defaults:
        enabled: false          # Standard: aus
        events:                 # alle Events sind an, sobald das Tagging an ist
            page_scroll: true
    webspaces:
        example:                # Webspace-Key
            enabled: true       # nur dieser Webspace wird ausgezeichnet
            events:
                video: false    # einzelnes Event abschalten
```

Ein nicht gesetzter Wert erbt den Standard. Ist das Tagging eines Webspaces aus, ist auch
jedes seiner Events aus. Außerhalb einer Website-Anfrage (Admin, Konsole) ist es immer aus.

Events: `search`, `form_submit`, `file_download`, `link_outbound`, `video`, `page_scroll`,
`teaser_click`. Die walkerOS-Eventnamen und Felder stehen in `docs/events.md` (ab Phase 2).

## Versionen

Format `vYYYY-MM-X` (Jahr, Monat, laufende Nummer im Monat), z. B. `v2026-11-1`. Die
Version kommt ausschließlich aus dem Git-Tag. Eine empfohlene Versionsangabe für
`composer require` folgt mit dem ersten Release.

## Entwicklung

Setup, Tests und Prüfungen: [docs/setup.md](docs/setup.md). Aufbau:
[docs/architecture.md](docs/architecture.md).

## Lizenz

AGPL-3.0-or-later, siehe [LICENSE](LICENSE).
