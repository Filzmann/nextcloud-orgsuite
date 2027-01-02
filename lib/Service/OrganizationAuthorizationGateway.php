<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCP\App\IAppManager;
use OCP\Server;
use Psr\Log\LoggerInterface;

/** Fail-closed consumer of the public flz_organization V1 authorization contract (read + write-through). */
class OrganizationAuthorizationGateway
{
    private const PROVIDER_APP_ID = 'flz_organization';

    public function __construct(
        private IAppManager $apps,
        private LoggerInterface $logger,
    )
    {
    }

    /** @return list<string> Peer-Gruppen eines Autorisierungsumfangs; fail-closed leer. */
    public function peerGroups(string $scope): array
    {
        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true)
                || !class_exists('OCA\\\\FlzOrganization\\\\PublicApi\\\\V1\\\\OrganizationAuthorizationService'))
            {
                return [];
            }
            $service = Server::get('OCA\\\\FlzOrganization\\\\PublicApi\\\\V1\\\\OrganizationAuthorizationService');
            if (!$service instanceof \OCA\FlzOrganization\PublicApi\V1\OrganizationAuthorizationService)
            {
                return [];
            }
            return array_values(array_map('strval', $service->peerGroups($scope)));
        }
        catch (\Throwable $error)
        {
            $this->logger->warning('OrgSuite authorization scope unavailable', [
                'app' => 'orgsuite',
                'provider' => self::PROVIDER_APP_ID,
                'scope' => $scope,
                'exceptionClass' => $error::class,
            ]);
            return [];
        }
    }

    /**
     * Kanonische Schreib-Durchreichung in flz_organization; null wenn der V1-Vertrag nicht verfügbar ist.
     * @return array{before: string, after: string}|null
     */
    public function grantPeerGroup(string $scope, string $groupId): ?array
    {
        return $this->changePeerGroup($scope, $groupId, true);
    }

    /** @return array{before: string, after: string}|null */
    public function revokePeerGroup(string $scope, string $groupId): ?array
    {
        return $this->changePeerGroup($scope, $groupId, false);
    }

    /** @return array{before: string, after: string}|null */
    private function changePeerGroup(string $scope, string $groupId, bool $grant): ?array
    {
        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true)
                || !class_exists('OCA\\\\FlzOrganization\\\\PublicApi\\\\V1\\\\AuthorizationChangeService'))
            {
                return null;
            }
            $service = Server::get('OCA\\\\FlzOrganization\\\\PublicApi\\\\V1\\\\AuthorizationChangeService');
            if (!$service instanceof \OCA\FlzOrganization\PublicApi\V1\AuthorizationChangeService)
            {
                return null;
            }
            return $grant
                ? $service->grantPeerGroup($scope, $groupId)
                : $service->revokePeerGroup($scope, $groupId);
        }
        catch (\Throwable $error)
        {
            $this->logger->warning('OrgSuite authorization change unavailable', [
                'app' => 'orgsuite',
                'provider' => self::PROVIDER_APP_ID,
                'scope' => $scope,
                'exceptionClass' => $error::class,
            ]);
            return null;
        }
    }
}
