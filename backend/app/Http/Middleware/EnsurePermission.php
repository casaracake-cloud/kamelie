<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Require at least one of the listed permissions. The authenticated identity
     * is deliberately kept separate from the operational user/tenant record.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $identity = $request->user();

        if (! $identity instanceof IdentityModel) {
            abort(401, 'Unauthenticated.');
        }

        $user = $identity->user()->with('role.permissions')->first();

        if ($user === null || $user->role === null) {
            abort(403, 'No existe un usuario operativo activo para esta identidad.');
        }

        $granted = $user->role->permissions->pluck('key');
        if (empty($permissions) || ! $granted->intersect($permissions)->isNotEmpty()) {
            abort(403, 'No tienes permiso para realizar esta acción.');
        }

        // Controllers can use this instead of trusting client-supplied company IDs.
        $request->attributes->set('tenantUser', $user);

        return $next($request);
    }
}
