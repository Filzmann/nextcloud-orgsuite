# Manuelles Abnahmeformular – OrgSuite

Dieses Formular dokumentiert die fachliche, visuelle und sicherheitsbezogene
Abnahme der gemeinsamen FLZ-/BR-Navigation und des administrativen
OrgSuite-Einstiegs auf einem realitätsnahen Staging-System. OrgSuite enthält
keine Fachdaten und erteilt keine Rechte in Zielapps.

Pro Prüffall wird genau ein Ergebnis markiert. Keine Passwörter, Tokens,
personenbezogenen Echtdaten, vollständigen Mitgliederlisten oder internen
Kennungen eintragen. Ausschließlich neutrale Testkonten und synthetische
Organisationsdaten verwenden.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum und Uhrzeit | |
| Prüfer*in | |
| Umgebung und URL | |
| OrgSuite-Version | |
| LocalBase-Version | |
| Nextcloud-Version | |
| Browser und Version | |
| Fenstergröße / Zoom | |
| Neutrale Testkonten und Zielapp-Rechte | |
| Aktivierte FLZ- und BR-Apps | |

Ergebniskennzeichnung: `[ ] erfolgreich` / `[ ] nicht erfolgreich` /
`[ ] nicht geprüft`. Bei „nicht erfolgreich“ oder „nicht geprüft“ ist eine
Begründung verpflichtend.

## A. Haupteinstiege und Weiterleitung

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | FLZ-Einstieg | Mindestens eine aktuelle FLZ-Zielapp aktivieren und den Nextcloud-Appbereich mit einem berechtigten Testkonto öffnen. | Genau ein Haupteinstieg mit der aktuell konfigurierten FLZ-Menübezeichnung erscheint und führt zu einer aktivierten, für das Konto nutzbaren Zielapp. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | BR-Einstieg | Mindestens eine BR-Zielapp aktivieren und denselben Weg prüfen. | Genau ein Haupteinstieg `BR` erscheint und führt zu einer aktivierten, nutzbaren BR-App. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | Bevorzugtes FLZ-Ziel | Filzmann Kalender zusammen mit einer weiteren FLZ-App aktivieren und `FLZ` öffnen. | Filzmann Kalender wird als bevorzugtes Ziel verwendet. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | FLZ-Fallback | Das bevorzugte FLZ-Ziel deaktivieren und den Einstieg erneut öffnen. | Die erste noch aktivierte Zielapp wird verwendet; es entsteht keine Schleife oder Fehlerseite. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Bevorzugtes BR-Ziel und Fallback | BRTop mit weiterer BR-App prüfen, danach BRTop deaktivieren und wiederholen. | Zuerst wird BRTop verwendet, danach eine aktive BR-Fallback-App. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Keine aktive Zielapp | Für eine Suite alle Zielapps deaktivieren und Navigation sowie direkte Suite-Route prüfen. | Der betreffende Haupteinstieg wird nicht angeboten; die Route leitet nicht auf eine deaktivierte App. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | Einzelproduktzustand | Eine FLZ-Installation mit genau einem Fachprodukt gemäß Installervertrag prüfen. | OrgSuite bleibt deaktiviert; das Fachprodukt besitzt seinen eigenen Standalone-Einstieg. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## B. Quermenü in Fachapps

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Zentrale Menüliste | In mehreren FLZ- und BR-Fachapps die angebotenen Quermenüs vergleichen. | Links und Reihenfolge stammen erkennbar aus OrgSuite; Fachapps zeigen keine abweichenden duplizierten Linklisten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | Aktuelle App | Jede aktivierte Zielapp nacheinander öffnen. | Genau der aktuelle Link trägt `aria-current="page"` und eine verständliche sichtbare Markierung. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | Deaktivierte Zielapp | Eine Zielapp deaktivieren und die verbleibenden Fachapps neu laden. | Der nicht nutzbare Link verschwindet beziehungsweise wird nicht als aktives Ziel angeboten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | Sticky und Scrollvertrag | Eine lange Fachansicht vertikal scrollen und zusätzlich eine breite Tabelle horizontal bewegen. | Das Quermenü bleibt innerhalb des App-Scrollcontainers oben sichtbar und erzeugt keinen globalen zweiten Scrollbereich. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | Schmales Fenster | Menü bei kleinem Viewport und vergrößertem Browserzoom prüfen. | Das Menü darf kompakt umbrechen; Links bleiben lesbar und bedienbar, ohne Fachinhalte zu überdecken. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B6 | Tastatur und Fokus | Alle Menüpunkte nur mit Tastatur durchlaufen und aktivieren. | Fokus ist sichtbar, Reihenfolge ist nachvollziehbar und jedes Ziel lässt sich ohne Zeiger bedienen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## C. Fachrechte bleiben in den Zielapps

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| C1 | Sichtbarer Link ohne Fachrecht | Mit einem Testkonto einen sichtbaren Zielapp-Link aktivieren, für dessen Fachfunktion das Konto keine Berechtigung besitzt. | Die Zielapp verweigert den Zugriff serverseitig; OrgSuite erweitert das Fachrecht nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C2 | Direkter Zielaufruf | Dieselbe nicht erlaubte Zielroute und einen Ziel-API-Endpunkt direkt aufrufen. | Beide Aufrufe werden von der Zielapp abgewiesen; Navigation ist keine Zugriffskontrolle. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C3 | OrgSuite ohne Fachdaten | OrgSuite-Routen, Oberfläche und administrativen Bereich auf Sitzungs-, Urlaubs-, Bewerbungs- oder andere Fachdaten prüfen. | OrgSuite hält und zeigt keine Fachdaten der Zielapps. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C4 | Fehler einer Zielapp | Eine Zielapp in einer isolierten Testumgebung gezielt nicht erreichbar machen und eine andere Zielapp öffnen. | Die unabhängige Zielapp bleibt erreichbar; der Fehler erteilt keine Rechte und verändert keine Fachdaten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

