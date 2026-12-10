@extends('layouts.admin')

@section('title', 'Mail Bewerken — ' . $template['label'])

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div style="margin-bottom: 2rem;">
        <a href="{{ route('admin.mails.index') }}" style="font-family: var(--font-body); font-weight: 700; color: var(--color-muted); text-transform: uppercase;">
            ← Terug naar Mails
        </a>
        <h1 style="font-size: clamp(2rem, 4vw, 3rem); margin-top: 0.5rem;">MAIL BEWERKEN</h1>
        <p style="color: var(--color-muted);"><strong>{{ $template['label'] }}.</strong> {{ $template['when'] }}</p>
    </div>

    <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2.5rem; box-shadow: var(--shadow-card);">
        <div style="background-color: #fff8d6; border: 1px solid #f0d860; padding: 1rem 1.25rem; margin-bottom: 1.75rem; font-size: 0.9rem; line-height: 1.7;">
            <strong>Deze woorden worden automatisch ingevuld:</strong><br>
            @foreach($template['variables'] as $name => $description)
                <code>{{ '{' . $name . '}' }}</code> = {{ $description }}<br>
            @endforeach
            Zet <code>**</code> om tekst heen om die <strong>vet</strong> te maken: <code>**zo**</code>.
        </div>

        <form action="{{ route('admin.mails.update', $key) }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="subject" class="form-label">Onderwerp *</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject', $texts['subject']) }}" maxlength="150" required class="form-control">
            </div>

            <div class="form-group">
                <label for="body_top" class="form-label">Tekst bovenaan *</label>
                <textarea id="body_top" name="body_top" rows="7" maxlength="5000" required class="form-control">{{ old('body_top', $texts['body_top']) }}</textarea>
            </div>

            <p style="border: 2px dashed var(--color-border); padding: 0.85rem 1rem; margin-bottom: 1.5rem; font-size: 0.9rem; color: #555;">
                Hier zet de webshop automatisch: <strong>{{ $template['block'] }}</strong>.
            </p>

            <div class="form-group">
                <label for="body_bottom" class="form-label">Tekst onderaan *</label>
                <textarea id="body_bottom" name="body_bottom" rows="7" maxlength="5000" required class="form-control">{{ old('body_bottom', $texts['body_bottom']) }}</textarea>
            </div>

            <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-brand" style="flex: 1;">Opslaan →</button>
                <button type="submit" class="btn btn-outline" formaction="{{ route('admin.mails.preview', $key) }}" formtarget="mailPreview"
                        onclick="document.getElementById('previewBox').style.display = 'block';">Voorbeeld bekijken</button>
            </div>
        </form>

        @if($isChanged)
            <form action="{{ route('admin.mails.reset', $key) }}" method="POST" style="margin-top: 1rem;" onsubmit="return confirm('Je aangepaste tekst gaat verloren. Standaardtekst herstellen?');">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">Standaardtekst herstellen</button>
            </form>
        @endif
    </div>

    <div id="previewBox" style="display: none; margin-top: 2rem;">
        <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">Voorbeeld</h2>
        <p style="font-size: 0.9rem; color: var(--color-muted); margin-bottom: 1rem;">Met verzonnen gegevens. Er is nog niets opgeslagen of verstuurd.</p>
        <iframe name="mailPreview" title="Voorbeeld van de mail" style="width: 100%; height: 720px; border: 1px solid var(--color-border); background: #fff;"></iframe>
    </div>
</div>
@endsection
