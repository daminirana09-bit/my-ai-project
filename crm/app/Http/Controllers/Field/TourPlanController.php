<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Holiday;
use App\Models\TourPlan;
use App\Models\User;
use App\Notifications\HrAlert;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Monthly tour plan: which area on which day (and with whom), approved by the manager. */
class TourPlanController extends Controller
{
    private function month(?string $m): CarbonImmutable
    {
        $d = $m && preg_match('/^\d{4}-\d{2}$/', $m) ? CarbonImmutable::parse($m.'-01') : CarbonImmutable::today()->startOfMonth();
        abort_if($d->lt(CarbonImmutable::today()->startOfMonth()->subMonths(2)) || $d->gt(CarbonImmutable::today()->startOfMonth()->addMonths(2)), 404);

        return $d;
    }

    public static function dates(CarbonImmutable $m): array
    {
        $off = CompanySetting::current()->weeklyOffDays();
        $out = [];
        for ($d = $m; $d->month === $m->month; $d = $d->addDay()) {
            $out[] = ['date' => $d, 'off' => in_array($d->dayOfWeek, $off, true), 'holiday' => Holiday::isHoliday($d)];
        }

        return $out;
    }

    public function show(Request $request)
    {
        $me = $request->user();
        $m = $this->month($request->query('month'));
        $plan = TourPlan::firstOrNew(['user_id' => $me->id, 'month' => $m->format('Y-m')], ['status' => 'draft', 'days' => []]);

        return view('field.tour', ['plan' => $plan, 'm' => $m, 'dates' => self::dates($m), 'mine' => true,
            'partners' => User::active()->whereKeyNot($me->id)->whereIn('role', ['manager', 'admin', 'rep'])->orderBy('name')->get(['id', 'name'])]);
    }

    public function save(Request $request)
    {
        $me = $request->user();
        $data = $request->validate(['month' => ['required', 'regex:/^\d{4}-\d{2}$/'], 'area' => ['nullable', 'array'], 'area.*' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'array'], 'note.*' => ['nullable', 'string', 'max:200'], 'with' => ['nullable', 'array'], 'with.*' => ['nullable', 'integer'],
            'send' => ['nullable', 'boolean']]);
        $m = $this->month($data['month']);
        $plan = TourPlan::firstOrNew(['user_id' => $me->id, 'month' => $m->format('Y-m')], ['status' => 'draft']);
        if ($plan->exists && ! $plan->editable()) {
            return back()->withErrors(['month' => __('This plan has been sent. Ask your manager to send it back if something must change.')]);
        }
        $days = [];
        foreach (self::dates($m) as $x) {
            $k = $x['date']->toDateString();
            $area = trim((string) ($data['area'][$k] ?? ''));
            $note = trim((string) ($data['note'][$k] ?? ''));
            $with = (int) ($data['with'][$k] ?? 0) ?: null;
            if ($area !== '' || $note !== '' || $with) {
                $days[$k] = ['area' => $area, 'note' => $note, 'with' => $with];
            }
        }
        $plan->days = $days;
        if ($request->boolean('send')) {
            if ($days === []) {
                return back()->withErrors(['month' => __('Fill the plan for at least one day.')]);
            }
            $plan->fill(['status' => 'submitted', 'submitted_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null]);
            $plan->save();
            $to = collect([$me->manager_id ? User::active()->find($me->manager_id) : null])->filter();
            if ($to->isEmpty()) {
                $to = User::active()->where('role', 'admin')->whereKeyNot($me->id)->get();
            }
            \Illuminate\Support\Facades\Notification::send($to, new HrAlert('tour_submitted', ['plan_id' => $plan->id, 'name' => $me->name, 'month' => $m->format('M Y')]));
            AuditLog::record('tour.submit', "tour_plan:{$plan->id}");

            return redirect()->route('tour', ['month' => $m->format('Y-m')])->with('ok', __('Tour plan sent to your manager.'));
        }
        $plan->save();

        return redirect()->route('tour', ['month' => $m->format('Y-m')])->with('ok', __('Saved.'));
    }

    public function team(Request $request)
    {
        $me = $request->user();
        abort_unless($me->canManage(), 403);
        $m = $this->month($request->query('month'));
        $people = User::active()->visibleTo($me)->whereKeyNot($me->id)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get(['id', 'name']);

        return view('field.tour-team', ['m' => $m, 'people' => $people,
            'plans' => TourPlan::whereIn('user_id', $people->pluck('id'))->where('month', $m->format('Y-m'))->get()->keyBy('user_id')]);
    }

    public function view(Request $request, TourPlan $plan)
    {
        $me = $request->user();
        abort_unless($plan->user_id === $me->id || ($me->canManage() && $me->canSeeUser($plan->user_id)), 404);
        $m = CarbonImmutable::parse($plan->month.'-01');

        return view('field.tour', ['plan' => $plan->load('user:id,name'), 'm' => $m, 'dates' => self::dates($m), 'mine' => false,
            'partners' => User::whereIn('id', collect($plan->days ?? [])->pluck('with')->filter())->get(['id', 'name']),
            'canReview' => $plan->status === 'submitted' && $plan->user_id !== $me->id && $me->canManage() && $me->canSeeUser($plan->user_id)]);
    }

    public function review(Request $request, TourPlan $plan)
    {
        $me = $request->user();
        abort_unless($plan->status === 'submitted' && $plan->user_id !== $me->id && $me->canManage() && $me->canSeeUser($plan->user_id), 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['nullable', 'string', 'max:500']]);
        if ($data['decision'] === 'reject' && ! filled($data['note'] ?? null)) {
            return back()->withErrors(['note' => __('Write what must be corrected.')]);
        }
        $plan->update(['status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'reviewed_by' => $me->id, 'reviewed_at' => now(), 'review_note' => $data['note'] ?? null]);
        $plan->user?->notify(new HrAlert('tour_reviewed', ['plan_id' => $plan->id, 'approved' => $data['decision'] === 'approve', 'month' => CarbonImmutable::parse($plan->month.'-01')->format('M Y'), 'by' => $me->name]));
        AuditLog::record('tour.'.$data['decision'], "tour_plan:{$plan->id}");

        return redirect()->route('tour.team', ['month' => $plan->month])->with('ok', $data['decision'] === 'approve' ? __('Tour plan approved.') : __('Tour plan sent back for correction.'));
    }
}
