<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\Catalog\FlzProductCatalog;
use OCP\IL10N;
use RuntimeException;

/** Kanonische OrgSuite-Projektion der internen FLZ-/BR-Navigationsziele. */
final class SuiteTargetCatalog {
    /** @var list<array{app:string,route:string,label:string}> */
    private const BR_TARGETS = [
        ['app' => 'brtop', 'route' => 'brtop.page.index', 'label' => 'Sitzungen'],
        ['app' => 'brstunden', 'route' => 'brstunden.page.index', 'label' => 'Stunden'],
        ['app' => 'brsprechstundenbuch', 'route' => 'brsprechstundenbuch.page.index', 'label' => 'Sprechstunden'],
    ];

    /**
     * Zusätzliche FLZ-Navigationsziele außerhalb des Produktbundle-Katalogs.
     * Ihre Sichtbarkeit ändert weder Bundle-Zugehörigkeit noch Fachrechte.
     * @var list<array{app:string,route:string,label:string}>
     */
    private const FLZ_EXTRA_TARGETS = [
        ['app' => 'flz_kapazitaet', 'route' => 'flz_kapazitaet.page.index', 'label' => 'Kapazität'],
    ];

    public function __construct(private FlzProductCatalog $flzProducts, private IL10N $l10n) {}

    /** @return list<array{app:string,route:string,label:string}> */
    public function forSuite(string $suite): array {
        if ($suite === 'br') {
            return array_map(fn(array $target): array => [...$target, 'label' => $this->l10n->t($target['label'])], self::BR_TARGETS);
        }
        if ($suite !== 'flz') {
            return [];
        }

        try {
            $catalogTargets = array_map(static fn(array $product): array => [
                'app' => $product['id'],
                'route' => $product['route'],
                'label' => $product['navigationLabel'],
            ], $this->flzProducts->menuProducts('flz'));
        } catch (RuntimeException) {
            $catalogTargets = [];
        }

        $targets = [];
        $seen = [];
        $extraTargets = array_map(fn(array $target): array => [...$target, 'label' => $this->l10n->t($target['label'])], self::FLZ_EXTRA_TARGETS);
        foreach ([...$catalogTargets, ...$extraTargets] as $target) {
            if (isset($seen[$target['app']])) continue;
            $seen[$target['app']] = true;
            $targets[] = $target;
        }
        return $targets;
    }

    /** @return array{flz:list<string>,br:list<string>} App-IDs der Menüziele je Suite, abgeleitet aus dem Zielkatalog. */
    public function menuAppIdsBySuite(): array {
        $ids = ['flz' => [], 'br' => []];
        foreach (['flz', 'br'] as $suite) {
            $ids[$suite] = array_column($this->forSuite($suite), 'app');
        }
        return $ids;
    }

    /** @return array{flz:list<string>,br:list<string>} */
    public function keysBySuite(): array {
        return [
            'flz' => array_map(self::key(...), $this->forSuite('flz')),
            'br' => array_map(self::key(...), $this->forSuite('br')),
        ];
    }

    /** @return list<array{key:string,suite:string,app:string,label:string,kind:string}> */
    public function adminDefinitions(): array {
        $definitions = [];
        foreach (['flz', 'br'] as $suite) {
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
