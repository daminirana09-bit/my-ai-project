<?php

namespace App\Jobs;

use App\Models\LeadActivity;
use App\Services\Calls\Telephony;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Copies a call recording to this server, so it can be played even after the provider deletes it. */
class DownloadRecording implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 120;

    public function __construct(public int $activityId) {}

    public function handle(Telephony $t): void
    {
        $a = LeadActivity::find($this->activityId);
        if ($a && ! $t->download($a)) {
            $this->release(120); // the provider may still be preparing it
        }
    }
}
