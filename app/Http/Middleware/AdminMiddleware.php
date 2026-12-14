<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Permite el acceso únicamente a usuarios con rol 'admin'.
     */
    public function handle(Request $request, Closure $next): Response
    {
        return (new CheckRole())->handle($request, $next, 'admin');
    }
}
