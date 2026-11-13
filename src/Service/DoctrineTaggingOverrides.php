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

namespace WSC\SuluWalkerOSBundle\Service;

use Doctrine\DBAL\Exception as DbalException;
use Doctrine\ORM\EntityManagerInterface;
use WSC\SuluWalkerOSBundle\Entity\WebspaceTaggingSettings;

/**
 * Liest die Admin-Werte aus der Datenbank, einmal pro Anfrage für alle Webspaces.
 *
 * Fehlt die Tabelle (Migration noch nicht ausgeführt) oder ist die Datenbank nicht
 * erreichbar, gilt die Bundle-Konfiguration. Die Website bricht dadurch nicht.
 *
 * @phpstan-import-type Override from TaggingOverrideProviderInterface
 */
final class DoctrineTaggingOverrides implements TaggingOverrideProviderInterface
{
    /** @var array<string, Override>|null */
    private ?array $overrides = null;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function find(string $webspaceKey): ?array
    {
        return ($this->load())[$webspaceKey] ?? null;
    }

    /**
     * @return array<string, Override>
     */
    private function load(): array
    {
        if (null !== $this->overrides) {
            return $this->overrides;
        }

        $this->overrides = [];

        try {
            /** @var list<WebspaceTaggingSettings> $rows */
            $rows = $this->entityManager->getRepository(WebspaceTaggingSettings::class)->findAll();
        } catch (DbalException) {
            return $this->overrides;
        }

        foreach ($rows as $row) {
            $this->overrides[$row->getWebspaceKey()] = [
                'enabled' => $row->getEnabled(),
                'events' => $row->getEvents(),
                'walker_url' => $row->getWalkerUrl(),
                'ga4_measurement_id' => $row->getGa4MeasurementId(),
                'meta_pixel_id' => $row->getMetaPixelId(),
                'pinterest_tag_id' => $row->getPinterestTagId(),
                'meta_server' => $row->getMetaServer(),
                'pinterest_server' => $row->getPinterestServer(),
            ];
        }

        return $this->overrides;
    }
}
