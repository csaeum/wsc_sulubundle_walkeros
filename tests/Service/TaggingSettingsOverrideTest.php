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
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Service\TaggingOverrideProviderInterface;
use WSC\SuluWalkerOSBundle\Service\TaggingSettings;

/**
 * @phpstan-import-type Config from TaggingSettings
 */
final class TaggingSettingsOverrideTest extends TestCase
{
    /**
     * @param array<string, mixed>     $input
     * @param array<string, array{enabled: bool|null, events: array<string, bool>, walker_url?: string|null}> $overrides
     */
    private function settings(array $input, array $overrides): TaggingSettings
    {
        /** @var Config $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$input]);

        $provider = new class ($overrides) implements TaggingOverrideProviderInterface {
            /**
             * @param array<string, array{enabled: bool|null, events: array<string, bool>, walker_url?: string|null}> $overrides
             */
            public function __construct(private readonly array $overrides)
            {
            }

            public function find(string $webspaceKey): ?array
            {
                return $this->overrides[$webspaceKey] ?? null;
            }
        };

        return new TaggingSettings($config, $provider);
    }

    public function testAdminSwitchesOnWhileConfigurationIsOff(): void
    {
        $settings = $this->settings([], ['example' => ['enabled' => true, 'events' => []]]);

        self::assertTrue($settings->isEnabled('example'));
        self::assertTrue($settings->isEventEnabled('example', 'search'));
        self::assertFalse($settings->isEnabled('other'));
    }

    public function testAdminSwitchesOffWhileConfigurationIsOn(): void
    {
        $settings = $this->settings(
            ['defaults' => ['enabled' => true]],
            ['example' => ['enabled' => false, 'events' => []]],
        );

        self::assertFalse($settings->isEnabled('example'));
        self::assertFalse($settings->isEventEnabled('example', 'search'));
        self::assertTrue($settings->isEnabled('other'));
    }

    public function testAdminInheritFallsBackToConfiguration(): void
    {
        $settings = $this->settings(
            ['webspaces' => ['example' => ['enabled' => true]]],
            ['example' => ['enabled' => null, 'events' => []]],
        );

        self::assertTrue($settings->isEnabled('example'));
    }

    public function testAdminEventOverridesConfiguration(): void
    {
        $settings = $this->settings(
            ['defaults' => ['enabled' => true], 'webspaces' => ['example' => ['events' => ['video' => false]]]],
            ['example' => ['enabled' => null, 'events' => ['video' => true, 'search' => false]]],
        );

        self::assertTrue($settings->isEventEnabled('example', 'video'));
        self::assertFalse($settings->isEventEnabled('example', 'search'));
        self::assertTrue($settings->isEventEnabled('example', 'page_scroll'));
    }

    public function testAdminWalkerUrlOverridesConfigurationAndEmptyInherits(): void
    {
        $settings = $this->settings(
            ['defaults' => ['enabled' => true, 'walker_url' => 'https://collect.example.com/walker.js']],
            [
                'example' => ['enabled' => null, 'events' => [], 'walker_url' => 'https://collect.example.org/walker.js'],
                'other' => ['enabled' => null, 'events' => [], 'walker_url' => null],
            ],
        );

        self::assertSame('https://collect.example.org/walker.js', $settings->walkerUrl('example'));
        self::assertSame('https://collect.example.com/walker.js', $settings->walkerUrl('other'));
    }
}
