<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Services\Calls\Telephony;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Auto dialer: the salesperson's calling list in the right order (late follow-ups, today's,
 * new leads never called, then the highest score). Call, note the result, and the next client
 * comes up by itself; with a telephony account the next call can be placed automatically.
 */
class DialerController extends Controller
{
    public function __construct(private Telephony $tel) {}

    private function queue(Request $request)
    {
        $me = $request->user();
        $skip = (array) $request->session()->get('dialer_skip', []);
        $base = Lead::where('owner_id', $me->id)->whereIn('status', ['new', 'contacted', 'interested', 'quote_sent', 'negotiation'])
            ->whereNotNull('phone_hash')->whereNotIn('id', $skip ?: [0]);
        $due = (clone $base)->whereDate('next_follow_up_on', '<=', today())->orderBy('next_follow_up_on')->orderByRaw('next_follow_up_time is null')->orderBy('next_follow_up_time')->limit(100)->get();
        $fresh = (clone $base)->whereNull('last_contact_at')->whereNotIn('id', $due->pluck('id')->all() ?: [0])->latest()->latest('id')->limit(100)->get();
        $rest = (clone $base)->whereNotIn('id', $due->pluck('id')->merge($fresh->pluck('id'))->all() ?: [0])
            ->where(fn ($q) => $q->whereNull('next_follow_up_on')->orWhereDate('next_follow_up_on', '>', today()))
            ->where(fn ($q) => $q->whereNull('last_contact_at')->orWhere('last_contact_at', '<', now()->subDays(3)))
            ->orderByDesc('score')->orderBy('last_contact_at')->limit(100)->get();

        return collect()->concat($due->toBase()->map(fn ($l) => [$l, 'due']))->concat($fresh->toBase()->map(fn ($l) => [$l, 'new']))->concat($rest->toBase()->map(fn ($l) => [$l, 'score']))->values();
    }

    public function index(Request $request)
    {
        $q = $this->queue($request);
        $current = $q->first();
        $lead = $current ? $current[0]->load(['activities' => fn ($a) => $a->latest('occurred_at')->limit(5)->with('user:id,name')]) : null;

        return view('dialer', ['lead' => $lead, 'why' => $current[1] ?? null, 'queue' => $q->slice(1, 12), 'total' => $q->count(),
            'canCall' => $this->tel->canClickToCall(), 'auto' => (bool) $request->session()->get('dialer_auto', false),
            'done' => LeadActivity::where('user_id', $request->user()->id)->where('type', 'call')->where('occurred_at', '>=', today())->count()]);
    }

    /** Result of the call; then the next client (and, if chosen, the next call is placed). */
    public function log(Request $request, Lead $lead)
    {
        $me = $request->user();
        abort_unless($lead->owner_id === $me->id || $lead->isVisibleTo($me), 404);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(LeadActivity::CALL_OUTCOMES))],
            'note' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(array_keys(Lead::STATUSES))],
            'next_follow_up_on' => ['nullable', 'date', 'after_or_equal:today'],
            'next_follow_up_time' => ['nullable', 'date_format:H:i'],
            'auto' => ['nullable', 'boolean'],
        ]);
        // The call the CRM just placed (if any) gets the result; otherwise a new call entry.
        $a = LeadActivity::where('lead_id', $lead->id)->where('user_id', $me->id)->where('type', 'call')->whereNotNull('call_sid')
            ->where('occurred_at', '>=', now()->subMinutes(30))->whereNull('note')->latest('id')->first()
            ?? new LeadActivity(['lead_id' => $lead->id, 'user_id' => $me->id, 'type' => 'call', 'direction' => 'out', 'occurred_at' => now()]);
        $a->fill(['outcome' => $data['outcome'], 'note' => $data['note'] ?? null])->save();
        $changes = ['last_contact_at' => now()];
        if (! empty($data['next_follow_up_on'])) {
            $changes += ['next_follow_up_on' => $data['next_follow_up_on'], 'next_follow_up_time' => $data['next_follow_up_time'] ?? null];
        } elseif (in_array($data['outcome'], ['not_picked', 'busy', 'switched_off'], true)) {
            $changes += ['next_follow_up_on' => today()->addDay()->toDateString(), 'next_follow_up_time' => null]; // try again tomorrow
        }
        if (! empty($data['status']) && $data['status'] !== $lead->status) {
            LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $me->id, 'type' => 'status', 'note' => Lead::STATUSES[$lead->status].' → '.Lead::STATUSES[$data['status']], 'occurred_at' => now()]);
            $changes['status'] = $data['status'];
        }
        $lead->update($changes);
        app(\App\Services\LeadScorer::class)->one($lead->fresh());
        $request->session()->put('dialer_auto', $request->boolean('auto'));

        $next = $this->queue($request)->first();
        if ($next && $request->boolean('auto') && $this->tel->canClickToCall()) {
            $r = $this->tel->clickToCall($me, $next[0]);

            return redirect()->route('dialer')->with(is_string($r) ? 'warn' : 'ok', is_string($r) ? $r : __('Saved. Calling :firm now…', ['firm' => $next[0]->firm_name]));
        }

        return redirect()->route('dialer')->with('ok', __('Saved. Next client.'));
    }

    public function skip(Request $request, Lead $lead)
    {
        $request->session()->push('dialer_skip', $lead->id);

        return redirect()->route('dialer');
    }

    public function restart(Request $request)
    {
        $request->session()->forget('dialer_skip');

        return redirect()->route('dialer');
    }
}
