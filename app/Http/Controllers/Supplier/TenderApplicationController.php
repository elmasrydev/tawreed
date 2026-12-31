<?php

namespace App\Http\Controllers\Supplier;

use App\Actions\Supplier\ApplyToTender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\TenderApplicationRequest;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class TenderApplicationController extends Controller
{
    public function index(Request $request): View
    {
        return view('supplier.tenders.index', [
            'applications' => $request->user()->tenderApplications()->with(['tender', 'media'])->latest()->paginate(15),
        ]);
    }

    public function create(Request $request, Tender $tender): View|RedirectResponse
    {
        if ($this->isClosedTo($request->user(), $tender)) {
            return $this->refuse($tender);
        }

        return view('supplier.tenders.create', [
            'tender' => $tender,
            'supplier' => $request->user(),
            'profile' => $request->user()->supplierProfile,
            'savedDocuments' => $request->user()->supplierProfile->reusableDocuments(),
        ]);
    }

    public function store(TenderApplicationRequest $request, Tender $tender, ApplyToTender $applyToTender): RedirectResponse
    {
        if ($this->isClosedTo($request->user(), $tender)) {
            return $this->refuse($tender);
        }

        $applyToTender->handle(
            $tender,
            $request->user(),
            Arr::except($request->validated(), ['tender_number', 'documents', 'saved_document_ids']),
            $request->file('documents', []),
            $request->user()->supplierProfile->reusableDocuments()->only($request->validated('saved_document_ids') ?? []),
        );

        return redirect()->route('supplier.tenders.index')->with('status', __('tenders.applied'));
    }

    /**
     * One application per supplier, before the deadline.
     */
    private function isClosedTo(User $supplier, Tender $tender): bool
    {
        abort_unless($tender->is_published, 404);

        return ! $tender->acceptsApplications()
            || $supplier->tenderApplications()->where('tender_id', $tender->id)->exists();
    }

    private function refuse(Tender $tender): RedirectResponse
    {
        return redirect()->route('tenders.show', $tender)->with(
            'status',
            $tender->acceptsApplications() ? __('tenders.already_applied') : __('tenders.closed'),
        );
    }
}
