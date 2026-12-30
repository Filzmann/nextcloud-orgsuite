<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$info = file_get_contents($root . '/appinfo/info.xml');
$routes = file_get_contents($root . '/appinfo/routes.php');
$listener = file_get_contents($root . '/lib/Listener/NavigationListener.php');
$controller = file_get_contents($root . '/lib/Controller/EntryController.php');
$visibility = file_get_contents($root . '/lib/Service/SuiteVisibility.php');
$targetCatalog = file_get_contents($root . '/lib/Service/SuiteTargetCatalog.php');
$publicContract = file_get_contents($root . '/lib/PublicApi/V1/Contract.php');
$publicProvider = file_get_contents($root . '/lib/PublicApi/V1/SuiteCatalogProvider.php');

foreach ([$info, $routes, $listener, $controller, $targetCatalog, $publicContract, $publicProvider] as $source) {
    if ($source === false) {
        throw new RuntimeException('OrgSuite-Vertragsdatei konnte nicht gelesen werden.');
    }
}
if (str_contains($info, '<navigations>')) {
    throw new RuntimeException('Suite-Einstiege muessen benutzerbezogen registriert werden.');
}
foreach (["'entry#flz'", "'entry#br'", "'entry#ds'"] as $contract) {
    if (!str_contains($routes, $contract)) {
        throw new RuntimeException("Suite-Route fehlt: {$contract}");
    }
}
foreach (['SuiteVisibility', "'id' => Application::APP_ID . '-' . \$suite", "'name' => \$name"] as $contract) {
    if (!str_contains($listener, $contract)) {
        throw new RuntimeException("Navigationsvertrag fehlt: {$contract}");
    }
}
foreach (['NoAdminRequired', 'NoCSRFRequired', 'RedirectResponse', 'NotFoundResponse', 'SuiteVisibility'] as $contract) {
    if (!str_contains($controller, $contract)) {
        throw new RuntimeException("Weiterleitungsvertrag fehlt: {$contract}");
    }
}
foreach ([$visibility] as $consumer) {
    if (!str_contains($consumer, 'isEnabledForUser') || !str_contains($consumer, 'SuiteCatalogProvider') || !str_contains($consumer, 'forSuite')) {
        throw new RuntimeException('Interne Suite-Ziele werden nicht durchgängig über den öffentlichen V1-Katalog (SuiteCatalogProvider) konsumiert.');
    }
    if (str_contains($consumer, 'Service\\SuiteTargetCatalog')) {
        throw new RuntimeException('Consumer dürfen den internen SuiteTargetCatalog nicht direkt verwenden.');
    }
}
foreach (["APP_ID = 'orgsuite'", "VERSION = '1.0'", 'function supports'] as $contract) {
    if (!str_contains($publicContract, $contract)) {
        throw new RuntimeException("Öffentlicher Vertrags-Handshake fehlt: {$contract}");
    }
}
foreach (['SuiteTargetCatalog', 'forSuite', 'menuAppIdsBySuite'] as $contract) {
    if (!str_contains($publicProvider, $contract)) {
        throw new RuntimeException("Öffentlicher Katalog-Provider fehlt: {$contract}");
    }
}
foreach (['ProductFamilyReader', 'menuTargetsByFamily'] as $catalogContract) {
    if (!str_contains($targetCatalog, $catalogContract)) throw new RuntimeException("ProductFamily-V1-Quelle fehlt in der gemeinsamen Zielprojektion: {$catalogContract}");
}
foreach (['flzcalendar', 'flzplaner', 'flzurlaub', 'flzrooms', 'flzrecruitment'] as $appId) {
    if (str_contains($listener, "'{$appId}'") || str_contains($controller, "'app' => '{$appId}'")) {
        throw new RuntimeException("FLZ-Produkt bleibt außerhalb des Katalogs festgeschrieben: {$appId}");
    }
}

echo "OrgSuite navigation contract passed\n";
