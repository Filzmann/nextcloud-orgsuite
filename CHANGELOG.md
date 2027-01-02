# Changelog

## Unreleased

- Berechtigungsmatrix right-change durchgereicht (2026-12-31): `OrgSuitePermissionChangeHandler` (V1, `DetailedPermissionChangeHandler`) macht die beiden Suite-Zeilen (`suite_menu_all`, `suite_preview`) schreibbar, schreibt aber nicht lokal, sondern über den V1-Vertrag `OCA\FlzOrganization\PublicApi\V1\AuthorizationChangeService` (grant/revokePeerGroup) in die kanonische Wahrheit in flz_organization. Neue `OrganizationAuthorizationGateway` (optional, fail-closed); `SuitePermissionOverrideService` entfällt. `PreviewAccess` und `PermissionProvider` lesen die Scope-Gruppen (`suite.menu`, `suite.preview`) aus flz_organization. 1 neuer l10n-Schlüssel. Tests: `tests/PermissionChangeHandlerTest.php` (Gateway-Fake), Navigation-/Preview-Fixtures angepasst — PHP-/JS-Suite grün.

- Icon-Anzeige im Hub-Backend begrenzt (2026-12-29, Simon): `.orgsuite-icon-preview` (Suite-Icon-Vorschau) ist jetzt auf max. 64 × 64 px begrenzt — zuvor renderte das Vorschau-`img` in natürlicher Größe und konnte die Admin-Seite sprengen. Versions-Bump 0.4.0-rc.2 → 0.4.0-rc.3 (CSS). Tests: `php tests/run.php`, `node tests/run-js.mjs` grün.

- Eine Admin-Oberfläche (2026-12-29, Simon: „Hub, OrgSuite und Organisation im Admin zusammenführen“): Der Filzmann Hub bettet die Organisationsverwaltung (flz_organization.admin.index) jetzt same-origin als iframe direkt in die Hub-Adminseite ein (Fallback-Link bleibt); damit gibt es bei aktiver Suite nur noch einen Admin-Bereich statt separater Einträge. flz_organization registriert dazu kein eigenes `<settings>`-Section mehr. Versions-Bump 0.4.0-rc.1 → 0.4.0-rc.2 (CSS-Änderung). Test: AdminSettingsContractTest (iframe + .orgsuite-org-admin-frame im Template/CSS); `php tests/run.php`, `node tests/run-js.mjs` grün.

- OrgSuite filtert Einstiege, Quermenüs und Weiterleitungen nach den von den
  Fachapps gemeldeten Zugriffsrechten. Die neue Berechtigungsvorschau im
  Kontomenü zeigt Menüs und aufklappbare Bereiche mit deaktivierten Aktionen.
  Sie ist für Datenschutzbeauftragte und bei unbesetzter Gruppe für native
  Admins verfügbar. Vor dem Update die Fachapps mit Sichtanbieter installieren.
- Endlosrekursion beim Laden der Nextcloud-Capabilities behoben. OrgSuite
  ermittelt die Menüziele für FLZ, BR und Datenschutz in einer gemeinsamen
  Abfrage und überspringt dabei den erneuten Aufruf des eigenen Menüproviders.
