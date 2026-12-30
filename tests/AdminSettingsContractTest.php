<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$info = file_get_contents($root . '/appinfo/info.xml');
$routes = file_get_contents($root . '/appinfo/routes.php');
$setting = file_get_contents($root . '/lib/Settings/Admin.php');
$controller = file_get_contents($root . '/lib/Controller/ExternalLinkAdminController.php');
$service = file_get_contents($root . '/lib/Service/ExternalLinkSettingsService.php');
$labelController = file_get_contents($root . '/lib/Controller/SuiteLabelAdminController.php');
$labelService = file_get_contents($root . '/lib/Service/SuiteLabelSettingsService.php');
$iconController = file_get_contents($root . '/lib/Controller/IconController.php');
$iconAdminController = file_get_contents($root . '/lib/Controller/SuiteIconAdminController.php');
$iconUploadService = file_get_contents($root . '/lib/Service/SuiteIconUploadService.php');
$httpSmoke = file_get_contents($root . '/tests/http-smoke.sh');
foreach ([$info, $routes, $setting, $controller, $service, $labelController, $labelService, $iconController, $iconAdminController, $iconUploadService, $httpSmoke] as $source) if ($source === false) throw new RuntimeException('Admin-Vertragsdatei konnte nicht gelesen werden.');

foreach (['<admin>OCA\OrgSuite\Settings\Admin</admin>', '<admin-section>OCA\OrgSuite\Settings\AdminSection</admin-section>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Admin-Registrierung fehlt: {$contract}");
if (!str_contains($info, '<name>Filzmann Hub</name>')) throw new RuntimeException('Die installierbare Infrastruktur-App ist öffentlich nicht eindeutig als Filzmann Hub benannt.');
if (str_contains($info, '<app>')) throw new RuntimeException('Nicht unterstützte App-Abhängigkeit im OrgSuite-Manifest.');
foreach (['external_link_admin#settings', 'external_link_admin#save', '/api/admin/external-links'] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Externe-Link-Adminroute fehlt: {$contract}");
foreach (['suite_label_admin#settings', 'suite_label_admin#save', '/api/admin/suite-label'] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Suite-Bezeichnungs-Adminroute fehlt: {$contract}");
foreach (["new TemplateResponse(Application::APP_ID, 'admin', [", "'organizationAdminUrl' =>"] as $contract) if (!str_contains($setting, $contract)) throw new RuntimeException("Eigenes Admin-Template fehlt: {$contract}");

// Einer Admin-Oberfläche (2026-12-29, Simon): Die Organisationsverwaltung wird im
// Filzmann Hub eingebettet (same-origin iframe), statt eines zweiten Admin-Bereichs.
$adminTemplate = file_get_contents($root . '/templates/admin.php');
if ($adminTemplate === false) throw new RuntimeException('Admin-Template konnte nicht gelesen werden.');
if (!str_contains($adminTemplate, '<iframe') || !str_contains($adminTemplate, 'orgsuite-org-admin-frame') || !str_contains($adminTemplate, '$organizationAdminUrl')) throw new RuntimeException('Das Admin-Template muss die Organisationsverwaltung (flz_organization.admin.index) als iframe einbetten.');
$adminCss = file_get_contents($root . '/css/external-links-admin.css');
if ($adminCss === false || !str_contains($adminCss, '.orgsuite-org-admin-frame')) throw new RuntimeException('Das Admin-CSS muss den iframe-Rahmen (.orgsuite-org-admin-frame) stylen.');
if (!str_contains($setting, 'isEnabledForUser') || !str_contains($setting, "'flz_organization'")) throw new RuntimeException('Der Link zur Organisationsverwaltung muss auf die aktivierte flz_organization-App geprüft werden (sonst leere href bzw. RouteNotFoundException).');
if (str_contains($setting, 'localbase')) throw new RuntimeException('OrgSuite darf nicht mehr das LocalBase-Organisationsformular einbinden.');
foreach (["addScript('orgsuite', 'external-links-admin')", "addStyle('orgsuite', 'external-links-admin')"] as $contract) if (!str_contains($setting, $contract)) throw new RuntimeException("Externe-Link-Adminasset fehlt: {$contract}");
if (!str_contains($setting, "addScript('orgsuite', 'suite-label-admin')")) throw new RuntimeException('Suite-Bezeichnungs-Adminasset fehlt.');
if (str_contains($controller, 'NoAdminRequired') || str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Externe-Link-Adminendpunkte schwächen Nextclouds Schutzattribute ab.');
foreach (['IUserSession', 'IGroupManager', 'isAdmin', 'ExternalLinkSettingsService'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Expliziter Adminschutz fehlt: {$contract}");
foreach (['IAppConfig', 'external_links', 'VERSION', "['flz', 'br', 'ds']", 'https', 'openMode', "'links' =>", "'order' =>"] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("Persistenz- oder Validierungsvertrag fehlt: {$contract}");
if (str_contains($service, 'navigation_order')) throw new RuntimeException('Links und Reihenfolge dürfen nicht über getrennte AppConfig-Schlüssel persistiert werden.');
foreach (['IAppConfig', 'flz_menu_label', 'br_menu_label', 'ds_menu_label', 'MAX_LENGTH'] as $contract) if (!str_contains($labelService, $contract)) throw new RuntimeException("Persistenz- oder Validierungsvertrag der Suite-Bezeichnungen fehlt: {$contract}");
foreach (['icon#show', '/icon/{suite}.svg', "'suite' => 'flz|br|ds'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Icon-Route fehlt: {$contract}");
foreach (['NoAdminRequired', 'NoCSRFRequired', 'NotFoundResponse', 'ETag', 'no-cache', 'SuiteIconService', 'FileDisplayResponse', 'Content-Security-Policy'] as $contract) if (!str_contains($iconController, $contract)) throw new RuntimeException("Icon-Controller-Vertrag fehlt: {$contract}");
foreach (['suite_icon_admin#save', 'suite_icon_admin#delete', '/api/admin/suite-icon', "'verb' => 'POST'", "'verb' => 'DELETE'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Icon-Adminroute fehlt: {$contract}");
if (str_contains($iconAdminController, 'NoAdminRequired') || str_contains($iconAdminController, 'NoCSRFRequired')) throw new RuntimeException('Icon-Adminendpunkte schwächen Nextclouds Schutzattribute ab.');
foreach (['isAdmin', 'getUploadedFile', 'SuiteIconUploadService', 'SuiteAvailabilityService', 'isSuiteAvailable'] as $contract) if (!str_contains($iconAdminController, $contract)) throw new RuntimeException("Icon-Admin-Schutzvertrag fehlt: {$contract}");
foreach (['MAX_BYTES', "'icons'", 'image/svg+xml', 'image/png', 'is_uploaded_file', 'LIBXML_NONET', 'Unbekannte Suite'] as $contract) if (!str_contains($iconUploadService, $contract)) throw new RuntimeException("Icon-Upload-Vertrag fehlt: {$contract}");
if (str_contains($labelController, 'NoAdminRequired') || str_contains($labelController, 'NoCSRFRequired')) throw new RuntimeException('Suite-Bezeichnungs-Endpunkte schwächen Nextclouds Schutzattribute ab.');
foreach (['IUserSession', 'IGroupManager', 'isAdmin', 'SuiteLabelSettingsService', 'SuiteAvailabilityService', 'SuiteIconUploadService', 'assertAvailable', "'suites'"] as $contract) if (!str_contains($labelController, $contract)) throw new RuntimeException("Expliziter Schutz der Suite-Bezeichnung fehlt: {$contract}");
if (str_contains($httpSmoke, 'random_bytes') || !str_contains($httpSmoke, 'OC_PASS="$nonadmin"')) throw new RuntimeException('Das lokale OrgSuite-Testkonto verwendet nicht Benutzername = Passwort.');

echo "AdminSettingsContractTest: OK\n";
