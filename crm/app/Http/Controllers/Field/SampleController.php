<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\SampleMove;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Samples: managers give stock to MRs; MRs hand them out in their daily report; everyone sees the balance. */
class SampleController extends Controller
{
    public function index(Request $request)
    {
        FieldContactController::doctorsOn();
        $me = $request->user();
        $people = $me->canManage() ? User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager'])->orderBy('name')->get(['id', 'name']) : collect([$me]);
        $who = $me->canManage() && $request->filled('user') ? $people->firstWhere('id', (int) $request->query('user')) : null;
        $ids = $who ? [$who->id] : $people->pluck('id')->all();
        $bal = SampleMove::whereIn('user_id', $ids)->selectRaw('user_id, product_id, SUM(qty) as q')->groupBy('user_id', 'product_id')->get();

        return view('field.samples', [
            'people' => $people, 'who' => $who, 'products' => Product::where('active', true)->orderBy('name')->get(['id', 'name']),
            'balances' => $bal, 'names' => Product::pluck('name', 'id'),
            'moves' => SampleMove::whereIn('user_id', $ids)->with('product:id,name', 'user:id,name', 'giver:id,name')->latest('id')->limit(100)->get(),
        ]);
    }

    public function move(Request $request)
    {
        FieldContactController::doctorsOn();
        $me = $request->user();
        abort_unless($me->canManage(), 403);
        $data = $request->validate(['user_id' => ['required', 'integer'], 'product_id' => ['required', Rule::exists('products', 'id')],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'], 'reason' => ['required', Rule::in(['issued', 'returned', 'correction_add', 'correction_less'])],
            'note' => ['nullable', 'string', 'max:255']]);
        $to = User::active()->visibleTo($me)->whereIn('role', ['rep', 'manager'])->find((int) $data['user_id']);
        if (! $to) {
            return back()->withErrors(['user_id' => __('Choose a person from your team.')]);
        }
        $sign = in_array($data['reason'], ['issued', 'correction_add'], true) ? 1 : -1;
        if ($sign < 0 && (SampleMove::balances($to->id)[(int) $data['product_id']] ?? 0) < $data['qty']) {
            return back()->withErrors(['qty' => __(':name does not have that many.', ['name' => $to->name])]);
        }
        SampleMove::create(['user_id' => $to->id, 'product_id' => $data['product_id'], 'qty' => $sign * (int) $data['qty'],
            'reason' => str_starts_with($data['reason'], 'correction') ? 'correction' : $data['reason'], 'by' => $me->id, 'note' => $data['note'] ?? null, 'date' => today()->toDateString()]);
        AuditLog::record('samples.'.$data['reason'], "user:{$to->id}", ['product' => (int) $data['product_id'], 'qty' => $sign * (int) $data['qty']]);

        return back()->with('ok', __('Samples updated for :name.', ['name' => $to->name]));
    }
}
