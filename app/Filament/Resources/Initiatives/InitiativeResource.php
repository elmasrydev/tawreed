<?php

namespace App\Filament\Resources\Initiatives;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Initiatives\Pages\ListInitiatives;
use App\Models\Initiative;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * Charity and community initiatives, with the companies that took part.
 */
class InitiativeResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Initiative::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 63;

    protected static ?string $recordTitleAttribute = 'title_ar';

    public static function getNavigationLabel(): string
    {
        return __('admin.initiative_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('testimonials.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('admin.initiative_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.initiative_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title_ar')->label(__('admin.title_ar'))->required()->maxLength(200),
            TextInput::make('title_en')->label(__('admin.title_en'))->maxLength(200),
            Textarea::make('summary_ar')->label(__('admin.summary_ar'))->required()->rows(2)->maxLength(400),
            Textarea::make('summary_en')->label(__('admin.summary_en'))->rows(2)->maxLength(400),
            Textarea::make('body_ar')->label(__('admin.details_ar'))->rows(6)->maxLength(10000),
            Textarea::make('body_en')->label(__('admin.details_en'))->rows(6)->maxLength(10000),
            FileUpload::make('image_paths')
                ->label(__('admin.images'))
                ->image()
                ->multiple()
                ->reorderable()
                ->maxFiles(10)
                ->disk(Initiative::IMAGE_DISK)
                ->directory('initiatives')
                ->visibility('public')
                ->maxSize(4096)
                ->columnSpanFull(),
            Select::make('supplierProfiles')
                ->label(__('admin.initiative_companies'))
                ->relationship('supplierProfiles', 'company_name', fn ($query) => $query->listed())
                ->multiple()
                ->searchable()
                ->columnSpanFull(),
            DatePicker::make('held_on')->label(__('admin.held_on')),
            TextInput::make('sort')->label(__('testimonials.sort'))->integer()->minValue(0)->default(0),
            Toggle::make('is_published')->label(__('admin.visible'))->default(false)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('image_paths')->label(__('admin.images'))->disk(Initiative::IMAGE_DISK)->imageHeight(40)->stacked()->limit(3),
                TextColumn::make('title_ar')
                    ->label(__('admin.title'))
                    ->getStateUsing(fn (Initiative $record): ?string => $record->localized('title'))
                    ->searchable(['title_ar', 'title_en'])
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('held_on')->label(__('admin.held_on'))->date()->placeholder('—')->sortable(),
                ToggleColumn::make('is_published')->label(__('admin.visible')),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading(__('admin.initiative_empty'))
            ->emptyStateDescription(__('admin.section_hidden_while_empty'));
    }

    public static function getPages(): array
    {
        return ['index' => ListInitiatives::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Content;
    }
}
