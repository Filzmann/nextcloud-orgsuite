# Changelog

## Unreleased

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

## Unreleased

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
