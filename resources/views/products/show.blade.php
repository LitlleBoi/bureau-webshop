@extends('layouts.app')

@section('title', $product->name_nl . ' — Details')

@section('content')
<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
    <!-- Breadcrumb -->
    <div style="font-family: var(--font-body); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; margin-bottom: 2rem; letter-spacing: 0.05em;">
        <a href="{{ route('home') }}" style="color: var(--color-muted);">Home</a> /
        <a href="{{ route('products.index') }}" style="color: var(--color-muted);">Collectie</a> /
        <a href="{{ route('products.index', ['category' => $product->category]) }}" style="color: var(--color-muted);">{{ $product->category }}</a> /
        <span style="color: var(--color-orange);">{{ $product->name_nl }}</span>
    </div>

    <!-- Product Detail Layout -->
    <div class="product-detail-layout">
        <!-- Gallery / Image -->
        <div class="detail-gallery">
            <div style="position: relative; width: 100%; padding-top: 100%; overflow: hidden;">
                @php $startColor = $product->isClaimable() ? $product->firstAvailableVariant()->color : null; @endphp
                <img id="productImage" src="{{ $product->imageFor($startColor) }}" alt="{{ $product->name_nl }}"
                     data-images='@json((object) $product->colorImageMap())'
                     style="position: absolute; top:0; left:0; width:100%; height:100%; object-fit: cover; transition: opacity 0.2s ease;">
                @if($product->tag)
                    <span class="product-card-tag" style="top: 1rem; left: 1rem; font-size: 0.9rem; padding: 0.3rem 0.75rem;">
                        {{ $product->tag }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Info & Order Form -->
        <div class="detail-info">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <span style="font-family: var(--font-body); font-weight: 700; font-size: 1rem; text-transform: uppercase; color: var(--color-muted); letter-spacing: 0.15em;">
                    {{ $product->category }}
                </span>
                <span class="badge-status {{ $product->isClaimable() ? 'badge-available' : 'badge-soldout' }}">
                    {{ $product->isClaimable() ? 'Op voorraad' : 'Tijdelijk uitverkocht' }}
                </span>
            </div>

            <h1 style="font-size: clamp(2.5rem, 5vw, 4rem); margin-bottom: 1rem;">
                {{ $product->name_nl }}
            </h1>

            <div style="margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--color-border-light);">
                <span style="font-family: var(--font-body); font-weight: 700; font-size: 1.1rem; color: var(--color-muted); text-transform: uppercase;">
                    Te claimen met een medewerkerscode
                </span>
            </div>

            <p style="font-size: 1.1rem; color: #444; line-height: 1.6; margin-bottom: 2.5rem;">
                {{ $product->description }}
            </p>

            @if($product->isClaimable())
                @php $first = $product->firstAvailableVariant(); @endphp
                <form action="{{ route('cart.add') }}" method="POST" id="addToCartForm" data-stock='@json($product->stockMap())'>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="color" id="selectedColor" value="{{ $first->color }}">
                    @if(!empty($product->sizes))
                        <input type="hidden" name="size" id="selectedSize" value="{{ $first->size }}">
                    @endif

                    <!-- Kleur Selectie -->
                    @if(!empty($product->colors))
                        <div class="form-group">
                            <label class="form-label">Kies een Kleur:</label>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                                @foreach($product->colors as $index => $color)
                                    <button type="button" 
                                            class="option-chip-color {{ $color === $first->color ? 'selected' : '' }}"
                                            data-value="{{ $color }}"
                                            style="padding: 0.6rem 1.25rem; border: 1px solid var(--color-border); background-color: #fff; font-family: var(--font-body); font-weight: 700; font-size: 1rem; cursor: pointer; text-transform: uppercase;">
                                        {{ $color }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Maat Selectie -->
                    @if(!empty($product->sizes))
                        <div class="form-group" style="margin-top: 1.5rem;">
                            <label class="form-label">Kies een Maat:</label>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                                @foreach($product->sizes as $index => $size)
                                    <button type="button" 
                                            class="option-chip-size {{ $size === $first->size ? 'selected' : '' }}"
                                            data-value="{{ $size }}"
                                            style="padding: 0.6rem 1.25rem; border: 1px solid var(--color-border); background-color: #fff; font-family: var(--font-body); font-weight: 700; font-size: 1rem; cursor: pointer; text-transform: uppercase;">
                                        {{ $size }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p id="variantStock" style="margin-top: 1.5rem; font-family: var(--font-body); font-weight: 700; font-size: 0.95rem;"></p>

                    <div style="margin-top: 1rem;">
                        <button type="submit" id="addToCartBtn" class="btn btn-brand btn-block" style="padding: 1.1rem; font-size: 1.15rem;">
                            Plaats in winkelmand & Doorgaan →
                        </button>
                    </div>
                </form>

                <!-- Pop-up na toevoegen aan winkelmand -->
                <div id="cartModal" class="cart-modal" role="dialog" aria-modal="true" aria-labelledby="cartModalTitle" hidden>
                    <div class="cart-modal-backdrop" data-close></div>
                    <div class="cart-modal-panel">
                        <button type="button" class="cart-modal-close" data-close aria-label="Sluiten">&times;</button>

                        <div class="cart-modal-check">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <p class="cart-modal-label">Toegevoegd aan je winkelmand</p>
                        <h3 id="cartModalTitle" class="cart-modal-title">Gelukt!</h3>

                        <div class="cart-modal-product">
                            <img id="cartModalImg" src="{{ $product->imageFor($first->color) }}" alt="">
                            <div>
                                <strong id="cartModalName">{{ $product->name_nl }}</strong>
                                <span id="cartModalVariant"></span>
                            </div>
                        </div>
                        <p id="cartModalCount" class="cart-modal-count"></p>

                        <div class="cart-modal-actions">
                            <button type="button" class="btn btn-outline" data-close>← Verder winkelen</button>
                            <a href="{{ route('cart.index') }}" class="btn btn-brand">Naar winkelmand →</a>
                        </div>
                    </div>
                </div>

                <script nonce="{{ Vite::cspNonce() }}">
                // Toevoegen via fetch en daarna de pop-up tonen (zonder JS werkt het formulier gewoon zoals voorheen)
                document.addEventListener('DOMContentLoaded', () => {
                    const form = document.getElementById('addToCartForm');
                    const btn = document.getElementById('addToCartBtn');
                    const modal = document.getElementById('cartModal');
                    const info = document.getElementById('variantStock');
                    const btnLabel = btn.innerHTML;

                    function openModal(data) {
                        document.getElementById('cartModalName').textContent = data.product;
                        document.getElementById('cartModalVariant').textContent = data.variant || '';
                        if (data.image) document.getElementById('cartModalImg').src = data.image;
                        document.getElementById('cartModalCount').textContent =
                            'Je hebt nu ' + data.count + ' ' + (data.count === 1 ? 'item' : 'items') + ' in je winkelmand.';
                        modal.hidden = false;
                        requestAnimationFrame(() => modal.classList.add('is-open'));
                        document.body.style.overflow = 'hidden';
                        modal.querySelector('.btn-brand').focus();
                    }

                    function closeModal() {
                        modal.classList.remove('is-open');
                        document.body.style.overflow = '';
                        setTimeout(() => { modal.hidden = true; }, 200);
                        btn.focus();
                    }

                    function updateBadge(count) {
                        const cartBtn = document.querySelector('.cart-btn');
                        if (!cartBtn) return;
                        let badge = cartBtn.querySelector('.cart-badge');
                        if (!badge) {
                            badge = document.createElement('span');
                            badge.className = 'cart-badge';
                            cartBtn.appendChild(badge);
                        }
                        badge.textContent = count;
                    }

                    modal.querySelectorAll('[data-close]').forEach(el => el.addEventListener('click', closeModal));
                    document.addEventListener('keydown', e => {
                        if (e.key === 'Escape' && !modal.hidden) closeModal();
                    });

                    form.addEventListener('submit', async (e) => {
                        e.preventDefault();
                        if (btn.disabled) return;
                        btn.disabled = true;
                        btn.innerHTML = 'Bezig met toevoegen…';

                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: new FormData(form),
                            });
                            const data = await res.json().catch(() => ({}));

                            if (!res.ok) {
                                info.textContent = '✕ ' + (data.message || 'Er ging iets mis. Probeer het opnieuw.');
                                info.style.color = '#C2361C';
                                return;
                            }

                            updateBadge(data.count);
                            openModal(data);
                        } catch (err) {
                            // Netwerkfout: val terug op het gewone formulier
                            form.submit();
                        } finally {
                            btn.disabled = false;
                            btn.innerHTML = btnLabel;
                        }
                    });
                });
                </script>

                <script nonce="{{ Vite::cspNonce() }}">
                // Voorraad per kleur/maat: toon hoeveel er zijn en blokkeer uitverkochte combinaties
                document.addEventListener('DOMContentLoaded', () => {
                    const form = document.getElementById('addToCartForm');
                    const stock = JSON.parse(form.dataset.stock);
                    const colorInput = document.getElementById('selectedColor');
                    const sizeInput = document.getElementById('selectedSize');
                    const info = document.getElementById('variantStock');
                    const btn = document.getElementById('addToCartBtn');
                    const qty = (color, size) => stock[color + '|' + (size ?? '')] ?? 0;

                    function update() {
                        const color = colorInput.value;
                        const size = sizeInput ? sizeInput.value : '';

                        // Maten die in deze kleur op zijn doorstrepen
                        document.querySelectorAll('.option-chip-size').forEach(chip => {
                            chip.classList.toggle('is-soldout', qty(color, chip.dataset.value) <= 0);
                        });
                        // Kleuren die in geen enkele maat meer op voorraad zijn doorstrepen
                        document.querySelectorAll('.option-chip-color').forEach(chip => {
                            const total = Object.entries(stock)
                                .filter(([k]) => k.split('|')[0] === chip.dataset.value)
                                .reduce((sum, [, n]) => sum + n, 0);
                            chip.classList.toggle('is-soldout', total <= 0);
                        });

                        const n = qty(color, size);
                        btn.disabled = n <= 0;
                        btn.style.opacity = n <= 0 ? '0.5' : '';
                        btn.style.cursor = n <= 0 ? 'not-allowed' : '';
                        info.textContent = n <= 0
                            ? '✕ Deze combinatie is uitverkocht. Kies een andere kleur' + (sizeInput ? ' of maat' : '') + '.'
                            : (n <= 5
                                ? '⚠ Nog maar ' + n + ' op voorraad'
                                    + (color && color !== 'Standaard' ? ' in ' + color.toLowerCase() : '')
                                    + (size ? (color && color !== 'Standaard' ? ', maat ' : ' in maat ') + size : '') + '!'
                                : '✓ Op voorraad');
                        info.style.color = n <= 0 ? '#C2361C' : (n <= 5 ? '#b45309' : '#17824A');
                    }

                    document.querySelectorAll('.option-chip-color, .option-chip-size')
                        .forEach(chip => chip.addEventListener('click', () => setTimeout(update)));

                    // Afbeelding wisselen naar de gekozen kleur
                    const img = document.getElementById('productImage');
                    const images = JSON.parse(img.dataset.images || '{}');
                    Object.values(images).forEach(src => { new Image().src = src; }); // alvast laden
                    document.querySelectorAll('.option-chip-color').forEach(chip => chip.addEventListener('click', () => {
                        const src = images[chip.dataset.value];
                        if (!src || img.getAttribute('src') === src) return;
                        img.style.opacity = '0';
                        setTimeout(() => { img.src = src; img.style.opacity = '1'; }, 150);
                    }));
                    update();
                });
                </script>
            @else
                <div style="padding: 1.5rem; background-color: #fee2e2; border: 2px solid #f87171; text-align: center;">
                    <p style="font-family: var(--font-display); font-weight: 900; font-size: 1.25rem; text-transform: uppercase; color: #b91c1c;">
                        Helaas, dit item is momenteel uitverkocht
                    </p>
                    <p style="color: #7f1d1d; font-size: 0.95rem; margin-top: 0.25rem;">
                        Onze voorraad wordt regelmatig aangevuld. Bekijk in de tussentijd onze andere artikelen.
                    </p>
                </div>
            @endif

            <!-- Info Box -->
            <div style="margin-top: 2.5rem; background-color: var(--color-card); border: 1px solid var(--color-border); padding: 1.5rem; box-shadow: var(--shadow-card);">
                <h4 style="font-size: 1.15rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <span>⚡</span> <span>VOUCHERREGELING</span>
                </h4>
                <p style="font-size: 0.9rem; color: #555; line-height: 1.5;">
                    Claim dit artikel gratis met een geldige vouchercode in je winkelwagen. Heb je meerdere codes? Dan kun je voor elke code een item claimen!
                </p>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    @if($relatedProducts->isNotEmpty())
        <div style="margin-top: 5rem; padding-top: 3rem; border-top: 1px solid var(--color-border);">
            <div class="section-header">
                <div>
                    <p class="section-label">Meer in {{ $product->category }}</p>
                    <h2 class="section-title">Gerelateerde Items</h2>
                </div>
            </div>
            <div class="product-grid">
                @foreach($relatedProducts as $rel)
                    <div class="product-card">
                        <a href="{{ route('products.show', $rel->id) }}" class="product-card-img-wrap">
                            <img src="{{ $rel->imageUrlMain() }}" alt="{{ $rel->name_nl }}">
                        </a>
                        <div class="product-card-body">
                            <span class="product-card-category">{{ $rel->category }}</span>
                            <h3 class="product-card-title">
                                <a href="{{ route('products.show', $rel->id) }}">{{ $rel->name_nl }}</a>
                            </h3>
                            <div class="product-card-footer" style="justify-content: flex-end;">
                                <a href="{{ route('products.show', $rel->id) }}" class="btn btn-dark btn-sm">Bekijk →</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<style>
