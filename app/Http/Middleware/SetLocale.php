<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // Only English and Malay are offered; an old 'chinese' choice falls back to the default.
        if (in_array(Session::get('locale'), ['english', 'malay'])) {
            App::setLocale(Session::get('locale'));
        }
        return $next($request);
    }
}