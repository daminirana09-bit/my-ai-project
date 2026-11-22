<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    public const TYPES = ['call' => 'Call', 'whatsapp' => 'WhatsApp', 'visit' => 'Visit', 'note' => 'Note', 'status' => 'Status change', 'assign' => 'Assigned', 'enquiry' => 'New enquiry'];
    public const CALL_OUTCOMES = ['connected' => 'Connected', 'not_picked' => 'Not picked', 'busy' => 'Busy', 'switched_off' => 'Switched off', 'call_back' => 'Call back later'];

    protected $fillable = ['lead_id', 'user_id', 'type', 'outcome', 'duration_seconds', 'note', 'occurred_at', 'lat', 'lng', 'accuracy', 'distance_m',
        'call_sid', 'call_status', 'direction', 'recording_url', 'recording_path'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'recording_url' => 'encrypted'];
    }

    public function lead(): BelongsTo { return $this->belongsTo(Lead::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function hasRecording(): bool
    {
        return (bool) ($this->recording_path || $this->recording_url);
    }

    public function durationLabel(): string
    {
        $s = (int) $this->duration_seconds;

        return $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'s' : $s.'s';
    }
}
