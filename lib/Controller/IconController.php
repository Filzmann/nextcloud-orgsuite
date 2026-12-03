<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use InvalidArgumentException;
use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Http\SvgResponse;
use OCA\OrgSuite\Service\SuiteIconService;
use OCA\OrgSuite\Service\SuiteIconUploadService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\FileDisplayResponse;
use OCP\AppFramework\Http\NotFoundResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;

/**
 * Zweck: Liefert das Suite-Icon: ein admin-hochgeladenes eigenes Icon, falls vorhanden,
 * sonst das dynamisch gerenderte Monogramm-SVG aus der jeweiligen Suite-Bezeichnung.
 * Vertrag: GET /apps/orgsuite/icon/{suite}.svg für angemeldete Personen ohne Adminrecht;
 * unbekannte Suites werden mit 404 abgelehnt. Antworten tragen no-cache + ETag, damit
 * Änderungen sofort sichtbar werden; hochgeladene SVGs werden zusätzlich per CSP ohne
 * Skript-Ausführung ausgeliefert. Das Icon erteilt keine Rechte.
 */
final class IconController extends Controller {
    public function __construct(
        IRequest $request,
        private SuiteIconService $icons,
        private SuiteIconUploadService $uploads,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function show(string $suite): Response {
        if (!in_array($suite, SuiteIconService::SUITES, true)) {
            return new NotFoundResponse();
        }

        $custom = $this->uploads->customIconFile($suite);
        if ($custom !== null) {
            return new FileDisplayResponse($custom, Http::STATUS_OK, [
                'Content-Type' => $custom->getExtension() === 'svg' ? 'image/svg+xml' : 'image/png',
                'Cache-Control' => 'private, no-cache',
                'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:",
            ]);
        }

        try {
            $svg = $this->icons->svg($suite);
        } catch (InvalidArgumentException) {
            return new NotFoundResponse();
        }

        $etag = '"' . hash('sha256', $svg) . '"';
        $headers = [
            'ETag' => $etag,
            'Cache-Control' => 'private, no-cache',
        ];
        if (trim($this->request->getHeader('If-None-Match')) === $etag) {
            return new Response(Http::STATUS_NOT_MODIFIED, $headers);
        }

        return new SvgResponse($svg, Http::STATUS_OK, $headers);
    }
}
