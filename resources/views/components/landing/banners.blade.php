@props(['banners'])

{{-- Admin-managed carousel. It pauses on hover and focus, and never moves on its own for people who prefer reduced motion. --}}
<section x-data="{
             current: 0, total: {{ $banners->count() }}, paused: false,
             go(step) { this.current = (this.current + step + this.total) % this.total },
             init() {
                 if (this.total < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                 this.timer = setInterval(() => this.paused || this.go(1), 6000);
             },
             destroy() { clearInterval(this.timer) },
         }"
         x-on:mouseenter="paused = true" x-on:mouseleave="paused = false" x-on:focusin="paused = true" x-on:focusout="paused = false"
         aria-roledescription="carousel" aria-label="{{ __('landing.banners_label') }}" data-testid="banners"
         class="mx-auto w-full max-w-7xl px-4 pt-5 sm:px-8 lg:px-16">
    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-brand-700 sm:aspect-[21/9] lg:aspect-[3/1]">
        @foreach ($banners as $banner)
            @php
                $title = $banner->localized('title');
                $body = $banner->localized('body');
                $button = $banner->localized('button_label');
            @endphp
            <div x-show="current === {{ $loop->index }}" x-transition.opacity.duration.500ms @if (! $loop->first) style="display: none" @endif class="absolute inset-0">
                <img src="{{ $banner->imageUrl() }}" alt="{{ $title }}" class="size-full object-cover" @if (! $loop->first) loading="lazy" @endif>
                @if ($title || $body || ($button && $banner->button_url))
                    <div class="absolute inset-0 flex flex-col items-start justify-end gap-3 bg-gradient-to-t from-black/70 via-black/25 to-transparent p-5 pb-12 text-white sm:p-10 sm:pb-12">
                        @if ($title) <h2 class="max-w-2xl text-xl leading-tight font-bold text-balance sm:text-[32px]">{{ $title }}</h2> @endif
                        @if ($body) <p class="line-clamp-3 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">{{ $body }}</p> @endif
                        @if ($button && $banner->button_url)
                            <a href="{{ $banner->button_url }}" class="btn btn-accent h-11 px-6">{{ $button }}</a>
                        @endif
                    </div>
                @elseif ($banner->button_url)
                    <a href="{{ $banner->button_url }}" class="absolute inset-0"><span class="sr-only">{{ __('common.view') }}</span></a>
                @endif
            </div>
        @endforeach

        @if ($banners->count() > 1)
            <div class="absolute inset-x-0 bottom-3 flex items-center justify-center gap-2">
                <button type="button" x-on:click="go(-1)" class="flex size-8 cursor-pointer items-center justify-center rounded-full bg-black/40 text-white hover:bg-black/60" aria-label="{{ __('landing.banner_previous') }}">
                    <x-lucide name="chevron-left" :size="16" />
                </button>
                @foreach ($banners as $banner)
                    <button type="button" x-on:click="current = {{ $loop->index }}" class="h-2 cursor-pointer rounded-full transition-all"
                            :class="current === {{ $loop->index }} ? 'w-6 bg-white' : 'w-2 bg-white/50'" aria-label="{{ __('landing.banner_go', ['number' => $loop->iteration]) }}"></button>
                @endforeach
                <button type="button" x-on:click="go(1)" class="flex size-8 cursor-pointer items-center justify-center rounded-full bg-black/40 text-white hover:bg-black/60" aria-label="{{ __('landing.banner_next') }}">
                    <x-lucide name="chevron-right" :size="16" />
                </button>
            </div>
        @endif
    </div>
</section>
