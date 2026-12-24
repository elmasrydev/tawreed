<?php

namespace App\Filament\Resources\Plans;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Models\Payment;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Subscription plans. A price of zero makes a free plan, which each supplier
 * may start once.
 */
class PlanResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 29;

    protected static ?string $recordTitleAttribute = 'name_ar';

    public static function getNavigationLabel(): string
    {
        return __('admin.plan_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_billing');
    }

    public static function getModelLabel(): string
    {
        return __('admin.plan_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.plan_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_ar')->label(__('admin.name_ar'))->required()->maxLength(120),
            TextInput::make('name_en')->label(__('admin.name_en'))->required()->maxLength(120),
            TextInput::make('price_egp')
                ->label(__('admin.plan_price'))
                ->helperText(__('admin.plan_price_hint'))
                ->numeric()
                ->minValue(0)
                ->maxValue(9999999)
                ->required(),
            TextInput::make('days')->label(__('admin.plan_days'))->integer()->minValue(1)->maxValue(3650)->required(),
            TextInput::make('trial_days')->label(__('admin.trial_days'))->integer()->minValue(0)->maxValue(365)->default(0)->required(),
            TextInput::make('sort')->label(__('testimonials.sort'))->integer()->minValue(0)->default(0)->required(),
            Textarea::make('description_ar')->label(__('admin.description_ar'))->rows(2)->maxLength(255),
            Textarea::make('description_en')->label(__('admin.description_en'))->rows(2)->maxLength(255),
            Toggle::make('is_best_value')->label(__('admin.best_value')),
            Toggle::make('is_active')->label(__('admin.plan_available'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('subscriptions'))
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('admin.plan'))
                    ->getStateUsing(fn (Plan $record): string => $record->name)
                    ->searchable(['name_ar', 'name_en'])
                    ->weight('bold'),
                TextColumn::make('price_egp')
                    ->label(__('admin.plan_price'))
                    ->formatStateUsing(fn (Plan $record): string => $record->isFree()
                        ? __('common.free')
                        : number_format((float) $record->price_egp, 2).' '.__('ui.egp'))
                    ->badge(fn (Plan $record): bool => $record->isFree())
                    ->color(fn (Plan $record): ?string => $record->isFree() ? 'success' : null)
                    ->sortable(),
                TextColumn::make('days')->label(__('admin.plan_days'))->numeric()->sortable(),
                TextColumn::make('subscriptions_count')->label(__('admin.subscriptions'))->numeric()->sortable(),
                ToggleColumn::make('is_active')->label(__('admin.plan_available')),
            ])
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'slug' => self::uniqueSlug($data['name_en'])]),
            ])
            ->recordActions([
                EditAction::make(),
                // A plan somebody bought is part of the billing history: switch it off instead.
                DeleteAction::make()->visible(fn (Plan $record): bool => ! self::isUsed($record)),
            ]);
    }

    private static function isUsed(Plan $plan): bool
    {
        return $plan->subscriptions()->exists() || Payment::query()->where('plan_id', $plan->id)->exists();
    }

    private static function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'plan';

        return Plan::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
    }

    public static function getPages(): array
    {
        return ['index' => ListPlans::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Billing;
    }
}
