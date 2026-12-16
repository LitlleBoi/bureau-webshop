@extends('layouts.admin')

@section('title', 'Producten Beheren — Het BUREAU Beheer')

@section('content')
<div style="margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
    <div>
        <p class="section-label">Catalogus Beheer</p>
        <h1 style="font-size: clamp(2.5rem, 5vw, 4rem);">PRODUCTEN OVERZICHT</h1>
    </div>

    <a href="{{ route('admin.products.create') }}" class="btn btn-brand">
        + Nieuw Product Toevoegen
    </a>
</div>

<div class="data-table-wrap">
    <table class="data-table data-cards">
        <thead>
            <tr>
                <th>Afbeelding & Naam</th>
                <th>Categorie</th>
                <th>Kleuren & Maten</th>
                <th>Voorraad</th>
                <th>Status</th>
                <th style="text-align: right;">Acties</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $p)
                <tr>
                    <td data-label="Product">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <img src="{{ $p->imageUrlMain() }}" alt="{{ $p->name_nl }}" style="width: 54px; height: 54px; object-fit: cover; border: 1px solid var(--color-border); flex-shrink: 0;">
                            <div>
                                <strong style="font-size: 1.1rem; display: block;">{{ $p->name_nl }}</strong>
                                @if($p->tag)
                                    <span style="font-family: var(--font-body); font-weight: 700; font-size: 0.75rem; color: var(--color-orange); text-transform: uppercase;">
                                        {{ $p->tag }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td data-label="Categorie">
                        <span style="font-family: var(--font-body); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; color: var(--color-muted);">
                            {{ $p->category }}
                        </span>
                    </td>
                    <td data-label="Kleuren &amp; maten">
                        <div style="font-size: 0.85rem; color: #555;">
                            Kleur: {{ is_array($p->colors) ? implode(', ', $p->colors) : $p->colors }}<br>
                            @if(!empty($p->sizes))
                                Maat: {{ is_array($p->sizes) ? implode(', ', $p->sizes) : $p->sizes }}
                            @endif
                        </div>
                    </td>
                    <td data-label="Voorraad">
                        @php $leeg = $p->variants->where('stock', 0)->count(); @endphp
                        <strong style="font-size: 1.1rem; display: block;">{{ $p->totalStock() }} stuks</strong>
                        @if($leeg > 0 && $p->isClaimable())
                            <span style="display: block; font-size: 0.75rem; color: #C2361C;">{{ $leeg }} {{ $leeg === 1 ? 'variant' : 'varianten' }} op 0</span>
                        @endif
                        <a href="{{ route('admin.products.stock.edit', $p->id) }}" class="btn btn-outline btn-sm" style="margin-top: 0.4rem;">Voorraad beheren</a>
                    </td>
                    <td data-label="Status">
                        <span class="badge-status {{ $p->isClaimable() ? 'badge-available' : 'badge-soldout' }}">
                            {{ $p->isClaimable() ? '✓ Beschikbaar' : '✕ Uitverkocht' }}
                        </span>
                    </td>
                    <td data-label="Acties" style="text-align: right;">
                        <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                            <a href="{{ route('admin.products.edit', $p->id) }}" class="btn btn-outline btn-sm">
                                Bewerken
                            </a>

                            <form action="{{ route('admin.products.delete', $p->id) }}" method="POST" onsubmit="return confirm('Weet je zeker dat je {{ $p->name_nl }} wilt verwijderen?');">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">
                                    Verwijderen
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div style="margin-top: 2rem;">
    {{ $products->links() }}
</div>
@endsection
