# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktives Issue:** #2 – Grundgerüst (Branch `feature/grundgeruest`)
**Erledigt diese Sitzung:** Projekt.md, CICD-Actions.md und Issue-Texte angepasst. Bundle-Skeleton mit Schalter pro Webspace, Tests, CI-Workflows, README und Docs angelegt.
**Nächster Schritt:** Im DDEV verifizieren (Bundle einbinden, cs-check, phpstan, test), dann CI vorab 1:1 mit `docker run` nachstellen. Danach auf Anweisung committen, pushen und die Gegenprobe (absichtlich rot) auf einem Wegwerf-Branch machen.
**Blocker / Offene Fragen:** Mirror nach GitHub und Dependabot alerts richtet Christian ein (siehe globale `git.md`). Ob die Schalter später zusätzlich im Admin editierbar sein sollen, ist offen.
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`. Ob der Branch neue Doctrine-Migrationen mitbringt, ist nicht geprüft.

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie committen oder pushen ohne ausdrückliche Anweisung; keine Migrationen ohne Bestätigung.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics`).
