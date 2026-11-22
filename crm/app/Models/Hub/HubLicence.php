<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HubLicence extends Model
{
    use \App\Models\Concerns\PlainDates;

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Paused', 'cancelled' => 'Cancelled'];

    protected array $plainDates = ['valid_until'];

    protected $fillable = ['hub_customer_id', 'hub_plan_id', 'key', 'key_hash', 'period', 'status', 'valid_until', 'max_users', 'domain', 'install_id',
        'version', 'active_users', 'last_seen_at', 'razorpay_subscription_id', 'subscription_url'];

    protected $hidden = ['key'];

    protected function casts(): array
    {
        return ['key' => 'encrypted', 'valid_until' => 'date', 'last_seen_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(HubCustomer::class, 'hub_customer_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(HubPlan::class, 'hub_plan_id'); }
    public function payments(): HasMany { return $this->hasMany(HubPayment::class)->latest('paid_at'); }

    public static function hashKey(string $key): string
    {
        return hash_hmac('sha256', strtoupper(trim($key)), (string) config('app.key'));
    }

    public static function findByKey(string $key): ?self
    {
        return self::where('key_hash', self::hashKey($key))->first();
    }

    public function users(): ?int
    {
        return $this->max_users ?? $this->plan?->max_users;
    }

    /** What a month (or year) of this licence costs. */
    public function monthlyValue(): float
    {
        return $this->period === 'yearly' ? $this->plan->price('yearly') / 12 : $this->plan->price('monthly');
    }
}
