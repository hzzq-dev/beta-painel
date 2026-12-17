<?php

namespace App\Http\Middleware;

use App\Models\ModuleSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . ltrim($request->path(), '/');

        if (
            str_starts_with($path, '/admin')
            || str_starts_with($path, '/login')
            || str_starts_with($path, '/logout')
            || str_starts_with($path, '/livewire')
        ) {
            return $next($request);
        }

        $requiredModule = null;
        $requiredPerm = null;

        if ($path === '/planejamento' || str_starts_with($path, '/planejamento/') || str_starts_with($path, '/api/portal/planning')) {
            $requiredModule = 'module_planning';
            $requiredPerm = 'portal_planning';
        } elseif ($path === '/crm' || str_starts_with($path, '/crm/') || str_starts_with($path, '/api/portal/crm')) {
            $requiredModule = 'module_crm';
            $requiredPerm = 'portal_crm';
        } elseif ($path === '/rateios' || str_starts_with($path, '/rateios/') || str_starts_with($path, '/api/portal/rateios')) {
            $requiredModule = 'module_allocations';
            $requiredPerm = 'portal_allocations';
        } elseif ($path === '/' || str_starts_with($path, '/pi/') || str_starts_with($path, '/api/portal/pis')) {
            $requiredModule = 'module_pi';
            $requiredPerm = 'portal_pi';
        }

        $user = $request->user();
        $blockedByGlobal = ModuleSetting::isEnabled('block_hidden_module_routes', true)
            && $requiredModule !== null
            && ! ModuleSetting::isEnabled($requiredModule, true);

        $blockedByProfile = $user !== null
            && $requiredPerm !== null
            && method_exists($user, 'hasPermission')
            && ! $user->hasPermission($requiredPerm);

        if ($blockedByGlobal || $blockedByProfile) {
            if ($request->expectsJson() || str_starts_with($path, '/api/')) {
                abort(403, 'Você não tem permissão para acessar este módulo ou ele está oculto.');
            }

            if ($user && method_exists($user, 'defaultHomeUrl')) {
                $target = $user->defaultHomeUrl();
                $targetPath = '/' . ltrim((string) parse_url($target, PHP_URL_PATH), '/');
                if ($targetPath !== $path) {
                    return redirect($target);
                }
            }

            abort(403, 'Você não tem permissão para acessar este módulo.');
        }

        return $next($request);
    }
}
