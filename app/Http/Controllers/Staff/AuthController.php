<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Login page (the React form). Already-logged-in staff go straight to the dashboard. */
    public function create(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('staff.dashboard')
            : view('app', ['page' => 'login', 'title' => 'Staff login']);
    }

    /** Called by the React login form with JSON. Validation failures come back as 422 with field errors. */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'redirect' => redirect()->intended(route('staff.dashboard'))->getTargetUrl(),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
