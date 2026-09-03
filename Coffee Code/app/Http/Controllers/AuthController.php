<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt(['email' => $request->string('email'), 'password' => $request->string('password'), 'active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The provided credentials are invalid.']);
        }
        $request->session()->regenerate();
        $request->user()->update(['last_login_at' => now()]);
        if (! $request->user()?->isStaff()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'The provided credentials are invalid.']);
        }

        return redirect()->intended($request->user()->isAdmin() ? route('admin.dashboard') : route('cashier.orders.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
