@extends('layouts.app')
@section('title', __('Customers & licences'))
@section('content')
<div class="head"><div><h1>Solvix Hub</h1><p>{{ __('Every company using the CRM on its own hosting: plan, paid till, payments. Their CRM checks here every day; unpaid ones close after the grace days and open again once paid.') }}</p></div></div>
<section class="kpis">
  <div class="card kpi"><span class="l">{{ __('Monthly recurring revenue') }}</span><span class="v">{{ inr($kpi['mrr']) }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Paid this month') }}</span><span class="v">{{ inr($kpi['month']) }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Active licences') }}</span><span class="v">{{ $kpi['active'] }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Ending in 15 days') }}</span><span class="v">{{ $kpi['expiring'] }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Ended') }}</span><span class="v">{{ $kpi['ended'] }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Customers') }}</span><span class="v">{{ $kpi['customers'] }}</span></div>
</section>
<div class="chips">@foreach(\App\Services\Licence\LicenceManager::HUB_FILTERS as $k => $l)<a class="chip {{ $show === $k ? 'on' : '' }}" href="{{ route('hub', array_filter(['show' => $k])) }}">{{ __($l) }}</a>@endforeach</div>
<section class="card flush">
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Company') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Paid till') }}</th><th>{{ __('Website') }}</th><th class="r">{{ __('Users') }}</th><th>{{ __('Last seen') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>
    @forelse($list as $l)
      @php $ended = $l->valid_until->lt(today()); $soon = ! $ended && $l->valid_until->lte(today()->addDays(15)); @endphp
      <tr><td><a href="{{ route('hub.licence', $l) }}"><b>{{ $l->customer->company }}</b></a><span class="sub">{{ $l->customer->city }}</span></td>
        <td>{{ $l->plan->name }}<span class="sub">{{ $l->period === 'yearly' ? __('Yearly') : __('Monthly') }}@if($l->razorpay_subscription_id) · {{ __('auto-renew') }}@endif</span></td>
        <td><span class="{{ $ended ? 'bad-t' : ($soon ? 'warn-t' : '') }}">{{ $l->valid_until->format('d M Y') }}</span></td>
        <td class="small">{{ $l->domain ?? __('Not activated yet') }}<span class="sub">{{ $l->version ? 'v'.$l->version : '' }}</span></td>
        <td class="r num">{{ $l->active_users ?? '—' }}{{ $l->users() ? ' / '.$l->users() : '' }}</td>
        <td class="small">{{ $l->last_seen_at?->diffForHumans() ?? '—' }}</td>
        <td><span class="pill {{ $l->status === 'active' && ! $ended ? 'good' : 'bad' }}">{{ $ended && $l->status === 'active' ? __('Ended') : __(\App\Models\Hub\HubLicence::STATUSES[$l->status]) }}</span></td></tr>
    @empty
      <tr><td colspan="7" class="empty">{{ __('No customers yet. Add the first one below.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
<form method="post" action="{{ route('hub.customers.store') }}" class="card form" id="new-customer">
  @csrf
  <h2>{{ __('New customer and licence key') }}</h2>
  @if($plans->isEmpty())<p class="flash warn">{{ __('Add a plan first under Plans & payments setup.') }} <a href="{{ route('hub.plans') }}">{{ __('Plans') }}</a></p>@endif
  <div class="f3">
    <div class="field"><label for="company">{{ __('Company') }}</label><input id="company" name="company" required maxlength="150" value="{{ old('company') }}"></div>
    <div class="field"><label for="contact_name">{{ __('Contact person') }}</label><input id="contact_name" name="contact_name" maxlength="100" value="{{ old('contact_name') }}"></div>
    <div class="field"><label for="phone">{{ __('Phone / WhatsApp') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone') }}"></div>
    <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" id="email" name="email" maxlength="150" value="{{ old('email') }}"></div>
    <div class="field"><label for="city">{{ __('City') }}</label><input id="city" name="city" maxlength="80" value="{{ old('city') }}"></div>
    <div class="field"><label for="gstin">GSTIN</label><input id="gstin" name="gstin" maxlength="20" value="{{ old('gstin') }}"></div>
    <div class="field"><label for="hub_plan_id">{{ __('Plan') }}</label><select id="hub_plan_id" name="hub_plan_id" required>@foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} · {{ inr($p->price_monthly) }}/{{ __('month') }} · {{ inr($p->price_yearly) }}/{{ __('year') }}</option>@endforeach</select></div>
    <div class="field"><label for="period">{{ __('Billing') }}</label><select id="period" name="period"><option value="monthly">{{ __('Monthly') }}</option><option value="yearly">{{ __('Yearly') }}</option></select></div>
    <div class="field"><label for="trial_days">{{ __('Free days before the first payment') }}</label><input type="number" id="trial_days" name="trial_days" min="0" max="90" value="{{ old('trial_days', 0) }}" required></div>
  </div>
  <div><button class="btn p" @disabled($plans->isEmpty())><x-icon name="plus"/>{{ __('Add customer and make key') }}</button></div>
</form>
@endsection
