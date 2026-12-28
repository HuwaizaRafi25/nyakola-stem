<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            // Mentor dan admin yang membuka dasbor atau perkenalan siswa dibawa ke ruang kerjanya, bukan ke halaman galat.
            if ($user->isStaff() && $request->isMethod('GET') && $request->routeIs('dashboard', 'onboarding.show')) {
                return redirect()->to($user->homeUrl());
            }

            abort(403, 'Akunmu tidak punya akses ke halaman ini. Kalau menurutmu ini keliru, hubungi admin sekolahmu.');
        }

        return $next($request);
    }
}
