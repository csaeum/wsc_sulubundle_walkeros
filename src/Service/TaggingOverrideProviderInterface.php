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

/**
 * Liefert die im Admin gepflegten Werte eines Webspace.
 *
 * @phpstan-type Override array{enabled: bool|null, events: array<string, bool>, walker_url?: string|null, ga4_measurement_id?: string|null, meta_pixel_id?: string|null, pinterest_tag_id?: string|null, meta_server?: bool|null, pinterest_server?: bool|null}
 */
interface TaggingOverrideProviderInterface
{
    /**
     * @return Override|null null, wenn für den Webspace nichts gepflegt ist
     */
    public function find(string $webspaceKey): ?array;
}
