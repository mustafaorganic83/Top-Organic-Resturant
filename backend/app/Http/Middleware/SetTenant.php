<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->restaurant_id) {
            setPermissionsTeamId($user->restaurant_id);
            app()->instance('currentRestaurantId', $user->restaurant_id);
        }

        return $next($request);
    }
}
