<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isActive()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'Email' => $request->validated('Email'),
            'password' => $request->validated('Password'),
            'Status' => 'Active',
        ];

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['Email' => 'The provided credentials are invalid or the account is inactive.'])
                ->onlyInput('Email');
        }

        $request->session()->regenerate();

        ActivityLog::record(Auth::user(), 'Login', 'Successful login.');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            ActivityLog::record($user, 'Logout', 'User signed out.');
        }

        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }
}
