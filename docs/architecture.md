# Architektur – Filzmann Hub (`orgsuite`)

## Verantwortung

Die technisch als `orgsuite` geführte Infrastruktur-App Filzmann Hub stellt die gemeinsamen FLZ-, BR- und Datenschutz-Einstiege (Suite `ds`), das Quermenü sowie den
Administrationsadapter für app-übergreifende Suite-Einstellungen bereit. Sie
besitzt keine Fachdaten und erweitert keine Rechte der Zielapps.

## Navigation

- Menüziele stammen seit ProductFamily V1 (Parent `docs/architecture.md`,
  2026-12-13) aus den öffentlichen `ProductFamilyCapability`-Deklarationen der
  aktivierten Apps (`ProductFamilyReader` liest `product_family` je App-ID aus
  den Capabilities, nur `menu = true`, fail-closed; Familien `flz`, `br`, `ds`
  — die Governance-Apps Berechtigungsmatrix und Datenschutz-App bilden die
  Datenschutz-Suite `ds`). OrgSuite pflegt keine eigene App-Liste für Menüs mehr;
  der versionierte Produktkatalog (`resources/flz-product-catalog.json`) bleibt
  nur Quelle für Bundles, Release und Website. `SuiteTargetCatalog` projiziert
  die Capability-Ziele in den lokalen Zielkatalog. Die administrierte
  Menüreihenfolge ordnet diese internen Ziele gemeinsam mit externen Links, ohne
  die bevorzugte Einstiegsweiterleitung oder Fachberechtigungen zu verändern.
- Fachapps stellen nur wirkungslose Menühosts bereit und laden keine
  OrgSuite-Assets direkt.
- Bei genau einem FLZ-Fachprodukt bleibt OrgSuite deaktiviert; ab zwei
  Produkten wird sie durch den geprüften Installer aktiviert.
- Zusätzliche externe Links sind HTTPS-basiert, zentral konfiguriert und
  erteilen keine Rechte im Zielsystem. Ihr Öffnungsmodus ist pro Link `new`
  oder `same`; `new` ist der Standard und wird mit `noopener noreferrer`
  ausgeliefert.
- Die sichtbaren Suite-Bezeichnungen (`flz_menu_label`, Default „Filzmann“;
  `br_menu_label`, Default „BR“) bleiben **bewusst konfigurierbar**
  (Entscheidung Simon): Die FLZ-Bezeichnung ist die Käufer-Marke über allen
  FLZ-Apps (Quermenü, Einstieg), die BR-Bezeichnung benennt das Gremien-Menü
  und ist damit für andere Gremien öffnenbar — beide sind fachlich gewollt,
  kein Duplikat einer Core-Einstellung — `info.xml` `<name>` ist der
  technische App-Name, das Theming-AppRename gilt instanzweit für den
  Produktnamen; beides liefert kein pro-Suite-Menülabel.
  Single-Source-of-Truth bleibt gewahrt, weil die Werte zentral in OrgSuite
  liegen und alle Apps sie von dort lesen.
- Das App-Icon (FLZ-/BR-Navigationseintrag und Admin-Abschnittsicon) wird
  dynamisch unter `GET /apps/orgsuite/icon/{suite}.svg` (`IconController`,
  `NoAdminRequired`/`NoCSRFRequired`, nur `flz|br`, sonst 404) als SVG
  gerendert. Jedes Suite-Icon zeigt das Monogramm seiner konfigurierten
  Suite-Bezeichnung (`SuiteMonogramService`: Anfangsbuchstaben ohne
  Rechtsformzusätze, max. drei Buchstaben; „Ambulante Dienste“ bzw.
  „ambulante dienste e.V.“ → „AD“). Ist keine individuelle Bezeichnung
  gespeichert, bleibt das Icon beim bisherigen „FLZ“ bzw. „BR“; eine
  Bezeichnung ohne Buchstaben fällt ebenfalls darauf zurück.
  Die BR-Seite ist damit für andere Gremien öffnenbar: Admins setzen die
  BR-Menübezeichnung (`br_menu_label`, Default „BR“) z. B. auf „Personalrat“
  — Navigation, Quermenü und Icon folgen („P“). Die statischen Dateien
  `img/flz.svg`/`img/br.svg` bleiben als Store-/Fallback-Assets erhalten,
  werden in der App aber nicht mehr referenziert. Antworten tragen
  `ETag` + `Cache-Control: private, no-cache`, damit eine Namensänderung
  sofort sichtbar wird; das Icon enthält ausschließlich abgeleitete
  Buchstaben und erteilt keine Rechte.
