<?php

namespace App\Filament\Resources\Tenders;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Tenders\Pages\ListTenders;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Tender;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * Tenders the team lists for suppliers to apply to.
 */
class TenderResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Tender::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationLabel(): string
    {
        return __('admin.tender_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_tenders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.tender_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.tender_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('number')->label(__('tenders.number'))->required()->maxLength(60)->unique(ignoreRecord: true),
            DateTimePicker::make('deadline_at')->label(__('tenders.deadline'))->seconds(false)->required(),
            TextInput::make('title_ar')->label(__('admin.title_ar'))->required()->maxLength(200),
            TextInput::make('title_en')->label(__('admin.title_en'))->maxLength(200),
            TextInput::make('entity_ar')->label(__('admin.entity_ar'))->required()->maxLength(200),
            TextInput::make('entity_en')->label(__('admin.entity_en'))->maxLength(200),
            Select::make('category_id')
                ->label(__('marketplace.sector'))
                ->options(fn (): array => Category::query()->main()->get()->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            Select::make('governorate_id')
                ->label(__('ui.governorate'))
                ->options(fn (): array => Governorate::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            TextInput::make('booklet_price_egp')->label(__('tenders.booklet_price'))->numeric()->minValue(0)->suffix(__('ui.egp')),
            TextInput::make('deposit_egp')
                ->label(__('tenders.deposit'))
                ->helperText(__('admin.deposit_hint'))
                ->numeric()
                ->minValue(0)
                ->suffix(__('ui.egp')),
            Textarea::make('description_ar')->label(__('admin.details_ar'))->rows(5)->maxLength(10000),
            Textarea::make('description_en')->label(__('admin.details_en'))->rows(5)->maxLength(10000),
            FileUpload::make('booklet')
                ->label(__('tenders.booklet'))
                ->helperText(fn (?Tender $record): ?string => ($file = $record?->getFirstMedia('booklet'))
                    ? __('admin.booklet_current', ['file' => $file->file_name])
                    : null)
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(20480)
                ->storeFiles(false)
                ->columnSpanFull(),
            Toggle::make('is_published')->label(__('admin.visible'))->default(false)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'governorate'])->withCount('applications'))
            ->defaultSort('deadline_at', 'desc')
            ->columns([
                TextColumn::make('number')->label(__('tenders.number'))->searchable()->weight('bold'),
                TextColumn::make('title_ar')
                    ->label(__('admin.title'))
                    ->getStateUsing(fn (Tender $record): ?string => $record->localized('title'))
                    ->description(fn (Tender $record): ?string => $record->localized('entity'))
                    ->searchable(['title_ar', 'title_en', 'entity_ar', 'entity_en'])
                    ->wrap(),
                TextColumn::make('governorate.name_ar')
                    ->label(__('ui.governorate'))
                    ->getStateUsing(fn (Tender $record): ?string => $record->governorate?->name),
                TextColumn::make('deadline_at')
                    ->label(__('tenders.deadline'))
                    ->dateTime()
                    ->color(fn (Tender $record): ?string => $record->deadline_at->isPast() ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('applications_count')->label(__('admin.tender_application_plural'))->numeric()->sortable(),
                ToggleColumn::make('is_published')->label(__('admin.visible')),
            ])
            ->headerActions([
                CreateAction::make()->using(fn (array $data): Tender => self::save(new Tender, $data)),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Tender $record, array $data): Tender => self::save($record, $data)),
                DeleteAction::make(),
            ])
            ->emptyStateHeading(__('admin.tender_empty'))
            ->emptyStateDescription(__('admin.section_hidden_while_empty'));
    }

    /**
     * The booklet goes to the private disk with the tender; leaving the field
     * empty keeps the one already there.
     *
     * @param  array<string, mixed>  $data
     */
    private static function save(Tender $tender, array $data): Tender
    {
        $booklet = Arr::pull($data, 'booklet');

        $tender->fill($data)->save();

        if ($booklet instanceof UploadedFile) {
            $tender->addMedia($booklet)->toMediaCollection('booklet');
        }

        return $tender;
    }

    public static function getPages(): array
    {
        return ['index' => ListTenders::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Tenders;
    }
}
