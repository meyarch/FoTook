<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotographerProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['specialties' => 'array', 'weekly_schedule' => 'array'];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (?string $url): ?string => $this->versionedImageUrl($url));
    }

    protected function bannerUrl(): Attribute
    {
        return Attribute::get(fn (?string $url): ?string => $this->versionedImageUrl($url));
    }

    private function versionedImageUrl(?string $url): ?string
    {
        return $url ? $url.(str_contains($url, '?') ? '&' : '?').'v='.($this->updated_at?->timestamp ?? 0) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
