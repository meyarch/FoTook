<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotographerPackage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'inclusions' => 'array', 'is_active' => 'boolean'];
    }

    public function getDurationHoursAttribute(): float
    {
        return (float) $this->duration_minutes / 60;
    }

    public function getDurationHoursLabelAttribute(): string
    {
        $hours = rtrim(rtrim(number_format($this->duration_hours, 2, '.', ''), '0'), '.');

        return $hours.' '.($this->duration_hours === 1.0 ? 'hour' : 'hours');
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }
}
