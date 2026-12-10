@extends('layouts.app')

@section('title', 'Nieuw wachtwoord — Het BUREAU Webshop')

@section('content')
<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
    <div style="max-width: 480px; margin: 0 auto;">
        <h1 style="font-size: clamp(2rem, 5vw, 3rem); margin-bottom: 0.5rem;">NIEUW WACHTWOORD</h1>
        <p style="color: var(--color-muted); font-size: 1.05rem; margin-bottom: 2rem;">
            Kies een nieuw wachtwoord voor <strong>{{ $email }}</strong>.
        </p>

        <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2rem; box-shadow: var(--shadow-card);">
            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}" autocomplete="username">

                <div class="form-group">
                    <label for="password" class="form-label">Nieuw wachtwoord (min. 6 tekens)</label>
                    <input type="password" id="password" name="password" required minlength="6" autofocus autocomplete="new-password" class="form-control">
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Herhaal wachtwoord</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6" autocomplete="new-password" class="form-control">
                </div>

                <button type="submit" class="btn btn-brand btn-block" style="padding: 1rem; font-size: 1.1rem;">
                    Wachtwoord opslaan →
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
