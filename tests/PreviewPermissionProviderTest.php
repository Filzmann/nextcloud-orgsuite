<?php

declare(strict_types=1);

namespace OCP\EventDispatcher
{
    class Event {}
    interface IEventListener {}
}

namespace OCP
{
    interface IGroupManager {}
}

namespace Psr\Log
{
    interface LoggerInterface {}
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1
{
    interface PermissionProvider
    {
        public function descriptor(): PermissionProviderDescriptor;
        public function collect(): PermissionProviderResult;
    }

    final class PermissionProviderDescriptor
    {
        public function __construct(public string $appId, public string $name, public string $version, public array $capabilities) {}

        public function contractVersion(): string
        {
            return $this->version;
        }
    }

    final class PermissionProviderResult
    {
        public function __construct(public array $rules, public bool $complete = true, public array $warnings = []) {}
    }

    final class PermissionCondition
    {
        public function __construct(public array $roles) {}

        public static function group(string $group): self
        {
            return new self([$group]);
        }

        public static function nextcloudAdmin(): self
        {
            return new self(['admin']);
        }

        public static function any(array $children): self
        {
            return new self(array_merge(...array_column($children, 'roles')));
        }
    }

    final class PermissionRule
    {
        public function __construct(
            string $objectType,
            string $name,
            string $detail,
            public string $permission,
            string $label,
            public string $effect,
            string $scope,
            public PermissionCondition $condition,
            string $source,
            string $confidence,
        ) {}
    }

    final class RegisterPermissionProvidersEvent extends \OCP\EventDispatcher\Event
    {
        public const CONTRACT_VERSION = '1.0';
        public array $providers = [];

        public function register(PermissionProvider $provider): void
        {
            $this->providers[$provider->descriptor()->appId] = $provider;
        }
    }
}

namespace
{
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
    use OCA\OrgSuite\Permission\PermissionProviderListener;
    use OCA\OrgSuite\Permission\PermissionProvider;
    use OCA\OrgSuite\Service\PreviewAccess;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;

    $groups = new class implements OCP\IGroupManager
    {
        public bool $failure = false;
        public bool $empty = false;

        public function get(string $name): self
        {
            if ($this->failure)
            {
                throw new RuntimeException('Gruppenprüfung fehlgeschlagen');
            }
            return $this;
        }

        public function searchUsers(string $term, int $limit): array
        {
            return $this->empty ? [] : ['dpo'];
        }
    };
    $logger = new class implements Psr\Log\LoggerInterface
    {
        public function warning(string $message): void {}
    };
    $provider = new PermissionProvider(new PreviewAccess($groups, $logger), new OCA\OrgSuite\Tests\Support\FakeL10N());
    $event = new RegisterPermissionProvidersEvent();
    $listener = new PermissionProviderListener($provider);
    $listener->handle(new OCP\EventDispatcher\Event());
    $listener->handle($event);
    assertSameValue(['orgsuite' => $provider], $event->providers, 'Die Matrix erhält den Provider von OrgSuite.');
    assertSameValue(['permissions'], $provider->descriptor()->capabilities, 'Nur das Rechteinventar registrieren.');
    $result = $provider->collect();
    assertSameValue(true, $result->complete, 'Bekannte Gruppenlage ist vollständig.');
    $conditions = array_column($result->rules, 'condition', 'permission');
    assertSameValue(['Datenschutzbeauftragte'], $conditions['suite_preview']->roles, 'Mit DPO sind Nur-Admins ausgeschlossen.');
    assertSameValue(['Datenschutzbeauftragte', 'admin'], $conditions['suite_menu_all']->roles, 'Menüausnahme für beide Rollen.');
    $groups->empty = true;
    $conditions = array_column($provider->collect()->rules, 'condition', 'permission');
    assertSameValue(['Datenschutzbeauftragte', 'admin'], $conditions['suite_preview']->roles, 'Admin-Fallback erscheint im Inventar.');
    $groups->failure = true;
    $result = $provider->collect();
    assertSameValue(false, $result->complete, 'Gruppenausfall ist als teilweise ermittelt gekennzeichnet.');
    assertSameValue([], $result->rules, 'Unbekannte Berechtigungen bleiben ohne Freigabe.');
    assertSameValue(1, count($result->warnings), 'Der Ausfall bleibt sichtbar.');
}
