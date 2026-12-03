<?php

return [
    'defaults' => ['guard' => 'web'],
    'guards' => [
        'api' => ['driver' => 'barbearia-token', 'provider' => 'users'],
        'web' => ['driver' => 'session', 'provider' => 'users'],
    ],
    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => App\Models\User::class],
    ],
];
