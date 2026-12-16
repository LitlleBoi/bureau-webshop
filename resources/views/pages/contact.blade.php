@extends('layouts.app')

@section('title', 'Contact — Het BUREAU')

@section('content')
<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
    <div style="max-width: 860px; margin: 0 auto;">
        <span class="hero-tag">Vragen of Hulp?</span>
        <h1 style="font-size: clamp(2.5rem, 5vw, 4.5rem); margin-bottom: 1.5rem;">CONTACT</h1>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;" class="cart-grid">
            <!-- Contact Informatie -->
            <div>
                <div style="background-color: var(--color-ink); color: var(--color-cream); border: 1px solid var(--color-border); padding: 2rem; margin-bottom: 1.5rem;">
                    <h3 style="color: var(--color-brand); font-size: 1.5rem; margin-bottom: 1rem;">HET BUREAU HOOFDKANTOOR</h3>
                    <p style="font-size: 0.95rem; line-height: 1.7; color: rgba(255,255,255,0.8);">
                        📍 Koningin Wilhelminalaan 7<br>
                        3526 XC Utrecht<br>
                        Nederland
                    </p>
                    <p style="font-size: 0.95rem; line-height: 1.7; color: rgba(255,255,255,0.8); margin-top: 1rem;">
                        ✉ <a href="mailto:{{ config('admin.contact_email') }}?subject=[Het%20BUREAU]%20Vraag%20aan%20HR" style="color: var(--color-brand); text-decoration: underline;">{{ config('admin.contact_email') }}</a><br>
                        ☎ +31 (0)30 280 7070
                    </p>
                </div>

                <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 1.5rem; box-shadow: var(--shadow-card); margin-bottom: 1.5rem;">
                    <h4 style="font-size: 1.15rem; margin-bottom: 0.5rem;">VOUCHERCODE KWIJT?</h4>
                    <p style="font-size: 0.9rem; color: #555; line-height: 1.5; margin-bottom: 1rem;">
                        Geen probleem! Stuur een mailtje naar de HR-afdeling met vermelding van je personeelsnummer, dan sturen we je direct een nieuwe code toe.
                    </p>
                    <button type="button" id="quickVoucherBtn" class="btn btn-outline btn-sm" style="width: 100%;">
                        ⚡ Mail direct over vouchercode
                    </button>
                </div>

            </div>

            <!-- Contact Formulier -->
            <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2rem; box-shadow: var(--shadow-card); position: relative;">
                
                <div id="contactFormContainer">
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">Stuur ons een bericht</h2>
                    <p style="font-size: 0.88rem; color: #666; margin-bottom: 1.25rem; line-height: 1.5;">
                        Typ hieronder je bericht. Het wordt direct naar ons verstuurd; je krijgt antwoord op je e-mailadres.
                    </p>

                    <form id="contactForm" action="{{ route('contact.send') }}" method="POST">
                        @csrf

                        @if($errors->any())
                            <div style="background-color: #fef2f2; border: 1px solid #ef4444; color: #991b1b; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.9rem;">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="form-group" style="margin-bottom: 1.1rem;">
                            <label for="name" class="form-label" style="display: block; font-weight: 600; margin-bottom: 0.35rem; font-size: 0.9rem;">Naam *</label>
                            <input type="text" id="name" name="name" value="{{ old('name', auth()->user()?->name) }}" required class="form-control" placeholder="Jouw volledige naam">
                        </div>

                        <div class="form-group" style="margin-bottom: 1.1rem;">
                            <label for="email" class="form-label" style="display: block; font-weight: 600; margin-bottom: 0.35rem; font-size: 0.9rem;">E-mailadres *</label>
                            <input type="email" id="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required class="form-control" placeholder="jouw.naam@hetbureau.nl">
                        </div>

                        <div class="form-group" style="margin-bottom: 1.1rem;">
                            <label for="subject" class="form-label" style="display: block; font-weight: 600; margin-bottom: 0.35rem; font-size: 0.9rem;">Onderwerp *</label>
                            <select id="subject" name="subject" class="form-control" required style="cursor: pointer;">
                                @foreach(['Vouchercode opvragen / kwijt', 'Vraag over bestelling & ophalen', 'Vraag over een product', 'Probleem met mijn account', 'Algemene vraag aan HR'] as $option)
                                    <option value="{{ $option }}" @selected(old('subject', 'Algemene vraag aan HR') === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 1.25rem;">
                            <label for="message" class="form-label" style="display: block; font-weight: 600; margin-bottom: 0.35rem; font-size: 0.9rem;">Bericht *</label>
                            <textarea id="message" name="message" rows="5" required class="form-control" placeholder="Waar kunnen we je mee helpen?">{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" id="submitBtn" class="btn btn-brand btn-block" style="padding: 1.1rem; font-size: 1rem; font-weight: 800;">
                            Verstuur bericht →
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function () {
    const subjectInput = document.getElementById('subject');
    const messageInput = document.getElementById('message');

    // Dubbel klikken mag geen dubbele mail opleveren
    document.getElementById('contactForm').addEventListener('submit', function () {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.textContent = 'Bezig met versturen...';
    });

    document.getElementById('quickVoucherBtn').addEventListener('click', function () {
        subjectInput.value = 'Vouchercode opvragen / kwijt';
        if (!messageInput.value) {
            messageInput.value = 'Beste HR, ik ben mijn vouchercode kwijt of heb deze nog niet ontvangen. Zouden jullie mij een nieuwe code kunnen sturen? Mijn personeelsnummer is: ';
        }
        messageInput.focus();
        messageInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});
</script>
@endsection
