<?php

namespace App\Services\Calls;

use App\Jobs\DownloadRecording;
use App\Models\CompanySetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Services\Leads\LeadData;
use App\Services\Leads\LeadIntake;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Calls through the company's cloud telephony account. With Exotel the CRM places the call
 * (rings the salesperson's phone, then the client) and gets the recording back. Any other
 * provider (MyOperator, Knowlarity, Tata Smartflo, Servetel, Ozonetel…) can send each finished
 * call to the receiving link; the call is matched to the client and the recording kept here.
 */
class Telephony
{
    public const PROVIDERS = ['none' => 'Not connected', 'exotel' => 'Exotel (click-to-call + recording)', 'other' => 'Other provider (sends calls to the receiving link)'];

    public const OUTCOME = ['completed' => 'connected', 'answered' => 'connected', 'no-answer' => 'not_picked', 'noanswer' => 'not_picked', 'missed' => 'not_picked',
        'busy' => 'busy', 'failed' => 'switched_off', 'canceled' => 'not_picked', 'cancelled' => 'not_picked'];

    public function co(): CompanySetting
    {
        return CompanySetting::current();
    }

    public function canClickToCall(): bool
    {
        $c = $this->co();

        return $c->tel('provider') === 'exotel' && filled($c->tel('sid')) && filled($c->tel('api_key')) && filled($c->tel('api_token')) && filled($c->tel('caller_id'));
    }

    public function webhookToken(): string
    {
        $c = $this->co();
        if (! $c->tel('webhook_token')) {
            $c->update(['telephony_config' => array_merge($c->telephony_config ?? [], ['webhook_token' => Str::random(40)])]);
            CompanySetting::forget();
        }

        return (string) CompanySetting::current()->tel('webhook_token');
    }

    public function receiveUrl(string $provider): string
    {
        return url('/webhook/calls/'.$provider.'/'.$this->webhookToken());
    }

    public static function digits(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);

        return strlen($d) > 10 ? substr($d, -10) : $d;
    }

    /** @return LeadActivity|string the call record, or the problem */
    public function clickToCall(User $agent, Lead $lead): LeadActivity|string
    {
        if (! $this->canClickToCall()) {
            return __('Calling through the CRM is not set up. Admin → Calling & SMS.');
        }
        if (strlen(self::digits($agent->phone)) < 10) {
            return __('Add your mobile number in your profile (Users) first: the CRM rings it before the client.');
        }
        if (strlen(self::digits($lead->phone)) < 10) {
            return __('This client has no phone number.');
        }
        $a = LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $agent->id, 'type' => 'call', 'direction' => 'out', 'call_status' => 'ringing', 'occurred_at' => now()]);
        $c = $this->co();
        try {
            $r = Http::withBasicAuth((string) $c->tel('api_key'), (string) $c->tel('api_token'))->asForm()->acceptJson()->timeout(20)
                ->post('https://'.$c->tel('subdomain', 'api.exotel.com').'/v1/Accounts/'.$c->tel('sid').'/Calls/connect.json', [
                    'From' => '0'.self::digits($agent->phone), 'To' => '0'.self::digits($lead->phone), 'CallerId' => $c->tel('caller_id'),
                    'Record' => 'true', 'CustomField' => (string) $a->id, 'StatusCallback' => $this->receiveUrl('exotel'),
                    'StatusCallbackEvents[0]' => 'terminal', 'StatusCallbackContentType' => 'application/json',
                ]);
        } catch (Throwable) {
            $a->update(['call_status' => 'failed', 'note' => __('Could not reach Exotel.')]);

            return __('Could not reach Exotel. Try again.');
        }
        $sid = (string) ($r->json('Call.Sid') ?? '');
        if (! $r->successful() || $sid === '') {
            $msg = (string) ($r->json('RestException.Message') ?? 'HTTP '.$r->status());
            $a->update(['call_status' => 'failed', 'note' => mb_substr('Exotel: '.$msg, 0, 300)]);

            return __('Exotel did not place the call: :m', ['m' => mb_substr($msg, 0, 150)]);
        }
        $a->update(['call_sid' => $sid]);

        return $a;
    }

    /** One finished call from a provider. @return string what happened */
    public function receive(string $provider, array $p): string
    {
        $get = function (array $keys) use ($p) {
            foreach ($keys as $k) {
                foreach ($p as $pk => $v) {
                    if (strcasecmp((string) $pk, $k) === 0 && is_scalar($v) && trim((string) $v) !== '') {
                        return trim((string) $v);
                    }
                }
            }

            return null;
        };
        $sid = $get(['CallSid', 'call_id', 'callid', 'uuid', 'call_uuid', 'unique_id', 'id']);
        $status = strtolower((string) ($get(['Status', 'call_status', 'callstatus', 'status', 'DialCallStatus']) ?? ''));
        $recording = $get(['RecordingUrl', 'recording_url', 'recording', 'recordingUrl', 'call_recording', 'recording_file', 'file_url']);
        $duration = (int) ($get(['ConversationDuration', 'DialCallDuration', 'duration', 'call_duration', 'billsec', 'talk_time', 'Duration']) ?? 0);

        $a = null;
        if ($provider === 'exotel' && ($id = $get(['CustomField'])) && ctype_digit($id)) {
            $a = LeadActivity::where('type', 'call')->find((int) $id);
            if ($a && $a->call_sid && $sid && ! hash_equals((string) $a->call_sid, $sid)) {
                $a = null; // not the call we placed
            }
        }
        if (! $a && $sid) {
            $a = LeadActivity::where('call_sid', $sid)->first();
        }
        if (! $a) {
            if ($provider === 'exotel') {
                return 'unknown call';
            }
            $client = self::digits($get(['customer_number', 'caller_number', 'client_number', 'customer', 'caller', 'CallFrom', 'from', 'msisdn', 'phone', 'mobile']));
            $agentNo = self::digits($get(['agent_number', 'agent', 'receiver', 'CallTo', 'to', 'executive_number', 'user_number']));
            if (strlen($client) < 10) {
                return 'no client number';
            }
            $agent = $agentNo !== '' ? User::active()->get()->first(fn ($u) => self::digits($u->phone) === $agentNo) : null;
            $lead = Lead::where('phone_hash', Lead::hashPhone($client))->first();
            $direction = str_contains(strtolower((string) $get(['direction', 'call_type', 'type', 'calltype'])), 'in') ? 'in' : 'out';
            if (! $lead) {
                // A new number calling (or missed-calling) the company becomes a lead.
                $d = new LeadData;
                $d->phone = $client;
                $d->name = $get(['customer_name', 'caller_name', 'name']);
                $d->message = $direction === 'in' ? __('Called the company') : null;
                $d->externalId = $sid ? 'call:'.$sid : null;
                app(LeadIntake::class)->receive('phone', null, $d, 'Phone call');
                $lead = Lead::where('phone_hash', Lead::hashPhone($client))->first();
                if (! $lead) {
                    return 'not saved';
                }
            }
            $a = LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $agent?->id ?? $lead->owner_id, 'type' => 'call', 'direction' => $direction,
                'call_sid' => $sid, 'occurred_at' => now()]);
        }
        $outcome = $duration > 0 ? 'connected' : (self::OUTCOME[$status] ?? null);
        $a->update(array_filter(['call_status' => $status ?: null, 'duration_seconds' => $duration ?: null, 'outcome' => $a->outcome ?: $outcome,
            'recording_url' => $recording && str_starts_with($recording, 'https://') ? $recording : null], fn ($v) => $v !== null));
        if ($a->outcome === 'connected') {
            Lead::whereKey($a->lead_id)->update(['last_contact_at' => now()]);
        }
        if ($a->recording_url && ! $a->recording_path) {
            DownloadRecording::dispatch($a->id);
        }

        return 'saved';
    }

    /** Copies the recording from the provider to this server (private). */
    public function download(LeadActivity $a): bool
    {
        if ($a->recording_path || ! $a->recording_url) {
            return (bool) $a->recording_path;
        }
        $c = $this->co();
        try {
            $req = Http::timeout(60)->withOptions(['stream' => false]);
            if (str_contains((string) parse_url($a->recording_url, PHP_URL_HOST), 'exotel')) {
                $req = $req->withBasicAuth((string) $c->tel('api_key'), (string) $c->tel('api_token'));
            }
            $r = $req->get($a->recording_url);
        } catch (Throwable) {
            return false;
        }
        $type = strtolower(strtok((string) $r->header('Content-Type'), ';'));
        $ext = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac'][$type] ?? null;
        $body = $r->body();
        if (! $r->successful() || ! $ext || strlen($body) < 100 || strlen($body) > 30 * 1024 * 1024) {
            return false;
        }
        $path = 'calls/'.Str::random(40).'.'.$ext;
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, $body);
        $a->update(['recording_path' => $path]);

        return true;
    }
}
