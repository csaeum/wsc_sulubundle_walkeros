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
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\ShopEventBuilder;

/**
 * Twig-Funktionen für die Shop-Events der Storefront (#9, Katalog in docs/events.md).
 *
 * Sie bekommen einfache Arrays (id, name, price, ...) und geben fertige, escapte Attribute aus, bei
 * abgeschaltetem Tagging oder Event einen leeren Text. Das Bundle kennt keine Klassen des Shops,
 * die Abhängigkeit zeigt nur vom Shop-Bundle zu diesem Bundle.
 *
 * Ein Fehler im Aufruf bricht eine Live-Seite nie: Im Debug-Modus fliegt die Exception, sonst
 * bleibt die Ausgabe leer und der Fehler steht im Log.
 */
final class ShopEventsExtension extends AbstractExtension
{
    public function __construct(
        private readonly WebspaceTagging $tagging,
        private readonly ShopEventBuilder $builder,
        private readonly LoggerInterface $logger,
        private readonly bool $debug,
    ) {
    }

    public function getFunctions(): array
    {
        $html = ['is_safe' => ['html']];

        return [
            new TwigFunction('wsc_elb_product_view', $this->productView(...), $html),
            new TwigFunction('wsc_elb_list_view', $this->listView(...), $html),
            new TwigFunction('wsc_elb_product_click', $this->productClick(...), $html),
            new TwigFunction('wsc_elb_product_add', $this->productAdd(...), $html),
            new TwigFunction('wsc_elb_product_remove', $this->productRemove(...), $html),
            new TwigFunction('wsc_elb_cart_view', $this->cartView(...), $html),
            new TwigFunction('wsc_elb_cart_item', $this->cartItem(...), $html),
            new TwigFunction('wsc_elb_cart_checkout', $this->cartCheckout(...), $html),
        ];
    }

    /**
     * Produktseite beim Laden. Gehört auf das Element, das das Produkt umschließt.
     *
     * @param array<string, mixed> $product
     */
    public function productView(array $product): string
    {
        return $this->guard('product_view', fn (): string => $this->builder->product($product, 'load:view'));
    }

    /**
     * Kategorie- oder Listenseite beim Laden, einmal am Container der Liste. Nie je Produktkasten.
     */
    public function listView(string $name): string
    {
        return $this->guard('list_view', fn (): string => $this->builder->list($name, 'load:view'));
    }

    /**
     * Klick auf ein Produkt in einer Liste, am Produktkasten (Link oder Karte). Ohne `position` zählt
     * die Angabe im Array.
     *
     * @param array<string, mixed> $product
     */
    public function productClick(array $product, ?int $position = null): string
    {
        return $this->guard('product_click', fn (): string => $this->builder->product(
            null === $position ? $product : [...$product, 'position' => $position],
            'click:click',
        ));
    }

    /**
     * Knopf „In den Warenkorb“. Ohne `quantity` zählt die Angabe im Array.
     *
     * @param array<string, mixed> $product
     */
    public function productAdd(array $product, ?int $quantity = null): string
    {
        return $this->guard('cart_add', fn (): string => $this->builder->product(
            null === $quantity ? $product : [...$product, 'quantity' => $quantity],
            'click:add',
        ));
    }

    /**
     * Knopf „Entfernen“ an einer Position des Warenkorbs. Ohne `quantity` zählt die Angabe im Array.
     *
     * @param array<string, mixed> $product
     */
    public function productRemove(array $product, ?int $quantity = null): string
    {
        return $this->guard('cart_remove', fn (): string => $this->builder->product(
            null === $quantity ? $product : [...$product, 'quantity' => $quantity],
            'click:remove',
        ));
    }

    /**
     * Warenkorbseite beim Laden, am Container des Warenkorbs. Die Positionen darin zeichnet
     * `wsc_elb_cart_item` aus.
     *
     * @param array<string, mixed> $cart value (Einheiten, mit Punkt), currency (ISO-Code)
     */
    public function cartView(array $cart): string
    {
        return $this->guard('cart_view', fn (): string => $this->builder->cart($cart, 'load:view'));
    }

    /**
     * Eine Position innerhalb des Warenkorb-Containers (ohne eigene Aktion). Gehört zu `cart_view`,
     * weil nur dieses Event die Positionen mitschickt.
     *
     * @param array<string, mixed> $product
     */
    public function cartItem(array $product): string
    {
        return $this->guard('cart_view', fn (): string => $this->builder->product($product, null));
    }

    /**
     * Knopf „Zur Kasse“ in Sulu. Wird nicht auf `begin_checkout` gemappt, das meldet `order start` im Checkout.
     *
     * @param array<string, mixed> $cart
     */
    public function cartCheckout(array $cart): string
    {
        return $this->guard('checkout_begin', fn (): string => $this->builder->cart($cart, 'click:checkout'));
    }

    /**
     * @param callable(): string $build
     */
    private function guard(string $event, callable $build): string
    {
        try {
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
