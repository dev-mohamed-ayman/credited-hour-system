<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstructorAccountIsActive
{
    /**
     * Sign out an instructor whose account the admin deactivated or deleted
     * while they were still logged in.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $instructor = $request->user('instructor');

        if ($instructor !== null && ! $instructor->is_active) {
            Auth::guard('instructor')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route('instructor.login')->with('error', 'تم إيقاف حسابك. برجاء التواصل مع إدارة المعهد.');
            }

            abort(403, 'تم إيقاف حسابك.');
        }

        return $next($request);
    }
}
