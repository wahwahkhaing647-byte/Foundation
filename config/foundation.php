<?php

return [
    'roles' => [
        'default'           => env('FOUNDATION_DEFAULT_ROLE', 'user'),

        'approval_required' => [
            'assistance-admin',
            'fund-manager',
        ],
    ],
];
