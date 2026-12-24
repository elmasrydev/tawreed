<?php

namespace App\Filament\Resources\Banners;

use App\Enums\AdminPermission;
use App\Filament\Concerns\RequiresAdminPermission;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
 * Slides of the landing page carousel. Dragging rows sets their order.
 */
class BannerResource extends Resource
{
    use RequiresAdminPermission;

    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 61;

    public static function getNavigationLabel(): string
    {
        return __('admin.banner_plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('testimonials.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('admin.banner_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.banner_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            FileUpload::make('image_path')
                ->label(__('admin.banner_image'))
                ->helperText(__('admin.banner_image_hint'))
                ->image()
                ->disk(Banner::IMAGE_DISK)
                ->directory('banners')
                ->visibility('public')
                ->maxSize(4096)
                ->required()
                ->columnSpanFull(),
            TextInput::make('title_ar')->label(__('admin.title_ar'))->maxLength(160),
            TextInput::make('title_en')->label(__('admin.title_en'))->maxLength(160),
            Textarea::make('body_ar')->label(__('admin.body_ar'))->rows(2)->maxLength(300),
            Textarea::make('body_en')->label(__('admin.body_en'))->rows(2)->maxLength(300),
            TextInput::make('button_label_ar')->label(__('admin.button_label_ar'))->maxLength(60),
            TextInput::make('button_label_en')->label(__('admin.button_label_en'))->maxLength(60),
            TextInput::make('button_url')
                ->label(__('admin.button_url'))
                ->helperText(__('admin.button_url_hint'))
                ->regex('/^(\/(?!\/)|#|https?:\/\/)/')
                ->maxLength(500)
                ->columnSpanFull(),
            DateTimePicker::make('starts_at')->label(__('admin.show_from'))->seconds(false),
            DateTimePicker::make('ends_at')->label(__('admin.show_until'))->seconds(false)->after('starts_at'),
            Toggle::make('is_active')->label(__('admin.visible'))->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('image_path')->label(__('admin.banner_image'))->disk(Banner::IMAGE_DISK)->imageHeight(48),
                TextColumn::make('title_ar')
                    ->label(__('admin.title'))
                    ->getStateUsing(fn (Banner $record): ?string => $record->localized('title'))
                    ->placeholder('—')
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('button_url')->label(__('admin.button_url'))->placeholder('—')->limit(40)->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('ends_at')->label(__('admin.show_until'))->dateTime()->placeholder('—'),
                ToggleColumn::make('is_active')->label(__('admin.visible')),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading(__('admin.banner_empty'))
            ->emptyStateDescription(__('admin.section_hidden_while_empty'));
    }

    public static function getPages(): array
    {
        return ['index' => ListBanners::route('/')];
    }

    protected static function adminPermission(): ?AdminPermission
    {
        return AdminPermission::Content;
    }
}
