<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". These determine what cross-origin operations may execute
    | in web browsers. The settings below are tailored to allow a single
    | frontend origin (used when sending credentials via withCredentials).
    |
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
    ],

    'allowed_methods' => ['*'],

    // IMPORTANT: Do NOT use ['*'] when using withCredentials: true in the frontend.
    // Specify the exact origin(s) that are allowed. You can set FRONTEND_URL or
    // FRONTEND_URLS in your .env file (comma-separated list).
    // Development default allows common Vite ports (5173 and 5174). Prefer setting
    // FRONTEND_URLS or FRONTEND_URL in your .env for production or multiple origins.
    'allowed_origins' => array_filter(array_map('trim', explode(',', env('FRONTEND_URLS', env('FRONTEND_URL', 'http://localhost:5173,http://localhost:5174'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Allow credentials (cookies, Authorization headers with credentials mode 'include')
    'supports_credentials' => true,
];
