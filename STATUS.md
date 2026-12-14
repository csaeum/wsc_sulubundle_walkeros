# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`, Event-Katalog: `docs/events.md`.

## Aktueller Stand — 2026-12-14

**Umzug (2026-12-14):** Das Repo liegt jetzt auf der neuen Forgejo-Instanz (`Sulu-Bundles/wsc_sulubundle_walkeros`) mit frischer
Historie (kein Tag, keine alten PRs). Push-Mirror nach GitHub und Dependabot alerts richtet Christian ein. Die Issue-Nummern wurden neu
vergeben: offen sind #1 (Roadmap, alt #1), #2 (Übergang in den Shop, alt #6) und #3 (Shop-Übergangs-Route mit Token, alt #24). Die 15
geschlossenen Issues der alten Instanz stehen in `docs/changelog.md`. **Nummern ohne Vermerk weiter unten in dieser Datei sind alte Nummern.**
**Aktives Issue:** keines in Arbeit. #2 und #3 warten nur auf Live-Tests (echte, getrennte Registrierbar-Domains, GA4-Client-ID, Collector-Log
des echten Stacks). Im DDEV ist der Übergang vollständig abgenommen (Token je Besucher auch unter `prod`-Cache, dieselbe Kennung in Sulu, Shop und Matomo).
**Stand des Codes:** Alle Phasen der Roadmap bis auf Phase 5 (Live-Test) sind erledigt und auf `main`: Twig-Funktionen und Listener, Admin-Tab,
Consent-Anbindung und `walker.js`-Loader, `walkeros-video.js`, `walkeros-userdata.js`, Shop-Twig-Funktionen (`wsc_elb_*`, alt #9 und #51),
Serverweg-Schalter für Meta und Pinterest, Shop-Übergang. Einzelheiten: `docs/events.md`, `docs/architecture.md`, `docs/consent.md`.
**Beim Neustart zuerst prüfen:**
1. `git status` und `git log` auf `main`, keine offenen Branches, auch nicht auf dem Server; letzter CI-Lauf auf `main` grün.
2. Die DDEV-Kopie unter `ddev/sulu-bundles/packages/wsc_sulubundle_walkeros` neu aus `Forgejo/Sulu-Bundles/` spiegeln (`rsync`, siehe `docs/setup.md`), beide Caches leeren.

**Nächster Schritt:** Erst Christians Tests, dann der erste Release-Tag nur auf ausdrückliche Anforderung (Format `vJJJJ-MM-X`; der neue
Stand hat noch keinen Tag, vorher `git fetch --tags`). Danach #2 und #3 nach dem Live-Test schließen, dann die Roadmap #1.
**Christian:** Ankunft in Meta Events Manager und Pinterest Tag Helper prüfen (Zeile in `docs/testmatrix.md`), Cookie-Liste der
Datenschutzerklärung um `_fbc`, `_fbp`, `_epik` ergänzen, in Matomo die ausgeschlossenen Abfrageparameter setzen (`token,email,wsc_t,confirm,hash`
plus die der eigenen Double-Opt-in-Links). Die Mappings entstehen im Stack-Repo `Docker-Stacks/analytics-walkeros`, nicht hier.
**Blocker / Offene Fragen:**
- #2 und #3 warten auf den Test mit echten Domains und den Collector-Log-Nachweis (Produktivserver oder Stack mit `user`-Ausgabe).
- AJAX-Formulare (ohne Seitenwechsel) und der Sylius-Checkout sind für `user_data` nicht abgedeckt.
**Stolperfallen:**
- `composer update` im DDEV bricht am Ende mit „Could not authenticate against github.com" ab (Flex-Rezepte). Pakete sind trotzdem installiert.
- Das Tailwind-Bundle im DDEV ist eine Kopie von `feat/3.0.0`. Seit dem Neuaufbau ist das Schema synchron (`doctrine:schema:validate` grün); die fehlende Spalte `footer_config` betraf nur die alte Datenbank.
- Der Webspace `website` des Skeletons ist englisch (`language:en` in `data-elbglobals`). Inhalte der alten DDEV-Datenbank sind nicht übernommen.
- Git spricht Forgejo per SSH über den Bitwarden-SSH-Agent an (Einrichtung siehe „Einrichtung auf einem neuen PC“). Ist Bitwarden Desktop gesperrt oder geschlossen, scheitern `git fetch`/`push` mit „Permission denied (publickey)“. Der SSH-Port von Forgejo ist nur im LAN erreichbar, ausser Haus nur per VPN.
- Im DDEV nach Änderung der Bundle-Konfiguration `bin/websiteconsole cache:clear` ausführen, `bin/console cache:clear` allein reicht nicht (sonst zeigt die Website den alten Stand).
- Mit eingeschaltetem Tagging hängen am Ende des `<body>` immer die versteckten Marker für Lesetiefe und Verweildauer; die Startseite hat nie mehr 0 `data-elbaction`. Im Dev-Modus prüfen: Die Startseite hat `Cache-Control: public, max-age=240`, Chrome zeigt nach Änderungen die alte Seite, mit `?nc=<n>` neu laden. Ist das Tagging aus, bleibt von `<body {{ wsc_elb_globals() }}>` ein Leerzeichen im Tag.
- HTTP-Cache prüfen geht nur ausserhalb von `dev` (`APP_ENV=prod` in `.env.local` des DDEV-Projekts). In `prod` fehlt `X-Symfony-Cache`; ein Treffer zeigt sich an `Age` > 0. Der Speicher liegt unter `var/share/prod/http_cache`, die Tags eines Eintrags stehen dort im Klartext.
- Semgrep meldet mit `p/php`, `p/javascript` und `p/security-audit` ein reines `eval($_GET[...])` nicht (`system($_GET[...])` schon).
- Seit #25 (Debian-Spiegel, Werkzeug-Cache am Runner) dauert ein CI-Lauf rund 1 Minute. PRs erst nach grünem Branch-Lauf mergen, den Branch erst danach löschen (sonst scheitert der Checkout im `sicherheit`-Job).
- Forgejo-MCP: `merge_pull_request` braucht den Parameter `style` (z. B. `merge`).
- Tooling im DDEV: `ddev exec` wertet `$`-Variablen in Inline-Code vorzeitig aus (Skriptdatei verwenden); `cs-fix` läuft auf der DDEV-Kopie, danach `src/` und `tests/` per `rsync` zurückspielen; ein Vordergrund-`sleep` ist blockiert (`timeout N tail -f /dev/null` verwenden).

## Einrichtung auf einem neuen PC

1. Repo klonen: `https://git.domain.xx/Sulu-Bundles/wsc_sulubundle_walkeros.git` (eigene Forgejo-Adresse) nach `~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/`. Auf `main` arbeiten wie üblich über Feature-Branch und PR.
   **Git-Zugang per SSH aus Bitwarden** (gilt global für alle Repos, kein Token):
   - Bitwarden Desktop: SSH-Agent eingeschaltet, Schlüssel im Tresor, Public Key in Forgejo hinterlegt. Der Agent-Socket liegt unter `~/.bitwarden-ssh-agent.sock`.
   - `~/.ssh/config`: `Host *` mit `IdentityAgent ~/.bitwarden-ssh-agent.sock`, dazu für den Forgejo-Host im LAN (`forgejo.domain.xx`) `User git` und `Port 2222`. Host-Schlüssel per `ssh-keyscan -p 2222` in `~/.ssh/known_hosts`.
   - `~/.gitconfig`: `url."ssh://git@forgejo.domain.xx:2222/".insteadOf "https://git.domain.xx/"`, damit HTTPS-Remotes und Klon-Adressen automatisch über SSH laufen. Dazu `user.name` und `user.email` des Autors setzen.
   - Test: `ssh -T forgejo.domain.xx` meldet „successfully authenticated“.
2. DDEV-Projekt `sulu-bundles` (`~/Entwicklungsumgebung/ddev/sulu-bundles`, https://sulu-bundles.ddev.site) mit den Bundle-Kopien unter `packages/`: dieses Bundle, `wsc_sulubundle_orestbidacookieconsent`, `wsc_sulubundle_syliusheadless`, Tailwind-Theme (`feat/3.0.0`). Einspielen per `rsync`, Neuaufbau und LAN-Zugriff siehe `docs/setup.md`.
3. Die DDEV-Konfiguration des Bundles liegt dort in `config/packages/wsc_sulu_walkeros.yaml` (Webspace `website` an). Sie ist nicht im Repo.
4. **MCP-Server wieder einrichten:** Forgejo (`forgejo-mcp`) und GitHub (offizieller MCP, nur für Mirror-Repos, Actions-Meldungen und Alerts), Einrichtung steht in der globalen `README.md` von `AI-Rules-MD`.
5. **Chrome-Zugang:** Erweiterung „Claude in Chrome" im Chrome des neuen PCs installieren, mit demselben Claude-Konto anmelden, Seitenrechte für `https://sulu-bundles.ddev.site` erlauben. Im Sulu-Admin loggt Christian sich selbst ein. Einsatz: Admin-Tab „WalkerOS“ prüfen, Testmatrix mit Netzwerk-Tab und Konsole durchspielen.
6. **Push-Mirror und Token:** Der Mirror nach GitHub ist in Forgejo eingetragen (Repo → Einstellungen → Mirror-Einstellungen). Der Mirror-Token gehört Christian, Ablaufdatum im Kalender. Er ist nicht Teil des Repos.
7. Die Claude-Memory (`~/.claude/projects/…/memory/`) ist für dieses Projekt leer. Alles Wissen steht in dieser Datei, `Projekt.md`, `CICD-Actions.md` und `docs/`.

## Streng beachten (prüft kein Test)

- Keine echten Domains, Kundennamen oder Secrets in Code, Doku, Tests, Commits und Issues, nur Platzhalter (`example.com`, `domain.xx`).
- Quellcode nie im DDEV editieren, nur unter `Forgejo/` und per `rsync` spiegeln.
- Nie auf `main` committen. Keine Migrationen ohne Bestätigung. Releases (Tags) nur nach grünem Lauf auf `main`.
- Nie dasselbe Ziel doppelt beliefern (walkerOS und derselbe Dienst über die Sulu-Analytics-Verwaltung oder ein Theme-Skript).
- Keine Formularinhalte in Attributen. Einzige Ausnahme ist das Opt-in `user_data` (nur Hash, nur mit Marketing-Einwilligung, Begründung in `Projekt.md`).
