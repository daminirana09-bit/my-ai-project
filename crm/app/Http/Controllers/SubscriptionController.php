<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Licence\LicenceManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The admin's subscription page: plan, days left, users, licence key, pay / renew. */
class SubscriptionController extends Controller
{
    public function __construct(private LicenceManager $licence) {}

    public function show()
    {
        return view('licence.subscription', ['l' => $this->licence, 'd' => $this->licence->data(), 'state' => $this->licence->state(),
            'users' => User::active()->count()]);
    }

    public function activate(Request $request)
    {
        $key = $request->validate(['key' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/']])['key'];
        if ($problem = $this->licence->activate($key)) {
            return back()->withErrors(['key' => $problem]);
        }
        AuditLog::record('licence.activate');

        return redirect()->route('subscription')->with('ok', __('Licence activated. Thank you!'));
    }

    public function check()
    {
        $problem = $this->licence->refresh();

        return $problem ? back()->withErrors(['key' => $problem]) : back()->with('ok', __('Subscription details updated.'));
    }

    public function pay(Request $request)
    {
        $data = $request->validate(['period' => ['required', Rule::in(['monthly', 'yearly'])], 'auto' => ['nullable', 'boolean']]);
        $r = $this->licence->paymentLink($data['period'], $request->boolean('auto'));
        if ($r['url']) {
            return redirect()->away($r['url']);
        }

        return back()->with('warn', $r['message'] ?: __('Payment link not available. Please contact Solvix.'));
    }
}
