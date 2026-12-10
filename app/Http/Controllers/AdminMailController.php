<?php

namespace App\Http\Controllers;

use App\Mail\CodeAssigned;
use App\Mail\OrderReadyForPickup;
use App\Mail\PasswordReset;
use App\Mail\Welcome;
use App\Models\Claim;
use App\Models\MailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Teksten van de automatische mails bewerken (niet toevoegen of verwijderen). */
class AdminMailController extends Controller
{
    public function index()
    {
        $changed = MailTemplate::all()->keyBy('key');

        return view('admin.mails.index', ['templates' => MailTemplate::TEMPLATES, 'changed' => $changed]);
    }

    public function edit(string $key)
    {
        return view('admin.mails.edit', [
            'key' => $key,
            'template' => MailTemplate::TEMPLATES[$key],
            'texts' => MailTemplate::texts($key),
            'isChanged' => MailTemplate::where('key', $key)->exists(),
        ]);
    }

    public function update(Request $request, string $key)
    {
        MailTemplate::updateOrCreate(['key' => $key], $this->validator($request, $key)->validate());

        return redirect()->route('admin.mails.edit', $key)->with('success', 'Mail opgeslagen. Nieuwe mails gebruiken vanaf nu deze tekst.');
    }

    /** Zet de mail terug naar de standaardtekst. */
    public function reset(string $key)
    {
        MailTemplate::where('key', $key)->delete();

        return redirect()->route('admin.mails.edit', $key)->with('success', 'De standaardtekst is hersteld.');
    }

    /** Voorbeeld met verzonnen gegevens, zonder op te slaan of te versturen. */
    public function preview(Request $request, string $key)
    {
        $validator = $this->validator($request, $key);
        if ($validator->fails()) {
            return response('<p style="font-family: Arial; color: #991b1b;">' . implode('<br>', array_map('e', $validator->errors()->all())) . '</p>');
        }

        $texts = $validator->validated();

        return match ($key) {
            'welcome' => new Welcome('Jan de Vries', 'jan@voorbeeld.nl', $texts),
            'password-reset' => new PasswordReset('Jan de Vries', '#', $texts),
            'code-assigned' => new CodeAssigned('Jan de Vries', ['7K9X2M4B'], 2, $texts),
            'order-ready' => new OrderReadyForPickup(
                'Jan de Vries',
                collect([new Claim(['product_name' => 'T-shirt', 'color' => 'Zwart', 'size' => 'M'])]),
                config('admin.pickup_location'),
                config('admin.pickup_hours'),
                null,
                $texts,
            ),
        };
    }

    private function validator(Request $request, string $key)
    {
        $allowed = array_keys(MailTemplate::TEMPLATES[$key]['variables']);

        // Een typefout zoals {nam} zou anders letterlijk in de mail komen
        $knownVariables = function ($attribute, $value, $fail) use ($allowed) {
            preg_match_all('/\{([^{}\s]+)\}/', (string) $value, $matches);
            foreach (array_diff(array_unique($matches[1]), $allowed) as $unknown) {
                $fail('{' . $unknown . '} bestaat niet. Je kunt gebruiken: {' . implode('}, {', $allowed) . '}.');
            }
        };

        return Validator::make($request->all(), [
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
}
