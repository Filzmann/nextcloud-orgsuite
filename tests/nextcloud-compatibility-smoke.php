<?php

declare(strict_types=1);

return [
    'providerRegistrations' => [
        'flz_permission_matrix' => [
            \OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent::class,
        ],
    ],
    'uiPath' => '/index.php/apps/orgsuite/flz',
    'preGrantUiStatuses' => [303],
    'postGrantUiStatuses' => [303],
    'grantService' => null,
    'permissionProbe' => null,
    'apiSmokes' => [],
];
