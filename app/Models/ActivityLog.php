<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing an admin did. Rows are only ever added, and the admin's name is
 * copied so the entry still reads after the account is gone.
 */
#[Fillable([
    'admin_id', 'admin_name', 'event', 'subject_type', 'subject_id',
    'subject_label', 'changes', 'ip_address',
])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id')->withTrashed();
    }
}
