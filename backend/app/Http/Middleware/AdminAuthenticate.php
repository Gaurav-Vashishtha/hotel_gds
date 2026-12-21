<?php

namespace App\Http\Middleware;

use App\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        if (!AdminAuth::check()) {
            return redirect()->route('admin.login');
        }

        if ($role === 'super' && !AdminAuth::isSuperAdmin()) {
            abort(403, 'Super Admin access required.');
        }

        return $next($request);
    }
}
