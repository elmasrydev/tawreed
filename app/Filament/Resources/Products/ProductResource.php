<?php

namespace App\Filament\Resources\Products;

use App\Actions\Admin\ToggleProductVisibility;
use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every product suppliers list. Suppliers edit their own; admins can take one
 * off the public site.
 */
class ProductResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('admin.product_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_marketplace');
    }

    public static function getModelLabel(): string
    {
        return __('admin.product_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.product_plural');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['supplierProfile', 'category', 'unit', 'media']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('image')->label(__('admin.images'))->state(fn (Product $record): ?string => $record->imageUrl())->imageHeight(40),
                TextColumn::make('name')
                    ->label(__('admin.product_singular'))
                    ->description(fn (Product $record): ?string => $record->category?->name)
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('supplierProfile.company_name')->label(__('admin.supplier'))->searchable(),
                TextColumn::make('price')
                    ->label(__('admin.amount'))
                    ->getStateUsing(fn (Product $record): ?float => $record->currentPrice())
                    ->numeric(2)
                    ->placeholder('—'),
                TextColumn::make('discount')
                    ->label(__('admin.discount'))
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(fn (Product $record): ?string => $record->isDiscounted()
                        ? $record->discountPercent().'% · '.$record->discount_ends_at->translatedFormat('j M')
                        : null)
                    ->placeholder('—'),
                TextColumn::make('visibility')
                    ->label(__('admin.status'))
                    ->badge()
                    ->getStateUsing(fn (Product $record): string => match (true) {
                        $record->isHiddenByAdmin() => __('marketplace.hidden_by_admin'),
                        $record->is_active => __('marketplace.active'),
                        default => __('marketplace.inactive'),
                    })
                    ->color(fn (Product $record): string => match (true) {
                        $record->isHiddenByAdmin() => 'danger',
                        $record->is_active => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('admin.created_at'))->since()->sortable(),
            ])
            ->filters([
                Filter::make('discounted')->label(__('admin.only_discounted'))->query(fn (Builder $query) => $query->discounted()),
                Filter::make('hidden')->label(__('marketplace.hidden_by_admin'))->query(fn (Builder $query) => $query->whereNotNull('hidden_at')),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('admin.open_page'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Product $record): bool => $record->isPubliclyVisible())
                    ->url(fn (Product $record): string => route('products.show', $record), shouldOpenInNewTab: true),
                Action::make('toggleVisibility')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Approve))
                    ->label(fn (Product $record): string => $record->isHiddenByAdmin() ? __('admin.show_product') : __('admin.hide_product'))
                    ->icon(fn (Product $record): Heroicon => $record->isHiddenByAdmin() ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash)
                    ->color(fn (Product $record): string => $record->isHiddenByAdmin() ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->action(function (Product $record, ToggleProductVisibility $toggle): void {
                        $toggle->handle($record);

                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Products;
    }
}
