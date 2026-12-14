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

namespace WSC\SuluWalkerOSBundle\Tests\Service;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Service\TaggingSettings;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;

final class WebspaceTaggingTest extends TestCase
{
    /**
     * @param array<string, mixed> $input
     */
    private function tagging(array $input, ?string $webspaceKey): WebspaceTagging
    {
        /** @var array{defaults: array{enabled: bool, events: array<string, bool|null>}, webspaces: array<string, array{enabled: bool|null, events: array<string, bool|null>}>} $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$input]);

        $webspace = null;
        if (null !== $webspaceKey) {
            $webspace = new Webspace();
            $webspace->setKey($webspaceKey);
        }

        $analyzer = $this->createStub(RequestAnalyzerInterface::class);
        $analyzer->method('getWebspace')->willReturn($webspace);

        return new WebspaceTagging(new TaggingSettings($config), $analyzer);
    }

    public function testWithoutWebspaceTaggingIsAlwaysOff(): void
    {
        $tagging = $this->tagging(['defaults' => ['enabled' => true]], null);

        self::assertFalse($tagging->isEnabled());
        self::assertFalse($tagging->isEnabled('search'));
    }

    public function testUsesTheKeyOfTheCurrentWebspace(): void
    {
        $input = ['webspaces' => ['example' => ['enabled' => true, 'events' => ['search' => false]]]];

        self::assertTrue($this->tagging($input, 'example')->isEnabled());
        self::assertFalse($this->tagging($input, 'example')->isEnabled('search'));
        self::assertTrue($this->tagging($input, 'example')->isEnabled('form_submit'));
        self::assertFalse($this->tagging($input, 'other')->isEnabled());
    }
}
