<?php

namespace App\Http\Controllers;

use App\Enums\CompanyType;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\IndustrialZone;
use App\Models\SupplierProfile;
use App\Services\MarketplaceStats;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GovernorateController extends Controller
{
    /**
     * The map of all governorates, with a company search across the country.
     */
    public function index(Request $request, MarketplaceStats $stats): View
    {
        return view('governorates.index', [
            'governorates' => Governorate::query()->orderBy('sort')->get(),
            'stats' => $stats->byGovernorate(),
            ...$this->directory($request),
        ]);
    }

    /**
     * Buyers are only ever counted here: who they are stays private.
     */
    public function show(Request $request, Governorate $governorate, MarketplaceStats $stats): View
    {
        return view('governorates.show', [
            'governorate' => $governorate,
            'counts' => $stats->byGovernorate()->get($governorate->id),
            ...$this->directory($request, $governorate),
        ]);
    }

    /**
     * @return array{companies: LengthAwarePaginator<int, SupplierProfile>, categories: mixed, zones: mixed, filters: array<string, mixed>}
     */
    private function directory(Request $request, ?Governorate $governorate = null): array
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'category' => $request->string('category')->toString(),
            'zone' => $request->string('zone')->toString(),
            'type' => CompanyType::tryFrom($request->string('type')->toString()),
        ];

        $companies = SupplierProfile::query()
            ->listed()
            ->with(['governorate', 'industrialZone', 'categories', 'media'])
            ->withCount(['products' => fn (Builder $products) => $products->published()])
            ->when($governorate, fn (Builder $query) => $query->inGovernorate($governorate))
            ->when($filters['q'], fn (Builder $query, string $term) => $query->where('company_name', 'like', "%{$term}%"))
            ->when($filters['category'], fn (Builder $query, string $slug) => $query
                ->whereHas('categories', fn (Builder $category) => $category
                    ->where('slug', $slug)
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('slug', $slug))))
            ->when($filters['zone'], fn (Builder $query, string $slug) => $query
                ->whereHas('industrialZone', fn (Builder $zone) => $zone->where('slug', $slug)))
            ->when($filters['type'], fn (Builder $query, CompanyType $type) => $query->where('company_type', $type))
            ->orderByDesc('rating_avg')
            ->orderBy('company_name')
            ->paginate(12)
            ->withQueryString();

        return [
            'companies' => $companies,
            'categories' => Category::query()->main()->get(),
            'zones' => IndustrialZone::query()
                ->active()
                ->with('governorate')
                ->when($governorate, fn (Builder $query) => $query->where('governorate_id', $governorate->id))
                ->get(),
            'filters' => $filters,
        ];
    }
}
