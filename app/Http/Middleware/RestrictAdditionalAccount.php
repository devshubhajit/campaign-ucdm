<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAdditionalAccount
{
    /**
     * Routes an additional_account user may access.
     *
     * @var list<string>
     */
    private const ADDITIONAL_ACCOUNT_ALLOWED = [
        'dashboard',
        'profile.*',
        'fact-sheets.*',
        'progress-reports.*',
        'meeting-resolutions.*',
        'pending-tasks.*',
        'grievances.*',
        'caa-operations.*',
        'logout',
    ];

    /**
     * Routes a CAA officer may access.
     *
     * @var list<string>
     */
    private const CAA_OFFICER_ALLOWED = [
        'profile.*',
        'caa-operations.index',
        'caa-operations.export',
        'caa-operations.bulk-status',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->role === User::ROLE_ADDITIONAL_ACCOUNT) {
            if ($request->routeIs(...self::ADDITIONAL_ACCOUNT_ALLOWED)) {
                return $next($request);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', 'You do not have access to that section.');
        }

        if ($user->role === User::ROLE_CAA_OFFICER) {
            if ($request->routeIs(...self::CAA_OFFICER_ALLOWED)) {
                return $next($request);
            }

            return redirect()
                ->route('caa-operations.index')
                ->with('error', 'You do not have access to that section.');
        }

        return $next($request);
    }
}
