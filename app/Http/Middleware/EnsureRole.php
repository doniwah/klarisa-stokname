<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && ! in_array($user->role, $roles)) {
            $isMutating = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE']);
            $customMessage = $isMutating
                ? 'Akses ditolak. Peran Operator hanya memiliki izin melihat data (Read-Only). Penambahan dan pengubahan data hanya untuk Administrator.'
                : 'Akses ditolak. Fitur ini hanya dapat diakses oleh peran: ' . implode(', ', $roles) . '.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $customMessage,
                ], 403);
            }

            abort(403, $customMessage);
        }

        return $next($request);
    }
}
