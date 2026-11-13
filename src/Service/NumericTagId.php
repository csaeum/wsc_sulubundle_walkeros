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
 * Prüft die Pixel-ID von Meta und die Tag-ID von Pinterest eines Webspaces (nur Ziffern, 5 bis 20 Stellen).
 *
 * Die ID reist als Parameter an der Adresse von walker.js, der Stack setzt sie dort ein. Der Stack
 * akzeptiert dieselbe Form, alles andere wird schon hier abgelehnt.
 */
final class NumericTagId
{
    private const PATTERN = '/^[0-9]{5,20}$/';

    /**
     * @param string $label Name der ID für die Fehlermeldung, z. B. "Meta pixel ID"
     *
     * @return string|null die bereinigte ID, null für „nicht gesetzt“ (leer oder nur Leerzeichen)
     *
     * @throws \InvalidArgumentException bei einer ungültigen ID
     */
    public static function normalize(?string $id, string $label): ?string
    {
        $id = \trim((string) $id);
        if ('' === $id) {
            return null;
        }

        if (!self::isValid($id)) {
            throw new \InvalidArgumentException(\sprintf('The %s must consist of 5 to 20 digits.', $label));
        }

        return $id;
    }

    public static function isValid(string $id): bool
    {
        return 1 === \preg_match(self::PATTERN, $id);
    }
}
