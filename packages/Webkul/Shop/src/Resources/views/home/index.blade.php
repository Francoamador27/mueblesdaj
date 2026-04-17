@php
    $channel = core()->getCurrentChannel();
@endphp

@push('meta')
    <meta name="title"       content="{{ $channel->home_seo['meta_title'] ?? '' }}" />
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}" />
    <meta name="keywords"    content="{{ $channel->home_seo['meta_keywords'] ?? '' }}" />
@endPush

@push('scripts')
    @if(! empty($categories))
        <script>
            localStorage.setItem('categories', JSON.stringify(@json($categories)));
        </script>
    @endif
@endpush

@push('styles')
<style>
/* ============================================================
   MUEBLES DAJ — Design System v2
   Primary : #fd5a00   Dark : #1a1a1a   White : #fff
   Accent-light : rgba(253,90,0,.06)
============================================================ */

/* ── Scroll-reveal ─────────────────────────────────────── */
.daj-animate {
    opacity: 0;
    transform: translateY(32px);
    transition: opacity .7s cubic-bezier(.16,1,.3,1),
                transform .7s cubic-bezier(.16,1,.3,1);
}
.daj-animate.daj-visible       { opacity: 1; transform: translateY(0); }
.daj-animate-d1.daj-visible    { transition-delay: .08s; }
.daj-animate-d2.daj-visible    { transition-delay: .16s; }
.daj-animate-d3.daj-visible    { transition-delay: .24s; }
.daj-animate-d4.daj-visible    { transition-delay: .32s; }
.daj-animate-d5.daj-visible    { transition-delay: .40s; }
.daj-animate-d6.daj-visible    { transition-delay: .48s; }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes dajTicker {
    0%   { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
@keyframes dajGradShift {
    0%,100% { background-position: 0% 50%; }
    50%     { background-position: 100% 50%; }
}
@keyframes dajShine {
    0%        { left: -120%; opacity: 0; }
    15%       { opacity: 1; }
    60%,100%  { left: 160%; opacity: 0; }
}
@keyframes dajPulseRing {
    0%   { box-shadow: 0 0 0 0 rgba(253,90,0,.5); }
    70%  { box-shadow: 0 0 0 14px rgba(253,90,0,0); }
    100% { box-shadow: 0 0 0 0 rgba(253,90,0,0); }
}
@keyframes dajBadgePop {
    0%  { transform: scale(.7); opacity: 0; }
    65% { transform: scale(1.12); }
    100%{ transform: scale(1); opacity: 1; }
}
@keyframes dajIconFloat {
    0%,100% { transform: translateY(0); }
    50%     { transform: translateY(-5px); }
}

/* ── Promo ticker ──────────────────────────────────────── */
.daj-promo-strip {
    background: linear-gradient(90deg,#c94400 0%,#fd5a00 35%,#ff7a30 65%,#fd5a00 100%);
    background-size: 200% 100%;
    animation: dajGradShift 7s ease infinite;
    color: #fff;
    padding: 9px 0;
    overflow: hidden;
}
.daj-ticker-inner {
    display: inline-flex;
    gap: 52px;
    white-space: nowrap;
    animation: dajTicker 32s linear infinite;
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
}
.daj-ticker-inner span { display: inline-flex; align-items: center; gap: 8px; }
.daj-ticker-inner span::before {
    content: '◆';
    font-size: .38rem;
    opacity: .65;
}

/* ── Section header bar ────────────────────────────────── */
.daj-section-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 28px;
}
.daj-section-header::after {
    content: '';
    flex: 1;
    height: 2px;
    background: linear-gradient(to right, rgba(253,90,0,.55), transparent);
    border-radius: 2px;
}
.daj-section-pip {
    display: inline-block;
    width: 5px;
    height: 28px;
    border-radius: 3px;
    background: linear-gradient(180deg,#fd5a00,#ff9a5c);
    flex-shrink: 0;
}

/* ── Categories wrapper ────────────────────────────────── */
.daj-categories-wrapper {
    position: relative;
    background: linear-gradient(135deg,rgba(253,90,0,.045) 0%,transparent 55%);
    border-radius: 20px;
    padding: 28px 20px 16px;
    margin-top: 36px;
}
.daj-categories-wrapper::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(to right,#fd5a00,rgba(253,90,0,.1));
    border-radius: 20px 20px 0 0;
}

/* ── Category circles ──────────────────────────────────── */
.daj-category-circle {
    transition: transform .3s cubic-bezier(.34,1.56,.64,1), box-shadow .3s ease, outline-color .3s ease;
    outline: 3px solid transparent;
    outline-offset: 3px;
}
.daj-category-circle:hover {
    transform: scale(1.09) translateY(-3px);
    outline-color: #fd5a00;
    box-shadow: 0 8px 22px rgba(253,90,0,.22);
    animation: dajPulseRing .8s ease-out;
}
.daj-category-name { transition: color .2s ease; font-weight: 500; }
.daj-category-name:hover { color: #fd5a00; }

/* ── Arrow buttons ─────────────────────────────────────── */
.daj-arrow {
    border: 2px solid #fd5a00 !important;
    color: #fd5a00 !important;
    background: #fff !important;
    box-shadow: 0 2px 10px rgba(253,90,0,.15);
    transition: all .22s cubic-bezier(.34,1.56,.64,1) !important;
}
.daj-arrow:hover {
    background: #fd5a00 !important;
    color: #fff !important;
    transform: scale(1.12) !important;
    box-shadow: 0 5px 18px rgba(253,90,0,.38) !important;
}

/* ── Product cards ─────────────────────────────────────── */
.daj-card-hover {
    position: relative;
    overflow: hidden;
    border: 2px solid transparent;
    border-radius: 14px !important;
    background: #fff;
    transition: border-color .3s ease,
                box-shadow .35s ease,
                transform .35s cubic-bezier(.34,1.56,.64,1) !important;
}
.daj-card-hover:hover {
    border-color: #fd5a00;
    box-shadow: 0 14px 36px rgba(253,90,0,.15), 0 4px 12px rgba(0,0,0,.07);
    transform: translateY(-7px) !important;
}
/* Shine sweep */
.daj-card-hover::before {
    content: '';
    position: absolute;
    top: -100%; left: -120%;
    width: 55%; height: 300%;
    background: linear-gradient(to right,transparent 0%,rgba(255,255,255,.42) 50%,transparent 100%);
    transform: skewX(-22deg);
    pointer-events: none;
    z-index: 10;
}
.daj-card-hover:hover::before { animation: dajShine .65s ease; }

/* ── Badges ────────────────────────────────────────────── */
.daj-badge-new {
    background: linear-gradient(135deg,#fd5a00,#ff7a30) !important;
    font-weight: 700 !important;
    letter-spacing: .04em;
    animation: dajBadgePop .4s ease both;
    box-shadow: 0 2px 8px rgba(253,90,0,.35);
}

/* ── Price ─────────────────────────────────────────────── */
.daj-price { color: #fd5a00; font-weight: 700; }

/* ── Add to cart ───────────────────────────────────────── */
.daj-btn-cart {
    background: linear-gradient(135deg,#fd5a00 0%,#ff7a30 100%) !important;
    color: #fff !important;
    border: none !important;
    font-weight: 700 !important;
    letter-spacing: .03em;
    border-radius: 9px !important;
    box-shadow: 0 3px 12px rgba(253,90,0,.28) !important;
    transition: all .22s ease !important;
}
.daj-btn-cart:hover:not(:disabled) {
    background: linear-gradient(135deg,#c94400 0%,#fd5a00 100%) !important;
    box-shadow: 0 6px 20px rgba(253,90,0,.44) !important;
    transform: translateY(-1px) scale(1.025) !important;
}
.daj-btn-cart:disabled { opacity: .5 !important; cursor: not-allowed !important; box-shadow: none !important; }

/* ── "Ver todos" desktop button ────────────────────────── */
.daj-btn-view-all {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #fd5a00;
    border: 2px solid #fd5a00;
    padding: 10px 38px;
    border-radius: 50px;
    font-weight: 700;
    font-size: .875rem;
    letter-spacing: .04em;
    text-decoration: none;
    transition: all .25s ease;
    box-shadow: 0 3px 14px rgba(253,90,0,.14);
}
.daj-btn-view-all:hover {
    background: #fd5a00;
    color: #fff;
    box-shadow: 0 7px 22px rgba(253,90,0,.38);
    transform: translateY(-2px);
    gap: 16px;
}
.daj-btn-view-all .daj-arrow-icon {
    transition: transform .25s ease;
}
.daj-btn-view-all:hover .daj-arrow-icon {
    transform: translateX(4px);
}

/* ── Services section ──────────────────────────────────── */
.daj-services-section {
    position: relative;
    margin-top: 72px;
    padding: 56px 0 48px;
    overflow: hidden;
}
.daj-services-section::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(to right,transparent 0%,#fd5a00 30%,#ff7a30 70%,transparent 100%);
}
.daj-services-section::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(to right,transparent 0%,#fd5a00 30%,#ff7a30 70%,transparent 100%);
}
.daj-services-bg {
    background: linear-gradient(160deg,rgba(253,90,0,.04) 0%,rgba(253,90,0,.02) 50%,transparent 100%);
}
.daj-service-card {
    background: #fff;
    border-radius: 18px;
    padding: 22px 18px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 18px rgba(0,0,0,.06);
    border: 1px solid rgba(253,90,0,.1);
    transition: all .3s cubic-bezier(.34,1.56,.64,1);
}
.daj-service-card:hover {
    box-shadow: 0 12px 32px rgba(253,90,0,.18);
    transform: translateY(-6px);
    border-color: rgba(253,90,0,.35);
}
.daj-service-icon {
    flex-shrink: 0;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 56px !important;
    height: 56px !important;
    border-radius: 50% !important;
    font-size: 1.5rem !important;
    background: linear-gradient(135deg,rgba(253,90,0,.1),rgba(253,90,0,.05)) !important;
    border: 2px solid rgba(253,90,0,.28) !important;
    color: #fd5a00 !important;
    transition: all .3s ease !important;
}
.daj-service-card:hover .daj-service-icon {
    background: linear-gradient(135deg,#fd5a00,#ff7a30) !important;
    color: #fff !important;
    border-color: #fd5a00 !important;
    box-shadow: 0 6px 18px rgba(253,90,0,.38);
    transform: scale(1.1) rotate(8deg);
}

/* ── Carousel pagination override ─────────────────────── */
.bg-navyBlue { background-color: #fd5a00 !important; }

/* ── Responsive ────────────────────────────────────────── */
@media (max-width: 768px) {
    .daj-card-hover:hover  { transform: translateY(-3px) !important; }
    .daj-categories-wrapper{ padding: 16px 0 8px; border-radius: 0; }
    .daj-services-section  { padding: 36px 0 28px; }
    .daj-service-card      { gap: 12px; padding: 16px 12px; }
}
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('daj-visible');
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -36px 0px' });

        document.querySelectorAll('.daj-animate').forEach(function (el) {
            observer.observe(el);
        });
    });
</script>
@endpush

@push('promo')
    <!-- ── Promo Ticker ───────────────────────────────────── -->
    <div class="daj-promo-strip">
        <div class="daj-ticker-inner">
            <span>Electrodomésticos de las mejores marcas</span>
            <span>Smart TV — Imagen increíble en tu hogar</span>
            <span>Muebles modernos y funcionales</span>
            <span>Bicicletas y artículos deportivos</span>
            <span>Herramientas profesionales</span>
            <span>Envíos a todo el país</span>
            <span>Cuotas sin interés disponibles</span>
            <!-- duplicate for seamless loop -->
            <span>Electrodomésticos de las mejores marcas</span>
            <span>Smart TV — Imagen increíble en tu hogar</span>
            <span>Muebles modernos y funcionales</span>
            <span>Bicicletas y artículos deportivos</span>
            <span>Herramientas profesionales</span>
            <span>Envíos a todo el país</span>
            <span>Cuotas sin interés disponibles</span>
        </div>
    </div>
@endpush

<x-shop::layouts>
    <x-slot:title>
        {{ $channel->home_seo['meta_title'] ?? '' }}
    </x-slot>

    <!-- ── Theme Customization Sections ──────────────────── -->
    @foreach ($customizations as $customization)
        @php ($data = $customization->options) @endphp

        @switch ($customization->type)
            @case ($customization::IMAGE_CAROUSEL)
                <div class="daj-animate">
                    <x-shop::carousel
                        :options="$data"
                        aria-label="{{ trans('shop::app.home.index.image-carousel') }}"
                    />
                </div>
                @break

            @case ($customization::STATIC_CONTENT)
                @if (! empty($data['css']))
                    @push('styles')
                        <style>{{ $data['css'] }}</style>
                    @endpush
                @endif
                @if (! empty($data['html']))
                    {!! $data['html'] !!}
                @endif
                @break

            @case ($customization::CATEGORY_CAROUSEL)
                <div class="daj-animate">
                    <x-shop::categories.carousel
                        :title="$data['title'] ?? ''"
                        :src="route('shop.api.categories.index', $data['filters'] ?? [])"
                        :navigation-link="route('shop.home.index')"
                        aria-label="{{ trans('shop::app.home.index.categories-carousel') }}"
                    />
                </div>
                @break

            @case ($customization::PRODUCT_CAROUSEL)
                <div class="daj-animate">
                    <x-shop::products.carousel
                        :title="$data['title'] ?? ''"
                        :src="route('shop.api.products.index', $data['filters'] ?? [])"
                        :navigation-link="route('shop.search.index', $data['filters'] ?? [])"
                        aria-label="{{ trans('shop::app.home.index.product-carousel') }}"
                    />
                </div>
                @break

            @case ($customization::IMAGE_GRID)
                <div class="daj-animate">
                    <x-shop::image-grid
                        :columns="(int) ($data['columns'] ?? 2)"
                        :items="$data['images'] ?? []"
                    />
                </div>
                @break
        @endswitch
    @endforeach
</x-shop::layouts>
