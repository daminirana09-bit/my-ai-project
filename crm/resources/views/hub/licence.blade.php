@extends('layouts.app')
@section('title', $l->customer->company)
@section('content')
@php $c = $l->customer; @endphp
<div class="head"><div><h1>{{ $c->company }}</h1><p>{{ $l->plan->name }} · {{ $l->period === 'yearly' ? __('Yearly') : __('Monthly') }} · {{ __('Paid till') }} <b>{{ $l->valid_until->format('d M Y') }}</b></p></div>
  <a class="btn" href="{{ route('hub') }}">{{ __('All customers') }}</a></div>
@if(session('pay_link'))<div class="flash ok">{{ __('Payment link') }}: <span class="mono">{{ session('pay_link') }}</span> <button type="button" class="btn sm" data-copy="{{ session('pay_link') }}">{{ __('Copy') }}</button></div>@endif
<section class="card">
  <h2>{{ __('Licence key') }}</h2>
  <p class="secret">{{ $l->key }} <button type="button" class="btn sm" data-copy="{{ $l->key }}">{{ __('Copy') }}</button></p>
  <p class="small muted">{{ __('The customer enters this under Subscription in their CRM. One key works on one website.') }}
    @if($l->domain) {{ __('In use on') }} <b>{{ $l->domain }}</b>@if($l->version) (v{{ $l->version }})@endif · {{ __('last seen :t', ['t' => $l->last_seen_at?->diffForHumans() ?? '—']) }} · {{ __(':n people with a login', ['n' => $l->active_users ?? 0]) }}@endif</p>
  @if($l->domain)<form method="post" action="{{ route('hub.licence.reset', $l) }}">@csrf<button class="btn sm" data-confirm="{{ __('Free this key so it can be activated on a new website?') }}">{{ __('Move to a new website') }}</button></form>@endif
</section>
<div class="grid g2 stretch">
  <form method="post" action="{{ route('hub.licence.payment', $l) }}" class="card form">
    @csrf
    <h2>{{ __('Payment received') }}</h2>
    <p class="small muted">{{ __('For UPI, bank transfer, cash or cheque. Razorpay payments are added by themselves.') }}</p>
    <div class="f2">
      <div class="field"><label for="p_period">{{ __('For') }}</label><select id="p_period" name="period"><option value="monthly" @selected($l->period === 'monthly')>{{ __('One month') }} ({{ inr($l->plan->price('monthly')) }})</option><option value="yearly" @selected($l->period === 'yearly')>{{ __('One year') }} ({{ inr($l->plan->price('yearly')) }})</option></select></div>
      <div class="field"><label for="amount">{{ __('Amount (₹)') }}</label><input type="number" id="amount" name="amount" min="0" step="0.01" required value="{{ $l->plan->price($l->period) }}"></div>
      <div class="field"><label for="method">{{ __('Paid by') }}</label><select id="method" name="method">@foreach(\App\Models\Hub\HubPayment::METHODS as $k => $m)@if($k !== 'razorpay')<option value="{{ $k }}">{{ __($m) }}</option>@endif @endforeach</select></div>
      <div class="field"><label for="reference">{{ __('UTR / reference') }}</label><input id="reference" name="reference" maxlength="120"></div>
    </div>
    <div><button class="btn p">{{ __('Save payment and extend') }}</button></div>
  </form>
  <form method="post" action="{{ route('hub.licence.link', $l) }}" class="card form">
    @csrf
    <h2>{{ __('Razorpay payment link') }}</h2>
    @if($razorpay)
      <label class="check"><input type="radio" name="period" value="monthly" checked> {{ __('Monthly') }} ({{ inr($l->plan->price('monthly')) }})</label>
      <label class="check"><input type="radio" name="period" value="yearly"> {{ __('Yearly') }} ({{ inr($l->plan->price('yearly')) }})</label>
      <label class="check"><input type="checkbox" name="auto" value="1"> {{ __('Auto-renew (UPI Autopay / card)') }}</label>
      <div><button class="btn">{{ __('Make link') }}</button></div>
      @if($l->subscription_url)<p class="small">{{ __('Auto-renew link') }}: <span class="mono">{{ $l->subscription_url }}</span></p>@endif
    @else
      <p class="small muted">{{ __('Add your Razorpay keys under Plans & payments setup to send payment links.') }}</p>
    @endif
  </form>
