<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\DailyReportEntry;
use App\Models\FieldContact;
use App\Models\Lead;
use App\Models\User;
use App\Services\Sheets;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Doctors, chemists, stockists and hospitals of each MR, with this month's visits against the target. */
class FieldContactController extends Controller
{
    public static function doctorsOn(): void
    {
        abort_unless(CompanySetting::current()->fieldDoctors(), 404);
    }

    public function index(Request $request)
    {
        self::doctorsOn();
        $me = $request->user();
        $f = $request->validate(['type' => ['nullable', Rule::in(array_keys(FieldContact::TYPES))], 'class' => ['nullable', Rule::in(array_keys(FieldContact::CLASSES))],
            'owner' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:80'], 'due' => ['nullable', 'boolean']]);
        $q = FieldContact::visibleTo($me)->where('active', true)->with('owner:id,name')
            ->when($f['type'] ?? null, fn ($x, $t) => $x->where('type', $t))
            ->when($f['class'] ?? null, fn ($x, $c) => $x->where('class', $c))
            ->when($f['owner'] ?? null, fn ($x, $o) => $x->where('owner_id', $o))
            ->when($f['q'] ?? null, fn ($x, $s) => $x->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('area', 'like', "%{$s}%")
                ->orWhere('speciality', 'like', "%{$s}%")->orWhere('firm', 'like', "%{$s}%")->orWhere('city', 'like', "%{$s}%")
                ->orWhere('phone_hash', Lead::hashPhone($s))));
        $met = self::visitsThisMonth((clone $q)->pluck('id'));
        $list = $q->orderBy('area')->orderBy('name')->get();
        if ($f['due'] ?? false) {
            $list = $list->filter(fn ($c) => ($met[$c->id] ?? 0) < $c->monthlyTarget())->values();
        }

        return view('field.contacts', ['list' => $list, 'met' => $met, 'f' => $f,
            'people' => $me->canManage() ? User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get(['id', 'name']) : collect()]);
    }

    /** contact id => visits this month */
    public static function visitsThisMonth($ids)
    {
        return DailyReportEntry::whereIn('field_contact_id', $ids)
            ->whereHas('report', fn ($r) => $r->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->whereIn('status', ['submitted', 'approved', 'draft', 'rejected']))
            ->selectRaw('field_contact_id, COUNT(*) as n')->groupBy('field_contact_id')->pluck('n', 'field_contact_id')->map(fn ($n) => (int) $n);
    }

    public function create(Request $request)
    {
        self::doctorsOn();

        return view('field.contact-form', ['c' => new FieldContact(['type' => $request->query('type', 'doctor'), 'class' => 'B', 'owner_id' => $request->user()->id]),
            'people' => $this->owners($request->user())]);
    }

    public function store(Request $request)
    {
        self::doctorsOn();
        $c = FieldContact::create($this->validated($request));
        AuditLog::record('field.contact.add', "field_contact:{$c->id}");

        return redirect()->route('field.contacts')->with('ok', __(':name added.', ['name' => $c->label()]));
    }

    public function edit(Request $request, FieldContact $contact)
    {
        self::doctorsOn();
        abort_unless($contact->isVisibleTo($request->user()), 404);

        return view('field.contact-form', ['c' => $contact, 'people' => $this->owners($request->user()),
            'visits' => $contact->visits()->with('report.user:id,name')->latest('id')->limit(20)->get()]);
    }

    public function update(Request $request, FieldContact $contact)
    {
        self::doctorsOn();
        abort_unless($contact->isVisibleTo($request->user()), 404);
        $contact->update($this->validated($request) + ['active' => $request->boolean('active', true)]);
        AuditLog::record('field.contact.update', "field_contact:{$contact->id}");

        return redirect()->route('field.contacts')->with('ok', __('Saved.'));
    }

    /** Excel / CSV: Type, Name, Speciality, Class, Clinic, Area, City, Phone, Email. */
    public function import(Request $request)
    {
        self::doctorsOn();
        $me = $request->user();
        $request->validate(['file' => ['required', 'file', 'max:5120', 'extensions:'.implode(',', Sheets::IMPORT)], 'owner_id' => ['nullable', 'integer']]);
        $owner = $me->canManage() && $request->filled('owner_id') ? User::active()->visibleTo($me)->find((int) $request->owner_id) : $me;
        abort_unless($owner, 422);
        $rows = Sheets::rows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension(), 5000);
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $col = function (array $names) use ($head) {
            foreach ($head as $i => $h) {
                foreach ($names as $n) {
                    if ($h === $n || str_contains($h, $n)) {
                        return $i;
                    }
                }
            }

            return null;
        };
        $map = ['type' => $col(['type']), 'name' => $col(['name', 'doctor']), 'speciality' => $col(['speciality', 'specialty', 'speciali']), 'class' => $col(['class', 'category']),
            'firm' => $col(['clinic', 'firm', 'shop', 'hospital']), 'area' => $col(['area', 'territory', 'beat']), 'city' => $col(['city']), 'phone' => $col(['phone', 'mobile']), 'email' => $col(['email'])];
        if ($map['name'] === null) {
            return back()->withErrors(['file' => __('The first row must have column names, with at least "Name".')]);
        }
        $types = array_flip(array_map('strtolower', FieldContact::TYPES));
        $added = 0;
        $skipped = 0;
        foreach ($rows as $r) {
            $get = fn ($k) => $map[$k] === null ? null : trim((string) ($r[$map[$k]] ?? ''));
            $name = mb_substr((string) $get('name'), 0, 150);
            if ($name === '') {
                continue;
            }
            $phone = preg_replace('/[^0-9+]/', '', (string) $get('phone'));
            if ($phone !== '' && FieldContact::where('phone_hash', Lead::hashPhone($phone))->exists()) {
                $skipped++;
                continue;
            }
            $type = $types[strtolower((string) $get('type'))] ?? (in_array(strtolower((string) $get('type')), array_keys(FieldContact::TYPES), true) ? strtolower((string) $get('type')) : 'doctor');
            $class = strtoupper(substr((string) $get('class'), 0, 1));
            FieldContact::create(['type' => $type, 'name' => $name, 'speciality' => mb_substr((string) $get('speciality'), 0, 80) ?: null,
                'class' => isset(FieldContact::CLASSES[$class]) ? $class : 'B', 'firm' => mb_substr((string) $get('firm'), 0, 150) ?: null,
                'area' => mb_substr((string) $get('area'), 0, 100) ?: null, 'city' => mb_substr((string) $get('city'), 0, 80) ?: null,
                'phone' => $phone ?: null, 'email' => filter_var($get('email'), FILTER_VALIDATE_EMAIL) ?: null, 'owner_id' => $owner->id]);
            $added++;
        }
        AuditLog::record('field.contact.import', null, ['added' => $added, 'skipped' => $skipped, 'owner' => $owner->id]);

        return redirect()->route('field.contacts')->with('ok', __(':n added, :m skipped (same phone already there).', ['n' => $added, 'm' => $skipped]));
    }

