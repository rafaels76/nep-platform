<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class ResolveCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // NUEVO: cortar la sesión si el usuario fue deshabilitado
        if ($user && $user->isDisabled()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Tu cuenta ha sido deshabilitada.');
        }

        if ($user) {
            // El personal interno con rol global (OP03, Dirección) mantiene el
            // equipo 0 para conservar sus permisos comerciales transversales.
            if (! $user->isAdmin() && $user->hasGlobalRole('op03', 'direccion')) {
                app(PermissionRegistrar::class)->setPermissionsTeamId(0);

                return $next($request);
            }

            $company = $user->activeCompany();

            if (! $company) {
                $company = $user->defaultCompany();
                session(['active_company_id' => $company?->id]);
            }

            app(PermissionRegistrar::class)->setPermissionsTeamId($company?->id);
        }

        return $next($request);
    }
}
