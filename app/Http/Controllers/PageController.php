<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PageController extends Controller
{
    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    /** Mailt het bericht van de klant direct naar het contactadres van de webshop. */
    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'name.required' => 'Vul je naam in.',
            'email.required' => 'Vul je e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'subject.required' => 'Kies een onderwerp.',
            'message.required' => 'Vul een bericht in.',
            'message.max' => 'Je bericht mag maximaal 5000 tekens lang zijn.',
        ]);

        try {
            Mail::to(config('admin.contact_email'))->send(new ContactMessage(
                $data['name'],
                $data['email'],
                $data['subject'],
                $data['message'],
            ));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Je bericht kon niet worden verstuurd. Probeer het later opnieuw.');
        }

        return redirect()->route('contact')->with('success', 'Je bericht is verstuurd! We reageren zo snel mogelijk.');
    }
}
