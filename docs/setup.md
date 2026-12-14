# Setup: DDEV-Testprojekt

Getestet wird in einem aktuellen Sulu im DDEV-Projekt `~/Entwicklungsumgebung/ddev/sulu-bundles/`
(PHP 8.4, nginx-fpm, MariaDB 11.8, `sulu/sulu ~3.0.11`, Symfony 7.4). Dort sind eingebunden:

| Bundle | Rolle |
|---|---|
| `itech-world/sulu-tailwind-theme-bundle` (Branch `feat/3.0.0` von steeven-th) | Theme-Basis |
| `wsc/sulu-orestbida-cookie-consent-bundle` | Consent Manager, Pflicht-Partner |
| `wsc/sulu-walkeros-bundle` | dieses Bundle |

Der Quellcode liegt in `~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_walkeros/`
und wird **nie** im DDEV bearbeitet, sondern per `rsync` dorthin gespiegelt:

```bash
rsync -a --delete \
  --exclude=.git --exclude=.idea --exclude=vendor --exclude=composer.lock \
  ~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_walkeros/ \
  ~/Entwicklungsumgebung/ddev/sulu-bundles/packages/wsc_sulubundle_walkeros/
```

Im DDEV-Projekt ist das Bundle ein Composer-Path-Repository mit `symlink: true`:

```bash
cd ~/Entwicklungsumgebung/ddev/sulu-bundles
ddev composer config repositories.wsc-walkeros \
  '{"type":"path","url":"./packages/wsc_sulubundle_walkeros","options":{"symlink":true}}'
ddev composer require wsc/sulu-walkeros-bundle:@dev
```

Danach `config/bundles.php` prüfen (Eintrag `WSCSuluWalkerOSBundle`), Cache leeren und die
Konfiguration `config/packages/wsc_sulu_walkeros.yaml` anlegen (siehe README). Im Testprojekt:

```yaml
wsc_sulu_walkeros:
    internal_hosts: [shop.example.com]
    defaults:
        enabled: false
    default_rules: true
    webspaces:
        website:
            enabled: true
```

## Testprojekt neu aufsetzen

So wurde das Testprojekt am 2026-11-11 auf einem neuen Rechner angelegt. Die Projektdateien
(`composer.json`, `config/`, `templates/`, `assets/`) liegen nur im DDEV, nicht im Repo.

### 1. DDEV und Sulu-Skeleton

```bash
mkdir -p ~/Entwicklungsumgebung/ddev/sulu-bundles && cd ~/Entwicklungsumgebung/ddev/sulu-bundles
ddev config --project-type=symfony --php-version=8.4 --database=mariadb:11.8 \
  --project-name=sulu-bundles --docroot=public
ddev start
ddev composer create-project "sulu/skeleton:^3.0" --no-interaction
```

DDEV schreibt die Datenbank-Verbindung selbst in `.env.local`. Ohne `mkcert` läuft das Projekt nur
über `http://`.

### 2. Bundles nach `packages/`

- dieses Bundle per `rsync` (siehe oben)
- `wsc_sulubundle_orestbidacookieconsent` (Branch `main`) und das Tailwind-Theme
  (`https://github.com/steeven-th/SuluTailwindThemeBundle.git`, Branch `feat/3.0.0`) jeweils in
  ein leeres Verzeichnis klonen und per `rsync -a --delete --exclude=.git` nach
  `packages/wsc_sulubundle_orestbidacookieconsent/` bzw. `packages/SuluTailwindThemeBundle/` spiegeln

Alle drei als Path-Repository mit `symlink: true` eintragen (`repositories.wsc-walkeros`,
`repositories.wsc-cookieconsent`, `repositories.tailwind-theme`) und gemeinsam einbinden:

```bash
ddev composer require --no-interaction itech-world/sulu-tailwind-theme-bundle:@dev \
  wsc/sulu-orestbida-cookie-consent-bundle:@dev wsc/sulu-walkeros-bundle:@dev
```

### 3. Routen

