<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

/**
 * Zweck: Leitet aus einer Organisationsbezeichnung das App-Icon-Monogramm ab.
 * Vertrag: Anfangsbuchstaben der Namensbestandteile in Großschreibung, ohne
 * Rechtsformzusätze (e.V., GmbH, ...), begrenzt auf drei Unicode-Buchstaben.
 * Ein Name ohne Buchstaben ergibt einen leeren String — der Aufrufer fällt dann
 * auf sein Fallback zurück (z. B. FLZ).
 */
final class SuiteMonogramService {
    public const MAX_LETTERS = 3;

    /** Rechtsformzusätze, die kein eigenes Monogramm-Buchstaben liefern. */
    private const LEGAL_FORMS = [
        'ev',
        'eg',
        'gmbh',
        'ag',
        'kg',
        'ohg',
        'gbr',
        'ug',
        'se',
        'kgaa',
        'co',
        'mbh',
    ];

    /** Großschreibung ohne mbstring (Latin-1 Kleinbuchstaben, ASCII via strtoupper). */
    private const UPPER_MAP = [
        'ä' => 'Ä', 'ö' => 'Ö', 'ü' => 'Ü', 'ß' => 'ẞ',
        'à' => 'À', 'á' => 'Á', 'â' => 'Â', 'ã' => 'Ã', 'å' => 'Å', 'æ' => 'Æ',
        'ç' => 'Ç', 'è' => 'È', 'é' => 'É', 'ê' => 'Ê', 'ë' => 'Ë',
        'ì' => 'Ì', 'í' => 'Í', 'î' => 'Î', 'ï' => 'Ï', 'ð' => 'Ð',
        'ñ' => 'Ñ', 'ò' => 'Ò', 'ó' => 'Ó', 'ô' => 'Ô', 'õ' => 'Õ', 'ø' => 'Ø',
        'ù' => 'Ù', 'ú' => 'Ú', 'û' => 'Û', 'ý' => 'Ý', 'þ' => 'Þ', 'ÿ' => 'Ÿ',
    ];

    public static function monogram(string $name, int $maxLetters = self::MAX_LETTERS): string {
        $maxLetters = max(1, $maxLetters);
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            return '';
        }

        $letters = [];
        foreach ($words as $word) {
            // Rechtsformvergleich auf dem ganzen Wort, damit "e.V." als "ev" erkannt wird.
            $normalized = self::lower((string)preg_replace('/[^\p{L}\p{N}]/u', '', $word));
            if ($normalized !== '' && in_array($normalized, self::LEGAL_FORMS, true)) {
                continue;
            }
            if (preg_match('/\p{L}/u', $word, $match) === 1) {
                $letters[] = self::upper($match[0]);
                if (count($letters) >= $maxLetters) {
                    break;
                }
            }
        }

        return implode('', $letters);
    }

    private static function upper(string $char): string {
        return strtr(strtoupper($char), self::UPPER_MAP);
    }

    private static function lower(string $value): string {
        return strtr(strtolower($value), array_flip(self::UPPER_MAP));
    }
}
