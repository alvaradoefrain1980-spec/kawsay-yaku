<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SocioMiddleware
{
    /**
     * Permite el acceso únicamente a usuarios con rol 'socio'.
     */
    public function handle(Request $request, Closure $next): Response
    {
        return (new CheckRole())->handle($request, $next, 'socio');
    }
}
