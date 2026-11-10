# Architektur

```
Sulu-Templates des Projekts ── Twig-Funktionen dieses Bundles ── data-elb-Attribute
Response-Listener dieses Bundles ── Downloads und externe Links automatisch auszeichnen
Consent-Bundle ── walker.js erst nach Einwilligung ── liest die Attribute
walker.js ── POST https://collect.example.com/collect ── walkerOS-Stack ── Matomo, Meta, Pinterest, …
```

## Grundsätze

- **Nur Attribute.** Das Bundle lädt kein Skript und fragt keine Einwilligung ab. Die
  Abhängigkeit geht nur in eine Richtung: Das Consent-Bundle kennt dieses Bundle nicht.
- **Twig-Funktionen und Listener statt überschriebener Templates.** Die Templates gehören
  dem Projekt.
- **Standardmäßig aus.** Ohne ausdrückliche Konfiguration ändert das Bundle das HTML nicht.

## Bausteine

| Klasse | Aufgabe |
|---|---|
| `WSCSuluWalkerOSBundle` | Bundle-Klasse |
| `DependencyInjection\Configuration` | Konfigurationsbaum (`defaults`, `webspaces`, Events in den Gruppen `content` und `shop`) |
| `DependencyInjection\WSCSuluWalkerOSExtension` | Lädt Konfiguration und Services, meldet die Migrationen an, Alias `wsc_sulu_walkeros` |
| `Service\TaggingSettings` | Reine Logik: Tagging/Event für einen Webspace-Key an oder aus (Rangfolge siehe unten) |
| `Service\WebspaceTagging` | Fragt den Webspace der aktuellen Anfrage ab (Sulu-`RequestAnalyzer`). **Einziger Einstiegspunkt** für Twig-Funktionen und Listener |
| `Service\DoctrineTaggingOverrides` | Liest die Admin-Werte, einmal pro Anfrage. Fehlt die Tabelle, gilt die Konfiguration |
| `Entity\WebspaceTaggingSettings` | Ein Datensatz pro Webspace (Tabelle `wsc_walkeros_webspace_settings`) |
| `Admin\WebspaceTaggingAdmin` | Tab „WalkerOS" in den Webspace-Einstellungen, Rechte pro Webspace |
| `Controller\Admin\WebspaceTaggingController` | Admin-API zum Lesen und Speichern (`/admin/api/wsc/webspace-tagging`) |
| `EventListener\TaggingCacheTagSubscriber` / `TaggingCacheInvalidator` | Tag `wsc-walkeros` an jeder Website-Antwort, Entwertung beim Speichern |
| `Tagging\AttributeBuilder` | Reine Textlogik: baut `data-elb*`-Attribute, escaped für walkerOS-Syntax und HTML, lehnt ungültige Eingaben ab |
| `Twig\WalkerOSExtension` | `wsc_elb_globals`, `wsc_elb_entity`, `wsc_elb_action`; leer bei „aus“, bei Fehlern im Debug eine Exception, live nur ein Log-Eintrag |
| `Resources/js` | React-View des Tabs (drei Zustände je Schalter) |

## Rangfolge der Schalter

Je Wert gilt: **Admin** (Datenbank) vor **Webspace-Eintrag der Konfiguration** vor
**Standard der Konfiguration** (ohne Eintrag: aus). Im Admin hat jeder Schalter drei
Zustände: *Standard* (erben), *An*, *Aus*. Ist das Tagging eines Webspaces aus, ist auch
jedes Event aus.

## Entscheidung: Schalter im Sulu-Admin, YAML als Standard

Die Schalter pro Webspace stehen im Sulu-Admin (Tab „WalkerOS"); die YAML-Konfiguration
liefert die Standardwerte.

- **Warum:** Redakteure können das Tagging pro Webspace schnell aus- und einschalten,
  ohne Deployment. Das passt zu `wsc_sulubundle_consentanalytics` und dem Consent-Bundle.
- **Warum ein eigenes React-Modul:** Sulus eingebaute Formular-View übergibt bei einem
  Webspace-Tab die Webspace-ID nicht als `id`. Ein Singleton-Formular pro Webspace ließe
  sich damit nur über Umwege bauen. Das Consent-Bundle löst es mit einer eigenen View;
  hier dasselbe Muster, damit beide Bundles gleich funktionieren.
- **Warum ein Cache-Tag an jeder Seite:** Sulu liefert Seiten gecacht aus. Damit ein
  Umschalten sofort wirkt, tragen alle Website-Antworten das Tag `wsc-walkeros`, das
  beim Speichern entwertet wird. Auch Seiten ohne Attribute brauchen es, sonst blieben sie
  nach dem Einschalten ohne `data-elb` im Cache. Ohne aktiven HttpCache (Dev) passiert nichts.
- **Fehlertoleranz:** Fehlt die Tabelle (Migration nicht ausgeführt), gilt die Konfiguration,
  die Website bricht nicht.
