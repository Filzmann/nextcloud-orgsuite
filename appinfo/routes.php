<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'preview#index', 'url' => '/preview', 'verb' => 'GET'],
        ['name' => 'preview#show', 'url' => '/preview', 'verb' => 'POST'],
        ['name' => 'entry#flz', 'url' => '/flz', 'verb' => 'GET'],
        ['name' => 'entry#br', 'url' => '/br', 'verb' => 'GET'],
        ['name' => 'entry#ds', 'url' => '/ds', 'verb' => 'GET'],
        ['name' => 'icon#show', 'url' => '/icon/{suite}.svg', 'verb' => 'GET', 'requirements' => ['suite' => 'flz|br|ds']],
        ['name' => 'external_link_admin#settings', 'url' => '/api/admin/external-links', 'verb' => 'GET'],
        ['name' => 'external_link_admin#save', 'url' => '/api/admin/external-links', 'verb' => 'POST'],
        ['name' => 'suite_label_admin#settings', 'url' => '/api/admin/suite-label', 'verb' => 'GET'],
        ['name' => 'suite_label_admin#save', 'url' => '/api/admin/suite-label', 'verb' => 'POST'],
        ['name' => 'suite_menu_admin#settings', 'url' => '/api/admin/suite-menu', 'verb' => 'GET'],
        ['name' => 'suite_menu_admin#save', 'url' => '/api/admin/suite-menu', 'verb' => 'POST'],
        ['name' => 'suite_icon_admin#save', 'url' => '/api/admin/suite-icon', 'verb' => 'POST'],
        ['name' => 'suite_icon_admin#delete', 'url' => '/api/admin/suite-icon', 'verb' => 'DELETE'],
    ],
];
