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
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Service\TaggingSettings;

/**
 * @phpstan-import-type Config from TaggingSettings
 */
final class TaggingSettingsTest extends TestCase
{
    /**
     * @param array<string, mixed> $input
     */
    private function settings(array $input): TaggingSettings
    {
        /** @var Config $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$input]);

        return new TaggingSettings($config);
    }

    public function testTaggingIsOffByDefault(): void
    {
        $settings = $this->settings([]);

        self::assertFalse($settings->isEnabled('example'));
        self::assertFalse($settings->isEventEnabled('example', 'search'));
    }

    public function testDefaultEnablesAllEventsOfAllWebspaces(): void
    {
        $settings = $this->settings(['defaults' => ['enabled' => true]]);

        foreach (Configuration::EVENTS as $event) {
            self::assertSame(
                !\in_array($event, Configuration::OPT_IN_EVENTS, true),
                $settings->isEventEnabled('example', $event),
                $event,
            );
        }
    }

    public function testOptInEventStaysOffUntilSwitchedOnForTheWebspace(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true],
            'webspaces' => ['shop' => ['events' => ['user_data' => true]]],
        ]);

        self::assertFalse($settings->isEventEnabled('example', 'user_data'));
        self::assertTrue($settings->isEventEnabled('shop', 'user_data'));
    }

    public function testOptInEventNeedsTaggingToBeOn(): void
    {
        $settings = $this->settings(['webspaces' => ['shop' => ['events' => ['user_data' => true]]]]);

        self::assertFalse($settings->isEventEnabled('shop', 'user_data'));
    }

    public function testWebspaceOverridesDefault(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true],
            'webspaces' => ['other' => ['enabled' => false]],
        ]);

        self::assertTrue($settings->isEnabled('example'));
        self::assertFalse($settings->isEnabled('other'));
        self::assertFalse($settings->isEventEnabled('other', 'search'));
    }

    public function testWebspaceCanSwitchOnWhileDefaultIsOff(): void
    {
        $settings = $this->settings(['webspaces' => ['example' => ['enabled' => true]]]);

        self::assertTrue($settings->isEnabled('example'));
        self::assertFalse($settings->isEnabled('other'));
    }

    public function testSingleEventCanBeSwitchedOff(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true],
            'webspaces' => ['example' => ['events' => ['page_scroll' => false]]],
        ]);

        self::assertFalse($settings->isEventEnabled('example', 'page_scroll'));
        self::assertTrue($settings->isEventEnabled('example', 'search'));
        self::assertTrue($settings->isEventEnabled('other', 'page_scroll'));
    }

    public function testUnknownEventIsOff(): void
    {
        $settings = $this->settings(['defaults' => ['enabled' => true]]);

        self::assertFalse($settings->isEventEnabled('example', 'unknown_event'));
    }

    public function testWalkerUrlInheritsFromDefaultsAndNeedsTagging(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true, 'walker_url' => ' https://collect.example.com/walker.js '],
            'webspaces' => [
                'shop' => ['walker_url' => 'https://collect.example.org/walker.js'],
                'off' => ['enabled' => false],
            ],
        ]);

        self::assertSame('https://collect.example.com/walker.js', $settings->walkerUrl('example'));
        self::assertSame('https://collect.example.org/walker.js', $settings->walkerUrl('shop'));
        self::assertNull($settings->walkerUrl('off'));
    }

    public function testWithoutWalkerUrlNothingIsLoaded(): void
    {
        $settings = $this->settings(['defaults' => ['enabled' => true, 'walker_url' => '']]);

        self::assertNull($settings->walkerUrl('example'));
    }

    public function testUnsafeWalkerUrlIsRejectedInTheConfiguration(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->settings(['webspaces' => ['example' => ['walker_url' => 'javascript:alert(1)']]]);
    }

    public function testGa4MeasurementIdInheritsAndNeedsTagging(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true, 'ga4_measurement_id' => ' g-abcd1234 '],
            'webspaces' => [
                'shop' => ['ga4_measurement_id' => 'G-SHOP9999'],
                'off' => ['enabled' => false],
            ],
        ]);

        self::assertSame('G-ABCD1234', $settings->ga4MeasurementId('example'));
        self::assertSame('G-SHOP9999', $settings->ga4MeasurementId('shop'));
        self::assertNull($settings->ga4MeasurementId('off'));
    }

    public function testMetaAndPinterestIdsInheritAndNeedTagging(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true, 'meta_pixel_id' => ' 1349349437215794 ', 'pinterest_tag_id' => '2613987920559'],
            'webspaces' => [
                'shop' => ['meta_pixel_id' => '99999999'],
                'off' => ['enabled' => false],
            ],
        ]);

        self::assertSame('1349349437215794', $settings->metaPixelId('example'));
        self::assertSame('99999999', $settings->metaPixelId('shop'));
        self::assertSame('2613987920559', $settings->pinterestTagId('shop'));
        self::assertNull($settings->metaPixelId('off'));
        self::assertNull($settings->pinterestTagId('off'));
    }

    public function testInvalidMetaPixelIdIsRejectedInTheConfiguration(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->settings(['webspaces' => ['example' => ['meta_pixel_id' => '1"><script>']]]);
    }

    public function testServerSwitchesInheritAndNeedTagging(): void
    {
        $settings = $this->settings([
            'defaults' => ['enabled' => true, 'meta_server' => false, 'pinterest_server' => true],
            'webspaces' => [
                'shop' => ['meta_server' => true],
                'off' => ['enabled' => false, 'meta_server' => true],
            ],
        ]);

        self::assertFalse($settings->metaServer('example'));
        self::assertTrue($settings->pinterestServer('example'));
        self::assertTrue($settings->metaServer('shop'));
        self::assertFalse($settings->metaServer('off'));
        self::assertFalse($settings->pinterestServer('off'));
    }

    public function testServerSwitchesAreOffByDefault(): void
    {
        $settings = $this->settings(['defaults' => ['enabled' => true]]);

        self::assertFalse($settings->metaServer('example'));
        self::assertFalse($settings->pinterestServer('example'));
    }

    public function testWithoutGa4MeasurementIdNothingIsServed(): void
    {
        self::assertNull($this->settings(['defaults' => ['enabled' => true]])->ga4MeasurementId('example'));
    }

    public function testInvalidGa4MeasurementIdIsRejectedInTheConfiguration(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->settings(['webspaces' => ['example' => ['ga4_measurement_id' => 'G-1"><script>']]]);
    }

    public function testEventsAreTheUniqueUnionOfAllGroups(): void
    {
        // Read via reflection so that the check is not decided at analysis time
        $class = new \ReflectionClass(Configuration::class);
        $groups = $class->getConstant('EVENT_GROUPS');
        $events = $class->getConstant('EVENTS');

        self::assertIsArray($groups);
        self::assertIsArray($events);
        self::assertSame(\array_merge(...\array_values($groups)), $events);
        self::assertSame($events, \array_values(\array_unique($events)));
        self::assertArrayHasKey('shop', $groups);
        self::assertContains('product_view', $groups['shop']);
    }
}
