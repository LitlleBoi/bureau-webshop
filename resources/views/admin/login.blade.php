<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Beheer — Het BUREAU</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body style="background-color: var(--color-ink); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem;">
    <div style="width: 100%; max-width: 420px;">
        <h1 style="color: var(--color-brand); font-size: 2.25rem; text-align: center; margin-bottom: 0.5rem;">BEHEER</h1>
        <p style="color: rgba(255,255,255,0.65); text-align: center; margin-bottom: 2rem; font-size: 0.95rem;">
            Inloggen voor beheerders van Het BUREAU
        </p>

        <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2rem; box-shadow: var(--shadow-card);">
            @if(session('success'))
                <p style="color: #15803d; font-weight: 700; margin-bottom: 1rem;">✓ {{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p style="color: #dc2626; font-weight: 700; margin-bottom: 1rem;">⚠ {{ session('error') }}</p>
            @endif
            @error('email')
                <p style="color: #dc2626; font-weight: 700; margin-bottom: 1rem;">⚠ {{ $message }}</p>
            @enderror
            @error('password')
                <p style="color: #dc2626; font-weight: 700; margin-bottom: 1rem;">⚠ {{ $message }}</p>
            @enderror

            <form action="{{ route('admin.login.post') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="email" class="form-label">E-mailadres</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Wachtwoord</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" class="form-control">
                </div>

                <button type="submit" class="btn btn-brand btn-block" style="padding: 1rem; font-size: 1.05rem;">
                    Inloggen →
                </button>
            </form>
        </div>
    </div>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
