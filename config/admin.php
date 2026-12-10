<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Toegestane IP-adressen voor het beheergedeelte (/admin)
    |--------------------------------------------------------------------------
    |
    | Komma-gescheiden lijst in .env, bijv.:
    |   ADMIN_ALLOWED_IPS=127.0.0.1,::1,192.168.1.0/24
    | Losse IP-adressen en IP-reeksen (CIDR, zoals 192.168.1.0/24) zijn toegestaan.
    | Alle andere bezoekers krijgen een 404 (pagina bestaat niet).
    |
    */
    // Op Render zet Cloudflare het echte IP-adres van de bezoeker in deze header.
    // Lokaal niet gebruiken: daar kan iedereen de header zelf meesturen.
    'ip_header' => env('RENDER') ? 'CF-Connecting-IP' : null,

    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('ADMIN_ALLOWED_IPS', '127.0.0.1,::1'))
    ))),

    // Hier komen berichten van het contactformulier binnen (standaard: het afzenderadres)
    'contact_email' => env('CONTACT_EMAIL') ?: env('MAIL_FROM_ADDRESS', 'hello@example.com'),

    /*
    |--------------------------------------------------------------------------
    | Ophaallocatie voor bestellingen
    |--------------------------------------------------------------------------
    |
    | Komt in de mail naar de klant zodra een bestelling op "Klaar om op te
    | halen" wordt gezet. Per bestelling kan nog een opmerking mee.
    |
    */
    'pickup_location' => env('PICKUP_LOCATION', 'Het BUREAU, Kon. Wilhelminalaan 7, 3527 LA Utrecht'),
    'pickup_hours' => env('PICKUP_HOURS', 'Maandag t/m vrijdag 09:00 - 17:00'),
];
