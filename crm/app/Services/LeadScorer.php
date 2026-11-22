<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Quote;
use App\Models\WaMessage;
use Illuminate\Support\Collection;

/**
 * Smart lead score, 0–100: how likely this lead is to order. It learns from the company's own
 * won and lost deals (which sources and stages win here), and adds how engaged the client is
 * right now (replies on WhatsApp, calls picked up, visits, quotations) and how fresh the contact
 * is. Every score comes with its reasons, so a salesperson can see why.
 */
class LeadScorer
{
    private const STAGE = ['new' => 15, 'contacted' => 25, 'interested' => 42, 'quote_sent' => 55, 'negotiation' => 68];

    private ?array $sourceRates = null;

    private ?float $overall = null;

    /** Win rate per source over the last year (only sources with 5+ closed deals). */
    private function learn(): void
    {
        if ($this->sourceRates !== null) {
            return;
        }
        $rows = Lead::whereIn('status', ['won', 'lost'])->where('updated_at', '>=', now()->subYear())
            ->selectRaw("COALESCE(source, '') as src, SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won, COUNT(*) as n")->groupBy('src')->get();
        $n = (int) $rows->sum('n');
        $this->overall = $n ? (float) $rows->sum('won') / $n : null;
        $this->sourceRates = $rows->filter(fn ($r) => (int) $r->n >= 5)->mapWithKeys(fn ($r) => [$r->src => (float) $r->won / (int) $r->n])->all();
    }

    /** Scores these leads (all open ones when null) and saves the result. @return int how many */
    public function run(?Collection $leads = null): int
    {
        $this->learn();
        $count = 0;
        $query = $leads ? null : Lead::whereIn('status', array_keys(self::STAGE))->orderBy('id');
        $chunks = $leads ? [$leads] : null;
        $handle = function (Collection $chunk) use (&$count) {
            $ids = $chunk->pluck('id');
            $since14 = now()->subDays(14);
            $inbound = WaMessage::where('direction', 'in')->where('sent_at', '>=', $since14)->join('wa_conversations', 'wa_conversations.id', '=', 'wa_messages.wa_conversation_id')
                ->whereIn('wa_conversations.lead_id', $ids)->selectRaw('wa_conversations.lead_id as lid, COUNT(*) as n')->groupBy('wa_conversations.lead_id')->pluck('n', 'lid');
            $acts = LeadActivity::whereIn('lead_id', $ids)->where('occurred_at', '>=', now()->subDays(30))
                ->selectRaw("lead_id, SUM(CASE WHEN type = 'call' AND outcome = 'connected' THEN 1 ELSE 0 END) as calls, SUM(CASE WHEN type = 'visit' THEN 1 ELSE 0 END) as visits")
                ->groupBy('lead_id')->get()->keyBy('lead_id');
            $quotes = Quote::whereIn('lead_id', $ids)->where('status', 'sent')->pluck('lead_id')->flip();
            $median = (float) (Lead::whereNotNull('expected_value')->where('expected_value', '>', 0)->avg('expected_value') ?? 0);
            foreach ($chunk as $l) {
                [$score, $why] = $this->score($l, (int) ($inbound[$l->id] ?? 0), (int) ($acts[$l->id]->calls ?? 0), (int) ($acts[$l->id]->visits ?? 0), isset($quotes[$l->id]), $median);
                Lead::whereKey($l->id)->update(['score' => $score, 'score_reasons' => json_encode($why, JSON_UNESCAPED_UNICODE), 'scored_at' => now()]);
                $count++;
            }
        };
        if ($chunks) {
            $handle($leads);
        } else {
            $query->chunkById(300, $handle);
        }
        Lead::where('status', 'won')->where(fn ($q) => $q->whereNull('score')->orWhere('score', '<', 100))->update(['score' => 100, 'scored_at' => now()]);
        Lead::where('status', 'lost')->where(fn ($q) => $q->whereNull('score')->orWhere('score', '>', 0))->update(['score' => 0, 'scored_at' => now()]);

        return $count;
    }

    public function one(Lead $lead): void
    {
        if (isset(self::STAGE[$lead->status])) {
            $this->run(collect([$lead]));
        } else {
            Lead::whereKey($lead->id)->update(['score' => $lead->status === 'won' ? 100 : 0, 'scored_at' => now()]);
        }
    }

    /** @return array{0: int, 1: array<int, array{0: string, 1: int}>} */
    public function score(Lead $l, int $inbound, int $calls, int $visits, bool $quoted, float $avgValue): array
    {
        $this->learn();
        $why = [];
        $add = function (string $label, int $pts, array $params = []) use (&$why) {
            if ($pts !== 0) {
                $why[] = [$label, $pts, $params];
            }
        };
        $add('Stage: :stage', self::STAGE[$l->status] ?? 10, ['stage' => Lead::STATUSES[$l->status] ?? $l->status]);
        $rate = $this->sourceRates[$l->source ?? ''] ?? null;
        if ($rate !== null && $this->overall) {
            $add('Leads from :source win :rate% here', (int) max(-10, min(12, round(($rate - $this->overall) * 40))), ['source' => $l->source ?: '—', 'rate' => (int) round($rate * 100)]);
        }
        $profile = count(array_filter([$l->email, $l->city, $l->gstin, $l->requirement, $l->contact_name]));
        $add('Details known', min(8, $profile * 2));
        $add('Replied on WhatsApp in the last 14 days', $inbound >= 3 ? 12 : ($inbound >= 1 ? 8 : 0));
        $add('Calls picked up this month', min(10, $calls * 4));
        $add('Visited this month', min(8, $visits * 5));
        $add('Quotation sent', $quoted ? 6 : 0);
        if ($avgValue > 0 && (float) $l->expected_value > $avgValue) {
            $add('Bigger deal than usual', 5);
        }
        $add('Marked hot', $l->temperature === 'hot' ? 8 : 0);
        $add('Marked cold', $l->temperature === 'cold' ? -8 : 0);
        $last = $l->last_contact_at ?? $l->created_at;
        $days = $last ? (int) $last->diffInDays(now()) : 0;
        $add('No contact for :n days', $days > 30 ? -20 : ($days > 14 ? -10 : ($days > 7 ? -4 : 0)), ['n' => $days]);
        if ($l->next_follow_up_on && $l->next_follow_up_on->lt(today())) {
            $add('Follow-up is late', -5);
        }
        if ($l->created_at && $l->created_at->gt(now()->subDays(2)) && $l->status === 'new') {
            $add('New enquiry: call quickly', 10);
        }

        return [(int) max(1, min(99, array_sum(array_column($why, 1)))), $why];
    }
}
