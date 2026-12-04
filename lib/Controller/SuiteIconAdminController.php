<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteAvailabilityService;
use OCA\OrgSuite\Service\SuiteIconUploadService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Geschützte Admin-API für eigene Suite-Icons (Upload/Entfernen pro Suite).
 * Vertrag: Nur Nextcloud-Admins, Schreibzugriffe behalten den CSRF-Schutz des
 * Frameworks bei; nur Suites mit mindestens einer installierten Katalog-App;
 * nur validierte SVG/PNG-Uploads (siehe SuiteIconUploadService). Schreibzugriffe
 * auf nicht verfügbare Suites werden mit 400 abgelehnt und verändern nichts.
 */
final class SuiteIconAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private SuiteIconUploadService $uploads,
        private SuiteAvailabilityService $availability,
        private IL10N $l10n,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function save(string $suite): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        $unavailable = $this->assertWritableSuite($suite);
        if ($unavailable !== null) return $unavailable;

        $upload = $this->request->getUploadedFile('icon');
        if (!is_array($upload) || !isset($upload['tmp_name'])) {
            return $this->invalid('Die Icon-Datei fehlt oder ist leer.');
        }
        try {
            $mime = $this->uploads->store($suite, $upload);
        } catch (InvalidArgumentException $error) {
            return $this->invalid($error->getMessage());
        }
        return new JSONResponse(['suite' => $suite, 'mime' => $mime, 'customIcon' => true]);
    }

    public function delete(string $suite): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        $unavailable = $this->assertWritableSuite($suite);
        if ($unavailable !== null) return $unavailable;

        if (!$this->uploads->hasCustomIcon($suite)) {
            return new JSONResponse(['error' => $this->l10n->t('Kein eigenes Icon vorhanden.')], 404);
        }
        $this->uploads->remove($suite);
        return new JSONResponse(['suite' => $suite, 'customIcon' => false]);
    }

    private function assertWritableSuite(string $suite): ?JSONResponse {
        if (!in_array($suite, SuiteIconUploadService::SUITES, true)) {
            return $this->invalid('Unbekannte Suite für das App-Icon.');
        }
        if (!$this->availability->isSuiteAvailable($suite)) {
            return $this->invalid('Die Suite ist nicht verfügbar, solange keine Katalog-Apps installiert sind.');
        }
        return null;
    }

    private function invalid(string $message): JSONResponse {
        return new JSONResponse(['error' => $this->l10n->t($message)], 400);
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }

    private function denied(): JSONResponse {
        return new JSONResponse(['error' => $this->l10n->t('Keine Berechtigung.')], 403);
    }
}
