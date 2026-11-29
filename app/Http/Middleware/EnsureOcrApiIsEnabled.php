<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOcrApiIsEnabled
{
    /**
     * Hide the whole API (as 404) unless OCR_API_ENABLED is on.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('ocr.api_enabled'), 404);

        return $next($request);
    }
}
