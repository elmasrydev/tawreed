<x-landing.public-page :title="__('initiatives.title')">
    <x-public-heading :title="__('initiatives.title')" :body="__('initiatives.body')" />
    @if ($initiatives->isEmpty())
        <x-empty-state icon="heart" :title="__('initiatives.empty')" />
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($initiatives as $initiative)
                <x-initiative-card :initiative="$initiative" />
            @endforeach
        </div>
        {{ $initiatives->links() }}
    @endif
</x-landing.public-page>
