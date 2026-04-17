{!! view_render_event('bagisto.shop.layout.features.before') !!}

@inject('themeCustomizationRepository', 'Webkul\Theme\Repositories\ThemeCustomizationRepository')

@php
    $channel = core()->getCurrentChannel();

    $customization = $themeCustomizationRepository->findOneWhere([
        'type'       => 'services_content',
        'status'     => 1,
        'theme_code' => $channel->theme,
        'channel_id' => $channel->id,
    ]);
@endphp

@if ($customization)
<div class="daj-services-section daj-services-bg daj-animate" v-pre>
    <div class="container max-lg:px-8 max-md:px-4">

        <!-- Section header -->
        <div class="daj-section-header mb-10 max-md:mb-7">
            <span class="daj-section-pip"></span>
            <h2 class="font-dmserif text-2xl font-semibold" style="color:#1a1a1a;">
                ¿Por qué elegir Muebles DAJ?
            </h2>
        </div>

        <!-- Service cards grid -->
        <div class="grid grid-cols-4 gap-5 max-lg:grid-cols-2 max-sm:grid-cols-1">
            @foreach ($customization->options['services'] as $index => $service)
                <div class="daj-service-card daj-animate daj-animate-d{{ min($index + 1, 6) }}">
                    <span
                        class="daj-service-icon {{ $service['service_icon'] }}"
                        role="presentation"
                    ></span>

                    <div>
                        <p class="font-bold text-sm leading-tight" style="color:#1a1a1a;">
                            {{ $service['title'] }}
                        </p>
                        <p class="mt-1 text-xs leading-snug" style="color:#6b7280;">
                            {{ $service['description'] }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{!! view_render_event('bagisto.shop.layout.features.after') !!}
