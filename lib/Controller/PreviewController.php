<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Controller;

use OCA\OrgSuite\AppInfo\Application;
use OCA\OrgSuite\Service\AccountPreview;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

final class PreviewController extends Controller
{
    public function __construct(
        IRequest $request,
        private AccountPreview $preview,
        private IURLGenerator $url,
    )
    {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Der Link im Kontomenü öffnet ausschließlich das leere Formular. */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse
    {
        return $this->renderPreview(null);
    }

    #[NoAdminRequired]
    public function show(string $uid = ''): TemplateResponse
    {
        return $this->renderPreview($uid);
    }

    private function renderPreview(?string $uid): TemplateResponse
    {
        $result = $this->preview->view($uid);
        return new TemplateResponse(
            Application::APP_ID,
            'preview',
            $result['params'] + [
                'status' => $result['status'],
                'url' => $this->url->linkToRoute('orgsuite.preview.index'),
            ],
            TemplateResponse::RENDER_AS_USER,
            $result['status'],
            ['Cache-Control' => 'private, no-store'],
        );
    }
}
