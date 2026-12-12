{{-- Afbeelding per kleur. Verwacht $colorImages (array kleur => URL). De velden volgen live het kleurenveld (#colors). --}}
<div class="form-group">
    <label class="form-label">Afbeelding per kleur (Optioneel)</label>
    <span style="display: block; margin-bottom: 0.75rem; font-size: 0.85rem; color: var(--color-muted);">
        Leeg gelaten? Dan wordt de hoofdafbeelding hierboven gebruikt voor die kleur.
    </span>
    <div id="colorImageRows" data-images='@json((object) old('color_images', $colorImages ?? []))' style="display: flex; flex-direction: column; gap: 0.75rem;"></div>
    @error('color_images.*')
        <span style="display: block; margin-top: 0.5rem; color: #c2361c; font-size: 0.85rem;">{{ $message }}</span>
    @enderror
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const colorsInput = document.getElementById('colors');
    const wrap = document.getElementById('colorImageRows');
    // Ingevulde URL's onthouden, ook als een kleur even uit de lijst verdwijnt tijdens het typen
    const values = JSON.parse(wrap.dataset.images || '{}');

    function render() {
        const colors = [...new Set(colorsInput.value.split(',').map(c => c.trim()).filter(Boolean))];
        wrap.innerHTML = '';

        if (!colors.length) {
            wrap.innerHTML = '<span style="font-size: 0.9rem; color: var(--color-muted);">Vul eerst hierboven de kleuren in.</span>';
            return;
        }

        colors.forEach(color => {
            const row = document.createElement('div');
            row.style.cssText = 'display: grid; grid-template-columns: 130px 1fr 54px; gap: 0.75rem; align-items: center;';

            const label = document.createElement('strong');
            label.textContent = color;
            label.style.cssText = 'font-size: 0.9rem; text-transform: uppercase; overflow-wrap: anywhere;';

            const input = document.createElement('input');
            input.type = 'url';
            input.name = 'color_images[' + color + ']';
            input.className = 'form-control';
            input.placeholder = 'https://... (afbeelding voor ' + color + ')';
            input.value = values[color] || '';

            const preview = document.createElement('img');
            preview.alt = '';
            preview.style.cssText = 'width: 54px; height: 54px; object-fit: cover; border: 1px solid var(--color-border); background: var(--color-cream);';
            const setPreview = () => {
                preview.style.visibility = input.value ? 'visible' : 'hidden';
                if (input.value) preview.src = input.value;
            };
            setPreview();

            input.addEventListener('input', () => { values[color] = input.value; setPreview(); });

            row.append(label, input, preview);
            wrap.appendChild(row);
        });
    }

    colorsInput.addEventListener('input', render);
    render();
});
</script>
