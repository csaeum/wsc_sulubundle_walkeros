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

use Psr\Log\LoggerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;

/**
 * Twig-Funktionen für Theme-Entwickler. Sie geben fertige, escapte Attribute aus, bei
 * abgeschaltetem Tagging oder Event einen leeren Text.
 *
 * Ein Fehler im Aufruf bricht eine Live-Seite nie: Im Debug-Modus fliegt die Exception, sonst
 * bleibt die Ausgabe leer und der Fehler steht im Log.
 */
final class WalkerOSExtension extends AbstractExtension
{
    /**
     * Ablage der Bundle-Skripte nach `assets:install`.
     */
    public const ASSET_PATH = '/bundles/wscsuluwalkeros/';

    public function __construct(
        private readonly WebspaceTagging $tagging,
        private readonly AttributeBuilder $attributes,
        private readonly LoggerInterface $logger,
        private readonly bool $debug,
        /** @var array<string, string> Dateiname => Inhalts-Hash für ?v= */
        private readonly array $assetVersions = [],
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('wsc_elb_globals', $this->globals(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_elb_entity', $this->entity(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_elb_action', $this->action(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_elb_loader', $this->loader(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Seitenweite Angaben, einmal im <body>. Webspace und Sprache setzt das Bundle selbst;
     * weitere Werte (template, page, breadcrumb, pagetype) übergibt das Theme.
     *
     * @param array<string, mixed> $extra
     */
    public function globals(array $extra = []): string
    {
        return $this->guard(null, function () use ($extra): string {
            $globals = ['webspace' => $this->tagging->currentWebspaceKey(), 'language' => $this->tagging->currentLocale()];
            foreach ($extra as $key => $value) {
                // A breadcrumb is a list of titles, written as a path
                $globals[$key] = 'breadcrumb' === $key && \is_array($value) ? \implode('/', \array_map('strval', $value)) : $value;
            }

            return $this->attributes->globals($globals);
        });
    }

    /**
     * @param array<string, mixed> $data
     * @param string|null          $event Schalter aus Configuration::EVENTS, null prüft nur den Hauptschalter
     */
    public function entity(string $entity, array $data = [], ?string $event = null): string
    {
        return $this->guard($event, fn (): string => $this->attributes->entity($entity, $data));
    }

    /**
     * @param string|null $event Schalter aus Configuration::EVENTS, null prüft nur den Hauptschalter
     */
    public function action(string $action, ?string $event = null): string
    {
        return $this->guard($event, fn (): string => $this->attributes->action($action));
    }

    /**
     * Script-Tag für den <head>, das walker.js nach Einwilligung lädt (#23). Gehört hinter
     * wsc_cookie_consent() des Consent-Bundles, weil es dessen window.wscConsent braucht.
     * Leer bei abgeschaltetem Tagging oder ohne Adresse von walker.js.
     */
    public function loader(): string
    {
        $walkerUrl = $this->tagging->walkerUrl();
        if (null === $walkerUrl) {
            return '';
        }

        $attributes = [
            'src' => $this->assetUrl('walkeros-consent.js'),
            'data-walker' => $walkerUrl,
        ];
        $ga4 = $this->tagging->ga4MeasurementId();
        if (null !== $ga4) {
            $attributes['data-ga4'] = $ga4;
        }
        $meta = $this->tagging->metaPixelId();
        if (null !== $meta) {
            $attributes['data-meta'] = $meta;
        }
        $pinterest = $this->tagging->pinterestTagId();
        if (null !== $pinterest) {
            $attributes['data-pinterest'] = $pinterest;
        }
        if ($this->tagging->metaServer()) {
            $attributes['data-meta-server'] = '1';
        }
        if ($this->tagging->pinterestServer()) {
            $attributes['data-pinterest-server'] = '1';
        }
        if ($this->tagging->isEnabled('video')) {
            $attributes['data-video'] = $this->assetUrl('walkeros-video.js');
        }
        if ($this->tagging->isEnabled('user_data')) {
            $attributes['data-userdata'] = $this->assetUrl('walkeros-userdata.js');
        }

        $html = '<script defer';
        foreach ($attributes as $name => $value) {
            $html .= ' ' . $name . '="' . \htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8') . '"';
        }

        return $html . '></script>';
    }

    /**
     * Adresse eines Bundle-Skripts, mit Inhalts-Hash als ?v=, damit Browser nach einem Update die
     * neue Fassung laden und nicht die gecachte alte.
     */
    private function assetUrl(string $file): string
    {
        $version = $this->assetVersions[$file] ?? null;

        return self::ASSET_PATH . $file . (null === $version ? '' : '?v=' . $version);
    }

    /**
     * @param callable(): string $build
     */
    private function guard(?string $event, callable $build): string
    {
        try {
            if (null !== $event && !\in_array($event, Configuration::EVENTS, true)) {
                throw new \InvalidArgumentException(\sprintf('Unknown event switch "%s".', $event));
            }

            return $this->tagging->isEnabled($event) ? $build() : '';
        } catch (\InvalidArgumentException $exception) {
            if ($this->debug) {
                throw $exception;
            }

            $this->logger->warning('walkerOS attribute skipped: ' . $exception->getMessage());

            return '';
        }
    }
}
