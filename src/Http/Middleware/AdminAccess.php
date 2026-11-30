<?php

namespace Celios\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'Unauthenticated.');
            }

            $loginUrl = Route::has('login')
                ? route('login')
                : (Route::has('filament.admin.auth.login') ? route('filament.admin.auth.login') : '/admin/login');

            return redirect($loginUrl);
        }

        if (method_exists($user, 'hasAdminPanelAccess')) {
            if ($user->hasAdminPanelAccess()) {
                return $next($request);
            }

            abort(403, 'Unauthorized access to admin area.');
        }

        $isActive = ! method_exists($user, 'isActive') || $user->isActive();
        $panelRoles = (array) config('celios.panel_roles', ['super_admin', 'super-admin', 'admin', 'panel_user']);
        $panelPermission = (string) config('celios.panel_access_permission', 'Access:AdminPanel');

        if (
            $isActive
            && (
                (method_exists($user, 'hasAnyRole') && $user->hasAnyRole($panelRoles))
                || ($panelPermission !== '' && method_exists($user, 'can') && $user->can($panelPermission))
            )
        ) {
            return $next($request);
        }

        abort(403, 'Unauthorized access to admin area.');
    }
}
