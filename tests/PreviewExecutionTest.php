<?php

declare(strict_types=1);

namespace Psr\Log
{
    interface LoggerInterface {}
}

namespace OCP\EventDispatcher
{
    class Event {}
    interface IEventListener {}
    interface IEventDispatcher {}
}

namespace OCP\Navigation\Events
{
    class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
}

namespace OCP\App
{
    interface IAppManager {}
}

namespace OCP
{
    interface IUser {}
    interface IUserSession {}
    interface IUserManager {}
    interface IGroupManager {}
    interface IAppConfig {}
    interface IURLGenerator {}
    interface IRequest {}
    interface INavigationManager
    {
        public const TYPE_APPS = 'link';
        public const TYPE_SETTINGS = 'settings';
    }
}

namespace OCP\AppFramework
{
    class Controller
    {
        public function __construct(string $app, \OCP\IRequest $request) {}
    }
}

namespace OCP\AppFramework\Http
{
    class TemplateResponse
    {
        public const RENDER_AS_USER = 'user';
        public function __construct(
            public string $app,
            public string $template,
            public array $params = [],
            string $renderAs = 'user',
            public int $status = 200,
            public array $headers = [],
        ) {}
    }
}

namespace OCA\OrgSuite\AppInfo
{
    final class Application
    {
        public const APP_ID = 'orgsuite';
    }
}

namespace
{
    use OCA\OrgSuite\Listener\NavigationListener;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCA\OrgSuite\Service\SuiteTargetCatalog;
    use OCA\OrgSuite\Service\SuiteLabelSettingsService;
    use OCA\OrgSuite\Service\SuiteMenuSettingsService;
    use OCA\OrgSuite\Tests\Support\FakeL10N;
    use OCP\IUser;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\fakeProductFamilyReader;

    final class PreviewUser implements IUser
    {
        public function __construct(private string $id, private bool $enabled = true) {}
        public function getUID(): string
        {
            return $this->id;
        }
        public function isEnabled(): bool
        {
            return $this->enabled;
        }
    }

    $session = new class implements OCP\IUserSession
    {
        public ?IUser $actor = null;
        public function getUser(): ?IUser
        {
            return $this->actor;
        }
    };
    $groups = new class implements OCP\IGroupManager
    {
        public ?array $members = ['dpo'];
        public bool $failure = false;
        public function get(string $name): ?self
        {
            if ($this->failure)
            {
                throw new RuntimeException('Gruppenverzeichnis nicht verfügbar');
            }
            return $name === 'Datenschutzbeauftragte' && $this->members !== null ? $this : null;
        }
        public function inGroup(IUser $user): bool
        {
            return in_array($user->getUID(), $this->members, true);
        }
        public function searchUsers(string $term, int $limit): array
        {
            return array_map(static fn(string $id): IUser => new PreviewUser($id), $this->members);
        }
        public function isAdmin(string $id): bool
        {
            return $id === 'admin';
        }
        public function getUserGroupIds(IUser $user): array
        {
            return $this->members !== null && in_array($user->getUID(), $this->members, true) ? ['Datenschutzbeauftragte'] : [];
        }
    };
    $apps = new class implements OCP\App\IAppManager
    {
        public function isEnabledForUser(string $app, IUser $user): bool
        {
            return $app === 'orgsuite' || (in_array($app, ['flzplaner', 'flz_berichte', 'flzcalendar'], true) && $user->getUID() === 'target');
        }
        public function isEnabledForAnyone(string $app): bool
        {
            return in_array($app, ['orgsuite', 'flzcalendar', 'flzplaner', 'flz_berichte'], true);
        }
    };
    $navigation = new class implements OCP\INavigationManager
    {
        public array $entries = [];
        public function add(callable $entry): void
        {
            $item = $entry();
            $this->entries[$item['id']] = $item;
        }
    };
    $url = new class implements OCP\IURLGenerator
    {
        public function linkToRoute(string $route, array $arguments = []): string
        {
            return '/route/' . $route;
        }
        public function imagePath(string $app, string $file): string
        {
            return '/image/' . $file;
        }
    };
    $config = new class implements OCP\IAppConfig
    {
        public string $menu = '1';
        public function getValueString(string $app, string $key, string $default = ''): string
        {
            return $key === 'menu_enabled' ? $this->menu : $default;
        }
    };
    $l10n = new FakeL10N();
    $labels = new SuiteLabelSettingsService($config);
    $menu = new SuiteMenuSettingsService($config);
    $catalog = new SuiteCatalogProvider(new SuiteTargetCatalog(fakeProductFamilyReader(), $l10n));
    $logger = new class implements Psr\Log\LoggerInterface
    {
        public function warning(string $message): void {}
    };
    $access = new OCA\OrgSuite\Service\PreviewAccess($groups, $logger);
    $dispatcher = new class implements OCP\EventDispatcher\IEventDispatcher
    {
        public bool $allow = true;
        public bool $duplicate = false;
        public bool $malformed = false;
        public bool $failed = false;
        public bool $registrationError = false;
        public ?array $replacement = null;
        public array $queries = [];
        public function dispatchTyped(object $event): void
        {
            assertSameValue('1.0', $event->contractVersion(), 'Vertragsversion');
            if ($this->registrationError)
            {
                throw new RuntimeException('Registrierung fehlgeschlagen');
            }
            $callback = function (IUser $target, bool $includeControls): array
            {
                $this->queries[] = [$target->getUID(), $includeControls];
                if ($this->failed)
                {
                    throw new RuntimeException('Anbieter nicht verfügbar');
                }
                return $this->replacement ?? [
                    'visible' => $this->malformed ? 'true' : $this->allow,
                    'complete' => true,
                    'sections' => $includeControls && $this->allow ? [
                        ['label' => 'Übersicht', 'controls' => ['Filter', 'Bearbeiten']],
                    ] : [],
                ];
            };
            $event->register('flzplaner', $callback);
            $event->register('flz_berichte', $callback);
            if ($this->duplicate)
            {
                $event->register('flzplaner', $callback);
            }
        }
    };
    $visibility = new OCA\OrgSuite\Service\SuiteVisibility($catalog, $apps, $access, $dispatcher, $logger);
    $listener = new NavigationListener($session, $navigation, $url, $visibility, $labels, $menu, $access, $l10n);

