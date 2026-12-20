<?php

declare(strict_types=1);

namespace {
    use OCA\OrgSuite\Catalog\FlzProductCatalog;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\assertThrows;

$catalog = new FlzProductCatalog();
assertSameValue(1, $catalog->version(), 'Katalogversion muss 1 sein.');
assertSameValue(
    ['orgsuite', 'flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flzibf', 'flz_organization', 'flz_permission_matrix', 'flz_data_protection'],
    array_column($catalog->entries(), 'id'),
    'Katalogeinträge müssen vollständig geladen werden.'
);
assertSameValue(
    ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flzibf', 'flz_organization', 'flz_permission_matrix', 'flz_data_protection'],
    array_column($catalog->products(), 'id'),
    'Produktliste muss nach Katalogreihenfolge sortiert sein.'
);
assertSameValue(
    ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flzbqplanung', 'flz_akut', 'flzibf'],
    array_column($catalog->menuProducts('flz'), 'id'),
    'FLZ-Menüprodukte: alle FLZ-Produkte außer flz_organization (admin-only, menü-frei) und außer den Governance-Apps der Datenschutz-Suite.'
);
assertSameValue(
    ['flz_permission_matrix', 'flz_data_protection'],
    array_column($catalog->menuProducts('ds'), 'id'),
    'DS-Menüprodukte: Berechtigungsmatrix und Datenschutz-App bilden die Datenschutz-Suite.'
);
assertSameValue(
    ['orgsuite', 'flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flz_akut', 'flz_organization', 'flz_permission_matrix', 'flz_data_protection'],
    $catalog->fullSuiteAppIds(),
    'Full-Suite-Liste muss Infrastruktur zuerst und flzbqplanung ausgeschlossen führen.'
);
assertSameValue(['orgsuite', 'flzrecruitment'], $catalog->productBundleAppIds('flzrecruitment'), 'Produktbundle muss Infrastruktur plus Produkt enthalten.');
assertSameValue(
    ['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment', 'flz_akut', 'flz_organization'],
    array_column($catalog->bundleProducts(), 'id'),
    'Produktbundle-Liste muss alle freigegebenen Produkte enthalten.'
);
assertThrows(static fn() => $catalog->productBundleAppIds('flzbqplanung'), InvalidArgumentException::class, 'flzbqplanung darf vor der Releasefreigabe kein Produktbundle besitzen.');
assertSameValue('flzcalendar.page.index', $catalog->product('flzcalendar')['route'], 'Produktabfrage muss den Katalogeintrag liefern.');
assertThrows(static fn() => $catalog->product('unbekannt'), InvalidArgumentException::class, 'Unbekannte Produkte müssen abgelehnt werden.');
foreach ($catalog->products() as $catalogProduct) {
    if (!preg_match('/^[a-z0-9_]+\.[a-z0-9_]+\.[a-z0-9_]+$/', (string)$catalogProduct['route'])) {
        throw new RuntimeException('Katalogroute muss app.controller.action in Punktnotation sein (linkToRoute mit # liefert leere href): ' . $catalogProduct['id'] . ' => ' . $catalogProduct['route']);
    }
}

// definition(): Datei nicht verfügbar
assertThrows(static fn() => (new FlzProductCatalog('/nicht/vorhanden.json'))->entries(), UnexpectedValueException::class, 'Fehlende Katalogdatei muss eine Ausnahme werfen.');

// definition(): ungültiges JSON und fehlende Wurzel
$tmp = tempnam(sys_get_temp_dir(), 'catalog');
file_put_contents($tmp, '{ungültig');
assertThrows(static fn() => (new FlzProductCatalog($tmp))->entries(), UnexpectedValueException::class, 'Ungültiges JSON muss eine Ausnahme werfen.');
file_put_contents($tmp, '"nur ein string"');
assertThrows(static fn() => (new FlzProductCatalog($tmp))->entries(), UnexpectedValueException::class, 'Eine nicht-objektartige Wurzel muss abgelehnt werden.');
unlink($tmp);

// validate(): Strukturfehler
$baseEntry = ['id' => 'x', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true];
$base = ['version' => 1, 'entries' => [
    ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true],
]];
assertSameValue(1, FlzProductCatalog::validate($base)['version'], 'Ein gültiger Minimalkatalog muss validieren.');
assertThrows(static fn() => FlzProductCatalog::validate(['version' => 2, 'entries' => []]), UnexpectedValueException::class, 'Falsche Version muss abgelehnt werden.');
assertThrows(static fn() => FlzProductCatalog::validate(['version' => 1]), UnexpectedValueException::class, 'Fehlende Einträge müssen abgelehnt werden.');
$incomplete = $base;
$incomplete['entries'][] = ['id' => 'x'];
assertThrows(static fn() => FlzProductCatalog::validate($incomplete), UnexpectedValueException::class, 'Unvollständige Einträge müssen abgelehnt werden.');
$dup = $base;
$dup['entries'][] = $base['entries'][0];
assertThrows(static fn() => FlzProductCatalog::validate($dup), UnexpectedValueException::class, 'Doppelte IDs müssen abgelehnt werden.');
$badFlag = $base;
$badFlag['entries'][] = array_merge($baseEntry, ['id' => 'x', 'fullSuiteBundle' => 'ja']);
assertThrows(static fn() => FlzProductCatalog::validate($badFlag), UnexpectedValueException::class, 'Nicht-boolesche Flags müssen abgelehnt werden.');
$infraNav = $base;
$infraNav['entries'][] = array_merge($baseEntry, ['id' => 'x', 'menu' => true]);
assertThrows(static fn() => FlzProductCatalog::validate($infraNav), UnexpectedValueException::class, 'Infrastruktur darf keine Fachnavigation definieren.');
$product = ['id' => 'flztest', 'kind' => 'product', 'suite' => 'flz', 'order' => 10, 'route' => 'flztest.page.index', 'productLabel' => 'Test', 'navigationLabel' => 'Test', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true];
$badRoute = $base;
$badRoute['entries'][] = array_merge($product, ['route' => 'andere.page.index']);
assertThrows(static fn() => FlzProductCatalog::validate($badRoute), UnexpectedValueException::class, 'Produktrouten müssen mit der App-ID beginnen.');
$hashRoute = $base;
$hashRoute['entries'][] = array_merge($product, ['route' => 'flztest.page#index']);
assertThrows(static fn() => FlzProductCatalog::validate($hashRoute), UnexpectedValueException::class, 'Produktrouten in #-Notation müssen abgelehnt werden (linkToRoute erwartet app.controller.action).');
$unknownKind = $base;
$unknownKind['entries'][] = array_merge($product, ['kind' => 'spezial']);
assertThrows(static fn() => FlzProductCatalog::validate($unknownKind), UnexpectedValueException::class, 'Unbekannte Produktarten müssen abgelehnt werden.');
$missingInfra = ['version' => 1, 'entries' => [$product]];
assertThrows(static fn() => FlzProductCatalog::validate($missingInfra), UnexpectedValueException::class, 'Verbindliche Infrastruktur darf nicht fehlen.');
$misclassified = $base;
$misclassified['entries'][0] = array_merge($product, ['id' => 'orgsuite', 'route' => 'orgsuite.page.index']);
assertThrows(static fn() => FlzProductCatalog::validate($misclassified), UnexpectedValueException::class, 'Falsch klassifizierte Infrastruktur muss abgelehnt werden.');
$menuOrder = $base;
$menuOrder['entries'][] = $product;
$menuOrder['entries'][] = array_merge($product, ['id' => 'flztest2', 'route' => 'flztest2.page.index']);
assertThrows(static fn() => FlzProductCatalog::validate($menuOrder), UnexpectedValueException::class, 'Doppelte Menüreihenfolgen müssen abgelehnt werden.');

