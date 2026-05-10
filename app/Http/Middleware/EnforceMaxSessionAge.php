<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceMaxSessionAge
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Filament::auth()->check()) {
            $maxUntil = (int) session('auth_max_until', 0);

            if ($maxUntil > 0 && now()->timestamp >= $maxUntil) {
                Filament::auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->to(Filament::getLoginUrl());
            }
        }

        return $next($request);
    }
}