    $entriesFor = static function (?string $uid) use ($navigation, $session, $listener): array
    {
        $session->actor = $uid === null ? null : new PreviewUser($uid);
        $navigation->entries = [];
        $listener->handle(new LoadAdditionalEntriesEvent());
        return $navigation->entries;
    };
    $dpo = $entriesFor('dpo');
    assertSameValue('settings', $dpo['orgsuite-preview']['type'] ?? null, 'DPO benötigt eine Vorschau im Kontomenü.');
    assertSameValue('/route/orgsuite.preview.index', $dpo['orgsuite-preview']['href'] ?? null, 'Vorschau muss erreichbar sein.');
    assertSameValue(['orgsuite-flz'], array_keys($entriesFor('admin')), 'Admin sieht die Apps, mit DPO aber keine Vorschau.');
    assertSameValue([], $entriesFor(null), 'Keine Gastvorschau.');
    assertSameValue([], $entriesFor('other'), 'Keine Rechte für andere Personen.');
    assertSameValue(['orgsuite-flz'], array_keys($entriesFor('target')), 'Nur für die Person verfügbare Suite.');
    $dispatcher->allow = false;
    assertSameValue([], $entriesFor('target'), 'Fachlich verweigerte App darf keinen Haupteinstieg erzeugen.');
    $dispatcher->allow = true;
    assertSameValue('flzplaner.page.index', $visibility->entryRoute('flz', new PreviewUser('target')), 'Fehlenden Anbieter überspringen.');
    foreach (['duplicate', 'malformed', 'failed', 'registrationError'] as $problem)
    {
        $broken = clone $dispatcher;
        $broken->$problem = true;
        $fallback = new OCA\OrgSuite\Service\SuiteVisibility($catalog, $apps, $access, $broken, $logger);
        $target = new PreviewUser('target');
        assertSameValue(null, $fallback->entryRoute('flz', $target), 'Kein fachlicher Zugriff bei ' . $problem);
        $failedViews = $fallback->preview($target, fakeProductFamilyReader());
        assertSameValue(null, $failedViews['flzplaner']['visible'], 'Unbekannte Sicht bei ' . $problem);
    }
    $groups->members = [];
    assertSameValue(true, isset($entriesFor('admin')['orgsuite-preview']), 'Admin bei leerer Gruppe.');
    $groups->members = null;
    assertSameValue(true, isset($entriesFor('admin')['orgsuite-preview']), 'Admin bei fehlender Gruppe.');
    $groups->failure = true;
    assertSameValue(false, isset($entriesFor('admin')['orgsuite-preview']), 'Gruppenfehler sperrt Admin-Fallback.');

