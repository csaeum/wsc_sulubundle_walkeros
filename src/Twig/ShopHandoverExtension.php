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

namespace WSC\SuluWalkerOSBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluWalkerOSBundle\Service\ShopHandover;

/**
 * wsc_shop_url(ziel): Adresse für Shop-Links im Theme (#24). Führt über die Umleitungs-Route,
 * die den Token anhängt. Ein Ziel, das nicht zu den Shop-Hosts gehört, bleibt unverändert.
 */
final class ShopHandoverExtension extends AbstractExtension
{
    public function __construct(private readonly ShopHandover $handover)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('wsc_shop_url', $this->handover->linkTo(...))];
    }
}
