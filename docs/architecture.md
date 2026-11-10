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

## Bausteine (Stand Phase 1)

| Klasse | Aufgabe |
|---|---|
| `WSCSuluWalkerOSBundle` | Bundle-Klasse |
| `DependencyInjection\Configuration` | Konfigurationsbaum (`defaults`, `webspaces`, sieben Events) |
| `DependencyInjection\WSCSuluWalkerOSExtension` | Lädt Konfiguration und Services, Alias `wsc_sulu_walkeros` |
| `Service\TaggingSettings` | Reine Logik: Tagging/Event für einen Webspace-Key an oder aus |
| `Service\WebspaceTagging` | Fragt den Webspace der aktuellen Anfrage ab (Sulu-`RequestAnalyzer`). **Einziger Einstiegspunkt** für Twig-Funktionen und Listener |

## Entscheidung: Schalter in der Bundle-Konfiguration

Die Schalter pro Webspace stehen in der YAML-Konfiguration, nicht im Sulu-Admin.

- **Warum:** Kein Datenmodell und keine Migration nötig; der Stand ist versioniert und
  reproduzierbar im Projekt-Repository. Das Tagging ist eine Entwickler-Entscheidung
  (Theme und Stack müssen dazu passen), keine Redakteurs-Aufgabe.
- **Preis:** Eine Änderung braucht ein Deployment. Falls Redakteure den Schalter selbst
  setzen sollen, kann später ein Admin-Tab dazukommen. Die Lese-Schnittstelle
  (`TaggingSettings`) bliebe dabei gleich.
