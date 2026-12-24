<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const RELATED_LIMIT = 4;

    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();
        $category = $request->filled('category')
            ? Category::query()->where('is_active', true)->where('slug', $request->string('category'))->first()
            : null;
        $onlyOffers = $request->boolean('offers');

        $products = Product::query()
            ->published()
            ->with(['supplierProfile', 'category', 'unit', 'media'])
            ->when($term, fn (Builder $query) => $query->search($term))
            ->when($category, fn (Builder $query) => $query->where('category_id', $category->id))
            ->when($onlyOffers, fn (Builder $query) => $query->discounted()->orderBy('discount_ends_at'))
            ->latest()
            ->latest('id')
            ->paginate(16)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'term' => $term,
            'category' => $category,
            'onlyOffers' => $onlyOffers,
            'categories' => Category::query()->main()->get(),
        ]);
    }

    /**
     * A supplier may open their own product before it is public.
     */
    public function show(Request $request, Product $product): View
    {
        abort_unless($product->isPubliclyVisible() || $request->user()?->can('manage', $product), 404);

        $product->load(['supplierProfile.governorate', 'supplierProfile.media', 'category', 'unit', 'media']);

        return view('products.show', [
            'product' => $product,
            'related' => Product::query()
                ->published()
                ->where('supplier_profile_id', $product->supplier_profile_id)
                ->whereKeyNot($product->id)
                ->with(['supplierProfile', 'category', 'unit', 'media'])
                ->latest()
                ->limit(self::RELATED_LIMIT)
                ->get(),
        ]);
    }
}
