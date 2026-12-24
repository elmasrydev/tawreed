<?php

namespace App\Filament\Resources\IndustrialZones;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\IndustrialZones\Pages\ListIndustrialZones;
use App\Models\Governorate;
use App\Models\IndustrialZone;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Industrial zones suppliers can say they are based in.
 */
class IndustrialZoneResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = IndustrialZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 41;

    protected static ?string $recordTitleAttribute = 'name_ar';

    public static function getNavigationLabel(): string
    {
        return __('admin.zone_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_catalogue');
    }

    public static function getModelLabel(): string
    {
        return __('admin.zone_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.zone_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_ar')->label(__('admin.name_ar'))->required()->maxLength(120),
            TextInput::make('name_en')->label(__('admin.name_en'))->required()->maxLength(120),
            Select::make('governorate_id')
                ->label(__('ui.governorate'))
                ->options(fn (): array => Governorate::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            TextInput::make('sort')->label(__('testimonials.sort'))->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label(__('admin.visible'))->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('governorate')->withCount('supplierProfiles'))
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('admin.zone_singular'))
                    ->getStateUsing(fn (IndustrialZone $record): string => $record->name)
                    ->searchable(['name_ar', 'name_en'])
                    ->weight('bold'),
                TextColumn::make('governorate.name_ar')
                    ->label(__('ui.governorate'))
                    ->getStateUsing(fn (IndustrialZone $record): ?string => $record->governorate?->name),
                TextColumn::make('supplier_profiles_count')->label(__('admin.suppliers'))->numeric()->sortable(),
                ToggleColumn::make('is_active')->label(__('admin.visible')),
            ])
            ->filters([
                SelectFilter::make('governorate_id')
                    ->label(__('ui.governorate'))
                    ->options(fn (): array => Governorate::query()->orderBy('sort')->get()->pluck('name', 'id')->all()),
            ])
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'slug' => self::uniqueSlug($data['name_en'])]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    private static function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'zone';

        return IndustrialZone::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
    }

    public static function getPages(): array
    {
        return ['index' => ListIndustrialZones::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Catalogue;
    }
}
