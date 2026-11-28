<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\DailyReport;
use App\Models\DailyReportEntry;
use App\Models\FieldContact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\SampleMove;
use App\Models\TourPlan;
use App\Models\User;
use App\Notifications\HrAlert;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Daily call report (DCR): each MR notes who they met that day (doctors, chemists, stockists or
 * clients), what they talked about, samples given and orders booked, then sends it to the manager.
 * Visits already checked in on a client during the day are offered to add with one tap.
 */
class DailyReportController extends Controller
{
    /** A report can be written for today and the last few days. */
    public const BACK_DAYS = 3;

    private function day(?string $date): CarbonImmutable
    {
        try {
            $d = $date ? CarbonImmutable::parse($date)->startOfDay() : CarbonImmutable::today();
        } catch (\Throwable) {
            abort(404);
        }
        abort_if($d->gt(CarbonImmutable::today()) || $d->lt(CarbonImmutable::today()->subDays(self::BACK_DAYS)), 404);

        return $d;
    }

    private function mine(User $me, CarbonImmutable $d): DailyReport
    {
        return DailyReport::firstOrCreate(['user_id' => $me->id, 'date' => $d->toDateString()], ['status' => 'draft']);
    }

    public function show(Request $request)
    {
        $me = $request->user();
        $d = $this->day($request->query('date'));
        $r = DailyReport::where('user_id', $me->id)->whereDate('date', $d)->with('entries.contact', 'entries.lead:id,firm_name,city')->first()
            ?? new DailyReport(['user_id' => $me->id, 'date' => $d->toDateString(), 'status' => 'draft']);
        $in = $r->exists ? $r->entries->pluck('lead_id')->filter()->all() : [];
        $plan = TourPlan::where('user_id', $me->id)->where('month', $d->format('Y-m'))->whereIn('status', ['approved', 'submitted'])->first()?->day($d->toDateString());
        $doctors = CompanySetting::current()->fieldDoctors();

        return view('field.dcr', [
            'r' => $r, 'd' => $d, 'plan' => $plan, 'doctors' => $doctors,
            // Client visits checked in that day and not yet in the report
            'checkins' => LeadActivity::where('user_id', $me->id)->where('type', 'visit')->whereDate('occurred_at', $d)->whereNotIn('lead_id', $in ?: [0])
                ->with('lead:id,firm_name,city')->orderBy('occurred_at')->get()->unique('lead_id'),
            'contacts' => $doctors ? FieldContact::where('owner_id', $me->id)->where('active', true)->orderBy('area')->orderBy('name')->get(['id', 'type', 'name', 'area', 'firm']) : collect(),
            'leads' => Lead::where('owner_id', $me->id)->whereNotIn('status', ['lost'])->orderBy('firm_name')->limit(500)->get(['id', 'firm_name', 'city']),
            'products' => Product::where('active', true)->orderBy('name')->get(['id', 'name']),
            'stock' => $doctors ? SampleMove::balances($me->id) : collect(),
            'partners' => User::active()->whereKeyNot($me->id)->whereIn('role', ['manager', 'admin', 'rep'])->orderBy('name')->get(['id', 'name']),
            'days' => collect(range(0, self::BACK_DAYS))->map(fn ($i) => CarbonImmutable::today()->subDays($i)),
        ]);
    }

