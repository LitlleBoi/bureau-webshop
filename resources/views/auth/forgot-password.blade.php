@extends('layouts.app')

@section('title', 'Wachtwoord vergeten — Het BUREAU Webshop')

@section('content')
<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
    <div style="max-width: 480px; margin: 0 auto;">
        <h1 style="font-size: clamp(2rem, 5vw, 3rem); margin-bottom: 0.5rem;">WACHTWOORD VERGETEN</h1>
        <p style="color: var(--color-muted); font-size: 1.05rem; margin-bottom: 2rem;">
            Vul je e-mailadres in. Je krijgt een mail met een link om een nieuw wachtwoord te kiezen.
        </p>

        <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2rem; box-shadow: var(--shadow-card);">
            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="email" class="form-label">E-mailadres</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control">
                </div>

                <button type="submit" class="btn btn-brand btn-block" style="padding: 1rem; font-size: 1.1rem;">
                    Verstuur link →
                </button>
            </form>

            <p style="margin-top: 1.5rem; text-align: center; font-size: 0.95rem;">
                <a href="{{ route('login') }}" style="color: var(--color-orange); font-weight: 700; text-decoration: underline;">Terug naar inloggen</a>
            </p>
        </div>
    </div>
</div>
@endsection
