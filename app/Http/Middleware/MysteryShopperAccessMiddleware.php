<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\MysteryShopperTask;

class MysteryShopperAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (($user->is_admin ?? false) === true) {
            return $next($request);
        }

        $hasTasks = MysteryShopperTask::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'booked', 'completed'])
            ->exists();

        if (! $hasTasks) {
            return redirect()
                ->route('dashboard')
                ->with('info', 'У вас нет заданий тайного покупателя.');
        }

        return $next($request);
    }
}
