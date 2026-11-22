<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Licence\ProductKey;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use ParagonIE_Sodium_Compat as Sodium;

/** One-time licence key: the CRM opens only on the website it was sold for. */
class ProductKeyTest extends CrmTestCase
{
    private string $secret;

    private const SITE = 'http://crm.client.test';

    protected function setUp(): void
    {
        parent::setUp();
        $kp = Sodium::crypto_sign_keypair();
        $this->secret = base64_encode(Sodium::crypto_sign_secretkey($kp));
        ProductKey::$trust = base64_encode(Sodium::crypto_sign_publickey($kp));
        ProductKey::flush();
    }

    protected function tearDown(): void
    {
        ProductKey::$trust = null;
        ProductKey::flush();
        parent::tearDown();
    }

    private function key(array $sites = ['crm.client.test'], ?int $users = null, ?string $until = null, ?string $secret = null): string
    {
        return ProductKey::make($secret ?? $this->secret, 'Client Pharma', $sites, $users, $until);
    }

    public function test_without_a_key_the_crm_does_not_open_on_a_real_website(): void
    {
        $this->actingAs($this->repA)->get(self::SITE.'/leads')->assertStatus(402)->assertSee('no valid licence for this website');
        $this->actingAs($this->admin)->get(self::SITE.'/')->assertRedirect(self::SITE.'/licence');
        $this->actingAs($this->admin)->get(self::SITE.'/licence')->assertOk()->assertSee('No licence key');
        // Trying it out on the computer itself needs no key
        $this->actingAs($this->repA)->get('http://localhost/leads')->assertOk();
    }

    public function test_admin_saves_the_key_and_wrong_keys_are_refused(): void
    {
        $this->actingAs($this->admin);
        $post = fn (string $k) => $this->post(self::SITE.'/licence', ['key' => $k]);
        $post('SLX1.abc.def')->assertSessionHasErrors('key');
        $post($this->key(['crm.other.test']))->assertSessionHasErrors('key');
        $post($this->key(until: '2020-01-01'))->assertSessionHasErrors('key');
        $post($this->key(secret: base64_encode(Sodium::crypto_sign_secretkey(Sodium::crypto_sign_keypair()))))->assertSessionHasErrors('key'); // not signed by Solvix
        $good = $this->key();
        [$a, $body, $sig] = explode('.', $good);
        $forged = $a.'.'.rtrim(strtr(base64_encode(str_replace('"u":null', '"u":999', base64_decode(strtr($body, '-_', '+/')))), '+/', '-_'), '=').'.'.$sig;
        $post($forged)->assertSessionHasErrors('key'); // changed after signing
        $this->assertSame('missing', app(ProductKey::class)->state('crm.client.test'));

        $post("  {$good}\n")->assertRedirect()->assertSessionHas('ok');
        $this->assertSame('ok', app(ProductKey::class)->state('crm.client.test'));
        $this->assertStringNotContainsString('SLX1.', (string) \DB::table('company_settings')->value('licence'), 'stored encrypted');
        $this->actingAs($this->repA)->get(self::SITE.'/leads')->assertOk();
        $this->actingAs($this->admin)->get(self::SITE.'/licence')->assertOk()->assertSee('Client Pharma')->assertSee('Lifetime');
        $this->get('http://www.crm.client.test/leads')->assertOk();

        // The same files and database copied to another website do not open there
        $this->actingAs($this->repA)->get('http://crm.copy.test/leads')->assertStatus(402);
        $this->assertSame('wrong_site', app(ProductKey::class)->state('crm.copy.test'));
    }

    public function test_wildcard_sites_demo_keys_and_user_limit(): void
    {
        $this->actingAs($this->admin)->post(self::SITE.'/licence', ['key' => $this->key(['*.client.test'], 6, now()->addDays(7)->toDateString())])->assertSessionHas('ok');
        $this->assertSame('ok', app(ProductKey::class)->state('team.client.test'));
        // 6 people allowed, 6 active: no seventh login
        $this->post(self::SITE.'/users', ['name' => 'Seventh', 'email' => 's7@x.test', 'role' => 'rep', 'locale' => 'hing', 'active' => 1, 'password' => 'Secret12345'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(User::where('email', 's7@x.test')->exists());
        // The demo key ends
        $this->travel(8)->days();
        ProductKey::flush();
        $this->actingAs($this->repA)->get(self::SITE.'/leads')->assertStatus(402);
        $this->assertSame('expired', app(ProductKey::class)->state('team.client.test'));
    }

    public function test_install_command_and_scheduled_work_pause_without_a_key(): void
    {
        config(['app.url' => self::SITE]);
        $this->assertSame(1, Artisan::call('licence:key', ['key' => $this->key(['crm.other.test'])]));
        Artisan::call('schedule:run');
        $this->assertStringContainsString('no licence key', (string) (Cache::get('crm:task:reminders')['error'] ?? ''));
        $this->assertSame(0, Artisan::call('licence:key', ['key' => $this->key()]));
        $this->assertSame('ok', app(ProductKey::class)->state());
    }
}
