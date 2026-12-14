# STATUS – WSC Sulu WalkerOS Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`, Event-Katalog: `docs/events.md`.

## Aktueller Stand — 2026-11-15

> **PAUSE (2026-11-15 abends):** Die Arbeit ruht, bis der Agent im Repo `wsc_sulubundle_syliusheadless` fertig ist.
> **Beim Neustart zuerst alles aktualisieren und prüfen, was wirklich noch fehlt:** diese Datei gegen den Remote
> abgleichen (Issues #6, #9, #24, PRs, CI-Läufe), den Stand im Headless-Repo über die Forgejo-API lesen (nicht über
> einen alten lokalen Klon) und erst danach entscheiden. Die Liste unten ist der Stand beim Stopp, kein Auftrag.
>
> | Punkt | Stand beim Stopp |
> |---|---|
> | **PR #49** (`feat/shop-twig-functions`) | offen, **nicht gemergt**, CI nicht abgewartet. Acht Twig-Funktionen für die Shop-Events (`wsc_elb_product_view` bis `wsc_elb_cart_checkout`) mit strenger Prüfung (nur Felder des Katalogs, Beträge nur als Zahl mit Punkt). Das Headless-Bundle hat die Sulu-Seite von #9 aber schon umgesetzt (PR #82, `ShopTracker`, `wsc_sylius_elb_*`) und ruft die allgemeinen Methoden `globals`/`entity`/`action` auf; es braucht die neuen Funktionen nicht. **Zu entscheiden:** strengere API behalten (dann stellt das Headless-Bundle um) oder PR schließen. |
> | **#24 / #6** | offen. Im DDEV geprüft (2026-11-15, Kommentar in #24): zwei Besucher je eigener Token, Fremd-Host und `http` ergeben 400, ohne Einwilligung keine Kennung im Token und im Shop weder `elbDeviceId` noch eine Zeile in `wsc_walkeros_order_context` (Testbestellung 27). Es fehlen: Test auf echten getrennten Domains, Nachweis derselben Kennung im Collector-Log des echten Stacks, Lauf der Route unter `APP_ENV=prod` mit HTTP-Cache. |
> | **#9** | Sulu-Seite im Headless-Bundle umgesetzt (dortiges #68, Teil 1). Offen: Echtlauf mit Collector, Übergang über `/shop-uebergang` mit dessen #30/#31, Preisbasis (dessen #75), Mappings der Shop-Events im Stack (#10). |
> | **Matomo (Stack #10)** | gemappt und lokal geprüft; live hängt am Deploy des Stack-`main` durch Christian, danach Site 12 prüfen und die ausgeschlossenen Parameter in Matomo setzen (`token,email,wsc_t,confirm,hash` plus die eigenen Double-Opt-in-Parameter). Meta und Pinterest (Browser und Serverweg) sind im Stack auf `main`. |
> | **DDEV** | Die Kopie unter `packages/wsc_sulubundle_walkeros` enthält den Stand von `feat/shop-twig-functions`, nicht von `main`. Vor weiterer Arbeit neu spiegeln (`rsync`, siehe `docs/setup.md`) und beide Caches leeren. Die Testseite `/walkeros-shop` im Testprojekt nutzt die neuen Funktionen. Testbestellung 27 im Sylius-Testshop bleibt als Testdatensatz. |

**Aktives Issue:** #24 (Shop-Übergang, Abnahme mit dem Shop) und #6. #7 und die Phasen #2 bis #5 sind abgeschlossen (Roadmap #1 bleibt bis #6 offen). Letztes Release: `v2026-11-7` (Serverweg für Meta und Pinterest, GA4-Mess-ID und Pixel-IDs je Webspace, Shop-Events-Doku), der GitHub-Mirror steht auf demselben Commit. **#24 Sulu-Seite umgesetzt** (Route `/shop-uebergang`, Token, `wsc_shop_url`, Doku in `docs/architecture.md`); im DDEV geprüft (Stand 2026-11-15, Kommentar in #24): zwei Besucher bekommen je eigenen Token, Fremd-Host und `http` ergeben 400, ohne Einwilligung keine Kennung im Token; der Shop nimmt den Token an (Sylius-Bundles #6 und #8) und setzt ohne Einwilligung weder `elbDeviceId` noch speichert er eine Kennung an der Bestellung (echter Checkout im Browser). Offen für #24: Nachweis derselben Kennung im Collector-Log des echten Stacks, Test auf echten getrennten Domains, GA4-Client-ID.
**Shop-Vertrag festgeschrieben (2026-11-13):** Token-Format Version 1 (`v` im Token) und Pflichten des Shops stehen in `docs/architecture.md` („Vertrag Sulu und Shop“), der gemeinsame Katalog aller Shop-Events (Sulu-Headless und Sylius-Checkout) in `docs/events.md`. Entscheidung: Im Sylius-Checkout gibt es zunächst **keinen eigenen Banner** (Variante A, Token plus Link zurück zu Sulu); `wsc_syliusbundle_orestbidacookieconsent` ist nur eine spätere Option (Variante B).
**GA4-Mess-ID je Webspace (2026-11-13, Branch `feat/ga4-messid`):** Feld `ga4_measurement_id` (Konfiguration, Admin-Tab „GA4-Mess-ID“, Migration `Version20261113120000`, im Testprojekt einzeln ausgeführt). Der Loader hängt `?ga4=G-…` an `walker.js` und setzt den Einwilligungsschlüssel `ga4`; Gegenstück im Stack ist PR #16 (nginx setzt die ID ein). Im Echtlauf geprüft (mit ID, ohne ID, Widerruf). Der Admin-Tab ist im Browser geprüft (Speichern, Normalisierung, ungültige ID abgelehnt). Meta und Pinterest folgen mit demselben Muster (Pixel-ID je Webspace, Tokens im Stack).

**Meta-Pixel- und Pinterest-Tag-ID je Webspace (2026-11-13, Branch `feat/ga4-messid`):** Felder `meta_pixel_id` und `pinterest_tag_id` (Konfiguration, Admin-Tab, Migration `Version20261113130000`, im Testprojekt einzeln nach Freigabe ausgeführt). Der Loader hängt `?meta=` und `?pinterest=` an `walker.js` und setzt die Einwilligungsschlüssel `meta` und `pinterest` (Marketing und ID). Im Echtlauf mit dem lokalen Stack geprüft (Tabelle in `docs/testmatrix.md`); die Ankunft in Meta Events Manager und Pinterest Tag Helper prüft Christian.

**Serverweg-Schalter (2026-11-13, Branch `feat/server-switch`):** Felder `meta_server` und `pinterest_server` (Konfiguration, Admin-Tab „Meta/Pinterest serverseitig senden“, Migration `Version20261113140000`, im DDEV ausgeführt). Der Loader setzt `data-meta-server`/`data-pinterest-server` und die Schlüssel `metaServer`/`pinterestServer`; ohne Browser-Pixel setzt das Skript `_fbc`, `_fbp`, `_epik`. Gehört zum Stack-Branch `feat/capi-server-only`. Echtlauf im DDEV bestanden (nur Mock-Server, echte Konten offen); Admin-Tab mit den zwei Auswahlfeldern geprüft.

**Stand der Arbeit:** Das Bundle lädt `walker.js` jetzt selbst (#23 abgeschlossen; im Echtlauf mit lokalem Stack kommt `page view` an, ohne Einwilligung und nach Widerruf geht kein Request raus): `{{ wsc_elb_loader() }}` direkt nach `{{ wsc_cookie_consent() }}`, Adresse je Webspace im Admin-Tab oder als `walker_url` (Migration `Version20261113070000`). Ladebedingung laut #27: Analyse **oder** Marketing; ein unter „Analyse“ abgewählter Dienst `walkeros` zählt nicht (Tabelle in `docs/consent.md`). Im DDEV mit einer Attrappe von `walker.js` geprüft (Erstbesuch, nur notwendig, nur Analyse, nur Marketing, Widerruf). `consentanalytics` wird archiviert; seine Issues #47/#48 sind hier #23/#24. Für Sulu gibt es nur noch `wsc_sulubundle_orestbidacookieconsent` (ab `v2026-11-4` mit Dienst `walkeros`) und dieses Bundle. `main` ist Standard-Branch und der einzige Weg zu Releases (immer über Branch und PR, nie direkt). Releases: `v2026-11-1` (Grundgerüst, Listener, Regeln, Video, Consent-Doku, CI), `v2026-11-2` (Enhanced Conversions) `v2026-11-3` (Cache-Tag vor FOSHttpCache, #19; nach dem Update den HTTP-Cache einmal leeren) und `v2026-11-4` (Loader `wsc_elb_loader()` #23, `walker_url` je Webspace, Marker je Stufe #32, `?v=`-Hash an den Skripten; Release-Lauf grün, ZIP am Release, Update-Hinweise im Release-Text). `v2026-11-5` bis `v2026-11-7` (GA4-Mess-ID, Meta-Pixel- und Pinterest-Tag-ID, Serverweg-Schalter, Shop-Vertrag und Shop-Events-Katalog, Shop-Übergang #24). Der GitHub-Push-Mirror läuft, das Repo ist öffentlich.

**Umzug:** Das DDEV-Projekt `sulu-bundles` ist auf dem neuen PC frisch aufgesetzt (Sulu `~3.0.11`, Theme `feat/3.0.0` Commit `b06d581`, Consent-Bundle `main`), die CI-Prüfungen des Bundles laufen dort grün (cs-check, PHPStan, 79 Tests). Die Schritte stehen in `docs/setup.md` („Testprojekt neu aufsetzen“, „Zugriff von einem anderen Rechner im LAN“). Noch offen: Firewall-Port 80/443 öffnen (Christian, `sudo`), Hosts-Eintrag auf dem Zweitrechner, Admin-Passwort ändern, Cookies im Webspace-Tab „Cookie Consent“ anhaken, `wsc_sulubundle_syliusheadless` einbinden (privates Repo, Klonen geht per SSH).

**Was das Bundle kann (Details in `docs/events.md`):**
- Twig-Funktionen und `data-elbglobals` (#3), Schalter je Webspace (Standard aus), jedes Event einzeln abschaltbar, Admin-Tab „WalkerOS“ (DB vor YAML-Webspace vor YAML-Standard).
- `HtmlTaggingListener`: Downloads, externe Links, `mailto:`/`tel:`, Akkordeon, Suche, Regeln per CSS-Selektor (`default_rules` für das Tailwind-Theme, eigene unter `rules`), Lesetiefe und Verweildauer als versteckte Marker je Stufe (#32), Video-Marker. Templates bleiben unverändert.
- `walkeros-video.js` (YouTube, Vimeo, Datei) und `walkeros-userdata.js` (Enhanced Conversions, **Opt-in `user_data` je Webspace, Standard aus**, gehashte E-Mail/Telefon, nur mit Marketing-Einwilligung). Beide lädt `walkeros-consent.js` nach `walker.js` (nur bei eingeschaltetem Event).
- `walkeros-consent.js` (#23): `elb`-Stub, `window.wscConsent` abonnieren, `elb('walker consent', …)` bei jeder Änderung, `walker.js` nach Einwilligung laden.

**Nächste Schritte (in dieser Reihenfolge):**
1. **#24 abnehmen und #6 schließen:** Die Annahme im Shop ist umgesetzt und im DDEV geprüft (siehe oben). Es fehlen der Test mit Sulu und Sylius auf echten, getrennten Domains und der Nachweis im Collector-Log des echten Stacks (der lokale Log zeigt `user` nicht): dieselbe Kennung vor und nach dem Wechsel. Der Stack legt die Geräte-ID seit Stack #11 als Cookie ab (`docs/geraete-kennung.md` im Stack-Repo, Übernahme im Shop dort beschrieben). Ein Lauf der Route unter `APP_ENV=prod` mit echtem HTTP-Cache steht ebenfalls noch aus.
2. **Matomo (Stack #10):** Live (Produktivserver) kam am 2026-11-13 nur ein Test-`page view` an; Christian deployt den aktuellen Stack-`main`, danach erneut prüfen. Dazu in Matomo die ausgeschlossenen Abfrageparameter setzen (`token,email,wsc_t,confirm,hash` plus die der eigenen Double-Opt-in-Links). Die Mappings entstehen im Stack-Repo `Docker-Stacks/analytics-walkeros`, nicht hier.
3. **#9 Shop-Events:** sobald das Headless-Bundle so weit ist. Dessen Wissensgrundlage steht in `wsc_sulubundle_syliusheadless` #68 (ersetzt dort #35). Zusammen mit Stack #10 (Mappings der neuen Events).
4. **Christian:** Ankunft in Meta Events Manager und Pinterest Tag Helper prüfen (Zeile in `docs/testmatrix.md`), echte Konten und Tokens auf dem Produktivserver, Cookie-Liste der Datenschutzerklärung um `_fbc`, `_fbp`, `_epik` ergänzen.

**Blocker / Offene Fragen:**
- #24 und #6 warten auf den Test mit echten Domains und den Collector-Log-Nachweis (Produktivserver oder Stack mit `user`-Ausgabe).
- Dependabot alerts auf GitHub aktiviert Christian (GitHub → Settings → Advanced Security → *Dependabot alerts*). Ob `release.yml` (CodeQL) auf GitHub nach dem Tag-Push übersprungen wurde, ist nicht geprüft (kein MCP-Zugriff auf Actions-Läufe): unter `https://github.com/csaeum/wsc_sulubundle_walkeros/actions` ansehen.
- Im Stack-Repo `Docker-Stacks/analytics-walkeros` #10 stehen die neuen Eventnamen als Kommentar. Die Matomo-Mappings sind dort umgesetzt (lokal geprüft, live offen); offen sind Meta und Pinterest sowie das Filtern personenbezogener Query-Parameter (Double-Opt-in) in GA4 und Matomo sind dort umzusetzen, nicht hier.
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
- Forgejo-MCP: `merge_pull_request` braucht den Parameter `style`. Den Standard-Branch umstellen darf die KI nicht (Berechtigung), das macht Christian.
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
