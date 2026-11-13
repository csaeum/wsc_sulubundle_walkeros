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

namespace WSC\SuluWalkerOSBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use WSC\SuluWalkerOSBundle\DependencyInjection\WSCSuluWalkerOSExtension;

final class AssetVersionsTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function versions(): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $container->setParameter('sulu_media.media_manager.media_download_path', '/media/{id}/download/{slug}');
        (new WSCSuluWalkerOSExtension())->load([[]], $container);

        /** @var array<string, string> $versions */
        $versions = $container->getParameter('wsc_sulu_walkeros.asset_versions');

        return $versions;
    }

    public function testEveryScriptOfTheBundleGetsAShortContentHash(): void
    {
        $versions = $this->versions();

        foreach (['walkeros-consent.js', 'walkeros-video.js', 'walkeros-userdata.js'] as $file) {
            self::assertArrayHasKey($file, $versions);
            self::assertMatchesRegularExpression('/^[0-9a-f]{10}$/', $versions[$file]);
        }
    }

    public function testTheHashIsTheSha256PrefixOfTheFile(): void
    {
        $file = \dirname(__DIR__, 2) . '/src/Resources/public/walkeros-consent.js';

        self::assertSame(\substr((string) \hash_file('sha256', $file), 0, 10), $this->versions()['walkeros-consent.js']);
    }
}