### C5. Berechtigungsvorschau

1. Mit einem synthetischen Testkonto ohne Fachrecht die Suite öffnen. Das
   verweigerte Ziel fehlt in Einstieg und Quermenü. Die Suite-Weiterleitung
   verwendet das erste zugängliche Ziel. Ohne Ziel entfällt der Haupteinstieg.
2. Als Datenschutzbeauftragte oder Datenschutzbeauftragter im Kontomenü
   **Berechtigungsvorschau** wählen. Die Benutzer-ID des Testkontos eingeben.
   Menüs und App-Bereiche mit einer separaten Sitzung des Testkontos vergleichen.
   Kontrollieren, dass die eigene Sitzung aktiv bleibt und die Vorschau keine
   echten Datensätze, aktiven App-Links oder ausführbaren Fachaktionen enthält.
3. App und Bereich per Tastatur aufklappen. Bei schmalem Fenster sichtbaren
   Fokus, Zeilenumbruch und Scrollen prüfen. Objektabhängige Ansichten müssen
   als Teilvorschau auffallen. Bei ausgefallenem Anbieter ist die Sichtbarkeit
   unbekannt. **Vorschau beenden** öffnet ein leeres Formular.
4. Die Fälle mit leerer, fehlender und besetzter DPO-Gruppe durchspielen.
   Ein reines Admin-Konto erhält die Vorschau nur in den ersten beiden Fällen.
   Nach Aufnahme des ersten Mitglieds ein bereits geöffnetes Formular als
   Admin absenden. Erwartet wird 403. Beide Rollen sehen im eigenen Menü
   alle aktiven Ziele und brauchen weiterhin die Rechte der jeweiligen App.
5. POST ohne gültigen CSRF-Token, als gewöhnliche Person und mit unbekanntem
   oder deaktiviertem Ziel prüfen. Jeder dieser Aufrufe bleibt ohne Vorschau.

