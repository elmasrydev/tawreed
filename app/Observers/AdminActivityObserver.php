<?php

namespace App\Observers;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Logs what admins change. Attached in AppServiceProvider to the models the
 * panel edits; the logger ignores changes made by anyone else.
 */
class AdminActivityObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public function created(Model $model): void
    {
        $this->logger->log('created', $model);
    }

    public function updated(Model $model): void
    {
        $changes = $this->logger->changes($model);

        if ($changes !== []) {
            $this->logger->log('updated', $model, $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->logger->log('deleted', $model);
    }
}
