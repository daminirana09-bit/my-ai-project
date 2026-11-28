<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\DailyReport;
use App\Models\DailyReportEntry;
use App\Models\FieldContact;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Monthly field work of each person: reports sent, visits by kind, coverage of doctors, orders and samples. */
class FieldReport
{
    /** Working days of the month up to today (weekly off and holidays left out). */
    public static function workingDays(CarbonImmutable $m): Collection
    {
        $off = CompanySetting::current()->weeklyOffDays();
        $end = $m->endOfMonth()->min(CarbonImmutable::today());
        $out = collect();
        for ($d = $m->startOfMonth(); $d->lte($end); $d = $d->addDay()) {
            if (! in_array($d->dayOfWeek, $off, true) && ! Holiday::isHoliday($d)) {
                $out->push($d->toDateString());
            }
        }

        return $out;
    }

    /** Days a person was on approved leave in the month. */
    public static function leaveDays(int $userId, CarbonImmutable $m): Collection
    {
        return LeaveRequest::where('user_id', $userId)->where('status', 'approved')
            ->whereDate('from_date', '<=', $m->endOfMonth())->whereDate('to_date', '>=', $m->startOfMonth())->get()
            ->flatMap(function ($l) {
                $days = [];
                for ($d = CarbonImmutable::parse($l->from_date); $d->lte(CarbonImmutable::parse($l->to_date)); $d = $d->addDay()) {
                    $days[] = $d->toDateString();
                }

                return $days;
            })->unique()->values();
    }

    public function rows(Collection $people, CarbonImmutable $m): Collection
    {
        $from = $m->startOfMonth()->toDateString();
        $to = $m->endOfMonth()->toDateString();
        $work = self::workingDays($m);
        $reports = DailyReport::whereIn('user_id', $people->pluck('id'))->whereBetween('date', [$from, $to])->get()->groupBy('user_id');
        $entries = DailyReportEntry::query()->join('daily_reports', 'daily_reports.id', '=', 'daily_report_entries.daily_report_id')
            ->whereIn('daily_reports.user_id', $people->pluck('id'))->whereBetween('daily_reports.date', [$from, $to])
            ->get(['daily_reports.user_id', 'daily_report_entries.kind', 'daily_report_entries.field_contact_id', 'daily_report_entries.order_value', 'daily_report_entries.samples'])
            ->groupBy('user_id');
        $doctors = CompanySetting::current()->fieldDoctors();
        $contacts = $doctors ? FieldContact::whereIn('owner_id', $people->pluck('id'))->where('active', true)->get(['id', 'owner_id', 'class'])->groupBy('owner_id') : collect();

        return $people->map(function (User $u) use ($reports, $entries, $work, $m, $contacts) {
            $r = $reports[$u->id] ?? collect();
            $e = $entries[$u->id] ?? collect();
            $sent = $r->whereIn('status', ['submitted', 'approved'])->map(fn ($x) => $x->date->toDateString());
            $leave = self::leaveDays($u->id, $m);
            $missed = $work->reject(fn ($d) => $sent->contains($d) || $leave->contains($d) || $d === CarbonImmutable::today()->toDateString())->values();
            $mine = $contacts[$u->id] ?? collect();
            $met = $e->whereNotNull('field_contact_id')->countBy('field_contact_id');
            $covered = $mine->filter(fn ($c) => ($met[$c->id] ?? 0) >= CompanySetting::current()->fieldVisits($c->class))->count();

            return (object) [
                'user' => $u,
                'sent' => $sent->count(), 'approved' => $r->where('status', 'approved')->count(), 'missed' => $missed,
                'visits' => $e->count(), 'doctor' => $e->where('kind', 'doctor')->count(), 'chemist' => $e->where('kind', 'chemist')->count(),
                'stockist' => $e->where('kind', 'stockist')->count(), 'client' => $e->whereIn('kind', ['lead', 'other', 'hospital'])->count(),
                'per_day' => $sent->count() ? round($e->count() / $sent->count(), 1) : 0,
                'pob' => (float) $e->sum('order_value'),
                'samples' => (int) $e->sum(fn ($x) => collect(is_array($x->samples) ? $x->samples : (json_decode((string) $x->samples, true) ?: []))->sum('qty')),
                'contacts' => $mine->count(), 'covered' => $covered, 'coverage' => $mine->count() ? (int) round($covered * 100 / $mine->count()) : null,
            ];
        });
    }
}
