<?php

namespace App\Services\Licence;

use App\Models\CompanySetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use ParagonIE_Sodium_Compat as Sodium;
use Throwable;

/**
 * The product licence key, bought once from Solvix Web. It is signed with Solvix's private key
 * (kept only in Solvix's key maker) and names the website(s) it is for, so a copy of the CRM on
 * another website does not open. It is checked here, on the client's own server: nothing is sent
 * anywhere and no Solvix server is needed. On localhost (trying it out, tests) no key is needed.
 *
 * Key: "SLX1." + base64url(JSON payload) + "." + base64url(Ed25519 signature of the payload part).
 * Payload: c company, d websites (exact host, or "*.company.com"), u people with a login (null = no
 * limit), x valid until (null = never ends), i issued on, n key number.
 */
class ProductKey
{
    /** Solvix Web's public key. Only the matching private key can make keys this CRM accepts. */
    public const PUBLIC_KEY = 'kqmJe/E3WxTNR3cW0jgUcZc9sHd4HHUWiAdBgG85a1Y=';

    /** For tests only: trust another public key. */
    public static ?string $trust = null;

    public const STATES = ['ok' => 'Licensed', 'local' => 'Trying out on this computer', 'missing' => 'No licence key', 'invalid' => 'Licence key not valid',
        'wrong_site' => 'Licence key is for another website', 'expired' => 'Licence key has ended'];

    private static array $parsed = [];

    public static function flush(): void
    {
        self::$parsed = [];
    }

    /** The key's details if Solvix signed it, else null. */
    public static function parse(?string $key): ?array
    {
        $key = preg_replace('/\s+/', '', (string) $key);
        if ($key === '' || ! str_starts_with($key, 'SLX1.') || substr_count($key, '.') !== 2 || strlen($key) > 3000) {
            return null;
        }
        if (array_key_exists($key, self::$parsed)) {
            return self::$parsed[$key];
        }
        // Checking the signature in plain PHP takes ~50 ms on hosting without the sodium extension,
        // so a good result is remembered for a day (bad keys are checked again every time).
        $memo = 'crm:pk:'.hash('sha256', $key.'|'.(self::$trust ?? self::PUBLIC_KEY));
        try {
            $hit = \Illuminate\Support\Facades\Cache::get($memo);
        } catch (Throwable) {
            $hit = null;
        }
        if (is_array($hit)) {
            return self::$parsed[$key] = $hit;
        }
        [, $body, $sig] = explode('.', $key);
        $p = null;
        try {
            $raw = self::unb64($sig);
            $pub = base64_decode(self::$trust ?? self::PUBLIC_KEY, true);
            if ($raw !== null && strlen($raw) === 64 && Sodium::crypto_sign_verify_detached($raw, 'SLX1.'.$body, $pub)) {
                $p = json_decode((string) self::unb64($body), true);
                $p = is_array($p) && ! empty($p['c']) && ! empty($p['d']) && is_array($p['d']) ? $p : null;
            }
        } catch (Throwable) {
            $p = null;
        }

        if ($p !== null) {
            try {
                \Illuminate\Support\Facades\Cache::put($memo, $p, now()->addDay());
            } catch (Throwable) {
            }
        }

        return self::$parsed[$key] = $p;
    }

    /** Makes a key (only where the private key is available: Solvix's key maker and tests). */
    public static function make(string $secretB64, string $company, array $sites, ?int $users = null, ?string $until = null): string
    {
        $payload = ['c' => $company, 'd' => array_values(array_map(fn ($s) => strtolower(trim($s)), $sites)), 'u' => $users, 'x' => $until,
            'i' => now()->toDateString(), 'n' => bin2hex(random_bytes(4))];
        $body = 'SLX1.'.self::b64(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $body.'.'.self::b64(Sodium::crypto_sign_detached($body, base64_decode($secretB64, true)));
    }

    public static function siteMatches(array $p, string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));
        foreach ($p['d'] as $d) {
            $d = strtolower((string) $d);
            if ($d === $host || 'www.'.$d === $host || (str_starts_with($d, '*.') && str_ends_with($host, substr($d, 1)))) {
                return true;
            }
        }

        return false;
    }

    public static function isLocal(string $host): bool
    {
        $host = strtolower($host);

        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true) || str_ends_with($host, '.localhost');
    }

    public function key(): ?string
    {
        return CompanySetting::current()?->licence['product_key'] ?? null;
    }

    public function details(): ?array
    {
        return self::parse($this->key());
    }

    /** ok | local | missing | invalid | wrong_site | expired, for this website (the address in the browser, or the CRM's address for scheduled work). */
    public function state(?string $host = null): string
    {
        $host ??= (string) (app()->runningInConsole() ? parse_url((string) config('app.url'), PHP_URL_HOST) : request()->getHost());
        if (self::isLocal($host)) {
            return 'local';
        }
        $key = $this->key();
        if (! $key) {
            return 'missing';
        }
        $p = self::parse($key);

        return match (true) {
            $p === null => 'invalid',
            ! self::siteMatches($p, $host) => 'wrong_site',
            ! empty($p['x']) && CarbonImmutable::parse($p['x'])->endOfDay()->isPast() => 'expired',
            default => 'ok',
        };
    }

    public function allowed(?string $host = null): bool
    {
        return in_array($this->state($host), ['ok', 'local'], true);
    }

    /** People with a login this key allows (null = no limit). */
    public function maxUsers(): ?int
    {
        $u = $this->details()['u'] ?? null;

        return $u ? (int) $u : null;
    }

    /** @return string|null the problem, or null when saved */
    public function save(string $key, ?string $host = null): ?string
    {
        $key = preg_replace('/\s+/', '', $key);
        $p = self::parse($key);
        $host ??= (string) (app()->runningInConsole() ? parse_url((string) config('app.url'), PHP_URL_HOST) : request()->getHost());
        if (! $p) {
            return __('This licence key is not valid. Please copy it again exactly as Solvix Web sent it.');
        }
        if (! self::isLocal($host) && ! self::siteMatches($p, $host)) {
            return __('This licence key is for :d, not for this website (:h).', ['d' => implode(', ', $p['d']), 'h' => $host]);
        }
        if (! empty($p['x']) && CarbonImmutable::parse($p['x'])->endOfDay()->isPast()) {
            return __('This licence key ended on :d.', ['d' => CarbonImmutable::parse($p['x'])->format('d M Y')]);
        }
        if (($p['u'] ?? null) && User::active()->count() > (int) $p['u']) {
            return __('This key is for :n people with a login, and :m are active now. Switch some off first.', ['n' => (int) $p['u'], 'm' => User::active()->count()]);
        }
        $c = CompanySetting::current();
        $c->forceFill(['licence' => array_merge($c->licence ?? [], ['product_key' => $key, 'product_key_saved_at' => now()->toIso8601String()])])->save();
        CompanySetting::forget();

        return null;
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function unb64(string $s): ?string
    {
        $r = base64_decode(strtr($s, '-_', '+/'), true);

        return $r === false ? null : $r;
    }
}
