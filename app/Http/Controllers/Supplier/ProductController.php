<?php

namespace App\Http\Controllers\Supplier;

use App\Actions\Supplier\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $request->user()->supplierProfile;

        return view('supplier.products.index', [
            'profile' => $profile,
            'products' => $profile->products()->with(['category', 'unit', 'media'])->latest()->latest('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(ProductRequest $request, SaveProduct $saveProduct): RedirectResponse
    {
        $saveProduct->handle(
            $request->user()->supplierProfile,
            Arr::except($request->validated(), ['images', 'remove_images']),
            $request->file('images', []),
        );

        return redirect()->route('supplier.products.index')->with('status', __('marketplace.product_saved'));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('manage', $product);

        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $saveProduct): RedirectResponse
    {
        Gate::authorize('manage', $product);

        $saveProduct->handle(
            $product->supplierProfile,
            Arr::except($request->validated(), ['images', 'remove_images']),
            $request->file('images', []),
            $request->validated('remove_images', []),
            $product,
        );

        return redirect()->route('supplier.products.index')->with('status', __('marketplace.product_saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('manage', $product);

        $product->delete();

        return redirect()->route('supplier.products.index')->with('status', __('marketplace.product_deleted'));
    }

    private function form(?Product $product): View
    {
        return view('supplier.products.form', [
            'product' => $product,
            'categories' => Category::query()->main()->get(),
            'units' => Unit::query()->orderBy('sort')->get(),
        ]);
    }
}
