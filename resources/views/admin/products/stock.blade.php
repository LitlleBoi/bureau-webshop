@extends('layouts.admin')

@section('title', 'Voorraad — ' . $product->name_nl)

@section('content')
@php
    $colors = $product->colors ?: ['Standaard'];
    $sizes = $product->sizes ?: [null];
    $hasSizes = !empty($product->sizes);
@endphp
<div style="max-width: 1000px; margin: 0 auto;">
    <div style="margin-bottom: 2rem;">
        <a href="{{ route('admin.products.index') }}" style="font-family: var(--font-body); font-weight: 700; color: var(--color-muted); text-transform: uppercase;">
            ← Terug naar Producten
        </a>
        <h1 style="font-size: clamp(2rem, 4vw, 3rem); margin-top: 0.5rem;">VOORRAAD: {{ $product->name_nl }}</h1>
        <p style="color: var(--color-muted); margin-top: 0.5rem;">
            Vul per kleur{{ $hasSizes ? ' en maat' : '' }} in hoeveel stuks er zijn. Leeg of 0 = uitverkocht.
            Totaal nu: <strong>{{ $product->totalStock() }}</strong> stuks.
        </p>
    </div>

    <div style="background-color: var(--color-card); border: 1px solid var(--color-border); padding: 2rem; box-shadow: var(--shadow-card);">
        <form action="{{ route('admin.products.stock', $product->id) }}" method="POST">
            @csrf

            <div class="data-table-wrap" style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kleur</th>
                            @foreach($sizes as $size)
                                <th style="text-align: center;">{{ $hasSizes ? 'Maat ' . $size : 'Voorraad' }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($colors as $color)
                            <tr>
                                <td><strong>{{ $color }}</strong></td>
                                @foreach($sizes as $size)
                                    @php $v = $product->variantFor($color, $size); @endphp
                                    <td style="text-align: center;">
                                        @if($v)
                                            <input type="number" name="stock[{{ $v->id }}]" min="0" step="1"
                                                   value="{{ old('stock.' . $v->id, $v->stock) }}" placeholder="0"
                                                   aria-label="Voorraad {{ $v->label() }}"
                                                   class="form-control"
                                                   style="width: 5.5rem; margin: 0 auto; padding: 0.35rem 0.5rem; text-align: center; {{ $v->stock === 0 ? 'border-color: #C2361C;' : '' }}">
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p style="font-size: 0.85rem; color: var(--color-muted); margin-top: 1rem;">
                Kleuren of maten toevoegen of weghalen doe je via
                <a href="{{ route('admin.products.edit', $product->id) }}" style="text-decoration: underline;">Product bewerken</a>.
            </p>

            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-brand" style="flex: 1;">Voorraad Opslaan →</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Terug</a>
            </div>
        </form>
    </div>
</div>
@endsection
