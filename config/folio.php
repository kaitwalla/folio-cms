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
        'active' => env('FOLIO_THEME', 'folio-ledger'),

        'available' => [
            'folio-ledger' => [
                'label' => 'Folio Ledger',
                'paths' => [
                    resource_path('themes/folio-ledger'),
                ],
                'parent' => 'app',
            ],
            'folio-quarto' => [
                'label' => 'Folio Quarto',
                'paths' => [
                    resource_path('themes/folio-quarto'),
                ],
                'parent' => 'app',
            ],
            'folio-manuscript' => [
                'label' => 'Folio Manuscript',
                'paths' => [
                    resource_path('themes/folio-manuscript'),
                ],
                'parent' => 'app',
            ],
            'app' => [
                'label' => 'App fallback',
                'paths' => [
                    resource_path('views'),
                ],
                'parent' => null,
            ],
        ],
    ],
];
