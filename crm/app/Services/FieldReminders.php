<?php

namespace App\Services;

use App\Models\AttendancePunch;
use App\Models\CompanySetting;
use App\Models\DailyReport;
use App\Models\Holiday;
use App\Models\User;
use App\Notifications\HrAlert;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

/**
 * Evening: people in the field who worked today and have not sent their daily report get a reminder.
 * Morning: each manager hears who did not send yesterday's report (working days, not on leave).
 */
class FieldReminders
{
    private function workingDay(CarbonImmutable $d): bool
    {
        return ! in_array($d->dayOfWeek, CompanySetting::current()->weeklyOffDays(), true) && ! Holiday::isHoliday($d);
    }

    private function sentIds(CarbonImmutable $d)
    {
        return DailyReport::whereDate('date', $d)->whereIn('status', ['submitted', 'approved'])->pluck('user_id');
    }

    /** @return int people reminded */
    public function evening(): int
    {
        $d = CarbonImmutable::today();
        if (! CompanySetting::current()->fieldReminders() || ! $this->workingDay($d)) {
            return 0;
        }
        $worked = AttendancePunch::where('punched_at', '>=', $d->startOfDay())->distinct()->pluck('user_id');
        $people = User::active()->where('role', 'rep')->whereIn('id', $worked)->whereNotIn('id', $this->sentIds($d))->get();
        Notification::send($people, new HrAlert('dcr_reminder', ['date' => $d->toDateString()]));

        return $people->count();
    }

    /** @return int people missing */
    public function morning(): int
    {
        $d = CarbonImmutable::yesterday();
        if (! CompanySetting::current()->fieldReminders() || ! $this->workingDay($d)) {
            return 0;
        }
        $sent = $this->sentIds($d);
        $missing = User::active()->where('role', 'rep')->whereNotIn('id', $sent)->get()
            ->reject(fn (User $u) => FieldReport::leaveDays($u->id, $d->startOfMonth())->contains($d->toDateString()));
        foreach ($missing->groupBy('manager_id') as $managerId => $group) {
            $to = $managerId ? User::active()->whereKey($managerId)->get() : collect();
            if ($to->isEmpty()) {
                $to = User::active()->where('role', 'admin')->get();
            }
            Notification::send($to, new HrAlert('dcr_missing', ['date' => $d->format('d M'), 'names' => $group->pluck('name')->take(10)->implode(', '), 'count' => $group->count()]));
        }

        return $missing->count();
    }
}
