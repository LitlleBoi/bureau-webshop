<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rol van een gebruiker aanpassen, bijv.: php artisan user:role jan@hetbureau.nl bewerker
Artisan::command('user:role {email} {role : employee, bewerker of admin}', function (string $email, string $role) {
    if (!in_array($role, ['employee', 'bewerker', 'admin'], true)) {
        $this->error('Rol moet employee, bewerker of admin zijn.');
        return 1;
    }

    $user = \App\Models\User::where('email', $email)->first();
    if (!$user) {
        $this->error("Geen gebruiker gevonden met e-mailadres {$email}.");
        return 1;
    }

    $user->update(['role' => $role]);
    $this->info("{$user->name} is nu: {$user->roleLabel()}.");
})->purpose('Rol van een gebruiker instellen (employee, bewerker, admin)');

// Nieuw wachtwoord instellen (ook voor beheerders en bewerkers), bijv.: php artisan user:password admin@hetbureau.nl
Artisan::command('user:password {email}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();
    if (!$user) {
        $this->error("Geen gebruiker gevonden met e-mailadres {$email}.");
        return 1;
    }

    $password = (string) $this->secret('Nieuw wachtwoord (minimaal 6 tekens, je ziet niet wat je typt)');
    if (mb_strlen($password) < 6) {
        $this->error('Het wachtwoord moet minimaal 6 tekens hebben.');
        return 1;
    }

    $user->update(['password' => $password]);
    $this->info("Het wachtwoord van {$user->name} is gewijzigd.");
})->purpose('Nieuw wachtwoord voor een gebruiker instellen');
