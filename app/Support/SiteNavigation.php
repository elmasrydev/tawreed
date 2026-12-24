<?php

namespace App\Support;

use App\Models\Initiative;
use App\Models\Product;
use App\Models\Tender;

/**
 * The links in the public site's header. Sections with nothing in them yet
 * are left out.
 */
class SiteNavigation
{
    /**
     * @return array<string, string> Label keyed by URL.
     */
    public static function links(): array
    {
        $links = [];

        if (Product::query()->published()->exists()) {
            $links[route('products.index')] = __('landing.nav_products');
        }

        if (Tender::query()->open()->exists()) {
            $links[route('tenders.index')] = __('landing.nav_tenders');
        }

        $links[route('governorates.index')] = __('landing.nav_governorates');

        if (Initiative::query()->published()->exists()) {
            $links[route('initiatives.index')] = __('landing.nav_initiatives');
        }

        $links[route('splash').'#how'] = __('landing.nav_how');
        $links[route('splash').'#contact'] = __('landing.nav_contact');

        return $links;
    }
}
