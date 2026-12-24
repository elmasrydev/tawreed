<?php

namespace App\Filament\Pages;

use App\Enums\AdminPermission;
use App\Models\SiteVisit;
use App\Services\VisitRecorder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Site visits by day or month, keeping all visits apart from the distinct
 * people who made them.
 */
class VisitReport extends Page implements HasTable
{
    use InteractsWithTable;

    private const PERIODS = ['day' => 30, 'month' => 12];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    #[Url]
    public string $by = 'day';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminPermission(AdminPermission::Reports);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.visits');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.visits');
    }

    public function getSubheading(): ?string
    {
        return __('admin.visits_totals', [
            'visits' => number_format(SiteVisit::query()->count()),
            'visitors' => number_format(SiteVisit::query()->distinct()->count('visitor_id')),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): Collection => $this->rows())
            ->columns([
                TextColumn::make('period')->label(fn (): string => $this->period() === 'month' ? __('admin.month') : __('admin.day'))->weight('bold'),
                TextColumn::make('visits')->label(__('admin.visits_total'))->numeric(),
                TextColumn::make('visitors')->label(__('admin.visitors_unique'))->numeric(),
                TextColumn::make('page_views')->label(__('admin.page_views'))->numeric(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('admin.visits_empty'));
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return collect(array_keys(self::PERIODS))
            ->map(fn (string $by): Action => Action::make($by)
                ->label(__("admin.visits_by_{$by}"))
                ->color(fn (): string => $this->period() === $by ? 'primary' : 'gray')
                ->action(function () use ($by): void {
                    $this->by = $by;
                    $this->flushCachedTableRecords();
                }))
            ->all();
    }

    private function period(): string
    {
        return $this->by === 'month' ? 'month' : 'day';
    }

    /**
     * @return Collection<string, array{period: string, visits: int, visitors: int, page_views: int}>
     */
    private function rows(): Collection
    {
        $by = $this->period();

        return app(VisitRecorder::class)->report($by, self::PERIODS[$by])->keyBy('period');
    }
}
