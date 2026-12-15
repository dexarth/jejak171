<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Behind a load balancer that ends HTTPS (Railway, Cloudflare), the app must
    | trust the forwarded headers or it builds http:// asset links and insecure
    | cookies. Set TRUSTED_PROXIES to "*" or a comma-separated list of proxy IPs.
    | Left empty, no proxy is trusted. Read by Laravel's TrustProxies middleware.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
