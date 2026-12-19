<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Guard
    |--------------------------------------------------------------------------
    */
    'guard' => 'web',
    'permissions' => [
        'users' => [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.export',
        ],
        'roles' => [
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
        ],
        'permissions' => [
            'permissions.view',
        ],
        'login_histories' => [
            'login_histories.view',
            'login_histories.export',
            'login_histories.delete',
        ],
        'smtp_settings' => [
            'smtp_settings.view',
            'smtp_settings.create',
            'smtp_settings.update',
            'smtp_settings.delete',
            'smtp_settings.test',
        ],
        'email_logs' => [
            'email_logs.view',
            'email_logs.export',
            'email_logs.delete',
        ],
        'branding_settings' => [
            'branding_settings.view',
            'branding_settings.update',
        ],
    ],

    'roles' => [
        'super_admin' => ['*'],
        'admin' => [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.export',
            'roles.view',
            'permissions.view',
            'login_histories.view',
            'login_histories.export',
            'login_histories.delete',
            'smtp_settings.view',
            'smtp_settings.create',
            'smtp_settings.update',
            'smtp_settings.delete',
            'smtp_settings.test',
            'email_logs.view',
            'email_logs.export',
            'email_logs.delete',
            'branding_settings.view',
            'branding_settings.update',
        ],
        'employee' => [
            'users.view',
        ],
    ],
];
