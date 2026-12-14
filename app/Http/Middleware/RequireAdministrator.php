<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequireAdministrator
{
    public const LISTING_EDITOR_ROLE = 'ListingEditor';

    public function handle(Request $request, Closure $next, ?string $permission = null)
    {
        $profile = $request->user()->profile;
        abort_unless($profile && $profile->usr01status && ! $profile->usr01deleted, 403);

        $role = Str::lower(trim($profile->usr01reg_role));
        $adminRoles = array_map(fn ($role) => Str::lower(trim($role)), explode(',', config('real_estate.admin_roles')));
        $isAdmin = in_array($role, $adminRoles, true);
        $isListingEditor = $role === Str::lower(self::LISTING_EDITOR_ROLE);
        $canEditListing = $isListingEditor && match ($permission) {
            'publish-property' => true,
            'edit-agent' => ! $request->has('deleted'),
            default => false,
        };

        abort_unless($isAdmin || $canEditListing, 403);
        $request->attributes->set('estateAdministrator', $isAdmin);

        return $next($request);
    }
}
