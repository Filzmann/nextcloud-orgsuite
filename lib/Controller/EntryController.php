<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\SuiteVisibility;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\NotFoundResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Zweck: Leitet einen Suite-Einstieg auf die erste fuer die aktuelle Person aktivierte Fachapp weiter.
 * Vertrag: Die Weiterleitung erteilt keine Rechte; der Zielcontroller prueft den fachlichen Zugriff erneut.
 */
final class EntryController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $userSession,
        private IURLGenerator $url,
        private SuiteVisibility $visibility,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function flz(): RedirectResponse|NotFoundResponse {
        return $this->redirectToSuite('flz');
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function br(): RedirectResponse|NotFoundResponse {
        return $this->redirectToSuite('br');
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function ds(): RedirectResponse|NotFoundResponse {
        return $this->redirectToSuite('ds');
    }

    private function redirectToSuite(string $suite): RedirectResponse|NotFoundResponse {
        $user = $this->userSession->getUser();
        if ($user === null) {
            return new NotFoundResponse();
        }

        $route = $this->visibility->entryRoute($suite, $user);
        return $route === null
            ? new NotFoundResponse()
            : new RedirectResponse($this->url->linkToRoute($route));
    }
}
