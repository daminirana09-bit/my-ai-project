<?php

use App\Services\AttendanceService;
use App\Services\DailyAutomations;
use App\Services\SystemCheck;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Closes a day's attendance: absent for no punch, "single swipe" for only one punch.
Artisan::command('attendance:close {date?}', function (AttendanceService $service) {
    $date = CarbonImmutable::parse($this->argument('date') ?? 'today');
    $n = $service->closeDay($date);
    $this->info("Attendance closed for {$date->toDateString()}: {$n} people.");
})->purpose('Mark absent and single-swipe days');

Artisan::command('crm:automations', function (DailyAutomations $a) {
    $r = $a->run();
    $this->info("Follow-up tasks created: {$r['stale_tasks']}. Overdue alerts sent: {$r['overdue_alerts']}.");
})->purpose('Daily automations: stale-lead tasks and overdue follow-up alerts');

Artisan::command('crm:check', function (SystemCheck $check) {
    foreach ($check->run() as [$s, $name, $detail]) {
        $this->line(str_pad(strtoupper($s), 5).' '.$name.($detail !== '' ? '  ('.$detail.')' : ''));
    }
})->purpose('Check this installation (PHP, database, cron, security settings, WhatsApp)');

Artisan::command('leads:pull', function (\App\Services\Leads\Puller $puller) {
    foreach (\App\Models\LeadIntegration::where('enabled', true)->get() as $i) {
        if (! $i->canPull()) {
            continue;
        }
        $r = $puller->pull($i);
        $this->line($i->name().': '.($r['ok'] ? 'new '.$r['counts']['created'].', already in CRM '.$r['counts']['existing'] : $r['message']));
    }
})->purpose('Fetch new leads from IndiaMART, TradeIndia and portal API links');

// Starts scheduled broadcasts on time, and carries on those waiting for WhatsApp's daily limit.
Artisan::command('campaigns:due', function () {
    $n = 0;
    $free = \App\Models\Campaign::remainingToday();
    foreach (\App\Models\Campaign::where(fn ($q) => $q->where('status', 'scheduled')->where('scheduled_at', '<=', now()))
        ->orWhere(fn ($q) => $q->where('status', 'limit'))->orderBy('id')->get() as $c) {
        if ($c->status === 'limit' && $free === 0) {
            continue;
        }
        $c->update(['status' => 'sending']);
        \App\Jobs\SendCampaign::dispatch($c->id);
        $n++;
    }
    $this->info("Campaigns started or continued: {$n}.");
})->purpose('Start scheduled campaigns and continue those waiting for the daily limit');

// Automatic WhatsApp follow-ups (office hours, working days only).
Artisan::command('followups:run', function (\App\Services\WhatsApp\FollowupRunner $runner) {
    $r = $runner->run();
    $this->info("Follow-ups sent: {$r['sent']}, failed: {$r['failed']}, skipped: {$r['skipped']}.");
})->purpose('Send automatic WhatsApp follow-ups');

// Subscription: asks the Solvix Hub once a day for the latest state of this install's licence.
Artisan::command('licence:key {key}', function (\App\Services\Licence\ProductKey $product, string $key) {
    // Saves the one-time licence key for the website in APP_URL (used when Solvix installs the CRM).
    $problem = $product->save($key);
    $this->line($problem ?: 'Licence key saved: '.$product->state());

    return $problem ? 1 : 0;
})->purpose('Save the licence key from Solvix Web');

Artisan::command('licence:check', function (\App\Services\Licence\LicenceManager $licence) {
    if (! $licence->configured()) {
        $this->line('Not on a subscription.');

        return 0;
    }
    $problem = $licence->refresh();
    $this->line(($problem ?: 'OK').' · '.$licence->state());

    return 0;
})->purpose('Refresh this install\'s subscription from the Solvix Hub');

// Follow-up reminders (15 minutes before) and missed follow-up alerts.
Artisan::command('reminders:dispatch', function (\App\Services\Reminders $r) {
    $x = $r->run();
    $this->line("Reminders: {$x['soon']}, missed alerts: {$x['missed']}.");
})->purpose('Follow-up reminders and missed follow-up alerts');

// Daily reports of the field team: evening reminder, morning list of missing reports for managers.
Artisan::command('dcr:remind {when}', function (\App\Services\FieldReminders $r, string $when) {
    $n = $when === 'morning' ? $r->morning() : $r->evening();
    $this->line(($when === 'morning' ? 'Missing yesterday: ' : 'Reminded: ').$n);
})->purpose('Daily report reminders (evening | morning)');

