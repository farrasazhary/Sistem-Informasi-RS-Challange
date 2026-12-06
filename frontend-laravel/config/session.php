<?php

return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => false,
    'encrypt' => false,
    'files' => storage_path('framework/sessions'),
    'cookie' => 'sirs_session',
    'path' => '/',
    'domain' => null,
    'http_only' => true,
    'same_site' => 'lax',
];
