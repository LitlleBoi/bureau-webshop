<?php

namespace App\Http\Controllers;

use App\Mail\CodeAssigned;
use App\Mail\OrderPickedUp;
use App\Mail\OrderPlaced;
use App\Mail\OrderReadyForPickup;
use App\Mail\PasswordReset;
use App\Mail\Welcome;
use App\Models\Claim;
use App\Models\MailTemplate;
use Illuminate\Http\Request;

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
        MailTemplate::updateOrCreate(['key' => $key], MailTemplate::validator($request->all(), $key)->validate());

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
        $validator = MailTemplate::validator($request->all(), $key);
        if ($validator->fails()) {
            return response('<p style="font-family: Arial; color: #991b1b;">' . implode('<br>', array_map('e', $validator->errors()->all())) . '</p>');
        }

        $texts = $validator->validated();
        $claims = collect([new Claim(['order_ref' => 'B7K3QX9A2', 'product_name' => 'T-shirt', 'color' => 'Zwart', 'size' => 'M'])]);

        return match ($key) {
            'welcome' => new Welcome('Jan de Vries', 'jan@voorbeeld.nl', $texts),
            'password-reset' => new PasswordReset('Jan de Vries', '#', $texts),
            'code-assigned' => new CodeAssigned('Jan de Vries', ['7K9X2M4B'], 2, $texts),
            'order-placed' => new OrderPlaced('Jan de Vries', $claims, $texts),
            'order-picked-up' => new OrderPickedUp('Jan de Vries', $claims, $texts),
            'order-ready' => new OrderReadyForPickup(
                'Jan de Vries',
                $claims,
                config('admin.pickup_location'),
                config('admin.pickup_hours'),
                null,
                $texts,
            ),
        };
    }
}
