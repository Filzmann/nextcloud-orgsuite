<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCP\IL10N;

/**
 * Kanonische OrgSuite-Projektion der internen Suite-Navigationsziele.
 * Die Ziele werden nicht mehr app-lokal in OrgSuite gepflegt, sondern aus den
 * ProductFamily-V1-Capabilities der aktivierten Apps gelesen (ProductFamilyReader);
 * die Deklaration (Familie, Label, Reihenfolge, Route, Menü-Flag) liegt in der App.
 */
final class SuiteTargetCatalog {
    /** Bekannte Suites: FLZ-Produkte, BR/Gremien, Datenschutz (Matrix + Datenschutz-App). */
    public const SUITES = [
        'flz',
        'br',
        'ds',
    ];

    public function __construct(private ProductFamilyReader $productFamilies, private IL10N $l10n) {}

    /** @return list<array{app:string,route:string,label:string}> */
    public function forSuite(string $suite): array {
        if (!in_array($suite, self::SUITES, true)) {
            return [];
        }
        $targets = $this->productFamilies->menuTargetsByFamily()[$suite] ?? [];
        return array_map(fn(array $target): array => [
            'app' => $target['app'],
            'route' => $target['route'],
            'label' => $this->l10n->t($target['label']),
        ], $targets);
    }

    /** @return array{flz:list<string>,br:list<string>,ds:list<string>} App-IDs der Menüziele je Suite, aus den ProductFamily-Capabilities abgeleitet. */
    public function menuAppIdsBySuite(): array
    {
        $targets = $this->productFamilies->menuTargetsByFamily();
        $ids = [];
        foreach (self::SUITES as $suite)
        {
            $ids[$suite] = array_column($targets[$suite], 'app');
        }
        return $ids;
    }

    /** @return array{flz:list<string>,br:list<string>,ds:list<string>} */
    public function keysBySuite(): array {
        $keys = [];
        foreach (self::SUITES as $suite) {
            $keys[$suite] = array_map(self::key(...), $this->forSuite($suite));
        }
        return $keys;
    }

    /** @return list<array{key:string,suite:string,app:string,label:string,kind:string}> */
    public function adminDefinitions(): array {
        $definitions = [];
        foreach (self::SUITES as $suite) {
            foreach ($this->forSuite($suite) as $target) {
                $definitions[] = [
                    'key' => self::key($target),
                    'suite' => $suite,
                    'app' => $target['app'],
                    'label' => $target['label'],
                    'kind' => 'internal',
                ];
            }
        }
        return $definitions;
    }

    /** @param array{app:string} $target */
    private static function key(array $target): string {
        return 'app:' . $target['app'];
    }
}
