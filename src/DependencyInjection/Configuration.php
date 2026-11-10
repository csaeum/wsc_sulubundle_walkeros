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

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Konfigurationsbaum des Bundles.
 *
 * Unter "defaults" stehen die Werte für alle Webspaces, unter "webspaces" die
 * Abweichungen je Webspace-Key. Ein nicht gesetzter Wert (null) erbt den Standard.
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * Einzeln abschaltbare Events. Die Keys sind technische Namen der Konfiguration,
     * die walkerOS-Eventnamen (Entität + Aktion) stehen in docs/events.md.
     */
    public const EVENTS = [
        'search',
        'form_submit',
        'file_download',
        'link_outbound',
        'video',
        'page_scroll',
        'teaser_click',
    ];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(WSCSuluWalkerOSExtension::ALIAS);
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('defaults')
                    ->info('Values for all webspaces. Tagging is off unless switched on explicitly.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Switches the data-elb output on or off.')
                            ->defaultFalse()
                        ->end()
                        ->append($this->eventsNode(true))
                    ->end()
                ->end()
                ->arrayNode('webspaces')
                    ->info('Overrides per webspace key. A value that is not set inherits the default.')
                    ->useAttributeAsKey('key')
                    ->arrayPrototype()
                        ->children()
                            ->booleanNode('enabled')->defaultNull()->end()
                            ->append($this->eventsNode(null))
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    private function eventsNode(?bool $default): ArrayNodeDefinition
    {
        $node = new ArrayNodeDefinition('events');
        $node->info('Each event can be switched off on its own.')->addDefaultsIfNotSet();

        $children = $node->children();
        foreach (self::EVENTS as $event) {
            $child = $children->booleanNode($event);
            null === $default ? $child->defaultNull() : $child->defaultValue($default);
            $child->end();
        }

        return $node;
    }
}
