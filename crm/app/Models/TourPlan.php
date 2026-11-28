<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person's plan for the month: which area on which day, sent to the manager for approval. */
class TourPlan extends Model
{
    protected $fillable = ['user_id', 'month', 'status', 'days', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected function casts(): array
    {
        return ['days' => 'array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'rejected'], true);
    }

    /** The plan for one day, if any. */
    public function day(string $date): ?array
    {
        $d = ($this->days ?? [])[$date] ?? null;

        return $d && (filled($d['area'] ?? null) || filled($d['note'] ?? null)) ? $d : null;
    }
}
