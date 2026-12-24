<?php

namespace App\Http\Controllers;

use App\Models\Partnership;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PartnerController extends Controller
{
    /**
     * The page of a buyer partner, whose company an admin chose to name. A
     * supplier partner already has a company page.
     */
    public function __invoke(int $partnership): View|RedirectResponse
    {
        $partnership = Partnership::query()
            ->current()
            ->with(['user.supplierProfile', 'user.buyerProfile.businessType', 'user.buyerProfile.governorate'])
            ->findOrFail($partnership);

        if ($partnership->user->supplierProfile) {
            return redirect()->to($partnership->profileUrl());
        }

        return view('partners.show', ['partnership' => $partnership, 'profile' => $partnership->user->buyerProfile]);
    }
}