.option-chip-color.selected, .option-chip-size.selected {
    background-color: var(--color-ink) !important;
    color: var(--color-cream) !important;
}
.option-chip-color.is-soldout, .option-chip-size.is-soldout {
    text-decoration: line-through;
    opacity: 0.45;
}

/* ─── Pop-up winkelmand ─── */
.cart-modal {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
}
.cart-modal[hidden] { display: none; }
.cart-modal-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(17, 17, 17, 0.55);
    backdrop-filter: blur(3px);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.cart-modal-panel {
    position: relative;
    width: 100%;
    max-width: 480px;
    background: var(--color-card);
    border-top: 6px solid var(--color-yellow);
    box-shadow: 0 30px 60px -20px rgba(17, 17, 17, 0.45);
    padding: 2.25rem 2rem 2rem;
    text-align: center;
    opacity: 0;
    transform: translateY(16px) scale(0.97);
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.cart-modal.is-open .cart-modal-backdrop { opacity: 1; }
.cart-modal.is-open .cart-modal-panel { opacity: 1; transform: none; }

.cart-modal-close {
    position: absolute;
    top: 0.6rem;
    right: 0.9rem;
    background: none;
    border: none;
    font-size: 1.8rem;
    line-height: 1;
    color: var(--color-muted);
    cursor: pointer;
}
.cart-modal-close:hover { color: var(--color-ink); }

.cart-modal-check {
    width: 60px;
    height: 60px;
    margin: 0 auto 1rem;
    border-radius: 50%;
    background: var(--color-yellow);
    color: var(--color-ink);
    display: flex;
    align-items: center;
    justify-content: center;
}
.cart-modal.is-open .cart-modal-check { animation: cartModalPop 0.35s ease 0.1s both; }
@keyframes cartModalPop {
    0% { transform: scale(0.4); }
    70% { transform: scale(1.12); }
    100% { transform: scale(1); }
}

.cart-modal-label {
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 0.8rem;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--color-orange);
}
.cart-modal-title {
    font-size: 2rem;
    margin: 0.25rem 0 1.5rem;
}
.cart-modal-product {
    display: flex;
    align-items: center;
    gap: 1rem;
    text-align: left;
    background: var(--color-cream);
    border: 1px solid var(--color-border);
    padding: 0.75rem;
}
.cart-modal-product img {
    width: 64px;
    height: 64px;
    object-fit: cover;
    flex-shrink: 0;
}
.cart-modal-product strong {
    display: block;
    font-family: var(--font-display);
    font-stretch: 125%;
    font-weight: 800;
    text-transform: uppercase;
    font-size: 0.95rem;
    line-height: 1.2;
}
.cart-modal-product span {
    font-size: 0.9rem;
    color: var(--color-muted);
}
.cart-modal-count {
    margin: 1rem 0 1.5rem;
    font-size: 0.95rem;
    color: var(--color-muted);
}
.cart-modal-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}
.cart-modal-actions .btn { padding: 0.95rem 0.75rem; font-size: 0.8rem; }
@media (max-width: 520px) {
    .cart-modal-actions { grid-template-columns: 1fr; }
    .cart-modal-actions .btn-brand { order: -1; }
}
</style>
@endsection