    private function owners(User $me)
    {
        return $me->canManage() ? User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get(['id', 'name']) : collect([$me]);
    }

    private function validated(Request $request): array
    {
        $me = $request->user();
        $d = $request->validate([
            'type' => ['required', Rule::in(array_keys(FieldContact::TYPES))], 'name' => ['required', 'string', 'max:150'],
            'speciality' => ['nullable', 'string', 'max:80'], 'qualification' => ['nullable', 'string', 'max:80'], 'class' => ['required', Rule::in(array_keys(FieldContact::CLASSES))],
            'firm' => ['nullable', 'string', 'max:150'], 'area' => ['nullable', 'string', 'max:100'], 'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'], 'email' => ['nullable', 'email', 'max:150'],
            'birthday' => ['nullable', 'date'], 'anniversary' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:2000'], 'owner_id' => ['nullable', 'integer'],
        ]);
        $owner = $me->canManage() && ! empty($d['owner_id']) ? User::active()->visibleTo($me)->find((int) $d['owner_id']) : $me;
        if (! $owner) {
            throw \Illuminate\Validation\ValidationException::withMessages(['owner_id' => __('Choose a person from your team.')]);
        }
        $d['owner_id'] = $owner->id;
        $d['phone'] = filled($d['phone'] ?? null) ? preg_replace('/[^0-9+]/', '', $d['phone']) : null;

        return $d;
    }
}
