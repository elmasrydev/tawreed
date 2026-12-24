<x-landing.public-page :title="$governorate->name">
    <x-public-heading :title="__('marketplace.governorate_title', ['name' => $governorate->name])" :back="route('governorates.index')" :back-label="__('marketplace.map_title')" />

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            'suppliers' => ['truck', __('marketplace.stat_suppliers')],
            'factories' => ['factory', __('marketplace.stat_factories')],
            'buyers' => ['users', __('marketplace.stat_buyers')],
            'rfqs' => ['file-text', __('marketplace.stat_open_rfqs')],
        ] as $key => [$icon, $label])
            <div class="card flex flex-col-reverse gap-1 p-4" data-stat="{{ $key }}">
                <dt class="flex items-center gap-1.5 text-[13px] text-gray-500"><x-lucide :name="$icon" :size="15" />{{ $label }}</dt>
                <dd class="text-[28px] leading-none font-bold text-brand-700 tabular">{{ number_format($counts[$key] ?? 0) }}</dd>
            </div>
        @endforeach
    </dl>

    <x-company-directory :action="route('governorates.show', $governorate)" :companies="$companies" :categories="$categories" :zones="$zones" :filters="$filters" />
</x-landing.public-page>