| Datei unter `config/routes/` | Inhalt |
|---|---|
| `wsc_walkeros.yaml` | Admin-API dieses Bundles (siehe README) |
| `wsc_walkeros_website.yaml` | Route `/shop-uebergang` (#24), Ressource `@WSCSuluWalkerOSBundle/Resources/config/routing_website.yaml`; im Testprojekt mit `shop_handover` und `WSC_WALKEROS_HANDOVER_SECRET` in der `.env.local` |
| `wsc_orestbida_cookie_consent.yaml` | Admin-API des Consent-Bundles, Präfix `/admin/api/wsc` |
| `wsc_orestbida_cookie_consent_website.yaml` | Website-Route des Consent-Bundles, `type: portal` |
| `itech_world_sulu_tailwind_theme.yaml` | `@ItechWorldSuluTailwindThemeBundle/src/Controller/`, `type: attribute` |

### 4. Datenbank (nur nach Bestätigung)

```bash
ddev exec php bin/adminconsole sulu:build dev --no-interaction   # Schema + Benutzer admin/admin
ddev exec php bin/adminconsole doctrine:migrations:migrate --no-interaction
ddev exec php bin/adminconsole wsc:cookie-consent:import-defaults
ddev exec php bin/adminconsole assets:install public
```

`sulu:build dev` legt das Schema aus den Entities an, also auch die Tabellen der Bundles. Die
Nach einer Änderung der Skripte des Bundles `assets:install public` erneut ausführen: Das Projekt hält eine
**Kopie** unter `public/bundles/`, der Hash `?v=` in der Adresse kommt aber aus der Quelle. Im Browser dann
den Cache der Datei auffrischen (`fetch(url, {cache: 'reload'})`), sonst läuft die alte Fassung weiter.

Tabellen-Migrationen der WSC-Bundles überspringen sich dann per `skipIf`; die Migration mit den
Consent-Kategorien fügt die fehlenden Daten ein. Prüfen mit `doctrine:schema:validate`.

### 5. Frontend (Tailwind 4, Encore)

Das Flex-Rezept des Themes trägt `package.json` und `assets/controllers.json` ein. Von Hand:

- `assets/styles/app.css`: `@import "tailwindcss";`, die beiden Theme-Imports und
  `@source` auf die Theme-Templates und `../../templates` (siehe README des Themes)
- `postcss.config.js` mit `@tailwindcss/postcss`
- `webpack.config.js`: `.enablePostCssLoader()` und `config.resolve.symlinks = false`
- `npm install --save-dev @tailwindcss/postcss postcss postcss-loader @symfony/stimulus-bridge`

**Stolperfalle:** Ohne `@symfony/stimulus-bridge` bricht `npm run build` mit „dependency not
found" in `assets/stimulus_bootstrap.js` ab. Flex installiert das Paket nicht mehr selbst.

Admin-JS: zusätzlich zu diesem Bundle (siehe unten) auch
`sulu-itech-world-sulu-tailwind-theme-bundle` (`…/sulu-tailwind-theme-bundle/public/js`) und
`sulu-wsc-orestbida-cookie-consent-bundle` (`…/src/Resources/js`) eintragen und importieren.

### 6. Basis-Template und Theme

`templates/base.html.twig` ist eine Kopie der `base.html.twig` des Themes, ergänzt um
`{{ wsc_elb_globals({template: template|default(null), page: uuid|default(null)}) }}` im
`<body>` und `{{ wsc_cookie_consent() }}` vor `</body>`. Danach:

```bash
ddev exec php bin/adminconsole iw-sulu:theme:install corporate --webspace=website
ddev exec php bin/websiteconsole cache:clear
```

## Zugriff von einem anderen Rechner im LAN

DDEV bindet den Router standardmässig nur an `127.0.0.1`. Freigabe für das LAN (global, gilt für
alle DDEV-Projekte):

```bash
ddev config global --router-bind-all-interfaces=true
ddev restart
```

`bind_all_interfaces` im Projekt bleibt **aus**, sonst ist auch die Datenbank im LAN erreichbar.

Dazu kommen zwei Schritte ausserhalb von DDEV:

1. **Firewall** des DDEV-Rechners (NixOS) für Port 80/443 öffnen, in
   `/etc/nixos/configuration.nix`: `networking.firewall.allowedTCPPorts = [ 80 443 ];`, danach
   `sudo nixos-rebuild switch`.
2. **Hosts-Eintrag** auf dem anderen Rechner, weil `*.ddev.site` immer auf `127.0.0.1` zeigt:
   `<LAN-IP des DDEV-Rechners>  sulu-bundles.ddev.site` (Linux `/etc/hosts`, Windows
   `C:\Windows\System32\drivers\etc\hosts`).

Mit LAN-Zugriff das Admin-Passwort `admin` ändern.

## Admin-Schalter einbinden

1. **Routen** in `config/routes/sulu_admin.yaml` (siehe README, Abschnitt „Einbindung").
2. **Migration** (legt `wsc_walkeros_webspace_settings` an), nur nach Bestätigung ausführen:
   `ddev exec bin/console doctrine:migrations:migrate`
3. **Admin-JS:** In `assets/admin/package.json` die Abhängigkeit ergänzen und in
   `assets/admin/app.js` importieren:
   ```json
   "sulu-wsc-walkeros-bundle": "file:../../vendor/wsc/sulu-walkeros-bundle/src/Resources/js"
   ```
   ```js
   import 'sulu-wsc-walkeros-bundle';
   ```
   Danach `npm install` und `npm run build` im Verzeichnis `assets/admin` bzw. wie im
   Projekt üblich.

   **Stolperfalle:** npm legt eine `file:`-Abhängigkeit als **Kopie** nach `node_modules`
   (kein Symlink). Ändert sich das Admin-JS des Bundles, muss die Kopie neu angelegt werden:
   `rm -rf node_modules/sulu-wsc-walkeros-bundle && npm install && npm run build`. Sonst
   zeigt der Admin die alte View. Danach im Browser hart neu laden (Strg+Shift+R).
4. Im Sulu-Admin den Tab **Webspace-Einstellungen → WalkerOS** öffnen. Fehlt er, den
   Nutzer-Rollen die Berechtigung für den Webspace geben (Sicherheit → Rollen → Webspaces).

## walkerOS-Stack lokal (Echtlauf ohne Traefik)

Für den Echtlauf mit `walker.js` und Collector läuft `Docker-Stacks/analytics-walkeros` lokal
neben dem DDEV, **ohne Änderung am Stack-Repo**. Drei Dateien außerhalb des Repos (z. B. in
`~/tmp/walkeros-lokal/`):

- `env.lokal`: `COMPOSE_PROJECT_NAME=walkeros-lokal` und `PROXY_NETWORK=walkeros-lokal`
  (keine echten Ziel-URLs oder Secrets, `MATOMO_URL` bleibt leer).
- `nginx.conf`: Kopie von `web/nginx.conf`, in der `sub_filter` die Adresse
  `http://localhost:18080/collect` einsetzt statt `https://$host/collect`.
- `override.yml`: Ports `127.0.0.1:18080:8080` (Dienst `walkeros`) und `127.0.0.1:18081:8080`
  (Dienst `walker`), dazu die `nginx.conf` als Volume nach `/etc/nginx/conf.d/default.conf`.

```bash
docker network create walkeros-lokal
cd ~/Entwicklungsumgebung/Forgejo/Docker-Stacks/analytics-walkeros
docker compose --env-file .env --env-file ~/tmp/walkeros-lokal/env.lokal \
  -f docker-compose.yml -f ~/tmp/walkeros-lokal/override.yml up -d --build
docker logs -f walkeros-lokal-walkerOS        # Events des Demo-Loggers
```

Im Admin-Tab „WalkerOS“ als Adresse `http://localhost:18081/walker.js` eintragen. Chrome lässt
`http://localhost` auf einer `https`-Seite zu (gilt als sichere Quelle). Ohne Traefik fehlen die
Origin-Prüfung und das Rate-Limit, das ist nur lokal so. Der Demo-Logger zeigt nur Name, Titel
und Zeitstempel eines Events, `globals` und `consent` sind im Log nicht zu sehen. Aufräumen:
`docker compose … down` mit denselben Optionen, danach `docker network rm walkeros-lokal`.

## Prüfungen wie in der CI

```bash
cd ~/Entwicklungsumgebung/ddev/sulu-bundles
BUNDLE=/var/www/html/packages/wsc_sulubundle_walkeros

ddev exec sh -c "cd $BUNDLE && composer update --no-interaction --prefer-dist"
ddev exec sh -c "cd $BUNDLE && composer cs-check"   # bzw. cs-fix
ddev exec sh -c "cd $BUNDLE && composer phpstan"
ddev exec sh -c "cd $BUNDLE && composer test"
ddev exec sh -c "cd $BUNDLE && composer audit"
```

Das `vendor/`-Verzeichnis des Bundles liegt nur im DDEV-Paket und wird beim `rsync` nicht
überschrieben (`--exclude=vendor`). Stolperfallen: siehe `CICD-Actions.md`.

## Sulu FormBundle im Testprojekt (#5)

Für die Testmatrix-Zeile `form_submit` mit einem echten Formular ist `sulu/form-bundle` im DDEV
installiert (nur Testprojekt, nicht Abhängigkeit des Bundles):

1. `ddev composer require sulu/form-bundle --no-plugins --no-scripts`
2. `config/bundles.php`: `Sulu\Bundle\FormBundle\SuluFormBundle::class => ['all' => true]`
3. `config/routes/sulu_form_admin.yaml` (`@SuluFormBundle/Resources/config/routing_api.yaml`, Präfix `/admin/api`)
   und `config/packages/sulu_form.yaml` mit `mail.from/to/sender` (Platzhalter-Adresse)
4. Tabellen `fo_*`: `ddev exec bin/adminconsole doctrine:schema:update --dump-sql` prüfen, dann `--force`
   (nur neue Tabellen). Die Bundle-Migrationen sind reine Datenmigrationen.
5. `ddev exec bin/adminconsole sulu:form:generate-form` legt „Test Form“ an (Pflicht: Vorname, Nachname, E-Mail).
6. Testseite ohne Admin-Anmeldung: Route `/walkeros-formular` mit `templates/walkeros-test/formular.html.twig`,
   die `@ItechWorldSuluTailwindTheme/forms/_sulu_form.html.twig` mit
   `sulu_form_get_by_id(1, 'pages', '<uuid einer Seite>')` einbindet. Der Typ heißt `pages` (Plural).
