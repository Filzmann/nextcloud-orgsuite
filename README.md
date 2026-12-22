# Filzmann Hub (`orgsuite`)

Gemeinsame Filzmann-/BR-Navigation und Nextcloud-Adminoberfläche für organisationsweite Gruppen-, Hierarchie- und Freigabeeinstellungen. Die technische App-ID bleibt `orgsuite`; Filzmann Hub enthält keine Fachdaten und ist nicht das Release-Bundle Filzmann Full Suite.

## Berechtigungsvorschau

Im Nextcloud-Kontomenü **Berechtigungsvorschau** wählen, die genaue Benutzer-ID
eines aktiven Kontos eingeben und **Vorschau anzeigen** wählen. Unter
**Ansichten in den Apps** zuerst eine App und dann den gewünschten Bereich
aufklappen. Die Vorschau zeigt die sichtbaren Bedienelemente schreibgeschützt.
Bei einer **Teilvorschau** können weitere Aktionen etwa vom jeweiligen
Datensatz abhängen. **Vorschau beenden** öffnet wieder das leere Formular.
Die Sitzung bleibt beim prüfenden Konto.

Mitglieder der Nextcloud-Gruppe `Datenschutzbeauftragte` dürfen Konten prüfen.
Fehlt die Gruppe oder ist sie leer, können Nextcloud-Admins diese Aufgabe übernehmen.
Für die eigene Navigation sehen beide Rollen alle aktiven Menüziele.

Für andere Konten erscheint ein Ziel bei aktivierter App und bestätigtem
fachlichem Zugang. Deshalb die Fachapps mit V1-Sichtanbieter vor OrgSuite
aktualisieren. Bei fehlendem oder fehlerhaftem Anbieter zeigt die Vorschau
**Sichtbarkeit unbekannt**. Der Menüeintrag entfällt für reguläre Konten.

## Staging-Kompatibilität

- Nextcloud 33 bis 35
- PHP 8.3 oder neuer innerhalb des von Nextcloud 33 bis 35 unterstützten Bereichs
- Produktkatalog und Navigation liegen app-lokal; Organisation liefert `flz_organization` über seinen öffentlichen V1-Vertrag.
- App-ID und Installationsordner: `orgsuite`

## Installation

OrgSuite ist mitgelieferte Infrastruktur und kein separates FLZ-Fachprodukt. Der Produktinstaller aktiviert sie automatisch ab zwei aktiven FLZ-Fachprodukten. Bei einer Einzelinstallation bleibt sie deaktiviert; die Fachapp besitzt dann ihren eigenen Einstieg und Adminabschnitt.

Der app-eigene FLZ-Produktkatalog führt den BQ-Planer als navigierbares
Entwicklungsprodukt mit deaktivierten Bundle-Flags. Die Akutschichtvermittlung
ist für Full-Suite- und Einzelproduktbundles vorgesehen; eine konkrete
Auslieferung benötigt weiterhin das grüne Delivery-Gate.

Die OrgSuite-Administration verlinkt auf die eigenständige Administration von
`flz_organization`. Dort liegen Organisationspersistenz, geschützte Admin-API
und Organisationseditor. OrgSuite verwaltet seine Menübezeichnung und
externen Links selbst.

Im selben Adminabschnitt können Nextcloud-Admins zusätzliche externe
HTTPS-Links für das FLZ- und BR-Menü anlegen, aktivieren und entfernen. Sie
öffnen standardmäßig in einem neuen Tab; pro Link kann derselbe Tab gewählt
werden. Interne Produktziele und externe Links besitzen je Suite eine
gemeinsame, per Drag-and-drop oder Alt+Pfeiltasten veränderbare Reihenfolge.
Diese Navigationskonfiguration liegt in OrgSuite; sie erweitert keine Rechte
in Nextcloud oder im externen Zielsystem.

Die sichtbare Bezeichnung des FLZ-Einstiegs ist dort ebenfalls konfigurierbar.
OrgSuite verwendet denselben validierten Wert für den Nextcloud-Appmenüeintrag
und die zugängliche Bezeichnung des gemeinsamen FLZ-Quermenüs. Ohne eigene
Konfiguration bleibt `Filzmann` der Standard.

## Roadmap

Geplante Erweiterungen und offene Produktentscheidungen stehen in der [Roadmap](ROADMAP.md).

Für die manuelle Staging-Prüfung von Haupteinstiegen, Quermenüs und
Adminadapter steht ein ausfüllbares
[Abnahmeformular](docs/manual-acceptance.md) bereit. Es prüft ausdrücklich,
dass OrgSuite keine Fachrechte erteilt und keine Fachdaten hält.

Installations-, Betriebs- und Abnahmeunterlagen stehen im öffentlichen [Filzmann-Full-Suite-Projekt](https://github.com/Filzmann/flz-full-suite).

## Dokumentation

- [Architektur](docs/architecture.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)
