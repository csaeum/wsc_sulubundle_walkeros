# Setup: DDEV-Testprojekt

Getestet wird in einem aktuellen Sulu im DDEV-Projekt `~/Entwicklungsumgebung/ddev/sulu-bundles/`
(PHP 8.4, MariaDB 11.8, `sulu/sulu ~3.0.6`). Dort sind eingebunden:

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
Konfiguration `config/packages/wsc_sulu_walkeros.yaml` anlegen (siehe README).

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
