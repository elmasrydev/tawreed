<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedText;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * One slide of the landing page carousel, managed and ordered by admins.
 */
#[Fillable([
    'title_ar', 'title_en', 'body_ar', 'body_en', 'button_label_ar', 'button_label_en',
    'button_url', 'image_path', 'starts_at', 'ends_at', 'is_active', 'sort',
])]
class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory, HasLocalizedText;

    public const IMAGE_DISK = 'public';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function imageUrl(): string
    {
        return Storage::disk(self::IMAGE_DISK)->url($this->image_path);
    }

    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort')
            ->orderBy('id');
    }
}
