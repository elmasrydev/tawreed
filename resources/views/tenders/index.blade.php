<x-landing.public-page :title="__('tenders.title')">
    <x-public-heading :title="__('tenders.title')" :body="__('tenders.body')" />

    <form method="GET" action="{{ route('tenders.index') }}" role="search"
          class="grid gap-2.5 rounded-card border border-gray-200 bg-gray-50 p-3 sm:grid-cols-[minmax(0,1fr)_repeat(2,minmax(0,200px))_auto] sm:items-center sm:gap-3">
        <input type="search" name="q" value="{{ $term }}" maxlength="100" class="input" aria-label="{{ __('tenders.search') }}" placeholder="{{ __('tenders.search') }}">
        <select name="category" class="input" aria-label="{{ __('marketplace.sector') }}">
            <option value="">{{ __('marketplace.all_sectors') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="governorate" class="input" aria-label="{{ __('tenders.governorate') }}">
            <option value="">{{ __('marketplace.all_governorates') }}</option>
            @foreach ($governorates as $governorate)
                <option value="{{ $governorate->slug }}" @selected(request('governorate') === $governorate->slug)>{{ $governorate->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary h-10">{{ __('landing.search_button') }}</button>
    </form>

    @if ($tenders->isEmpty())
        <x-empty-state icon="award" :title="__('tenders.empty')" :body="__('tenders.empty_body')" />
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($tenders as $tender)
                <x-tender-row :tender="$tender" />
            @endforeach
        </div>
        {{ $tenders->links() }}
    @endif
</x-landing.public-page>
