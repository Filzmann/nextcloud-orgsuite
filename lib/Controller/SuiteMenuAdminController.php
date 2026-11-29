<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteMenuSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

/** Geschützte Admin-API für den Suite-Menü-Schalter (FLZ/BR-Navigation an/aus). */
final class SuiteMenuAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private SuiteMenuSettingsService $menu,
        private IL10N $l10n,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function settings(): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        return new JSONResponse(['menuEnabled' => $this->menu->menuEnabled()]);
    }

    public function save(string $menuEnabled): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        try {
            $stored = $this->menu->saveMenuEnabled($menuEnabled);
            return new JSONResponse(['menuEnabled' => $stored === '1']);
        } catch (InvalidArgumentException $error) {
            return new JSONResponse(['error' => $this->l10n->t($error->getMessage())], 400);
        }
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }

    private function denied(): JSONResponse {
        return new JSONResponse(['error' => $this->l10n->t('Keine Berechtigung.')], 403);
    }
}