// infrastructureFor(): Sortierung mit mehreren Nicht-Pflicht-Infrastrukturen
$extraInfra = $base;
$extraInfra['entries'][] = array_merge($baseEntry, ['id' => 'zzzinfra']);
$extraInfra['entries'][] = array_merge($baseEntry, ['id' => 'aaainfra']);
$extraInfra['entries'][] = $product;
$tmpInfra = tempnam(sys_get_temp_dir(), 'catalog');
file_put_contents($tmpInfra, json_encode($extraInfra, JSON_THROW_ON_ERROR));
try {
    $extraCatalog = new FlzProductCatalog($tmpInfra);
    assertSameValue(['orgsuite', 'aaainfra', 'zzzinfra', 'flztest'], $extraCatalog->fullSuiteAppIds(), 'Pflicht-Infrastruktur muss zuerst, weitere Infrastruktur danach sortiert werden.');
    assertSameValue(['orgsuite', 'aaainfra', 'zzzinfra', 'flztest'], $extraCatalog->productBundleAppIds('flztest'), 'Produktbundle-Sortierung muss Pflicht-Infrastruktur zuerst führen.');
} finally {
    unlink($tmpInfra);
}

// websiteFor(): Accessor für Website-URLs
assertSameValue('https://simonbeyer.de/filzmann/', $catalog->websiteFor('flzcalendar'), 'websiteFor muss die Website-URL für FLZ-Produkte liefern.');
assertSameValue(null, $catalog->websiteFor('orgsuite'), 'websiteFor muss null für Infrastruktur-Einträge liefern.');
assertSameValue(null, $catalog->websiteFor('unbekannt'), 'websiteFor muss null für unbekannte AppIds liefern.');

