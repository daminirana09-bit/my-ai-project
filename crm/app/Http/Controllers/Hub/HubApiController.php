<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Hub\HubLicence;
use App\Services\Hub\Licences;
use App\Services\Hub\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/** What customer installs ask the Solvix Hub: activate, daily check, and where to pay. */
class HubApiController extends Controller
{
    public function __construct(private Licences $licences) {}

    private function licence(Request $request, bool $bind): HubLicence|\Illuminate\Http\JsonResponse
    {
        abort_unless(config('licence.hub'), 404);
        $data = $request->validate([
            'key' => ['required', 'string', 'max:40'], 'domain' => ['nullable', 'string', 'max:190'], 'install_id' => ['nullable', 'string', 'max:64'],
            'version' => ['nullable', 'string', 'max:20'], 'users' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $l = HubLicence::with('plan', 'customer')->where('key_hash', HubLicence::hashKey($data['key']))->first();
        if (! $l) {
            return response()->json(['message' => __('This licence key is not valid. Please check it, or contact Solvix Web.')], 404);
        }
        $domain = strtolower((string) ($data['domain'] ?? ''));
        $install = (string) ($data['install_id'] ?? '');
        // One key, one website: a key copied to another site is refused until Solvix moves it.
        if ($l->domain && $l->install_id && ($l->domain !== $domain || $l->install_id !== $install)) {
            return response()->json(['message' => __('This licence key is already in use on another website (:d). Contact Solvix Web to move it.', ['d' => $l->domain])], 409);
        }
        $l->forceFill(array_filter([
            'domain' => $bind && ! $l->domain ? $domain : null, 'install_id' => $bind && ! $l->install_id ? $install : null,
        ]) + ['version' => $data['version'] ?? $l->version, 'active_users' => $data['users'] ?? $l->active_users, 'last_seen_at' => now()])->save();

        return $l;
    }

    public function activate(Request $request)
    {
        $l = $this->licence($request, true);

        return $l instanceof HubLicence ? response()->json($this->licences->answer($l)) : $l;
    }

    public function check(Request $request)
    {
        $l = $this->licence($request, false);

        return $l instanceof HubLicence ? response()->json($this->licences->answer($l)) : $l;
    }

    public function pay(Request $request, Razorpay $razorpay)
    {
        $l = $this->licence($request, false);
        if (! $l instanceof HubLicence) {
            return $l;
        }
        $period = $request->input('period') === 'yearly' ? 'yearly' : 'monthly';
        $instructions = (string) (CompanySetting::current()?->hub_config['payment_instructions'] ?? '');
        if (! $razorpay->configured() || $l->plan->price($period) <= 0) {
            return response()->json(['url' => null, 'message' => $instructions ?: __('Please pay Solvix Web by UPI or bank transfer and send the receipt on WhatsApp: +91 82190 60177.')]);
        }
        try {
            if ($request->boolean('auto_renew')) {
                $s = $razorpay->subscription($l, $period);
                $l->forceFill(['razorpay_subscription_id' => $s['id'], 'subscription_url' => $s['url']])->save();

                return response()->json(['url' => $s['url']]);
            }

            return response()->json(['url' => $razorpay->paymentLink($l, $period)]);
        } catch (Throwable $e) {
            Log::warning('Razorpay link failed', ['licence' => $l->id, 'error' => $e->getMessage()]);

            return response()->json(['url' => null, 'message' => $instructions ?: __('Online payment is not available right now. Please contact Solvix Web: +91 82190 60177.')]);
        }
    }

    /** Razorpay tells the Hub about payments: each paid period extends the licence once. */
    public function razorpay(Request $request)
    {
        abort_unless(config('licence.hub'), 404);
        $body = $request->getContent();
        if (! Razorpay::validSignature($body, (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['ok' => false], 403);
        }
        $e = json_decode($body, true) ?: [];
        $event = (string) ($e['event'] ?? '');
        $pay = $e['payload']['payment']['entity'] ?? [];
        $notes = match ($event) {
            'payment_link.paid' => $e['payload']['payment_link']['entity']['notes'] ?? [],
            'subscription.charged', 'subscription.halted', 'subscription.cancelled', 'subscription.completed' => $e['payload']['subscription']['entity']['notes'] ?? [],
            default => [],
        };
        $l = isset($notes['licence_id']) ? HubLicence::with('plan')->find((int) $notes['licence_id']) : null;
        if ($l && in_array($event, ['payment_link.paid', 'subscription.charged'], true) && ! empty($pay['id'])) {
            $this->licences->paid($l, ((int) ($pay['amount'] ?? 0)) / 100, 'razorpay', (string) ($pay['method'] ?? ''), (string) $pay['id'], null,
                ($notes['period'] ?? '') === 'yearly' ? 'yearly' : 'monthly');
        }
        if ($l && in_array($event, ['subscription.halted', 'subscription.cancelled', 'subscription.completed'], true)) {
            $l->forceFill(['razorpay_subscription_id' => null, 'subscription_url' => null])->save(); // auto-renew stopped
        }

        return response()->json(['ok' => true]);
    }
}
