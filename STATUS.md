# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-11

**Aktives Issue:** #7 – Prüfung und Release (GitHub-Mirror, Testmatrix, Datenschutz-Check)
**Erledigt diese Sitzung:** #4, #5, #10 und #11 (Doku) umgesetzt, CI 1:1 lokal nachgespielt, auf dem Runner grün, Gegenprobe bestanden. PR #12 nach `main` gemergt, Release `v2026-11-1` (Tag, ZIP) gebaut, `main` ist Standard-Branch. Leeres privates GitHub-Repo angelegt.
**Nächster Schritt:** Christian trägt den Push-Mirror in Forgejo ein; danach Branches, Commits und Tag auf GitHub mit Forgejo vergleichen und Lauf von `release.yml` prüfen. Dependabot alerts aktiviert Christian. Dann #7 (Testmatrix, Datenschutz-Check).
**Blocker / Offene Fragen:**
- Echter Lauf mit `walker.js` und Collector, echter YouTube/Vimeo-Player und DDEV-Test von #11 warten auf `consentanalytics` #47 (Ablauf in `docs/consent.md`).
- #9 (Shop-Events) wartet auf das Headless-Bundle, #6 (Sylius-Besucherkennung) ist offen.
- Kommentar im Stack-Repo `analytics-walkeros` #10 mit den Aktionsnamen `scroll_25…`, `engaged_15…` und `search view` ist noch nicht geschrieben.
- Sulu-HTTP-Cache in Nicht-Dev-Umgebung ungeprüft.
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`; `doctrine:schema:validate` meldet dort eine fehlende Spalte `iw_sulu_tailwind_theme_config.footer_config`. Nicht angefasst, wartet auf Entscheidung.
- Mit eingeschaltetem Tagging bekommt `<body>` immer Scroll- und Engagement-Aktionen; die Startseite hat nie mehr 0 `data-elb`.
- Ist das Tagging aus, bleibt von `<body {{ wsc_elb_globals() }}>` ein Leerzeichen im Tag (`<body >`).
- Der `sicherheit`-Job braucht bis zu 10 Minuten (Trivy-Datenbank).
- Im DDEV nach Änderung der Bundle-Konfiguration auch `bin/websiteconsole cache:clear` ausführen (`bin/console` allein reicht nicht, die Website zeigt sonst den alten Stand).
- Forgejo-MCP: `merge_pull_request` braucht den Parameter `style`; Standard-Branch umstellen darf die KI nicht (Berechtigung), das macht Christian.

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie committen oder pushen ohne ausdrückliche Anweisung; keine Migrationen ohne Bestätigung.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics`).
