<?php

namespace App\Filament\Resources\Subscriptions;

use App\Actions\Subscription\GrantPlan;
use App\Actions\Subscription\RecordManualPayment;
use App\Actions\Subscription\SubscribeToPlan;
use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\ManualPaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SupplierProfile;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('admin.subscriptions');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_billing');
    }

    public static function getModelLabel(): string
    {
        return __('admin.subscription');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.subscriptions');
    }

    /**
     * Subscriptions about to lapse need a nudge, so the sidebar flags them.
     */
    public static function getNavigationBadge(): ?string
    {
        $expiring = static::getModel()::query()->expiringWithin(7)->count();

        return $expiring > 0 ? (string) $expiring : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('admin.expiring_soon');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['supplier.supplierProfile', 'plan']))
            ->defaultSort('ends_at', 'desc')
            ->columns([
                TextColumn::make('supplier.supplierProfile.company_name')
                    ->label(__('admin.supplier'))
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('plan.name_ar')
                    ->label(__('admin.plan'))
                    ->getStateUsing(fn (Subscription $record): ?string => $record->plan?->name)
                    ->placeholder('—'),
                TextColumn::make('starts_at')->label(__('admin.starts_at'))->date()->sortable(),
                TextColumn::make('ends_at')->label(__('admin.ends_at'))->date()->sortable(),
                TextColumn::make('amount_egp')
                    ->label(__('admin.amount'))
                    ->numeric(2)
                    ->suffix(' '.__('ui.egp'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.status'))
                    ->badge()
                    ->formatStateUsing(fn (Subscription $record): string => $record->isExpiringSoon()
                        ? __('admin.expiring_soon')
                        : $record->status->label())
                    ->color(fn (Subscription $record): string => $record->isExpiringSoon()
                        ? 'warning'
                        : $record->status->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.status'))
                    ->options(fn (): array => collect(SubscriptionStatus::cases())
                        ->mapWithKeys(fn (SubscriptionStatus $case): array => [$case->value => $case->label()])->all()),
            ])
            ->headerActions([
                Action::make('recordPayment')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Create))
                    ->label(__('admin.record_payment'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->modalDescription(__('admin.record_payment_hint'))
                    ->schema([
                        self::supplierSelect(),
                        Select::make('plan_id')
                            ->label(__('admin.plan'))
                            ->options(fn (): array => Plan::query()->where('price_egp', '>', 0)->orderBy('sort')->get()->pluck('name', 'id')->all())
                            ->live()
                            ->afterStateUpdated(function (Set $set, mixed $state): void {
                                $price = (float) Plan::query()->whereKey($state)->value('price_egp');

                                $set('total', $price > 0 ? round($price * (1 + SubscribeToPlan::VAT_RATE), 2) : null);
                            })
                            ->required(),
                        TextInput::make('total')
                            ->label(__('admin.amount_received'))
                            ->helperText(__('admin.amount_received_hint'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(9999999)
                            ->suffix(__('ui.egp'))
                            ->required(),
                        Select::make('method')
                            ->label(__('admin.payment_method'))
                            ->options(fn (): array => collect(ManualPaymentMethod::cases())
                                ->mapWithKeys(fn (ManualPaymentMethod $case): array => [$case->value => $case->label()])->all())
                            ->required(),
                        DatePicker::make('paid_at')
                            ->label(__('admin.paid_at'))
                            ->default(now())
                            ->maxDate(now()->endOfDay())
                            ->required(),
                        TextInput::make('transaction_reference')
                            ->label(__('admin.transaction_id'))
                            ->helperText(__('admin.transaction_reference_hint'))
                            ->maxLength(190)
                            ->unique(Payment::class, 'provider_transaction_id'),
                    ])
                    ->action(function (array $data, RecordManualPayment $recordPayment): void {
                        $recordPayment->handle(
                            User::query()->role(UserRole::Supplier)->findOrFail($data['supplier_id']),
                            Plan::findOrFail($data['plan_id']),
                            round((float) $data['total'], 2),
                            ManualPaymentMethod::from($data['method']),
                            Carbon::parse($data['paid_at']),
                            filled($data['transaction_reference'] ?? null) ? $data['transaction_reference'] : null,
                        );

                        Notification::make()->success()->title(__('admin.record_payment_done'))->send();
                    }),
                Action::make('grantPlan')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Approve))
                    ->label(__('admin.grant_plan'))
                    ->icon(Heroicon::OutlinedGift)
                    ->modalDescription(__('admin.grant_plan_hint'))
                    ->schema([
                        self::supplierSelect(),
                        Select::make('plan_id')
                            ->label(__('admin.plan'))
                            ->options(fn (): array => Plan::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                            ->required(),
                    ])
                    ->action(function (array $data, GrantPlan $grantPlan): void {
                        $grantPlan->byAdmin(
                            User::query()->role(UserRole::Supplier)->findOrFail($data['supplier_id']),
                            Plan::findOrFail($data['plan_id']),
                        );

                        Notification::make()->success()->title(__('admin.grant_plan_done'))->send();
                    }),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Approve))
                    ->label(__('admin.cancel_subscription'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.cancel_subscription_confirm'))
                    ->visible(fn (Subscription $record): bool => $record->status !== SubscriptionStatus::Cancelled && $record->ends_at->isFuture())
                    ->action(function (Subscription $record): void {
                        $record->update(['status' => SubscriptionStatus::Cancelled, 'ends_at' => now(), 'auto_renew' => false]);

                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
                Action::make('extend')
                    ->authorize(fn (): bool => self::allows(AdminAbility::Approve))
                    ->label(__('admin.extend'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('success')
                    ->schema([
                        TextInput::make('days')
                            ->label(__('admin.days'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30)
                            ->required(),
                    ])
                    ->action(function (Subscription $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $base = $record->ends_at->isFuture() ? $record->ends_at : now();

                            $record->update([
                                'ends_at' => $base->copy()->addDays((int) $data['days']),
                                'status' => SubscriptionStatus::Active,
                            ]);

                            Invoice::create([
                                'subscription_id' => $record->id,
                                'supplier_id' => $record->supplier_id,
                                'number' => Invoice::nextNumber(),
                                'amount_egp' => 0,
                                'vat_egp' => 0,
                                'total_egp' => 0,
                                'issued_at' => now(),
                            ]);
                        });

                        Notification::make()->success()->title(__('admin.extend_done'))->send();
                    }),
            ]);
    }

    private static function supplierSelect(): Select
    {
        return Select::make('supplier_id')
            ->label(__('admin.supplier'))
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => SupplierProfile::query()
                ->where('company_name', 'like', "%{$search}%")
                ->limit(20)
                ->pluck('company_name', 'user_id')
                ->all())
            ->getOptionLabelUsing(fn (mixed $value): ?string => SupplierProfile::query()->where('user_id', $value)->value('company_name'))
            ->required();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListSubscriptions::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Billing;
    }
}
