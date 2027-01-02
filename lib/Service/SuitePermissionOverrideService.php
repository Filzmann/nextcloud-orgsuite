<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\PublicApi\V1\Contract;
use OCP\IAppConfig;
use OCP\IGroupManager;

/**
 * App-lokale Gruppen-Overrides für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: AppConfig-Schlüssel permission_group_overrides (JSON v1,
 * capability => list<string> groupIds). Overrides erweitern die DPO-/Admin-
 * Bedingungen der Suite-Zeilen; die Admin-Fallback-Logik bleibt unverändert.
 */
final class SuitePermissionOverrideService
{
    public const KEY = 'permission_group_overrides';

    public const MENU_ALL = 'suite_menu_all';
    public const PREVIEW = 'suite_preview';

    public const CONFIGURABLE = [
        self::MENU_ALL,
        self::PREVIEW,
    ];

    public function __construct(
        private IAppConfig $config,
        private IGroupManager $groups,
    ) {
    }

    /** @return array<string, list<string>> capability => Gruppen */
    public function overrides(): array
    {
        $raw = $this->config->getValueString(Contract::APP_ID, self::KEY, '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || ($decoded['version'] ?? null) !== 1 || !is_array($decoded['overrides'] ?? null)) {
            return [];
        }
        $result = [];
        foreach ($decoded['overrides'] as $capability => $groupIds) {
            if (!is_string($capability) || !in_array($capability, self::CONFIGURABLE, true) || !is_array($groupIds)) {
                continue;
            }
            $result[$capability] = array_values(array_unique(array_map('strval', $groupIds)));
        }
        return $result;
    }

    /** @param list<string> $actorGroups */
    public function hasAnyCapability(array $actorGroups, array $capabilities): bool
    {
        $groups = array_fill_keys(array_map('strval', $actorGroups), true);
        foreach ($this->overrides() as $capability => $groupIds) {
            if (!in_array($capability, $capabilities, true)) {
                continue;
            }
            foreach ($groupIds as $groupId) {
                if (isset($groups[$groupId])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Schreibzugriff der Berechtigungsmatrix: trägt die Gruppe für die Capability ein bzw. aus.
     *
     * @return array{before: list<string>, after: list<string>}
     */
    public function setGroupAssigned(string $capability, string $groupId, bool $grant): array
    {
        if (!in_array($capability, self::CONFIGURABLE, true)) {
            throw new \InvalidArgumentException('Unbekannte Suite-Berechtigung.');
        }
        if ($groupId === '' || $this->groups->get($groupId) === null) {
            throw new \InvalidArgumentException('Die Gruppe existiert nicht in Nextcloud.');
        }
        $overrides = $this->overrides();
        $before = $overrides[$capability] ?? [];
        $set = array_fill_keys($before, true);
        if ($grant) {
            $set[$groupId] = true;
        } else {
            unset($set[$groupId]);
        }
        $overrides[$capability] = array_keys($set);
        ksort($overrides);
        $this->config->setValueString(
            Contract::APP_ID,
            self::KEY,
            (string)json_encode(['version' => 1, 'overrides' => $overrides], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
        return ['before' => array_values($before), 'after' => array_values($overrides[$capability])];
    }
}
