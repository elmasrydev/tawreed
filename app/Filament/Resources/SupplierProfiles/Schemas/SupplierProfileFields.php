<?php

namespace App\Filament\Resources\SupplierProfiles\Schemas;

use App\Enums\AdminAbility;
use App\Enums\CompanyType;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\IndustrialZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;

/**
 * The supplier company fields the admin fills in, shared by the "new user"
 * form and the supplier profile edit page.
 */
class SupplierProfileFields
{
    /**
     * @param  bool  $usesRelationships  true when editing an existing profile, so
     *                                   coverage and categories sync through the model
     * @return array<int, Component>
     */
    public static function make(bool $usesRelationships = false): array
    {
        return [
            TextInput::make('company_name')->label(__('ui.company_name'))->required()->maxLength(180),
            Select::make('company_type')
                ->label(__('marketplace.company_type'))
                ->options(fn (): array => collect(CompanyType::cases())
                    ->mapWithKeys(fn (CompanyType $case): array => [$case->value => $case->label()])->all())
                ->default(CompanyType::Supplier->value)
                ->required(),
            Select::make('governorate_id')
                ->label(__('marketplace.base_governorate'))
                ->options(fn (): array => Governorate::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                ->searchable()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('industrial_zone_id', null)),
            Select::make('industrial_zone_id')
                ->label(__('marketplace.industrial_zone'))
                ->options(fn (Get $get): array => IndustrialZone::query()
                    ->active()
                    ->where('governorate_id', $get('governorate_id'))
                    ->get()
                    ->pluck('name', 'id')
                    ->all()),
            self::identifier('commercial_reg_no', __('ui.commercial_reg'), $usesRelationships),
            self::identifier('tax_number', __('ui.tax_number'), $usesRelationships),
            TextInput::make('years_active')->label(__('buyer.stat_years_active'))->integer()->minValue(0)->maxValue(200),
            TextInput::make('payment_method')->label(__('ui.payment_method'))->maxLength(120),
            TextInput::make('facility_address')->label(__('ui.facility_address'))->maxLength(255),
            Textarea::make('activity_description')->label(__('ui.activity_desc'))->maxLength(1000)->rows(3)->columnSpanFull(),
            self::multiSelect('governorate_ids', 'governorates', __('ui.coverage_areas'), Governorate::class, $usesRelationships)
                ->required(),
            self::multiSelect('category_ids', 'categories', __('ui.categories'), Category::class, $usesRelationships),
        ];
    }

    /**
     * Changing a verified identifier sends the company back to review, so on
     * an existing profile it takes an admin who may also approve suppliers.
     */
    private static function identifier(string $field, string $label, bool $isExistingProfile): TextInput
    {
        return TextInput::make($field)
            ->label($label)
            ->required()
            ->maxLength(60)
            ->disabled(fn (): bool => $isExistingProfile && ! SupplierProfileResource::allows(AdminAbility::Approve))
            ->helperText($isExistingProfile ? __('admin.identifier_change_hint') : null);
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function multiSelect(string $field, string $relationship, string $label, string $model, bool $usesRelationships): Select
    {
        $select = Select::make($usesRelationships ? $relationship : $field)
            ->label($label)
            ->multiple()
            ->searchable()
            ->preload();

        if ($usesRelationships) {
            return $select->relationship($relationship, 'name_ar', fn ($query) => $query->orderBy('sort'))
                ->getOptionLabelFromRecordUsing(fn (Model $record): string => $record->name);
        }

        return $select->options(fn (): array => $model::query()->orderBy('sort')->get()->pluck('name', 'id')->all());
    }
}
