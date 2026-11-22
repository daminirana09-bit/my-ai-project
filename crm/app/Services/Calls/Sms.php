<?php

namespace App\Services\Calls;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SMS through the company's own account. In India every SMS must use a DLT-approved template:
 * the template ID is given with each message, and its blanks are filled in order.
 */
class Sms
{
    public const PROVIDERS = ['none' => 'Not connected', 'msg91' => 'MSG91', 'fast2sms' => 'Fast2SMS'];

    public function configured(): bool
    {
        $c = CompanySetting::current();

        return in_array($c?->sms('provider'), ['msg91', 'fast2sms'], true) && filled($c->sms('key'));
    }

    /** @return string|null the problem, or null when accepted by the provider */
    public function send(?string $phone, string $templateId, array $vars = []): ?string
    {
        if (! $this->configured()) {
            return __('SMS is not set up. Admin → Calling & SMS.');
        }
        $d = Telephony::digits($phone);
        if (strlen($d) !== 10) {
            return __('No valid mobile number.');
        }
        $c = CompanySetting::current();
        $vars = array_values(array_map(fn ($v) => mb_substr(str_replace('|', ' ', (string) $v), 0, 30), $vars));
        try {
            if ($c->sms('provider') === 'msg91') {
                $rec = ['mobiles' => '91'.$d];
                foreach ($vars as $i => $v) {
                    $rec['var'.($i + 1)] = $v;
                }
                $r = Http::withHeaders(['authkey' => (string) $c->sms('key')])->acceptJson()->timeout(20)
                    ->post('https://control.msg91.com/api/v5/flow', ['template_id' => $templateId, 'short_url' => '0', 'recipients' => [$rec]]);
                $ok = $r->successful() && $r->json('type') === 'success';
                $err = (string) ($r->json('message') ?? 'HTTP '.$r->status());
            } else {
                $r = Http::withHeaders(['authorization' => (string) $c->sms('key')])->acceptJson()->timeout(20)
                    ->post('https://www.fast2sms.com/dev/bulkV2', ['route' => 'dlt', 'sender_id' => (string) $c->sms('sender'), 'message' => $templateId,
                        'variables_values' => implode('|', $vars), 'numbers' => $d, 'flash' => 0]);
                $ok = $r->successful() && $r->json('return') === true;
                $err = is_array($r->json('message')) ? implode(' ', $r->json('message')) : (string) ($r->json('message') ?? 'HTTP '.$r->status());
            }
        } catch (Throwable) {
            return __('Could not reach the SMS provider.');
        }

        return $ok ? null : mb_substr('SMS: '.$err, 0, 250);
    }
}
