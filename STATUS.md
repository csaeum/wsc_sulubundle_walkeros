# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktive Issues:** #2 – Grundgerüst, #8 – Admin-Schalter (Branch `feature/grundgeruest`)
**Erledigt diese Sitzung:** Skeleton ist committet (`10be407`). Für #8 sind Entity, Migration, Override-Provider, Admin-Tab, Admin-API, Cache-Tag, React-View, Übersetzungen und Tests geschrieben und im DDEV grün (cs-check, PHPStan, PHPUnit, lint:container). Routen sind im DDEV eingebunden.
**Nächster Schritt (wartet auf Bestätigung von Christian):** 1) Migration `Version20261110200000` im DDEV ausführen, 2) Admin-JS einbinden (`npm install` und Admin-Build, siehe `docs/setup.md`), 3) Tab im Browser durchspielen, Cache-Entwertung prüfen. Danach committen, CI vorab 1:1 mit `docker run` nachstellen, pushen und die Gegenprobe (absichtlich rot) auf einem Wegwerf-Branch machen.
**Blocker / Offene Fragen:** Mirror nach GitHub und Dependabot alerts richtet Christian ein (siehe globale `git.md`).
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`. Ob der Branch neue Doctrine-Migrationen mitbringt, ist nicht geprüft.

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie committen oder pushen ohne ausdrückliche Anweisung; keine Migrationen ohne Bestätigung.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und Dispatcher aus `consentanalytics`).
