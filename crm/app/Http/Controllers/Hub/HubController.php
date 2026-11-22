<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Hub\HubCustomer;
use App\Models\Hub\HubLicence;
use App\Models\Hub\HubPayment;
use App\Models\Hub\HubPlan;
use App\Services\Hub\Licences;
use App\Services\Hub\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

/** Solvix Hub panel (Solvix's own install, admins): customers, licences, plans, payments, Razorpay. */
class HubController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public function __construct(private Licences $licences) {}

    public static function middleware(): array
    {
        return [function ($request, $next) {
            abort_unless(config('licence.hub'), 404);

            return $next($request);
        }];
    }

    public function index(Request $request)
    {
        $show = (string) $request->query('show', '');
        $all = HubLicence::with('customer', 'plan')->orderBy('valid_until')->get();
        $today = today();
        $list = $all->filter(fn ($l) => match ($show) {
            'expiring' => $l->status === 'active' && $l->valid_until->between($today, $today->copy()->addDays(15)),
            'ended' => $l->valid_until->lt($today) || $l->status !== 'active',
            default => true,
        })->values();

        return view('hub.index', ['list' => $list, 'show' => $show, 'plans' => HubPlan::where('active', true)->orderBy('price_monthly')->get(),
            'kpi' => ['mrr' => $this->licences->mrr(), 'active' => $all->filter(fn ($l) => $l->status === 'active' && $l->valid_until->gte($today))->count(),
                'expiring' => $all->filter(fn ($l) => $l->status === 'active' && $l->valid_until->between($today, $today->copy()->addDays(15)))->count(),
                'ended' => $all->filter(fn ($l) => $l->valid_until->lt($today))->count(), 'customers' => HubCustomer::count(),
                'month' => (float) HubPayment::where('paid_at', '>=', now()->startOfMonth())->sum('amount')]]);
    }

    public function storeCustomer(Request $request)
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:150'], 'contact_name' => ['nullable', 'string', 'max:100'], 'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'], 'city' => ['nullable', 'string', 'max:80'], 'gstin' => ['nullable', 'string', 'max:20'],
            'hub_plan_id' => ['required', Rule::exists('hub_plans', 'id')], 'period' => ['required', Rule::in(['monthly', 'yearly'])],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
        ]);
        $c = HubCustomer::create(collect($data)->only(['company', 'contact_name', 'email', 'phone', 'city', 'gstin'])->all());
        $l = $this->licences->issue($c, HubPlan::findOrFail($data['hub_plan_id']), $data['period'], (int) $data['trial_days']);
        AuditLog::record('hub.customer.add', "hub_licence:{$l->id}");

        return redirect()->route('hub.licence', $l)->with('ok', __('Customer added. Give them this licence key.'));
    }

    public function licence(HubLicence $licence)
    {
        return view('hub.licence', ['l' => $licence->load('customer', 'plan', 'payments'), 'plans' => HubPlan::orderBy('price_monthly')->get(),
            'razorpay' => app(Razorpay::class)->configured()]);
    }

    public function updateLicence(Request $request, HubLicence $licence)
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:150'], 'contact_name' => ['nullable', 'string', 'max:100'], 'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'], 'city' => ['nullable', 'string', 'max:80'], 'gstin' => ['nullable', 'string', 'max:20'], 'notes' => ['nullable', 'string', 'max:2000'],
            'hub_plan_id' => ['required', Rule::exists('hub_plans', 'id')], 'period' => ['required', Rule::in(['monthly', 'yearly'])],
            'status' => ['required', Rule::in(array_keys(HubLicence::STATUSES))], 'valid_until' => ['required', 'date'], 'max_users' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $licence->customer->update(collect($data)->only(['company', 'contact_name', 'email', 'phone', 'city', 'gstin', 'notes'])->all());
        $licence->update(collect($data)->only(['hub_plan_id', 'period', 'status', 'valid_until', 'max_users'])->all());
        AuditLog::record('hub.licence.update', "hub_licence:{$licence->id}");

        return back()->with('ok', __('Saved. The customer\'s CRM picks it up at its next daily check (or "Check now").'));
    }

    /** Payment received outside Razorpay (UPI, bank, cash, cheque): extends by one period. */
    public function recordPayment(Request $request, HubLicence $licence)
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0', 'max:10000000'], 'method' => ['required', Rule::in(array_keys(HubPayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:120'], 'period' => ['required', Rule::in(['monthly', 'yearly'])]]);
        $p = $this->licences->paid($licence, (float) $data['amount'], $data['method'], $data['reference'] ?? null, null, $request->user()->id, $data['period']);
        AuditLog::record('hub.payment', "hub_licence:{$licence->id}", ['amount' => (float) $data['amount']]);

        return back()->with('ok', __('Payment saved (:r). Paid till :d.', ['r' => $p->receipt_no, 'd' => $p->period_to->format('d M Y')]));
    }

    public function paymentLink(Request $request, HubLicence $licence, Razorpay $razorpay)
    {
        $data = $request->validate(['period' => ['required', Rule::in(['monthly', 'yearly'])], 'auto' => ['nullable', 'boolean']]);
        try {
            if ($request->boolean('auto')) {
                $s = $razorpay->subscription($licence, $data['period']);
                $licence->forceFill(['razorpay_subscription_id' => $s['id'], 'subscription_url' => $s['url']])->save();
                $url = $s['url'];
            } else {
                $url = $razorpay->paymentLink($licence, $data['period']);
            }
        } catch (Throwable $e) {
            return back()->withErrors(['link' => $e->getMessage()]);
        }

        return back()->with('ok', __('Payment link ready: send it to the customer.'))->with('pay_link', $url);
    }

    public function resetSite(HubLicence $licence)
    {
        $licence->forceFill(['domain' => null, 'install_id' => null])->save();
        AuditLog::record('hub.licence.reset_site', "hub_licence:{$licence->id}");

        return back()->with('ok', __('The key can now be activated on a new website.'));
    }

    public function plans()
    {
        return view('hub.plans', ['plans' => HubPlan::orderBy('price_monthly')->get(), 'c' => CompanySetting::current()]);
    }

    public function savePlan(Request $request, ?HubPlan $plan = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'price_monthly' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'price_yearly' => ['nullable', 'numeric', 'min:0', 'max:100000000'], 'max_users' => ['nullable', 'integer', 'min:1', 'max:100000'], 'features' => ['nullable', 'string', 'max:500']]);
        $values = $data + ['active' => $plan ? $request->boolean('active') : true];
        if ($plan && ((float) $plan->price_monthly !== (float) ($data['price_monthly'] ?? 0) || (float) $plan->price_yearly !== (float) ($data['price_yearly'] ?? 0))) {
            $values += ['razorpay_plan_monthly' => null, 'razorpay_plan_yearly' => null]; // a new price needs a new Razorpay plan
        }
        $plan ? $plan->update($values) : HubPlan::create($values);

        return back()->with('ok', __('Plan saved.'));
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['razorpay_key_id' => ['nullable', 'string', 'max:60', 'regex:/^rzp_(live|test)_[A-Za-z0-9]+$/'], 'razorpay_key_secret' => ['nullable', 'string', 'max:100'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:100'], 'payment_instructions' => ['nullable', 'string', 'max:1000']]);
        $c = CompanySetting::current();
        $cfg = $c->hub_config ?? [];
        $cfg['razorpay_key_id'] = $data['razorpay_key_id'] ?? null;
        $cfg['payment_instructions'] = $data['payment_instructions'] ?? null;
        foreach (['razorpay_key_secret', 'razorpay_webhook_secret'] as $k) {
            if (filled($data[$k] ?? null)) {
                $cfg[$k] = trim($data[$k]); // empty keeps the saved secret
            }
        }
        $c->update(['hub_config' => $cfg]);
        CompanySetting::forget();
        AuditLog::record('hub.settings');

        return back()->with('ok', __('Hub settings saved.'));
    }
}
