<?php

namespace App\Models;

use App\Models\Concerns\PlainDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One person's daily call report (DCR): who they met that day, what was discussed, samples and orders. */
class DailyReport extends Model
{
    use PlainDates;

    protected array $plainDates = ['date'];

    public const STATUSES = ['draft' => 'Not sent yet', 'submitted' => 'Sent for approval', 'approved' => 'Approved', 'rejected' => 'Sent back'];

    protected $fillable = ['user_id', 'date', 'status', 'area', 'worked_with', 'remarks', 'next_plan', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected function casts(): array
    {
        return ['date' => 'date', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worked_with');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DailyReportEntry::class)->orderBy('time')->orderBy('id');
    }

    /** The person may still change it: not sent, or sent back. */
    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'rejected'], true);
    }
}
