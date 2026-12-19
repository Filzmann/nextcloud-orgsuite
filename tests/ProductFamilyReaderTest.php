<?php

declare(strict_types=1);

namespace {
    use OCA\OrgSuite\Service\ProductFamilyReader;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\fakeCapabilitiesManager;
    use function OCA\OrgSuite\Tests\Support\productFamilyCapabilities;

    // Alle Fixtures gruppiert nach Familie, nach order sortiert, menu=false ausgeschlossen.
    $reader = new ProductFamilyReader(fakeCapabilitiesManager(productFamilyCapabilities()));
    $targets = $reader->menuTargetsByFamily();
    assertSameValue(
        ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        array_column($targets['flz'], 'app'),
        'FLZ-Menüziele müssen aus den ProductFamily-Capabilities kommen (menu=falseApps ausgeschlossen, nach order sortiert).',
    );
    assertSameValue(['brtop', 'brstunden', 'brsprechstundenbuch'], array_column($targets['br'], 'app'), 'BR-Menüziele kommen aus den BR-App-Capabilities.');
    assertSameValue(['flz_permission_matrix', 'flz_data_protection'], array_column($targets['ds'], 'app'), 'DS-Menüziele kommen aus den DS-App-Capabilities.');
    assertSameValue('flzcalendar.page.index', $targets['flz'][0]['route'], 'Die Route muss aus der App-Deklaration stammen.');
    assertSameValue('Kalender', $targets['flz'][0]['label'], 'Das Label muss aus der App-Deklaration stammen.');

    // Defensive Validierung: ungültige Einträge werden ignoriert, gültige bleiben.
    $mixed = productFamilyCapabilities();
    $mixed['evil-app'] = ['product_family' => ['family' => 'flz', 'navigationLabel' => 'Böse', 'order' => 1, 'route' => 'evil; DROP TABLE', 'menu' => true]];
    $mixed['bad-family'] = ['product_family' => ['family' => 'x', 'navigationLabel' => 'X', 'order' => 1, 'route' => 'x.y.z', 'menu' => true]];
    $mixed['bad-menu'] = ['product_family' => ['family' => 'flz', 'navigationLabel' => 'X', 'order' => 1, 'route' => 'x.y.z', 'menu' => 'yes']];
    $mixed['no-family'] = ['other' => []];
    $mixed['non-array-payload'] = 'kaputt';
    $mixed['flzcalendar']['product_family']['order'] = 'früh';
    $reader = new ProductFamilyReader(fakeCapabilitiesManager($mixed));
    $targets = $reader->menuTargetsByFamily();
    assertSameValue(
        ['flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        array_column($targets['flz'], 'app'),
        'Ungültige ProductFamily-Einträge dürfen nicht als Menüziele erscheinen (flzcalendar mit ungültiger order fällt heraus).',
    );

    // Fail-closed: CapabilitiesManager wirft -> leere Ziele.
    $throwing = new class extends \OC\CapabilitiesManager {
        public function getCapabilities(bool $public = false, bool $initialState = false): array { throw new \RuntimeException('kaputt'); }
    };
    $reader = new ProductFamilyReader($throwing);
    assertSameValue(['flz' => [], 'br' => [], 'ds' => []], $reader->menuTargetsByFamily(), 'Ein fehlerhafter CapabilitiesManager muss fail-closed leere Ziele liefern.');

    // Null-Manager (kein DI) -> leere Ziele.
    $reader = new ProductFamilyReader(null);
    assertSameValue(['flz' => [], 'br' => [], 'ds' => []], $reader->menuTargetsByFamily(), 'Ohne CapabilitiesManager dürfen keine Ziele erfunden werden.');

    // Versionshandshake (FR-02): deklarierte unterstützte Version (1.0) wird akzeptiert,
    // deklarierte nicht unterstützte Versionen werden fail-closed verworfen,
    // fehlende Version bleibt als Legacy-V1-Eintrag erhalten.
    $versioned = productFamilyCapabilities();
    $versioned['flzcalendar']['product_family']['version'] = '1.0';
    $versioned['flzplaner']['product_family']['version'] = '2.0';
    $versioned['flzurlaub']['product_family']['version'] = '0.9';
    $versioned['flzrooms']['product_family']['version'] = 42;
    $targets = (new ProductFamilyReader(fakeCapabilitiesManager($versioned)))->menuTargetsByFamily();
    assertSameValue(
        ['flzcalendar', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        array_column($targets['flz'], 'app'),
        'Einträge mit deklarierter, nicht unterstützter Vertragsversion dürfen nicht als Menüziele erscheinen (flzplaner 2.0, flzurlaub 0.9, flzrooms 42 fallen heraus; flzcalendar 1.0 bleibt).',
    );
    assertSameValue(true, ProductFamilyReader::supportsContractVersion('1.0'), 'Version 1.0 muss unterstützt sein.');
    assertSameValue(false, ProductFamilyReader::supportsContractVersion('2.0'), 'Version 2.0 darf nicht unterstützt sein.');
    assertSameValue(false, ProductFamilyReader::supportsContractVersion(''), 'Leere Version darf nicht unterstützt sein.');

    echo "OrgSuite product family reader tests passed\n";
}
