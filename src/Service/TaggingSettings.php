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
 * Beantwortet, ob das Tagging für einen Webspace und ein Event eingeschaltet ist.
 *
 * Rangfolge je Wert: Admin (Datenbank), danach Webspace-Eintrag der Konfiguration, danach
 * Standard der Konfiguration. Ein nicht gesetzter Wert (null) erbt vom nächsten. Ist das
 * Tagging eines Webspaces aus, ist auch jedes Event aus.
 *
 * @phpstan-type EventMap array<string, bool|null>
 * @phpstan-type Config array{
 *     defaults: array{enabled: bool, events: EventMap, walker_url?: string|null, ga4_measurement_id?: string|null, meta_pixel_id?: string|null, pinterest_tag_id?: string|null, meta_server?: bool|null, pinterest_server?: bool|null},
 *     webspaces: array<string, array{enabled: bool|null, events: EventMap, walker_url?: string|null, ga4_measurement_id?: string|null, meta_pixel_id?: string|null, pinterest_tag_id?: string|null, meta_server?: bool|null, pinterest_server?: bool|null}>
 * }
 */
final class TaggingSettings
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly array $config,
        private readonly ?TaggingOverrideProviderInterface $overrides = null,
    ) {
    }

    public function isEnabled(string $webspaceKey): bool
    {
        return $this->overrides?->find($webspaceKey)['enabled']
            ?? $this->config['webspaces'][$webspaceKey]['enabled']
            ?? $this->config['defaults']['enabled'];
    }

    public function isEventEnabled(string $webspaceKey, string $event): bool
    {
        if (!$this->isEnabled($webspaceKey)) {
            return false;
        }

        return $this->overrides?->find($webspaceKey)['events'][$event]
            ?? $this->config['webspaces'][$webspaceKey]['events'][$event]
            ?? $this->config['defaults']['events'][$event]
            ?? false;
    }

    /**
     * Adresse von walker.js, null wenn das Tagging aus ist oder keine Adresse gepflegt ist.
     * Ein leerer Admin-Wert erbt wie ein leerer Konfigurationswert.
     */
    public function walkerUrl(string $webspaceKey): ?string
    {
        if (!$this->isEnabled($webspaceKey)) {
            return null;
        }

        return $this->overrides?->find($webspaceKey)['walker_url']
            ?? $this->config['webspaces'][$webspaceKey]['walker_url']
            ?? $this->config['defaults']['walker_url']
            ?? null;
    }

    /**
     * GA4-Mess-ID, null wenn das Tagging aus ist oder keine ID gepflegt ist. Rangfolge wie bei der Adresse.
     */
    public function ga4MeasurementId(string $webspaceKey): ?string
    {
        if (!$this->isEnabled($webspaceKey)) {
            return null;
        }

        return $this->overrides?->find($webspaceKey)['ga4_measurement_id']
            ?? $this->config['webspaces'][$webspaceKey]['ga4_measurement_id']
            ?? $this->config['defaults']['ga4_measurement_id']
            ?? null;
    }

    /**
     * Pixel-ID von Meta, null wenn das Tagging aus ist oder keine ID gepflegt ist. Rangfolge wie bei der Adresse.
     */
    public function metaPixelId(string $webspaceKey): ?string
    {
        if (!$this->isEnabled($webspaceKey)) {
            return null;
        }

        return $this->overrides?->find($webspaceKey)['meta_pixel_id']
            ?? $this->config['webspaces'][$webspaceKey]['meta_pixel_id']
            ?? $this->config['defaults']['meta_pixel_id']
            ?? null;
    }

    /**
     * Tag-ID von Pinterest, null wenn das Tagging aus ist oder keine ID gepflegt ist. Rangfolge wie bei der Adresse.
     */
    public function pinterestTagId(string $webspaceKey): ?string
    {
        if (!$this->isEnabled($webspaceKey)) {
            return null;
        }

        return $this->overrides?->find($webspaceKey)['pinterest_tag_id']
            ?? $this->config['webspaces'][$webspaceKey]['pinterest_tag_id']
            ?? $this->config['defaults']['pinterest_tag_id']
            ?? null;
    }

    /**
     * Meta serverseitig senden (Conversions API), unabhängig von der Pixel-ID im Browser. Rangfolge wie bei der Adresse.
     */
    public function metaServer(string $webspaceKey): bool
    {
        return $this->isEnabled($webspaceKey) && (
            $this->overrides?->find($webspaceKey)['meta_server']
            ?? $this->config['webspaces'][$webspaceKey]['meta_server']
            ?? $this->config['defaults']['meta_server']
            ?? false
        );
    }

    /**
     * Pinterest serverseitig senden (Conversions API), unabhängig von der Tag-ID im Browser. Rangfolge wie bei der Adresse.
     */
    public function pinterestServer(string $webspaceKey): bool
    {
        return $this->isEnabled($webspaceKey) && (
            $this->overrides?->find($webspaceKey)['pinterest_server']
            ?? $this->config['webspaces'][$webspaceKey]['pinterest_server']
            ?? $this->config['defaults']['pinterest_server']
            ?? false
        );
    }
}
