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
}
