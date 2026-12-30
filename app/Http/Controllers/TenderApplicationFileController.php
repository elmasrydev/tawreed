<?php

namespace App\Http\Controllers;

use App\Models\TenderApplication;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TenderApplicationFileController extends Controller
{
    /**
     * Streams a document from the private disk to its owner or the team.
     */
    public function __invoke(TenderApplication $tenderApplication, int $media): Media
    {
        Gate::authorize('viewDocuments', $tenderApplication);

        return $tenderApplication->getMedia('documents')->firstWhere('id', $media) ?? abort(404);
    }
}
