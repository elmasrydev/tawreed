<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Tender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TenderController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();

        $tenders = Tender::query()
            ->open()
            ->with(['category', 'governorate'])
            ->when($term, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('number', 'like', "%{$term}%")
                ->orWhere('title_ar', 'like', "%{$term}%")
                ->orWhere('title_en', 'like', "%{$term}%")
                ->orWhere('entity_ar', 'like', "%{$term}%")
                ->orWhere('entity_en', 'like', "%{$term}%")))
            ->when($request->string('category')->toString(), fn (Builder $query, string $slug) => $query
                ->whereHas('category', fn (Builder $category) => $category->where('slug', $slug)))
            ->when($request->string('governorate')->toString(), fn (Builder $query, string $slug) => $query
                ->whereHas('governorate', fn (Builder $governorate) => $governorate->where('slug', $slug)))
            ->orderBy('deadline_at')
            ->paginate(12)
            ->withQueryString();

        return view('tenders.index', [
            'tenders' => $tenders,
            'term' => $term,
            'categories' => Category::query()->main()->get(),
            'governorates' => Governorate::query()->orderBy('sort')->get(),
        ]);
    }

    /**
     * A closed tender keeps its page, without the apply button.
     */
    public function show(Request $request, Tender $tender): View
    {
        abort_unless($tender->is_published, 404);

        return view('tenders.show', [
            'tender' => $tender->load(['category', 'governorate', 'media']),
            'application' => $request->user()?->tenderApplications()->where('tender_id', $tender->id)->first(),
        ]);
    }

    public function booklet(Tender $tender): Media
    {
        abort_unless($tender->is_published && $tender->hasMedia('booklet'), 404);

        return $tender->getFirstMedia('booklet');
    }
}
