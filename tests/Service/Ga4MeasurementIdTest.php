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
use WSC\SuluWalkerOSBundle\Service\Ga4MeasurementId;

final class Ga4MeasurementIdTest extends TestCase
{
    public function testNormalizeTrimsAndUppercases(): void
    {
        self::assertSame('G-ABCD1234', Ga4MeasurementId::normalize('  g-abcd1234 '));
    }

    public function testEmptyMeansNotSet(): void
    {
        self::assertNull(Ga4MeasurementId::normalize(null));
        self::assertNull(Ga4MeasurementId::normalize('   '));
    }

    #[DataProvider('invalidIds')]
    public function testInvalidIdsAreRejected(string $id): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Ga4MeasurementId::normalize($id);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'universal analytics' => ['UA-12345-1'];
        yield 'too short' => ['G-AB'];
        yield 'too long' => ['G-' . \str_repeat('A', 21)];
        yield 'quote' => ['G-ABCD"1234'];
        yield 'script' => ['G-1"><script>'];
        yield 'newline' => ["G-ABCD1234\nG-X"];
    }
}