</div>
<form method="post" action="{{ route('hub.licence.update', $l) }}" class="card form">
  @csrf @method('put')
  <h2>{{ __('Customer and plan') }}</h2>
  <div class="f3">
    <div class="field"><label for="company">{{ __('Company') }}</label><input id="company" name="company" required maxlength="150" value="{{ $c->company }}"></div>
    <div class="field"><label for="contact_name">{{ __('Contact person') }}</label><input id="contact_name" name="contact_name" maxlength="100" value="{{ $c->contact_name }}"></div>
    <div class="field"><label for="phone">{{ __('Phone / WhatsApp') }}</label><input id="phone" name="phone" maxlength="20" value="{{ $c->phone }}"></div>
    <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" id="email" name="email" maxlength="150" value="{{ $c->email }}"></div>
    <div class="field"><label for="city">{{ __('City') }}</label><input id="city" name="city" maxlength="80" value="{{ $c->city }}"></div>
    <div class="field"><label for="gstin">GSTIN</label><input id="gstin" name="gstin" maxlength="20" value="{{ $c->gstin }}"></div>
    <div class="field"><label for="hub_plan_id">{{ __('Plan') }}</label><select id="hub_plan_id" name="hub_plan_id">@foreach($plans as $p)<option value="{{ $p->id }}" @selected($l->hub_plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div class="field"><label for="period">{{ __('Billing') }}</label><select id="period" name="period"><option value="monthly" @selected($l->period === 'monthly')>{{ __('Monthly') }}</option><option value="yearly" @selected($l->period === 'yearly')>{{ __('Yearly') }}</option></select></div>
    <div class="field"><label for="status">{{ __('Status') }}</label><select id="status" name="status">@foreach(\App\Models\Hub\HubLicence::STATUSES as $k => $s)<option value="{{ $k }}" @selected($l->status === $k)>{{ __($s) }}</option>@endforeach</select></div>
    <div class="field"><label for="valid_until">{{ __('Paid till') }}</label><input type="date" id="valid_until" name="valid_until" required value="{{ $l->valid_until->toDateString() }}"></div>
    <div class="field"><label for="max_users">{{ __('People allowed (empty = plan)') }}</label><input type="number" id="max_users" name="max_users" min="1" value="{{ $l->max_users }}" placeholder="{{ $l->plan->max_users }}"></div>
  </div>
  <div class="field"><label for="notes">{{ __('Notes') }}</label><textarea id="notes" name="notes" rows="2" maxlength="2000">{{ $c->notes }}</textarea></div>
  <div><button class="btn p">{{ __('Save') }}</button></div>
</form>
<section class="card flush">
  <div class="ch"><h2>{{ __('Payments') }}</h2><span class="small muted">{{ inr($l->payments->sum('amount')) }}</span></div>
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th class="r">{{ __('Amount') }}</th><th>{{ __('Paid by') }}</th><th>{{ __('For') }}</th></tr></thead>
    <tbody>@forelse($l->payments as $p)
      <tr><td class="mono">{{ $p->receipt_no }}</td><td>{{ $p->paid_at->format('d M Y') }}</td><td class="r num">{{ inr($p->amount, false) }}</td><td>{{ __(\App\Models\Hub\HubPayment::METHODS[$p->method] ?? $p->method) }}<span class="sub">{{ $p->reference }}</span></td>
        <td class="small">{{ $p->period_from->format('d M Y') }} – {{ $p->period_to->format('d M Y') }}</td></tr>
    @empty<tr><td colspan="5" class="empty">{{ __('No payments yet.') }}</td></tr>@endforelse</tbody>
  </table></div>
</section>
@endsection
