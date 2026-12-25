<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt([...$credentials, 'active' => true])) {
            throw ValidationException::withMessages(['email' => 'The credentials are incorrect or this account is inactive.']);
        }
        // With the replacement website portal enabled, external accounts never enter staff CRM.
        if (config('public_intake.enabled') && Auth::user()->role === 'client') {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Please use View Your Case on the ML Doctors website.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
