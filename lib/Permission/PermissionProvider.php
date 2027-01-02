<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider as ProviderContract;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;
use OCA\OrgSuite\PublicApi\V1\Contract;
use OCA\OrgSuite\Service\PreviewAccess;
use OCP\IL10N;
use Throwable;

final class PermissionProvider implements ProviderContract
{
    public function __construct(
        private PreviewAccess $access,
        private IL10N $l10n,
        private ?\OCA\OrgSuite\Service\SuitePermissionOverrideService $overrides = null,
    )
    {
    }

    public function descriptor(): PermissionProviderDescriptor
    {
        return new PermissionProviderDescriptor(Contract::APP_ID, 'Filzmann Hub', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult
    {
        try
        {
            $fallback = $this->access->adminFallbackActive();
        }
        catch (Throwable)
        {
            return new PermissionProviderResult([], false, [
                $this->l10n->t('Die Gruppe der Datenschutzbeauftragten konnte nicht geprüft werden.'),
            ]);
        }
        $dpo = PermissionCondition::group(PreviewAccess::DPO_GROUP);
        $allMenus = PermissionCondition::any([
            $dpo,
            PermissionCondition::nextcloudAdmin(),
        ]);
        return new PermissionProviderResult([
            $this->rule('suite_menu_all', $this->l10n->t('Alle aktiven Menüziele sehen'), $allMenus),
            $this->rule('suite_preview', $this->l10n->t('Ansichten anderer Konten prüfen'), $fallback ? $allMenus : $dpo),
        ]);
    }

    private function rule(string $permission, string $label, PermissionCondition $condition): PermissionRule
    {
        // App-lokale Gruppen-Overrides aus der Berechtigungsmatrix erweitern die Bedingung alternativ.
        $overrideGroups = $this->overrides?->overrides()[$permission] ?? [];
        if ($overrideGroups !== []) {
            $condition = PermissionCondition::any([$condition, ...array_map(static fn(string $g): PermissionCondition => PermissionCondition::group($g), $overrideGroups)]);
        }
        return new PermissionRule(
            'suite',
            'Filzmann Hub',
            $this->l10n->t('Navigation und schreibgeschützte Vorschau'),
            $permission,
            $label,
            'allow',
            'orgsuite',
            $condition,
            PreviewAccess::class,
            'high',
        );
    }
}
