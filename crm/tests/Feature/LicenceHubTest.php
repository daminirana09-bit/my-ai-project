<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Hub\HubLicence;
use App\Models\Hub\HubPayment;
use App\Models\Hub\HubPlan;
use App\Models\User;
use App\Services\Licence\LicenceManager;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/** Subscription: Solvix Hub (plans, keys, payments, Razorpay) and the customer CRM's licence checks. */
class LicenceHubTest extends CrmTestCase
{
    /** A fixed answer instead of asking the Hub (for requests made inside a page). */
    private ?array $answer = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 10:00:00'));
        config(['licence.hub' => true, 'licence.server' => 'https://hub.solvix.test', 'app.url' => 'https://crm.client.test']);
        // The customer CRM's calls go to this same app's Hub API.
        Http::fake(function (HttpRequest $r) {
            if ($this->answer !== null) {
                return Http::response($this->answer);
            }
            if (! str_starts_with($r->url(), 'https://hub.solvix.test/api/licence/')) {
                return Http::response(['error' => 'unexpected'], 500);
            }
            $res = $this->postJson('/api/licence/'.basename(parse_url($r->url(), PHP_URL_PATH)), $r->data());

            return Http::response($res->json(), $res->status());
        });
    }

    private function lm(): LicenceManager
    {
        CompanySetting::forget();

        return app(LicenceManager::class);
    }

    private function plan(): HubPlan
    {
        $this->actingAs($this->admin)->post('/hub/plans', ['name' => 'Starter', 'price_monthly' => 999, 'price_yearly' => 7999, 'max_users' => 8, 'features' => 'Everything'])->assertSessionHas('ok');

        return HubPlan::sole();
    }

    private function customer(int $trialDays = 0): HubLicence
    {
        $plan = $this->plan();
        $this->actingAs($this->admin)->post('/hub/customers', ['company' => 'Zenith Pharma', 'phone' => '9876500001', 'hub_plan_id' => $plan->id, 'period' => 'monthly', 'trial_days' => $trialDays])
            ->assertRedirect()->assertSessionHas('ok');

        return HubLicence::sole();
    }

    public function test_hub_issues_a_key_the_customer_activates_it_and_one_key_works_on_one_site(): void
    {
        $l = $this->customer(5);
        $this->assertMatchesRegularExpression('/^SLX(-[A-HJ-NP-Z2-9]{4}){4}$/', $l->key);
        $this->assertNotSame($l->key, \DB::table('hub_licences')->value('key'), 'key stored encrypted');
        $this->get("/hub/licences/{$l->id}")->assertOk()->assertSee($l->key);
        $this->get('/hub')->assertOk()->assertSee('Zenith Pharma');

        $lm = $this->lm();
        $this->assertSame('trial', $lm->state());
        $this->assertNotNull($lm->activate('SLX-AAAA-BBBB-CCCC-DDDD'));
        $this->assertNull($lm->activate(strtolower($l->key)), 'typed in small letters works');
        $lm = $this->lm();
        $this->assertSame('expiring', $lm->state()); // 5 free days < 10 warning days
        $this->assertSame(8, $lm->maxUsers());
        $this->assertSame('crm.client.test', $l->fresh()->domain);
        $this->assertNotNull($l->fresh()->install_id);

        // The same key on another website (a copied install) is refused.
        $other = $this->postJson('/api/licence/activate', ['key' => $l->key, 'domain' => 'crm.thief.test', 'install_id' => 'x']);
        $other->assertStatus(409)->assertJsonMissing(['payload']);
        // Solvix frees it for a move.
        $this->actingAs($this->admin)->post("/hub/licences/{$l->id}/reset-site")->assertSessionHas('ok');
        $this->assertNull($l->fresh()->domain);
    }

    public function test_payments_extend_the_period_and_the_customer_crm_picks_it_up(): void
    {
        $l = $this->customer(0);
        $this->assertNull($this->lm()->activate($l->key));
        $this->actingAs($this->admin)->post("/hub/licences/{$l->id}/payments", ['amount' => 999, 'method' => 'upi', 'reference' => 'UTR123', 'period' => 'monthly'])->assertSessionHas('ok');
        $this->assertSame('2026-12-02', $l->fresh()->valid_until->toDateString()); // 3 Nov → 2 Dec
        $this->actingAs($this->admin)->post("/hub/licences/{$l->id}/payments", ['amount' => 7999, 'method' => 'bank', 'period' => 'yearly'])->assertSessionHas('ok');
        $this->assertSame('2027-12-02', $l->fresh()->valid_until->toDateString());
        $this->assertSame(2, HubPayment::count());
        $this->assertSame(2, HubPayment::distinct('receipt_no')->count('receipt_no'));

        $lm = $this->lm();
        $this->assertNull($lm->refresh());
        $lm = $this->lm();
        $this->assertSame('active', $lm->state());
        $this->assertSame('2027-12-02', $lm->data()['valid_until']);
        $this->assertSame('yearly', $lm->data()['period']);
    }

    public function test_razorpay_webhook_needs_the_signature_and_counts_each_payment_once(): void
    {
        $l = $this->customer(0);
        $this->actingAs($this->admin)->post('/hub/settings', ['razorpay_key_id' => 'rzp_test_abc123', 'razorpay_key_secret' => 'sec', 'razorpay_webhook_secret' => 'whsec'])->assertSessionHas('ok');
        $this->assertNotSame('sec', \DB::table('company_settings')->value('hub_config') ?? '', 'stored encrypted');
        $this->assertStringNotContainsString('whsec', (string) \DB::table('company_settings')->value('hub_config'));

        $body = json_encode(['event' => 'payment_link.paid', 'payload' => [
            'payment_link' => ['entity' => ['notes' => ['licence_id' => (string) $l->id, 'period' => 'monthly']]],
            'payment' => ['entity' => ['id' => 'pay_ABC', 'amount' => 99900, 'method' => 'upi']],
        ]]);
        $send = fn (string $sig) => $this->call('POST', '/webhook/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig], $body);

        $send('bad')->assertStatus(403);
        $this->assertSame(0, HubPayment::count());
        $send(hash_hmac('sha256', $body, 'whsec'))->assertOk();
        $send(hash_hmac('sha256', $body, 'whsec'))->assertOk(); // Razorpay retries
        $this->assertSame(1, HubPayment::count());
        $this->assertSame('999.00', (string) HubPayment::sole()->amount);
        $this->assertSame('2026-12-02', $l->fresh()->valid_until->toDateString());
    }

    public function test_crm_closes_after_the_end_and_grace_days_and_opens_again_when_paid(): void
    {
        $l = $this->customer(0);
        $this->assertNull($this->lm()->activate($l->key)); // valid till today

        $this->travelTo(Carbon::parse('2026-11-06 10:00:00')); // ended 4 days ago, in the grace days
        $this->assertSame('grace', $this->lm()->state());
        $this->actingAs($this->repA)->get('/leads')->assertOk()->assertSee('The CRM closes in');

        $this->travelTo(Carbon::parse('2026-11-12 10:00:00'));
        $this->assertSame('expired', $this->lm()->state());
        $this->actingAs($this->repA)->get('/leads')->assertStatus(402)->assertSee('The CRM is closed for now');
        $this->actingAs($this->admin)->get('/leads')->assertRedirect('/subscription');
        $this->actingAs($this->admin)->get('/subscription')->assertOk()->assertSee('Pay / renew');

        // Paid at the Hub; the customer presses "Check now".
        $this->actingAs($this->admin)->post("/hub/licences/{$l->id}/payments", ['amount' => 999, 'method' => 'cash', 'period' => 'monthly'])->assertSessionHas('ok');
        $this->answer = app(\App\Services\Hub\Licences::class)->answer($l->fresh());
        $this->actingAs($this->admin)->post('/subscription/check')->assertSessionHas('ok');
        $this->answer = null;
        $this->assertSame('active', $this->lm()->state());
        $this->actingAs($this->repA)->get('/leads')->assertOk();

        // Suspended by Solvix
        $this->actingAs($this->admin)->put("/hub/licences/{$l->id}", ['company' => 'Zenith Pharma', 'hub_plan_id' => $l->hub_plan_id, 'period' => 'monthly',
            'status' => 'suspended', 'valid_until' => $l->fresh()->valid_until->toDateString()])->assertSessionHas('ok');
        $this->assertNull($this->lm()->refresh());
        $this->assertSame('suspended', $this->lm()->state());
        $this->actingAs($this->repA)->get('/')->assertStatus(402);
    }

    public function test_a_changed_answer_is_refused_and_the_trial_has_a_user_limit(): void
    {
        $l = $this->customer(0);
        $this->answer = ['payload' => json_encode(['status' => 'active', 'valid_until' => '2099-01-01']), 'sig' => 'forged'];
        $this->assertNotNull($this->lm()->activate($l->key));
        $this->assertSame('trial', $this->lm()->state());

        // Trial: 10 people with a login (6 exist)
        for ($i = 0; $i < 4; $i++) {
            User::factory()->create(['role' => 'rep']);
        }
        $this->actingAs($this->admin)->post('/users', ['name' => 'Eleventh', 'email' => 'e11@x.test', 'role' => 'rep', 'locale' => 'hing', 'active' => 1, 'password' => 'Secret12345'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(User::where('email', 'e11@x.test')->exists());

        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));
        $this->assertSame('trial_over', $this->lm()->state());
        $this->actingAs($this->repA)->get('/leads')->assertStatus(402);
    }

    public function test_without_a_licence_server_nothing_changes_and_hub_is_hidden(): void
    {
        config(['licence.server' => null, 'licence.hub' => false]);
        $this->assertSame('unmanaged', $this->lm()->state());
        $this->assertFalse($this->lm()->locked());
        $this->actingAs($this->admin)->get('/hub')->assertNotFound();
        $this->postJson('/api/licence/check', ['key' => 'SLX-AAAA-AAAA-AAAA-AAAA'])->assertNotFound();
        $this->actingAs($this->admin)->get('/')->assertOk()->assertDontSee('Customers &amp; licences', false);
        $this->actingAs($this->repA)->get('/hub')->assertForbidden();
    }

    public function test_only_admin_reaches_the_hub(): void
    {
        $this->actingAs($this->manager)->get('/hub')->assertForbidden();
        $this->actingAs($this->repA)->get('/hub/plans')->assertForbidden();
        $this->actingAs($this->repA)->get('/subscription')->assertForbidden();
    }
}
