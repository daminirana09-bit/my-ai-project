<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\LeadActivity;
use App\Services\Calls\Sms;
use App\Services\Calls\Telephony;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Calls: provider webhook, click-to-call, playing a recording, and the Calling & SMS settings. */
class CallController extends Controller
{
    public const AUDIO = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'amr' => 'audio/amr', '3gp' => 'audio/3gpp'];

    public function __construct(private Telephony $tel) {}

    /** Finished calls from Exotel or any other provider (outside the web group; checked by the secret in the link). */
    public function webhook(Request $request, string $provider, string $token)
    {
        $saved = (string) CompanySetting::current()?->tel('webhook_token');
        abort_unless($saved !== '' && hash_equals($saved, $token) && in_array($provider, ['exotel', 'other'], true), 404);
        $p = $request->isJson() ? $request->json()->all() : $request->all();
        if (isset($p['data']) && is_array($p['data']) && ! array_is_list($p['data'])) {
            $p = $p['data'] + $p; // some providers wrap the call in "data"
        }

        return response()->json(['ok' => true, 'result' => $this->tel->receive($provider, $p)]);
    }

    public function call(Request $request, \App\Models\Lead $lead)
    {
        abort_unless($lead->isVisibleTo($request->user()), 404);
        $r = $this->tel->clickToCall($request->user(), $lead);

        return is_string($r) ? back()->withErrors(['call' => $r]) : back()->with('ok', __('Your phone will ring now; pick up and the CRM connects the client. The call is recorded.'));
    }

    /** Plays a recording, only for people who may see the client. Kept on this server, never linked from outside. */
    public function recording(Request $request, LeadActivity $activity)
    {
        abort_unless($activity->type === 'call' && $activity->lead && $activity->lead->isVisibleTo($request->user()) && $activity->hasRecording(), 404);
        if (! $activity->recording_path && ! $this->tel->download($activity)) {
            abort(404, __('The recording is not ready yet. Try again in a minute.'));
        }
        $path = Storage::disk('local')->path($activity->recording_path);
        abort_unless(is_file($path), 404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        AuditLog::record('call.recording.play', "activity:{$activity->id}");

        return response()->file($path, ['Content-Type' => self::AUDIO[$ext] ?? 'application/octet-stream', 'Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** A recording from the phone's own call recorder, attached to a call. */
    public static function storeUpload(\Illuminate\Http\UploadedFile $file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        if (! isset(self::AUDIO[$ext]) || (! str_starts_with($mime, 'audio/') && ! in_array($mime, ['video/mp4', 'video/3gpp', 'application/octet-stream'], true))) {
            return null;
        }

        return $file->storeAs('calls', Str::random(40).'.'.$ext, 'local') ?: null;
    }

    public function settings()
    {
        return view('calling-settings', ['c' => CompanySetting::current(), 'tel' => $this->tel, 'exotelUrl' => $this->tel->receiveUrl('exotel'), 'otherUrl' => $this->tel->receiveUrl('other')]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(array_keys(Telephony::PROVIDERS))],
            'sid' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9_\-]+$/'], 'api_key' => ['nullable', 'string', 'max:120'], 'api_token' => ['nullable', 'string', 'max:200'],
            'subdomain' => ['nullable', Rule::in(['api.exotel.com', 'api.in.exotel.com'])], 'caller_id' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'sms_provider' => ['required', Rule::in(array_keys(Sms::PROVIDERS))], 'sms_key' => ['nullable', 'string', 'max:200'], 'sms_sender' => ['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9]*$/'],
            'sms_entity_id' => ['nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'],
        ]);
        $c = CompanySetting::current();
        $tel = $c->telephony_config ?? [];
        foreach (['provider', 'sid', 'subdomain', 'caller_id'] as $k) {
            $tel[$k] = $data[$k] ?? null;
        }
        foreach (['api_key', 'api_token'] as $k) {
            if (filled($data[$k] ?? null)) {
                $tel[$k] = trim($data[$k]);
            }
        }
        $sms = $c->sms_config ?? [];
        $sms['provider'] = $data['sms_provider'];
        $sms['sender'] = $data['sms_sender'] ?? null;
        $sms['entity_id'] = $data['sms_entity_id'] ?? null;
        if (filled($data['sms_key'] ?? null)) {
            $sms['key'] = trim($data['sms_key']);
        }
        $c->update(['telephony_config' => $tel, 'sms_config' => $sms]);
        CompanySetting::forget();
        AuditLog::record('calling.settings');

        return back()->with('ok', __('Calling & SMS settings saved.'));
    }

    public function testSms(Request $request, Sms $sms)
    {
        $data = $request->validate(['template_id' => ['required', 'string', 'max:64'], 'text' => ['nullable', 'string', 'max:300']]);
        $to = (string) $request->user()->phone;
        $r = $sms->send($to, $data['template_id'], array_filter([(string) ($data['text'] ?? '')]));

        return $r === null ? back()->with('ok', __('Test SMS sent to your number.')) : back()->withErrors(['sms' => $r]);
    }
}