    $groups->failure = false;
    $groups->members = ['dpo'];
    $session->actor = new PreviewUser('dpo');
    $users = new class implements OCP\IUserManager
    {
        public array $lookups = [];
        public function get(string $id): ?IUser
        {
            $this->lookups[] = $id;
            return match ($id)
            {
                'target', 'admin' => new PreviewUser($id),
                'disabled' => new PreviewUser($id, false),
                default => null,
            };
        }
    };
    $request = new class implements OCP\IRequest {};
    $links = new OCA\OrgSuite\Service\ExternalLinkSettingsService($config);
    $suiteNavigation = new OCA\OrgSuite\Service\SuiteNavigation($catalog, $visibility, $url, $links, $labels);
    $preview = new OCA\OrgSuite\Service\AccountPreview($session, $users, $access, $apps, $suiteNavigation, $visibility, fakeProductFamilyReader(), $menu, $logger);
    $controller = new OCA\OrgSuite\Controller\PreviewController($request, $preview, $url);
    $routes = require dirname(__DIR__) . '/appinfo/routes.php';
    $registered = [];
    foreach ($routes['routes'] as $route)
    {
        if ($route['url'] === '/preview')
        {
            $registered[$route['verb']] = $route['name'];
        }
    }
    assertSameValue(['GET' => 'preview#index', 'POST' => 'preview#show'], $registered, 'Formular und POST müssen registriert sein.');
    $post = $controller->show(...);
    assertSameValue(200, $controller->index()->status, 'DPO darf das leere Formular öffnen.');
    assertSameValue([], $users->lookups, 'GET löst kein Konto auf.');
    $method = new ReflectionMethod($controller, 'show');
    assertSameValue([], $method->getAttributes(OCP\AppFramework\Http\Attribute\NoCSRFRequired::class), 'POST benötigt CSRF-Schutz.');
    $result = $post('target');
    assertSameValue(200, $result?->status, 'DPO muss die Vorschau des Zielkontos abrufen können.');
    assertSameValue(['Assistenzplanung'], $result->params['menus']['flz']['items'], 'Zielkonto statt Prüfkonto auswerten.');
    assertSameValue(['flz'], array_keys($result->params['menus']), 'Leere Suite ausblenden.');
    assertSameValue('private, no-store', $result->headers['Cache-Control'], 'Keine Speicherung der Vorschau.');
    assertSameValue(['Filter', 'Bearbeiten'], $result->params['views']['flzplaner']['sections'][0]['controls'] ?? null, 'Die Fachapp muss die Bedienelemente der Zielperson liefern.');
    assertSameValue('Übersicht', $result->params['views']['flz_berichte']['sections'][0]['label'], 'Menüfreie App mit Anbieter simulieren.');
    assertSameValue(null, $result->params['views']['flzcalendar']['visible'], 'Fehlenden Anbieter als unbekannt kennzeichnen.');
    assertSameValue(true, in_array(['target', true], $dispatcher->queries, true), 'Nur Vorschau fragt Bedienelemente ab.');
    assertSameValue('dpo', $session->getUser()->getUID(), 'Sitzung darf nicht wechseln.');
    assertSameValue(['Kalender', 'Assistenzplanung'], $post('admin')->params['menus']['flz']['items'], 'Admin-Ausnahme des Zielkontos.');
    assertSameValue(404, $post('disabled')->status, 'Deaktiviertes Konto verweigern.');
    assertSameValue(404, $post('missing')->status, 'Unbekanntes Konto verweigern.');
    $users->lookups = [];
    assertSameValue(400, $post("target\0")->status, 'Manipulierte Kennung ablehnen.');
    foreach (['other', 'admin', null] as $uid)
    {
        $session->actor = $uid === null ? null : new PreviewUser($uid);
        $denied = $post('target');
        assertSameValue(403, $denied->status, 'Unberechtigte dürfen keine Vorschau abrufen.');
        assertSameValue(['status', 'url'], array_keys($denied->params), 'Keine Projektion bei Verweigerung.');
        assertSameValue('private, no-store', $denied->headers['Cache-Control'], 'Auch Fehler bleiben privat.');
    }
    $session->actor = new PreviewUser('admin');
    $groups->failure = true;
    assertSameValue(403, $post('target')->status, 'Gruppenfehler bei POST sperrt Admin.');
    assertSameValue([], $users->lookups, 'Keine Zielauflösung vor Berechtigung und Prüfung der Kennung.');
    $groups->failure = false;
    $groups->members = [];
    assertSameValue(200, $post('target')->status, 'Admin ohne DPO darf simulieren.');
    $dispatcher->replacement = [
        'visible' => true,
        'complete' => false,
        'sections' => [
            ['label' => '<Übersicht>', 'controls' => ['<Filter>']],
        ],
    ];
    $partial = $post('target');
    assertSameValue([], $entriesFor('target'), 'Menüantworten mit Tasten werden abgelehnt.');
    $session->actor = new PreviewUser('admin');
    foreach ([
        ['label' => 'Erlaubt', 'controls' => [] , 'uid' => 'synthetic'],
        ['label' => 'Erlaubt', 'controls' => ['']],
        ['label' => '', 'controls' => []],
    ] as $invalid)
    {
        $dispatcher->replacement['sections'] = [$invalid];
        $invalidView = $post('target')->params['views']['flzplaner'];
        assertSameValue(null, $invalidView['visible'], 'Ungültige Projektion verweigern.');
        assertSameValue([], $invalidView['sections'], 'Keine Bedienelemente aus fehlerhafter Antwort.');
    }
    $dispatcher->replacement = null;
    $groups->members = ['dpo'];
    assertSameValue(403, $post('target')->status, 'Fallback endet unmittelbar mit DPO-Mitgliedschaft.');

