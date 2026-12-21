<?php

return [
    'roles' => [
        'default'           => env('FOUNDATION_DEFAULT_ROLE', 'user'),

        'approval_required' => [
            'fund-manager',
            'assistance-admin',
        ],

        'mutually_exclusive' => [
            ['assistance-admin', 'fund-manager'],
        ],
    ],
];
