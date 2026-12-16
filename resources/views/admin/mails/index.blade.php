@extends('layouts.admin')

@section('title', 'Mails')

@section('content')
<h1 style="font-size: clamp(2rem, 4vw, 3rem); margin-bottom: 0.5rem;">MAILS</h1>
<p style="color: var(--color-muted); margin-bottom: 2rem;">Pas de teksten aan van de mails die klanten automatisch krijgen.</p>

<div class="data-table-wrap">
    <table class="data-table data-cards">
        <thead>
            <tr>
                <th>Mail</th>
                <th>Onderwerp</th>
                <th>Tekst</th>
                <th style="text-align: right;">Actie</th>
            </tr>
        </thead>
        <tbody>
            @foreach($templates as $key => $template)
                <tr>
                    <td data-label="Mail">
                        <strong style="font-size: 1.1rem; display: block;">{{ $template['label'] }}</strong>
                        <span style="font-size: 0.85rem; color: #555;">{{ $template['when'] }}</span>
                    </td>
                    <td data-label="Onderwerp">{{ $changed[$key]->subject ?? $template['subject'] }}</td>
                    <td data-label="Tekst">{{ isset($changed[$key]) ? 'Aangepast op ' . $changed[$key]->updated_at->format('d-m-Y') : 'Standaard' }}</td>
                    <td data-label="Actie" style="text-align: right;">
                        <a href="{{ route('admin.mails.edit', $key) }}" class="btn btn-outline btn-sm">Bewerken</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
