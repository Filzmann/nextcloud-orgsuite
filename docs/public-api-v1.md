# Public API V1 (Suite-Katalog und Berechtigungsvorschau)

Provider app ID: `orgsuite`  
Namespace: `OCA\OrgSuite\PublicApi\V1`  
Contract version: `1.0`

Consumers first check native app activation of `orgsuite`, then
`class_exists(Contract::class)`, then `Contract::supports('1.0')`; only then
may they resolve `SuiteCatalogProvider`. A missing or disabled OrgSuite must
be handled as an empty catalog without a fatal error; an unknown suite key is
always an empty list (fail-closed), never an error and never a fallback to a
hardcoded app list. Internal consumers must use the public provider, not the
internal `OCA\OrgSuite\Service\SuiteTargetCatalog` directly (see
`tests/NavigationContractTest.php`).

## Contract

`Contract::APP_ID` is `orgsuite`, `Contract::VERSION` is `1.0`;
`Contract::supports(string $requestedVersion)` returns true only for `1.0`.

## SuiteCatalogProvider

Read-only projection of the suite navigation targets; it encapsulates the
internal catalog so no second target list exists. Methods: `forSuite()`,
`menuAppIdsBySuite()`, `keysBySuite()`, `adminDefinitions()` (see below).

## Deklaration der Ziele (ProductFamily V1)

The targets are not maintained app-locally in OrgSuite. Each app declares its
own menu target via its public `ProductFamily` V1 capability:

```
['<appId>' => ['product_family' => ['version' => string, 'family' => string,
 'navigationLabel' => string, 'order' => int, 'route' => string, 'menu' => bool]]]
```

Only `menu=true` targets become menu targets. Known families: `flz`, `br`,
`ds`. Invalid or foreign entries are ignored defensively (fail-closed).
`ProductFamilyReader` reads the capabilities of activated apps only; the
activation check (`IAppManager::isInstalled`) is part of the contract and
fails closed.

**Versionshandshake (FR-02):** `version` is the app's
`PublicApi\V1\Contract::VERSION` (additive field). `ProductFamilyReader`
accepts an entry only if its declared `version` is in
`ProductFamilyReader::SUPPORTED_CONTRACT_VERSIONS` (`1.0`); an entry with a
declared, unsupported version is dropped fail-closed (no menu target, no
rights, no fallback). A missing `version` is a legacy V1 entry and stays valid
until the app migrates. The `SuiteMenuCapability` payload carries the same
handshake as `['orgsuite' => ['contract_version' => string, 'menu_enabled' => bool, 'menu_apps' => ...]]`.

## SuiteCatalogProvider

- `forSuite(string $suite): list<array{app:string,route:string,label:string}>` —
  menu targets of one suite (`flz`, `br`, `ds`), labels localized via l10n.
  Unknown suite: `[]`.
- `menuAppIdsBySuite(): array{flz:list<string>,br:list<string>,ds:list<string>}` —
  app IDs per suite, deduplicated by app.
- `keysBySuite()` — stable keys `app:<appId>` per suite.
- `adminDefinitions()` — `list<array{key,suite,app,label,kind:'internal'}>`.

Fachapps consume only their own suite's targets for navigation; OrgSuite owns
the shared FLZ-/BR-/DS entry points and no Fachapp duplicates the suite link
list. Contract tests in the parent workspace, anchored in `check-apps`:
`tests/suite-catalog-v1-contract.php` (target shape, dedup, unknown suite
empty, activation check fail-closed) and
`tests/suite-catalog-public-api-v1-contract.php` (Contract handshake
`supports('1.0')`, provider encapsulates the internal catalog, fail-closed
without capabilities).

## RegisterSuiteViewProvidersEvent

OrgSuite dispatches this typed Nextcloud event once per service instance.
An app registers a listener by class string during bootstrap. The listener
checks the event type and `contractVersion() === '1.0'` before calling
`register(string $appId, callable $provider)` with its own app ID. The
event carries no account information. Use lazy resolution so unrelated
apps can answer if one app's policy is unavailable.

The callback receives `(OCP\IUser $target, bool $includeControls)`. It
evaluates the explicit account through the app's own authorization policy.
It must leave the session and domain state intact and skip domain records,
notification delivery, jobs and other side effects. Return exactly

```php
[
    'visible' => true,
    'complete' => false,
    'sections' => [
        [
            'label' => 'Übersicht',
            'controls' => ['Filter'],
        ],
    ],
]
```

Both flags must be booleans. `visible` confirms app entry. `complete`
describes coverage of the available view, e.g. false for record-dependent
actions. The two lists use consecutive integer keys. Return empty
`sections` whenever access is denied or `$includeControls` is false.
Only return translated static labels, 1–200 characters per text without
control characters. Exclude record contents, identifiers, URLs and HTML.

OrgSuite uses validated ProductFamily declarations and native activation
for the target before invoking a provider. The menu query requests only
app visibility. Only an authorized preview requests controls and may include
registered apps whose `menu` flag is false. Unavailable, ambiguous, failed
and malformed results have unknown visibility. Ordinary menu entries require
confirmed access. Admins and members of `Datenschutzbeauftragte` can see
all active menu targets. `menu_apps` stays a catalog of menu declarations
so view filtering never triggers standalone navigation. Install the app-side
listeners before enabling this OrgSuite version. Removing the OrgSuite version
restores the prior menu behavior without a data migration.

## Compatibility

V1 changes are additive. A breaking change to the target shape, the family
keys, or the capability contract requires a new major version and consumer
migration.
