<x-layouts.supplier current="tenders" :title="__('tenders.apply')">
    <div class="shell-page max-w-[900px]">
        <x-page-header :title="__('tenders.apply')" :subtitle="$tender->localized('title')" :back="route('tenders.show', $tender)" :back-label="__('ui.back')">
            <x-slot:meta>
                <x-countdown-chip :until="$tender->deadline_at" />
                <span>{{ $tender->localized('entity') }}</span>
            </x-slot:meta>
        </x-page-header>

        <form method="POST" action="{{ route('supplier.tenders.store', $tender) }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            <section class="card grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <x-field name="tender_number" :label="__('tenders.number')" :value="$tender->number" required readonly dir="ltr" class="bg-gray-50" />
                <x-field name="company_name" :label="__('ui.company_name')" :value="$profile->company_name" required maxlength="180" />
                <x-field name="commercial_reg_no" :label="__('ui.commercial_reg')" :value="$profile->commercial_reg_no" required maxlength="60" dir="ltr" />
                <x-field name="tax_number" :label="__('ui.tax_number')" :value="$profile->tax_number" required maxlength="60" dir="ltr" />
                <x-field name="contact_name" :label="__('ui.responsible_person')" :value="$supplier->name" required maxlength="120" />
                <x-field name="contact_phone" type="tel" :label="__('ui.phone')" :value="$supplier->phone" required dir="ltr" />
                <div class="sm:col-span-2">
                    <x-field name="contact_email" type="email" :label="__('ui.email')" :value="$supplier->email" required maxlength="180" dir="ltr" />
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="label">{{ __('tenders.notes') }} <span class="font-normal text-gray-400">{{ __('ui.optional') }}</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" @class(['input', 'input-error' => $errors->has('notes')])>{{ old('notes') }}</textarea>
                    @error('notes') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card flex flex-col gap-3 p-5 sm:p-6">
                <h2 class="card-title"><x-lucide name="paperclip" :size="16" class="text-brand-500" />{{ __('tenders.documents') }}</h2>
                @if ($savedDocuments->isNotEmpty())
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-2 text-[13px] font-semibold text-gray-700">{{ __('tenders.saved_documents_hint') }}</legend>
                        @foreach ($savedDocuments as $document)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-gray-200 px-3.5 py-2.5 text-sm text-gray-900">
                                <input type="checkbox" name="saved_document_ids[]" value="{{ $document->id }}" class="size-4 accent-brand-700"
                                       @checked(in_array((string) $document->id, (array) old('saved_document_ids', []), true))>
                                {{ $document->type->label() }}
                            </label>
                        @endforeach
                    </fieldset>
                    @error('saved_document_ids.*') <p class="error-text">{{ $message }}</p> @enderror
                @endif
                <x-file-drop name="documents[]" id="documents" multiple accept=".pdf,.jpg,.jpeg,.png" :hint="__('tenders.documents_hint', ['count' => App\Models\TenderApplication::MAX_DOCUMENTS])" />
                @error('documents') <p class="error-text">{{ $message }}</p> @enderror
                @error('documents.*') <p class="error-text">{{ $message }}</p> @enderror
            </section>

            @if ($tender->requiresDeposit())
                <x-alert tone="info">{{ __('tenders.deposit_hint') }}</x-alert>
            @endif

            <div class="flex justify-end gap-2">
                <a href="{{ route('tenders.show', $tender) }}" class="btn btn-secondary">{{ __('ui.cancel') }}</a>
                <button type="submit" class="btn btn-accent">{{ __('tenders.send_application') }}</button>
            </div>
        </form>
    </div>
</x-layouts.supplier>
