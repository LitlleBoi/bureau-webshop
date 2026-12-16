@extends('layouts.admin')

@section('title', 'Mail Bekijken — ' . $orderRef)

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div style="margin-bottom: 2rem;">
        <a href="{{ route('admin.dashboard') }}" style="font-family: var(--font-body); font-weight: 700; color: var(--color-muted); text-transform: uppercase;">
            ← Annuleren
        </a>
        <h1 style="font-size: clamp(2rem, 4vw, 3rem); margin-top: 0.5rem;">MAIL BEKIJKEN</h1>
        <p style="color: var(--color-muted);">
            Bestelling <strong>{{ $orderRef }}</strong>, aan <strong>{{ $first->user_name }}</strong> (<span class="admin-email">{{ $first->user_email }}</span>).
            De status verandert pas naar <strong>"{{ \App\Models\Claim::labelFor($status) }}"</strong> als je de mail verstuurt. Je aanpassing geldt alleen voor deze mail.
        </p>
    </div>

    <div class="admin-card" style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2.5rem; box-shadow: var(--shadow-card);">
        <form id="orderMailForm" action="{{ route('admin.orders.status', $orderRef) }}" method="POST">
            @csrf
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="form-group">
                <label for="subject" class="form-label">Onderwerp *</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject', $texts['subject']) }}" maxlength="150" required class="form-control">
            </div>

            <div class="form-group">
                <label for="body_top" class="form-label">Tekst bovenaan *</label>
                <textarea id="body_top" name="body_top" rows="7" maxlength="5000" required class="form-control">{{ old('body_top', $texts['body_top']) }}</textarea>
            </div>

            <p style="border: 2px dashed var(--color-border); padding: 0.85rem 1rem; margin-bottom: 1.5rem; font-size: 0.9rem; color: #555;">
                Hier zet de webshop automatisch: <strong>{{ $block }}</strong>.
            </p>

            @if($status === 'ready_for_pickup')
            <div class="form-group">
                <label for="note" class="form-label">Opmerking (optioneel)</label>
                <input type="text" id="note" name="note" value="{{ old('note', $note) }}" maxlength="500" class="form-control">
            </div>
            @endif

            <div class="form-group">
                <label for="body_bottom" class="form-label">Tekst onderaan *</label>
                <textarea id="body_bottom" name="body_bottom" rows="7" maxlength="5000" required class="form-control">{{ old('body_bottom', $texts['body_bottom']) }}</textarea>
            </div>

            <p style="font-size: 0.9rem; color: var(--color-muted);">Zet <code>**</code> om tekst heen om die <strong>vet</strong> te maken: <code>**zo**</code>.</p>

            <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-brand" style="flex: 1;">Opslaan en mail versturen →</button>
                <button type="submit" id="previewButton" class="btn btn-outline" formaction="{{ route('admin.orders.mail.preview', $orderRef) }}" formtarget="mailPreview">Voorbeeld vernieuwen</button>
            </div>
        </form>
    </div>

    <div style="margin-top: 2rem;">
        <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">Zo ziet de klant de mail</h2>
        <p style="font-size: 0.9rem; color: var(--color-muted); margin-bottom: 1rem;">Iets aangepast? Klik op "Voorbeeld vernieuwen". Er is nog niets verstuurd.</p>
        <iframe name="mailPreview" title="Voorbeeld van de mail" style="width: 100%; height: 720px; border: 1px solid var(--color-border); background: #fff;"></iframe>
    </div>
</div>
@endsection

@section('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    // Het voorbeeld meteen tonen
    document.getElementById('orderMailForm').requestSubmit(document.getElementById('previewButton'));
</script>
@endsection
