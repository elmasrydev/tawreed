<?php

namespace App\Http\Controllers;

use App\Models\Initiative;
use Illuminate\View\View;

class InitiativeController extends Controller
{
    public function index(): View
    {
        return view('initiatives.index', [
            'initiatives' => Initiative::query()->published()->paginate(12),
        ]);
    }

    public function show(Initiative $initiative): View
    {
        abort_unless($initiative->is_published, 404);

        return view('initiatives.show', [
            'initiative' => $initiative,
            'companies' => $initiative->supplierProfiles()->listed()->with('media')->orderBy('company_name')->get(),
        ]);
    }
}
