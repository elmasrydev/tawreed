<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * Attributes whose change is worth recording but whose value never is.
     *
     * @var list<string>
     */
    private const SECRET = ['password', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    /**
     * @var list<string>
     */
    private const IGNORED = ['updated_at', 'created_at', 'remember_token', 'last_seen_at'];

    /**
     * Records an action by the signed-in admin; does nothing for anyone else.
     *
     * @param  array<string, array{0: mixed, 1: mixed}>|null  $changes
     */
    public function log(string $event, ?Model $subject = null, ?array $changes = null, ?User $admin = null): void
    {
        $admin ??= auth()->user();

        if (! $admin?->isAdmin()) {
            return;
        }

        ActivityLog::create([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'event' => $event,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject ? $this->label($subject) : null,
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * The attributes just saved, as [old, new] pairs.
     *
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public function changes(Model $model): array
    {
        $changes = [];

        foreach (array_diff(array_keys($model->getChanges()), self::IGNORED) as $attribute) {
            $changes[$attribute] = in_array($attribute, self::SECRET, true)
                ? ['•••', '•••']
                : [$this->shorten($model->getRawOriginal($attribute)), $this->shorten($model->getAttributes()[$attribute] ?? null)];
        }

        return $changes;
    }

    private function shorten(mixed $value): mixed
    {
        return is_string($value) ? Str::limit($value, 200) : $value;
    }

    private function label(Model $subject): string
    {
        foreach (['company_name', 'number', 'reference', 'title', 'title_ar', 'name', 'name_ar', 'author_name'] as $attribute) {
            if (filled($subject->getAttributes()[$attribute] ?? null)) {
                return Str::limit((string) $subject->getAttributes()[$attribute], 200);
            }
        }

        return '#'.$subject->getKey();
    }
}
