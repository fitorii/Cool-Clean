<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * If a logged-in admin has been deactivated (or deleted), end their session
 * and send them back to the login page with a message.
 */
class EnsureAdminActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = Session::get('admin_id');

        if ($id && !$request->routeIs('login', 'login.submit', 'logout')) {
            $admin = User::find($id);
            if (!$admin || strtoupper((string) $admin->STATUS) !== 'ACTIVE') {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $message = 'Your account has been deactivated. Please contact a super admin.';

                return redirect()->route('login')
                    ->withErrors(['email' => $message])
                    ->with('error', $message);
            }
        }

        return $next($request);
    }
}