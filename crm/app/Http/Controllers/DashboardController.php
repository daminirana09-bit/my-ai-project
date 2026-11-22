<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDay;
use App\Models\Lead;
use App\Models\LeadClash;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\DashboardStats;
use App\Services\SalesReport;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SalesReport $report, DashboardStats $stats, AttendanceService $attendance)
    {
        $me = $request->user();
        if ($me->isHr()) {
            return redirect()->route('hr.dashboard'); // HR works with people, not clients
        }
        $people = $me->isRep() ? collect([$me]) : User::active()->visibleTo($me)->where('role', '!=', 'admin')->orderBy('name')->get();
        $rows = $report->rows($people, now()->format('Y-m'));
        $ids = $me->visibleUserIds();
        $bySource = Lead::visibleTo($me)->where('created_at', '>=', now()->subDays(90))
            ->selectRaw("COALESCE(NULLIF(source, ''), '-') as src, COUNT(*) as n")->groupBy('src')->orderByDesc('n')->get();
        $sources = $bySource->take(5)->map(fn ($r) => ['label' => $r->src, 'n' => (int) $r->n])->values();
        if ($bySource->count() > 5) {
            $sources->push(['label' => __('Other'), 'n' => (int) $bySource->slice(5)->sum('n')]);
        }

        return view('dashboard', [
            'k' => $stats->kpis($me),
            'rows' => $rows,
            'totals' => (object) [
                'target' => $rows->sum('target'), 'achieved' => $rows->sum('achieved'), 'pending_orders' => $rows->sum('pending_orders'),
                'remaining' => $rows->sum('remaining'), 'calls_today' => $rows->sum('calls_today'), 'calls_week' => $rows->sum('calls_week'),
            ],
            'team' => $me->canManage() ? $stats->teamReport($people) : collect(),
            'follow' => $stats->followUps($people),
            'latest' => $stats->latestLeads($me),
            'sources' => $sources,
            'callNow' => Lead::visibleTo($me)->whereIn('status', ['new', 'contacted', 'interested', 'quote_sent', 'negotiation'])->whereNotNull('score')
                ->whereNotNull('phone_hash')->orderByDesc('score')->orderBy('id')->limit(6)->get(['id', 'firm_name', 'city', 'status', 'score', 'owner_id']),
            'reminders' => $stats->reminders($me),
            'tasks' => $stats->taskCounts($me),
            'clashes' => $me->canManage()
                ? LeadClash::where('status', 'open')->with(['lead', 'existingOwner', 'otherUser'])
                    ->when($ids !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('existing_owner_id', $ids)->orWhereIn('other_user_id', $ids)))
                    ->latest()->limit(5)->get()
                : collect(),
            'todayAttendance' => AttendanceDay::whereIn('user_id', $people->pluck('id'))->whereDate('date', today())->get()->keyBy('user_id'),
            'myToday' => AttendanceDay::where('user_id', $me->id)->whereDate('date', today())->first(),
        ]);
    }
}
