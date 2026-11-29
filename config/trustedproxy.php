<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Laravel's TrustProxies middleware reads this list. Behind nginx or Caddy,
    | set TRUSTED_PROXIES so HTTPS, host and client IP come from the proxy's
    | X-Forwarded-* headers: "*" for whichever proxy calls the app (only safe
    | when the app port isn't public), or a comma-separated list of IPs.
    | Leave empty when the app isn't behind a proxy.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