- MKT-SUITE-02: Governance-Apps im kanonischen FLZ-Produktkatalog ergänzt — flz_organization (Reihenfolge 90, admin-only/menü-frei, Route `flz_organization.admin#index`), flz_permission_matrix (91), flz_data_protection (92); `fullSuiteBundle` für alle drei, `productBundle` nur für flz_organization. Parent-Markenvertrag, Katalogvertrag und Standalone-Vertrag grün; Vertrags-/Navigationstests aktualisiert.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in summary/description; l10n-Kataloge synchronisiert.
- App-Icons der OrgSuite werden aus der jeweiligen Organisation bzw. dem jeweiligen
  Gremium abgeleitet: FLZ- und BR-Navigationseintrag sowie das Admin-Abschnittsicon
  werden dynamisch als SVG unter `GET /apps/orgsuite/icon/{suite}.svg` gerendert
  (`IconController`, `SuiteIconService`, `SuiteMonogramService`). Monogramm der
  konfigurierten Suite-Bezeichnung (Anfangsbuchstaben ohne Rechtsformzusätze, max. drei
  Buchstaben; „Ambulante Dienste“/„ambulante dienste e.V.“ → „AD“); ohne individuelle
  Bezeichnung Fallback „FLZ“ bzw. „BR“. Die BR-Menübezeichnung (`br_menu_label`, Default
  „BR“) ist analog zur FLZ-Menübezeichnung im Adminbereich konfigurierbar, damit die
  BR-Suite für andere Gremien öffnen kann (z. B. „Personalrat“ → Icon „P"); Navigation
  und Quermenü folgen der Bezeichnung. ETag-Revalidierung (`private, no-cache`), damit
  Namensänderungen sofort greifen; unbekannte Suites → 404. Tests:
  `tests/SuiteMonogramServiceTest.php`, `tests/SuiteIconServiceTest.php`,
  `tests/IconControllerTest.php`, angepasste Label-/Navigations-/Admin-Tests und
  JS-Smoke. Vertrag in `docs/architecture.md`.

- Eigenes Icon pro Suite hochladbar: Admin-Bereich „App-Icons“
  (`POST/DELETE /api/admin/suite-icon`, `SuiteIconAdminController`,
  `SuiteIconUploadService`). Ablage in der app-eigenen AppData `icons/{suite}.{svg|png}`;
  nur SVG/PNG bis 256 KB, SVG strikt sanitär validiert (kein DOCTYPE/Skript/
  externe Referenzen) und mit CSP `default-src 'none'` ausgeliefert. Upload
  ersetzt das Monogramm-Icon derselben Suite am selben `icon.show`-Endpunkt;
  Entfernen stellt das Monogramm wieder her.
- Suite-Einstellungen (Bezeichnung + Icon) sind nur sichtbar, wenn mindestens
  eine Katalog-App der Suite installiert ist (`SuiteAvailabilityService`);
  `settings()` meldet `suites.{available,customIcon,iconUrl}`, die Admin-UI
  blendet nicht verfügbare Suites aus und sendet sie nicht mit. Serverseitig
  lehnen Label-`save` und Icon-Upload/Delete nicht verfügbare Suites mit 400 ab.
  Tests: `tests/SuiteAvailabilityServiceTest.php`, `tests/SuiteIconUploadServiceTest.php`,
  `tests/SuiteIconAdminControllerTest.php`, angepasste Label-/Icon-Controller-Tests
  und JS-Smokes.

- SuiteMenuCapability veröffentlicht zusätzlich `menu_apps` (App-IDs der Katalog-Menüziele
  je Suite); neuer verbindlicher Consumer-Fallback: Fachapps registrieren ihre eigene
  Hauptnavigation, wenn `menu_enabled === false` ODER die eigene App-ID nicht in `menu_apps`
  ihrer Suite steht. Vertrag in `docs/architecture.md`, Tests `tests/SuiteMenuCapabilityTest.php`.

- Suite-Menü-Schalter: Admin-Toggle `menu_enabled` (AppConfig `orgsuite`, Werte
  `1`/`0`, Default `1`) im OrgSuite-Adminbereich; FLZ/BR-Hauptnavigation und das
  horizontale Quermenü (TOP BAR) innerhalb der Apps werden nur bei `1` registriert.
  Neue Capability `OCA\OrgSuite\Capability\SuiteMenuCapability`
  (`['orgsuite' => ['menu_enabled' => bool]]`) für die Fachapp-Fallback-Regel.
  Tests: `tests/SuiteMenuCapabilityTest.php`, `tests/SuiteMenuNavigationExecutionTest.php`,
  `tests/SuiteMenuAdminControllerTest.php`, `tests/SuiteAssetsListenerExecutionTest.php`.

- Nichtanwendbarkeit eigener PersonalData- und PermissionProvider für den
  aktuellen Navigations-/Konfigurationsumfang im Architekturvertrag begründet;
  vorhandener Processing-Katalog bleibt die Quelle der statischen Metadaten.

- Dokumentation und Katalogkommentar auf den app-eigenen Produktkatalog,
  die eigenständige Organisationsverwaltung und den geltenden Akut-Bundlevertrag
  nach dem LocalBase-Rückbau berichtigt.

- Unreleased: BR-Menü um „Sprechstunden“ (brsprechstundenbuch) ergänzt (`SuiteTargetCatalog::BR_TARGETS`); SuiteTargetCatalogTest und l10n-Kataloge angepasst.

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php`.
- Akutschichtvermittlung über den kanonischen LocalBase-Produktkatalog in die
  gemeinsame FLZ-Navigation aufgenommen.
- Externe FLZ-/BR-Links öffnen standardmäßig sicher in einem neuen Tab und
  unterstützen pro Link denselben Tab; interne und externe Ziele lassen sich
  je Suite gemeinsam per Drag-and-drop oder Tastatur anordnen. Linkliste und
  Reihenfolge werden dabei als ein versionierter AppConfig-Snapshot gespeichert.
- FLZ-Menübezeichnung über den geschützten OrgSuite-Adminbereich
  konfigurierbar gemacht und als gemeinsame Quelle für App- und Quermenü
  verwendet.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, Navigations-, UI-/API- und Asset-Smokes
  nachgewiesen und den unterstützten Bereich auf die lückenlosen
  Hauptversionen 33 bis 35 erweitert. Nextcloud 36 bleibt ungeprüft.
- Nextcloud 33.0.7 bis 34.0.2 durch Fresh Install und Upgrade 33→34 mit
  App-Suiten, DI-/Registrierungs-, Navigations-, HTTPS-, Asset- und UI-Smokes unterstützt.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.

## 0.4.0-rc.1

- FLZ-Navigation, Weiterleitungsreihenfolge und Menüdaten aus dem LocalBase-Produktkatalog abgeleitet.
- Filzmann Recruitment als kontobezogen aktiviertes Suite-Ziel ergänzt.
- Sichtbare Produktlabels weiterhin im Übersetzungsbereich der jeweiligen App aufgelöst.

## 0.3.0-rc.1

- OrgSuite als ab zwei FLZ-Produkten aktivierte Infrastruktur entkoppelt.
- Gemeinsame Menüassets zentral registriert; Fachapps laden keine OrgSuite-Dateien mehr direkt.
- Organisationsadministration als schlanken Adapter auf die LocalBase-Oberfläche reduziert.

## 0.2.5-rc.1

- Öffentliche Projekt-, Quellcode- und Fehlerkanäle ergänzt.
- Adminzuständigkeit auf app-übergreifende Organisations- und Freigabeverträge präzisiert.

## 0.2.4-rc.1

- Erster reproduzierbarer Staging-Releasekandidat für Nextcloud 34 und PHP ab 8.3.
- Gemeinsame sticky FLZ-/BR-Quernavigation.
- Adminbereich für Organisation, Hierarchie und Peer-Freigaben.
- HTTP-Smoke für Weiterleitungen, CSRF- und Adminschutz.
