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
