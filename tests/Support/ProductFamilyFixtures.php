<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Tests\Support;

use OC\CapabilitiesManager;
use OCA\OrgSuite\Service\ProductFamilyReader;

/**
 * Synthetische ProductFamily-V1-Capabilities aller FLZ-/BR-/DS-Apps (Spiegel des
 * Produktkatalogs), damit Tests den Capability-basierten Menüaufbau prüfen.
 * @return array<string, array{product_family: array{family: string, navigationLabel: string, order: int, route: string, menu: bool}}> */
function productFamilyCapabilities(): array {
    $entry = static fn(string $family, string $label, int $order, string $route, bool $menu = true): array => [
        'product_family' => ['family' => $family, 'navigationLabel' => $label, 'order' => $order, 'route' => $route, 'menu' => $menu],
    ];
    return [
        'flzcalendar' => $entry('flz', 'Kalender', 80, 'flzcalendar.page.index'),
        'flzplaner' => $entry('flz', 'Assistenzplanung', 81, 'flzplaner.page.index'),
        'flzurlaub' => $entry('flz', 'Urlaub', 82, 'flzurlaub.page.index'),
        'flzrooms' => $entry('flz', 'Räume', 83, 'flzrooms.page.index'),
        'flzrecruitment' => $entry('flz', 'Recruitment', 84, 'flzrecruitment.page.index'),
        'flzbqplanung' => $entry('flz', 'BQ-Planer', 85, 'flzbqplanung.page.index'),
        'flz_akut' => $entry('flz', 'Akut', 86, 'flz_akut.page.index'),
        'flz_kapazitaet' => $entry('flz', 'Kapazität', 95, 'flz_kapazitaet.page.index'),
        'flz_organization' => $entry('flz', 'Organisation', 90, 'flz_organization.admin.index', false),
        'flz_dpa' => $entry('flz', 'DPA-Fallsteuerung', 96, 'flz_dpa.page.index', false),
        'flz_prognose' => $entry('flz', 'Personalbedarfsprognose', 97, 'flz_prognose.page.index', false),
        'flz_berichte' => $entry('flz', 'Aggregierte Berichte', 98, 'flz_berichte.page.index', false),
        'flz_permission_matrix' => $entry('ds', 'Berechtigungen', 91, 'flz_permission_matrix.page.index'),
        'flz_data_protection' => $entry('ds', 'Datenschutz', 92, 'flz_data_protection.page.index'),
        'brtop' => $entry('br', 'Sitzungen', 10, 'brtop.page.index'),
        'brstunden' => $entry('br', 'Stunden', 20, 'brstunden.page.index'),
        'brsprechstundenbuch' => $entry('br', 'Sprechstunden', 30, 'brsprechstundenbuch.page.index'),
    ];
}

function fakeCapabilitiesManager(array $capabilities): CapabilitiesManager {
    return new class($capabilities) extends CapabilitiesManager {
        public function __construct(private array $capabilities) {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return $this->capabilities; }
    };
}

function fakeProductFamilyReader(?array $capabilities = null): ProductFamilyReader {
    return new ProductFamilyReader(fakeCapabilitiesManager($capabilities ?? productFamilyCapabilities()));
}
