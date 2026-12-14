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

namespace WSC\SuluWalkerOSBundle\Tests\Tagging;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;
use WSC\SuluWalkerOSBundle\Tagging\ShopEventBuilder;

final class ShopEventBuilderTest extends TestCase
{
    private ShopEventBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new ShopEventBuilder(new AttributeBuilder());
    }

    public function testProductWithAllFieldsInFixedOrder(): void
    {
        $html = $this->builder->product(
            ['position' => 3, 'category' => 'Shirts', 'variant' => 'TSHIRT-001-M', 'price' => 19.9, 'name' => 'T-Shirt', 'id' => 'TSHIRT-001'],
            'click:click',
        );

        self::assertSame(
            'data-elb="product" data-elb-product="id:TSHIRT-001;name:T-Shirt;price:19.9;variant:TSHIRT-001-M;category:Shirts;position:3" data-elbaction="click:click"',
            $html,
        );
    }

    public function testProductWithoutActionHasNoActionAttribute(): void
    {
        self::assertSame(
            'data-elb="product" data-elb-product="id:MUG-007;quantity:1"',
            $this->builder->product(['id' => 'MUG-007', 'quantity' => 1], null),
        );
    }

    public function testNumericStringsBecomeNumbersWithDecimalPoint(): void
    {
        $html = $this->builder->product(['id' => 'A-1', 'price' => '119.90', 'quantity' => '2'], null);

        self::assertSame('data-elb="product" data-elb-product="id:A-1;price:119.9;quantity:2"', $html);
    }

    public function testSpecialCharactersAreEscapedForWalkerAndHtml(): void
    {
        $html = $this->builder->product(['id' => 'A-1', 'name' => 'T-Shirt; "Bio" it\'s'], null);

        self::assertSame(
            'data-elb="product" data-elb-product="id:A-1;name:T-Shirt\; &quot;Bio&quot; it\&apos;s"',
            $html,
        );
    }

    /**
     * @param array<string, mixed> $product
     */
    #[DataProvider('invalidProducts')]
    public function testInvalidProductIsRejected(array $product): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->builder->product($product, null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidProducts(): iterable
    {
        yield 'no id' => [['name' => 'T-Shirt']];
        yield 'empty id' => [['id' => '  ']];
        yield 'price with comma' => [['id' => 'A', 'price' => '119,90']];
        yield 'price with currency sign' => [['id' => 'A', 'price' => '119.90 €']];
        yield 'negative price' => [['id' => 'A', 'price' => -1]];
        yield 'price in thousands format' => [['id' => 'A', 'price' => '1.199,90']];
        yield 'zero quantity' => [['id' => 'A', 'quantity' => 0]];
        yield 'fractional quantity' => [['id' => 'A', 'quantity' => 1.5]];
        yield 'zero position' => [['id' => 'A', 'position' => 0]];
        yield 'name as list' => [['id' => 'A', 'name' => ['x']]];
        yield 'personal data field' => [['id' => 'A', 'email' => 'max@domain.xx']];
        yield 'customer name field' => [['id' => 'A', 'customer' => 'Max']];
    }

    public function testListNeedsAName(): void
    {
        self::assertSame(
            'data-elb="list" data-elb-list="name:Shirts" data-elbaction="load:view"',
            $this->builder->list('Shirts', 'load:view'),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->builder->list(' ', 'load:view');
    }

    public function testCartWithValueAndCurrency(): void
    {
        self::assertSame(
            'data-elb="cart" data-elb-cart="value:49.8;currency:EUR" data-elbaction="click:checkout"',
            $this->builder->cart(['value' => 49.8, 'currency' => 'EUR'], 'click:checkout'),
        );
    }

    public function testCartValueIsNotMixedUpWithCents(): void
    {
        // A value in cents is a valid number and cannot be detected; the doc tells the caller to convert.
        // What must hold: a string like "11990" stays 11990 and is not silently divided.
        self::assertSame(
            'data-elb="cart" data-elb-cart="value:11990;currency:EUR"',
            $this->builder->cart(['value' => '11990', 'currency' => 'EUR'], null),
        );
    }

    /**
     * @param array<string, mixed> $cart
     */
    #[DataProvider('invalidCarts')]
    public function testInvalidCartIsRejected(array $cart): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->builder->cart($cart, null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidCarts(): iterable
    {
        yield 'no value' => [['currency' => 'EUR']];
        yield 'no currency' => [['value' => 10]];
        yield 'lowercase currency' => [['value' => 10, 'currency' => 'eur']];
        yield 'currency sign' => [['value' => 10, 'currency' => '€']];
        yield 'value with comma' => [['value' => '10,50', 'currency' => 'EUR']];
        yield 'unknown field' => [['value' => 10, 'currency' => 'EUR', 'coupon' => 'SOMMER10 frei']];
    }
}
