<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Notifications\HrAlert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Follow-up reminders, checked every minute: 15 minutes before a follow-up with a time, the
 * salesperson gets an alert (with a sound in the CRM, and an email if email is set up). A
 * follow-up missed by 30 minutes, with no call or update since, alerts the salesperson and
 * their manager once.
 */
class Reminders
{
    public const BEFORE_MINUTES = 15;

    public const MISSED_AFTER_MINUTES = 30;

    /** @return array{soon: int, missed: int} */
    public function run(): array
    {
        $open = ['new', 'contacted', 'interested', 'quote_sent', 'negotiation'];
        $soon = 0;
        $missed = 0;
        foreach (Lead::with('owner')->whereIn('status', $open)->whereNotNull('owner_id')->whereNull('reminded_at')->whereNotNull('next_follow_up_time')
            ->whereDate('next_follow_up_on', today())->get() as $l) {
            $at = $this->at($l);
            if ($at->between(now()->subMinute(), now()->addMinutes(self::BEFORE_MINUTES))) {
                $l->forceFill(['reminded_at' => now()])->saveQuietly();
                if ($l->owner?->active) {
                    $l->owner->notify(new HrAlert('followup_soon', ['lead_id' => $l->id, 'firm' => $l->firm_name, 'time' => $at->format('h:i A')]));
                    $this->email($l->owner, __('Follow-up at :t: :firm', ['t' => $at->format('h:i A'), 'firm' => $l->firm_name]),
                        __('Reminder: call :firm (:city) at :t. Open the CRM: :url', ['firm' => $l->firm_name, 'city' => $l->city ?: '—', 't' => $at->format('h:i A'), 'url' => route('leads.show', $l)]));
                    $soon++;
                }
            }
        }
        foreach (Lead::with('owner')->whereIn('status', $open)->whereNotNull('owner_id')->whereNull('missed_alert_at')
            ->whereDate('next_follow_up_on', '<=', today())->whereDate('next_follow_up_on', '>=', today()->subDays(3))->get() as $l) {
            $at = $this->at($l, true);
            if ($at->gt(now()->subMinutes(self::MISSED_AFTER_MINUTES))) {
                continue;
            }
            $since = $l->next_follow_up_time ? $at->copy()->subHours(2) : $at->copy()->startOfDay();
            if ($l->last_contact_at && $l->last_contact_at->gte($since)) {
                continue; // they did contact the client around the time
            }
            $l->forceFill(['missed_alert_at' => now()])->saveQuietly();
            $people = collect([$l->owner, $l->owner?->manager_id ? User::active()->find($l->owner->manager_id) : null])->filter(fn ($u) => $u?->active);
            Notification::send($people, new HrAlert('followup_missed', ['lead_id' => $l->id, 'firm' => $l->firm_name, 'rep' => $l->owner?->name, 'time' => $at->format('d M, h:i A')]));
            $missed++;
        }

        return ['soon' => $soon, 'missed' => $missed];
    }

    /** When the follow-up is due: its time; with only a date, any time that day (missed after office hours). */
    private function at(Lead $l, bool $forMissed = false): Carbon
    {
        $end = substr((string) (\App\Models\CompanySetting::current()?->office_end ?: '18:30'), 0, 5);

        return Carbon::parse($l->next_follow_up_on->toDateString().' '.($l->next_follow_up_time ? substr((string) $l->next_follow_up_time, 0, 5) : ($forMissed ? $end : '10:00')));
    }

    private function email(User $u, string $subject, string $body): void
    {
        if (! filter_var($u->email, FILTER_VALIDATE_EMAIL) || ! MailSettings::apply()) {
            return;
        }
        try {
            Mail::raw($body."\n\n— ".config('app.name').' · '.__('Designed & developed by Solvix Web · Damini Rana · +91 82190 60177'), fn ($m) => $m->to($u->email)->subject($subject));
        } catch (Throwable $e) {
            Log::warning('Reminder email failed', ['user' => $u->id, 'error' => $e->getMessage()]);
        }
    }
}
