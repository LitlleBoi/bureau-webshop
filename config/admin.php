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
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('ADMIN_ALLOWED_IPS', '127.0.0.1,::1'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Ophaallocatie voor bestellingen
    |--------------------------------------------------------------------------
    |
    | Komt in de mail naar de klant zodra een bestelling op "Klaar om op te
    | halen" wordt gezet. Per bestelling kan nog een opmerking mee.
    |
    */
    'pickup_location' => env('PICKUP_LOCATION', 'Het BUREAU, Keizersgracht 200, 1016 AA Amsterdam (receptie)'),
    'pickup_hours' => env('PICKUP_HOURS', 'Maandag t/m vrijdag 09:00 - 17:00'),
];
