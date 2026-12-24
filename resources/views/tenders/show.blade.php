@php($user = auth()->user())

<x-landing.public-page :title="$tender->localized('title')">
    <x-public-heading :title="$tender->localized('title')" :body="$tender->localized('entity')" :back="route('tenders.index')" :back-label="__('tenders.title')" />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="flex min-w-0 flex-col gap-6">
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ([
                    [__('tenders.number'), $tender->number],
                    [__('marketplace.sector'), $tender->category?->name],
                    [__('tenders.governorate'), $tender->governorate?->name],
                    [__('tenders.deadline'), $tender->deadline_at->translatedFormat('j F Y، H:i')],
                    [__('tenders.booklet_price'), $tender->booklet_price_egp !== null ? number_format((float) $tender->booklet_price_egp).' '.__('ui.egp') : null],
                    [__('tenders.deposit'), $tender->requiresDeposit() ? number_format((float) $tender->deposit_egp).' '.__('ui.egp') : null],
                ] as [$label, $value])
                    @continue(blank($value))
                    <div class="rounded-lg bg-gray-50 px-3.5 py-2.5">
                        <dt class="text-xs text-gray-500">{{ $label }}</dt>
                        <dd class="mt-0.5 text-sm font-semibold break-words text-gray-900 tabular">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($description = $tender->localized('description'))
                <section class="flex flex-col gap-2">
                    <h2 class="text-lg font-bold text-brand-700">{{ __('tenders.details') }}</h2>
                    <p class="text-[15px] leading-relaxed break-words whitespace-pre-line text-gray-700">{{ $description }}</p>
                </section>
            @endif
        </div>

        <aside class="card flex flex-col gap-3 p-5">
            @if ($application)
                <x-alert tone="success">{{ __('tenders.already_applied') }}</x-alert>
                <a href="{{ route('supplier.tenders.index') }}" class="btn btn-secondary h-11">{{ __('tenders.my_applications') }}</a>
            @elseif (! $tender->acceptsApplications())
                <x-alert tone="neutral" icon="clock">{{ __('tenders.closed') }}</x-alert>
            @elseif (! $user || $user->isSupplier())
                <x-countdown-chip :until="$tender->deadline_at" class="self-start" />
                <a href="{{ route('supplier.tenders.apply', $tender) }}" class="btn btn-accent h-12 text-base">{{ __('tenders.apply') }}</a>
                @guest
                    <p class="text-[13px] leading-relaxed text-gray-500">{{ __('tenders.login_hint') }}</p>
                @endguest
            @else
                <p class="text-sm leading-relaxed text-gray-600">{{ __('tenders.suppliers_only') }}</p>
            @endif

            @if ($tender->hasMedia('booklet'))
                <a href="{{ route('tenders.booklet', $tender) }}" class="btn btn-secondary h-11">
                    <x-lucide name="download" :size="16" />
                    {{ __('tenders.download_booklet') }}
                </a>
            @endif

            @if ($tender->requiresDeposit())
                <p class="border-t border-gray-100 pt-3 text-xs leading-relaxed text-gray-500">{{ __('tenders.deposit_hint') }}</p>
            @endif
        </aside>
    </div>
</x-landing.public-page>
