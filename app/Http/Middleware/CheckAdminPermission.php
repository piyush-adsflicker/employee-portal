<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $admin = Auth::guard('admin')->user();

        if (!$admin || !$admin->is_active) {
            Auth::guard('admin')->logout();
            return redirect()->route('admin.login')->with('error', 'Your account has been deactivated.');
        }

        if (!$admin->hasPermission($permission)) {
            return redirect()->route('admin.dashboard')->with('error', 'Access Denied: You do not have permission to view that module.');
        }

        return $next($request);
    }
}
