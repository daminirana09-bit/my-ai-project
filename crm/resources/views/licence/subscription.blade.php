@extends('layouts.app')
@section('title', __('Subscription'))
@section('content')
@php
  $labels = \App\Services\Licence\LicenceManager::STATES;
  $tone = in_array($state, ['active', 'unmanaged']) ? 'good' : (in_array($state, ['trial', 'expiring', 'grace']) ? 'warn' : 'bad');
  $days = $l->daysLeft(); $max = $l->maxUsers();
@endphp
<div class="head"><div><h1>{{ __('Subscription') }} <span class="pill {{ $tone }}">{{ __($labels[$state]) }}</span></h1>
  <p>{{ __('This CRM runs on a monthly or yearly plan from Solvix Web. Your data always stays on your own server; renewing keeps the CRM open.') }}</p></div></div>
@if($l->locked())<p class="flash bad">{{ __('The CRM is closed until the subscription is renewed. Nothing is deleted: everything opens again as soon as it is paid.') }}</p>@endif
@if($state === 'unmanaged')
  <section class="card"><p>{{ __('This installation is not linked to a Solvix subscription.') }}</p></section>
@else
<section class="kpis">
  <div class="card kpi"><span class="l">{{ __('Plan') }}</span><span class="v">{{ ($d['plan'] ?? '') ?: __('Free trial') }}</span><span class="small muted">{{ isset($d['period']) && $d['period'] ? __($d['period'] === 'yearly' ? 'Yearly' : 'Monthly') : '' }}</span></div>
  <div class="card kpi"><span class="l">{{ in_array($state, ['trial', 'trial_over']) ? __('Trial ends') : __('Paid till') }}</span>
    <span class="v">{{ in_array($state, ['trial', 'trial_over']) ? $l->trialEnds()->format('d M Y') : \Illuminate\Support\Carbon::parse($d['valid_until'])->format('d M Y') }}</span>
    <span class="small {{ $days !== null && $days < 0 ? 'bad-t' : 'muted' }}">{{ $days === null ? '' : ($days >= 0 ? __(':n days left', ['n' => $days]) : __('ended :n days ago', ['n' => -$days])) }}</span></div>
  <div class="card kpi"><span class="l">{{ __('People with a login') }}</span><span class="v">{{ $users }}{{ $max ? ' / '.$max : '' }}</span><span class="small muted">{{ $max ? __('allowed in this plan') : __('no limit') }}</span></div>
  @if(! empty($d['checked_at']))<div class="card kpi"><span class="l">{{ __('Last checked') }}</span><span class="v small">{{ \Illuminate\Support\Carbon::parse($d['checked_at'])->diffForHumans() }}</span>@if($d['auto_renew'] ?? false)<span class="small good-t">{{ __('Auto-renew is on') }}</span>@endif</div>@endif
</section>
<div class="grid g2 stretch">
  <form method="post" action="{{ route('subscription.activate') }}" class="card form">
    @csrf
    <h2>{{ __('Licence key') }}</h2>
    <p class="small muted">{{ __('Solvix Web gives you the key after you choose a plan. Enter it once; the CRM checks it every day.') }}</p>
    <div class="field"><label for="key">{{ __('Licence key') }}</label><input id="key" name="key" maxlength="40" required autocomplete="off" placeholder="SLX-XXXX-XXXX-XXXX-XXXX" value="{{ old('key') }}"></div>
    <div class="row"><button class="btn p">{{ ! empty($d['key']) ? __('Change key') : __('Activate') }}</button>
      @if(! empty($d['key']))<button class="btn" formaction="{{ route('subscription.check') }}">{{ __('Check now') }}</button>@endif</div>
    @if(! empty($d['key']))<p class="small muted">{{ __('Key in use') }}: <span class="mono">{{ substr($d['key'], 0, 8) }}••••{{ substr($d['key'], -4) }}</span></p>@endif
  </form>
  <form method="post" action="{{ route('subscription.pay') }}" class="card form">
    @csrf
    <h2>{{ __('Pay / renew') }}</h2>
    <p class="small muted">{{ __('Pay by UPI, card or net banking on the secure Razorpay page. The CRM updates by itself after payment.') }}</p>
    <label class="check"><input type="radio" name="period" value="monthly" @checked(($d['period'] ?? 'monthly') !== 'yearly')> {{ __('Monthly') }}</label>
    <label class="check"><input type="radio" name="period" value="yearly" @checked(($d['period'] ?? '') === 'yearly')> {{ __('Yearly') }}</label>
    <label class="check"><input type="checkbox" name="auto" value="1"> {{ __('Renew automatically every period (UPI Autopay / card)') }}</label>
    <div><button class="btn p" @disabled(empty($d['key']))>{{ __('Go to payment') }}</button></div>
    @if(empty($d['key']))<p class="small muted">{{ __('Activate your licence key first, or call Solvix Web: +91 82190 60177.') }}</p>@endif
  </form>
</div>
@endif
<p class="small muted">{{ __('Questions about your plan? Solvix Web · Damini Rana · +91 82190 60177') }}</p>
@endsection
