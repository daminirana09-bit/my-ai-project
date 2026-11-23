<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Lead;
use Illuminate\Support\Carbon;

/** New leads from every platform wait for the admin and managers, who give them to the team. */
class IncomingLeadsTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-23 14:26:48'));
        CompanySetting::current()->update(['lead_capture_token' => str_repeat('a', 40)]);
        CompanySetting::forget();
    }

    private function enquiry(string $name, string $phone, array $extra = []): void
    {
        $this->postJson('/webhook/lead/'.str_repeat('a', 40), $extra + ['name' => $name, 'phone' => $phone, 'firm' => $name.' Pharma', 'city' => 'Indore',
            'email' => strtolower($name).'@client.test', 'product' => 'Derma range', 'message' => 'Please send the price list'])->assertOk();
    }

    public function test_new_leads_wait_for_admin_and_managers_with_time_platform_and_full_details(): void
    {
        $this->enquiry('Ramesh', '9876500011', ['utm_source' => 'google', 'gclid' => 'abc']);
        $lead = Lead::sole();
        $this->assertNull($lead->owner_id, 'nobody gets it until someone gives it out');
        $this->assertSame('new_lead', $this->admin->notifications()->first()->data['kind']);
        $this->assertSame('new_lead', $this->manager->notifications()->first()->data['kind']);
        $this->assertSame(0, $this->repA->notifications()->count());

        $this->actingAs($this->repA)->get('/new-leads')->assertForbidden();
        $this->actingAs($this->repA)->get("/leads/{$lead->id}")->assertNotFound();
        $this->actingAs($this->manager)->get('/new-leads')->assertOk()
            ->assertSee('Ramesh Pharma')->assertSee('9876500011')->assertSee('ramesh@client.test')->assertSee('Google Ads')
            ->assertSee('23 Nov 2026')->assertSee('02:26:48 PM')->assertSee('Derma range')->assertSee('Please send the price list')
            ->assertSee('Amit')->assertDontSee('Chetan'); // only the manager's own team to give it to
        $this->actingAs($this->manager)->get("/leads/{$lead->id}")->assertOk();
        $this->actingAs($this->manager)->get('/')->assertSee('New leads');
        $this->actingAs($this->manager)->getJson('/notifications/poll')->assertJson(['loud' => true, 'url' => route('leads.incoming')]);
    }

    public function test_manager_gives_leads_to_the_team_one_or_many(): void
    {
        $this->enquiry('Ramesh', '9876500011');
        $this->enquiry('Suresh', '9876500012');
        $this->enquiry('Mahesh', '9876500013');
        [$a, $b, $c] = Lead::orderBy('id')->get()->all();

        // Not to someone outside the manager's team
        $this->actingAs($this->manager)->post('/new-leads/assign', ['lead_ids' => [$a->id], 'owner_id' => $this->otherTeamRep->id])->assertSessionHasErrors('owner_id');
        $this->post('/new-leads/assign', ['owner_id' => $this->repA->id])->assertSessionHasErrors('lead_ids');

        $this->post('/new-leads/assign', ['lead_ids' => [$a->id], 'owner_id' => $this->repA->id])->assertSessionHas('ok');
        $this->assertSame($this->repA->id, $a->fresh()->owner_id);
        $this->assertSame('lead_assigned', $this->repA->notifications()->first()->data['kind']);
        $this->actingAs($this->repA)->get('/leads')->assertSee('Ramesh Pharma')->assertDontSee('Suresh Pharma');
        $this->actingAs($this->repA)->getJson('/notifications/poll')->assertJsonFragment(['title' => 'New lead given to you: Ramesh Pharma']);

        // Many at once; one already given out is left as it is
        $this->actingAs($this->admin)->post('/new-leads/assign', ['lead_ids' => [$a->id, $b->id, $c->id], 'owner_id' => $this->repB->id])
            ->assertSessionHas('ok', '2 leads given to Bhavna. 1 were already given to someone.');
        $this->assertSame([$this->repA->id, $this->repB->id, $this->repB->id], Lead::orderBy('id')->pluck('owner_id')->all());
        $this->assertSame(2, $this->repB->notifications()->first()->data['count']);
        $this->actingAs($this->manager)->get('/new-leads')->assertSee('No new leads waiting');
        $this->get('/new-leads?show=assigned')->assertOk()->assertSee('Suresh Pharma')->assertSee('Bhavna');
        $this->assertSame(3, \App\Models\LeadActivity::where('type', 'assign')->count());
    }

    public function test_filters_and_automatic_giving_out_when_switched_on(): void
    {
        $this->enquiry('Ramesh', '9876500011');
        $this->travel(1)->days();
        $this->enquiry('Suresh', '9876500012', ['fbclid' => 'xyz']);
        $this->actingAs($this->admin)->get('/new-leads?from=2026-11-24')->assertSee('Suresh Pharma')->assertDontSee('Ramesh Pharma');
        $this->get('/new-leads?source=Website')->assertSee('Ramesh Pharma')->assertDontSee('Suresh Pharma');

        // A company that wants round-robin can still switch it on (Automations)
        $c = CompanySetting::current();
        $c->update(['automations' => array_merge($c->automations ?? [], ['auto_assign_new_leads' => true])]);
        CompanySetting::forget();
        $this->enquiry('Mahesh', '9876500013');
        $this->assertContains(Lead::where('phone_hash', Lead::hashPhone('9876500013'))->value('owner_id'), [$this->repA->id, $this->repB->id, $this->otherTeamRep->id]);
    }
}
