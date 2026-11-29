# Architektur – Filzmann Hub (`orgsuite`)

## Verantwortung

Die technisch als `orgsuite` geführte Infrastruktur-App Filzmann Hub stellt die gemeinsamen FLZ- und BR-Einstiege, das Quermenü sowie den
Administrationsadapter für app-übergreifende Suite-Einstellungen bereit. Sie
besitzt keine Fachdaten und erweitert keine Rechte der Zielapps.

## Navigation

- FLZ-Ziele stammen aus dem app-eigenen versionierten Produktkatalog; BR-Ziele
  verbleiben im festgelegten BR-Vertrag. OrgSuite projiziert beide Quellen in
  einen lokalen Zielkatalog. Die administrierte Menüreihenfolge ordnet diese
  internen Ziele gemeinsam mit externen Links, ohne die bevorzugte
  Einstiegsweiterleitung oder Fachberechtigungen zu verändern.
- Fachapps stellen nur wirkungslose Menühosts bereit und laden keine
  OrgSuite-Assets direkt.
- Bei genau einem FLZ-Fachprodukt bleibt OrgSuite deaktiviert; ab zwei
  Produkten wird sie durch den geprüften Installer aktiviert.
- Zusätzliche externe Links sind HTTPS-basiert, zentral konfiguriert und
  erteilen keine Rechte im Zielsystem. Ihr Öffnungsmodus ist pro Link `new`
  oder `same`; `new` ist der Standard und wird mit `noopener noreferrer`
  ausgeliefert.
- Die sichtbare Suite-Bezeichnung (`flz_menu_label`) bleibt **bewusst
  konfigurierbar** (Entscheidung Simon): Sie ist die Käufer-Marke über allen
  FLZ-Apps (Quermenü, Einstieg) und damit fachlich gewollt, kein Duplikat
  einer Core-Einstellung — `info.xml` `<name>` ist der technische App-Name,
  das Theming-AppRename gilt instanzweit für den Produktnamen; beides liefert
  kein pro-Suite-Menülabel. Single-Source-of-Truth bleibt gewahrt, weil der
  Wert zentral in OrgSuite liegt und alle Apps ihn von dort lesen.

## Administration

Gemeinsame Organisations- und Freigabeverträge werden in `flz_organization`
persistiert und im OrgSuite-Adminbereich verlinkt. App-spezifische
Administration bleibt in der jeweiligen Fachapp. Administrative Requests
prüfen Nextcloud-Adminstatus und CSRF serverseitig.
Links und Reihenfolge werden erst nach vollständiger serverseitiger Prüfung
gemeinsam als ein versionierter Snapshot im bestehenden AppConfig-Wert
`external_links` persistiert. Dadurch kann kein gemischter Stand aus Linkliste
und Reihenfolge entstehen. Das frühere reine Listenformat bleibt lesbar und
wird beim nächsten administrativen Speichern in den Snapshot überführt.
Unbekannte, doppelte, fehlende oder suitefremde Sortierschlüssel werden
abgewiesen; die Oberfläche kann diese Schutzgrenze nicht ersetzen.

## Datenschutz- und Rechteinventar

Ein `PersonalDataProvider` ist für den aktuellen Umfang nicht anwendbar:
OrgSuite speichert ausschließlich die instanzweite Navigationskonfiguration
aus `resources/privacy-processing.json`, keine Benutzerkennungen,
Mitgliedschaften, persönlichen Einstellungen oder fachlichen Datensätze.
Der vorhandene `ProcessingMetadataProvider` veröffentlicht diesen statischen
Konfigurationskatalog ohne personenbezogene Laufzeitdaten.

Ein eigener `PermissionProvider` ist derzeit nicht anwendbar. OrgSuite vergibt
keine fachlichen Rollen oder Scopes; die Erreichbarkeit einer Zielapp richtet
sich nach deren nativer kontobezogener App-Aktivierung und deren eigener
serverseitiger Autorisierung. Die technische OrgSuite-Konfiguration bleibt
der nativen Nextcloud-Administration vorbehalten. Navigation erteilt keine
Rechte in Zielapps. Beide Nichtanwendbarkeiten werden bei neuen persönlichen
Speichern, Akteursrechten oder fachlichen Endpunkten erneut geprüft.
