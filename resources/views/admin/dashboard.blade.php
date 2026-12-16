@extends('layouts.admin')

@php
    $isAdmin = auth()->user()->isAdmin();
    $statusStyles = [
        'claimed' => 'background-color: #FFF1E0; color: #C25E00;',
        'ready_for_pickup' => 'background-color: #E6F5EC; color: #17824A;',
        'picked_up' => 'background-color: #ECECEC; color: #555;',
    ];
    $filters = [
        'open' => 'Openstaand',
        'claimed' => \App\Models\Claim::STATUSES['claimed'],
        'ready_for_pickup' => \App\Models\Claim::STATUSES['ready_for_pickup'],
        'picked_up' => \App\Models\Claim::STATUSES['picked_up'],
        'all' => 'Alles',
    ];
@endphp

@section('title', $isAdmin ? 'Admin Dashboard' : 'Bestellingen')

@section('content')
<!-- Header -->
<div style="margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
    <div>
        <p class="section-label">{{ $isAdmin ? 'Beheeromgeving' : 'Bewerker · ' . auth()->user()->name }}</p>
        <h1 style="font-size: clamp(2.5rem, 5vw, 4rem);">{{ $isAdmin ? 'ADMIN DASHBOARD' : 'BESTELLINGEN' }}</h1>
    </div>

    @if($isAdmin)
        <div style="display: flex; gap: 0.75rem;">
            <a href="{{ route('admin.products.create') }}" class="btn btn-brand btn-sm">+ Product Toevoegen</a>
            <a href="{{ route('admin.codes.index') }}" class="btn btn-dark btn-sm">+ Code Aanmaken</a>
        </div>
    @endif
</div>

@if($isAdmin)
<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card" style="background-color: var(--color-brand);">
        <p class="stat-val" style="color: #000;">{{ $productsCount }}</p>
        <p class="stat-label" style="color: #000;">Producten</p>
        <p style="font-size: 0.85rem; font-family: var(--font-body); font-weight: 700; color: rgba(0,0,0,0.7); text-transform: uppercase;">
            {{ $availableProductsCount }} beschikbaar
        </p>
    </div>

    <div class="stat-card" style="background-color: var(--color-ink); color: var(--color-cream);">
        <p class="stat-val" style="color: var(--color-brand);">{{ $codesCount }}</p>
        <p class="stat-label">Vouchercodes</p>
        <p style="font-size: 0.85rem; font-family: var(--font-body); font-weight: 700; color: rgba(255,255,255,0.7); text-transform: uppercase;">
            {{ $usedCodesCount }} reeds gebruikt
        </p>
    </div>

    <div class="stat-card" style="background-color: var(--color-orange); color: #fff;">
        <p class="stat-val">{{ $statusCounts['claimed'] ?? 0 }}</p>
        <p class="stat-label">Nieuw binnen</p>
        <p style="font-size: 0.85rem; font-family: var(--font-body); font-weight: 700; color: rgba(255,255,255,0.8); text-transform: uppercase;">
            {{ $claimsCount }} producten totaal geclaimd
        </p>
    </div>

    <div class="stat-card" style="background-color: var(--color-card);">
        <p class="stat-val">{{ $usersCount }}</p>
        <p class="stat-label">Gebruikers</p>
        <p style="font-size: 0.85rem; font-family: var(--font-body); font-weight: 700; color: var(--color-muted); text-transform: uppercase;">
            Medewerkers, bewerkers & admins
        </p>
    </div>
</div>
@endif

