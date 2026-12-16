{{-- Afbeelding per kleur: uploaden of URL. Verwacht $colorImages (array kleur => pad/URL). De rijen volgen live het kleurenveld (#colors). --}}
@php
    $colorValues = old('color_images', $colorImages ?? []);
    $colorPreviews = collect($colorValues)->map(fn ($v) => \App\Models\Product::imageUrl($v))->all();
@endphp
<div class="form-group">
    <label class="form-label">Afbeelding per kleur (Optioneel)</label>
    <span style="display: block; margin-bottom: 0.75rem; font-size: 0.85rem; color: var(--color-muted);">
        Upload een foto of plak een URL. Leeg gelaten? Dan wordt de hoofdafbeelding gebruikt voor die kleur.
    </span>
    <div id="colorImageRows"
         data-values='@json((object) $colorValues)'
         data-previews='@json((object) $colorPreviews)'
         style="display: flex; flex-direction: column; gap: 0.75rem;"></div>
    @error('color_images.*') <span style="display: block; margin-top: 0.5rem; color: #c2361c; font-size: 0.85rem;">{{ $message }}</span> @enderror
    @error('color_image_files.*') <span style="display: block; margin-top: 0.5rem; color: #c2361c; font-size: 0.85rem;">{{ $message }}</span> @enderror
</div>

<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', () => {
    const colorsInput = document.getElementById('colors');
    const wrap = document.getElementById('colorImageRows');
    const values = JSON.parse(wrap.dataset.values || '{}');
    const previews = JSON.parse(wrap.dataset.previews || '{}');
    // Rijen per kleur bewaren, zodat een gekozen bestand niet verdwijnt als je de kleurenlijst aanpast
    const rows = {};

    function makeRow(color) {
        const row = document.createElement('div');
        row.style.cssText = 'display: grid; grid-template-columns: 54px 120px 1fr; gap: 0.75rem; align-items: center; padding: 0.6rem; border: 1px solid var(--color-border); background: #fff;';

        const preview = document.createElement('img');
        preview.alt = '';
        preview.style.cssText = 'width: 54px; height: 54px; object-fit: cover; border: 1px solid var(--color-border); background: var(--color-cream);';
        const show = src => { preview.style.visibility = src ? 'visible' : 'hidden'; if (src) preview.src = src; };
        show(previews[color] || '');

        const label = document.createElement('strong');
        label.textContent = color;
        label.style.cssText = 'font-size: 0.9rem; text-transform: uppercase; overflow-wrap: anywhere;';

        const inputs = document.createElement('div');
        inputs.style.cssText = 'display: flex; flex-direction: column; gap: 0.4rem;';

        const file = document.createElement('input');
        file.type = 'file';
        file.name = 'color_image_files[' + color + ']';
        file.accept = 'image/jpeg,image/png,image/webp,image/gif';
        file.className = 'form-control';
        file.style.padding = '0.45rem';

        const url = document.createElement('input');
        url.type = 'text';
        url.name = 'color_images[' + color + ']';
        url.className = 'form-control';
        url.placeholder = '…of plak een URL';
        url.value = values[color] || '';

        file.addEventListener('change', () => {
            if (file.files[0]) show(URL.createObjectURL(file.files[0]));
        });
        url.addEventListener('input', () => {
            if (file.files[0]) return;
            if (!url.value) show('');
            else if (/^https?:\/\//i.test(url.value)) show(url.value);
        });

        inputs.append(file, url);
        row.append(preview, label, inputs);
        return row;
    }

    function render() {
        const colors = [...new Set(colorsInput.value.split(',').map(c => c.trim()).filter(Boolean))];
        wrap.replaceChildren();

        if (!colors.length) {
            wrap.innerHTML = '<span style="font-size: 0.9rem; color: var(--color-muted);">Vul eerst hierboven de kleuren in.</span>';
            return;
        }
        colors.forEach(color => {
            rows[color] = rows[color] || makeRow(color);
            wrap.appendChild(rows[color]);
        });
    }

    colorsInput.addEventListener('input', render);
    render();
});
</script>
