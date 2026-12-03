<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Por favor inicie sesión para acceder al sistema.');
        }

        $usuario = Auth::user();

        if (! $usuario->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Su cuenta de usuario se encuentra desactivada.');
        }

        if (! empty($roles) && ! in_array($usuario->rol, $roles, true)) {
            return redirect()->route('dashboard')->with(
                'error',
                'Acceso restringido: Su rol actual ('.$usuario->etiquetaRol().') no tiene permisos para este módulo.'
            );
        }

        return $next($request);
    }
}
