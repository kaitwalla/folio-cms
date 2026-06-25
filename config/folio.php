<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Folio Plugins
    |--------------------------------------------------------------------------
    |
    | Plugins are classes implementing App\Folio\FolioPlugin. They are resolved
    | through the container and receive the central Folio registry.
    |
    */

    'plugins' => [
        // App\Folio\Plugins\ExamplePlugin::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | Themes are registered as ordered Blade view paths. Child themes may name
    | a parent; child paths are searched before parent paths.
    |
    */

    'themes' => [
        'active' => env('FOLIO_THEME', 'app'),

        'available' => [
            'app' => [
                'paths' => [
                    resource_path('views'),
                ],
                'parent' => null,
            ],
        ],
    ],
];
