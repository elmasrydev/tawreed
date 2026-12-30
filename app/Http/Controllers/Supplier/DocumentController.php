<?php

namespace App\Http\Controllers\Supplier;

use App\Actions\Supplier\UploadSupplierDocument;
use App\Enums\SupplierDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\UploadDocumentRequest;
use Illuminate\Http\RedirectResponse;

class DocumentController extends Controller
{
    public function store(UploadDocumentRequest $request, UploadSupplierDocument $uploadDocument): RedirectResponse
    {
        $profile = $request->user()->supplierProfile;
        $wasVerified = $profile->isVerified();

        $uploadDocument->handle(
            $profile,
            SupplierDocumentType::from($request->validated('type')),
            $request->file('file'),
        );

        return redirect()
            ->route('supplier.account', ['tab' => 'documents'])
            ->with('status', $wasVerified && ! $profile->isVerified()
                ? __('supplier.document_uploaded_badge_paused')
                : __('supplier.document_uploaded'));
    }
}
