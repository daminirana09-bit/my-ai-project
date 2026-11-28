<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\User;
use App\Services\FieldReport;
use App\Services\Sheets;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Field report for managers: each MR's month, and the field settings for the admin. */
class FieldReportController extends Controller
{
    public function index(Request $request, FieldReport $report)
    {
        $me = $request->user();
        abort_unless($me->canManage(), 403);
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? CarbonImmutable::parse($request->query('month').'-01') : CarbonImmutable::today()->startOfMonth();
        $people = User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get();
        $rows = $report->rows($people, $m);
        $doctors = CompanySetting::current()->fieldDoctors();
        if ($fmt = $request->query('export')) {
            $fmt = Sheets::format($fmt);
            $head = array_merge([__('Name'), __('Reports sent'), __('Approved'), __('Days missed'), __('Visits'), __('Visits a day')],
                $doctors ? [__('Doctors'), __('Chemists'), __('Stockists')] : [], [__('Clients'), __('Orders (POB) ₹')], $doctors ? [__('Samples given'), __('Coverage %')] : []);
            $data = $rows->map(fn ($r) => array_merge([$r->user->name, $r->sent, $r->approved, $r->missed->count(), $r->visits, $r->per_day],
                $doctors ? [$r->doctor, $r->chemist, $r->stockist] : [], [$r->client, $r->pob], $doctors ? [$r->samples, $r->coverage ?? '-'] : []));
            AuditLog::record('report.field', $fmt, ['month' => $m->format('Y-m')]);

            return response()->download(Sheets::write($fmt, $head, $data), 'field-report-'.$m->format('Y-m').'.'.$fmt)->deleteFileAfterSend();
        }

        return view('field.report', ['rows' => $rows, 'm' => $m, 'doctors' => $doctors]);
    }

    public function settings()
    {
        return view('field.settings', ['c' => CompanySetting::current()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['doctors' => ['nullable', 'boolean'], 'visits' => ['required', 'array'], 'visits.A' => ['required', 'integer', 'min:0', 'max:31'],
            'visits.B' => ['required', 'integer', 'min:0', 'max:31'], 'visits.C' => ['required', 'integer', 'min:0', 'max:31'], 'dcr_reminder' => ['nullable', 'boolean']]);
        $c = CompanySetting::current();
        $c->update(['field_config' => ['doctors' => $request->boolean('doctors'), 'visits' => array_map('intval', $data['visits']), 'dcr_reminder' => $request->boolean('dcr_reminder')]]);
        CompanySetting::forget();
        AuditLog::record('field.settings');

        return back()->with('ok', __('Saved.'));
    }
}
