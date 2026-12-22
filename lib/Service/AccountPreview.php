<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\IUserManager;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;
use Throwable;

final class AccountPreview
{
    public function __construct(
        private IUserSession $session,
        private IUserManager $users,
        private PreviewAccess $access,
        private IAppManager $apps,
        private SuiteNavigation $navigation,
        private SuiteVisibility $visibility,
        private ProductFamilyReader $reader,
        private SuiteMenuSettingsService $menu,
        private LoggerInterface $logger,
    )
    {
    }

    /** @return array{status:int,params:array<string,mixed>} */
    public function view(?string $uid): array
    {
        if (!$this->access->canPreview($this->session->getUser()))
        {
            return ['status' => 403, 'params' => []];
        }
        if ($uid === null)
        {
            return ['status' => 200, 'params' => []];
        }
        if (trim($uid) === '' || strlen($uid) > 255 || preg_match('/[\x00-\x1f\x7f]/u', $uid) !== 0)
        {
            return ['status' => 400, 'params' => []];
        }
        try
        {
            $target = $this->users->get($uid);
            if ($target === null || !$target->isEnabled() || $target->getUID() !== $uid)
            {
                return ['status' => 404, 'params' => []];
            }

            $views = $this->visibility->preview($target, $this->reader);
            $menus = [];
            if ($this->menu->menuEnabled() && $this->apps->isEnabledForUser(Application::APP_ID, $target))
            {
                foreach ($this->navigation->forUser($target, $views) as $suite => $definition)
                {
                    if ($definition['items'] !== [])
                    {
                        $menus[$suite] = [
                            'label' => $definition['label'],
                            'items' => array_column($definition['items'], 'label'),
                        ];
                    }
                }
            }
            return [
                'status' => 200,
                'params' => [
                    'uid' => $uid,
                    'menus' => $menus,
                    'views' => $views,
                ],
            ];
        }
        catch (Throwable)
        {
            $this->logger->warning('OrgSuite konnte die Kontovorschau nicht ermitteln.');
            return ['status' => 503, 'params' => []];
        }
    }
}
