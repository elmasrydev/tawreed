@props(['partnerships'])

{{--
    Moving strip of partner logos. The list is repeated until it fills the
    screen, then doubled so the loop has no seam; only the first copy is
    announced and focusable.
--}}
@php
    $copies = 2 * (int) ceil(10 / $partnerships->count());
@endphp

<section class="border-y border-gray-200 bg-gray-50 py-6" data-testid="partners">
    <h2 class="mb-4 text-center text-[13px] font-semibold tracking-[1.2px] text-brand-500 uppercase">{{ __('landing.partners_title') }}</h2>
    <div dir="ltr" class="overflow-hidden motion-reduce:overflow-x-auto">
        <div class="flex w-max animate-marquee hover:[animation-play-state:paused] focus-within:[animation-play-state:paused] motion-reduce:animate-none"
             style="--marquee-duration: {{ $partnerships->count() * $copies * 2 }}s">
            @for ($copy = 0; $copy < $copies; $copy++)
                <ul @class(['flex shrink-0', 'motion-reduce:hidden' => $copy > 0]) @if ($copy > 0) aria-hidden="true" @endif>
                    @foreach ($partnerships as $partnership)
                        <li class="px-2.5">
                            <a href="{{ $partnership->profileUrl() }}" @if ($copy > 0) tabindex="-1" @endif title="{{ $partnership->companyName() }}"
                               class="flex h-20 w-44 items-center justify-center rounded-xl border border-gray-200 bg-white p-3 transition hover:border-brand-500">
                                @if ($logo = $partnership->logoUrl())
                                    <img src="{{ $logo }}" alt="{{ $partnership->companyName() }}" class="max-h-full max-w-full object-contain">
                                @else
                                    <span dir="auto" class="line-clamp-2 text-center text-sm font-bold text-brand-700">{{ $partnership->companyName() }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endfor
        </div>
    </div>
</section>
