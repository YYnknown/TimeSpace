<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Проверяем авторизацию
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Проверяем роль администратора
        if (!Auth::user()->is_admin) {
            abort(403, 'Access denied');
        }

        return $next($request);
    }
}
