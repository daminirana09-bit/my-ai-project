@extends('layouts.app')
@section('title', __('Calling & SMS'))
@section('content')
@php $saved = __('Saved. Leave empty to keep.'); @endphp
<div class="head"><div><h1>{{ __('Calling & SMS') }}</h1><p>{{ __('Connect your cloud telephony account for click-to-call with recording, and your SMS account for SMS follow-ups. Recordings are copied to your own server.') }}</p></div></div>
@error('sms')<p class="flash bad">{{ $message }}</p>@enderror
<form method="post" action="{{ route('calling.update') }}" class="grid g2 stretch">
  @csrf
  <section class="card form">
    <h2>{{ __('Calls and recordings') }}</h2>
    <div class="field"><label for="provider">{{ __('Provider') }}</label><select id="provider" name="provider">@foreach(\App\Services\Calls\Telephony::PROVIDERS as $k => $l)<option value="{{ $k }}" @selected($c->tel('provider', 'none') === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <h3>Exotel</h3>
    <div class="f2">
      <div class="field"><label for="sid">{{ __('Account SID') }}</label><input id="sid" name="sid" value="{{ $c->tel('sid') }}" autocomplete="off"></div>
      <div class="field"><label for="subdomain">{{ __('Region') }}</label><select id="subdomain" name="subdomain"><option value="api.exotel.com" @selected($c->tel('subdomain', 'api.exotel.com') === 'api.exotel.com')>Singapore (api.exotel.com)</option><option value="api.in.exotel.com" @selected($c->tel('subdomain') === 'api.in.exotel.com')>Mumbai (api.in.exotel.com)</option></select></div>
      <div class="field"><label for="api_key">{{ __('API key') }}</label><input type="password" id="api_key" name="api_key" autocomplete="off" placeholder="{{ $c->tel('api_key') ? $saved : '' }}"></div>
      <div class="field"><label for="api_token">{{ __('API token') }}</label><input type="password" id="api_token" name="api_token" autocomplete="off" placeholder="{{ $c->tel('api_token') ? $saved : '' }}"></div>
      <div class="field"><label for="caller_id">{{ __('Exophone (caller ID)') }}</label><input id="caller_id" name="caller_id" value="{{ $c->tel('caller_id') }}" placeholder="0804…"></div>
    </div>
    <p class="small muted">{{ __('Each salesperson\'s mobile number (Users) is rung first, then the client; the client sees your Exophone. Status callback (set by the CRM):') }} </p><p class="secret sm">{{ $exotelUrl }}</p>
    <h3>{{ __('Other providers') }} <span class="small muted">MyOperator, Knowlarity, Tata Smartflo, Servetel, Ozonetel…</span></h3>
    <p class="small muted">{{ __('In your provider\'s panel, set this link as the call webhook / call-end URL. Each call is matched to the client by number (a new number becomes a lead) and its recording is kept here.') }}</p>
    <p class="secret sm">{{ $otherUrl }}</p>
  </section>
  <section class="card form">
    <h2>SMS</h2>
    <div class="field"><label for="sms_provider">{{ __('Provider') }}</label><select id="sms_provider" name="sms_provider">@foreach(\App\Services\Calls\Sms::PROVIDERS as $k => $l)<option value="{{ $k }}" @selected($c->sms('provider', 'none') === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div class="f2">
      <div class="field"><label for="sms_key">{{ __('Auth key / API key') }}</label><input type="password" id="sms_key" name="sms_key" autocomplete="off" placeholder="{{ $c->sms('key') ? $saved : '' }}"></div>
      <div class="field"><label for="sms_sender">{{ __('Sender ID (6 letters, DLT)') }}</label><input id="sms_sender" name="sms_sender" maxlength="11" value="{{ $c->sms('sender') }}"></div>
      <div class="field"><label for="sms_entity_id">{{ __('DLT entity ID') }}</label><input id="sms_entity_id" name="sms_entity_id" maxlength="40" value="{{ $c->sms('entity_id') }}"></div>
    </div>
    <p class="small muted">{{ __('In India every SMS needs a DLT-approved template. Register templates on your DLT portal and with your SMS provider; use their template IDs in Auto follow-ups.') }}</p>
    <div><button class="btn p">{{ __('Save') }}</button></div>
  </section>
</form>
<form method="post" action="{{ route('calling.sms-test') }}" class="card form row">@csrf
  <div class="field"><label for="t_tpl">{{ __('Send a test SMS to my number: template ID') }}</label><input id="t_tpl" name="template_id" maxlength="64" required></div>
  <div class="field"><label for="t_text">{{ __('First blank') }}</label><input id="t_text" name="text" maxlength="30"></div>
  <button class="btn">{{ __('Send test') }}</button>
</form>
@endsection
