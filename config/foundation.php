<?php

return [
    'roles' => [
        'default' => env('FOUNDATION_DEFAULT_ROLE', 'user'),

        'approval_required' => [
            'fund-manager',
            'assistant-admin',
        ],

        'mutually_exclusive' => [
            ['assistant-admin', 'fund-manager'],
        ],
    ],
];
