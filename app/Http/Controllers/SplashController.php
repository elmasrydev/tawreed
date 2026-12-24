<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Initiative;
use App\Models\Partnership;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\Tender;
use App\Models\Testimonial;
use App\Services\MarketplaceStats;
use App\ViewModels\AnonymousRfq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SplashController extends Controller
{
    /**
     * Categories shown before "view all"; the busiest ones come first.
     */
    public const VISIBLE_CATEGORIES = 8;

    /**
     * Categories listed in the nav menu before "All categories".
     */
    public const MENU_CATEGORIES = 5;

    /**
     * Open requests listed under the hero; fills six rows of two.
     */
    public const RECENT_RFQS = 12;

    /**
     * Discounted products in the "latest offers" strip.
     */
    public const OFFERS = 12;

    public const TENDERS = 4;

    public const INITIATIVES = 3;

    /**
     * The public landing page, or straight to your own area when already
     * signed in. Every number and list on it comes from the database; a
     * section with no data behind it is hidden.
     */
    public function __invoke(Request $request, MarketplaceStats $stats): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return redirect()->route($user->role->homeRoute());
        }

        $plans = Plan::query()->active()->get();

        $recentRfqs = Rfq::query()
            ->publiclyListed()
            ->with(AnonymousRfq::RELATIONS)
            ->latest('published_at')
            ->latest('id')
            ->limit(self::RECENT_RFQS)
            ->get();

        $latestRfq = $recentRfqs->first();

        $categories = Category::query()->main()->busiestFirst()->get();

        return view('splash', [
            'banners' => Banner::query()->live()->get(),
            'stats' => $stats->totals(),
            'partnerships' => Partnership::query()
                ->current()
                ->with(['user.supplierProfile.media', 'user.buyerProfile'])
                ->get(),
            'offers' => Product::query()
                ->published()
                ->discounted()
                ->with(['supplierProfile', 'category', 'unit', 'media'])
                ->orderBy('discount_ends_at')
                ->latest('id')
                ->limit(self::OFFERS)
                ->get(),
            'governorates' => Governorate::query()->orderBy('sort')->get(),
            'governorateStats' => $stats->byGovernorate(),
            'tenders' => Tender::query()
                ->open()
                ->with(['category', 'governorate'])
                ->orderBy('deadline_at')
                ->limit(self::TENDERS)
                ->get(),
            'initiatives' => Initiative::query()->published()->limit(self::INITIATIVES)->get(),
            'plans' => $plans,
            'featuredRfq' => $latestRfq ? AnonymousRfq::make($latestRfq) : null,
            'featuredRfqDeadline' => $latestRfq?->quote_deadline,
            'categories' => $categories,
            'menuCategories' => $categories->take(self::MENU_CATEGORIES),
            'recentRfqs' => $recentRfqs->map(fn (Rfq $rfq): AnonymousRfq => AnonymousRfq::make($rfq)),
            'visibleCategories' => self::VISIBLE_CATEGORIES,
            'testimonials' => Testimonial::query()->published()->limit(3)->get(),
        ]);
    }
}
