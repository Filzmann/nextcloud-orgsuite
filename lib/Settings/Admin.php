<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Settings;

use OCA\OrgSuite\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Settings\ISettings;
use OCP\Util;

/** Zweck: Bindet die organisationsweiten Suite-Einstellungen in den Nextcloud-Adminbereich ein. */
final class Admin implements ISettings {
    private const ORGANIZATION_APP_ID = 'flz_organization';

    public function __construct(
        private IAppManager $appManager,
        private IUserSession $userSession,
        private IURLGenerator $url,
    ) {}

    public function getForm(): TemplateResponse {
        Util::addScript('orgsuite', 'suite-label-admin');
        Util::addScript('orgsuite', 'suite-icon-admin');
        Util::addScript('orgsuite', 'suite-menu-admin');
        Util::addScript('orgsuite', 'external-links-admin');
        Util::addStyle('orgsuite', 'external-links-admin');
        return new TemplateResponse(Application::APP_ID, 'admin', [
            'organizationAdminUrl' => $this->organizationAdminUrl(),
        ]);
    }

    /** Link zur Organisationsverwaltung nur, wenn flz_organization für die aktuelle Sitzung aktiviert ist (sonst wirft linkToRoute). */
    private function organizationAdminUrl(): ?string {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->appManager->isEnabledForUser(self::ORGANIZATION_APP_ID, $user)) {
            return null;
        }
        return $this->url->linkToRoute(self::ORGANIZATION_APP_ID . '.admin.index');
    }

    public function getSection(): string {
        return Application::APP_ID;
    }

    public function getPriority(): int {
        return 20;
    }
}
