# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktives Issue:** #4 – Response-Listener (Branch `feature/grundgeruest`), Code und Doku fertig, Commit wartet auf Freigabe
**Erledigt diese Sitzung:** #3 committet (`ae560ce`). #4: `LinkTagger` und `LinkTaggingListener` (Downloads, externe Links, `mailto:`/`tel:`), 53 Tests grün, im Sulu-Frontend geprüft (Tagging an/aus, vorhandene `data-elb` unberührt). Seite mit Tagging ist inhaltlich identisch, nur Leerraum und `attr=""` ändern sich (siehe `docs/architecture.md`).
**Nächster Schritt:** #4 committen, danach #5/#10 (Twig-seitige Events: Suche, Formulare, Videos, Lesetiefe, Teaser). Vor dem ersten Push: CI 1:1 mit `docker run` nachspielen, dann Push und Gegenprobe. Sulu-HTTP-Cache in Nicht-Dev-Umgebung noch ungeprüft.
**Blocker / Offene Fragen:** Mirror nach GitHub und Dependabot alerts richtet Christian ein (siehe globale `git.md`).
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`. `doctrine:schema:validate` meldet dort eine fehlende Spalte `iw_sulu_tailwind_theme_config.footer_config` (Branch bringt offenbar keine Migration mit); nicht angefasst, wartet auf Entscheidung. Ebenso offen: Issue im Stack `analytics-walkeros` für die Mappings der neuen Eventnamen (dort wird bisher nur `page view` an Matomo gemappt).
- Ist das Tagging aus, bleibt von `<body {{ wsc_elb_globals() }}>` ein Leerzeichen im Tag (`<body >`).

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie committen oder pushen ohne ausdrückliche Anweisung; keine Migrationen ohne Bestätigung.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics`).
