@props(['governorates', 'zones', 'profile' => null])

{{--
    What the company is and where it is based, shared by registration and the
    company form. Zones follow the chosen governorate.
--}}
@php
    $type = old('company_type', $profile?->company_type?->value ?? App\Enums\CompanyType::Supplier->value);
    $governorateId = (string) old('governorate_id', $profile?->governorate_id);
    $zoneId = (string) old('industrial_zone_id', $profile?->industrial_zone_id);
    $zoneOptions = $zones->map(fn ($zone): array => ['id' => (string) $zone->id, 'governorate' => (string) $zone->governorate_id, 'name' => $zone->name])->values();
@endphp

<div {{ $attributes->class('grid gap-3.5 sm:grid-cols-2') }}
     x-data="{ governorate: @js($governorateId), zone: @js($zoneId), zones: @js($zoneOptions),
               get options() { return this.zones.filter(zone => zone.governorate === this.governorate) } }">
    <fieldset class="sm:col-span-2">
        <legend class="label">{{ __('marketplace.company_type') }}</legend>
        <div class="flex flex-wrap gap-2">
            @foreach (App\Enums\CompanyType::cases() as $case)
                <label class="pill-choice">
                    <input type="radio" name="company_type" value="{{ $case->value }}" class="sr-only" @checked($type === $case->value)>
                    {{ $case->label() }}
                </label>
            @endforeach
        </div>
        @error('company_type') <p class="error-text">{{ $message }}</p> @enderror
    </fieldset>

    <div>
        <label for="governorate_id" class="label">{{ __('marketplace.base_governorate') }} <span class="font-normal text-gray-400">{{ __('ui.optional') }}</span></label>
        <select id="governorate_id" name="governorate_id" x-model="governorate" x-on:change="zone = ''" @class(['input', 'input-error' => $errors->has('governorate_id')])>
            <option value="">—</option>
            @foreach ($governorates as $governorate)
                <option value="{{ $governorate->id }}" @selected($governorateId === (string) $governorate->id)>{{ $governorate->name }}</option>
            @endforeach
        </select>
        <p class="helper">{{ __('marketplace.base_governorate_hint') }}</p>
        @error('governorate_id') <p class="error-text">{{ $message }}</p> @enderror
    </div>

    <div x-show="options.length" x-cloak>
        <label for="industrial_zone_id" class="label">{{ __('marketplace.industrial_zone') }} <span class="font-normal text-gray-400">{{ __('ui.optional') }}</span></label>
        <select id="industrial_zone_id" name="industrial_zone_id" class="input" x-on:change="zone = $event.target.value">
            <option value="">—</option>
            <template x-for="option in options" :key="option.id">
                <option :value="option.id" :selected="option.id === zone" x-text="option.name"></option>
            </template>
        </select>
        @error('industrial_zone_id') <p class="error-text">{{ $message }}</p> @enderror
    </div>
</div>
