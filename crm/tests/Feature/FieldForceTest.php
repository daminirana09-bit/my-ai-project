<?php

namespace Tests\Feature;

use App\Models\AttendancePunch;
use App\Models\CompanySetting;
use App\Models\DailyReport;
use App\Models\FieldContact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\SampleMove;
use App\Models\TourPlan;
use App\Services\FieldReminders;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Field team (MR): doctors and chemists, daily reports with samples and orders, approvals, tour plan, field report. */
class FieldForceTest extends CrmTestCase
{
    private Product $p1;

    private Product $p2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-12 18:00:00')); // Thursday
        $this->p1 = Product::create(['name' => 'Dermacool Cream', 'rate' => 120, 'gst_percent' => 12, 'active' => true]);
        $this->p2 = Product::create(['name' => 'Acnefree Gel', 'rate' => 90, 'gst_percent' => 12, 'active' => true]);
    }

    private function doctor(array $extra = []): FieldContact
    {
        return FieldContact::create($extra + ['type' => 'doctor', 'name' => 'Dr. Mehta', 'speciality' => 'Dermatologist', 'class' => 'A', 'area' => 'Vijay Nagar', 'city' => 'Indore', 'owner_id' => $this->repA->id]);
    }

    public function test_doctors_and_chemists_list_with_import_and_team_visibility(): void
    {
        $this->actingAs($this->repA)->post('/field/contacts', ['type' => 'doctor', 'name' => 'Dr. Mehta', 'speciality' => 'Dermatologist', 'class' => 'A', 'area' => 'Vijay Nagar', 'phone' => '+91 98260 11111'])
            ->assertRedirect('/field/contacts');
        $c = FieldContact::sole();
        $this->assertSame($this->repA->id, $c->owner_id);
        $this->assertStringNotContainsString('98260', (string) DB::table('field_contacts')->value('phone'), 'phone stored encrypted');
        $this->get('/field/contacts')->assertOk()->assertSee('Dr. Mehta')->assertSee('0 / 4');
        $this->get('/field/contacts?q=9826011111')->assertSee('Dr. Mehta');

        $csv = "Type,Name,Speciality,Class,Clinic,Area,City,Phone\nDoctor,Dr. Rao,Physician,B,Rao Clinic,Palasia,Indore,9826022222\nChemist,Shiv Medical,,C,,Rajwada,Indore,9826033333\nDoctor,Dr. Dup,,A,,,,9826011111\n";
        $this->post('/field/contacts/import', ['file' => UploadedFile::fake()->createWithContent('doctors.csv', $csv)])->assertSessionHas('ok', '2 added, 1 skipped (same phone already there).');
        $this->assertSame('chemist', FieldContact::where('name', 'Shiv Medical')->value('type'));

        $this->actingAs($this->manager)->get('/field/contacts')->assertSee('Dr. Rao')->assertSee('Amit');
        $this->actingAs($this->repB)->get('/field/contacts')->assertDontSee('Dr. Mehta');
        $this->actingAs($this->repB)->get("/field/contacts/{$c->id}/edit")->assertNotFound();
        $this->actingAs($this->otherTeamRep)->put("/field/contacts/{$c->id}", ['type' => 'doctor', 'name' => 'X', 'class' => 'A'])->assertNotFound();
    }

    public function test_daily_report_with_samples_orders_and_check_ins(): void
    {
        $doc = $this->doctor();
        $lead = Lead::create(['firm_name' => 'Sharma Distributors', 'phone' => '9876500001', 'city' => 'Indore', 'status' => 'interested', 'owner_id' => $this->repA->id]);
        LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $this->repA->id, 'type' => 'visit', 'occurred_at' => now()->setTime(11, 30), 'lat' => 22.7, 'lng' => 75.8]);

        // Manager gives samples
        $this->actingAs($this->manager)->post('/samples', ['user_id' => $this->repA->id, 'product_id' => $this->p1->id, 'qty' => 10, 'reason' => 'issued'])->assertSessionHas('ok');
        $this->actingAs($this->repA)->post('/samples', ['user_id' => $this->repA->id, 'product_id' => $this->p1->id, 'qty' => 10, 'reason' => 'issued'])->assertForbidden();
        $this->actingAs($this->manager)->post('/samples', ['user_id' => $this->otherTeamRep->id, 'product_id' => $this->p1->id, 'qty' => 5, 'reason' => 'issued'])->assertSessionHasErrors('user_id');

        $this->actingAs($this->repA)->get('/dcr')->assertOk()->assertSee('Sharma Distributors')->assertSee('Add to report')->assertSee('Dermacool Cream (10)');
        $day = '2026-11-12';
        // More samples than in hand: refused
        $this->post("/dcr/{$day}/visits", ['kind' => 'doctor', 'field_contact_id' => $doc->id, 'sample_product' => [$this->p1->id], 'sample_qty' => [11]])->assertSessionHasErrors('sample_qty');
        $this->post("/dcr/{$day}/visits", ['kind' => 'doctor', 'field_contact_id' => $doc->id, 'time' => '10:15', 'products' => [$this->p1->id, $this->p2->id],
            'sample_product' => [$this->p1->id, ''], 'sample_qty' => [4, ''], 'order_value' => 2500, 'order_note' => 'Via Shiv Medical', 'remarks' => 'Will prescribe',
            'lat' => 22.71, 'lng' => 75.85, 'accuracy' => 20])->assertSessionHas('ok');
        $this->assertSame(6, SampleMove::balances($this->repA->id)[$this->p1->id]);
        $this->assertNotNull($doc->fresh()->lat, 'first visit saves the doctor\'s place');
        // The checked-in client, and someone not in any list
        $this->post("/dcr/{$day}/visits", ['kind' => 'lead', 'lead_id' => $lead->id, 'time' => '11:30', 'order_value' => 15000])->assertSessionHas('ok');
        $this->post("/dcr/{$day}/visits", ['kind' => 'other', 'name' => ''])->assertSessionHasErrors('name');
        $this->post("/dcr/{$day}/visits", ['kind' => 'other', 'name' => 'New chemist at Bhawarkua', 'remarks' => 'Interested'])->assertSessionHas('ok');
        // Not someone else's doctor or client
        $theirs = $this->doctor(['name' => 'Dr. Other', 'owner_id' => $this->repB->id]);
        $this->post("/dcr/{$day}/visits", ['kind' => 'doctor', 'field_contact_id' => $theirs->id])->assertSessionHasErrors('field_contact_id');

        $r = DailyReport::sole();
        $this->assertSame(3, $r->entries()->count());
        $this->get('/dcr')->assertSee('Dr. Mehta')->assertSee('₹17,500')->assertDontSee('Add to report');
        // Removing a visit puts its samples back
        $extra = $r->entries()->create(['kind' => 'other', 'name' => 'Mistake', 'samples' => [['product_id' => $this->p1->id, 'qty' => 2]]]);
        SampleMove::create(['user_id' => $this->repA->id, 'product_id' => $this->p1->id, 'qty' => -2, 'reason' => 'given', 'daily_report_entry_id' => $extra->id, 'date' => $day]);
        $this->assertSame(4, SampleMove::balances($this->repA->id)[$this->p1->id]);
        $this->delete("/dcr/visits/{$extra->id}")->assertSessionHas('ok');
        $this->assertSame(6, SampleMove::balances($this->repA->id)[$this->p1->id]);
        $this->actingAs($this->repB)->delete("/dcr/visits/{$r->entries()->first()->id}")->assertNotFound();

        // Too old or future dates
        $this->actingAs($this->repA)->get('/dcr?date=2026-11-05')->assertNotFound();
        $this->get('/dcr?date=2026-11-13')->assertNotFound();
        $this->get('/dcr?date=2026-11-10')->assertOk();
    }

    public function test_send_approve_send_back_and_who_may_see(): void
    {
        $doc = $this->doctor();
        $day = '2026-11-12';
        $this->actingAs($this->repA)->post("/dcr/{$day}", ['send' => 1])->assertSessionHasErrors('remarks'); // nothing in it
        $this->post("/dcr/{$day}/visits", ['kind' => 'doctor', 'field_contact_id' => $doc->id, 'order_value' => 1000])->assertSessionHas('ok');
        $this->post("/dcr/{$day}", ['area' => 'Vijay Nagar', 'worked_with' => $this->manager->id, 'remarks' => 'Good day', 'next_plan' => 'Palasia', 'send' => 1])->assertSessionHas('ok');
        $r = DailyReport::sole();
        $this->assertSame(['submitted', 'Vijay Nagar', $this->manager->id], [$r->status, $r->area, $r->worked_with]);
        $this->assertSame('dcr_submitted', $this->manager->notifications()->first()->data['kind']);
        // Sent: locked
        $this->post("/dcr/{$day}/visits", ['kind' => 'other', 'name' => 'Late add'])->assertSessionHasErrors('kind');
        $this->post("/dcr/{$day}", ['remarks' => 'changed'])->assertSessionHasErrors('remarks');

        $this->actingAs($this->manager)->get('/dcr/team?date='.$day)->assertOk()->assertSee('Amit')->assertSee('Sent for approval')->assertSee('Bhavna')->assertSee('Not sent');
        $this->get("/dcr/report/{$r->id}")->assertOk()->assertSee('Dr. Mehta')->assertSee('Good day')->assertSee('Approve');
        $this->actingAs($this->otherTeamRep)->get("/dcr/report/{$r->id}")->assertNotFound();
        $other = \App\Models\User::find($this->otherTeamRep->manager_id);
        $this->actingAs($other)->get("/dcr/report/{$r->id}")->assertNotFound();
        $this->actingAs($other)->post("/dcr/report/{$r->id}/review", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->repA)->post("/dcr/report/{$r->id}/review", ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($this->manager)->post("/dcr/report/{$r->id}/review", ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->post("/dcr/report/{$r->id}/review", ['decision' => 'reject', 'note' => 'Add the chemist visit'])->assertSessionHas('ok');
        $this->assertSame('rejected', $r->fresh()->status);
        $this->assertFalse($this->repA->notifications()->first()->data['approved']);
        // Sent back: the MR can change it and send again
        $this->actingAs($this->repA)->get('/dcr')->assertSee('Add the chemist visit');
        $this->post("/dcr/{$day}/visits", ['kind' => 'other', 'name' => 'Shiv Medical'])->assertSessionHas('ok');
        $this->post("/dcr/{$day}", ['area' => 'Vijay Nagar', 'send' => 1])->assertSessionHas('ok');
        $this->actingAs($this->manager)->post("/dcr/report/{$r->id}/review", ['decision' => 'approve'])->assertSessionHas('ok');
        $this->assertSame('approved', $r->fresh()->status);
        $this->assertEqualsCanonicalizing([false, true], $this->repA->notifications()->get()->where('data.kind', 'dcr_reviewed')->pluck('data.approved')->values()->all());

        // HR never sees field data
        $hr = \App\Models\User::factory()->create(['role' => 'hr']);
        foreach (['/dcr', '/dcr/team', "/dcr/report/{$r->id}", '/tour', '/field/contacts', '/samples', '/reports/field'] as $u) {
            $this->assertContains($this->actingAs($hr)->get($u)->status(), [403, 404], $u);
        }
    }

    public function test_tour_plan_is_sent_approved_and_shown_in_the_daily_report(): void
    {
        $this->actingAs($this->repA)->get('/tour')->assertOk()->assertSee('15 Sun')->assertSee('Weekly off');
        $this->post('/tour', ['month' => '2026-11', 'send' => 1])->assertSessionHasErrors('month');
        $this->post('/tour', ['month' => '2026-11', 'area' => ['2026-11-12' => 'Vijay Nagar', '2026-11-13' => 'Palasia'], 'note' => ['2026-11-12' => 'Dermatologists'],
            'with' => ['2026-11-13' => $this->manager->id], 'send' => 1])->assertSessionHas('ok');
        $plan = TourPlan::sole();
        $this->assertSame('submitted', $plan->status);
        $this->assertSame('Palasia', $plan->days['2026-11-13']['area']);
        $this->assertSame('tour_submitted', $this->manager->notifications()->first()->data['kind']);
        $this->post('/tour', ['month' => '2026-11', 'area' => ['2026-11-12' => 'Changed']])->assertSessionHasErrors('month');

        $this->actingAs($this->manager)->get('/tour/team')->assertSee('Amit')->assertSee('Sent for approval');
        $this->get("/tour/plan/{$plan->id}")->assertOk()->assertSee('Palasia')->assertSee('Manager West');
        $this->post("/tour/plan/{$plan->id}/review", ['decision' => 'approve'])->assertSessionHas('ok');
        $this->assertSame('approved', $plan->fresh()->status);
        $this->actingAs($this->repA)->get('/dcr')->assertSee('Tour plan for today:')->assertSee('Vijay Nagar')->assertSee('Dermatologists');
        $this->actingAs($this->otherTeamRep)->get("/tour/plan/{$plan->id}")->assertNotFound();
        $this->get('/tour?month=2027-06')->assertNotFound();
    }

    public function test_field_report_numbers_coverage_and_excel(): void
    {
        $a = $this->doctor(['name' => 'Dr. A', 'class' => 'C']);   // 1 visit a month needed
        $this->doctor(['name' => 'Dr. B', 'class' => 'A']);        // 4 needed, never met
        SampleMove::create(['user_id' => $this->repA->id, 'product_id' => $this->p1->id, 'qty' => 20, 'reason' => 'issued', 'date' => '2026-11-01']);
        $this->actingAs($this->repA);
        $this->travelTo(Carbon::parse('2026-11-10 18:00:00'));
        $this->post('/dcr/2026-11-10/visits', ['kind' => 'doctor', 'field_contact_id' => $a->id, 'sample_product' => [$this->p1->id], 'sample_qty' => [3], 'order_value' => 1200]);
        $this->post('/dcr/2026-11-10', ['send' => 1, 'area' => 'X']);
        $this->travelTo(Carbon::parse('2026-11-11 18:00:00'));
        $this->post('/dcr/2026-11-11/visits', ['kind' => 'other', 'name' => 'Chemist', 'order_value' => 800]);
        $this->post('/dcr/2026-11-11', ['send' => 1]);
        $this->travelTo(Carbon::parse('2026-11-12 18:00:00'));

        $rows = app(\App\Services\FieldReport::class)->rows(collect([$this->repA]), \Carbon\CarbonImmutable::parse('2026-11-01'));
        $r = $rows->first();
        $this->assertSame([2, 2, 1, 2000.0, 3, 50, 1], [$r->sent, $r->visits, $r->doctor, $r->pob, $r->samples, $r->coverage, $r->covered]);
        // Working days 2–11 Nov (Sundays 1 and 8 off) minus the 2 sent; today does not count yet
        $this->assertSame(7, $r->missed->count());

        $this->actingAs($this->manager)->get('/reports/field?month=2026-11')->assertOk()->assertSee('Amit')->assertSee('50%');
        $x = $this->get('/reports/field?month=2026-11&export=xlsx')->assertOk();
        $this->assertSame('PK', substr((string) file_get_contents($x->baseResponse->getFile()->getPathname()), 0, 2));
        $this->actingAs($this->repA)->get('/reports/field')->assertForbidden();
    }

    public function test_without_doctors_the_report_lists_clients_only(): void
    {
        $this->actingAs($this->admin)->post('/field/settings', ['doctors' => 0, 'visits' => ['A' => 4, 'B' => 2, 'C' => 1], 'dcr_reminder' => 1])->assertSessionHas('ok');
        $this->assertFalse(CompanySetting::current()->fieldDoctors());
        $this->actingAs($this->repA)->get('/field/contacts')->assertNotFound();
        $this->get('/samples')->assertNotFound();
        $this->get('/dcr')->assertOk()->assertDontSee('From my doctors &amp; chemists', false)->assertSee('Client / distributor');
        $this->get('/')->assertDontSee('Doctors &amp; chemists', false)->assertSee('Daily report');
        $doc = $this->doctor();
        $this->post('/dcr/2026-11-12/visits', ['kind' => 'doctor', 'field_contact_id' => $doc->id])->assertSessionHasErrors('kind');
        $this->actingAs($this->manager)->get('/field/settings')->assertForbidden();
    }

    public function test_evening_reminder_and_morning_list_for_managers(): void
    {
        AttendancePunch::create(['user_id' => $this->repA->id, 'type' => 'in', 'punched_at' => now()->setTime(9, 40)]);
        AttendancePunch::create(['user_id' => $this->repB->id, 'type' => 'in', 'punched_at' => now()->setTime(9, 45)]);
        DailyReport::create(['user_id' => $this->repB->id, 'date' => '2026-11-12', 'status' => 'submitted', 'submitted_at' => now()]);
        $this->assertSame(1, app(FieldReminders::class)->evening());
        $this->assertSame('dcr_reminder', $this->repA->notifications()->first()->data['kind']);
        $this->assertSame(0, $this->repB->notifications()->count());

        $this->travelTo(Carbon::parse('2026-11-13 10:07:00'));
        $this->assertSame(2, app(FieldReminders::class)->morning()); // Amit (manager West) and Chetan (manager East)
        $n = $this->manager->notifications()->where('data->kind', 'dcr_missing')->first();
        $this->assertSame('Amit', $n->data['names']);
        $this->actingAs($this->manager)->get('/notifications')->assertSee('did not send the daily report');

        // Weekly off: nobody is chased
        $this->travelTo(Carbon::parse('2026-11-16 10:07:00')); // Monday: yesterday was Sunday
        $this->assertSame(0, app(FieldReminders::class)->morning());
    }
}
