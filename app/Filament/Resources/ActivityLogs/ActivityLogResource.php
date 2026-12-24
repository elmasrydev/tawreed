<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * What admins did and when. Read-only, and for super admins alone.
 */
class ActivityLogResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 70;

    public static function getNavigationLabel(): string
    {
        return __('admin.activity_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.group_moderation');
    }

    public static function getModelLabel(): string
    {
        return __('admin.activity_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.activity_plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('admin_name')->label(__('admin.activity_admin')),
            TextEntry::make('created_at')->label(__('admin.activity_when'))->dateTime(),
            TextEntry::make('ip_address')->label(__('admin.activity_ip'))->placeholder('—'),
            TextEntry::make('subject_label')->label(__('admin.activity_subject'))->placeholder('—'),
            TextEntry::make('changes')
                ->label(__('admin.activity_changes'))
                ->state(fn (ActivityLog $record): array => collect($record->changes ?? [])
                    ->map(fn (array $change, string $field): string => sprintf('%s: %s → %s', $field, self::display($change[0]), self::display($change[1])))
                    ->values()
                    ->all())
                ->listWithLineBreaks()
                ->placeholder('—')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('admin.activity_when'))->dateTime(),
                TextColumn::make('admin_name')->label(__('admin.activity_admin'))->searchable()->weight('bold'),
                TextColumn::make('event')
                    ->label(__('admin.activity_event'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.activity_event_{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        'updated' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label(__('admin.activity_subject'))
                    ->formatStateUsing(fn (string $state): string => __("admin.activity_model_{$state}"))
                    ->description(fn (ActivityLog $record): ?string => $record->subject_label)
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label(__('admin.activity_event'))
                    ->options(fn (): array => collect(['created', 'updated', 'deleted', 'login', 'logout'])
                        ->mapWithKeys(fn (string $event): array => [$event => __("admin.activity_event_{$event}")])->all()),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    private static function display(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return null;
    }
}