- Pro Suite kann ein eigenes Icon hochgeladen werden (Adminbereich „App-Icons“,
  `SuiteIconAdminController`: `POST/DELETE /api/admin/suite-icon`, CSRF-Schutz
  bleibt erhalten, nur Nextcloud-Admins). Das hochgeladene SVG/PNG (max. 256 KB,
  PNG max. 512×512) wird in der app-eigenen AppData unter `icons/{suite}.{svg|png}`
  abgelegt (`SuiteIconUploadService`); Pfadbestandteile kommen ausschließlich aus
  der Suite-Whitelist. SVG-Uploads werden strikt validiert (kein DOCTYPE, keine
  Skript-/Ereignis-Inhalte, keine externen Referenzen) und zusätzlich mit
  `Content-Security-Policy: default-src 'none'` ausgeliefert. Ein Upload ersetzt
  das Icon derselben Suite und wird über denselben `icon.show`-Endpunkt
  ausgeliefert (`FileDisplayResponse`); ohne Upload greift das Monogramm.
- Sichtbarkeit der Suite-Einstellungen: `SuiteAvailabilityService` meldet pro
  Suite, ob mindestens eine Ziel-App (aus den ProductFamily-Capabilities)
  installiert ist. `settings()` der
  Label-Admin-API liefert `suites` mit `available`, `customIcon` und `iconUrl`;
  die Admin-Oberfläche blendet Bezeichnung und Icon einer Suite aus, solange die
  Suite nicht verfügbar ist, und sendet deren Werte nicht mit. Serverseitig
  lehnen `save` (Label) sowie Upload/Delete (Icon) nicht verfügbare Suites mit
  400 ab, ohne den gespeicherten Stand zu verändern.

## Suite-Menü-Schalter und Capability-Vertrag

- Nextcloud-Admins können das OrgSuite-Menü (FLZ/BR/DS-Hauptnavigation) instanzweit
  deaktivieren, wenn sie alle Apps individuell bevorzugen. Der Schalter liegt als
  AppConfig-Schlüssel `menu_enabled` der App `orgsuite` mit den Werten `1`/`0`,
  Default `1` (aktuelles Verhalten = Menü an), und ist ausschließlich im
  OrgSuite-Adminbereich mit CSRF-Schutz und serverseitiger Validierung sowie
  explizitem Nextcloud-Admincheck änderbar.
- OrgSuite registriert die FLZ/BR/DS-Hauptnavigationseinträge und das horizontale
  Quermenü (TOP BAR) innerhalb der Apps nur, wenn `menu_enabled` `1` ist. Der
  Schalter steuert ausschließlich die Navigation; er erteilt keine Rechte
  (Deny by default bleibt in den Fachapps serverseitig).
- OrgSuite stellt die Capabilityklasse `OCA\OrgSuite\Capability\SuiteMenuCapability`
  (Marker-Interface `OCP\Capabilities\ICapability`) bereit und registriert sie in
  `Application::register()` via `registerCapability()`. Sie meldet
  `['orgsuite' => ['menu_enabled' => bool, 'menu_apps' => array{flz:list<string>,br:list<string>,ds:list<string>}]]`.
  `menu_apps` listet die App-IDs aller Menüziele je Suite aus den ProductFamily-Capabilities (additiv, instanzweit;
  die pro-Nutzer-Sichtbarkeit filtert jede App weiterhin selbst über die App-Aktivierung).
- Consumer-Regel (Fachapps, verbindlich seit 2026-12-01, Learning-Candidate-Entscheidung
  Simon): Eine Fachapp registriert ihre eigene Hauptnavigation, wenn orgsuite nicht
  aktiviert ist ODER die Capability `menu_enabled === false` meldet ODER `menu_apps`
  für die eigene Suite vorhanden ist und die eigene App-ID darin fehlt. Dadurch
  verschwindet ein Menüziel nach Umbenennungen/Kataloglücken nicht still, sondern die
  Fachapp meldet sich selbst. Fehlt `menu_apps` (alte OrgSuite-Version), bleibt das
  bisherige Verhalten bestehen (kein eigener Eintrag bei aktivierter OrgSuite). Die
  Capability-Abfrage erfolgt defensiv per try/catch; ein Fehler (z. B. Capability
  fehlt) wird wie "Capability fehlt" behandelt. Umgesetzt in `flzrooms`
  (`StandaloneNavigationListener`, Tests `tests/StandaloneNavigationListenerTest.php`).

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
