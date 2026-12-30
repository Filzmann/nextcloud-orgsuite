<?php

declare(strict_types=1);

namespace OCA\OrgSuite\Service;

use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
use OCP\App\IAppManager;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IUser;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @phpstan-type View array{visible:?bool,complete:bool,sections:list<array{label:string,controls:list<string>}>}
 */
final class SuiteVisibility
{
    private ?RegisterSuiteViewProvidersEvent $providers = null;

    public function __construct(
        private SuiteCatalogProvider $targets,
        private IAppManager $apps,
        private PreviewAccess $access,
        private IEventDispatcher $dispatcher,
        private LoggerInterface $logger,
    )
    {
    }

    /** @return iterable<array{app:string,route:string,label:string,accessible:bool}> */
    public function visibleTargets(string $suite, IUser $user, ?array $preview = null): iterable
    {
        $all = $this->access->canSeeAllApps($user);
        foreach ($this->targets->forSuite($suite) as $target)
        {
            $app = $target['app'];
            $visible = $preview === null
                ? $this->view($app, $user, false)['visible']
                : ($preview[$app]['visible'] ?? null);
            if ($visible === true || ($all && $this->apps->isEnabledForAnyone($app)))
            {
                yield $target + ['accessible' => $visible === true];
            }
        }
    }

    public function entryRoute(string $suite, IUser $user): ?string
    {
        $firstVisible = null;
        foreach ($this->visibleTargets($suite, $user) as $target)
        {
            $firstVisible ??= $target['route'];
            if ($target['accessible'])
            {
                return $target['route'];
            }
        }
        return $firstVisible;
    }

    /** @return array<string,View&array{label:string}> */
    public function preview(IUser $target, ProductFamilyReader $reader): array
    {
        $views = [];
        foreach ($reader->targetsByFamily(true) as $family)
        {
            foreach ($family as $app)
            {
                $id = $app['app'];
                if (!$this->apps->isEnabledForAnyone($id)
                    || (!$app['menu'] && !$this->providers()->hasRegistration($id)))
                {
                    continue;
                }
                $views[$id] = ['label' => $app['label']] + $this->view($id, $target, true);
            }
        }
        return $views;
    }

    /** @return View */
    private function view(string $app, IUser $user, bool $includeControls): array
    {
        $unknown = [
            'visible' => null,
            'complete' => false,
            'sections' => [],
        ];
        try
        {
            if (!$this->apps->isEnabledForUser($app, $user))
            {
                return [
                    'visible' => false,
                    'complete' => true,
                    'sections' => [],
                ];
            }
            $provider = $this->providers()->provider($app);
            if ($provider === null)
            {
                return $unknown;
            }
            $view = $provider($user, $includeControls);
            if ($this->validView($view, $includeControls))
            {
                return $view;
            }
            $this->logger->warning('Ungültige OrgSuite-Sichtprüfung.', ['appId' => $app]);
        }
        catch (Throwable)
        {
            $this->logger->warning('OrgSuite-Sichtprüfung fehlgeschlagen.', ['appId' => $app]);
        }
        return $unknown;
    }

    private function providers(): RegisterSuiteViewProvidersEvent
    {
        if ($this->providers === null)
        {
            $event = new RegisterSuiteViewProvidersEvent();
            try
            {
                $this->dispatcher->dispatchTyped($event);
                $this->providers = $event;
            }
            catch (Throwable)
            {
                $this->logger->warning('OrgSuite-Sichtanbieter konnten nicht registriert werden.');
                $this->providers = new RegisterSuiteViewProvidersEvent();
            }
        }
        return $this->providers;
    }

    private function validView(mixed $view, bool $includeControls): bool
    {
        if (!is_array($view) || count($view) !== 3
            || !is_bool($view['visible'] ?? null) || !is_bool($view['complete'] ?? null)
            || !is_array($view['sections'] ?? null) || !array_is_list($view['sections'])
            || ((!$view['visible'] || !$includeControls) && $view['sections'] !== []))
        {
            return false;
        }
        foreach ($view['sections'] as $section)
        {
            if (!is_array($section) || count($section) !== 2
                || !$this->validLabel($section['label'] ?? null)
                || !is_array($section['controls'] ?? null) || !array_is_list($section['controls']))
            {
                return false;
            }
            foreach ($section['controls'] as $control)
            {
                if (!$this->validLabel($control))
                {
                    return false;
                }
            }
        }
        return true;
    }

    private function validLabel(mixed $label): bool
    {
        return is_string($label) && trim($label) !== ''
            && preg_match('/^[^\x00-\x1f\x7f]{1,200}$/uD', $label) === 1;
    }
}