// validate(): Website-Feld Validierung
$baseWithWebsite = ['version' => 1, 'entries' => [
    ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
    ['id' => 'flztest', 'kind' => 'product', 'suite' => 'flz', 'order' => 10, 'route' => 'flztest.page.index', 'productLabel' => 'Test', 'navigationLabel' => 'Test', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => 'https://simonbeyer.de/filzmann/'],
]];
assertSameValue(1, FlzProductCatalog::validate($baseWithWebsite)['version'], 'Gültiger Katalog mit website-Feldern muss validieren.');

// Fehlende website-Felder sind erlaubt (additiv optional)
$baseWithoutWebsite = $base;
$baseWithoutWebsite['entries'][] = array_merge($product, ['id' => 'flztest2', 'route' => 'flztest2.page.index']);
assertSameValue(1, FlzProductCatalog::validate($baseWithoutWebsite)['version'], 'Katalog ohne website-Felder muss weiterhin validieren (additiv).');

// Infrastruktur mit Website-URL muss abgelehnt werden
$infraWithWebsite = $base;
$infraWithWebsite['entries'][0] = array_merge($infraWithWebsite['entries'][0], ['website' => 'https://example.com']);
assertThrows(static fn() => FlzProductCatalog::validate($infraWithWebsite), UnexpectedValueException::class, 'Infrastruktur mit Website-URL muss abgelehnt werden.');

// Produkt mit ungültiger Website-URL (HTTP) muss abgelehnt werden
$productBadScheme = $base;
$productBadScheme['entries'][] = array_merge($product, ['id' => 'flztest3', 'route' => 'flztest3.page.index', 'website' => 'http://example.com']);
assertThrows(static fn() => FlzProductCatalog::validate($productBadScheme), UnexpectedValueException::class, 'Produkt mit HTTP-Website-URL muss abgelehnt werden.');

// Produkt mit ungültiger Website-URL (kein Host) muss abgelehnt werden
$productBadHost = $base;
$productBadHost['entries'][] = array_merge($product, ['id' => 'flztest4', 'route' => 'flztest4.page.index', 'website' => 'https://']);
assertThrows(static fn() => FlzProductCatalog::validate($productBadHost), UnexpectedValueException::class, 'Produkt mit ungültiger Website-URL (kein Host) muss abgelehnt werden.');

// Produkt mit Zugangsdaten in URL muss abgelehnt werden
$productWithCreds = $base;
$productWithCreds['entries'][] = array_merge($product, ['id' => 'flztest5', 'route' => 'flztest5.page.index', 'website' => 'https://user:pass@example.com']);
$exception = assertThrows(static fn() => FlzProductCatalog::validate($productWithCreds), UnexpectedValueException::class, 'Produkt mit Zugangsdaten in Website-URL muss abgelehnt werden.');
assertSameValue(true, str_contains($exception->getMessage(), 'Zugangsdaten'), 'Exception-Message muss "Zugangsdaten" enthalten (Zeile 188).');

// websiteFor() mit ungültiger URL im Katalog Muss Ausnahme bei Lazy-Validierung werfen (analog Zeile 43: ->entries() löst Lazy-Load/Validierung aus)
$tmpBadWebsite = tempnam(sys_get_temp_dir(), 'catalog');
file_put_contents($tmpBadWebsite, json_encode([
    'version' => 1,
    'entries' => [
        ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
        ['id' => 'flzbad', 'kind' => 'product', 'suite' => 'flz', 'order' => 99, 'route' => 'flzbad.page.index', 'productLabel' => 'Bad', 'navigationLabel' => 'Bad', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => 'http://insecure.com'],
    ],
], JSON_THROW_ON_ERROR));
try {
    assertThrows(static fn() => (new FlzProductCatalog($tmpBadWebsite))->entries(), UnexpectedValueException::class, 'Katalog mit ungültiger Website-URL muss bei Lazy-Validierung abgelehnt werden.');
} finally {
    unlink($tmpBadWebsite);
}

