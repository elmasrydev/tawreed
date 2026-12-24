<?php

namespace App\Http\Middleware;

use App\Services\VisitRecorder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts real visits to the site. Only pages a person opened count: not the
 * admin panel, crawlers, file downloads, prefetches or Livewire updates.
 */
class RecordVisit
{
    private const COOKIE = 'visitor';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function __construct(private VisitRecorder $recorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->isPageView($request, $response)) {
            return $response;
        }

        $visitorId = $request->cookie(self::COOKIE);

        if (! is_string($visitorId) || ! Str::isUuid($visitorId)) {
            $visitorId = (string) Str::uuid();
            Cookie::queue(self::COOKIE, $visitorId, self::COOKIE_MINUTES);
        }

        rescue(fn () => $this->recorder->record($visitorId));

        return $response;
    }

    private function isPageView(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')
            && ! $request->is('admin', 'admin/*', 'livewire*', 'up')
            && ! $request->ajax()
            && ! in_array('prefetch', [$request->header('Purpose'), $request->header('Sec-Purpose')], true)
            && ! $request->user()?->isAdmin()
            && ! $this->isCrawler((string) $request->userAgent());
    }

    private function isCrawler(string $userAgent): bool
    {
        return $userAgent === ''
            || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless|facebookexternalhit|lighthouse/i', $userAgent) === 1;
    }
}
