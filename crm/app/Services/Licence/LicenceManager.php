<?php

namespace App\Services\Licence;

use App\Models\CompanySetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * This install's subscription. The Solvix Hub signs every answer with the licence key, so a
 * changed answer is refused. Decisions use the signed "valid until" date, so the CRM keeps
 * working if the Hub is briefly unreachable, and stops only after the paid period and the
 * grace days. Data is never deleted: a locked CRM opens again as soon as it is renewed.
 */
class LicenceManager
{
    public const LOCKED = ['trial_over', 'expired', 'suspended'];

    public const STATES = ['unmanaged' => 'Not on a subscription', 'trial' => 'Free trial', 'trial_over' => 'Trial over', 'active' => 'Active', 'expiring' => 'Renew soon',
        'grace' => 'Ended: grace days', 'expired' => 'Ended', 'suspended' => 'Paused by Solvix'];

    /** Filters on the Hub's customer list. */
    public const HUB_FILTERS = ['' => 'All', 'expiring' => 'Ending in 15 days', 'ended' => 'Ended or paused'];

    public function configured(): bool
    {
        return filled(config('licence.server'));
    }

    public function data(): array
    {
        return CompanySetting::current()?->licence ?? [];
    }

    private function save(array $d): void
    {
        $c = CompanySetting::current();
        if ($c) {
            $c->forceFill(['licence' => $d])->save();
        }
    }

    public function installId(): string
    {
        $d = $this->data();
        if (empty($d['install_id'])) {
            $d['install_id'] = (string) Str::uuid();
            $this->save($d);
        }

        return $d['install_id'];
    }

    public function trialEnds(): CarbonImmutable
    {
        $d = $this->data();
        if (empty($d['trial_started_at'])) {
            $d['trial_started_at'] = now()->toIso8601String();
            $this->save($d);
        }

        return CarbonImmutable::parse($d['trial_started_at'])->addDays((int) config('licence.trial_days'))->endOfDay();
    }

    /** unmanaged | trial | trial_over | active | expiring | grace | expired | suspended */
    public function state(): string
    {
        if (! $this->configured() || ! CompanySetting::current()) {
            return 'unmanaged';
        }
        $d = $this->data();
        if (empty($d['key']) || empty($d['valid_until'])) {
            return now()->lte($this->trialEnds()) ? 'trial' : 'trial_over';
        }
        if (in_array($d['status'] ?? 'active', ['suspended', 'cancelled'], true)) {
            return 'suspended';
        }
        $until = CarbonImmutable::parse($d['valid_until'])->endOfDay();
        if (now()->lte($until)) {
            return now()->diffInDays($until) < (int) config('licence.warn_days') ? 'expiring' : 'active';
        }

        return now()->lte($until->addDays((int) config('licence.grace_days'))) ? 'grace' : 'expired';
    }

    public function locked(): bool
    {
        return in_array($this->state(), self::LOCKED, true);
    }

    /** Days until the paid period (or trial) ends; negative after it. */
    public function daysLeft(): ?int
    {
        $s = $this->state();
        if ($s === 'unmanaged') {
            return null;
        }
        $end = in_array($s, ['trial', 'trial_over'], true) ? $this->trialEnds() : CarbonImmutable::parse($this->data()['valid_until'])->endOfDay();

        return (int) floor(now()->diffInDays($end, false));
    }

    public function maxUsers(): ?int
    {
        if (! $this->configured()) {
            return null;
        }
        $d = $this->data();
        if (empty($d['key'])) {
            return (int) config('licence.trial_users');
        }

        return isset($d['max_users']) && $d['max_users'] !== null ? (int) $d['max_users'] : null;
    }

    public function canAddUser(): bool
    {
        $max = $this->maxUsers();
        $keyMax = app(ProductKey::class)->maxUsers();
        $max = $max === null ? $keyMax : ($keyMax === null ? $max : min($max, $keyMax));

        return $max === null || User::active()->count() < $max;
    }

    /** @return string|null the problem, or null when activated */
    public function activate(string $key): ?string
    {
        return $this->call('activate', strtoupper(trim($key)));
    }

    /** @return string|null the problem, or null when the latest state was received */
    public function refresh(): ?string
    {
        $key = $this->data()['key'] ?? null;

        return $key ? $this->call('check', $key) : null;
    }

    /** @return array{url: ?string, message: ?string} where to pay for the next period */
    public function paymentLink(string $period, bool $autoRenew): array
    {
        $key = $this->data()['key'] ?? null;
        if (! $key) {
            return ['url' => null, 'message' => __('Enter your licence key first.')];
        }
        try {
            $r = Http::acceptJson()->timeout(20)->post($this->url('pay'), $this->identity($key) + ['period' => $period, 'auto_renew' => $autoRenew]);
        } catch (Throwable) {
            return ['url' => null, 'message' => __('Could not reach Solvix. Try again in a few minutes.')];
        }
        $url = (string) $r->json('url');

        return ['url' => str_starts_with($url, 'https://') ? $url : null, 'message' => $r->json('message') ? mb_substr(strip_tags((string) $r->json('message')), 0, 500) : null];
    }

    private function call(string $action, string $key): ?string
    {
        try {
            $r = Http::acceptJson()->timeout(15)->post($this->url($action), $this->identity($key));
        } catch (Throwable) {
            return __('Could not reach Solvix. Try again in a few minutes.');
        }
        $payload = (string) $r->json('payload');
        $sig = (string) $r->json('sig');
        if (! $r->successful() || $payload === '' || ! hash_equals(hash_hmac('sha256', $payload, $key), $sig)) {
            return $r->json('message') ? mb_substr(strip_tags((string) $r->json('message')), 0, 300) : __('This licence key was not accepted.');
        }
        $l = json_decode($payload, true);
        if (! is_array($l) || empty($l['valid_until'])) {
            return __('This licence key was not accepted.');
        }
        $d = $this->data();
        $this->save(array_merge($d, [
            'key' => $key, 'status' => (string) ($l['status'] ?? 'active'), 'plan' => (string) ($l['plan'] ?? ''), 'period' => (string) ($l['period'] ?? ''),
            'valid_until' => (string) $l['valid_until'], 'max_users' => $l['max_users'] ?? null, 'company' => (string) ($l['company'] ?? ''),
            'auto_renew' => (bool) ($l['auto_renew'] ?? false), 'checked_at' => now()->toIso8601String(),
            'install_id' => $d['install_id'] ?? $this->installId(), 'trial_started_at' => $d['trial_started_at'] ?? now()->toIso8601String(),
        ]));

        return null;
    }

    private function identity(string $key): array
    {
        return ['key' => $key, 'domain' => (string) parse_url((string) config('app.url'), PHP_URL_HOST), 'install_id' => $this->installId(),
            'version' => (string) config('licence.version'), 'users' => User::active()->count()];
    }

    private function url(string $action): string
    {
        return rtrim((string) config('licence.server'), '/').'/api/licence/'.$action;
    }
}