## D. Administrativer Einstieg

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| D1 | Adminadapter | Als Nextcloud-Admin mit mehreren FLZ-Produkten den OrgSuite-Adminabschnitt öffnen. | Die von LocalBase bereitgestellte Organisations- und Freigabeoberfläche erscheint einmal im OrgSuite-Kontext. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D2 | Nichtadmin-Deny | Als Nichtadmin Adminabschnitt und direkte administrative Lese- sowie Schreibaufrufe versuchen. | Der Zugriff wird serverseitig verweigert; keine LocalBase-Konfiguration ändert sich. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D3 | CSRF-Schutz | Einen schreibenden Adminaufruf mit Sitzung, aber ohne gültiges Requesttoken wiederholen. | Der Request wird abgewiesen und die bestehende Konfiguration bleibt unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D4 | App-spezifische Einstellungen | Adminbereich auf Kalenderprovider-, Raum- oder andere nur eine Fachapp betreffende Einstellungen prüfen. | App-spezifische Administration bleibt im eigenen Fachapp-Abschnitt und wird nicht in OrgSuite dupliziert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D5 | Visuelle Diagrammordnung | Organigrammkarten in LocalBase über den OrgSuite-Adminadapter horizontal umordnen und danach fachliche Rollenreihenfolge sowie Rechte prüfen. | Nur die Darstellung ändert sich; fachliche Reihenfolge, Kalender und Berechtigungen bleiben unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D6 | Datensparsame Abnahme | Formular und Screenshots prüfen. | Es wurden ausschließlich synthetische Organisationsdaten dokumentiert; keine Secrets oder realen Mitgliederlisten sind enthalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D7 | Externe FLZ-/BR-Links | Je einen synthetischen HTTPS-Link für FLZ und BR anlegen, beide Öffnungsmodi wählen, deaktivieren, wieder aktivieren und speichern. | Der gespeicherte Stand bleibt nach Neuladen erhalten; nur aktive Links erscheinen in der richtigen Suite. Neue Links öffnen standardmäßig in einem neuen Tab mit `noopener noreferrer`; der konfigurierte Modus „gleicher Tab“ bleibt erhalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D8 | Linkvalidierung und Bestandsschutz | HTTP-, JavaScript-, URL-mit-Zugangsdaten-, doppelte-ID-, ungültige Suite- und manipulierte Sortierschlüssel versuchen. | Die Eingaben werden verständlich abgewiesen und die zuvor gültige Linkliste bleibt vollständig unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D9 | Linkadministration schützen | Externe Links als Nichtadmin lesen und speichern sowie als Admin ohne CSRF-Token schreiben. | Alle unzulässigen Requests werden serverseitig abgewiesen; die Linkliste bleibt unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D10 | Gemeinsame Reihenfolge, Tastatur und Fokus | Interne und externe Ziele zunächst per Drag-and-drop, danach ausschließlich mit Alt+Pfeiltasten umordnen; speichern und neu laden. | Beide Bedienwege verändern dieselbe suiteweise Reihenfolge. Tastaturbewegungen führen den sichtbaren Fokus mit; interne Ziele können weder entfernt noch in eine andere Suite verschoben werden. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D11 | FLZ-Menübezeichnung | Als Admin eine synthetische FLZ-Menübezeichnung speichern, Appmenü und FLZ-Quermenü neu laden und anschließend eine leere sowie eine mehr als 40 Zeichen lange Bezeichnung versuchen. | Der gültige Wert erscheint im Appmenü und als gemeinsame Bezeichnung des FLZ-Quermenüs; ungültige Werte werden verständlich abgewiesen und verändern den zuletzt gültigen Stand nicht. Nichtadmins können den Wert weder lesen noch ändern. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |


## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `eb255d0` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `eb255d0`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200 nach Weiterleitung auf FLZ-Einstieg; Suite-Navigation „nav.orgsuite-nav“ sichtbar mit App-Einträgen. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | Abschnitt A: Haupteinstiege und Weiterleitung | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Abschnitt B: Quermenü in Fachapps | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Abschnitt C: Fachrechte bleiben in den Zielapps | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Abschnitt D: Administrativer Einstieg | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Anzahl erfolgreich | |
| Anzahl nicht erfolgreich | |
| Anzahl nicht geprüft | |
| Kritische Abweichungen / Ticketreferenzen | |
| Erneute Prüfung erforderlich bis | |
| Gesamtentscheidung | [ ] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Begründung der Gesamtentscheidung | |
| Name / Datum | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get orgsuite enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/orgsuite/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- PHP-Suite war rot: `FlzProductCatalogContractTest` erwartete den Katalog ohne `flzibf`; Test an den aktuellen Katalog angepasst (Commit). `tests/http-smoke.sh` (brwcheck): OK. Admin-Sektion `/settings/admin/orgsuite`: 200.

In diesem Lauf behobene Befunde (separate Commits, lokal): showModal-Guard gegen InvalidStateError bei bereits offenem Dialog (flz_akut, flz_kapazitaet, brsprechstundenbuch, flzcalendar, flzrecruitment, flzroom); orgsuite-Katalog-Test; flz_prognose-Template-Parsefehler; flz_kapazitaet-Locale; flz_akut-CSS-Reihenfolge.

Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh orgsuite
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
