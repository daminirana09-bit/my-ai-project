<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;

/**
 * Reads leads from Excel (.xlsx), CSV or OpenDocument (.ods) files. A Google Sheet is imported by
 * downloading it as .xlsx or .csv first: the sheet never has to be made public.
 */
class LeadImporter
{
    public const MAX_ROWS = 5000;

    /** Column names people actually use, mapped to our fields. */
    private const ALIASES = [
        'firm_name' => ['firm', 'firm name', 'company', 'company name', 'party', 'party name', 'client', 'client name', 'business', 'business name', 'name of firm'],
        'contact_name' => ['contact', 'contact name', 'contact person', 'person', 'name', 'owner name'],
        'phone' => ['phone', 'mobile', 'mobile no', 'mobile number', 'phone no', 'phone number', 'contact no', 'contact number', 'whatsapp', 'whatsapp no', 'number'],
        'email' => ['email', 'e-mail', 'email id', 'mail'],
        'city' => ['city', 'town', 'location'],
        'state' => ['state'],
        'gstin' => ['gst', 'gstin', 'gst no', 'gst number'],
        'source' => ['source', 'lead source'],
        'client_type' => ['type', 'client type', 'category', 'party type'],
        'requirement' => ['requirement', 'product', 'products', 'need', 'enquiry', 'inquiry', 'query'],
        'status' => ['status', 'lead status', 'stage'],
        'temperature' => ['temperature', 'hot/cold', 'hot cold', 'priority', 'lead type'],
        'expected_value' => ['value', 'amount', 'deal value', 'expected value', 'order value'],
        'next_follow_up_on' => ['follow up', 'follow-up', 'next follow up', 'follow up date', 'next follow-up'],
        'notes' => ['notes', 'note', 'remark', 'remarks', 'comment', 'comments'],
        'tags' => ['tags', 'tag', 'labels', 'label'],
        'referred_by' => ['referred by', 'reference', 'referred', 'reference by', 'ref by'],
        'campaign' => ['campaign', 'campaign name', 'ad', 'ad name', 'form name'],
        'owner' => ['salesperson', 'sales person', 'assigned to', 'rep', 'sales rep', 'executive'],
    ];

    public function __construct(private ClashDetector $clashes) {}

