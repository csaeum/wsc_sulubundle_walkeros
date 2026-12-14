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

namespace WSC\SuluWalkerOSBundle\Entity;

/**
 * Tagging-Einstellungen eines Webspace, gepflegt im Sulu-Admin.
 *
 * Gespeichert werden nur ausdrückliche Werte: null bzw. ein fehlender Event-Key bedeutet
 * „Standard erben" (Bundle-Konfiguration).
 */
class WebspaceTaggingSettings
{
    /**
     * Wird von Doctrine per Reflection gesetzt, vor dem Persistieren null.
     */
    private ?int $id = null;

    /**
     * @param array<string, bool> $events
     */
    public function __construct(
        private string $webspaceKey,
        private ?bool $enabled = null,
        private array $events = [],
        private ?string $walkerUrl = null,
        private ?string $ga4MeasurementId = null,
        private ?string $metaPixelId = null,
        private ?string $pinterestTagId = null,
        private ?bool $metaServer = null,
        private ?bool $pinterestServer = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWebspaceKey(): string
    {
        return $this->webspaceKey;
    }

    public function getEnabled(): ?bool
    {
        return $this->enabled;
    }

    public function setEnabled(?bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    /**
     * @return array<string, bool>
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    /**
     * @param array<string, bool> $events
     */
    public function setEvents(array $events): static
    {
        $this->events = $events;

        return $this;
    }

    /**
     * Adresse von walker.js, null erbt die Bundle-Konfiguration.
     */
    public function getWalkerUrl(): ?string
    {
        return $this->walkerUrl;
    }

    public function setWalkerUrl(?string $walkerUrl): static
    {
        $this->walkerUrl = $walkerUrl;

        return $this;
    }

    /**
     * GA4-Mess-ID (G-…), null erbt die Bundle-Konfiguration.
     */
    public function getGa4MeasurementId(): ?string
    {
        return $this->ga4MeasurementId;
    }

    public function setGa4MeasurementId(?string $ga4MeasurementId): static
    {
        $this->ga4MeasurementId = $ga4MeasurementId;

        return $this;
    }

    /**
     * Pixel-ID von Meta, null erbt die Bundle-Konfiguration.
     */
    public function getMetaPixelId(): ?string
    {
        return $this->metaPixelId;
    }

    public function setMetaPixelId(?string $metaPixelId): static
    {
        $this->metaPixelId = $metaPixelId;

        return $this;
    }

    /**
     * Tag-ID von Pinterest, null erbt die Bundle-Konfiguration.
     */
    public function getPinterestTagId(): ?string
    {
        return $this->pinterestTagId;
    }

    public function setPinterestTagId(?string $pinterestTagId): static
    {
        $this->pinterestTagId = $pinterestTagId;

        return $this;
    }

    /**
     * Meta serverseitig (Conversions API) senden, null erbt die Bundle-Konfiguration.
     */
    public function getMetaServer(): ?bool
    {
        return $this->metaServer;
    }

    public function setMetaServer(?bool $metaServer): static
    {
        $this->metaServer = $metaServer;

        return $this;
    }

    /**
     * Pinterest serverseitig (Conversions API) senden, null erbt die Bundle-Konfiguration.
     */
    public function getPinterestServer(): ?bool
    {
        return $this->pinterestServer;
    }

    public function setPinterestServer(?bool $pinterestServer): static
    {
        $this->pinterestServer = $pinterestServer;

        return $this;
    }
}
