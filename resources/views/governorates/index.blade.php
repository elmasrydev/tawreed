<x-landing.public-page :title="__('marketplace.map_title')">
    <x-public-heading :title="__('marketplace.map_title')" :body="__('marketplace.map_body')" />
    <x-egypt-map :governorates="$governorates" :stats="$stats" />
    <h2 class="pt-4 text-[22px] font-bold text-brand-700">{{ __('marketplace.companies_title') }}</h2>
    <x-company-directory :action="route('governorates.index')" :companies="$companies" :categories="$categories" :zones="$zones" :filters="$filters" />
</x-landing.public-page>
