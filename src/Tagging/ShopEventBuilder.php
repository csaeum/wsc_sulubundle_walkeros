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

/**
 * Baut die Attribute der Shop-Events (docs/events.md, Abschnitt "Shop-Events") aus einfachen Arrays.
 *
 * Das Bundle kennt keine Klassen des Shops: Das Headless-Bundle (oder ein Projekt) übergibt Produkt und
 * Warenkorb als Array. Erlaubt sind nur die Felder des Katalogs, alles andere wirft eine
 * InvalidArgumentException, damit nie versehentlich personenbezogene Daten (Name, E-Mail, Adresse)
 * in ein Attribut gelangen. Beträge sind Zahlen in Einheiten mit Punkt (19.90), nicht Cent.
 */
final class ShopEventBuilder
{
    private const PRODUCT_TEXT = ['id', 'name', 'variant', 'category'];

    private const PRODUCT_KEYS = ['id', 'name', 'price', 'variant', 'category', 'quantity', 'position'];

    private const CART_KEYS = ['value', 'currency'];

    public function __construct(private readonly AttributeBuilder $attributes)
    {
    }

    /**
     * @param array<string, mixed> $product id, name, price, variant, category, quantity, position
     */
    public function product(array $product, ?string $action): string
    {
        return $this->join(
            $this->attributes->entity('product', $this->productData($product)),
            $action,
        );
    }

    public function list(string $name, ?string $action): string
    {
        if ('' === \trim($name)) {
            throw new \InvalidArgumentException('The name of a list must not be empty.');
        }

        return $this->join($this->attributes->entity('list', ['name' => $name]), $action);
    }

    /**
     * @param array<string, mixed> $cart value, currency
     */
    public function cart(array $cart, ?string $action): string
    {
        $this->assertKnownKeys($cart, self::CART_KEYS, 'cart');

        $currency = $cart['currency'] ?? null;
        if (!\is_string($currency) || 1 !== \preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new \InvalidArgumentException('The currency of a cart must be an ISO code such as "EUR".');
        }

        return $this->join(
            $this->attributes->entity('cart', [
                'value' => $this->amount($cart['value'] ?? null, 'value'),
                'currency' => $currency,
            ]),
            $action,
        );
    }

    /**
     * @param array<string, mixed> $product
     *
     * @return array<string, string|int|float>
     */
    private function productData(array $product): array
    {
        $this->assertKnownKeys($product, self::PRODUCT_KEYS, 'product');

        $id = $product['id'] ?? null;
        if (!\is_string($id) && !\is_int($id) || '' === \trim((string) $id)) {
            throw new \InvalidArgumentException('A product needs an "id" (the product code).');
        }

        $data = [];
        foreach (self::PRODUCT_TEXT as $key) {
            $value = $product[$key] ?? null;
            if (null === $value || '' === $value) {
                continue;
            }
            if (!\is_string($value) && !\is_int($value)) {
                throw new \InvalidArgumentException(\sprintf('The product field "%s" must be text.', $key));
            }
            $data[$key] = (string) $value;
        }

        // Fixed order, so the same product always renders the same attribute
        $ordered = [];
        foreach (self::PRODUCT_KEYS as $key) {
            if ('price' === $key && isset($product['price'])) {
                $ordered['price'] = $this->amount($product['price'], 'price');
            } elseif (\in_array($key, ['quantity', 'position'], true) && isset($product[$key])) {
                $ordered[$key] = $this->count($product[$key], $key);
            } elseif (isset($data[$key])) {
                $ordered[$key] = $data[$key];
            }
        }

        return $ordered;
    }

    /**
     * Zahl mit Punkt in Einheiten. Text mit Komma, Währungszeichen oder Tausendertrenner wird abgelehnt:
     * "119,90" würde in walkerOS als Text ankommen und der Umsatz wäre falsch.
     */
    private function amount(mixed $value, string $field): int|float
    {
        if (\is_int($value) || \is_float($value)) {
            $number = $value;
        } elseif (\is_string($value) && 1 === \preg_match('/^\d+(?:\.\d+)?$/', $value)) {
            $number = (float) $value;
        } else {
            throw new \InvalidArgumentException(\sprintf('"%s" must be a number with a decimal point, such as 19.90.', $field));
        }

        if (!\is_finite((float) $number) || $number < 0) {
            throw new \InvalidArgumentException(\sprintf('"%s" must not be negative.', $field));
        }

        return $number;
    }

    private function count(mixed $value, string $field): int
    {
        if (\is_string($value) && 1 === \preg_match('/^\d+$/', $value)) {
            $value = (int) $value;
        }
        if (!\is_int($value) || $value < 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" must be a whole number of at least 1.', $field));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $data
     * @param list<string>            $allowed
     */
    private function assertKnownKeys(array $data, array $allowed, string $what): void
    {
        foreach (\array_keys($data) as $key) {
            if (!\in_array($key, $allowed, true)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Unknown %s field "%s". Allowed: %s.',
                    $what,
                    (string) $key,
                    \implode(', ', $allowed),
                ));
            }
        }
    }

    private function join(string $entity, ?string $action): string
    {
        return null === $action ? $entity : $entity . ' ' . $this->attributes->action($action);
    }
}
