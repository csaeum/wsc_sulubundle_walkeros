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

namespace WSC\SuluWalkerOSBundle;

use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use WSC\SuluWalkerOSBundle\DependencyInjection\WSCSuluWalkerOSExtension;

/**
 * Sulu-Bundle, das Websites mit walkerOS-Attributen (data-elb) auszeichnet.
 *
 * Das Bundle lädt kein Skript und fragt keine Einwilligung ab: walker.js wird vom
 * Consent-Bundle erst nach Zustimmung geladen. Ohne Einwilligung bleiben die
 * Attribute wirkungslos.
 */
final class WSCSuluWalkerOSBundle extends Bundle
{
    /**
     * Symfony leitet den Alias sonst aus dem Klassennamen ab ("wsc_sulu_walker_os").
     * Der Alias "wsc_sulu_walkeros" ist lesbarer und passt zum Paketnamen.
     */
    public function getContainerExtension(): ExtensionInterface
    {
        $extension = $this->extension;
        if (!$extension instanceof ExtensionInterface) {
            $extension = $this->extension = new WSCSuluWalkerOSExtension();
        }

        return $extension;
    }
}
