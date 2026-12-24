<?php

namespace App\Filament\Resources\Partnerships;

use App\Enums\AdminPermission;
use App\Enums\UserRole;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Partnerships\Pages\ListPartnerships;
use App\Models\Partnership;
use App\Models\User;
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
use Illuminate\Database\Eloquent\Builder;

/**
 * The partners in the landing page strip: which companies, for how long and
 * in what order. A supplier or buyer partner follows from the account.
 */
class PartnershipResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Partnership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 62;

    public static function getNavigationLabel(): string
    {
        return __('admin.partnership_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('testimonials.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('admin.partnership_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.partnership_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('user_id')
                ->label(__('ui.company_name'))
                ->helperText(__('admin.partner_company_hint'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => self::searchCompanies($search))
                ->getOptionLabelUsing(fn (mixed $value): ?string => self::companyLabel(User::with(['supplierProfile', 'buyerProfile'])->find($value)))
                ->unique(ignoreRecord: true)
                ->disabledOn('edit')
                ->required()
                ->columnSpanFull(),
            DatePicker::make('starts_on')->label(__('admin.starts_at'))->default(now())->required(),
            DatePicker::make('ends_on')->label(__('admin.ends_at'))->helperText(__('admin.partner_ends_hint'))->afterOrEqual('starts_on'),
            TextInput::make('priority')
                ->label(__('admin.priority'))
                ->helperText(__('admin.priority_hint'))
                ->integer()
                ->minValue(0)
                ->maxValue(9999)
                ->default(0)
                ->required(),
            Toggle::make('is_active')->label(__('admin.visible'))->default(true),
            FileUpload::make('logo_path')
                ->label(__('marketplace.logo'))
                ->helperText(__('admin.partner_logo_hint'))
                ->image()
                ->disk(Partnership::LOGO_DISK)
                ->directory('partners')
                ->visibility('public')
                ->maxSize(2048)
                ->columnSpanFull(),
            Textarea::make('description_ar')->label(__('admin.description_ar'))->rows(3)->maxLength(2000),
            Textarea::make('description_en')->label(__('admin.description_en'))->rows(3)->maxLength(2000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user.supplierProfile.media', 'user.buyerProfile']))
            ->defaultSort('priority', 'desc')
            ->columns([
                ImageColumn::make('logo')
                    ->label(__('marketplace.logo'))
                    ->state(fn (Partnership $record): ?string => $record->logoUrl())
                    ->imageHeight(36),
                TextColumn::make('company')
                    ->label(__('ui.company_name'))
                    ->getStateUsing(fn (Partnership $record): string => $record->companyName())
                    ->weight('bold'),
                TextColumn::make('user.role')
                    ->label(__('admin.partner_type'))
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label()),
                TextColumn::make('starts_on')->label(__('admin.starts_at'))->date()->sortable(),
                TextColumn::make('ends_on')->label(__('admin.ends_at'))->date()->placeholder('—')->sortable(),
                TextColumn::make('priority')->label(__('admin.priority'))->numeric()->sortable(),
                ToggleColumn::make('is_active')->label(__('admin.visible')),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading(__('admin.partnership_empty'))
            ->emptyStateDescription(__('admin.section_hidden_while_empty'));
    }

    /**
     * Verified suppliers and active buyers that are not partners yet.
     *
     * @return array<int, string>
     */
    private static function searchCompanies(string $search): array
    {
        return User::query()
            ->active()
            ->whereDoesntHave('partnership')
            ->where(fn (Builder $query) => $query
                ->whereHas('supplierProfile', fn (Builder $profile) => $profile->listed()->where('company_name', 'like', "%{$search}%"))
                ->orWhereHas('buyerProfile', fn (Builder $profile) => $profile->where('company_name', 'like', "%{$search}%")))
            ->with(['supplierProfile', 'buyerProfile'])
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => self::companyLabel($user)])
            ->all();
    }

    private static function companyLabel(?User $user): ?string
    {
        $name = $user?->supplierProfile?->company_name ?? $user?->buyerProfile?->company_name;

        return $name === null ? null : "{$name} ({$user->role->label()})";
    }

    public static function getPages(): array
    {
        return ['index' => ListPartnerships::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Content;
    }
}
