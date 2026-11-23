<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Notifications\HrAlert;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * New leads: every enquiry from any platform that nobody owns yet lands here, for the admin and
 * managers only, with the exact time it came in, where from and all its details. They give each
 * one to someone in their team.
 */
class IncomingLeadsController extends Controller
{
    public const OPEN = ['new', 'contacted', 'interested', 'quote_sent', 'negotiation'];

    /** How the lead came in. */
    public const VIA = ['website' => 'Website', 'integration' => 'Lead portal', 'whatsapp' => 'WhatsApp', 'import' => 'Excel import', 'manual' => 'Added by hand'];

    public static function waitingCount(): int
    {
        return Lead::whereNull('owner_id')->whereIn('status', self::OPEN)->count();
    }

    public function index(Request $request)
    {
        $me = $request->user();
        $f = $request->validate([
            'show' => ['nullable', Rule::in(['waiting', 'assigned'])],
            'source' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
        ]);
        $show = $f['show'] ?? 'waiting';
        $q = Lead::query()
            ->when($show === 'waiting', fn ($x) => $x->whereNull('owner_id')->whereIn('status', self::OPEN),
                fn ($x) => $x->whereNotNull('owner_id')->whereIn('created_via', ['website', 'integration', 'whatsapp'])->where('created_at', '>=', now()->subDays(30))
                    ->visibleTo($me)->with('owner:id,name'))
            ->when($f['source'] ?? null, fn ($x, $s) => $x->where('source', $s))
            ->when($f['from'] ?? null, fn ($x, $d) => $x->whereDate('created_at', '>=', $d))
            ->when($f['to'] ?? null, fn ($x, $d) => $x->whereDate('created_at', '<=', $d));

        return view('leads.incoming', [
            'show' => $show, 'f' => $f,
            'leads' => $q->latest('created_at')->latest('id')->paginate(50)->withQueryString(),
            'waiting' => self::waitingCount(),
            'sources' => Lead::whereNull('owner_id')->whereIn('status', self::OPEN)->whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
            'team' => User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager', 'admin'])->orderBy('name')->get(['id', 'name', 'role']),
            'today' => Lead::where('created_at', '>=', today())->whereIn('created_via', ['website', 'integration', 'whatsapp'])->count(),
        ]);
    }

    /** Give one or more new leads to a person in the team. */
    public function assign(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'lead_ids' => ['required', 'array', 'min:1', 'max:200'], 'lead_ids.*' => ['integer'],
            'owner_id' => ['required', 'integer'],
        ], ['lead_ids.required' => __('Tick at least one lead.')]);
        $to = User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager', 'admin'])->find((int) $data['owner_id']);
        if (! $to) {
            return back()->withErrors(['owner_id' => __('Choose a person from your team.')]);
        }
        // Only leads nobody owns yet (another manager may have given some out a moment ago).
        $leads = Lead::whereIn('id', $data['lead_ids'])->whereNull('owner_id')->get();
        foreach ($leads as $lead) {
            $lead->update(['owner_id' => $to->id]);
            LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $me->id, 'type' => 'assign', 'note' => '— → '.$to->name, 'occurred_at' => now()]);
        }
        if ($leads->isNotEmpty()) {
            AuditLog::record('lead.assign', null, ['to' => $to->id, 'leads' => $leads->pluck('id')->all()]);
            if ($to->id !== $me->id) {
                $to->notify(new HrAlert('lead_assigned', ['lead_id' => $leads->first()->id, 'firm' => $leads->first()->firm_name, 'count' => $leads->count(), 'by' => $me->name]));
            }
        }
        $skipped = count($data['lead_ids']) - $leads->count();

        return back()->with('ok', __(':n leads given to :name.', ['n' => $leads->count(), 'name' => $to->name])
            .($skipped ? ' '.__(':n were already given to someone.', ['n' => $skipped]) : ''));
    }
}
