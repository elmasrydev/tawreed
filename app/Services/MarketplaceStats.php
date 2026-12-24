<?php

namespace App\Services;

use App\Enums\CompanyType;
use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\BuyerProfile;
use App\Models\Governorate;
use App\Models\Partnership;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\SiteVisit;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The public headline numbers, all counted from the database and cached for a
 * minute so a busy landing page does not recount on every request.
 */
class MarketplaceStats
{
    private const CACHE_SECONDS = 60;

    /**
     * @return array{suppliers: int, factories: int, buyers: int, partners: int, products: int, rfqs: int, visits: int, visitors: int}
     */
    public function totals(): array
    {
        return Cache::remember('marketplace-stats.totals', self::CACHE_SECONDS, fn (): array => [
            'suppliers' => SupplierProfile::query()->listed()->where('company_type', CompanyType::Supplier)->count(),
            'factories' => SupplierProfile::query()->listed()->where('company_type', CompanyType::Factory)->count(),
            'buyers' => User::query()->role(UserRole::Buyer)->active()->count(),
            'partners' => Partnership::query()->current()->count(),
            'products' => Product::query()->published()->count(),
            'rfqs' => Rfq::query()->whereNotIn('status', [RfqStatus::Draft, RfqStatus::Removed])->count(),
            'visits' => SiteVisit::query()->count(),
            'visitors' => SiteVisit::query()->distinct()->count('visitor_id'),
        ]);
    }

    /**
     * What each governorate holds, keyed by governorate id.
     *
     * @return Collection<int, array{suppliers: int, factories: int, buyers: int, rfqs: int}>
     */
    public function byGovernorate(): Collection
    {
        return collect(Cache::remember('marketplace-stats.governorates', self::CACHE_SECONDS, function (): array {
            $companies = $this->companiesByGovernorate();
            $buyers = BuyerProfile::query()
                ->whereHas('user', fn ($user) => $user->active())
                ->groupBy('governorate_id')
                ->selectRaw('governorate_id, count(*) as total')
                ->pluck('total', 'governorate_id');
            $rfqs = Rfq::query()
                ->publiclyListed()
                ->groupBy('governorate_id')
                ->selectRaw('governorate_id, count(*) as total')
                ->pluck('total', 'governorate_id');

            return Governorate::query()->pluck('id')->mapWithKeys(fn (int $id): array => [$id => [
                'suppliers' => $companies[$id][CompanyType::Supplier->value] ?? 0,
                'factories' => $companies[$id][CompanyType::Factory->value] ?? 0,
                'buyers' => (int) ($buyers[$id] ?? 0),
                'rfqs' => (int) ($rfqs[$id] ?? 0),
            ]])->all();
        }));
    }

    /**
     * Follows SupplierProfile::inGovernorate(): by base, or by coverage for
     * companies that have not given one.
     *
     * @return array<int, array<string, int>>
     */
    private function companiesByGovernorate(): array
    {
        $based = SupplierProfile::query()
            ->listed()
            ->whereNotNull('governorate_id')
            ->select(['governorate_id', 'company_type'])
            ->toBase();

        $covering = SupplierProfile::query()
            ->listed()
            ->whereNull('supplier_profiles.governorate_id')
            ->join('supplier_governorate', 'supplier_governorate.supplier_profile_id', '=', 'supplier_profiles.id')
            ->select(['supplier_governorate.governorate_id', 'supplier_profiles.company_type'])
            ->toBase();

        $counts = [];

        DB::query()
            ->fromSub($based->unionAll($covering), 'companies')
            ->selectRaw('governorate_id, company_type, count(*) as total')
            ->groupBy('governorate_id', 'company_type')
            ->get()
            ->each(function (object $row) use (&$counts): void {
                $counts[(int) $row->governorate_id][$row->company_type] = (int) $row->total;
            });

        return $counts;
    }
}
