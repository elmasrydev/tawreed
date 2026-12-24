@props(['governorates', 'stats'])

{{--
    Egypt's 27 governorates as an interactive map with the same list beside
    it, since the smallest ones are hard to hit. Picking one shows its counts;
    without JavaScript each is a plain link to its page. Shapes come from
    OpenStreetMap, whose licence asks for the credit under the map.
--}}
@php
    $shapes = config('egypt_map.governorates');
    $places = $governorates->map(function ($governorate) use ($stats): array {
        $counts = $stats->get($governorate->id, ['suppliers' => 0, 'factories' => 0, 'buyers' => 0, 'rfqs' => 0]);

        return [
            'slug' => $governorate->slug,
            'name' => $governorate->name,
            'url' => route('governorates.show', $governorate),
            'companies' => $counts['suppliers'] + $counts['factories'],
            ...$counts,
        ];
    });
    $busiest = max(1, $places->max('companies'));
    $shade = fn (int $companies): string => match (true) {
        $companies === 0 => 'fill-brand-100',
        $companies / $busiest <= 0.34 => 'fill-brand-200',
        $companies / $busiest <= 0.67 => 'fill-brand-500/60',
        default => 'fill-brand-500',
    };
    $facts = [
        'suppliers' => ['truck', __('marketplace.stat_suppliers')],
        'factories' => ['factory', __('marketplace.stat_factories')],
        'buyers' => ['users', __('marketplace.stat_buyers')],
        'rfqs' => ['file-text', __('marketplace.stat_open_rfqs')],
    ];
@endphp

<div x-data="{ places: @js($places->keyBy('slug')), selected: @js($places->sortByDesc('companies')->first()['slug'] ?? null) }"
     class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]" data-testid="egypt-map">
    <figure class="flex flex-col gap-2">
        <svg viewBox="{{ config('egypt_map.view_box') }}" class="h-auto max-h-[620px] w-full" role="group" aria-label="{{ __('marketplace.map_label') }}">
            @foreach ($places as $place)
                @continue(! isset($shapes[$place['slug']]))
                <a href="{{ $place['url'] }}" x-on:click.prevent="selected = @js($place['slug'])" class="group/place cursor-pointer outline-none"
                   aria-label="{{ $place['name'] }}: {{ trans_choice('marketplace.companies_count', $place['companies'], ['count' => $place['companies']]) }}">
                    <title>{{ $place['name'] }} ({{ $place['companies'] }})</title>
                    <path d="{{ $shapes[$place['slug']]['path'] }}" stroke-width="1.2" vector-effect="non-scaling-stroke"
                          class="stroke-white transition-colors group-hover/place:fill-accent-200 group-focus-visible/place:fill-accent-200 {{ $shade($place['companies']) }}"
                          :class="selected === @js($place['slug']) && '!fill-accent-500'" />
                </a>
            @endforeach
        </svg>
        <figcaption class="text-xs text-gray-400">
            {{ __('marketplace.map_credit') }}
            <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-gray-600">OpenStreetMap</a>
        </figcaption>
    </figure>

    <div class="flex flex-col gap-4">
        <section class="card flex flex-col gap-3 p-4" x-show="selected" x-cloak aria-live="polite">
            <h3 class="flex items-center gap-2 text-lg font-bold text-brand-700">
                <x-lucide name="map-pin" :size="18" class="text-accent-500" />
                <span x-text="places[selected]?.name"></span>
            </h3>
            <dl class="grid grid-cols-2 gap-2">
                @foreach ($facts as $key => [$icon, $label])
                    <div class="flex flex-col-reverse rounded-lg bg-gray-50 px-3 py-2">
                        <dt class="flex items-center gap-1.5 text-xs text-gray-500"><x-lucide :name="$icon" :size="13" />{{ $label }}</dt>
                        <dd class="text-xl font-bold text-gray-900 tabular" x-text="places[selected]?.{{ $key }}"></dd>
                    </div>
                @endforeach
            </dl>
            <a :href="places[selected]?.url" class="btn btn-primary">
                {{ __('marketplace.browse_companies') }}
                <x-lucide name="arrow-right" :size="14" />
            </a>
        </section>

        <ul class="grid max-h-[320px] grid-cols-2 gap-1 overflow-y-auto rounded-card border border-gray-200 p-2">
            @foreach ($places as $place)
                <li>
                    <a href="{{ $place['url'] }}" x-on:click.prevent="selected = @js($place['slug'])"
                       class="flex items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-sm hover:bg-gray-50"
                       :class="selected === @js($place['slug']) ? 'bg-brand-100 font-semibold text-brand-700' : 'text-gray-700'">
                        <span class="truncate">{{ $place['name'] }}</span>
                        <span class="text-xs text-gray-500 tabular">{{ $place['companies'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
