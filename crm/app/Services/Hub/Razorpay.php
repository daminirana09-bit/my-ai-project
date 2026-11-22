<?php

namespace App\Services\Hub;

use App\Models\CompanySetting;
use App\Models\Hub\HubLicence;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Razorpay for Solvix's subscriptions: a payment link for one period, or a subscription that
 * renews by itself (UPI Autopay / card mandate). Money goes straight to Solvix's account.
 */
class Razorpay
{
    private const API = 'https://api.razorpay.com/v1/';

    public function configured(): bool
    {
        $c = CompanySetting::current();

        return filled($c?->hub_config['razorpay_key_id'] ?? null) && filled($c?->hub_config['razorpay_key_secret'] ?? null);
    }

    private function http()
    {
        $c = CompanySetting::current()->hub_config ?? [];

        return Http::withBasicAuth((string) $c['razorpay_key_id'], (string) $c['razorpay_key_secret'])->acceptJson()->timeout(20);
    }

    /** @return string the page where the client pays */
    public function paymentLink(HubLicence $l, string $period): string
    {
        $amount = $l->plan->price($period);
        $r = $this->call('payment_links', [
            'amount' => (int) round($amount * 100), 'currency' => 'INR', 'accept_partial' => false,
            'description' => mb_substr('Pharma Sales CRM · '.$l->plan->name.' · '.($period === 'yearly' ? 'Yearly' : 'Monthly'), 0, 2048),
            'customer' => array_filter(['name' => $l->customer->contact_name ?: $l->customer->company, 'email' => $l->customer->email, 'contact' => $l->customer->phone]),
            'notify' => ['sms' => true, 'email' => true], 'reminder_enable' => true,
            'notes' => ['licence_id' => (string) $l->id, 'period' => $period],
        ]);

        return (string) $r['short_url'];
    }

    /** @return array{id: string, url: string} a subscription that charges every period by itself */
    public function subscription(HubLicence $l, string $period): array
    {
        $plan = $l->plan;
        $field = $period === 'yearly' ? 'razorpay_plan_yearly' : 'razorpay_plan_monthly';
        if (! $plan->{$field}) {
            $p = $this->call('plans', ['period' => $period, 'interval' => 1,
                'item' => ['name' => mb_substr('CRM '.$plan->name.' '.($period === 'yearly' ? 'yearly' : 'monthly'), 0, 100), 'amount' => (int) round($plan->price($period) * 100), 'currency' => 'INR']]);
            $plan->forceFill([$field => $p['id']])->save();
        }
        $s = $this->call('subscriptions', ['plan_id' => $plan->{$field}, 'total_count' => $period === 'yearly' ? 10 : 120, 'quantity' => 1, 'customer_notify' => 1,
            'notes' => ['licence_id' => (string) $l->id, 'period' => $period]]);

        return ['id' => (string) $s['id'], 'url' => (string) $s['short_url']];
    }

    public static function validSignature(string $body, string $signature): bool
    {
        $secret = (string) (CompanySetting::current()?->hub_config['razorpay_webhook_secret'] ?? '');

        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    private function call(string $path, array $body): array
    {
        try {
            $r = $this->http()->post(self::API.$path, $body);
        } catch (Throwable $e) {
            throw new RuntimeException('Could not reach Razorpay.');
        }
        if (! $r->successful() || ! is_array($r->json())) {
            throw new RuntimeException('Razorpay: '.mb_substr((string) ($r->json('error.description') ?? 'HTTP '.$r->status()), 0, 200));
        }

        return $r->json();
    }
}
