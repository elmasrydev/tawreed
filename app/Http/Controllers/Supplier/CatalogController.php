<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\NotificationType;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Http\Controllers\Controller;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CatalogController extends Controller
{
    /**
     * A new file always waits for the team, even when it replaces an
     * approved one.
     */
    public function store(Request $request, Notifier $notifier): RedirectResponse
    {
        $request->validate(['catalog' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $profile = $request->user()->supplierProfile;
        $profile->forceFill(['catalog_approved_at' => null])->save();
        $profile->addMediaFromRequest('catalog')->toMediaCollection('catalog');

        $notifier->sendToAdmins(
            NotificationType::AdminDocument,
            'admin_catalog_uploaded',
            ['company' => $profile->company_name],
            SupplierProfileResource::getUrl('view', ['record' => $profile]),
        );

        return redirect()->route('supplier.account')->with('status', __('marketplace.catalog_uploaded'));
    }

    /**
     * The supplier's own copy, approved or not.
     */
    public function show(Request $request): Media
    {
        return $request->user()->supplierProfile->getFirstMedia('catalog') ?? abort(404);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $profile = $request->user()->supplierProfile;
        $profile->clearMediaCollection('catalog');
        $profile->forceFill(['catalog_approved_at' => null])->save();

        return redirect()->route('supplier.account')->with('status', __('marketplace.catalog_deleted'));
    }
}
