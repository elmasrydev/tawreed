<?php

namespace App\Services;

use App\Models\SiteVisit;
use Illuminate\Support\Collection;

class VisitRecorder
{
    /**
     * A visitor who comes back after this long starts a new visit.
     */
    private const GAP_MINUTES = 30;

    public function record(string $visitorId): void
    {
        $visit = SiteVisit::query()
            ->where('visitor_id', $visitorId)
            ->where('last_activity_at', '>=', now()->subMinutes(self::GAP_MINUTES))
            ->latest('last_activity_at')
            ->first();

        if ($visit) {
            $visit->increment('page_views', 1, ['last_activity_at' => now()]);

            return;
        }

        SiteVisit::create([
            'visitor_id' => $visitorId,
            'page_views' => 1,
            'started_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    /**
     * Visits, distinct visitors and page views per day or per month, newest
     * first. Periods nobody visited in are left out.
     *
     * @param  'day'|'month'  $by
     * @return Collection<int, array{period: string, visits: int, visitors: int, page_views: int}>
     */
    public function report(string $by, int $periods): Collection
    {
        [$format, $since] = $by === 'month'
            ? ['%Y-%m', now()->startOfMonth()->subMonths($periods - 1)]
            : ['%Y-%m-%d', now()->startOfDay()->subDays($periods - 1)];

        return SiteVisit::query()
            ->where('started_at', '>=', $since)
            ->selectRaw('DATE_FORMAT(started_at, ?) as period, COUNT(*) as visits, COUNT(DISTINCT visitor_id) as visitors, SUM(page_views) as page_views', [$format])
            ->groupBy('period')
            ->orderByDesc('period')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'period' => $row->period,
                'visits' => (int) $row->visits,
                'visitors' => (int) $row->visitors,
                'page_views' => (int) $row->page_views,
            ]);
    }
}
