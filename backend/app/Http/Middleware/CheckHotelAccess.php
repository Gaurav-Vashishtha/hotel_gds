<?php

namespace App\Http\Middleware;

use App\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckHotelAccess
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $hotelId = (int) ($request->route('hotelId') ?? $request->input('hotelid') ?? 0);

        if ($hotelId > 0 && !AdminAuth::canAccessHotel($hotelId)) {
            abort(403, 'You do not have access to this hotel.');
        }

        if ($permission !== null && !AdminAuth::hasPermission($permission)) {
            abort(403, 'You do not have permission for this module.');
        }

        return $next($request);
    }
}
