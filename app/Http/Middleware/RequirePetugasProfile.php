<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePetugasProfile
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role === 'admin') {
            return $next($request);
        }

        abort_unless($user?->role === 'petugas', 403);

        if ($request->routeIs('petugas.menunggu-persetujuan', 'petugas.logout')) {
            return $next($request);
        }

        $petugas = $user->petugas;
        $hasValidRole = $petugas && count(array_intersect($petugas->peranList(), ['asesor', 'instruktur'])) > 0;

        if (! $hasValidRole) {
            return redirect()->route('petugas.menunggu-persetujuan');
        }

        return $next($request);
    }
}
