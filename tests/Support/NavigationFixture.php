<?php

declare(strict_types=1);

namespace Psr\Log
{
    interface LoggerInterface {}
}

namespace OCP
{
    interface IGroupManager {}
}

namespace OCP\EventDispatcher
{
    if (!class_exists(Event::class))
    {
        class Event {}
    }
    interface IEventDispatcher {}
}

namespace OCA\OrgSuite\Tests\Support
{
    use OCA\OrgSuite\Service\PreviewAccess;
    use OCA\OrgSuite\Service\SuiteVisibility;
    use OCA\OrgSuite\PublicApi\V1\SuiteCatalogProvider;
    use OCP\App\IAppManager;
    use OCP\IGroupManager;
    use Psr\Log\LoggerInterface;

    final class NavigationFixture
    {
        public static function ordinary(): PreviewAccess
        {
            $groups = new class implements IGroupManager
            {
                public function isAdmin(string $uid): bool
                {
                    return false;
                }

                public function getUserGroupIds(\OCP\IUser $user): array
                {
                    return [];
                }

                public function get(string $name): ?object
                {
                    return null;
                }
            };
            return new PreviewAccess($groups, self::logger());
        }

        private static function logger(): LoggerInterface
        {
            return new class implements LoggerInterface
            {
                public function warning(string $message): void
                {
                    throw new \RuntimeException($message);
                }
            };
        }

        public static function visibility(SuiteCatalogProvider $catalog, IAppManager $apps): SuiteVisibility
        {
            $dispatcher = new class implements \OCP\EventDispatcher\IEventDispatcher
            {
                public function dispatchTyped(\OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent $event): void
                {
                    foreach (array_keys(productFamilyCapabilities()) as $id)
                    {
                        $event->register($id, static fn(): array => [
                            'visible' => true,
                            'complete' => true,
                            'sections' => [],
                        ]);
                    }
                }
            };
            return new SuiteVisibility($catalog, $apps, self::ordinary(), $dispatcher, self::logger());
        }
    }
}
