<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;
use OCA\OrgSuite\PublicApi\V1\Contract;
use OCA\OrgSuite\Service\SuitePermissionOverrideService;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Schreibt ausschließlich die app-lokalen Gruppen-Overrides
 * (permission_group_overrides in AppConfig). Zeilen anderer Apps und
 * unbekannte Capability-Keys werden abgelehnt.
 */
final class OrgSuitePermissionChangeHandler implements DetailedPermissionChangeHandler
{
    public function __construct(
        private SuitePermissionOverrideService $overrides,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor(Contract::APP_ID, 'Filzmann Hub', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === Contract::APP_ID;
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === Contract::APP_ID
            && in_array($permission, SuitePermissionOverrideService::CONFIGURABLE, true);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $result = $this->overrides->setGroupAssigned($permission, $group, true);

        return ['before' => $this->encode($result['before']), 'after' => $this->encode($result['after'])];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $result = $this->overrides->setGroupAssigned($permission, $group, false);

        return ['before' => $this->encode($result['before']), 'after' => $this->encode($result['after'])];
    }

    /** @param list<string> $groups */
    private function encode(array $groups): string
    {
        return (string)json_encode(array_values($groups), JSON_UNESCAPED_UNICODE);
    }
}
