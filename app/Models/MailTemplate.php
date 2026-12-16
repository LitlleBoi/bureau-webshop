<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;

/**
 * Door de beheerder aangepaste tekst van een vaste mail.
 * De lijst met mails ligt vast in TEMPLATES: ze zijn te bewerken, niet toe te voegen of te verwijderen.
 */
class MailTemplate extends Model
{
    protected $fillable = ['key', 'subject', 'body_top', 'body_bottom'];

    public const TEMPLATES = [
        'welcome' => [
            'label' => 'Welkom',
            'when' => 'De klant krijgt deze mail na het aanmelden.',
            'block' => 'het e-mailadres van de klant en de knop naar de webshop',
            'variables' => [
                'naam' => 'Naam van de klant',
                'email' => 'E-mailadres van de klant',
            ],
            'subject' => 'Welkom bij de webshop van Het BUREAU',
            'body_top' => "Beste {naam},\n\nWelkom! Je account voor onze webshop is aangemaakt.",
            'body_bottom' => "Heb je een persoonlijke code? Log in, leg je producten in de winkelwagen en vul daar je code in.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
        'password-reset' => [
            'label' => 'Wachtwoord vergeten',
            'when' => 'De klant krijgt deze mail na het aanvragen van een nieuw wachtwoord.',
            'block' => 'de knop om een nieuw wachtwoord te kiezen',
            'variables' => [
                'naam' => 'Naam van de klant',
                'geldigheid' => 'Hoe lang de link werkt, bijv. "60 minuten"',
            ],
            'subject' => 'Nieuw wachtwoord kiezen — Het BUREAU',
            'body_top' => "Beste {naam},\n\nJe hebt een nieuw wachtwoord aangevraagd. Klik op de knop om er een te kiezen. De link werkt **{geldigheid}**.",
            'body_bottom' => "Heb je dit niet aangevraagd? Dan hoef je niets te doen; je wachtwoord blijft hetzelfde.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
        'code-assigned' => [
            'label' => 'Persoonlijke code',
            'when' => 'De klant krijgt deze mail als je een code voor diegene aanmaakt.',
            'block' => 'de code(s) en de knop naar de webshop',
            'variables' => [
                'naam' => 'Naam van de klant',
                'aantal_codes' => 'Bijv. "1 persoonlijke code"',
                'producten' => 'Bijv. "2 producten"',
            ],
            'subject' => 'Je persoonlijke code — Het BUREAU',
            'body_top' => "Beste {naam},\n\nWe hebben {aantal_codes} voor je klaargezet. Elke code is geldig voor **{producten}** in onze webshop.",
            'body_bottom' => "Log in, leg je producten in de winkelwagen en vul daar je code in. De code werkt alleen met jouw account.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
        'order-placed' => [
            'label' => 'Bestelling geplaatst',
            'when' => 'De klant krijgt deze mail direct na het plaatsen van een bestelling.',
            'block' => 'het bestelling-ID en de producten',
            'variables' => [
                'naam' => 'Naam van de klant',
                'bestelling_id' => 'Bestelling-ID, bijv. "B7K3QX9A2"',
            ],
            'subject' => 'We hebben je bestelling ontvangen — Het BUREAU',
            'body_top' => "Beste {naam},\n\nBedankt voor je bestelling! We hebben deze goed ontvangen en gaan ermee aan de slag.",
            'body_bottom' => "Je kunt je bestelling **nog niet ophalen**. Je krijgt een nieuwe e-mail zodra deze klaarligt.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
        'order-ready' => [
            'label' => 'Bestelling klaar om op te halen',
            'when' => 'De klant krijgt deze mail als je een bestelling op "Klaar om op te halen" zet.',
            'block' => 'het bestelling-ID, de producten, de ophaallocatie, de openingstijden en je opmerking',
            'variables' => [
                'naam' => 'Naam van de klant',
                'locatie' => 'Ophaallocatie',
                'openingstijden' => 'Openingstijden',
            ],
            'subject' => 'Je bestelling ligt klaar om op te halen — Het BUREAU',
            'body_top' => "Beste {naam},\n\nGoed nieuws! Je bestelling is ingepakt en **ligt klaar om opgehaald te worden**.",
            'body_bottom' => "Neem deze e-mail of je medewerkerscode mee bij het ophalen.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
        'order-picked-up' => [
            'label' => 'Bestelling opgehaald',
            'when' => 'De klant krijgt deze mail als je een bestelling op "Opgehaald" zet.',
            'block' => 'het bestelling-ID en de producten',
            'variables' => [
                'naam' => 'Naam van de klant',
                'bestelling_id' => 'Bestelling-ID, bijv. "B7K3QX9A2"',
            ],
            'subject' => 'Je bestelling is opgehaald — Het BUREAU',
            'body_top' => "Beste {naam},\n\nJe bestelling is **opgehaald**. Bedankt en veel plezier ermee!",
            'body_bottom' => "Heb je deze bestelling niet opgehaald of klopt er iets niet? Neem dan contact met ons op.\n\nMet vriendelijke groet,\n**Het BUREAU**",
        ],
    ];

    /** De teksten van een mail: aangepast door de beheerder, anders de standaardtekst. */
    public static function texts(string $key): array
    {
        $fields = ['subject', 'body_top', 'body_bottom'];

        return self::where('key', $key)->first()?->only($fields)
            ?? array_intersect_key(self::TEMPLATES[$key], array_flip($fields));
    }

    /** Regels voor het bewerken van een mailtekst. */
    public static function validator(array $data, string $key): \Illuminate\Validation\Validator
    {
        $allowed = array_keys(self::TEMPLATES[$key]['variables']);

        // Een typefout zoals {nam} zou anders letterlijk in de mail komen
        $knownVariables = function ($attribute, $value, $fail) use ($allowed) {
            preg_match_all('/\{([^{}\s]+)\}/', (string) $value, $matches);
            foreach (array_diff(array_unique($matches[1]), $allowed) as $unknown) {
                $fail('{' . $unknown . '} bestaat niet. Je kunt gebruiken: {' . implode('}, {', $allowed) . '}.');
            }
        };

        return Validator::make($data, [
            'subject' => ['required', 'string', 'max:150', $knownVariables],
            'body_top' => ['required', 'string', 'max:5000', $knownVariables],
            'body_bottom' => ['required', 'string', 'max:5000', $knownVariables],
        ], [
            'subject.required' => 'Vul een onderwerp in.',
            'subject.max' => 'Het onderwerp mag maximaal 150 tekens lang zijn.',
            'body_top.required' => 'Vul de tekst bovenaan in.',
            'body_bottom.required' => 'Vul de tekst onderaan in.',
            'body_top.max' => 'De tekst bovenaan mag maximaal 5000 tekens lang zijn.',
            'body_bottom.max' => 'De tekst onderaan mag maximaal 5000 tekens lang zijn.',
        ]);
    }

    /**
     * Link naar de webshop, of null op localhost: die link werkt niet voor de klant
     * en oogt verdacht voor spamfilters.
     */
    public static function shopUrl(): ?string
    {
        $url = route('products.index');

        return in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true) ? null : $url;
    }

    /** Vult de {variabelen} in als platte tekst. */
    public static function replaceVariables(string $text, array $variables): string
    {
        $replace = [];
        foreach ($variables as $name => $value) {
            $replace['{' . $name . '}'] = (string) $value;
        }

        return strtr(str_replace("\r\n", "\n", $text), $replace);
    }

    /** Platte tekst, zonder de sterretjes voor vet. */
    public static function plain(string $text, array $variables): string
    {
        return self::replaceVariables(preg_replace('/\*\*(.+?)\*\*/s', '$1', $text), $variables);
    }

    /** Veilige HTML: alles ge-escaped, **vet** wordt vet en lege regels worden alinea's. */
    public static function html(string $text, array $variables): HtmlString
    {
        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', e(str_replace("\r\n", "\n", $text)));
        $text = self::replaceVariables($text, array_map(fn ($v) => e((string) $v), $variables));

        $html = '';
        foreach (preg_split('/\n{2,}/', trim($text)) as $paragraph) {
            $html .= '<p style="font-size:16px; line-height:1.5; margin:0 0 16px;">' . nl2br($paragraph) . '</p>';
        }

        return new HtmlString($html);
    }
}
