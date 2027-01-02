<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCP\IGroupManager;
use OCP\IUser;
use Psr\Log\LoggerInterface;
use Throwable;

final class PreviewAccess
{
    public const DPO_GROUP = 'Datenschutzbeauftragte';

    public function __construct(
        private IGroupManager $groups,
        private LoggerInterface $logger,
        private ?OrganizationAuthorizationGateway $organization = null,
    )
    {
    }

    /** Die Ausnahme für die eigene Navigation gilt auch bei besetzter DPO-Gruppe. */
    public function canSeeAllApps(IUser $user): bool
    {
        try
        {
            $actorGroups = array_map('strval', $this->groups->getUserGroupIds($user));
            foreach ($this->organization?->peerGroups('suite.menu') ?? [] as $scopeGroup) {
                if (in_array($scopeGroup, $actorGroups, true)) {
                    return true;
                }
            }
            return $this->groups->isAdmin($user->getUID())
                || $this->groups->get(self::DPO_GROUP)?->inGroup($user) === true;
        }
        catch (Throwable)
        {
            $this->logger->warning('OrgSuite konnte die Sichtbarkeit aller Menüziele nicht prüfen.');
            return false;
        }
    }

    public function canPreview(?IUser $actor): bool
    {
        if ($actor === null)
        {
            return false;
        }
        try
        {
            $actorGroups = array_map('strval', $this->groups->getUserGroupIds($actor));
            foreach ($this->organization?->peerGroups('suite.preview') ?? [] as $scopeGroup) {
                if (in_array($scopeGroup, $actorGroups, true)) {
                    return true;
                }
            }
            $group = $this->groups->get(self::DPO_GROUP);
            if ($group?->inGroup($actor) === true)
            {
                return true;
            }
            return $this->groups->isAdmin($actor->getUID()) && $this->adminFallbackActive();
        }
        catch (Throwable)
        {
            $this->logger->warning('OrgSuite konnte die Vorschaurolle nicht prüfen.');
            return false;
        }
    }

    /** Der Matrix-Provider verwendet dieselbe Prüfung für den aktuellen Gruppenstand. */
    public function adminFallbackActive(): bool
    {
        $group = $this->groups->get(self::DPO_GROUP);
        return $group === null || $group->searchUsers('', 1) === [];
    }
}