// Smart lead score for every open lead (also updated after each call or update).
Artisan::command('leads:score', function (\App\Services\LeadScorer $s) {
    $this->line('Scored: '.$s->run());
})->purpose('Recalculate the smart lead score');

// Last resort when the only admin forgot the password and email is not set up (run over SSH).
Artisan::command('crm:reset-password {email}', function (string $email) {
    $u = \App\Models\User::where('email', strtolower(trim($email)))->first();
    if (! $u) {
        $this->error('No user with this email.');

        return 1;
    }
    $temp = \Illuminate\Support\Str::password(14, symbols: false);
    $u->forceFill(['password' => $temp, 'must_change_password' => true, 'active' => true])->save();
    \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $u->id)->delete();
    \App\Models\AuditLog::record('password.console_reset', 'user:'.$u->id);
    $this->info("Temporary password for {$u->email}: {$temp}");
    $this->line('They must choose their own password right after logging in.');
})->purpose('Give a user a temporary password (for a locked-out admin)');

// One cron line on the hosting runs all of this every minute: php artisan schedule:run
// Shared hosting (Hostinger and others) turns off proc_open, so every task runs inside the same PHP
// process with Artisan::call, never as a separate process. Each task notes when it last ran and
// whether it worked, for System check.
$task = fn (string $name, string $command, array $args = []) => function () use ($name, $command, $args) {
    // A closed subscription stops the CRM's own work (WhatsApp sends, follow-ups…); the licence check goes on.
    if (! app(\App\Services\Licence\ProductKey::class)->allowed()) {
        // No licence for this website: the CRM does none of its own work (sends, follow-ups…).
        Cache::put('crm:task:'.$name, ['at' => now()->toIso8601String(), 'ok' => true, 'error' => 'paused: no licence key for this website'], now()->addDays(3));

        return;
    }
    if ($name !== 'licence-check' && app(\App\Services\Licence\LicenceManager::class)->locked()) {
        Cache::put('crm:task:'.$name, ['at' => now()->toIso8601String(), 'ok' => true, 'error' => 'paused: subscription ended'], now()->addDays(3));

        return;
    }
    try {
        $code = Artisan::call($command, $args);
        Cache::put('crm:task:'.$name, ['at' => now()->toIso8601String(), 'ok' => $code === 0, 'error' => $code === 0 ? null : 'exit code '.$code], now()->addDays(3));
    } catch (Throwable $e) {
        Cache::put('crm:task:'.$name, ['at' => now()->toIso8601String(), 'ok' => false, 'error' => mb_substr($e->getMessage(), 0, 200)], now()->addDays(3));
        report($e);
    }
};
Schedule::call(fn () => Cache::put('crm:cron_last_run', now()->toIso8601String(), now()->addDay()))->everyMinute()->name('cron-heartbeat');
Schedule::call($task('attendance-close', 'attendance:close'))->dailyAt('23:50')->name('attendance-close');
Schedule::call($task('attendance-close-yesterday', 'attendance:close', ['date' => 'yesterday']))->dailyAt('00:10')->name('attendance-close-yesterday');
Schedule::call($task('automations', 'crm:automations'))->dailyAt('09:05')->name('automations');
Schedule::call($task('leads-pull', 'leads:pull'))->everyTenMinutes()->name('leads-pull')->withoutOverlapping(15);
// Last, because it may work for up to 50 seconds (WhatsApp campaigns and other background work).
Schedule::call($task('campaigns-due', 'campaigns:due'))->everyMinute()->name('campaigns-due')->withoutOverlapping(5);
Schedule::call($task('followups', 'followups:run'))->everyFifteenMinutes()->name('followups')->withoutOverlapping(14);
Schedule::call($task('licence-check', 'licence:check'))->dailyAt('03:17')->name('licence-check');
Schedule::call($task('reminders', 'reminders:dispatch'))->everyMinute()->name('reminders')->withoutOverlapping(5);
Schedule::call($task('dcr-evening', 'dcr:remind', ['when' => 'evening']))->dailyAt('19:07')->name('dcr-evening');
Schedule::call($task('dcr-morning', 'dcr:remind', ['when' => 'morning']))->dailyAt('10:07')->name('dcr-morning');
Schedule::call($task('lead-score', 'leads:score'))->dailyAt('02:41')->name('lead-score')->withoutOverlapping(60);
Schedule::call($task('queue', 'queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3]))->everyMinute()->name('queue')->withoutOverlapping(5);
