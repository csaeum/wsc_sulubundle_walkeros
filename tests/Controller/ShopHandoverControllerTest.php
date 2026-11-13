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

namespace WSC\SuluWalkerOSBundle\Tests\Controller;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WSC\SuluWalkerOSBundle\Controller\ShopHandoverController;
use WSC\SuluWalkerOSBundle\Service\ShopHandover;

final class ShopHandoverControllerTest extends TestCase
{
    private function controller(bool $enabled = true): ShopHandoverController
    {
        return new ShopHandoverController(new ShopHandover($enabled, '/shop-uebergang', ['shop.example.eu'], 'test-secret-not-real', 120, 'cc_cookie', 'wsc_t'));
    }

    private function request(?string $target, string $device = 'abcdefgh12345678'): Request
    {
        return Request::create('/shop-uebergang', 'GET', null === $target ? [] : ['ziel' => $target], [
            'cc_cookie' => \rawurlencode((string) \json_encode(['categories' => ['analytics']])),
            'elbDeviceId' => $device,
        ]);
    }

    public function testRedirectsWithTokenAndNeverCaches(): void
    {
        $response = ($this->controller())($this->request('https://shop.example.eu/produkt/123'));

        self::assertSame(302, $response->getStatusCode());
        self::assertStringStartsWith('https://shop.example.eu/produkt/123?wsc_t=', (string) $response->headers->get('Location'));
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        self::assertNull($response->headers->get('Set-Cookie'));
        self::assertSame([], $response->headers->getCookies());
    }

    public function testForeignHostGets400WithoutLocation(): void
    {
        $response = ($this->controller())($this->request('https://evil.example.com/'));

        self::assertSame(400, $response->getStatusCode());
        self::assertFalse($response->headers->has('Location'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function testMissingTargetGets400(): void
    {
        self::assertSame(400, ($this->controller())($this->request(null))->getStatusCode());
    }

    public function testDisabledGets404(): void
    {
        self::assertSame(404, ($this->controller(false))($this->request('https://shop.example.eu/'))->getStatusCode());
    }

    public function testTwoVisitorsGetTheirOwnToken(): void
    {
        $a = ($this->controller())($this->request('https://shop.example.eu/', 'aaaaaaaa11111111'))->headers->get('Location');
        $b = ($this->controller())($this->request('https://shop.example.eu/', 'bbbbbbbb22222222'))->headers->get('Location');

        self::assertNotSame($a, $b);
    }
}
