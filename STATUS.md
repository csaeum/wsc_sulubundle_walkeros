# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktives Issue:** #5 / #10 – Events ohne Template-Änderung (Branch `feature/grundgeruest`), Code und Doku fertig, Commit wartet auf Freigabe
**Erledigt diese Sitzung:** #4 committet (`9ee6953`). `ElementTagger` (Regeln per CSS-Selektor, eingebaut Akkordeon und Suche, Standardregeln für das Tailwind-Theme: Formular-Erfolg, Teaser, CTA, Share), Listener umbenannt in `HtmlTaggingListener` (eine Seite, ein Parse). 65 Tests grün, im Sulu-Frontend geprüft.
**Nächster Schritt:** #5/#10 sind umgesetzt (`video` als Listener + `walkeros-video.js`, ungecommittet). Das Skript ist nur mit Node-Logiktest und gefälschtem Player geprüft; echter Lauf mit `walker.js` und echtem YouTube/Vimeo-Frame steht noch aus (wartet auf `consentanalytics` #47, Ablauf in `docs/consent.md`). Dann #11 (Consent/`walker.js` andocken), CI 1:1 mit `docker run`, Push, Gegenprobe. Sulu-HTTP-Cache in Nicht-Dev-Umgebung noch ungeprüft.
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
