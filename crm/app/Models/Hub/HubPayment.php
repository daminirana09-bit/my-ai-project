<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubPayment extends Model
{
    use \App\Models\Concerns\PlainDates;

    public const METHODS = ['razorpay' => 'Razorpay', 'upi' => 'UPI', 'bank' => 'Bank transfer', 'cash' => 'Cash', 'cheque' => 'Cheque', 'other' => 'Other'];

    protected array $plainDates = ['period_from', 'period_to'];

    protected $fillable = ['hub_licence_id', 'amount', 'method', 'reference', 'gateway_id', 'period_from', 'period_to', 'receipt_no', 'recorded_by', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'period_from' => 'date', 'period_to' => 'date', 'paid_at' => 'datetime'];
    }

    public function licence(): BelongsTo { return $this->belongsTo(HubLicence::class, 'hub_licence_id'); }
}
