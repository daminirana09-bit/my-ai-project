<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One visit in a daily report. */
class DailyReportEntry extends Model
{
    public const KINDS = ['doctor' => 'Doctor', 'chemist' => 'Chemist', 'stockist' => 'Stockist', 'hospital' => 'Hospital', 'lead' => 'Client / distributor', 'other' => 'Other'];

    protected $fillable = ['daily_report_id', 'kind', 'field_contact_id', 'lead_id', 'name', 'time', 'products', 'samples', 'order_value', 'order_note', 'remarks', 'lat', 'lng', 'distance_m'];

    protected function casts(): array
    {
        return ['products' => 'array', 'samples' => 'array', 'order_value' => 'decimal:2'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(FieldContact::class, 'field_contact_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function who(): string
    {
        return $this->contact?->label() ?? $this->lead?->firm_name ?? (string) $this->name;
    }

    public function sampleCount(): int
    {
        return (int) collect($this->samples ?? [])->sum('qty');
    }
}
