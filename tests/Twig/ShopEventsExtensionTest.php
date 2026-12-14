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
use WSC\SuluWalkerOSBundle\Tagging\ShopEventBuilder;
use WSC\SuluWalkerOSBundle\Twig\ShopEventsExtension;

/**
 * @phpstan-import-type Config from TaggingSettings
 */
final class ShopEventsExtensionTest extends TestCase
{
    private const TEMPLATES = [
        'product_view' => '<main {{ wsc_elb_product_view(product) }}>',
        'list_view' => '<ul {{ wsc_elb_list_view("Shirts") }}>',
        'product_click' => '<a {{ wsc_elb_product_click(product, 3) }}>',
        'product_add' => '<button {{ wsc_elb_product_add(product, 2) }}>',
        'product_remove' => '<button {{ wsc_elb_product_remove(product) }}>',
        'cart' => '<div {{ wsc_elb_cart_view(cart) }}><i {{ wsc_elb_cart_item(product) }}></i><b {{ wsc_elb_cart_checkout(cart) }}></b></div>',
        'bad' => '<button {{ wsc_elb_product_add({id: "A", price: "119,90"}) }}>',
    ];

    private const PRODUCT = ['id' => 'TSHIRT-001', 'name' => 'T-Shirt', 'price' => 19.9, 'variant' => 'TSHIRT-001-M'];

    /**
     * @param array<string, mixed> $config
     */
    private function twig(array $config, bool $debug = false, ?LoggerInterface $logger = null): Environment
    {
        /** @var Config $processed */
        $processed = (new Processor())->processConfiguration(new Configuration(), [$config]);

        $webspace = new Webspace();
        $webspace->setKey('example');

        $analyzer = $this->createStub(RequestAnalyzerInterface::class);
        $analyzer->method('getWebspace')->willReturn($webspace);
        $analyzer->method('getCurrentLocalization')->willReturn(new Localization('de'));

        $twig = new Environment(new ArrayLoader(self::TEMPLATES), ['autoescape' => 'html']);
        $twig->addExtension(new ShopEventsExtension(
            new WebspaceTagging(new TaggingSettings($processed), $analyzer),
            new ShopEventBuilder(new AttributeBuilder()),
            $logger ?? $this->createStub(LoggerInterface::class),
            $debug,
        ));

        return $twig;
    }

    /**
     * @return array<string, mixed>
     */
    private function context(): array
    {
        return ['product' => self::PRODUCT, 'cart' => ['value' => 49.8, 'currency' => 'EUR']];
    }

    public function testTaggingOffRendersNothing(): void
    {
        $twig = $this->twig([]);

        foreach (['product_view', 'list_view', 'product_click', 'product_add', 'product_remove'] as $name) {
            self::assertMatchesRegularExpression('/^<[a-z]+ >$/', $twig->render($name, $this->context()), $name);
        }
        self::assertSame('<div ><i ></i><b ></b></div>', $twig->render('cart', $this->context()));
    }

    public function testAllEventsRenderTheirAttributes(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]]);
        $context = $this->context();

        self::assertSame(
            '<main data-elb="product" data-elb-product="id:TSHIRT-001;name:T-Shirt;price:19.9;variant:TSHIRT-001-M" data-elbaction="load:view">',
            $twig->render('product_view', $context),
        );
        self::assertSame('<ul data-elb="list" data-elb-list="name:Shirts" data-elbaction="load:view">', $twig->render('list_view', $context));
        self::assertStringContainsString(';position:3" data-elbaction="click:click"', $twig->render('product_click', $context));
        self::assertStringContainsString(';quantity:2" data-elbaction="click:add"', $twig->render('product_add', $context));
        self::assertStringContainsString('data-elbaction="click:remove"', $twig->render('product_remove', $context));
        self::assertSame(
            '<div data-elb="cart" data-elb-cart="value:49.8;currency:EUR" data-elbaction="load:view">'
            . '<i data-elb="product" data-elb-product="id:TSHIRT-001;name:T-Shirt;price:19.9;variant:TSHIRT-001-M"></i>'
            . '<b data-elb="cart" data-elb-cart="value:49.8;currency:EUR" data-elbaction="click:checkout"></b></div>',
            $twig->render('cart', $context),
        );
    }

    public function testSingleEventCanBeSwitchedOff(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true], 'webspaces' => ['example' => ['events' => ['cart_add' => false]]]]);

        self::assertSame('<button >', $twig->render('product_add', $this->context()));
        self::assertStringContainsString('data-elb="product"', $twig->render('product_view', $this->context()));
    }

    public function testCartItemFollowsTheCartViewSwitch(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true], 'webspaces' => ['example' => ['events' => ['cart_view' => false]]]]);

        self::assertSame(
            '<div ><i ></i><b data-elb="cart" data-elb-cart="value:49.8;currency:EUR" data-elbaction="click:checkout"></b></div>',
            $twig->render('cart', $this->context()),
        );
    }

    public function testInvalidCallDoesNotBreakTheLivePage(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(self::stringContains('walkerOS attribute skipped'));

        $twig = $this->twig(['defaults' => ['enabled' => true]], false, $logger);

        self::assertSame('<button >', $twig->render('bad'));
    }

    public function testInvalidCallThrowsInDebugMode(): void
    {
        $twig = $this->twig(['defaults' => ['enabled' => true]], true);

        $this->expectException(RuntimeError::class);
        $twig->render('bad');
    }
}
