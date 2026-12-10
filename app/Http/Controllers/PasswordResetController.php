<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Wachtwoord vergeten: link aanvragen en nieuw wachtwoord kiezen. */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Vul je e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
        ]);

        // Beheerders en bewerkers niet via de openbare webshop: zij gebruiken "php artisan user:password"
        $user = User::where('email', $data['email'])->first();
        if ($user && !$user->isStaff()) {
            try {
                Password::sendResetLink($data);
            } catch (\Throwable $e) {
                report($e);
                Password::deleteToken($user); // anders moet de klant een minuut wachten

                return back()->withInput()->with('error', 'De e-mail kon niet worden verstuurd. Probeer het later opnieuw.');
            }
        }

        // Altijd dezelfde melding, zodat niemand kan uitzoeken wie een account heeft
        return back()->with('success', 'Als dit e-mailadres bij ons bekend is, krijg je een mail met een link. Kijk ook bij ongewenste e-mail.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Kies een wachtwoord.',
            'password.min' => 'Wachtwoord moet minimaal 6 tekens bevatten.',
            'password.confirmed' => 'De twee wachtwoorden zijn niet hetzelfde.',
        ]);
        $data['password_confirmation'] = $data['password'];

        // Ook hier geen beheerders en bewerkers
        $status = User::where('email', $data['email'])->where('role', 'employee')->exists()
            ? Password::reset($data, function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

                // Overal uitloggen waar dit account nog is ingelogd
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table'))->where('user_id', $user->id)->delete();
                }
            })
            : Password::INVALID_TOKEN;

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('password.request')->with('error', 'Deze link is verlopen of al gebruikt. Vraag een nieuwe aan.');
        }

        return redirect()->route('login')->with('success', 'Je wachtwoord is gewijzigd. Je kunt nu inloggen.');
    }
}
