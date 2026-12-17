<?php

declare(strict_types=1);

namespace {
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $targets = new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader(), new \OCA\OrgSuite\Tests\Support\FakeL10N());

    assertSameValue(
        ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flz_kapazitaet'],
        array_column($targets->forSuite('flz'), 'app'),
        'FLZ-Ziele müssen aus dem kanonischen Produktkatalog plus expliziten LocalBase-freien Extras stammen (ohne die Governance-Apps der Datenschutz-Suite).',
    );
    assertSameValue(
        ['flz_permission_matrix', 'flz_data_protection'],
        array_column($targets->forSuite('ds'), 'app'),
        'DS-Ziele müssen die Governance-Apps Berechtigungsmatrix und Datenschutz-App aus dem Katalog liefern.',
    );
    assertSameValue(
        ['brtop', 'brstunden', 'brsprechstundenbuch'],
        array_column($targets->forSuite('br'), 'app'),
        'BR-Ziele müssen aus genau einem lokalen Zielkatalog stammen.',
    );
    assertSameValue([], $targets->forSuite('unknown'), 'Eine unbekannte Suite darf keine internen Ziele erhalten.');
    assertSameValue(
        ['flz' => ['app:flzcalendar', 'app:flzplaner', 'app:flzurlaub', 'app:flzrooms', 'app:flzrecruitment', 'app:flzbqplanung', 'app:flz_akut', 'app:flz_kapazitaet'], 'br' => ['app:brtop', 'app:brstunden', 'app:brsprechstundenbuch'], 'ds' => ['app:flz_permission_matrix', 'app:flz_data_protection']],
        $targets->keysBySuite(),
        'Die administrierbaren Sortierschlüssel müssen stabil aus den Zieldefinitionen entstehen.',
    );
    assertSameValue(
        ['key' => 'app:flzcalendar', 'suite' => 'flz', 'app' => 'flzcalendar', 'label' => 'Kalender', 'kind' => 'internal'],
        $targets->adminDefinitions()[0] ?? null,
        'Der Adminbereich erhält sichere, abgeleitete interne Zielmetadaten.',
    );

    $missing = new SuiteTargetCatalog(\OCA\OrgSuite\Tests\Support\fakeProductFamilyReader([]), new \OCA\OrgSuite\Tests\Support\FakeL10N());
    assertSameValue([], $missing->forSuite('flz'), 'Ohne ProductFamily-Capabilities darf keine FLZ-Ziele erfinden.');
    assertSameValue([], $missing->forSuite('ds'), 'Ohne ProductFamily-Capabilities darf keine DS-Ziele erfinden.');
    assertSameValue([], $missing->forSuite('br'), 'Ohne ProductFamily-Capabilities darf keine BR-Ziele erfinden.');

    echo "OrgSuite suite target catalog tests passed\n";
}
