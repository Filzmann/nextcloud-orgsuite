<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function inGroup(IUser $user): bool;
            public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function isAdmin(string $uid): bool;
            public function getUserGroupIds(IUser $user): array;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function warning(string $message, array $context = []): void; }
    }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionProvider::class)) {
        interface PermissionProvider { public function descriptor(): PermissionProviderDescriptor; public function collect(): PermissionProviderResult; }
    }
    if (!class_exists(PermissionProviderDescriptor::class)) {
        final class PermissionProviderDescriptor { public function __construct(public string $appId, public string $name, public string $version, public array $capabilities) {} }
    }
    if (!class_exists(PermissionProviderResult::class)) {
        final class PermissionProviderResult { public function __construct(public array $rules, public bool $complete = true, public array $warnings = []) {} }
    }
    if (!class_exists(PermissionCondition::class)) {
        final class PermissionCondition {
            private function __construct(public string $operator, public ?string $groupId = null, public array $children = []) {}
            public static function group(string $id): self { return new self('group', $id); }
            public static function all(array $c): self { return new self('all', null, $c); }
            public static function any(array $c): self { return new self('any', null, $c); }
            public static function nextcloudAdmin(): self { return new self('nextcloud-admin'); }
        }
    }
    if (!class_exists(PermissionRule::class)) {
        final class PermissionRule {
            public function __construct(public string $type, public string $name, public string $detail, public string $permission, public string $label, public string $effect, public string $scope, public PermissionCondition $condition, public string $source, public string $confidence) {}
        }
    }
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
            public function handlers(): array { return $this->registered; }
        }
    }
}

