<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Aparte login voor beheerders en bewerkers, alleen bereikbaar via /admin (IP-beperkt).
 */
class AdminAuthController extends Controller
{
    /** GET /admin: dashboard voor ingelogde beheerders, anders het admin-loginformulier. */
    public function index()
    {
        if (Auth::check() && Auth::user()->isStaff()) {
            return app(AdminController::class)->dashboard();
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Vul je e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'password.required' => 'Vul je wachtwoord in.',
        ]);

        if (Auth::validate($credentials)) {
            $user = Auth::getProvider()->retrieveByCredentials($credentials);

            if ($user && $user->isStaff()) {
                Auth::login($user);
                $request->session()->regenerate();

                return redirect()->route('admin.dashboard');
            }
        }

        return back()->withErrors([
            'email' => 'De opgegeven inloggegevens zijn onjuist.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.dashboard')->with('success', 'Je bent uitgelogd.');
    }
}
