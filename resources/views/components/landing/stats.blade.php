@props(['stats'])

{{-- Live counts from the database. Anything still at zero is left out. --}}
@php
    $icons = ['suppliers' => 'truck', 'factories' => 'factory', 'buyers' => 'users', 'partners' => 'award', 'products' => 'package', 'rfqs' => 'file-text', 'visits' => 'eye'];
    $shown = collect($icons)->filter(fn (string $icon, string $key): bool => $stats[$key] > 0);
@endphp

@if ($shown->isNotEmpty())
    <section class="mx-auto w-full max-w-7xl px-4 pt-10 sm:px-8 lg:px-16" data-testid="stats" aria-label="{{ __('landing.stats_label') }}">
        <dl class="flex flex-wrap justify-center gap-3">
            @foreach ($shown as $key => $icon)
                <div class="flex min-w-[140px] flex-1 flex-col-reverse items-center gap-1 rounded-2xl border border-gray-200 bg-white px-3 py-4 text-center" data-stat="{{ $key }}">
                    <dt class="flex items-center gap-1.5 text-[13px] text-gray-500"><x-lucide :name="$icon" :size="14" />{{ __("landing.stat_{$key}") }}</dt>
                    <dd class="text-[28px] leading-none font-extrabold text-brand-700 tabular"
                        x-data="{
                            count() {
                                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                const target = {{ $stats[$key] }}, start = performance.now();
                                const tick = now => {
                                    const progress = Math.min(1, (now - start) / 900);
                                    this.$el.textContent = Math.round(target * progress).toLocaleString('en-US');
                                    if (progress < 1) requestAnimationFrame(tick);
                                };
                                requestAnimationFrame(tick);
                            }
                        }" x-intersect.once="count()">{{ number_format($stats[$key]) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
