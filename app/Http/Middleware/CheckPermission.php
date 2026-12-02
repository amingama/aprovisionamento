<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Ita-nia konta la ativu ka seidauk autentika.',
            ]);
        }

        if (!$user->hasPermission($module, $action)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'La iha autorizasaun ba asaun ida-ne\'e.'], 403);
            }
            abort(403, 'Ita la iha permisaun atu asesu ka hala\'o operasaun ida-ne\'e iha módulu ida-ne\'e.');
        }

        return $next($request);
    }
}
