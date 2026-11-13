<?php

declare(strict_types=1);

/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\SuluWalkerOSBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Lädt die Bundle-Konfiguration und die Service-Definitionen und meldet die
 * Bundle-Migrationen bei Doctrine an.
 */
final class WSCSuluWalkerOSExtension extends Extension implements PrependExtensionInterface
{
    public const ALIAS = 'wsc_sulu_walkeros';

    public const MIGRATIONS_NAMESPACE = 'WSC\\SuluWalkerOSBundle\\Migrations';

    public function prepend(ContainerBuilder $container): void
    {
        // Same pattern as the Sulu core bundles: bundle migrations run with doctrine:migrations:migrate
        if ($container->hasExtension('doctrine_migrations')) {
            $container->prependExtensionConfig('doctrine_migrations', [
                'migrations_paths' => [
                    self::MIGRATIONS_NAMESPACE => \dirname(__DIR__) . '/Migrations',
                ],
            ]);
        }
    }

    /**
     * @param array<array<mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter(self::ALIAS . '.config', $config);
        $container->setParameter(self::ALIAS . '.internal_hosts', $config['internal_hosts']);
        foreach ($config['shop_handover'] as $key => $value) {
            $container->setParameter(self::ALIAS . '.shop_handover.' . $key, $value);
        }
        $container->setParameter(self::ALIAS . '.asset_versions', $this->calculateAssetVersions($container));

        $container->setParameter(self::ALIAS . '.rules', [
            ...($config['default_rules'] ? DefaultRules::TAILWIND_THEME : []),
            ...$config['rules'],
        ]);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    /**
     * Kurzer Inhalts-Hash je Skript des Bundles für das Cache-Busting ('?v=…' an den Adressen
     * von walkeros-consent.js, walkeros-video.js und walkeros-userdata.js). Wird einmal beim
     * Container-Build berechnet; die Dateien sind Container-Ressourcen, im Debug-Modus erneuert eine
     * Änderung den Cache. Ohne Hash (Verzeichnis fehlt) bleibt die Adresse ohne Parameter.
     *
     * @return array<string, string> Dateiname => Hash
     */
    private function calculateAssetVersions(ContainerBuilder $container): array
    {
        $directory = \dirname(__DIR__) . '/Resources/public';
        if (!\is_dir($directory)) {
            return [];
        }

        $container->addResource(new DirectoryResource($directory, '/\.js$/'));

        $versions = [];
        $files = \glob($directory . '/*.js') ?: [];
        \sort($files);
        foreach ($files as $file) {
            $hash = \hash_file('sha256', $file);
            if (false === $hash) {
                continue;
            }
            $container->addResource(new FileResource($file));
            $versions[\basename($file)] = \substr($hash, 0, 10);
        }

        return $versions;
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }
}
