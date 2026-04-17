@props([
    'columns' => 2,
    'items'   => [],
])

@php
    $cols  = max(1, min(4, (int) $columns));
    $items = array_filter($items ?? [], fn($item) => ! empty($item['image']));
    $gridId = 'img-grid-' . md5($cols . count($items));
@endphp

@if (count($items))
    <style>
        @@media (min-width: 768px) {
            #{{ $gridId }} { grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr)); }
        }
    </style>
    <div class="container px-[60px] py-10 max-lg:px-8 max-md:px-4">
        <div id="{{ $gridId }}" class="grid grid-cols-1 gap-4">
            @foreach ($items as $item)
                <a
                    href="{{ $item['link'] ?? '#' }}"
                    class="group relative block overflow-hidden rounded-xl"
                    style="height: 450px;{{ empty($item['link']) ? ' pointer-events: none;' : '' }}"
                >
                    <img
                        src="{{ asset($item['image']) }}"
                        alt="{{ $item['title'] ?? '' }}"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                        loading="lazy"
                        decoding="async"
                    />

                    @if (! empty($item['title']))
                        {{-- Gradient overlay --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></div>

                        {{-- Title --}}
                        <div class="absolute bottom-0 left-0 right-0 px-6 py-5">
                            <p class="text-lg font-bold leading-snug text-white drop-shadow-lg sm:text-xl">
                                {{ $item['title'] }}
                            </p>
                        </div>
                    @endif

                    {{-- Hover shine --}}
                    <div class="absolute inset-0 bg-white/0 transition-all duration-300 group-hover:bg-white/5"></div>
                </a>
            @endforeach
        </div>
    </div>
@endif
