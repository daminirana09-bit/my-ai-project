@extends('layouts.app')
@section('title', __('Plans & payments setup'))
@section('content')
@php $h = $c->hub_config ?? []; @endphp
<div class="head"><div><h1>{{ __('Plans & payments setup') }}</h1><p>{{ __('Your CRM plans (monthly and yearly price, people allowed) and your Razorpay account. Customers pay straight into your account.') }}</p></div></div>
<section class="card form">
  <h2>{{ __('Plans') }}</h2>
  @foreach($plans as $p)
    <form method="post" action="{{ route('hub.plans.update', $p) }}" class="f4 bot-row {{ $p->active ? '' : 'off' }}">@csrf @method('put')
      <div class="field"><label for="pn{{ $p->id }}">{{ __('Plan name') }}</label><input id="pn{{ $p->id }}" name="name" required maxlength="60" value="{{ $p->name }}"></div>
      <div class="field"><label for="pm{{ $p->id }}">{{ __('₹ per month') }}</label><input type="number" id="pm{{ $p->id }}" name="price_monthly" min="0" step="1" value="{{ (float) $p->price_monthly }}"></div>
      <div class="field"><label for="py{{ $p->id }}">{{ __('₹ per year') }}</label><input type="number" id="py{{ $p->id }}" name="price_yearly" min="0" step="1" value="{{ (float) $p->price_yearly }}"></div>
      <div class="field"><label for="pu{{ $p->id }}">{{ __('People allowed (empty = no limit)') }}</label><input type="number" id="pu{{ $p->id }}" name="max_users" min="1" value="{{ $p->max_users }}"></div>
      <div class="field span2"><label for="pf{{ $p->id }}">{{ __('What is included') }}</label><input id="pf{{ $p->id }}" name="features" maxlength="500" value="{{ $p->features }}"></div>
      <div class="row"><label class="check"><input type="checkbox" name="active" value="1" @checked($p->active)> {{ __('On sale') }}</label><button class="btn sm">{{ __('Save') }}</button></div>
    </form>
  @endforeach
  <form method="post" action="{{ route('hub.plans.store') }}" class="f4 bot-add">@csrf
    <div class="field"><label for="n_name">{{ __('Plan name') }}</label><input id="n_name" name="name" required maxlength="60" placeholder="{{ __('e.g. Starter') }}"></div>
    <div class="field"><label for="n_m">{{ __('₹ per month') }}</label><input type="number" id="n_m" name="price_monthly" min="0" step="1" placeholder="1999"></div>
    <div class="field"><label for="n_y">{{ __('₹ per year') }}</label><input type="number" id="n_y" name="price_yearly" min="0" step="1" placeholder="19999"></div>
    <div class="field"><label for="n_u">{{ __('People allowed (empty = no limit)') }}</label><input type="number" id="n_u" name="max_users" min="1" placeholder="10"></div>
    <div class="field span2"><label for="n_f">{{ __('What is included') }}</label><input id="n_f" name="features" maxlength="500" placeholder="{{ __('Leads, WhatsApp, HR, payroll, reports') }}"></div>
    <div><button class="btn p"><x-icon name="plus"/>{{ __('Add plan') }}</button></div>
  </form>
</section>
<form method="post" action="{{ route('hub.settings') }}" class="card form" id="razorpay">
  @csrf
  <h2>Razorpay</h2>
  <p class="small muted">{{ __('Razorpay Dashboard → Account & Settings → API keys. Then Webhooks → add the URL below with the events payment_link.paid, subscription.charged, subscription.halted and subscription.cancelled, and a secret.') }}</p>
  <dl class="dl"><dt>{{ __('Webhook URL') }}</dt><dd class="mono">{{ url('/webhook/razorpay') }}</dd><dt>{{ __('Licence server address for customer CRMs') }}</dt><dd class="mono">{{ url('/') }}</dd></dl>
  <div class="f3">
    <div class="field"><label for="rk">{{ __('Key ID') }}</label><input id="rk" name="razorpay_key_id" maxlength="60" value="{{ $h['razorpay_key_id'] ?? '' }}" placeholder="rzp_live_…" autocomplete="off"></div>
    <div class="field"><label for="rs">{{ __('Key secret') }}</label><input type="password" id="rs" name="razorpay_key_secret" maxlength="100" autocomplete="off" placeholder="{{ ! empty($h['razorpay_key_secret']) ? __('Saved. Leave empty to keep.') : '' }}"></div>
    <div class="field"><label for="rw">{{ __('Webhook secret') }}</label><input type="password" id="rw" name="razorpay_webhook_secret" maxlength="100" autocomplete="off" placeholder="{{ ! empty($h['razorpay_webhook_secret']) ? __('Saved. Leave empty to keep.') : '' }}"></div>
  </div>
  <div class="field"><label for="pi">{{ __('Payment instructions when online payment is not available (UPI ID, bank details)') }}</label><textarea id="pi" name="payment_instructions" rows="2" maxlength="1000">{{ $h['payment_instructions'] ?? '' }}</textarea></div>
  <div><button class="btn p">{{ __('Save') }}</button></div>
</form>
@endsection
