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
use Symfony\Component\Config\Definition\Builder\ScalarNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use WSC\SuluWalkerOSBundle\Service\WalkerUrl;

/**
 * Konfigurationsbaum des Bundles.
 *
 * Unter "defaults" stehen die Werte für alle Webspaces, unter "webspaces" die
 * Abweichungen je Webspace-Key. Ein nicht gesetzter Wert (null) erbt den Standard.
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * Einzeln abschaltbare Events in zwei Gruppen. Die Keys sind technische Namen der
     * Konfiguration, die walkerOS-Eventnamen (Entität + Aktion) stehen in docs/events.md.
     *
     * "content" gilt für jede Sulu-Website, "shop" für Seiten des Headless-Shops
     * (wsc_sulubundle_syliusheadless).
     */
    public const EVENT_GROUPS = [
        'content' => [
            'search',
            'form_submit',
            'newsletter_signup',
            'file_download',
            'link_outbound',
            'contact_click',
            'cta_click',
            'teaser_click',
            'teaser_impression',
            'video',
            'page_scroll',
            'engagement',
            'accordion_toggle',
            'share_click',
            'user_data',
        ],
        'shop' => [
            'product_view',
            'list_view',
            'product_click',
            'cart_add',
            'cart_remove',
            'cart_view',
            'checkout_begin',
            'order_complete',
        ],
    ];

    /**
     * Events, die auch bei eingeschaltetem Tagging aus bleiben, bis sie ausdrücklich eingeschaltet
     * werden (Opt-in je Webspace). "user_data" hasht Angaben aus Formularen (Enhanced Conversions).
     */
    public const OPT_IN_EVENTS = ['user_data'];

    /**
     * Alle Events ohne Gruppierung, abgeleitet aus EVENT_GROUPS.
     */
    public const EVENTS = [...self::EVENT_GROUPS['content'], ...self::EVENT_GROUPS['shop']];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(WSCSuluWalkerOSExtension::ALIAS);
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('internal_hosts')
                    ->info('Own hosts besides the current one (e.g. a shop domain). Links to them are not outbound links.')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->booleanNode('default_rules')
                    ->info('Adds the bundled rules for the Tailwind theme (forms, teasers, buttons, share).')
                    ->defaultTrue()
                ->end()
                ->arrayNode('rules')
                    ->info('Own tagging rules: elements found by a CSS selector get data-elb attributes in the finished HTML.')
                    ->arrayPrototype()
                        ->children()
                            ->enumNode('event')->values(self::EVENTS)->isRequired()->end()
                            ->scalarNode('selector')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('entity')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('action')->isRequired()->cannotBeEmpty()->end()
                            ->arrayNode('data')
                                ->info('Key => fixed text, "@text", "@text:<css>" or "@attr:<name>".')
                                ->scalarPrototype()->end()
                            ->end()
                        ->end()
                    ->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('defaults')
                    ->info('Values for all webspaces. Tagging is off unless switched on explicitly.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Switches the data-elb output on or off.')
                            ->defaultFalse()
                        ->end()
                        ->append($this->walkerUrlNode())
                        ->append($this->eventsNode(true))
                    ->end()
                ->end()
                ->arrayNode('webspaces')
                    ->info('Overrides per webspace key. A value that is not set inherits the default.')
                    ->useAttributeAsKey('key')
                    ->arrayPrototype()
                        ->children()
                            ->booleanNode('enabled')->defaultNull()->end()
                            ->append($this->walkerUrlNode())
                            ->append($this->eventsNode(null))
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    private function walkerUrlNode(): ScalarNodeDefinition
    {
        $node = new ScalarNodeDefinition('walker_url');
        $node
            ->info('Address of walker.js, e.g. https://collect.example.com/walker.js. Empty: walker.js is not loaded.')
            ->defaultNull()
            ->validate()
                ->ifTrue(static fn (mixed $url): bool => null !== $url && (!\is_string($url) || ('' !== \trim($url) && !WalkerUrl::isAllowed(\trim($url)))))
                ->thenInvalid('The walker.js URL must be an absolute http(s) URL or an absolute path, got %s.')
            ->end()
            ->validate()
                ->always(static fn (mixed $url): ?string => \is_string($url) ? WalkerUrl::normalize($url) : null)
            ->end();

        return $node;
    }

    private function eventsNode(?bool $default): ArrayNodeDefinition
    {
        $node = new ArrayNodeDefinition('events');
        $node->info('Each event can be switched off on its own.')->addDefaultsIfNotSet();

        $children = $node->children();
        foreach (self::EVENTS as $event) {
            $child = $children->booleanNode($event);
            if (null === $default) {
                $child->defaultNull();
            } else {
                $child->defaultValue($default && !\in_array($event, self::OPT_IN_EVENTS, true));
            }
            $child->end();
        }

        return $node;
    }
}
