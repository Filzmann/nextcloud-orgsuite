<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use InvalidArgumentException;

/**
 * Zweck: Erzeugt die Suite-Icons der OrgSuite als SVG aus der jeweiligen Organisation.
 * Vertrag: Das FLZ-Icon zeigt das Monogramm der konfigurierten FLZ-Menübezeichnung
 * (Käufer-Marke), das BR-Icon das Monogramm der konfigurierten BR-/Gremien-Bezeichnung —
 * ohne konfigurierte Bezeichnung bleiben die bisherigen Schriftzüge FLZ bzw. BR.
 * Der Rahmen entspricht den bisherigen statischen Icons (img/flz.svg, img/br.svg).
 */
final class SuiteIconService {
    public const SUITES = [
        'flz',
        'br',
        'ds',
    ];

    public const FALLBACK_LETTERS = 'FLZ';
    public const BR_FALLBACK_LETTERS = 'BR';
    public const DS_FALLBACK_LETTERS = 'DS';

    public function __construct(private SuiteLabelSettingsService $labels) {}

    public function lettersForSuite(string $suite): string {
        if (!in_array($suite, self::SUITES, true)) {
            throw new InvalidArgumentException('Unbekannte Suite für das App-Icon.');
        }

        [$custom, $label, $fallback] = match ($suite) {
            'br' => [$this->labels->hasCustomBrLabel(), $this->labels->brLabel(), self::BR_FALLBACK_LETTERS],
            'ds' => [$this->labels->hasCustomDsLabel(), $this->labels->dsLabel(), self::DS_FALLBACK_LETTERS],
            default => [$this->labels->hasCustomFlzLabel(), $this->labels->flzLabel(), self::FALLBACK_LETTERS],
        };
        if (!$custom) {
            return $fallback;
        }

        $letters = SuiteMonogramService::monogram($label);
        return $letters === '' ? $fallback : $letters;
    }

    public function svg(string $suite): string {
        $letters = $this->lettersForSuite($suite);
        $letterCount = preg_match_all('/./us', $letters);
        $fontSize = match ($letterCount) {
            1 => 13,
            2 => 11,
            default => 9,
        };
        $escaped = htmlspecialchars($letters, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" aria-hidden="true">'
            . '<path fill="#fff" d="M4 5h24a3 3 0 0 1 3 3v16a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3Zm2 5v12h20V10H6Z"/>'
            . '<text x="16" y="16.5" text-anchor="middle" dominant-baseline="central" fill="#fff" font-family="sans-serif" font-weight="bold" font-size="' . $fontSize . '">' . $escaped . '</text>'
            . '</svg>';
    }
}
