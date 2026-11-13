# Architektur

```
Sulu-Templates des Projekts ── Twig-Funktionen dieses Bundles ── data-elb-Attribute
Response-Listener dieses Bundles ── Downloads und externe Links automatisch auszeichnen
Consent-Bundle ── window.wscConsent ── Glue-Skript dieses Bundles (#23) ── walker.js nach Einwilligung
walker.js ── POST https://collect.example.com/collect ── walkerOS-Stack ── Matomo, Meta, Pinterest, …
```

## Grundsätze

- **Keine eigene Einwilligung.** Das Consent-Bundle holt sie ein, dieses Bundle liest sie über
  `window.wscConsent` und lädt `walker.js` erst danach (#23). Die Abhängigkeit geht
  nur in eine Richtung: Das Consent-Bundle kennt dieses Bundle nicht. Bis 2026-11-12 galt
  „nur Attribute, kein Skript“; Begründung der Änderung in `Projekt.md`.
- **Twig-Funktionen und Listener statt überschriebener Templates.** Die Templates gehören
  dem Projekt.
- **Standardmäßig aus.** Ohne ausdrückliche Konfiguration ändert das Bundle das HTML nicht.

## Bausteine

| Klasse | Aufgabe |
|---|---|
| `WSCSuluWalkerOSBundle` | Bundle-Klasse |
| `DependencyInjection\Configuration` | Konfigurationsbaum (`defaults`, `webspaces`, Events in den Gruppen `content` und `shop`) |
| `DependencyInjection\WSCSuluWalkerOSExtension` | Lädt Konfiguration und Services, meldet die Migrationen an, berechnet je Skript einen Inhalts-Hash für `?v=` (Parameter `wsc_sulu_walkeros.asset_versions`), Alias `wsc_sulu_walkeros` |
| `Service\TaggingSettings` | Reine Logik: Tagging/Event für einen Webspace-Key an oder aus (Rangfolge siehe unten) |
| `Service\WebspaceTagging` | Fragt den Webspace der aktuellen Anfrage ab (Sulu-`RequestAnalyzer`). **Einziger Einstiegspunkt** für Twig-Funktionen und Listener |
| `Service\DoctrineTaggingOverrides` | Liest die Admin-Werte, einmal pro Anfrage. Fehlt die Tabelle, gilt die Konfiguration |
| `Service\WalkerUrl` | Prüft die Adresse von `walker.js` (absolute http(s)-Adresse oder absoluter Pfad) für Konfiguration und Admin |
| `Entity\WebspaceTaggingSettings` | Ein Datensatz pro Webspace (Tabelle `wsc_walkeros_webspace_settings`) |
| `Admin\WebspaceTaggingAdmin` | Tab „WalkerOS" in den Webspace-Einstellungen, Rechte pro Webspace |
| `Controller\Admin\WebspaceTaggingController` | Admin-API zum Lesen und Speichern (`/admin/api/wsc/webspace-tagging`) |
| `EventListener\TaggingCacheTagSubscriber` / `TaggingCacheInvalidator` | Tag `wsc-walkeros` an jeder Website-Antwort, Entwertung beim Speichern |
| `Tagging\AttributeBuilder` | Reine Textlogik: baut `data-elb*`-Attribute, escaped für walkerOS-Syntax und HTML, lehnt ungültige Eingaben ab |
| `Tagging\LinkTagger` | Reine HTML-Logik: zeichnet Links auf Sulu-Medien (`file`), fremde Hosts (`link`) und `mailto:`/`tel:` (`contact`) aus. Parser: `Dom\HTMLDocument` (PHP 8.4). Links mit eigenem `data-elb*` bleiben unberührt; ohne Treffer kommt der Text unverändert zurück |
| `Tagging\ElementTagger` | Zeichnet Elemente per CSS-Regel aus (eingebaut: Akkordeon, Suche; dazu Regeln aus der Konfiguration, Standardregeln in `DefaultRules` für das Tailwind-Theme). Mehrere Regeln am selben Element werden zu einer Aktionsliste zusammengelegt |
| `EventListener\HtmlTaggingListener` | Parst die Antwort einmal und wendet `LinkTagger` und `ElementTagger` an auf HTML-Antworten der Website (Priorität -64, vor dem Sulu-HTTP-Cache). Bei „aus“ oder Fehlern bleibt die Antwort unverändert |
| `Twig\WalkerOSExtension` | `wsc_elb_globals`, `wsc_elb_entity`, `wsc_elb_action`, `wsc_elb_loader` (Script-Tag für `walkeros-consent.js`); leer bei „aus“, bei Fehlern im Debug eine Exception, live nur ein Log-Eintrag |
| `Resources/js` | React-View des Tabs (drei Zustände je Schalter) |
| `Resources/public/walkeros-consent.js` | Glue: `elb`-Stub, `window.wscConsent` abonnieren, `elb('walker consent')`, `walker.js` und die Zusatzskripte nach Einwilligung laden (#23, #27) |

## Rangfolge der Schalter

Je Wert gilt: **Admin** (Datenbank) vor **Webspace-Eintrag der Konfiguration** vor
**Standard der Konfiguration** (ohne Eintrag: aus). Im Admin hat jeder Schalter drei
Zustände: *Standard* (erben), *An*, *Aus*. Ist das Tagging eines Webspaces aus, ist auch
jedes Event aus.

## Entscheidung: Schalter im Sulu-Admin, YAML als Standard

Die Schalter pro Webspace stehen im Sulu-Admin (Tab „WalkerOS"); die YAML-Konfiguration
liefert die Standardwerte.

- **Warum:** Redakteure können das Tagging pro Webspace schnell aus- und einschalten,
  ohne Deployment. Das passt zum Consent-Bundle, das seine Einstellungen ebenfalls je
  Webspace im Admin führt.
- **Warum ein eigenes React-Modul:** Sulus eingebaute Formular-View übergibt bei einem
  Webspace-Tab die Webspace-ID nicht als `id`. Ein Singleton-Formular pro Webspace ließe
  sich damit nur über Umwege bauen. Das Consent-Bundle löst es mit einer eigenen View;
  hier dasselbe Muster, damit beide Bundles gleich funktionieren.
- **Warum ein Cache-Tag an jeder Seite:** Sulu liefert Seiten gecacht aus. Damit ein
  Umschalten sofort wirkt, tragen alle Website-Antworten das Tag `wsc-walkeros`, das
  beim Speichern entwertet wird. Auch Seiten ohne Attribute brauchen es, sonst blieben sie
  nach dem Einschalten ohne `data-elb` im Cache. Ohne aktiven HttpCache (Dev) passiert nichts.
  Das Tag wird mit Priorität 2048 gesetzt (wie Sulus eigene Tagger): Der `TagListener` von
  FOSHttpCache schreibt den Tag-Header bei Priorität 0, später gesetzte Tags gehen verloren.
- **Fehlertoleranz:** Fehlt die Tabelle (Migration nicht ausgeführt), gilt die Konfiguration,
  die Website bricht nicht.

## Entscheidung: Neuserialisierung der Seite im Listener

Der Listener erkennt Links mit einem echten HTML5-Parser statt mit regulären Ausdrücken.
Der Preis: Wurde mindestens ein Link ausgezeichnet, wird die **ganze Seite** neu
serialisiert. Geprüft an der Startseite im DDEV (Tagging an gegen aus): Inhalt und
Struktur sind identisch. Abweichungen gibt es nur bei Leerraum und Zeilenumbrüchen, und
Attribute ohne Wert werden als `attr=""` ausgegeben (`<x data-a>` wird zu `<x data-a="">`),
was im HTML gleichbedeutend ist. Wurde nichts ausgezeichnet, bleibt die Antwort
byte-genau gleich. Die Antwortzeit war auf der Testseite nicht messbar anders (37 ms mit,
39 ms ohne). Wer byte-genaue Ausgabe braucht, schaltet `file_download`, `link_outbound` und
`contact_click` ab; der Listener arbeitet dann nicht.

## Übergang in den Shop (#6)

Wer von der Website in den Sylius-Shop wechselt, soll in walkerOS derselbe Besucher bleiben.
Website und Shop liegen teils auf verschiedenen Domains, ein Cookie lässt sich dann nicht
teilen.

| Aufgabe | Zuständig |
|---|---|
| Ungecachte Route `/shop-uebergang?ziel=…`: Einwilligung prüfen, signierten Token bauen, 302 zum Shop mit `?wsc_t=<token>`, Allowlist der Shop-Hosts | dieses Bundle, #24 (umgesetzt, Sulu-Seite) |
| Geräte-Kennung als Cookie statt in localStorage (`deviceStorage: "cookie"`), damit der Server sie lesen kann; Übernahme im Shop; Löschen bei Widerruf | `Docker-Stacks/analytics-walkeros` #11 |
| Kennung aus dem Token an `walker.js` im Shop geben | `wsc_syliusbundle_walkeros` #6 |

- **Warum eine Umleitung statt eines Tokens im Link:** Sulu liefert Seiten aus dem
  HTTP-Cache. Ein Token pro Besucher im HTML stünde bei allen Besuchern im selben Link.
- **Warum in diesem Bundle:** Ursprünglich war `consentanalytics` vorgesehen (dort #48). Das
  wird archiviert. Die Route liest die Einwilligung serverseitig aus dem Cookie des
  Consent-Bundles (nur lesen) und die Geräte-Kennung aus dem Cookie von walkerOS.
- **Ohne Einwilligung** enthält der Token keine walkerOS-Kennung (Test `ShopHandoverTest`, im DDEV geprüft).

Was schon gilt:

- **Der Listener lässt Links auf `/shop-uebergang` unverändert.** Sie zeigen auf den eigenen
  Host und sind kein Sulu-Medium; die Shop-Adresse im Parameter `ziel` zählt nicht
  (abgesichert in `LinkTaggerTest::testShopTransitionLinksStayUntouched`). Die 302-Antwort
  der Route selbst fasst der Listener nicht an, er bearbeitet nur Antworten mit Status 200.
- **Direkte Links auf den Shop** zählen als `link outbound`, solange der Shop-Host nicht in
  `internal_hosts` steht. Für einen Shop desselben Betreibers gehört er dort hinein.
- Wer den Klick in den Shop messen will, legt eine eigene Regel an, z. B. mit dem Selektor
  `a[href^="/shop-uebergang"]` (Schreibweise siehe `README.md`, `rules`). Die Regel enthält
  nur feste Werte oder den Linktext, nie den Token.
- Der Token landet im Shop als Query-Parameter in der Adresse und damit im `page view`.
  Herausfiltern müssen ihn der Shop bzw. die Zielsysteme, wie bei den Parametern des
  Double-Opt-in.



### Vertrag Sulu und Shop (Version 1)

Das ist die **einzige** Schnittstelle zwischen der Sulu-Website und dem Shop. Solange sie gleich bleibt, lassen sich
beide Seiten unabhängig entwickeln. Änderungen nur hier festhalten und `v` erhöhen.

**Wer baut was:** Sulu **erzeugt** den Token (dieses Bundle, #24). Der Shop **nimmt ihn an**
(`wsc_syliusbundle_walkeros`, Variante A: **kein** eigener Banner im Shop). Ein Banner im Shop
(`wsc_syliusbundle_orestbidacookieconsent`, Variante B) ist nur eine spätere Option und ändert den Vertrag nicht.

1. **Ablauf:** Link im Theme → `GET /shop-uebergang?ziel=<https-Adresse im Shop>` auf der Sulu-Domain → `302` auf
   `<ziel>?wsc_t=<token>`. Der Token ist 120 s gültig (`ttl`) und gilt für diesen einen Übergang.
2. **Token:** `<body>.<signatur>`, beide Teile base64url ohne Auffüllzeichen.
   `body` ist JSON: `{"v":1,"consent":{"analytics":bool,"marketing":bool},"exp":<Unix-Sekunden>,"ids":{"walkeros":"<Kennung>"}}`.
   `ids` fehlt ohne `analytics` und ohne `marketing`. `signatur` ist HMAC-SHA256 über den **ersten Teil als Text**
   (nicht über das dekodierte JSON) mit dem gemeinsamen Schlüssel.
3. **Schlüssel:** Derselbe Wert auf beiden Seiten, in `.env.local` bzw. der Umgebung (Sulu:
   `WSC_WALKEROS_HANDOVER_SECRET`), nie im Repo. Wechsel nur mit kurzer Überlappung (der Shop prüft gegen
   alte und neue Fassung), weil Token nur 120 s leben.
4. **Der Shop prüft in dieser Reihenfolge:** Signatur mit `hash_equals` → `exp` nicht überschritten
   (Uhrabweichung bis 30 s großzügig) → `v` bekannt (sonst Token ignorieren, **nicht** raten). Unbekannte
   Felder werden ignoriert. Jeder Fehler heißt: Token verwerfen, normal weiterlaufen, **ohne** Einwilligung.
5. **Der Shop merkt sich** Einwilligung und Kennung für die Sitzung (Server-Sitzung oder Cookie nur des Shops) und
   entfernt `wsc_t` sofort aus der Adresse (Umleitung ohne den Parameter), damit Token nicht in `page view`,
   Verlauf oder Weitergaben landen. Der Token ist kein Dauer-Login: Die Sitzung des Shops trägt die Einwilligung weiter,
   auch über die Rückkehr vom Zahlungsanbieter.
6. **`walker.js` im Shop:** nur laden, wenn `analytics` **oder** `marketing` gilt. Die Kennung vor dem ersten Event
   vorgeben (`elb('walker user', { device: '<Kennung>' })` über den `elbLayer`-Stub, **geprüft ist das noch nicht**,
   Stack #11), Einwilligung mit `elb('walker consent', { analytics, marketing })` weitergeben. Ohne Token oder ohne
   Einwilligung kommt **kein** Request an den Collector.
7. **Widerruf im Shop (Variante A):** Link „Cookie-Einstellungen“ zurück auf die Sulu-Website (Seite mit dem Banner).
   Sulu liefert den Stand beim nächsten Übergang neu. Bis dahin gilt im Shop die Einwilligung der Sitzung; ein Widerruf auf
   Sulu beendet das Tracking im Shop erst mit dem nächsten Übergang oder dem Ende der Sitzung. Wenn das nicht reicht,
   braucht der Shop Variante B.
8. **Kennung:** Cookie `elbDeviceId` der Sulu-Domain (Stack #11), 8 bis 64 Zeichen `A-Za-z0-9_-`. Der Shop darf sie nur
   zusammen mit der Einwilligung speichern, auch an der Bestellung für das Server-Event (Stack #1).
9. **Nicht im Vertrag:** GA4-Client-ID (`ids.ga4`, reserviert, kommt mit der GA4-Entscheidung), Kundendaten jeder Art.

### Umsetzung der Route (#24)

- **Konfiguration** `wsc_sulu_walkeros.shop_handover`: `enabled` (Standard aus), `path`
  (`/shop-uebergang`), `hosts` (Liste der erlaubten Shop-Hosts, eine Liste für alle Webspaces), `secret`
  (HMAC-Schlüssel aus der Umgebung, z. B. `'%env(WSC_WALKEROS_HANDOVER_SECRET)%'`, nie im Repo), `ttl`
  (Sekunden, Standard 120), `consent_cookie` (`cc_cookie`), `token_parameter` (`wsc_t`). Ohne `secret`
  oder `hosts` ist die Route aus und antwortet 404.
- **Routing:** `@WSCSuluWalkerOSBundle/Resources/config/routing_website.yaml` in `config/routes/`
  einbinden; der Pfad kommt aus `shop_handover.path`.
- **Antworten:** `302` mit `?wsc_t=<token>` (vorhandene Query und Fragment bleiben, ein alter `wsc_t`
  wird ersetzt), `400` bei fehlendem oder nicht erlaubtem `ziel` (nur `https`, Host exakt in `hosts`,
  keine Zugangsdaten in der Adresse), alle mit `Cache-Control: private, no-store` und
  `Referrer-Policy: no-referrer`.
- **Token:** `base64url(JSON)` + `.` + `base64url(HMAC-SHA256)` (Vertrag oben). Inhalt:
  `{"v":1,"consent":{"analytics":…,"marketing":…},"exp":<Unix-Zeit>,"ids":{"walkeros":"<Kennung>"}}`.
  `ids` fehlt ohne `analytics` und ohne `marketing`. Die Kennung kommt aus dem Cookie `elbDeviceId`
  und wird nur übernommen, wenn sie 8 bis 64 Zeichen aus `A-Za-z0-9_-` hat. Der Shop prüft Signatur
  und `exp`, das Format stimmt `wsc_syliusbundle_consentanalytics` #5 ab.
- **Einwilligung lesen:** aus `cc_cookie` (Kategorien, Dienste). Wie in `walkeros-consent.js` zählt
  `analytics` nur, wenn der Dienst `walkeros` nicht abgewählt ist; eine nicht leere Dienstliste
  ohne `walkeros` gilt als abgewählt (Datenschutz zuerst).
- **Links im Theme:** `{{ wsc_shop_url('https://shop.example.eu/produkt/123') }}` liefert den Pfad
  der Route mit `ziel`; ein Ziel außerhalb von `hosts` oder ein abgeschalteter Übergang lassen die
  Adresse unverändert.
- **GA4-Client-ID (`_ga`)** ist noch nicht im Token. Das klärt `wsc_sulubundle_syliusheadless` #35
  zusammen mit der Entscheidung zu GA4.
- **Bekannte Eigenheit:** Zwei Cookies `cc_cookie` mit gleichem Namen (einmal nur für den Host, einmal
  für die Domain) liest PHP mit dem ersten Wert. Das trat nur nach einer geänderten Cookie-Domain im
  Testprojekt auf; Abhilfe: das alte Cookie im Browser löschen.

Abgenommen wird #6 erst zusammen mit #24 und Stack #11: Im Collector-Log tragen der letzte
Website-Event und der erste Shop-Event dieselbe Kennung, geprüft im DDEV mit Website und Shop
auf getrennten Domains.
