<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteAvailabilityService;
use OCA\OrgSuite\Service\SuiteIconUploadService;
use OCA\OrgSuite\Service\SuiteLabelSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Geschützte Admin-API für die sichtbaren Suite-Bezeichnungen (FLZ und BR/Gremien)
 * und die Übersicht der Suite-Einstellungen. Vertrag: settings() meldet pro Suite,
 * ob sie verfügbar ist (mindestens eine Katalog-App installiert) und ob ein eigenes
 * Icon hochgeladen ist; die Administration blendet nicht verfügbare Suites aus.
 * save() persistiert nur übergebene Bezeichnungen und nur für verfügbare Suites.
 */
final class SuiteLabelAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private SuiteLabelSettingsService $labels,
        private SuiteAvailabilityService $availability,
        private SuiteIconUploadService $uploads,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function settings(): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        $availability = $this->availability->availability();
        $suites = [];
        foreach (SuiteAvailabilityService::SUITES as $suite) {
            $suites[$suite] = [
                'available' => $availability[$suite],
                'customIcon' => $this->uploads->hasCustomIcon($suite),
                'iconUrl' => $this->url->linkToRoute(Application::APP_ID . '.icon.show', ['suite' => $suite]),
            ];
        }
        return new JSONResponse([
            'flzLabel' => $this->labels->flzLabel(),
            'brLabel' => $this->labels->brLabel(),
            'dsLabel' => $this->labels->dsLabel(),
            'suites' => $suites,
        ]);
    }

    public function save(?string $flzLabel = null, ?string $brLabel = null, ?string $dsLabel = null): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        try {
            if ($flzLabel !== null) {
                $this->assertAvailable('flz');
                $this->labels->saveFlzLabel($flzLabel);
            }
            if ($brLabel !== null) {
                $this->assertAvailable('br');
                $this->labels->saveBrLabel($brLabel);
            }
            if ($dsLabel !== null) {
                $this->assertAvailable('ds');
                $this->labels->saveDsLabel($dsLabel);
            }
        } catch (InvalidArgumentException $error) {
            return new JSONResponse(['error' => $this->l10n->t($error->getMessage())], 400);
        }
        return new JSONResponse([
            'flzLabel' => $this->labels->flzLabel(),
            'brLabel' => $this->labels->brLabel(),
            'dsLabel' => $this->labels->dsLabel(),
        ]);
    }

    private function assertAvailable(string $suite): void {
        if (!$this->availability->isSuiteAvailable($suite)) {
            throw new InvalidArgumentException('Die Suite ist nicht verfügbar, solange keine Katalog-Apps installiert sind.');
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
