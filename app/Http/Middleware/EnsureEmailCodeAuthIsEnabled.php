<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailCodeAuthIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('auth.email_verification_required'), 404);

        return $next($request);
    }
}
