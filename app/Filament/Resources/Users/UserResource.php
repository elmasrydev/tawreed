<?php

namespace App\Filament\Resources\Users;

use App\Actions\Admin\DecideSupplierVerification;
use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\SupplierProfiles\Schemas\SupplierProfileFields;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\AdminRole;
use App\Models\BusinessType;
use App\Models\Governorate;
use App\Models\User;
use App\Rules\DiffersFromLinkedAccountPasswords;
use App\Rules\EgyptianMobile;
use App\Rules\StrongAdminPassword;
use App\Rules\UniqueContactForRole;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('admin.users');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_marketplace');
    }

    public static function getModelLabel(): string
    {
        return __('admin.user');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.account'))->columns(2)->schema([
                TextInput::make('name')->label(__('admin.full_name'))->required()->maxLength(120),
                TextInput::make('email')
                    ->label(__('ui.email'))
                    ->email()
                    ->required()
                    ->maxLength(180)
                    ->rules(fn (Get $get, ?User $record): array => [
                        new UniqueContactForRole('email', self::roleOf($get, $record), $record?->getKey()),
                    ]),
                TextInput::make('phone')
                    ->label(__('ui.phone'))
                    ->required()
                    ->tel()
                    ->rules(fn (Get $get, ?User $record): array => [
                        new EgyptianMobile,
                        new UniqueContactForRole('phone', self::roleOf($get, $record), $record?->getKey()),
                    ]),
                TextInput::make('password')
                    ->label(__('ui.password'))
                    ->password()
                    ->revealable()
                    ->rules(fn (Get $get, ?User $record): array => self::roleOf($get, $record) === UserRole::Admin
                        ? StrongAdminPassword::rules($get('email'), $get('name'))
                        : [Password::defaults()])
                    ->rule(fn (Get $get, ?User $record): DiffersFromLinkedAccountPasswords => new DiffersFromLinkedAccountPasswords(
                        $get('email'),
                        $get('phone'),
                        $record?->getKey(),
                    ))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (Get $get, ?User $record, string $operation): ?string => collect([
                        $operation === 'edit' ? __('admin.password_keep_hint') : null,
                        self::roleOf($get, $record) === UserRole::Admin ? __('auth_ui.admin_password_hint') : null,
                    ])->filter()->implode(' ') ?: null),
                Select::make('role')
                    ->label(__('admin.role'))
                    ->options(fn (): array => self::enumOptions(array_filter(
                        UserRole::cases(),
                        fn (UserRole $case): bool => $case !== UserRole::Admin || auth()->user()->isSuperAdmin(),
                    )))
                    ->default(fn (): string => UserRole::tryFrom((string) request()->query('role'))?->value ?? UserRole::Buyer->value)
                    ->required()
                    ->live()
                    ->visibleOn('create'),
                Select::make('status')
                    ->label(__('ui.account_status'))
                    ->options(fn (): array => self::enumOptions(UserStatus::cases()))
                    ->default(UserStatus::Active->value)
                    ->required()
                    ->disabled(fn (?User $record): bool => ! self::canChangeStatus($record))
                    ->dehydrated(fn (?User $record): bool => self::canChangeStatus($record)),
            ]),

            // Nobody edits their own access, so a super admin always remains.
            Section::make(__('admin.admin_access'))
                ->visible(fn (Get $get, ?User $record): bool => self::roleOf($get, $record) === UserRole::Admin
                    && ! ($record?->is(auth()->user()) ?? false))
                ->schema([
                    Toggle::make('is_super_admin')
                        ->label(__('admin.super_admin'))
                        ->helperText(__('admin.super_admin_hint'))
                        ->live(),
                    Select::make('admin_role_id')
                        ->label(__('admin.admin_role_singular'))
                        ->helperText(__('admin.admin_role_hint'))
                        ->options(fn (): array => AdminRole::query()->orderBy('id')->get()->pluck('name', 'id')->all())
                        ->required()
                        ->hidden(fn (Get $get): bool => (bool) $get('is_super_admin')),
                ]),
            Section::make(__('admin.buyer_company'))
                ->statePath('buyer')
                ->columns(2)
                ->visible(fn (Get $get, ?User $record): bool => self::roleOf($get, $record) === UserRole::Buyer)
                ->schema([
                    TextInput::make('company_name')->label(__('ui.company_name'))->required()->maxLength(180),
                    TextInput::make('job_title')->label(__('ui.job_title'))->maxLength(120),
                    Select::make('business_type_id')
                        ->label(__('ui.biz_type'))
                        ->options(fn (): array => BusinessType::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('governorate_id')
                        ->label(__('ui.governorate'))
                        ->options(fn (): array => Governorate::query()->orderBy('sort')->get()->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('company_address')->label(__('ui.company_address'))->maxLength(255)->columnSpanFull(),
                    TextInput::make('commercial_reg_no')->label(__('ui.commercial_reg'))->maxLength(60),
                    TextInput::make('tax_card_no')->label(__('ui.tax_card'))->maxLength(60),
                ]),

            Section::make(__('admin.company'))
                ->statePath('supplier')
                ->columns(2)
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create'
                    && self::roleOf($get, null) === UserRole::Supplier)
                ->schema([
                    ...SupplierProfileFields::make(),
                    // A new supplier has no accepted documents yet, so they are
                    // verified later from the supplier page.
                    Select::make('verification_status')
                        ->label(__('admin.verification'))
                        ->options(fn (): array => self::enumOptions(array_filter(
                            VerificationStatus::cases(),
                            fn (VerificationStatus $case): bool => $case !== VerificationStatus::Verified,
                        )))
                        ->default(VerificationStatus::Pending->value)
                        ->required(),
                ]),
        ]);
    }

    /**
     * @param  array<int, UserRole|UserStatus|VerificationStatus>  $cases
     * @return array<string, string>
     */
    private static function enumOptions(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn ($case): array => [$case->value => $case->label()])->all();
    }

    /**
     * The role is chosen while creating and fixed afterwards.
     */
    private static function roleOf(Get $get, ?User $record): ?UserRole
    {
        return $record?->role ?? UserRole::tryFrom((string) $get('role'));
    }

    /**
     * Nobody changes their own status, and a supplier's status belongs to the
     * admins who may approve suppliers.
     */
    private static function canChangeStatus(?User $record): bool
    {
        return match (true) {
            $record === null => true,
            $record->is(auth()->user()) => false,
            $record->isSupplier() => SupplierProfileResource::allows(AdminAbility::Approve),
            default => true,
        };
    }

    /**
     * Admin accounts are managed by super admins only.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->unless(auth()->user()?->isSuperAdmin(), fn (Builder $query) => $query->where('role', '!=', UserRole::Admin));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['adminRole', 'buyerProfile.businessType', 'buyerProfile.governorate', 'supplierProfile']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('ui.manager_name'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('company')
                    ->label(__('ui.company_name'))
                    ->getStateUsing(fn (User $record): ?string => $record->buyerProfile?->company_name
                        ?? $record->supplierProfile?->company_name)
                    ->searchable(query: fn ($query, string $search) => $query
                        ->orWhereHas('buyerProfile', fn ($q) => $q->where('company_name', 'like', "%{$search}%"))
                        ->orWhereHas('supplierProfile', fn ($q) => $q->where('company_name', 'like', "%{$search}%")))
                    ->placeholder('—'),
                TextColumn::make('phone')->label(__('ui.phone'))->searchable(),
                TextColumn::make('email')->label(__('ui.email'))->searchable()->toggleable(),
                TextColumn::make('commercial_reg')
                    ->label(__('ui.commercial_reg'))
                    ->getStateUsing(fn (User $record): ?string => $record->buyerProfile?->commercial_reg_no
                        ?? $record->supplierProfile?->commercial_reg_no)
                    ->searchable(query: fn ($query, string $search) => $query
                        ->orWhereHas('supplierProfile', fn ($q) => $q->where('commercial_reg_no', 'like', "%{$search}%")))
                    ->placeholder('—'),
                TextColumn::make('role')
                    ->label(__('admin.role'))
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->description(fn (User $record): ?string => match (true) {
                        ! $record->isAdmin() => null,
                        $record->is_super_admin => __('admin.super_admin'),
                        default => $record->adminRole?->name ?? __('admin.no_admin_role'),
                    }),
                TextColumn::make('linked_account')
                    ->label(__('admin.linked_account'))
                    ->badge()
                    ->color('gray')
                    ->getStateUsing(fn (User $record): ?string => $record->isAdmin()
                        ? null
                        : $record->linkedAccounts()->map(fn (User $linked): string => $linked->role->label())->implode(', '))
                    ->tooltip(__('admin.linked_account_hint'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('ui.account_status'))
                    ->badge()
                    ->formatStateUsing(fn (UserStatus $state): string => $state->label())
                    ->color(fn (UserStatus $state): string => $state === UserStatus::Active ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.user'))
                    ->options(fn (): array => collect(UserRole::cases())
                        ->mapWithKeys(fn (UserRole $case): array => [$case->value => $case->label()])->all()),
                SelectFilter::make('status')
                    ->label(__('ui.account_status'))
                    ->options(fn (): array => collect(UserStatus::cases())
                        ->mapWithKeys(fn (UserStatus $case): array => [$case->value => $case->label()])->all()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resetTwoFactor')
                    ->label(__('admin.reset_two_factor'))
                    ->icon(Heroicon::OutlinedKey)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.reset_two_factor_confirm'))
                    ->visible(fn (User $record): bool => $record->isAdmin()
                        && auth()->user()->isSuperAdmin()
                        && $record->getAppAuthenticationSecret() !== null)
                    ->action(function (User $record): void {
                        $record->saveAppAuthenticationSecret(null);
                        $record->saveAppAuthenticationRecoveryCodes(null);

                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
                Action::make('toggleSuspension')
                    ->label(fn (User $record): string => $record->isSuspended() ? __('admin.unsuspend') : __('admin.suspend'))
                    ->icon(fn (User $record): BackedEnum => $record->isSuspended()
                        ? Heroicon::OutlinedPlayCircle
                        : Heroicon::OutlinedPauseCircle)
                    ->color(fn (User $record): string => $record->isSuspended() ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->authorize(fn (User $record): bool => $record->supplierProfile
                        ? SupplierProfileResource::allows(AdminAbility::Approve)
                        : self::allows(AdminAbility::Edit))
                    ->hidden(fn (User $record): bool => $record->isAdmin())
                    ->action(function (User $record): void {
                        $suspended = $record->isSuspended();

                        // A supplier's suspension is a verification decision, so
                        // their profile and account stay in step.
                        if ($record->supplierProfile) {
                            app(DecideSupplierVerification::class)->handle(
                                $record->supplierProfile,
                                $suspended ? $record->supplierProfile->statusAfterReactivation() : VerificationStatus::Suspended,
                                auth()->user(),
                            );
                        } else {
                            $record->update([
                                'status' => $suspended ? UserStatus::Active : UserStatus::Suspended,
                            ]);
                        }

                        Notification::make()
                            ->success()
                            ->title($suspended ? __('admin.unsuspend_done') : __('admin.suspend_done'))
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Users;
    }
}
