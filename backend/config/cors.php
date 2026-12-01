<?php

/*
|--------------------------------------------------------------------------
| CORS: which websites may call the API from a browser
|--------------------------------------------------------------------------
|
| The mobile app is not a website and is not affected. Browsers need it for the admin dashboard and the
| web version of the app. List their exact addresses (with https://) in CORS_ALLOWED_ORIGINS, comma
| separated, e.g. "https://admin.alarabia.ly,https://app.alarabia.ly". In production nothing else is
| allowed. During local development (APP_ENV=local) with the list empty, this computer and the local
| network (any port) are allowed, for `flutter run -d chrome` and run-network.cmd.
|
| Sign-in uses Bearer tokens, not cookies, so credentials are never shared across sites.
*/

$origins = array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))));
$development = in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $origins,

    'allowed_origins_patterns' => $origins === [] && $development ? [
        '#^https?://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$#',
        '#^https?://(10(\.\d{1,3}){3}|192\.168(\.\d{1,3}){2}|172\.(1[6-9]|2\d|3[01])(\.\d{1,3}){2})(:\d+)?$#',
    ] : [],

    'allowed_headers' => ['Accept', 'Accept-Language', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => ['Content-Disposition', 'Retry-After'],

    'max_age' => 3600,

    'supports_credentials' => false,

];
