<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequireAdministrator
{
    public function handle(Request $request, Closure $next)
    {
        $profile = $request->user()->profile;
        $roles = array_map(fn ($role) => Str::lower(trim($role)), explode(',', config('real_estate.admin_roles')));
        abort_unless(
            $profile && $profile->usr01status && ! $profile->usr01deleted
                && in_array(Str::lower(trim($profile->usr01reg_role)), $roles, true),
            403,
        );

        return $next($request);
    }
}
