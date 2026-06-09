<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAssessmentRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $role = $user->role;

        if (in_array($role, $allowedRoles, true)) {
            return $next($request);
        }

        return redirect($this->dashboardForRole($role));
    }

    private function dashboardForRole(?string $role): string
    {
        return match ($role) {
            'master_admin', 'superadmin', 'system_admin' => route('system-admin.assessment.dashboard'),
            'super_admin', 'operator', 'principal' => route('admin.assessment.dashboard'),
            'admin', 'teacher' => route('assessment.dashboard'),
            default => route('login'),
        };
    }
}