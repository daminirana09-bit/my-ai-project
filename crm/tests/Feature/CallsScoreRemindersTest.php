<?php

namespace Tests\Feature;

use App\Jobs\DownloadRecording;
use App\Models\CompanySetting;
use App\Models\FollowupLog;
use App\Models\FollowupRule;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Services\Calls\Telephony;
use App\Services\LeadScorer;
use App\Services\Reminders;
use App\Services\WhatsApp\FollowupRunner;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/** Recorded calls (Exotel and other providers), the calling list, lead score, timed reminders, email and SMS follow-ups. */
class CallsScoreRemindersTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-12 11:00:00')); // Thursday, office hours
        $this->repA->update(['phone' => '9811100001']);
    }

    private function lead(array $extra = []): Lead
    {
        return Lead::create($extra + ['firm_name' => 'Sharma Medicos', 'contact_name' => 'Ramesh', 'phone' => '9876500001', 'email' => 'ramesh@sharma.test',
            'city' => 'Indore', 'status' => 'new', 'owner_id' => $this->repA->id]);
    }

    private function exotel(): void
    {
        $this->actingAs($this->admin)->post('/calling', ['provider' => 'exotel', 'sid' => 'acme1', 'api_key' => 'k123', 'api_token' => 'tok456', 'subdomain' => 'api.in.exotel.com',
            'caller_id' => '08047000000', 'sms_provider' => 'none'])->assertSessionHas('ok');
        CompanySetting::forget();
    }

    // ---------- calls ----------

    public function test_click_to_call_rings_the_rep_then_the_client_and_saves_the_recording(): void
    {
        Queue::fake();
        $lead = $this->lead();
        $this->actingAs($this->repA)->post("/leads/{$lead->id}/call")->assertSessionHasErrors('call'); // not set up yet

        $this->exotel();
        $raw = (string) DB::table('company_settings')->value('telephony_config');
        $this->assertStringNotContainsString('tok456', $raw, 'token stored encrypted');
        $this->actingAs($this->admin)->get('/calling')->assertOk()->assertDontSee('tok456');

        Http::fake(['api.in.exotel.com/*' => Http::response(['Call' => ['Sid' => 'CA123', 'Status' => 'in-progress']])]);
        $this->actingAs($this->repA)->post("/leads/{$lead->id}/call")->assertSessionHas('ok');
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/v1/Accounts/acme1/Calls/connect.json')
            && $r['From'] === '09811100001' && $r['To'] === '09876500001' && $r['Record'] === 'true' && str_contains($r['StatusCallback'], '/webhook/calls/exotel/'));
        $a = LeadActivity::where('call_sid', 'CA123')->sole();
        $this->assertSame(['call', 'out', 'ringing'], [$a->type, $a->direction, $a->call_status]);

        // Exotel tells us the call ended, with the recording
        $token = CompanySetting::current()->tel('webhook_token');
        $this->postJson("/webhook/calls/exotel/wrongtoken0000000000000000000000000000000", [])->assertNotFound();
        $this->postJson("/webhook/calls/exotel/{$token}", ['CallSid' => 'CA123', 'Status' => 'completed', 'ConversationDuration' => 95,
            'RecordingUrl' => 'https://recordings.exotel.com/acme1/CA123.mp3', 'CustomField' => (string) $a->id])->assertOk()->assertJson(['result' => 'saved']);
        $a->refresh();
        $this->assertSame(['connected', 95, 'completed'], [$a->outcome, $a->duration_seconds, $a->call_status]);
        $this->assertNotSame('https://recordings.exotel.com/acme1/CA123.mp3', DB::table('lead_activities')->where('id', $a->id)->value('recording_url'), 'link stored encrypted');
        Queue::assertPushed(DownloadRecording::class);
        $this->assertNotNull($lead->fresh()->last_contact_at);

        // Copy to our server, then play only for people who may see the client
        Http::fake(['recordings.exotel.com/*' => Http::response(str_repeat('A', 2048), 200, ['Content-Type' => 'audio/mpeg'])]);
        $this->assertTrue(app(Telephony::class)->download($a->fresh()));
        $a->refresh();
        Storage::disk('local')->assertExists($a->recording_path);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'recordings.exotel.com') && $r->hasHeader('Authorization'));
        $this->actingAs($this->repA)->get("/calls/{$a->id}/recording")->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
        $this->actingAs($this->manager)->get("/calls/{$a->id}/recording")->assertOk();
        $this->actingAs($this->repB)->get("/calls/{$a->id}/recording")->assertNotFound();
        $this->actingAs($this->otherTeamRep)->get("/calls/{$a->id}/recording")->assertNotFound();
        $this->actingAs($this->repA)->get("/leads/{$lead->id}")->assertOk()->assertSee("/calls/{$a->id}/recording", false)->assertSee('1m 35s');
    }

    public function test_other_providers_send_calls_to_the_link_and_new_numbers_become_leads(): void
    {
        Queue::fake();
        $this->actingAs($this->admin)->post('/calling', ['provider' => 'other', 'sms_provider' => 'none'])->assertSessionHas('ok');
        CompanySetting::forget();
        $url = app(Telephony::class)->receiveUrl('other');
        $known = $this->lead();

        // MyOperator-style: wrapped in "data"
        $this->postJson(parse_url($url, PHP_URL_PATH), ['data' => ['call_id' => 'mo-1', 'customer_number' => '+91 98765 00001', 'agent_number' => '9811100001',
            'status' => 'answered', 'duration' => '42', 'recording_url' => 'https://files.myoperator.test/rec/mo-1.mp3', 'direction' => 'outbound']])->assertOk()->assertJson(['result' => 'saved']);
        $a = LeadActivity::where('call_sid', 'mo-1')->sole();
        $this->assertSame([$known->id, $this->repA->id, 'connected', 42], [$a->lead_id, $a->user_id, $a->outcome, $a->duration_seconds]);

        // A new number calling the company: a lead from "Phone call"
        $this->postJson(parse_url($url, PHP_URL_PATH), ['callid' => 'kn-7', 'caller_number' => '09123400099', 'status' => 'missed', 'call_type' => 'incoming'])->assertJson(['result' => 'saved']);
        $new = Lead::where('phone_hash', Lead::hashPhone('9123400099'))->sole();
        $this->assertSame('Phone call', $new->source);
        $this->assertSame(['in', 'not_picked'], [LeadActivity::where('call_sid', 'kn-7')->value('direction'), LeadActivity::where('call_sid', 'kn-7')->value('outcome')]);
        $this->postJson(parse_url($url, PHP_URL_PATH), ['status' => 'answered'])->assertJson(['result' => 'no client number']);
    }

    public function test_recording_from_the_phone_can_be_attached_and_must_be_audio(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->repA)->post("/leads/{$lead->id}/activity", ['type' => 'call', 'outcome' => 'connected', 'note' => 'Wants price list',
            'recording' => UploadedFile::fake()->create('call.php', 10, 'application/x-php')])->assertSessionHasErrors('recording');
        $this->assertSame(0, LeadActivity::count());
        $this->actingAs($this->repA)->post("/leads/{$lead->id}/activity", ['type' => 'note', 'outcome' => 'connected', 'note' => 'Wants price list',
            'next_follow_up_on' => '2026-11-13', 'next_follow_up_time' => '16:30', 'recording' => UploadedFile::fake()->create('Call_2026.m4a', 50, 'audio/mp4')])->assertSessionHas('ok');
        $a = LeadActivity::where('type', 'call')->sole();
        $this->assertStringStartsWith('calls/', $a->recording_path);
        $this->assertStringEndsWith('.m4a', $a->recording_path);
        $this->assertSame('16:30', substr((string) $lead->fresh()->next_follow_up_time, 0, 5));
        $this->actingAs($this->repA)->get("/calls/{$a->id}/recording")->assertOk();
        $this->assertNotNull($lead->fresh()->score, 'scored after the update');
    }

    // ---------- calling list ----------

    public function test_calling_list_order_result_and_auto_next_call(): void
    {
        $late = $this->lead(['firm_name' => 'Late Follow-up', 'phone' => '9876500002', 'status' => 'contacted', 'next_follow_up_on' => '2026-11-10', 'last_contact_at' => now()->subDays(5)]);
        $today = $this->lead(['firm_name' => 'Due Today 3pm', 'phone' => '9876500003', 'status' => 'interested', 'next_follow_up_on' => '2026-11-12', 'next_follow_up_time' => '15:00', 'last_contact_at' => now()->subDays(2)]);
        $fresh = $this->lead(['firm_name' => 'Fresh Enquiry', 'phone' => '9876500004']);
        $this->lead(['firm_name' => 'Called Yesterday', 'phone' => '9876500005', 'status' => 'contacted', 'last_contact_at' => now()->subDay()]);
        $this->lead(['firm_name' => 'Someone Else', 'phone' => '9876500006', 'owner_id' => $this->repB->id]);
        $this->lead(['firm_name' => 'Closed', 'phone' => '9876500007', 'status' => 'won']);

        $page = $this->actingAs($this->repA)->get('/dialer')->assertOk();
        $page->assertSeeInOrder(['Late Follow-up', 'Due Today 3pm', 'Fresh Enquiry'])->assertDontSee('Someone Else')->assertDontSee('Called Yesterday')->assertDontSee('Closed');

        // Not picked: tried again tomorrow, next client comes up
        $this->post("/dialer/{$late->id}/log", ['outcome' => 'not_picked'])->assertRedirect('/dialer');
        $this->assertSame('2026-11-13', $late->fresh()->next_follow_up_on->toDateString());
        $this->get('/dialer')->assertSeeInOrder(['Due Today 3pm', 'Fresh Enquiry']);

        // Connected, interested, follow-up set; auto-call of the next one with Exotel
        $this->exotel();
        Http::fake(['api.in.exotel.com/*' => Http::response(['Call' => ['Sid' => 'CA9']])]);
        $this->actingAs($this->repA)->post("/dialer/{$today->id}/log", ['outcome' => 'connected', 'note' => 'Order next week', 'status' => 'negotiation',
            'next_follow_up_on' => '2026-11-18', 'next_follow_up_time' => '11:00', 'auto' => 1])->assertSessionHas('ok');
        $this->assertSame('negotiation', $today->fresh()->status);
        Http::assertSent(fn (HttpRequest $r) => $r['To'] === '09876500004');
        $this->assertSame($fresh->id, LeadActivity::where('call_sid', 'CA9')->value('lead_id'));
        // The result for that placed call goes on the same entry
        $this->post("/dialer/{$fresh->id}/log", ['outcome' => 'call_back', 'note' => 'Call after lunch'])->assertRedirect();
        $this->assertSame('call_back', LeadActivity::where('call_sid', 'CA9')->value('outcome'));

        // Skip and start again
        $this->post("/dialer/{$late->id}/skip");
        $this->actingAs($this->repB)->post("/dialer/{$late->id}/log", ['outcome' => 'connected'])->assertNotFound();
        $this->actingAs($this->repA)->post('/dialer/restart')->assertRedirect('/dialer');
    }

    // ---------- lead score ----------

    public function test_score_learns_from_won_deals_and_explains_itself(): void
    {
        foreach (range(1, 6) as $i) {
            $this->lead(['firm_name' => "IM won {$i}", 'phone' => '98000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'source' => 'IndiaMART', 'status' => $i <= 5 ? 'won' : 'lost']);
            $this->lead(['firm_name' => "FB lost {$i}", 'phone' => '98100000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'source' => 'Facebook', 'status' => $i <= 1 ? 'won' : 'lost']);
        }
        $im = $this->lead(['firm_name' => 'IM open', 'phone' => '9822200001', 'source' => 'IndiaMART', 'status' => 'interested', 'temperature' => 'hot', 'last_contact_at' => now()->subDay()]);
        $fb = $this->lead(['firm_name' => 'FB open', 'phone' => '9822200002', 'source' => 'Facebook', 'status' => 'interested', 'last_contact_at' => now()->subDays(40)]);
        LeadActivity::create(['lead_id' => $im->id, 'user_id' => $this->repA->id, 'type' => 'call', 'outcome' => 'connected', 'occurred_at' => now()->subDays(2)]);

        $n = app(LeadScorer::class)->run();
        $this->assertSame(2, $n);
        $im->refresh();
        $fb->refresh();
        $this->assertGreaterThan($fb->score, $im->score);
        $this->assertGreaterThanOrEqual(1, $fb->score);
        $this->assertLessThanOrEqual(99, $im->score);
        $this->assertSame(100, Lead::where('firm_name', 'IM won 1')->value('score'));
        $this->assertSame(0, Lead::where('firm_name', 'FB lost 2')->value('score'));
        $keys = array_column($im->score_reasons, 0);
        $this->assertContains('Leads from :source win :rate% here', $keys);
        $this->assertContains('Calls picked up this month', $keys);
        $this->assertContains('No contact for :n days', array_column($fb->score_reasons, 0));

        $this->actingAs($this->repA)->get('/leads?sort=score')->assertOk()->assertSeeInOrder(['IM open', 'FB open']);
        $this->actingAs($this->repA)->get("/leads/{$im->id}")->assertOk()->assertSee('Lead score')->assertSee('Leads from IndiaMART win 83% here');
        $this->actingAs($this->repA)->get('/')->assertOk()->assertSee('Call these now')->assertSeeInOrder(['IM open', 'FB open'])->assertSee('Where leads come from');
        $this->actingAs($this->repB)->get('/')->assertOk()->assertDontSee('IM open');
    }

    // ---------- reminders ----------

    public function test_timed_reminder_before_and_missed_alert_to_the_manager(): void
    {
        $l = $this->lead(['status' => 'contacted', 'next_follow_up_on' => '2026-11-12', 'next_follow_up_time' => '11:10']);
        $dateOnly = $this->lead(['firm_name' => 'Any Time Today', 'phone' => '9876500009', 'status' => 'contacted', 'next_follow_up_on' => '2026-11-12']);
        $r = app(Reminders::class);
        $this->assertSame(['soon' => 1, 'missed' => 0], $r->run());
        $this->assertSame('followup_soon', $this->repA->notifications()->first()->data['kind']);
        $this->assertSame(['soon' => 0, 'missed' => 0], $r->run(), 'once');

        $this->actingAs($this->repA)->getJson('/notifications/poll')->assertOk()->assertJson(['count' => 1, 'loud' => true])
            ->assertJsonFragment(['title' => 'Follow-up at 11:10 AM: Sharma Medicos']);

        // 11:45, nobody called: rep and manager are told, once
        $this->travelTo(Carbon::parse('2026-11-12 11:45:00'));
        $this->assertSame(['soon' => 0, 'missed' => 1], $r->run());
        $this->assertSame('followup_missed', $this->manager->notifications()->first()->data['kind']);
        $this->assertSame(['soon' => 0, 'missed' => 0], $r->run());

        // A date without a time is missed only after office hours, unless they called that day
        $this->travelTo(Carbon::parse('2026-11-12 19:10:00'));
        $this->assertSame(1, $r->run()['missed']);
        $this->assertSame('Any Time Today', $this->manager->notifications()->latest()->first()->data['firm']);

        // Moving the follow-up starts the reminders afresh
        $l->fresh()->update(['next_follow_up_on' => '2026-11-13', 'next_follow_up_time' => '10:00']);
        $this->assertNull($l->fresh()->reminded_at);
        $this->assertNull($l->fresh()->missed_alert_at);
        $this->travelTo(Carbon::parse('2026-11-13 09:50:00'));
        $this->assertSame(1, $r->run()['soon']);
        $this->actingAs($this->repB)->getJson('/notifications/poll')->assertJson(['count' => 0]);
    }

    // ---------- email and SMS follow-ups ----------

    public function test_email_and_sms_follow_ups(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']); // no email set up yet
        $a = $this->lead(['status' => 'contacted', 'next_follow_up_on' => '2026-11-12']);
        $this->lead(['firm_name' => 'No Email', 'phone' => '9876500002', 'email' => null, 'status' => 'contacted', 'next_follow_up_on' => '2026-11-12']);

        // Rules page validation per channel
        $base = ['trigger' => 'follow_up_due', 'after' => 0, 'repeat_days' => 7];
        $this->actingAs($this->admin)->post('/followups', $base + ['name' => 'Mail', 'channel' => 'email', 'text' => 'Hi'])->assertSessionHasErrors('email_subject');
        $this->post('/followups', $base + ['name' => 'Txt', 'channel' => 'sms'])->assertSessionHasErrors('sms_template_id');
        $this->post('/followups', $base + ['name' => 'Quotation email', 'channel' => 'email', 'email_subject' => 'Your quotation from {company}',
            'text' => 'Namaste {name}, any questions about our quotation?'])->assertSessionHas('ok');
        $this->post('/followups', $base + ['name' => 'SMS nudge', 'channel' => 'sms', 'sms_template_id' => '1207160000000000001', 'var' => ['contact_name', 'company']])->assertSessionHas('ok');
        $this->get('/followups')->assertOk()->assertSee('Quotation email')->assertSee('1207160000000000001');

        // Email not set up, SMS not set up: nothing goes, nothing is logged
        $this->assertSame(['sent' => 0, 'failed' => 0, 'skipped' => 0], app(FollowupRunner::class)->run());

        CompanySetting::current()->update(['mail_config' => ['host' => 'smtp.test', 'port' => 587, 'username' => 'u', 'password' => 'p', 'encryption' => 'tls', 'from_address' => 'sales@test.test', 'from_name' => 'Test']]);
        $this->actingAs($this->admin)->post('/calling', ['provider' => 'none', 'sms_provider' => 'msg91', 'sms_key' => 'authkey99', 'sms_sender' => 'TSTPHR'])->assertSessionHas('ok');
        CompanySetting::forget();
        Http::fake(['control.msg91.com/*' => Http::response(['type' => 'success', 'message' => 'ok'])]);

        $done = app(FollowupRunner::class)->run();
        $this->assertSame(['sent' => 3, 'failed' => 0, 'skipped' => 0], $done); // email to 1 (other has none), SMS to 2
        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('authkey', 'authkey99') && $r['template_id'] === '1207160000000000001'
            && $r['recipients'][0]['mobiles'] === '919876500001' && $r['recipients'][0]['var1'] === 'Ramesh' && $r['recipients'][0]['var2'] === 'Test Pharma Pvt Ltd');
        $this->assertSame(1, FollowupLog::where('channel', 'email')->count());
        $this->assertSame(2, FollowupLog::where('channel', 'sms')->count());
        $this->assertSame(1, LeadActivity::where('lead_id', $a->id)->where('note', 'like', 'Automatic email%')->count());
        $this->assertSame(['sent' => 0, 'failed' => 0, 'skipped' => 0], app(FollowupRunner::class)->run(), 'not again within the repeat days');
        $this->assertNotSame('authkey99', DB::table('company_settings')->value('sms_config'));
        $this->assertStringNotContainsString('authkey99', (string) DB::table('company_settings')->value('sms_config'));
        $this->assertSame(1, FollowupRule::where('channel', 'email')->count());
    }

    public function test_calling_settings_are_admin_only(): void
    {
        $this->actingAs($this->manager)->get('/calling')->assertForbidden();
        $this->actingAs($this->repA)->post('/calling', ['provider' => 'other', 'sms_provider' => 'none'])->assertForbidden();
        $this->actingAs($this->admin)->get('/calling')->assertOk()->assertSee('/webhook/calls/other/', false);
    }
}
