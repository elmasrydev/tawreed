<?php

namespace App\Filament\Resources\AdminRoles;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\AdminRoles\Pages\ListAdminRoles;
use App\Models\AdminRole;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The permission matrix. Only super admins open it, so nobody can widen their
 * own access.
 */
class AdminRoleResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = AdminRole::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name_ar';

    public static function getNavigationLabel(): string
    {
        return __('admin.admin_role_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_marketplace');
    }

    public static function getModelLabel(): string
    {
        return __('admin.admin_role_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.admin_role_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_ar')->label(__('admin.name_ar'))->required()->maxLength(120)->unique(ignoreRecord: true),
            TextInput::make('name_en')->label(__('admin.name_en'))->required()->maxLength(120)->unique(ignoreRecord: true),
            Section::make(__('admin.permissions'))
                ->description(__('admin.role_view_included_hint'))
                ->statePath('permissions')
                ->columnSpanFull()
                ->schema(array_map(
                    fn (AdminPermission $section): CheckboxList => CheckboxList::make($section->value)
                        ->label($section->label())
                        ->options(self::labels($section->abilities()))
                        ->columns(3)
                        ->bulkToggleable(),
                    AdminPermission::cases(),
                )),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('admin.admin_role_singular'))
                    ->getStateUsing(fn (AdminRole $record): string => $record->name)
                    ->searchable(['name_ar', 'name_en'])
                    ->weight('bold'),
                TextColumn::make('matrix')
                    ->label(__('admin.permissions'))
                    ->getStateUsing(fn (AdminRole $record): array => self::summary($record))
                    ->listWithLineBreaks()
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('users_count')->label(__('admin.role_holders'))->numeric()->sortable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (AdminRole $record): bool => ! $record->users()->withTrashed()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAdminRoles::route('/')];
    }

    /**
     * @param  list<AdminAbility>  $abilities
     * @return array<string, string>
     */
    private static function labels(array $abilities): array
    {
        return collect($abilities)->mapWithKeys(fn (AdminAbility $ability): array => [$ability->value => $ability->label()])->all();
    }

    /**
     * One line per section the role opens, with what it may do there.
     *
     * @return list<string>
     */
    private static function summary(AdminRole $role): array
    {
        return collect(AdminPermission::cases())
            ->filter(fn (AdminPermission $section): bool => $role->allows($section, AdminAbility::View))
            ->map(fn (AdminPermission $section): string => $section->label().': '.implode(', ', self::labels(array_filter(
                $section->abilities(),
                fn (AdminAbility $ability): bool => $role->allows($section, $ability),
            ))))
            ->values()
            ->all();
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return null;
    }
}
