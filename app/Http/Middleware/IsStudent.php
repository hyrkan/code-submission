<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsStudent
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->student) {
            $student = Auth::user()->student;

            if ($student->admission_status === 'revoked') {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('student.login')->withErrors([
                    'email' => 'Your student admission has been revoked. Please contact an administrator.',
                ]);
            }

            if (!$student->isActivated() && $request->routeIs('student.quizzes.*')) {
                return redirect()->route('student.dashboard')
                    ->with('error', 'Please activate your account using your admission code before accessing quizzes.');
            }

            return $next($request);
        }

        if (Auth::check() && Auth::user()->employee) {
            return redirect()->route('dashboard');
        }

        return redirect('/');
    }
}
