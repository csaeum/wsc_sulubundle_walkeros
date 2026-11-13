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

namespace WSC\SuluWalkerOSBundle\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\Config\Definition\Processor;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Service\TaggingSettings;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;
use WSC\SuluWalkerOSBundle\Twig\WalkerOSExtension;

/**
 * @phpstan-import-type Config from TaggingSettings
 */
final class WalkerOSExtensionTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     * @param array<string, string> $assetVersions
     */
    private function twig(array $config, bool $debug = false, ?LoggerInterface $logger = null, bool $withWebspace = true, array $assetVersions = []): Environment
    {
        /** @var Config $processed */
        $processed = (new Processor())->processConfiguration(new Configuration(), [$config]);

        $webspace = null;
        if ($withWebspace) {
            $webspace = new Webspace();
            $webspace->setKey('example');
        }
        $localization = new Localization('de');

        $analyzer = $this->createStub(RequestAnalyzerInterface::class);
        $analyzer->method('getWebspace')->willReturn($webspace);
        $analyzer->method('getCurrentLocalization')->willReturn($localization);

        $extension = new WalkerOSExtension(
            new WebspaceTagging(new TaggingSettings($processed), $analyzer),
            new AttributeBuilder(),
            $logger ?? $this->createStub(LoggerInterface::class),
            $debug,
            $assetVersions,
        );

        $twig = new Environment(new ArrayLoader([
            'body' => '<body {{ wsc_elb_globals({template: "default", breadcrumb: ["Start", "Käse"]}) }}>',
            'teaser' => '<div {{ wsc_elb_entity("teaser", {title: title}, "teaser_click") }} {{ wsc_elb_action("click", "teaser_click") }}>',
            'bad' => '<div {{ wsc_elb_entity("shopping cart") }}>',
            'unknown' => '<div {{ wsc_elb_action("click", "no_such_event") }}>',
            'loader' => '{{ wsc_elb_loader() }}',
        ]), ['autoescape' => 'html']);
        $twig->addExtension($extension);

        return $twig;
    }

    public function testTaggingOffRendersNothing(): void
    {
        $twig = $this->twig([]);

        self::assertSame('<body >', $twig->render('body'));
        self::assertSame('<div  >', $twig->render('teaser', ['title' => 'x']));
    }

    public function testGlobalsContainWebspaceLanguageAndGivenValues(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]]);

        self::assertSame(
            '<body data-elbglobals="webspace:example;language:de;template:default;breadcrumb:Start/Käse">',
            $twig->render('body'),
        );
    }

    public function testSpecialCharactersDoNotBreakTheHtml(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]]);

        $html = $twig->render('teaser', ['title' => 'Käse "Bergblick"; it\'s']);

        self::assertSame(
            '<div data-elb="teaser" data-elb-teaser="title:Käse &quot;Bergblick&quot;\; it\&apos;s" data-elbaction="click">',
            $html,
        );
    }

    public function testSingleEventCanBeSwitchedOff(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true], 'webspaces' => ['example' => ['events' => ['teaser_click' => false]]]]);

        self::assertSame('<div  >', $twig->render('teaser', ['title' => 'x']));
        self::assertStringContainsString('data-elbglobals', $twig->render('body'));
    }

    public function testWithoutWebspaceNothingIsRendered(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]], false, null, false);

        self::assertSame('<body >', $twig->render('body'));
    }

    public function testInvalidCallIsSkippedAndLoggedOnLiveSites(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(2))->method('warning');
        $twig = $this->twig(['defaults' => ['enabled' => true]], false, $logger);

        self::assertSame('<div >', $twig->render('bad'));
        self::assertSame('<div >', $twig->render('unknown'));
    }

    public function testInvalidCallFailsLoudlyInDebugMode(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]], true);

        try {
            $twig->render('bad');
            self::fail('Expected the invalid call to fail in debug mode.');
        } catch (RuntimeError $error) {
            // Twig wraps the exception thrown inside a function
            self::assertInstanceOf(\InvalidArgumentException::class, $error->getPrevious());
        }
    }

    public function testLoaderIsEmptyWithoutTaggingOrUrl(): void
    {
        self::assertSame('', $this->twig(['defaults' => ['walker_url' => 'https://collect.example.com/walker.js']])->render('loader'));
        self::assertSame('', $this->twig(['defaults' => ['enabled' => true]])->render('loader'));
        self::assertSame('', $this->twig(['defaults' => ['enabled' => true, 'walker_url' => 'https://collect.example.com/walker.js']], withWebspace: false)->render('loader'));
    }

    public function testLoaderRendersDeferredScriptWithEscapedAddresses(): void
    {
        $html = $this->twig(['defaults' => ['enabled' => true, 'walker_url' => 'https://collect.example.com/walker.js?a=1&b=2']])->render('loader');

        self::assertSame(
            '<script defer src="/bundles/wscsuluwalkeros/walkeros-consent.js" data-walker="https://collect.example.com/walker.js?a=1&amp;b=2" data-video="/bundles/wscsuluwalkeros/walkeros-video.js"></script>',
            $html,
        );
    }

    public function testLoaderCarriesTheServerSwitches(): void
    {
        $html = $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js', 'meta_server' => true, 'pinterest_server' => true]])->render('loader');

        self::assertStringContainsString('data-meta-server="1"', $html);
        self::assertStringContainsString('data-pinterest-server="1"', $html);
        self::assertStringNotContainsString('-server', $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js']])->render('loader'));
    }

    public function testLoaderCarriesTheMetaAndPinterestIds(): void
    {
        $html = $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js', 'meta_pixel_id' => '1349349437215794', 'pinterest_tag_id' => '2613987920559']])->render('loader');

        self::assertStringContainsString('data-meta="1349349437215794"', $html);
        self::assertStringContainsString('data-pinterest="2613987920559"', $html);
        self::assertStringNotContainsString('data-meta', $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js']])->render('loader'));
    }

    public function testLoaderCarriesTheGa4MeasurementId(): void
    {
        $html = $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js', 'ga4_measurement_id' => 'G-ABCD1234']])->render('loader');

        self::assertStringContainsString('data-ga4="G-ABCD1234"', $html);
        self::assertStringNotContainsString('data-ga4', $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js']])->render('loader'));
    }

    public function testLoaderPassesTheUserDataScriptOnlyWhenOptedIn(): void
    {
        $html = $this->twig(['defaults' => ['enabled' => true, 'walker_url' => '/walker.js', 'events' => ['video' => false, 'user_data' => true]]])->render('loader');

        self::assertStringContainsString('data-userdata="/bundles/wscsuluwalkeros/walkeros-userdata.js"', $html);
        self::assertStringNotContainsString('data-video', $html);
    }

    public function testLoaderAddressesCarryTheContentHash(): void
    {
        $versions = ['walkeros-consent.js' => 'aaaaaaaaaa', 'walkeros-video.js' => 'bbbbbbbbbb', 'walkeros-userdata.js' => 'cccccccccc'];
        $config = ['defaults' => ['enabled' => true, 'walker_url' => '/walker.js', 'events' => ['user_data' => true]]];

        $html = $this->twig($config, assetVersions: $versions)->render('loader');

        self::assertStringContainsString('src="/bundles/wscsuluwalkeros/walkeros-consent.js?v=aaaaaaaaaa"', $html);
        self::assertStringContainsString('data-video="/bundles/wscsuluwalkeros/walkeros-video.js?v=bbbbbbbbbb"', $html);
        self::assertStringContainsString('data-userdata="/bundles/wscsuluwalkeros/walkeros-userdata.js?v=cccccccccc"', $html);
        // The address of walker.js itself belongs to the project and stays as configured
        self::assertStringContainsString('data-walker="/walker.js"', $html);
    }
}
