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

namespace WSC\SuluWalkerOSBundle\DependencyInjection;

/**
 * Mitgelieferte Regeln für das Tailwind-Theme (itech-world/sulu-tailwind-theme-bundle).
 * Sie greifen nur dort, wo die Klassen im HTML vorkommen, und lassen sich mit
 * "default_rules: false" abschalten.
 */
final class DefaultRules
{
    /**
     * @var list<array{event: string, selector: string, entity: string, action: string, data: array<string, string>}>
     */
    public const TAILWIND_THEME = [
        [
            'event' => 'form_submit',
            'selector' => '.iw-form-success',
            'entity' => 'form',
            'action' => 'load:submit',
            'data' => [],
        ],
        [
            'event' => 'teaser_click',
            'selector' => '.iw-article-card',
            'entity' => 'teaser',
            'action' => 'click',
            'data' => ['name' => '@text:.iw-article-card__title'],
        ],
        [
            'event' => 'teaser_impression',
            'selector' => '.iw-article-card',
            'entity' => 'teaser',
            'action' => 'visible',
            'data' => ['name' => '@text:.iw-article-card__title'],
        ],
        [
            'event' => 'cta_click',
            'selector' => 'a[class*="iw-button--"]',
            'entity' => 'cta',
            'action' => 'click',
            'data' => ['name' => '@text'],
        ],
        [
            'event' => 'share_click',
            'selector' => '.iw-share a, .iw-share button',
            'entity' => 'share',
            'action' => 'click',
            'data' => [],
        ],
    ];
}
