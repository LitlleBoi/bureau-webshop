{{-- Hoofdafbeelding: uploaden of een URL invullen. Verwacht $current (opgeslagen pad/URL of null). --}}
@php $mainValue = old('image', $current); @endphp
<div class="form-group">
    <label for="image_file" class="form-label">Hoofdafbeelding *</label>
    <div style="display: grid; grid-template-columns: 110px 1fr; gap: 1.25rem; align-items: start;">
        <img id="mainImagePreview" src="{{ \App\Models\Product::imageUrl($mainValue) }}" alt=""
             style="width: 110px; height: 110px; object-fit: cover; border: 1px solid var(--color-border); background: var(--color-cream); {{ $mainValue ? '' : 'visibility: hidden;' }}">
        <div>
            <input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control" style="padding: 0.6rem;">
            <span style="display: block; margin: 0.35rem 0 0.75rem; font-size: 0.85rem; color: var(--color-muted);">
                JPG, PNG, WEBP of GIF, max. 5 MB.@if($current) Kies je niets, dan blijft de huidige afbeelding staan.@endif
            </span>
            <label for="image" style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.25rem;">…of plak een URL</label>
            <input type="text" id="image" name="image" value="{{ $mainValue }}" class="form-control" placeholder="https://images.unsplash.com/...">
        </div>
    </div>
    @error('image') <span style="display: block; margin-top: 0.5rem; color: #c2361c; font-size: 0.85rem;">{{ $message }}</span> @enderror
    @error('image_file') <span style="display: block; margin-top: 0.5rem; color: #c2361c; font-size: 0.85rem;">{{ $message }}</span> @enderror
</div>

<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', () => {
    const file = document.getElementById('image_file');
    const url = document.getElementById('image');
    const preview = document.getElementById('mainImagePreview');
    const show = src => { preview.style.visibility = src ? 'visible' : 'hidden'; if (src) preview.src = src; };

    file.addEventListener('change', () => {
        if (file.files[0]) show(URL.createObjectURL(file.files[0]));
    });
    url.addEventListener('input', () => {
        if (!file.files[0] && /^https?:\/\//i.test(url.value)) show(url.value);
    });
});
</script>
