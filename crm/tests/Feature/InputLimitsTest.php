<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Product;
use App\Models\Quote;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;

/** Values bigger or longer than the database can keep get a clear message on the form, never an error page. */
class InputLimitsTest extends CrmTestCase
{
    private function lead(array $extra = [])
    {
        return $this->actingAs($this->admin)->from('/leads/new')->post('/leads', $extra + ['firm_name' => 'Solvix', 'contact_name' => 'Damini Rana',
            'phone' => '+91 82190 60177', 'email' => 'test@solvix.test', 'city' => 'Indore', 'status' => 'new']);
    }

    public function test_huge_expected_value_is_refused_politely(): void
    {
        $this->lead(['expected_value' => '999999999999999'])->assertRedirect('/leads/new')->assertSessionHasErrors('expected_value');
        $this->assertSame(0, Lead::count());
        $this->lead(['expected_value' => '25000000'])->assertSessionHasNoErrors(); // ₹2.5 crore is fine
        $this->assertSame('25000000.00', (string) Lead::sole()->expected_value);
    }

    public function test_long_source_and_client_type_from_masters_are_kept(): void
    {
        $long = str_repeat('Pharma Franchise Expo Delhi ', 3); // 84 characters
        $this->actingAs($this->admin)->post('/masters', ['type' => 'source', 'value' => trim($long)])->assertRedirect();
        $this->lead(['source' => trim($long), 'client_type' => trim($long)])->assertSessionHasNoErrors();
        $this->assertSame(trim($long), Lead::sole()->source);
        $this->lead(['firm_name' => 'Other', 'phone' => '9876500002', 'source' => str_repeat('x', 101)])->assertSessionHasErrors('source');
    }

    public function test_products_targets_and_quotations_have_upper_limits(): void
    {
        $this->actingAs($this->admin)->post('/products', ['name' => 'Big', 'rate' => '1000000000000', 'gst_percent' => 12, 'unit' => 'strip'])->assertSessionHasErrors('rate');
        $this->post('/products', ['name' => 'Big', 'rate' => '10', 'moq' => '99999999999', 'gst_percent' => 12, 'unit' => 'strip'])->assertSessionHasErrors('moq');
        $p = Product::create(['name' => 'Dermacool', 'rate' => 120, 'gst_percent' => 12, 'active' => true]);
        $lead = Lead::create(['firm_name' => 'Client', 'phone' => '9876500003', 'status' => 'interested', 'owner_id' => $this->admin->id]);
        $this->post('/quotes', ['lead_id' => $lead->id, 'valid_days' => 15, 'items' => [['product_id' => $p->id, 'qty' => 100000000, 'rate' => 99999999]]])->assertSessionHasErrors('items');
        $this->assertSame(0, Quote::count());
        $this->post('/quotes', ['lead_id' => $lead->id, 'valid_days' => 15, 'items' => [['product_id' => $p->id, 'qty' => 1000, 'rate' => 120]]])->assertSessionHasNoErrors();
        $this->assertSame(1, Quote::count());
    }

    public function test_any_too_large_value_left_shows_a_message_instead_of_an_error_page(): void
    {
        Route::middleware('web')->post('/_too_long', function () {
            throw new QueryException('mysql', 'insert into x', [], new \PDOException('SQLSTATE[22001]: String data, right truncated: 1406 Data too long'));
        });
        $this->actingAs($this->admin)->from('/leads/new')->post('/_too_long', ['firm_name' => 'Keep me', 'password' => 'secret'])
            ->assertRedirect('/leads/new')->assertSessionHasErrors('form')->assertSessionHasInput('firm_name', 'Keep me')->assertSessionMissing('_old_input.password');
    }
}
