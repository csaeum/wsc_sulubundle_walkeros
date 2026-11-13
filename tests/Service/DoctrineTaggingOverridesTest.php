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

use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use WSC\SuluWalkerOSBundle\Entity\WebspaceTaggingSettings;
use WSC\SuluWalkerOSBundle\Service\DoctrineTaggingOverrides;

final class DoctrineTaggingOverridesTest extends TestCase
{
    public function testReturnsStoredValuesPerWebspace(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())->method('findAll')->willReturn([
            new WebspaceTaggingSettings('example', true, ['video' => false], 'https://collect.example.com/walker.js', 'G-ABCD1234', '1349349437215794', '2613987920559', true, false),
        ]);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        $overrides = new DoctrineTaggingOverrides($entityManager);

        self::assertSame(
            ['enabled' => true, 'events' => ['video' => false], 'walker_url' => 'https://collect.example.com/walker.js', 'ga4_measurement_id' => 'G-ABCD1234', 'meta_pixel_id' => '1349349437215794', 'pinterest_tag_id' => '2613987920559', 'meta_server' => true, 'pinterest_server' => false],
            $overrides->find('example'),
        );
        // The second call and other webspaces do not query again (expects once)
        self::assertNull($overrides->find('other'));
    }

    public function testMissingTableFallsBackToConfiguration(): void
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findAll')->willThrowException($this->tableNotFound());
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        self::assertNull((new DoctrineTaggingOverrides($entityManager))->find('example'));
    }

    private function tableNotFound(): TableNotFoundException
    {
        $driverException = new class ('table missing') extends \Exception implements DriverException {
            public function getSQLState(): ?string
            {
                return null;
            }
        };

        return new TableNotFoundException($driverException, null);
    }
}
