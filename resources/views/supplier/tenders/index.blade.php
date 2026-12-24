<x-layouts.supplier current="tenders" :title="__('tenders.my_applications')">
    <div class="shell-page">
        <x-page-header :title="__('tenders.my_applications')" icon="award">
            <x-slot:actions>
                <a href="{{ route('tenders.index') }}" class="btn btn-primary">{{ __('tenders.browse') }}</a>
            </x-slot:actions>
        </x-page-header>

        @if ($applications->isEmpty())
            <x-empty-state icon="award" :title="__('tenders.no_applications')" :body="__('tenders.no_applications_body')" />
        @else
            <div class="flex flex-col gap-3">
                @foreach ($applications as $application)
                    <article class="card flex flex-col gap-3 p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500 tabular">{{ __('tenders.number_label') }} <span dir="ltr">{{ $application->tender->number }}</span></p>
                                <h2 class="mt-0.5 text-[15px] font-semibold break-words text-gray-900">{{ $application->tender->localized('title') }}</h2>
                                <p class="text-[13px] text-gray-500">{{ $application->tender->localized('entity') }}</p>
                            </div>
                            <x-badge :tone="['gray' => 'neutral'][$application->status->color()] ?? $application->status->color()">{{ $application->status->label() }}</x-badge>
                        </div>
                        <p class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-gray-600 tabular">
                            <span>{{ __('tenders.applied_on', ['date' => $application->created_at->translatedFormat('j M Y')]) }}</span>
                            @if ($application->tender->requiresDeposit())
                                <span>{{ __('tenders.deposit') }}: {{ $application->deposit_status->label() }}</span>
                            @endif
                        </p>
                        @if ($application->admin_note)
                            <x-alert tone="neutral">{{ $application->admin_note }}</x-alert>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @foreach ($application->getMedia('documents') as $document)
                                <a href="{{ route('tender-applications.document', [$application, $document->id]) }}" class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs text-gray-700 hover:border-brand-500">
                                    <x-lucide name="paperclip" :size="13" />
                                    <span class="truncate" dir="auto">{{ $document->file_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $applications->links() }}
        @endif
    </div>
</x-layouts.supplier>
