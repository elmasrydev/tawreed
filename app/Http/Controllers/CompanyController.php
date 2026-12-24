<?php

namespace App\Http\Controllers;

use App\Enums\AdminPermission;
use App\Models\SupplierProfile;
use App\Rules\NoContactDetails;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CompanyController extends Controller
{
    /**
     * A company's public page. Contact details, the address and legal
     * documents are never part of it: companies are reached through the
     * platform.
     */
    public function show(SupplierProfile $supplierProfile): View
    {
        abort_unless($supplierProfile->isListed(), 404);

        $supplierProfile->load(['governorate', 'industrialZone', 'governorates', 'categories', 'media']);

        return view('companies.show', [
            'profile' => $supplierProfile,
            'about' => NoContactDetails::isFoundIn($supplierProfile->activity_description) ? null : $supplierProfile->activity_description,
            'products' => $supplierProfile->products()
                ->published()
                ->with(['supplierProfile', 'category', 'unit', 'media'])
                ->latest()
                ->paginate(12),
        ]);
    }

    /**
     * Public once approved. Admins who review suppliers may open it before.
     */
    public function catalog(Request $request, SupplierProfile $supplierProfile): Response
    {
        $canReview = $supplierProfile->hasMedia('catalog')
            && $request->user()?->hasAdminPermission(AdminPermission::Suppliers);

        abort_unless($canReview || ($supplierProfile->isListed() && $supplierProfile->hasPublicCatalog()), 404);

        return $supplierProfile->getFirstMedia('catalog')->toInlineResponse($request);
    }
}
