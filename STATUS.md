# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktives Issue:** #3 – Grundattribute (Branch `feature/grundgeruest`)
**Erledigt diese Sitzung:** #2-Skeleton (`10be407`) und #8-Admin-Schalter (`086c231`) committet, Migration im DDEV ausgeführt, Admin-JS gebaut. Für #3 sind `AttributeBuilder`, die Twig-Funktionen `wsc_elb_globals/entity/action`, `docs/events.md` und `docs/theme.md` fertig, 37 Tests grün, im Sulu-Frontend geprüft (Sonderzeichen, Admin-Wert schlägt YAML).
**Nächster Schritt:** #3 abschließen: Collector-Log-Kriterium (`page view` mit globals) braucht `walker.js` + Stack, also #11 (Consent andocken). Danach #4 (Response-Listener) und #5/#10 (Events). Offen: Admin-Tab im Browser anklicken lassen/prüfen, Commit für #3, CI vorab 1:1 mit `docker run`, Push, Gegenprobe.
**Blocker / Offene Fragen:** Mirror nach GitHub und Dependabot alerts richtet Christian ein (siehe globale `git.md`).
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`. `doctrine:schema:validate` meldet dort eine fehlende Spalte `iw_sulu_tailwind_theme_config.footer_config` (Branch bringt offenbar keine Migration mit); nicht angefasst, wartet auf Entscheidung.
- Ist das Tagging aus, bleibt von `<body {{ wsc_elb_globals() }}>` ein Leerzeichen im Tag (`<body >`).

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie committen oder pushen ohne ausdrückliche Anweisung; keine Migrationen ohne Bestätigung.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics`).
