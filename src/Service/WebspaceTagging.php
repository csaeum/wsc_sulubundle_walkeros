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

use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;

/**
 * Einziger Einstiegspunkt für Twig-Funktionen und Listener: Wer Attribute ausgeben will,
 * fragt zuerst hier, ob das für den aktuellen Webspace erlaubt ist.
 *
 * Außerhalb einer Website-Anfrage (kein Webspace, z. B. Admin oder Konsole) ist das
 * Tagging immer aus.
 */
final class WebspaceTagging
{
    public function __construct(
        private readonly TaggingSettings $settings,
        private readonly RequestAnalyzerInterface $requestAnalyzer,
    ) {
    }

    /**
     * Ohne Event-Angabe wird nur der Hauptschalter des Webspaces geprüft.
     */
    public function isEnabled(?string $event = null): bool
    {
        $webspace = $this->requestAnalyzer->getWebspace();
        if (null === $webspace) {
            return false;
        }

        return null === $event
            ? $this->settings->isEnabled($webspace->getKey())
            : $this->settings->isEventEnabled($webspace->getKey(), $event);
    }

    /**
     * Adresse von walker.js für den aktuellen Webspace, null wenn nichts geladen werden soll.
     */
    public function walkerUrl(): ?string
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null === $webspace ? null : $this->settings->walkerUrl($webspace->getKey());
    }

    /**
     * GA4-Mess-ID für den aktuellen Webspace, null wenn keine gepflegt ist.
     */
    public function ga4MeasurementId(): ?string
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null === $webspace ? null : $this->settings->ga4MeasurementId($webspace->getKey());
    }

    /**
     * Pixel-ID von Meta für den aktuellen Webspace, null wenn keine gepflegt ist.
     */
    public function metaPixelId(): ?string
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null === $webspace ? null : $this->settings->metaPixelId($webspace->getKey());
    }

    /**
     * Tag-ID von Pinterest für den aktuellen Webspace, null wenn keine gepflegt ist.
     */
    public function pinterestTagId(): ?string
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null === $webspace ? null : $this->settings->pinterestTagId($webspace->getKey());
    }

    /**
     * Meta serverseitig senden, für den aktuellen Webspace.
     */
    public function metaServer(): bool
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null !== $webspace && $this->settings->metaServer($webspace->getKey());
    }

    /**
     * Pinterest serverseitig senden, für den aktuellen Webspace.
     */
    public function pinterestServer(): bool
    {
        $webspace = $this->requestAnalyzer->getWebspace();

        return null !== $webspace && $this->settings->pinterestServer($webspace->getKey());
    }

    public function currentWebspaceKey(): ?string
    {
        return $this->requestAnalyzer->getWebspace()?->getKey();
    }

    public function currentLocale(): ?string
    {
        return $this->requestAnalyzer->getCurrentLocalization()?->getLocale();
    }
}
