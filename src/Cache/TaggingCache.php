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

namespace WSC\SuluWalkerOSBundle\Cache;

/**
 * Cache-Tag aller Website-Seiten. Ändert sich ein Schalter im Admin, entwertet der
 * TaggingCacheInvalidator alle Seiten mit diesem Tag, damit die Änderung sofort wirkt.
 */
final class TaggingCache
{
    public const TAG = 'wsc-walkeros';

    private function __construct()
    {
    }
}
