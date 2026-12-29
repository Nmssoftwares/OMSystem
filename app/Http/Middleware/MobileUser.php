<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class MobileUser
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        abort_unless($u->currentAccessToken() instanceof PersonalAccessToken && $u->tokenCan('user-portal'), 403);
        if ((int) $u->role !== User::ROLE_USER || (int) $u->status !== 1 || (int) $u->company?->status !== 1 || ! $u->tokenCan('company:'.$u->company_id)) {
            $u->currentAccessToken()->delete();
            abort(401, 'Account access changed. Sign in again.');
        }

        return $next($request)->header('Cache-Control', 'private, no-store');
    }
}