    function p(string $value): void
    {
        echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
    function style(string $app, string $file): void {}
    $render = static function ($response): string
    {
        $l = new class
        {
            public function t(string $text, array $parameters = []): string
            {
                return vsprintf($text, $parameters);
            }
        };
        $_ = $response->params + ['requesttoken' => 'synthetic-token'];
        ob_start();
        $path = dirname(__DIR__) . '/templates/' . $response->template . '.php';
        if (is_file($path))
        {
            require $path;
        }
        return ob_get_clean();
    };
    $html = $render($result);
    $escapedTarget = clone $result;
    $escapedTarget->params['uid'] = 'synthetic<test>';
    assertSameValue(true, str_contains($render($escapedTarget), 'Schreibgeschützte Vorschau für synthetic&lt;test&gt;'), 'Ziel-ID in Nextcloud-Lokalisierung einsetzen und escapen.');
    $partialHtml = $render($partial);
    assertSameValue(true, str_contains($partialHtml, 'Teilvorschau'), 'Objektabhängige Rechte sind als Teilansicht erkennbar.');
    assertSameValue(true, str_contains($partialHtml, '&lt;Filter&gt;'), 'App-Texte werden escaped.');
    assertSameValue(true, str_contains($partialHtml, '&lt;Übersicht&gt;'), 'App-Bereiche werden escaped.');
    assertSameValue(true, str_contains($html, '<button type="button" disabled>Bearbeiten</button>'), 'Zielaktionen erscheinen als inaktive Bedienelemente.');
    assertSameValue(true, str_contains($html, '<summary>Übersicht</summary>'), 'App-Bereiche sind einzeln aufklappbar.');
    assertSameValue(true, str_contains($html, 'Assistenzplanung'), 'Ergebnis muss als Menüansicht sichtbar sein.');
    assertSameValue(true, str_contains($html, 'Bearbeiten'), 'Bedienelement muss als Text sichtbar sein.');
    assertSameValue(true, str_contains($html, 'Sichtbarkeit unbekannt'), 'Fehlende Anbieter kennzeichnen.');
    assertSameValue(false, str_contains($html, 'flzplaner.page.index'), 'Vorschau enthält keine ausführbaren App-Links.');
    assertSameValue(true, str_contains($html, 'name="requesttoken" value="synthetic-token"'), 'POST braucht den nativen CSRF-Token.');
    assertSameValue(false, str_contains($render($controller->index()), '<form'), 'Gesperrte Personen erhalten kein Formular.');
}
