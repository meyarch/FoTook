<?php

namespace App\Models;

use App\Services\SubjectClassifierService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['color_profile' => 'array', 'subject_confidence' => 'float'];
    }

    public function getSubjectLabelAttribute(): ?string
    {
        if (in_array($this->category, SubjectClassifierService::SUBJECTS, true)) {
            return $this->category;
        }

        if ($this->detected_subject !== null) {
            return $this->detected_subject;
        }

        return [
            'Portraits' => 'Portrait',
            'Weddings' => 'Wedding',
            'Events' => 'Event & Concert',
            'Editorial' => 'Portrait',
            'Commercial' => 'Product & Food',
        ][$this->category] ?? $this->category;
    }

    /** @param array<string, mixed> $analysis */
    public function storeAnalysis(array $analysis): void
    {
        $embedding = $analysis['embedding'] ?? null;
        unset($analysis['embedding']);

        if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' && is_array($embedding) && count($embedding) === 512) {
            $analysis['embedding'] = json_encode($embedding, JSON_THROW_ON_ERROR);
        }

        $this->forceFill($analysis)->save();
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }
}
