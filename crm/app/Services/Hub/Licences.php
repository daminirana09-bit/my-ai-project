<?php

namespace App\Services\Hub;

use App\Models\Hub\HubCustomer;
use App\Models\Hub\HubLicence;
use App\Models\Hub\HubPayment;
use App\Models\Hub\HubPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Solvix Hub: issuing keys, answering installs (signed), and extending licences when paid. */
class Licences
{
    public function newKey(): string
    {
        $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid mistakes when typed
        do {
            $parts = [];
            for ($p = 0; $p < 4; $p++) {
                $s = '';
                for ($i = 0; $i < 4; $i++) {
                    $s .= $abc[random_int(0, strlen($abc) - 1)];
                }
                $parts[] = $s;
            }
            $key = 'SLX-'.implode('-', $parts);
        } while (HubLicence::where('key_hash', HubLicence::hashKey($key))->exists());

        return $key;
    }

    public function issue(HubCustomer $c, HubPlan $plan, string $period, int $trialDays = 0): HubLicence
    {
        $key = $this->newKey();

        return HubLicence::create(['hub_customer_id' => $c->id, 'hub_plan_id' => $plan->id, 'key' => $key, 'key_hash' => HubLicence::hashKey($key),
            'period' => $period, 'status' => 'active', 'valid_until' => today()->addDays(max(0, $trialDays))->toDateString()]);
    }

    /** The answer an install gets: the licence as JSON, signed with its own key. */
    public function answer(HubLicence $l): array
    {
        $payload = json_encode([
            'status' => $l->status, 'plan' => $l->plan->name, 'period' => $l->period, 'valid_until' => $l->valid_until->toDateString(),
            'max_users' => $l->users(), 'company' => $l->customer->company, 'auto_renew' => (bool) $l->razorpay_subscription_id, 'server_time' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return ['payload' => $payload, 'sig' => hash_hmac('sha256', $payload, (string) $l->key)];
    }

    /**
     * A paid period: starts the day after the current end (or today if it already ended).
     * The same gateway payment is never counted twice.
     */
    public function paid(HubLicence $l, float $amount, string $method, ?string $reference = null, ?string $gatewayId = null, ?int $by = null, ?string $period = null): ?HubPayment
    {
        return DB::transaction(function () use ($l, $amount, $method, $reference, $gatewayId, $by, $period) {
            if ($gatewayId && HubPayment::where('gateway_id', $gatewayId)->exists()) {
                return null;
            }
            $l = HubLicence::lockForUpdate()->find($l->id);
            $period = $period ?: $l->period;
            $from = CarbonImmutable::parse($l->valid_until)->gte(today()) ? CarbonImmutable::parse($l->valid_until)->addDay() : CarbonImmutable::today();
            $to = ($period === 'yearly' ? $from->addYearNoOverflow() : $from->addMonthNoOverflow())->subDay();
            $l->update(['valid_until' => $to->toDateString(), 'period' => $period, 'status' => $l->status === 'cancelled' ? 'active' : $l->status]);
            $n = (int) HubPayment::max('id') + 1;

            return HubPayment::create(['hub_licence_id' => $l->id, 'amount' => $amount, 'method' => $method, 'reference' => $reference, 'gateway_id' => $gatewayId,
                'period_from' => $from->toDateString(), 'period_to' => $to->toDateString(), 'receipt_no' => 'SLX/'.now()->format('Y').'/'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
                'recorded_by' => $by, 'paid_at' => now()]);
        });
    }

    /** Monthly recurring revenue from active, paid-up licences. */
    public function mrr(): float
    {
        return (float) HubLicence::with('plan')->where('status', 'active')->where('valid_until', '>=', today()->toDateString())->get()->sum(fn ($l) => $l->monthlyValue());
    }
}
