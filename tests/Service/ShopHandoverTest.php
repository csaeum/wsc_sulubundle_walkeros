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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WSC\SuluWalkerOSBundle\Service\ShopHandover;

final class ShopHandoverTest extends TestCase
{
    private const SECRET = 'test-secret-not-real';
    private const NOW = 1_800_000_000;

    /**
     * @param list<string> $hosts
     */
    private function handover(bool $enabled = true, string $secret = self::SECRET, array $hosts = ['shop.example.eu']): ShopHandover
    {
        return new ShopHandover($enabled, '/shop-uebergang', $hosts, $secret, 120, 'cc_cookie', 'wsc_t');
    }

    /**
     * @param list<string> $categories
     * @param array<string, list<string>> $services
     */
    private function consentCookie(array $categories, array $services = []): string
    {
        return \rawurlencode((string) \json_encode(['categories' => $categories, 'services' => $services]));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $token): array
    {
        [$body, $signature] = \explode('.', $token);
        $expected = \rtrim(\strtr(\base64_encode(\hash_hmac('sha256', $body, self::SECRET, true)), '+/', '-_'), '=');
        self::assertSame($expected, $signature);

        /** @var array<string, mixed> $payload */
        $payload = \json_decode((string) \base64_decode(\strtr($body, '-_', '+/')), true);

        return $payload;
    }

    public function testTokenCarriesConsentDeviceAndExpiry(): void
    {
        $token = $this->handover()->token(['cc_cookie' => $this->consentCookie(['necessary', 'analytics']), 'elbDeviceId' => '0r11abcd0r11abcd'], self::NOW);

        self::assertSame(
            ['v' => 1, 'consent' => ['analytics' => true, 'marketing' => false], 'exp' => self::NOW + 120, 'ids' => ['walkeros' => '0r11abcd0r11abcd']],
            $this->decode($token),
        );
    }

    public function testMarketingAloneAlsoPassesTheDevice(): void
    {
        $token = $this->handover()->token(['cc_cookie' => $this->consentCookie(['marketing']), 'elbDeviceId' => 'abcdefgh12345678'], self::NOW);

        self::assertSame(['walkeros' => 'abcdefgh12345678'], $this->decode($token)['ids'] ?? null);
    }

    #[DataProvider('withoutConsent')]
    public function testNoIdentifierWithoutConsent(?string $cookie): void
    {
        $cookies = ['elbDeviceId' => 'abcdefgh12345678'];
        if (null !== $cookie) {
            $cookies['cc_cookie'] = $cookie;
        }

        $payload = $this->decode($this->handover()->token($cookies, self::NOW));

        self::assertArrayNotHasKey('ids', $payload);
        self::assertSame(['analytics' => false, 'marketing' => false], $payload['consent']);
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function withoutConsent(): iterable
    {
        yield 'no cookie' => [null];
        yield 'garbage' => ['%%%not-json'];
        yield 'only necessary' => [\rawurlencode((string) \json_encode(['categories' => ['necessary']]))];
        yield 'analytics but walkeros deselected' => [\rawurlencode((string) \json_encode(['categories' => ['necessary', 'analytics'], 'services' => ['analytics' => ['other']]]))];
    }

    public function testAnalyticsWithoutServiceListCounts(): void
    {
        $payload = $this->decode($this->handover()->token(['cc_cookie' => $this->consentCookie(['analytics'], ['analytics' => ['walkeros']])], self::NOW));

        self::assertSame(['analytics' => true, 'marketing' => false], $payload['consent']);
    }

    public function testMalformedDeviceIsDropped(): void
    {
        $payload = $this->decode($this->handover()->token(['cc_cookie' => $this->consentCookie(['analytics']), 'elbDeviceId' => '"><script>'], self::NOW));

        self::assertArrayNotHasKey('ids', $payload);
    }

    public function testTokenIsSignedWithTheSecret(): void
    {
        $a = $this->handover()->token([], self::NOW);
        $b = $this->handover(secret: 'another-secret')->token([], self::NOW);

        self::assertNotSame($a, $b);
    }

    #[DataProvider('targets')]
    public function testAllowedTarget(string $target, bool $allowed): void
    {
        self::assertSame($allowed, $this->handover()->isAllowedTarget($target));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function targets(): iterable
    {
        yield 'shop host' => ['https://shop.example.eu/produkt/123', true];
        yield 'upper case host' => ['https://SHOP.example.eu/', true];
        yield 'foreign host' => ['https://evil.example.com/', false];
        yield 'http' => ['http://shop.example.eu/', false];
        yield 'protocol relative' => ['//shop.example.eu/', false];
        yield 'relative' => ['/produkt', false];
        yield 'userinfo trick' => ['https://shop.example.eu@evil.example.com/', false];
        yield 'userinfo on shop' => ['https://user:pw@shop.example.eu/', false];
        yield 'subdomain of shop' => ['https://shop.example.eu.evil.example.com/', false];
        yield 'javascript' => ['javascript:alert(1)', false];
        yield 'empty' => ['', false];
    }

    public function testRedirectUrlKeepsPathQueryAndFragmentAndReplacesToken(): void
    {
        $url = $this->handover()->redirectUrl('https://shop.example.eu:8443/produkt/123?a=1&wsc_t=old#preis', [], self::NOW);

        self::assertMatchesRegularExpression('~^https://shop\.example\.eu:8443/produkt/123\?a=1&wsc_t=[A-Za-z0-9_.-]+#preis$~', $url);
        self::assertStringNotContainsString('old', $url);
    }

    public function testRedirectUrlWithoutPathUsesRoot(): void
    {
        self::assertStringStartsWith('https://shop.example.eu/?wsc_t=', $this->handover()->redirectUrl('https://shop.example.eu', [], self::NOW));
    }

    public function testEnabledNeedsSecretAndHosts(): void
    {
        self::assertTrue($this->handover()->isEnabled());
        self::assertFalse($this->handover(enabled: false)->isEnabled());
        self::assertFalse($this->handover(secret: '')->isEnabled());
        self::assertFalse($this->handover(hosts: [])->isEnabled());
    }

    public function testLinkToBuildsRouteOnlyForShopHosts(): void
    {
        $handover = $this->handover();

        self::assertSame('/shop-uebergang?ziel=https%3A%2F%2Fshop.example.eu%2Fp%3Fa%3D1', $handover->linkTo('https://shop.example.eu/p?a=1'));
        self::assertSame('https://other.example.org/', $handover->linkTo('https://other.example.org/'));
        self::assertSame('https://shop.example.eu/p', $this->handover(enabled: false)->linkTo('https://shop.example.eu/p'));
    }
}