    /**
     * @return array{created:int, already_yours:int, clashes:int, skipped:int, errors:array<int,string>}
     */
    public function import(string $path, string $extension, User $by, ?User $assignTo = null): array
    {
        $result = ['created' => 0, 'already_yours' => 0, 'clashes' => 0, 'skipped' => 0, 'errors' => []];
        $rows = $this->readRows($path, $extension);
        $header = null;
        $seen = [];
        $assignable = User::active()->visibleTo($by)->get();

        foreach ($rows as $i => $cells) {
            $line = $i + 1;
            if ($header === null) {
                $header = $this->mapHeader($cells);
                if (! isset($header['firm_name']) && ! isset($header['phone'])) {
                    $result['errors'][$line] = __('Header row needs at least a "Firm name" or "Phone" column.');

                    return $result;
                }
                continue;
            }
            if ($line > self::MAX_ROWS + 1) {
                $result['errors'][$line] = __('Only the first :n rows were imported.', ['n' => self::MAX_ROWS]);
                break;
            }

            $data = [];
            foreach ($header as $field => $col) {
                $v = $cells[$col] ?? null;
                $data[$field] = is_string($v) ? trim($v) : $v;
            }
            if (blank($data['firm_name'] ?? null) && blank($data['phone'] ?? null) && blank($data['contact_name'] ?? null)) {
                $result['skipped']++;
                continue;
            }

            $owner = $this->ownerFor($by, $data['owner'] ?? null, $assignTo, $assignable);
            if (! $owner) {
                $result['errors'][$line] = __('Salesperson ":name" not found or not in your team.', ['name' => $data['owner']]);
                continue;
            }

            $key = Lead::hashPhone($data['phone'] ?? null) ?? (filled($data['gstin'] ?? null) ? 'g:'.strtoupper($data['gstin']) : null);
            if ($key && isset($seen[$key])) {
                $result['skipped']++; // same client twice in this file
                continue;
            }
            if ($key) {
                $seen[$key] = true;
            }

            $existing = $this->clashes->findExisting($data['phone'] ?? null, $data['gstin'] ?? null);
            if ($existing) {
                if ((int) $existing->owner_id === $owner->id) {
                    $result['already_yours']++;
                } elseif ($existing->owner_id === null) {
                    $existing->update(['owner_id' => $owner->id]);
                    $result['created']++;
                } else {
                    $this->clashes->report($existing, $owner, 'imported_again', __('File row :n', ['n' => $line]));
                    $result['clashes']++;
                }
                continue;
            }

            $cut = fn ($v, int $n) => $v === null || $v === '' ? null : mb_substr(trim((string) $v), 0, $n); // never longer than the column
            Lead::create([
                'firm_name' => $cut(($data['firm_name'] ?? null) ?: (($data['contact_name'] ?? null) ?: (string) ($data['phone'] ?? '')), 255),
                'contact_name' => $cut($data['contact_name'] ?? null, 255),
                'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
                'email' => $data['email'] ?? null,
                'city' => $cut($data['city'] ?? null, 255),
                'state' => $cut($data['state'] ?? null, 255),
                'gstin' => $cut($data['gstin'] ?? null, 20),
                'source' => $cut($data['source'] ?? null, 100) ?: 'Import',
                'client_type' => $cut($data['client_type'] ?? null, 100),
                'requirement' => $cut($data['requirement'] ?? null, 255),
                'status' => $this->status($data['status'] ?? null),
                'temperature' => $this->temperature($data['temperature'] ?? null),
                'expected_value' => (fn ($v) => is_numeric($v) && (float) $v >= 0 && (float) $v <= 9999999999 ? $v : null)(str_replace([',', '₹', ' '], '', (string) ($data['expected_value'] ?? ''))),
                'next_follow_up_on' => $this->date($data['next_follow_up_on'] ?? null),
                'notes' => $data['notes'] ?? null,
                'tags' => collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => mb_substr(trim((string) $t), 0, 40))->filter()->unique()->take(12)->values()->all() ?: null,
                'referred_by' => isset($data['referred_by']) && $data['referred_by'] !== '' ? mb_substr((string) $data['referred_by'], 0, 150) : null,
                'campaign' => isset($data['campaign']) && $data['campaign'] !== '' ? mb_substr((string) $data['campaign'], 0, 150) : null,
                'owner_id' => $owner->id,
                'created_by' => $by->id,
                'created_via' => 'import',
            ]);
            $result['created']++;
        }

        return $result;
    }

    /** @return iterable<int, array<int, mixed>> */
    private function readRows(string $path, string $extension): iterable
    {
        return Sheets::rows($path, $extension, self::MAX_ROWS + 2);
    }

    /** @return array<string,int> field => column index */
    private function mapHeader(array $cells): array
    {
        $map = [];
        foreach ($cells as $i => $label) {
            $l = strtolower(trim(preg_replace('/[^a-z0-9\- ]+/i', ' ', (string) $label)));
            $l = preg_replace('/\s+/', ' ', $l);
            foreach (self::ALIASES as $field => $aliases) {
                if (! isset($map[$field]) && in_array($l, $aliases, true)) {
                    $map[$field] = $i;
                    break;
                }
            }
        }

        return $map;
    }

    private function ownerFor(User $by, ?string $named, ?User $assignTo, $assignable): ?User
    {
        if ($by->isRep()) {
            return $by; // a rep's import always belongs to that rep
        }
        if (filled($named)) {
            $n = strtolower(trim($named));

            return $assignable->first(fn (User $u) => strtolower($u->email) === $n || strtolower($u->name) === $n);
        }

        return $assignTo ?? $by;
    }

    private function status(?string $value): string
    {
        $v = strtolower(trim((string) $value));
        foreach (Lead::STATUSES as $key => $label) {
            if ($v === $key || $v === strtolower($label)) {
                return $key;
            }
        }

        return 'new';
    }

    private function temperature(?string $value): ?string
    {
        $v = strtolower(trim((string) $value));

        return isset(Lead::TEMPERATURES[$v]) ? $v : null;
    }

    private function date($value): ?string
    {
        if (blank($value)) {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, (string) $value);
            if ($d) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}