<!-- Bestellingen -->
<div style="margin-bottom: 3rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
        <h2 style="font-size: 1.5rem;">Bestellingen</h2>
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            @foreach($filters as $key => $label)
                @php
                    $count = match ($key) {
                        'open' => ($statusCounts['claimed'] ?? 0) + ($statusCounts['ready_for_pickup'] ?? 0),
                        'all' => null,
                        default => $statusCounts[$key] ?? 0,
                    };
                @endphp
                <a href="{{ route('admin.dashboard', ['status' => $key]) }}"
                   class="btn btn-sm {{ $statusFilter === $key ? 'btn-dark' : 'btn-outline' }}">
                    {{ $label }}@if(!is_null($count)) ({{ $count }})@endif
                </a>
            @endforeach
        </div>
    </div>

    <p style="font-size: 0.85rem; color: var(--color-muted); margin-bottom: 1rem;">
        Zet je een bestelling op <strong>"{{ \App\Models\Claim::STATUSES['ready_for_pickup'] }}"</strong>, dan krijgt de klant automatisch een e-mail met de ophaallocatie:
        <strong>{{ $pickupLocation }}</strong>.
        Bij <strong>"{{ \App\Models\Claim::STATUSES['picked_up'] }}"</strong> krijgt de klant een bevestiging per e-mail.
        Wil je de mail eerst aanpassen? Klik dan eerst op "Mail eerst bewerken" (de knop wordt groen) en daarna op Opslaan.
    </p>

    <div class="data-table-wrap">
        @if($orders->isEmpty())
            <p style="padding: 2.5rem; text-align: center; color: var(--color-muted); font-family: var(--font-body); font-weight: 700; text-transform: uppercase;">
                Geen bestellingen gevonden.
            </p>
        @else
            <table class="data-table data-cards">
                <thead>
                    <tr>
                        <th>Bestelling-ID</th>
                        <th>Klant</th>
                        <th>Producten</th>
                        <th>Status</th>
                        <th>Status aanpassen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $ref => $items)
                        @php
                            $first = $items->first();
                            $status = $first->status;
                        @endphp
                        <tr>
                            <td data-label="Bestelling-ID">
                                <strong style="font-family: var(--font-display); font-size: 1rem; letter-spacing: 0.05em;">{{ $ref }}</strong><br>
                                <span style="font-size: 0.8rem; color: #666;">{{ $first->created_at->format('d-m-Y H:i') }}</span><br>
                                <span style="font-size: 0.8rem; color: #666;">Code: {{ $first->code_value }}</span>
                            </td>
                            <td data-label="Klant">
                                <strong>{{ $first->user_name }}</strong><br>
                                <span class="admin-email" style="font-size: 0.8rem; color: #666;">{{ $first->user_email }}</span>
                            </td>
                            <td data-label="Producten">
                                @foreach($items as $c)
                                    <div style="margin-bottom: 0.35rem;">
                                        <strong>{{ $c->product_name }}</strong><br>
                                        <span style="font-size: 0.8rem; color: #666;">{{ $c->color }}@if($c->size) · {{ $c->size }}@endif</span>
                                    </div>
                                @endforeach
                            </td>
                            <td data-label="Status">
                                <span class="badge-status" style="font-size: 0.75rem; {{ $statusStyles[$status] ?? $statusStyles['claimed'] }}">
                                    {{ $first->statusLabel() }}
                                </span>
                            </td>
                            <td data-label="Status aanpassen" style="min-width: 220px;">
                                <form action="{{ route('admin.orders.status', $ref) }}" method="POST" style="display: flex; flex-direction: column; gap: 0.5rem;">
                                    @csrf
                                    <select name="status" class="form-control js-order-status" data-current="{{ $status }}" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;">
                                        @foreach(\App\Models\Claim::STATUSES as $value => $label)
                                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="js-edit-mail" hidden>
                                        <label class="toggle-btn">
                                            <input type="checkbox" name="edit_mail" value="1" autocomplete="off">
                                            <span>Mail eerst bewerken</span>
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-brand btn-sm">Opslaan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

@if($isAdmin)
<!-- Recente Codes Overzicht -->
<div style="max-width: 640px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h2 style="font-size: 1.5rem;">Recente Codes</h2>
        <a href="{{ route('admin.codes.index') }}" style="font-family: var(--font-body); font-weight: 700; font-size: 0.85rem; color: var(--color-orange); text-transform: uppercase;">
            Alle codes →
        </a>
    </div>

    <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 1.25rem; box-shadow: var(--shadow-card);">
        @foreach($recentCodes as $code)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid var(--color-border-light);">
                <div>
                    <span style="font-family: var(--font-display); font-weight: 900; font-size: 1.2rem; letter-spacing: 0.1em;">
                        {{ $code->code }}
                    </span>
                    <div style="font-size: 0.8rem; color: #666;">
                        @if($code->assignedUser)
                            Toegewezen aan: <strong>{{ $code->assignedUser->name }}</strong>
                        @else
                            <span style="color: var(--color-muted);">Vrij beschikbaar</span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="badge-status {{ $code->used ? 'badge-soldout' : 'badge-available' }}" style="font-size: 0.75rem;">
                        {{ $code->used ? 'Gebruikt' : 'Vrij' }}
                    </span>
                </div>
            </div>
        @endforeach

        <div style="margin-top: 1.25rem; text-align: center;">
            <a href="{{ route('admin.codes.index') }}" class="btn btn-outline btn-sm btn-block">
                Beheer alle codes & toewijzingen
            </a>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    // Knop "Mail eerst bewerken" alleen tonen als de nieuwe status een mail verstuurt
    const mailStatuses = @json(array_keys(\App\Http\Controllers\AdminController::STATUS_MAILS));
    document.querySelectorAll('.js-order-status').forEach(select => {
        const option = select.form.querySelector('.js-edit-mail');
        const toggle = () => {
            option.hidden = select.value === select.dataset.current || !mailStatuses.includes(select.value);
            option.querySelector('input').checked = false; // altijd uit, tot je er zelf op klikt
        };
        select.addEventListener('change', toggle);
        window.addEventListener('pageshow', toggle);
    });
</script>
@endsection