namespace {
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandler;
    use OCA\OrgSuite\Permission\OrgSuitePermissionChangeHandlerListener;
    use OCA\OrgSuite\Permission\PermissionProvider;
    use OCA\OrgSuite\Service\PreviewAccess;
    use OCA\OrgSuite\Service\SuitePermissionOverrideService;

    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $mkUser = static fn(string $uid): \OCP\IUser => new class($uid) implements \OCP\IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
    };
    $groups = new class($mkUser) implements \OCP\IGroupManager {
        public function __construct(private $mkUser) {}
        public function get(string $gid): ?\OCP\IGroup {
            return in_array($gid, ['Datenschutzbeauftragte', 'Leitung'], true) ? new class($gid, $this->mkUser) implements \OCP\IGroup {
                public function __construct(private string $gid, private $mkUser) {}
                public function getGID(): string { return $this->gid; }
                public function inGroup(\OCP\IUser $user): bool { return $this->gid === 'Datenschutzbeauftragte' && $user->getUID() === 'dpo'; }
                public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array { return $this->gid === 'Datenschutzbeauftragte' ? [($this->mkUser)('dpo')] : []; }
            } : null;
        }
        public function isAdmin(string $uid): bool { return $uid === 'admin'; }
        public function getUserGroupIds(\OCP\IUser $user): array { return $user->getUID() === 'lead' ? ['Leitung'] : ($user->getUID() === 'dpo' ? ['Datenschutzbeauftragte'] : []); }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public function warning(string $message, array $context = []): void {}
    };
    $l10n = new class implements \OCP\IL10N {
        public function t(string $text, array $parameters = []): string { return $text; }
    };
    $overrides = new SuitePermissionOverrideService($config, $groups);
    $access = new PreviewAccess($groups, $logger, $overrides);
    $handler = new OrgSuitePermissionChangeHandler($overrides);

    // Descriptor + Supports
    if ($handler->descriptor()->appId() !== 'orgsuite') throw new RuntimeException('Descriptor-App-ID');
    if ($handler->descriptor()->capabilities() !== ['right-change']) throw new RuntimeException('Descriptor-Capability');
    if (!$handler->supports('suite', 'Filzmann Hub', 'orgsuite')) throw new RuntimeException('supports eigene App');
    if ($handler->supports('suite', 'Filzmann Hub', 'flzurlaub')) throw new RuntimeException('supports fremde App abgelehnt');
    if (!$handler->supportsDetailed('suite', 'Filzmann Hub', SuitePermissionOverrideService::MENU_ALL, 'orgsuite')) throw new RuntimeException('supportsDetailed suite_menu_all');
    if ($handler->supportsDetailed('suite', 'Filzmann Hub', 'unbekannt', 'orgsuite')) throw new RuntimeException('unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try { $handler->{$method}('Filzmann Hub', 'orgsuite', 'Leitung'); throw new RuntimeException('Base ' . $method . ' muss DomainException werfen'); }
        catch (DomainException) {}
    }

    // grantDetailed persistiert ausschließlich den Override-Store
    $result = $handler->grantDetailed('suite', 'Filzmann Hub', SuitePermissionOverrideService::MENU_ALL, 'orgsuite', 'Leitung');
    if ($result !== ['before' => '[]', 'after' => '["Leitung"]']) throw new RuntimeException('grantDetailed before/after: ' . json_encode($result));
    $stored = json_decode($config->values['orgsuite']['permission_group_overrides'], true);
    if (($stored['overrides']['suite_menu_all'] ?? null) !== ['Leitung']) throw new RuntimeException('Override nicht persistiert');

    // Runtime: Override erlaubt Menüsicht ohne DPO/Admin; ohne Override bleibt sie verweigert
    if (!$access->canSeeAllApps(($mkUser)('lead'))) throw new RuntimeException('Override muss canSeeAllApps erlauben');
    if ($access->canSeeAllApps(($mkUser)('nobody'))) throw new RuntimeException('Ohne Override/DPO/Admin muss canSeeAllApps verweigert bleiben');

    // revokeDetailed entfernt die Gruppe wieder
    $result = $handler->revokeDetailed('suite', 'Filzmann Hub', SuitePermissionOverrideService::MENU_ALL, 'orgsuite', 'Leitung');
    if ($result !== ['before' => '["Leitung"]', 'after' => '[]']) throw new RuntimeException('revokeDetailed before/after');
    if ($access->canSeeAllApps(($mkUser)('lead'))) throw new RuntimeException('Nach Revoke muss canSeeAllApps wieder verweigert sein');

    // unbekannte Capability / Gruppe -> InvalidArgumentException ohne Schreibzugriff
    $snapshot = $config->values;
    try { $handler->grantDetailed('suite', 'Filzmann Hub', 'unbekannt', 'orgsuite', 'Leitung'); throw new RuntimeException('unbekannte Capability muss werfen'); }
    catch (InvalidArgumentException) {}
    try { $handler->grantDetailed('suite', 'Filzmann Hub', SuitePermissionOverrideService::PREVIEW, 'orgsuite', 'gibts-nicht'); throw new RuntimeException('unbekannte Gruppe muss werfen'); }
    catch (InvalidArgumentException) {}
    if ($config->values !== $snapshot) throw new RuntimeException('AppConfig darf bei Fehlern nicht beschrieben werden');

    // Provider: Override-Gruppe erweitert die Zeilenbedingung alternativ
    $handler->grantDetailed('suite', 'Filzmann Hub', SuitePermissionOverrideService::PREVIEW, 'orgsuite', 'Leitung');
    $provider = new PermissionProvider($access, $l10n, $overrides);
    foreach ($provider->collect()->rules as $rule) {
        if ($rule->permission === SuitePermissionOverrideService::PREVIEW) {
            $c = $rule->condition;
            $groupChildren = array_map(fn($x) => $x->groupId, array_filter($c->children ?? [], fn($x) => $x->operator === 'group'));
            if ($c->operator !== 'any' || !in_array('Leitung', $groupChildren, true)) {
                throw new RuntimeException('Provider muss Override-Gruppe alternativ in die Preview-Bedingung aufnehmen');
            }
        }
    }

    // Listener registriert den Handler am Matrix-Event
    $event = new RegisterPermissionChangeHandlersEvent();
    (new OrgSuitePermissionChangeHandlerListener($handler))->handle($event);
    if (($event->handlers()['orgsuite'] ?? null) !== $handler) throw new RuntimeException('Listener-Registrierung fehlt');

    echo "OrgSuite permission change handler tests passed\n";
}
