@props(['action', 'companies', 'categories', 'zones', 'filters'])

{{-- Company search by name, sector, industrial zone and type, with results. --}}
@php($hasFilters = collect($filters)->filter()->isNotEmpty())

<section id="companies" class="flex scroll-mt-24 flex-col gap-4">
    <form method="GET" action="{{ $action }}#companies" role="search"
          class="grid gap-2.5 rounded-card border border-gray-200 bg-gray-50 p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_repeat(3,minmax(0,190px))_auto] lg:items-center">
        <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" class="input" aria-label="{{ __('marketplace.search_companies') }}" placeholder="{{ __('marketplace.search_companies') }}">
        <select name="category" class="input" aria-label="{{ __('marketplace.sector') }}">
            <option value="">{{ __('marketplace.all_sectors') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="zone" class="input" aria-label="{{ __('marketplace.industrial_zone') }}">
            <option value="">{{ __('marketplace.all_zones') }}</option>
            @foreach ($zones as $zone)
                <option value="{{ $zone->slug }}" @selected($filters['zone'] === $zone->slug)>{{ $zone->name }}</option>
            @endforeach
        </select>
        <select name="type" class="input" aria-label="{{ __('marketplace.company_type') }}">
            <option value="">{{ __('marketplace.all_types') }}</option>
            @foreach (App\Enums\CompanyType::cases() as $type)
                <option value="{{ $type->value }}" @selected($filters['type'] === $type)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
            <button type="submit" class="btn btn-primary h-10 flex-1">{{ __('landing.search_button') }}</button>
            @if ($hasFilters)
                <a href="{{ $action }}#companies" class="btn btn-ghost h-10">{{ __('landing.rfqs_clear') }}</a>
            @endif
        </div>
    </form>

    <p class="text-sm text-gray-600">{{ trans_choice('marketplace.companies_count', $companies->total(), ['count' => $companies->total()]) }}</p>

    @if ($companies->isEmpty())
        <x-empty-state icon="building" :title="__('marketplace.no_companies')" :body="__('marketplace.no_companies_body')" />
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($companies as $company)
                <x-company-card :profile="$company" />
            @endforeach
        </div>
        {{ $companies->links() }}
    @endif
</section>