// websiteFor() mit gültiger URL im Katalog
$tmpGoodWebsite = tempnam(sys_get_temp_dir(), 'catalog');
file_put_contents($tmpGoodWebsite, json_encode([
    'version' => 1,
    'entries' => [
        ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
        ['id' => 'flzgood', 'kind' => 'product', 'suite' => 'flz', 'order' => 99, 'route' => 'flzgood.page.index', 'productLabel' => 'Good', 'navigationLabel' => 'Good', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => 'https://simonbeyer.de/filzmann/products/good'],
    ],
], JSON_THROW_ON_ERROR));
try {
    $goodCatalog = new FlzProductCatalog($tmpGoodWebsite);
    assertSameValue('https://simonbeyer.de/filzmann/products/good', $goodCatalog->websiteFor('flzgood'), 'websiteFor muss gültige Produkt-Deep-Links liefern.');
} finally {
    unlink($tmpGoodWebsite);
}

// websiteFor() mit Produkt das website=null hat
$tmpNullWebsite = tempnam(sys_get_temp_dir(), 'catalog');
file_put_contents($tmpNullWebsite, json_encode([
    'version' => 1,
    'entries' => [
        ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
        ['id' => 'flznull', 'kind' => 'product', 'suite' => 'flz', 'order' => 99, 'route' => 'flznull.page.index', 'productLabel' => 'Null', 'navigationLabel' => 'Null', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
    ],
], JSON_THROW_ON_ERROR));
try {
    $nullCatalog = new FlzProductCatalog($tmpNullWebsite);
    assertSameValue(null, $nullCatalog->websiteFor('flznull'), 'websiteFor muss null für Produkt mit website=null liefern.');
} finally {
    unlink($tmpNullWebsite);
}

// websiteFor() mit ungültiger HTTP-URL (kein HTTPS) im Produkt
// Wir setzen den Catalog direkt ohne Validierung, um die websiteFor()-Validierung zu testen
$reflectionClass = new \ReflectionClass(FlzProductCatalog::class);
$httpCatalog = $reflectionClass->newInstance();
$catalogProperty = $reflectionClass->getProperty('catalog');
$catalogProperty->setAccessible(true);
$catalogProperty->setValue($httpCatalog, [
    'version' => 1,
    'entries' => [
        ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
        ['id' => 'flzhttp', 'kind' => 'product', 'suite' => 'flz', 'order' => 99, 'route' => 'flzhttp.page.index', 'productLabel' => 'HTTP', 'navigationLabel' => 'HTTP', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => 'http://insecure.example'],
    ],
]);
assertThrows(static fn() => $httpCatalog->websiteFor('flzhttp'), InvalidArgumentException::class, 'websiteFor mit HTTP-URL muss InvalidArgumentException werfen.');

// websiteFor() mit Zugangsdaten in der URL
$reflectionClass = new \ReflectionClass(FlzProductCatalog::class);
$credsCatalog = $reflectionClass->newInstance();
$catalogProperty = $reflectionClass->getProperty('catalog');
$catalogProperty->setAccessible(true);
$catalogProperty->setValue($credsCatalog, [
    'version' => 1,
    'entries' => [
        ['id' => 'orgsuite', 'kind' => 'infrastructure', 'suite' => null, 'order' => null, 'route' => null, 'productLabel' => null, 'navigationLabel' => null, 'standalone' => false, 'menu' => false, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => null],
        ['id' => 'flzcreds', 'kind' => 'product', 'suite' => 'flz', 'order' => 99, 'route' => 'flzcreds.page.index', 'productLabel' => 'Creds', 'navigationLabel' => 'Creds', 'standalone' => true, 'menu' => true, 'fullSuiteBundle' => true, 'productBundle' => true, 'website' => 'https://user:pass@example.com'],
    ],
]);
assertThrows(static fn() => $credsCatalog->websiteFor('flzcreds'), InvalidArgumentException::class, 'websiteFor mit Zugangsdaten in URL muss InvalidArgumentException werfen.');

// validate() mit Zugangsdaten in URL (existiert bereits, aber zur Vollständigkeit der Coverage)
$productWithCredsInValidate = array_merge($product, ['id' => 'flzvalcreds', 'route' => 'flzvalcreds.page.index', 'website' => 'https://user:pass@example.com']);
$exception = assertThrows(
    static fn() => FlzProductCatalog::validate(['version' => 1, 'entries' => [
        $base['entries'][0],
        $productWithCredsInValidate,
    ]]),
    UnexpectedValueException::class,
    'validate mit Zugangsdaten in URL muss UnexpectedValueException werfen.'
);
assertSameValue(true, str_contains($exception->getMessage(), 'Zugangsdaten'), 'Exception-Message muss "Zugangsdaten" enthalten (Zeile 188).');

echo 'FlzProductCatalogContractTest: OK' . PHP_EOL;

}