    public function addEntry(Request $request, string $date)
    {
        $me = $request->user();
        $d = $this->day($date);
        $doctors = CompanySetting::current()->fieldDoctors();
        $kinds = $doctors ? array_keys(DailyReportEntry::KINDS) : ['lead', 'other'];
        $data = $request->validate(AttendanceController::locationRules() + [
            'kind' => ['required', Rule::in($kinds)],
            'field_contact_id' => ['nullable', 'integer'], 'lead_id' => ['nullable', 'integer'], 'name' => ['nullable', 'string', 'max:150'],
            'time' => ['nullable', 'date_format:H:i'],
            'products' => ['nullable', 'array', 'max:20'], 'products.*' => ['integer'],
            'sample_product' => ['nullable', 'array', 'max:10'], 'sample_product.*' => ['nullable', 'integer'],
            'sample_qty' => ['nullable', 'array', 'max:10'], 'sample_qty.*' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'order_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'], 'order_note' => ['nullable', 'string', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $r = $this->mine($me, $d);
        if (! $r->editable()) {
            return back()->withErrors(['kind' => __('This report has been sent. Ask your manager to send it back if something must change.')]);
        }
        $contact = null;
        $lead = null;
        if (in_array($data['kind'], array_keys(FieldContact::TYPES), true)) {
            $contact = FieldContact::where('owner_id', $me->id)->where('active', true)->find((int) ($data['field_contact_id'] ?? 0));
            if (! $contact) {
                throw ValidationException::withMessages(['field_contact_id' => __('Choose whom you met from your list.')]);
            }
            $data['kind'] = $contact->type;
        } elseif ($data['kind'] === 'lead') {
            $lead = Lead::find((int) ($data['lead_id'] ?? 0));
            if (! $lead || ! $lead->isVisibleTo($me)) {
                throw ValidationException::withMessages(['lead_id' => __('Choose the client you met.')]);
            }
        } elseif (! filled($data['name'] ?? null)) {
            throw ValidationException::withMessages(['name' => __('Write whom you met.')]);
        }
        $products = Product::whereIn('id', $data['products'] ?? [])->pluck('id')->map(fn ($i) => (int) $i)->values()->all();
        $samples = [];
        if ($doctors) {
            foreach ($data['sample_product'] ?? [] as $i => $pid) {
                $qty = (int) ($data['sample_qty'][$i] ?? 0);
                if ($pid && $qty > 0) {
                    $samples[(int) $pid] = ($samples[(int) $pid] ?? 0) + $qty;
                }
            }
            $stock = SampleMove::balances($me->id);
            foreach ($samples as $pid => $qty) {
                if ($qty > ($stock[$pid] ?? 0)) {
                    $name = Product::find($pid)?->name ?? '#'.$pid;
                    throw ValidationException::withMessages(['sample_qty' => __('You have only :n samples of :p.', ['n' => $stock[$pid] ?? 0, 'p' => $name])]);
                }
            }
        }
        $distance = null;
        if (isset($data['lat'], $data['lng'])) {
            $place = $contact ?? $lead;
            if ($place && $place->lat !== null && $place->lng !== null) {
                $distance = Geo::metres((float) $place->lat, (float) $place->lng, (float) $data['lat'], (float) $data['lng']);
            } elseif ($place && (($data['accuracy'] ?? 999) <= 200) && $d->isToday()) {
                $place->forceFill(['lat' => $data['lat'], 'lng' => $data['lng']])->save(); // first visit: this is their place
            }
        }
        DB::transaction(function () use ($r, $data, $contact, $lead, $products, $samples, $distance, $me, $d) {
            $e = DailyReportEntry::create(['daily_report_id' => $r->id, 'kind' => $data['kind'], 'field_contact_id' => $contact?->id, 'lead_id' => $lead?->id,
                'name' => $contact || $lead ? null : $data['name'], 'time' => $data['time'] ?? ($d->isToday() ? now()->format('H:i') : null),
                'products' => $products, 'samples' => collect($samples)->map(fn ($q, $p) => ['product_id' => $p, 'qty' => $q])->values()->all(),
                'order_value' => (float) ($data['order_value'] ?? 0), 'order_note' => $data['order_note'] ?? null, 'remarks' => $data['remarks'] ?? null,
                'lat' => $data['lat'] ?? null, 'lng' => $data['lng'] ?? null, 'distance_m' => $distance]);
            foreach ($samples as $pid => $qty) {
                SampleMove::create(['user_id' => $me->id, 'product_id' => $pid, 'qty' => -$qty, 'reason' => 'given', 'daily_report_entry_id' => $e->id, 'by' => $me->id, 'date' => $d->toDateString()]);
            }
            if ($lead) {
                $lead->forceFill(['last_contact_at' => now()])->save();
            }
        });

        return redirect()->route('dcr', ['date' => $d->toDateString()])->with('ok', __('Visit added: :who', ['who' => $contact?->label() ?? $lead?->firm_name ?? $data['name']]));
    }

    public function removeEntry(Request $request, DailyReportEntry $entry)
    {
        $r = $entry->report;
        abort_unless($r && $r->user_id === $request->user()->id, 404);
        if (! $r->editable()) {
            return back()->withErrors(['kind' => __('This report has been sent. Ask your manager to send it back if something must change.')]);
        }
        $entry->delete(); // its samples go back to the stock (their moves are removed with it)

        return back()->with('ok', __('Visit removed.'));
    }

    /** Saves the day's details; "send" sends the report to the manager. */
    public function save(Request $request, string $date)
    {
        $me = $request->user();
        $d = $this->day($date);
        $data = $request->validate([
            'area' => ['nullable', 'string', 'max:150'], 'worked_with' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'remarks' => ['nullable', 'string', 'max:3000'], 'next_plan' => ['nullable', 'string', 'max:2000'], 'send' => ['nullable', 'boolean'],
        ]);
        $r = $this->mine($me, $d);
        if (! $r->editable()) {
            return back()->withErrors(['remarks' => __('This report has been sent. Ask your manager to send it back if something must change.')]);
        }
        $r->fill(['area' => $data['area'] ?? null, 'worked_with' => $data['worked_with'] ?? null, 'remarks' => $data['remarks'] ?? null, 'next_plan' => $data['next_plan'] ?? null]);
        if ($request->boolean('send')) {
            if ($r->entries()->count() === 0 && ! filled($r->remarks)) {
                return back()->withInput()->withErrors(['remarks' => __('Add at least one visit, or write in remarks why there was no field work.')]);
            }
            $r->fill(['status' => 'submitted', 'submitted_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null]);
            $r->save();
            $to = collect([$me->manager_id ? User::active()->find($me->manager_id) : null])->filter();
            if ($to->isEmpty()) {
                $to = User::active()->where('role', 'admin')->whereKeyNot($me->id)->get();
            }
            \Illuminate\Support\Facades\Notification::send($to, new HrAlert('dcr_submitted', ['report_id' => $r->id, 'name' => $me->name, 'date' => $d->format('d M')]));
            AuditLog::record('dcr.submit', "daily_report:{$r->id}");

            return redirect()->route('dcr', ['date' => $d->toDateString()])->with('ok', __('Report sent to your manager.'));
        }
        $r->save();

        return redirect()->route('dcr', ['date' => $d->toDateString()])->with('ok', __('Saved.'));
    }

    /** Managers: the team's reports for a day. */
    public function team(Request $request)
    {
        $me = $request->user();
        abort_unless($me->canManage(), 403);
        $date = $request->query('date') ? CarbonImmutable::parse((string) $request->query('date')) : CarbonImmutable::today();
        $people = User::active()->visibleTo($me)->whereKeyNot($me->id)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get();
        $reports = DailyReport::whereIn('user_id', $people->pluck('id'))->whereDate('date', $date)->withCount('entries')
            ->withSum('entries as pob', 'order_value')->get()->keyBy('user_id');
        $waiting = DailyReport::whereIn('user_id', $people->pluck('id'))->where('status', 'submitted')->with('user:id,name')->orderBy('date')->limit(100)->get();

        return view('field.dcr-team', ['date' => $date, 'people' => $people, 'reports' => $reports, 'waiting' => $waiting,
            'attendance' => \App\Models\AttendanceDay::whereIn('user_id', $people->pluck('id'))->whereDate('date', $date)->get()->keyBy('user_id')]);
    }

    public function view(Request $request, DailyReport $report)
    {
        $me = $request->user();
        abort_unless($report->user_id === $me->id || ($me->canManage() && $me->canSeeUser($report->user_id)), 404);
        $report->load(['entries.contact', 'entries.lead:id,firm_name,city', 'user:id,name,manager_id', 'partner:id,name', 'reviewer:id,name']);

        return view('field.dcr-view', ['r' => $report, 'products' => Product::pluck('name', 'id'), 'canReview' => $this->canReview($me, $report)]);
    }

    private function canReview(User $me, DailyReport $r): bool
    {
        return $r->status === 'submitted' && $r->user_id !== $me->id && $me->canManage() && $me->canSeeUser($r->user_id);
    }

    public function review(Request $request, DailyReport $report)
    {
        $me = $request->user();
        abort_unless($this->canReview($me, $report), 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['nullable', 'string', 'max:500']]);
        if ($data['decision'] === 'reject' && ! filled($data['note'] ?? null)) {
            return back()->withErrors(['note' => __('Write what must be corrected.')]);
        }
        $report->update(['status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'reviewed_by' => $me->id, 'reviewed_at' => now(), 'review_note' => $data['note'] ?? null]);
        $report->user?->notify(new HrAlert('dcr_reviewed', ['report_id' => $report->id, 'approved' => $data['decision'] === 'approve', 'date' => $report->date->format('d M'), 'by' => $me->name, 'note' => $data['note'] ?? null]));
        AuditLog::record('dcr.'.$data['decision'], "daily_report:{$report->id}");

        return redirect()->route('dcr.team', ['date' => $report->date->toDateString()])->with('ok', $data['decision'] === 'approve' ? __('Report approved.') : __('Report sent back for correction.'));
    }
}
