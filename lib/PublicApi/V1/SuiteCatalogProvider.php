<?php

declare(strict_types=1);

namespace OCA\OrgSuite\PublicApi\V1;

use OCA\OrgSuite\Service\SuiteTargetCatalog;

/**
 * Öffentlicher V1-Vertrag: read-only Projektion der Suite-Navigationsziele.
 * Kapselt den internen SuiteTargetCatalog, damit es keine zweite Zielliste
 * gibt. Consumer prüfen zuerst die native App-Aktivierung, dann
 * class_exists(Contract::class), dann Contract::supports('1.0'); ohne
 * installierte App ist der Katalog kontrolliert leer (fail-closed).
 */
final class SuiteCatalogProvider {
    public function __construct(private SuiteTargetCatalog $catalog) {}

    /** @return list<array{app:string,route:string,label:string}> */
    public function forSuite(string $suite): array {
        return $this->catalog->forSuite($suite);
    }

    /** @return array{flz:list<string>,br:list<string>,ds:list<string>} */
    public function menuAppIdsBySuite(): array {
        return $this->catalog->menuAppIdsBySuite();
    }

    /** @return array{flz:list<string>,br:list<string>,ds:list<string>} */
    public function keysBySuite(): array {
        return $this->catalog->keysBySuite();
    }

    /** @return list<array{key:string,suite:string,app:string,label:string,kind:string}> */
    public function adminDefinitions(): array {
        return $this->catalog->adminDefinitions();
    }
}
