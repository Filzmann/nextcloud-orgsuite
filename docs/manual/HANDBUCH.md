# Filzmann Hub (OrgSuite)

Der Filzmann Hub (`orgsuite`) ist die gemeinsame Navigation und Admin-Oberfläche für
alle Filzmann- und BR-Apps. Er enthält keine Fachdaten und ist nicht das
Release-Bundle „Filzmann Full Suite“. Bei genau einem aktiven FLZ-Fachprodukt bleibt
OrgSuite deaktiviert; ab zwei Fachprodukten aktiviert der geprüfte Installer OrgSuite.

## Für Anwenderinnen und Anwender

### Suite-Navigation (Hauptansicht)

Der Hub bündelt die Einstiege aller aktiven FLZ-/BR-Fach-Apps in einer Navigation
(z. B. Kalender, Assistenzplanung, Urlaub, Recruitment, BQ-Planer, Akut,
Kapazität, Räume, IBF sowie Sitzungen, Stunden, Sprechstunden). Fach-Apps
erscheinen nur, wenn sie aktiv sind; eigene Navigationseinträge der Apps bleiben bei
inaktiver OrgSuite bestehen (Fallback-Regel).

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Bedienung

Über das App-Menü und die Suite-Navigation wechseln Sie zwischen den Produkten; die
Reihenfolge und die sichtbaren Apps folgen dem öffentlichen `SuiteMenuCapability`-
Vertrag (V1) mit `menu_enabled` und `menu_apps`.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung

OrgSuite ist mitgelieferte Infrastruktur. Aktivieren Sie sie in der App-Verwaltung;
der Produktkatalog (`SuiteCatalogProvider`, V1) und die Menü-Capability werden
veröffentlicht. Admin-Einstellungen für Gruppen-, Hierarchie- und Freigabeeinstellungen
erfolgen hier zentral.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

Jede Fach-App bringt eigene occ-Demo-Kommandos mit (`<app>:demo:seed` /
`<app>:demo:cleanup`); die zentrale (De-)Aktivierung des Demo-Contents für den
Datenschutzbeauftragten liegt im Admin-Bereich von `flz_organization`.

### Querverträge zu anderen Apps

- **Alle FLZ-Fach-Apps** deklarieren ihre Produktfamilie über
  `ProductFamilyCapability` (V1); OrgSuite liest sie über den öffentlichen
  `SuiteMenuCapability`-Vertrag (V1) aus — Navigation erteilt keine Rechte.
- **flz_organization** liefert den Organisationsvertrag (V1), den OrgSuite für
  Admin-Daten konsumiert. Es ist ratsam, Hub und Organisationsdienste gemeinsam zu
  betreiben, sobald Fach-Apps aktiv sind.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- Provider: `PublicApi\V1\SuiteCatalogProvider` und
  `Capability\SuiteMenuCapability` (Version 1.0, `contract_version` im Payload);
  kanonische Quelle `lib/PublicApi/V1/Contract.php`, Vertragsdoku
  `docs/public-api-v1.md` in der App.
- Consumer von `ProductFamilyCapability` aller Fach-Apps (Handshake: Aktivierung +
  `class_exists` + `Contract::supports()`; Legacy-V1-Einträge ohne `version`
  werden bis zur Migration akzeptiert, unbekannte deklarierte Versionen fail-closed
  verworfen).
- Regeln siehe `docs/contracts/public-v1-registry.md` (Parent): kleinste öffentliche
  V1-Grenze, fail-closed, additive Änderungen, deny by default.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
