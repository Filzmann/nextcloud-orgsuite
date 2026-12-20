# Public API V1 (Suite-Katalog)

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

## Compatibility

V1 changes are additive. A breaking change to the target shape, the family
keys, or the capability contract requires a new major version and consumer
migration.
