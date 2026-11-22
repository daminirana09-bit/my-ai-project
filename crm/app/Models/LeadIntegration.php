<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A lead platform the company connects: IndiaMART, TradeIndia, Facebook lead ads…
 * Leads either arrive at our receiving link (push) or the CRM fetches them with the API key (pull).
 */
class LeadIntegration extends Model
{
    /**
     * name, the lead source it sets, whether the CRM can fetch (pull), and the settings it needs:
     * key => [label, secret?]. Secrets are never shown again after saving.
     */
    public const PLATFORMS = [
        'indiamart' => ['name' => 'IndiaMART', 'source' => 'IndiaMART', 'pull' => true,
            'fields' => ['crm_key' => ['CRM key (Lead Manager → CRM integration)', true]]],
        'tradeindia' => ['name' => 'TradeIndia', 'source' => 'TradeIndia', 'pull' => true,
            'fields' => ['user_id' => ['User ID', false], 'profile_id' => ['Profile ID', false], 'key' => ['API key', true]]],
        'exportersindia' => ['name' => 'ExportersIndia', 'source' => 'ExportersIndia', 'pull' => true,
            'fields' => ['api_url' => ['API link given by the portal', true]]],
        'justdial' => ['name' => 'JustDial', 'source' => 'JustDial', 'pull' => false, 'fields' => []],
        'facebook' => ['name' => 'Meta lead ads (Facebook & Instagram)', 'source' => 'Facebook Ads', 'pull' => false,
            'fields' => ['page_id' => ['Facebook Page ID', false], 'page_token' => ['Page access token (System user)', true], 'app_secret' => ['App secret', true]]],
        'google_ads' => ['name' => 'Google Ads lead forms', 'source' => 'Google Ads', 'pull' => false, 'fields' => []],
        // Pharma B2B / PCD franchise portals. None of them publishes an open API: they email every
        // enquiry, and some push leads to a link or give an API link on request. All three are taken.
        'pharmahopers' => ['name' => 'Pharmahopers', 'source' => 'Pharmahopers', 'pull' => true, 'portal' => 'pharmahopers',
            'fields' => ['api_url' => ['API link (only if Pharmahopers gives you one)', true]]],
        'trademantra' => ['name' => 'TradeMantra', 'source' => 'TradeMantra', 'pull' => true, 'portal' => 'trademantra',
            'fields' => ['api_url' => ['API link (only if the portal gives you one)', true]]],
        'top10' => ['name' => 'Top10 pharma franchise portal', 'source' => 'Top10 Pharma', 'pull' => true, 'portal' => 'top10',
            'fields' => ['api_url' => ['API link (only if the portal gives you one)', true]]],
        'pharmafranchisemart' => ['name' => 'PharmaFranchiseMart', 'source' => 'PharmaFranchiseMart', 'pull' => true, 'portal' => 'pharmafranchisemart',
            'fields' => ['api_url' => ['API link (only if the portal gives you one)', true]]],
        'pharmabizconnect' => ['name' => 'PharmaBizConnect', 'source' => 'PharmaBizConnect', 'pull' => true, 'portal' => 'pharmabizconnect',
            'fields' => ['api_url' => ['API link (only if the portal gives you one)', true]]],
        'pharmafranchisekart' => ['name' => 'Pharma Franchise Kart', 'source' => 'Pharma Franchise Kart', 'pull' => true, 'portal' => 'pharmafranchisekart',
            'fields' => ['api_url' => ['API link (only if the portal gives you one)', true]]],
        'other_portal' => ['name' => 'Any other portal (API link)', 'source' => 'Other apps', 'pull' => true,
            'fields' => ['source_name' => ['Name to show as source', false], 'api_url' => ['API link given by the portal', true]]],
        'email' => ['name' => 'Email inbox (enquiries that come by email)', 'source' => 'Email', 'pull' => true,
            'fields' => ['imap_host' => ['Email server (IMAP)', false], 'imap_port' => ['Port (993 = SSL)', false], 'imap_user' => ['Lead mailbox address', false],
                'imap_password' => ['Mailbox password (Gmail: app password)', true], 'sender_rules' => ['Extra sender rules, e.g. pharmafranchisemart = PharmaFranchiseMart', false]]],
        'custom' => ['name' => 'Other apps (Zapier, Pabbly, LinkedIn, IVR…)', 'source' => 'Other apps', 'pull' => false, 'fields' => []],
    ];

    protected $fillable = ['platform', 'enabled', 'config', 'token', 'assign_to', 'extra_tags', 'last_pulled_at', 'last_success_at',
        'last_lead_at', 'last_error', 'last_error_at', 'last_fields', 'received'];

    protected $hidden = ['config', 'token'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'config' => 'encrypted:array',
            'assign_to' => 'array',
            'last_pulled_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_lead_at' => 'datetime',
            'last_error_at' => 'datetime',
        ];
    }

    /** The row for a platform, created (switched off) the first time it is needed. */
    public static function for(string $platform): self
    {
        abort_unless(isset(self::PLATFORMS[$platform]), 404);

        return self::firstOrCreate(['platform' => $platform], [
            'enabled' => false,
            'token' => Str::random(40),
            'config' => match ($platform) {
                'facebook' => ['verify_token' => Str::random(32)],
                'google_ads' => ['google_key' => Str::random(32)],
                'email' => ['imap_host' => 'imap.hostinger.com', 'imap_port' => '993'],
                default => [],
            },
        ]);
    }

    public function info(string $key, mixed $default = null): mixed
    {
        return self::PLATFORMS[$this->platform][$key] ?? $default;
    }

    public function name(): string
    {
        return $this->info('name', $this->platform);
    }

    public function conf(string $key, mixed $default = null): mixed
    {
        $v = ($this->config ?? [])[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    /** Lead source label for leads from this platform. */
    public function sourceLabel(): string
    {
        return $this->platform === 'other_portal' ? (string) $this->conf('source_name', 'Other apps') : $this->info('source', 'Other apps');
    }

    public function canPull(): bool
    {
        return (bool) $this->info('pull') && match ($this->platform) {
            'indiamart' => filled($this->conf('crm_key')),
            'tradeindia' => filled($this->conf('user_id')) && filled($this->conf('profile_id')) && filled($this->conf('key')),
            'exportersindia', 'other_portal' => filled($this->conf('api_url')),
            'pharmahopers', 'trademantra', 'top10', 'pharmafranchisemart', 'pharmabizconnect', 'pharmafranchisekart' => filled($this->conf('api_url')),
            'email' => filled($this->conf('imap_host')) && filled($this->conf('imap_user')) && filled($this->conf('imap_password')),
            default => false,
        };
    }

    public function receiveUrl(): string
    {
        return url('/webhook/leads/'.$this->platform.'/'.$this->token);
    }

    /** Extra tags the admin wants on every lead from here. */
    public function extraTags(): array
    {
        return collect(explode(',', (string) $this->extra_tags))->map(fn ($t) => trim($t))->filter()->values()->all();
    }

    public function failed(string $error): void
    {
        $this->forceFill(['last_error' => mb_substr($error, 0, 500), 'last_error_at' => now()])->save();
    }
}
