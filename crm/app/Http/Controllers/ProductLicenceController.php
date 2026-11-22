<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Licence\ProductKey;
use Illuminate\Http\Request;

/** Admin → Licence: the one-time licence key from Solvix Web for this website. */
class ProductLicenceController extends Controller
{
    public function __construct(private ProductKey $key) {}

    public function show(Request $request)
    {
        return view('licence.product', ['state' => $this->key->state($request->getHost()), 'p' => $this->key->details(), 'host' => $request->getHost(),
            'users' => User::active()->count()]);
    }

    public function save(Request $request)
    {
        $key = $request->validate(['key' => ['required', 'string', 'max:3000']])['key'];
        if ($problem = $this->key->save($key, $request->getHost())) {
            return back()->withErrors(['key' => $problem]);
        }
        AuditLog::record('licence.key');

        return redirect()->route('dashboard')->with('ok', __('Licence key saved. Thank you for choosing Solvix Web!'));
    }
}
