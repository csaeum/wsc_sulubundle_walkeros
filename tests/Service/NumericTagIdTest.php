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
use WSC\SuluWalkerOSBundle\Service\NumericTagId;

final class NumericTagIdTest extends TestCase
{
    public function testNormalizeTrims(): void
    {
        self::assertSame('1349349437215794', NumericTagId::normalize(' 1349349437215794 ', 'Meta pixel ID'));
    }

    public function testEmptyMeansNotSet(): void
    {
        self::assertNull(NumericTagId::normalize(null, 'Meta pixel ID'));
        self::assertNull(NumericTagId::normalize('   ', 'Meta pixel ID'));
    }

    #[DataProvider('invalidIds')]
    public function testInvalidIdsAreRejected(string $id): void
    {
        $this->expectException(\InvalidArgumentException::class);

        NumericTagId::normalize($id, 'Meta pixel ID');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'letters' => ['12345abc'];
        yield 'too short' => ['1234'];
        yield 'too long' => [\str_repeat('1', 21)];
        yield 'quote' => ['12345"67'];
        yield 'script' => ['1"><script>'];
        yield 'newline' => ["12345\n67890"];
    }
}
