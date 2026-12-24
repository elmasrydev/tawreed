<x-landing.public-page :title="$partnership->companyName()">
    <section class="card flex flex-col gap-5 rounded-2xl p-5 sm:flex-row sm:items-center sm:p-7">
        <x-avatar :name="$partnership->companyName()" :src="$partnership->logoUrl()" :size="96" tone="light" />
        <div class="flex min-w-0 flex-col gap-2">
            <x-badge tone="info" class="self-start">{{ __('marketplace.partner_badge') }}</x-badge>
            <h1 class="text-[26px] leading-tight font-bold tracking-[-0.5px] break-words text-brand-700 sm:text-[32px]">{{ $partnership->companyName() }}</h1>
            <p class="text-sm text-gray-600">{{ collect([$profile?->businessType?->name, $profile?->governorate?->name])->filter()->implode(' · ') }}</p>
        </div>
    </section>

    @if ($description = $partnership->localized('description'))
        <section class="flex max-w-3xl flex-col gap-2">
            <h2 class="text-lg font-bold text-brand-700">{{ __('marketplace.about_company') }}</h2>
            <p class="text-[15px] leading-relaxed break-words whitespace-pre-line text-gray-700">{{ $description }}</p>
        </section>
    @endif
</x-landing.public-page>
