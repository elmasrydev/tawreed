<?php

namespace App\Filament\Resources\TenderApplications;

use App\Actions\Admin\ReviewTenderApplication;
use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\TenderApplicationStatus;
use App\Enums\TenderDepositStatus;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\TenderApplications\Pages\ListTenderApplications;
use App\Models\TenderApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Applications suppliers send for tenders, and where each one stands.
 */
class TenderApplicationResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = TenderApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('admin.tender_application_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_tenders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.tender_application_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.tender_application_plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $new = TenderApplication::query()->where('status', TenderApplicationStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('tender.number')->label(__('tenders.number')),
            TextEntry::make('tender.title_ar')->label(__('admin.title'))->state(fn (TenderApplication $record): ?string => $record->tender->localized('title')),
            TextEntry::make('company_name')->label(__('ui.company_name')),
            TextEntry::make('contact_name')->label(__('ui.responsible_person')),
            TextEntry::make('contact_phone')->label(__('ui.phone')),
            TextEntry::make('contact_email')->label(__('ui.email')),
            TextEntry::make('commercial_reg_no')->label(__('ui.commercial_reg')),
            TextEntry::make('tax_number')->label(__('ui.tax_number')),
            TextEntry::make('notes')->label(__('tenders.notes'))->placeholder('—')->columnSpanFull(),
            TextEntry::make('documents')
                ->label(__('tenders.documents'))
                ->state(fn (TenderApplication $record): HtmlString => self::documentLinks($record))
                ->html()
                ->visible(fn (): bool => self::allows(AdminAbility::ViewSensitive))
                ->columnSpanFull(),
            TextEntry::make('admin_note')->label(__('admin.note'))->placeholder('—')->columnSpanFull(),
            TextEntry::make('handler.name')->label(__('admin.decided_by'))->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tender', 'media', 'handler']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('company_name')
                    ->label(__('ui.company_name'))
                    ->description(fn (TenderApplication $record): string => $record->contact_name)
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('tender.number')->label(__('tenders.number'))->searchable(),
                TextColumn::make('status')
                    ->label(__('admin.status'))
                    ->badge()
                    ->formatStateUsing(fn (TenderApplicationStatus $state): string => $state->label())
                    ->color(fn (TenderApplicationStatus $state): string => $state->color()),
                TextColumn::make('deposit_status')
                    ->label(__('tenders.deposit'))
                    ->badge()
                    ->formatStateUsing(fn (TenderDepositStatus $state): string => $state->label())
                    ->color(fn (TenderDepositStatus $state): string => $state->color()),
                TextColumn::make('created_at')->label(__('admin.applied_at'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.status'))->options(fn (): array => self::options(TenderApplicationStatus::cases())),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('review')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Approve))
                    ->label(__('admin.update_status'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(fn (TenderApplication $record): array => [
                        'status' => $record->status->value,
                        'deposit_status' => $record->deposit_status->value,
                        'admin_note' => $record->admin_note,
                    ])
                    ->schema([
                        Select::make('status')->label(__('admin.status'))->options(fn (): array => self::options(TenderApplicationStatus::cases()))->required(),
                        Select::make('deposit_status')
                            ->label(__('tenders.deposit'))
                            ->helperText(__('admin.deposit_manual_hint'))
                            ->options(fn (): array => self::options(TenderDepositStatus::cases()))
                            ->required(),
                        Textarea::make('admin_note')->label(__('admin.note'))->helperText(__('admin.note_seen_by_supplier'))->maxLength(1000),
                    ])
                    ->action(function (TenderApplication $record, array $data, ReviewTenderApplication $review): void {
                        $review->handle($record, $data, auth()->user());

                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @param  array<int, TenderApplicationStatus|TenderDepositStatus>  $cases
     * @return array<string, string>
     */
    private static function options(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn ($case): array => [$case->value => $case->label()])->all();
    }

    private static function documentLinks(TenderApplication $application): HtmlString
    {
        return new HtmlString($application->getMedia('documents')
            ->map(fn (Media $media): string => sprintf(
                '<a href="%s" target="_blank" rel="noopener" style="text-decoration: underline" dir="auto">%s</a>',
                e(route('tender-applications.document', [$application, $media->id])),
                e($media->file_name),
            ))
            ->implode('<br>'));
    }

    public static function getPages(): array
    {
        return ['index' => ListTenderApplications::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Tenders;
    }
}
