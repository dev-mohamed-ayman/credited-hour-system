<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdvisorAccountIsActive
{
    /**
     * Sign out an academic advisor whose account the admin deactivated or deleted
     * while they were still logged in.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $advisor = $request->user('advisor');

        if ($advisor !== null && ! $advisor->is_active) {
            Auth::guard('advisor')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route('advisor.login')->with('error', 'تم إيقاف حسابك. برجاء التواصل مع إدارة المعهد.');
            }

            abort(403, 'تم إيقاف حسابك.');
        }

        return $next($request);
    }
}
