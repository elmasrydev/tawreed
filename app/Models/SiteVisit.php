<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One visit: a run of page views by one browser with no long gap between them.
 * The visitor id is a random value from a cookie, tied to nobody.
 */
#[Fillable(['visitor_id', 'page_views', 'started_at', 'last_activity_at'])]
class SiteVisit extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }
}
