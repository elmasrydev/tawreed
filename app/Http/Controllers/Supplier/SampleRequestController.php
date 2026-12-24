<?php

namespace App\Http\Controllers\Supplier;

use App\Actions\Quote\AnswerSampleRequest;
use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SampleRequestController extends Controller
{
    public function __invoke(Request $request, Quote $quote, AnswerSampleRequest $answerSample): RedirectResponse
    {
        Gate::authorize('answerSample', $quote);

        $data = $request->validate(['accept' => ['required', 'boolean']]);

        $answerSample->handle($quote, (bool) $data['accept']);

        return back()->with('status', __('marketplace.sample_answered'));
    }
}
