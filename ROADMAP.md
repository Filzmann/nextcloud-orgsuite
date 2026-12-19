# Roadmap – OrgSuite

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Aktueller Fokus

- Gemeinsame FLZ-/BR-Navigation und den administrativen Einstieg für Organisations- und Freigabeverträge auf einem realitätsnahen Staging abnehmen.
- Dabei auch die globale, rein visuelle Links-rechts-Anordnung der Organigrammkarten in flz_organization prüfen; die fachliche Gruppenreihenfolge bleibt davon getrennt.
- Standalone- und Mehrproduktzustände einschließlich deaktivierter Zielapps zuverlässig prüfen.
- Den katalogisierten BQ-Planer in Standalone- und Mehrproduktzuständen
  prüfen; seine Bundle-Freigabe bleibt ein getrenntes Release-Gate.
- Die Verwaltung zusätzlicher externer FLZ-/BR-Menülinks auf
  einem realitätsnahen Staging visuell und fachlich abnehmen. Der aktuelle
  Vertrag gilt für alle angemeldeten Personen, verwendet ausschließlich
  HTTPS, öffnet standardmäßig einen neuen Tab und erlaubt pro Link denselben
  Tab. Dabei auch die gemeinsame Drag-and-drop- und Tastaturreihenfolge
  interner und externer Ziele prüfen; Gruppenfilter sind nicht Bestandteil
  dieses freigegebenen Umfangs.

## Geplante Erweiterungen

- Neue Navigationsziele werden nur gemeinsam mit einer tatsächlich vorhandenen Fachapp aufgenommen.
- Der Adminbereich wächst nur mit freigegebenen app-übergreifenden flz_organization-Verträgen; app-spezifische Einstellungen bleiben in der Fachapp.
- OrgSuite bleibt frei von Fachdaten und fachlichen Berechtigungserweiterungen.

## Vor der Umsetzung zu klären

- Betroffene Fachapps, bevorzugtes Fallback-Ziel und Standalone-Verhalten.
- Serverseitige Zielberechtigungen, Tastaturbedienung und Contract-Tests jeder neuen Navigation oder Adminintegration.
- **BR-Suite für andere Gremien öffnen (umgesetzt auf Label-/Icon-Ebene, Produktentscheidungen offen):**
  Die BR-Menübezeichnung (`br_menu_label`, Default „BR“) ist wie die FLZ-Bezeichnung im
  Adminbereich konfigurierbar; Navigation, Quermenü und App-Icon folgen der Bezeichnung
  (Monogramm, Fallback „BR“), alternativ kann pro Suite ein eigenes Icon hochgeladen werden.
  Suite-Einstellungen (Bezeichnung + Icon) sind nur sichtbar, wenn mindestens eine
  Katalog-App der Suite installiert ist (`SuiteAvailabilityService`). Offen bleibt die
  fachliche Produktfrage, welche Gremien die BR-Suite künftig abbildet und ob dafür eigene
  Zielkataloge nötig sind — dafür braucht es einen eigenen Auftrag pro betroffenem Repository.

## Bewusst zurückgestellt – niedrigste Priorität

### ORGS-L10N – Navigation und Adminadapter lokalisieren

Status seit 17. September 2026: Die Umsetzung beginnt erst nach allen höher
priorisierten Roadmap-Aufgaben und einer erneuten ausdrücklichen Freigabe des
Root-Vorhabens `ZM-06`. Neue Funktionen und Codeänderungen berücksichtigen
die spätere Lokalisierbarkeit an den jeweils berührten Stellen, lösen aber
keine flächige Umstellung oder Übersetzungsimplementierung aus.

Bei der späteren Umsetzung wechseln sichtbare Navigation, Status- und
Fehlermeldungen auf Nextcloud-l10n; Produkt-IDs, Routen, Suite-Schlüssel und
Capability-Verträge bleiben sprachneutral. PHP-/JavaScript-Übergabe,
Fallback, Platzhalter und Escaping werden app-lokal geprüft.

## Entscheidungen

### 2026-11-29 – Monetarisierungsstrategie und Vendor-Hub (flzroom-compatibel)

Entscheidung (Simon): Der Nextcloud App Store dient ausschließlich als
Distributionskanal (gratis, AGPL). Monetarisierung erfolgt über Dienstleistungen
(Einrichtung, Pflege, Support, Custom Dev). Der Vendor-Hub ist
https://simonbeyer.de/filzmann/. Produkt- und Website-Verweise erfolgen dezent
über Store-Beschreibung, README, Dokumentation, About-/Info-Bereich und die
Suite-Navigation. Keine Werbung im Arbeitsablauf, keine Telemetrie.

Im Produktkatalog (`FlzProductCatalog`) werden FLZ-Produkte (`kind=product`,
`suite=flz`) auf den Vendor-Hub verlinkt (https://simonbeyer.de/filzmann/).
Produktspezifische Deep-Links nur bei Verifizierbarkeit auf simonbeyer.de,
sonst Hub-URL. Infrastruktur-Einträge (z. B. `orgsuite`) erhalten `null` als
Website-Feld. Das optionale `website`-Feld im Katalog ist statische
Produktmetadaten und berührt den bestehenden Mechanismus für konfigurierbare
externe Menülinks (`ExternalLinkSettingsService`, admin-konfiguriert, HTTPS-only)
nicht — keine doppelte Wahrheitsquelle. Die externen Menülinks bleiben der
autoritative Mechanismus für dynamisch administrierte externe Navigation.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/orgsuite.md, review-2026-12-06.md)

### MKT-SUITE-01 – Bundle-Infrastruktur pflegen, nie als Einzelprodukt vermarkten

- Aufgabe: Weiter als Bundle-Infrastruktur pflegen; nie als Einzelprodukt vermarkten (Hub ohne Fach-Apps wertlos).
- Begründung: OrgSuite steht ausdrücklich auf der Liste „nie als Einzelprodukt“ (Parent `docs/market-analysis/roadmap-empfehlungen.md`, `docs/market-analysis/produkte/orgsuite.md`).
- Status: offen

### MKT-SUITE-02 – Produktkatalog um die Governance-Apps ergänzen

- Aufgabe: Produktkatalog (flz-product-catalog.json / SuiteTargetCatalog) um die Governance-Apps ergänzen — gesonderter Cross-App-Auftrag laut Doku.
- Begründung: Das geplante Compliance-Bundle (flz_organization + flz_permission_matrix + flz_data_protection) setzt die Katalog-/Suite-Erfassung der Governance-Apps voraus (Parent `docs/market-analysis/roadmap-empfehlungen.md`, `docs/market-analysis/produkte/orgsuite.md`).
- Status: erledigt 09.12.2026 (PR #23, `2aff64c`): flz_organization (90, admin-only/menü-frei), flz_permission_matrix (91), flz_data_protection (92) als Produkte der Suite flz im Katalog; Parent-Markenvertrag und Katalogvertrag grün, check-full OK.
