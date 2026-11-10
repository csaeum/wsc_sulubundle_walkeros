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

namespace WSC\SuluWalkerOSBundle\Tagging;

use Dom\Element;
use Dom\HTMLDocument;

/**
 * Zeichnet Links in fertigem HTML aus: Sulu-Downloads, externe Links, E-Mail- und Telefonlinks.
 *
 * Nutzt den HTML5-Parser von PHP (kein reguläres Ausdrucks-Gebastel), damit kaputtes HTML nicht
 * noch kaputter wird. Links, die schon ein data-elb*-Attribut tragen, bleiben unberührt, damit das
 * Theme gezielt abweichen kann. Wurde nichts ausgezeichnet, kommt der Eingabetext unverändert zurück.
 */
class LinkTagger
{
    /**
     * @param string $downloadPathTemplate Sulu-Pfad, z. B. "/media/{id}/download/{slug}"
     */
    public function __construct(
        private readonly AttributeBuilder $attributes,
        private readonly string $downloadPathTemplate,
    ) {
    }

    /**
     * @param list<string> $internalHosts weitere eigene Hosts neben dem aktuellen
     * @param array{file_download: bool, link_outbound: bool, contact_click: bool} $enabled
     */
    public function tag(string $html, string $currentHost, array $internalHosts, array $enabled): string
    {
        if (!\in_array(true, $enabled, true) || false === \stripos($html, '<a')) {
            return $html;
        }

        $document = HTMLDocument::createFromString($html, \LIBXML_NOERROR);

        return $this->apply($document, $currentHost, $internalHosts, $enabled) ? $document->saveHtml() : $html;
    }

    /**
     * Zeichnet die Links eines bereits geparsten Dokuments aus (damit die Seite nur einmal
     * geparst werden muss).
     *
     * @param list<string> $internalHosts
     * @param array{file_download: bool, link_outbound: bool, contact_click: bool} $enabled
     *
     * @return bool ob etwas geändert wurde
     */
    public function apply(HTMLDocument $document, string $currentHost, array $internalHosts, array $enabled): bool
    {
        if (!\in_array(true, $enabled, true)) {
            return false;
        }

        $own = \array_map($this->normalizeHost(...), [$currentHost, ...$internalHosts]);

        $changed = false;
        foreach ($document->querySelectorAll('a[href]') as $link) {
            if ($this->hasWalkerAttribute($link)) {
                continue;
            }

            $tagged = $this->classify(\trim($link->getAttribute('href') ?? ''), $own, $enabled);
            if (null === $tagged) {
                continue;
            }

            [$entity, $data, $action] = $tagged;
            foreach ($this->attributes->entityAttributes($entity, $data) as $name => $value) {
                $link->setAttribute($name, $value);
            }
            $link->setAttribute('data-elbaction', $this->attributes->actionValue($action));
            $changed = true;
        }

        return $changed;
    }

    /**
     * @param list<string> $ownHosts
     * @param array{file_download: bool, link_outbound: bool, contact_click: bool} $enabled
     *
     * @return array{string, array<string, mixed>, string}|null Entität, Daten, Aktion
     */
    private function classify(string $href, array $ownHosts, array $enabled): ?array
    {
        if ('' === $href || '#' === $href[0]) {
            return null;
        }

        if (1 === \preg_match('/^(mailto|tel):/i', $href, $scheme)) {
            return $enabled['contact_click']
                ? ['contact', ['kind' => 'mailto' === \strtolower($scheme[1]) ? 'mail' : 'tel'], 'click']
                : null;
        }

        $parts = \parse_url($href);
        if (false === $parts) {
            return null;
        }

        $scheme = \strtolower($parts['scheme'] ?? '');
        if ('' !== $scheme && !\in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = isset($parts['host']) ? $this->normalizeHost($parts['host']) : null;
        $isOwn = null === $host || \in_array($host, $ownHosts, true);

        if ($isOwn) {
            $download = $enabled['file_download'] ? $this->matchDownload($parts['path'] ?? '') : null;

            return null === $download ? null : ['file', $download, 'click:download'];
        }

        return $enabled['link_outbound'] ? ['link', ['host' => $host], 'click:outbound'] : null;
    }

    /**
     * @return array{name: string, type: string, id: int}|null
     */
    private function matchDownload(string $path): ?array
    {
        $pattern = '#^' . \str_replace(['\{id\}', '\{slug\}'], ['(\d+)', '([^/]+)'], \preg_quote($this->downloadPathTemplate, '#')) . '$#';
        if (1 !== \preg_match($pattern, $path, $match)) {
            return null;
        }

        $name = \rawurldecode($match[2]);

        return ['name' => $name, 'type' => \strtolower(\pathinfo($name, \PATHINFO_EXTENSION)), 'id' => (int) $match[1]];
    }

    private function hasWalkerAttribute(Element $link): bool
    {
        foreach ($link->attributes as $attribute) {
            if (\str_starts_with($attribute->name, 'data-elb')) {
                return true;
            }
        }

        return false;
    }

    private function normalizeHost(string $host): string
    {
        $host = \strtolower($host);

        return \str_starts_with($host, 'www.') ? \substr($host, 4) : $host;
    }
}
