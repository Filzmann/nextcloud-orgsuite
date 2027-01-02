<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;
use OCA\OrgSuite\PublicApi\V1\Contract;
use OCA\OrgSuite\Service\OrganizationAuthorizationGateway;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Reicht die Hub-Zeilen in die kanonische Autorisierung von flz_organization
 * durch (AuthorizationChangeService V1, Scopes suite.menu / suite.preview);
 * es gibt keine app-lokale Zweitablage. Zeilen anderer Apps und unbekannte
 * Capability-Keys werden abgelehnt.
 */
final class OrgSuitePermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const SCOPE_BY_PERMISSION = [
        'suite_menu_all' => 'suite.menu',
        'suite_preview' => 'suite.preview',
    ];

    public function __construct(
        private OrganizationAuthorizationGateway $organization,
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
            && isset(self::SCOPE_BY_PERMISSION[$permission]);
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
        return $this->change($permission, $appId, $group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        return $this->change($permission, $appId, $group, false);
    }

    /** @return array{before: string, after: string} */
    private function change(string $permission, string $appId, string $group, bool $grant): array
    {
        if (!$this->supportsDetailed('', '', $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $scope = self::SCOPE_BY_PERMISSION[$permission];
        $result = $grant
            ? $this->organization->grantPeerGroup($scope, $group)
            : $this->organization->revokePeerGroup($scope, $group);
        if ($result === null) {
            throw new DomainException('flz_organization V1 (AuthorizationChangeService) ist nicht verfügbar; die Zeile bleibt unverändert.');
        }
        return $result;
    }
}
