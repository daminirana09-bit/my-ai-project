@extends('layouts.app')
@section('title', __('Licence'))
@section('content')
@php $tone = in_array($state, ['ok', 'local']) ? 'good' : 'bad'; @endphp
<div class="head"><div><h1>{{ __('Licence') }} <span class="pill {{ $tone }}">{{ __(\App\Services\Licence\ProductKey::STATES[$state]) }}</span></h1>
  <p>{{ __('Each copy of this CRM is licensed by Solvix Web for one company and its website. The key is checked here on your own server; nothing is sent anywhere.') }}</p></div></div>
@if(! in_array($state, ['ok', 'local']))<p class="flash bad">{{ __('The CRM opens for your team once a valid licence key for this website (:h) is saved. Your data is safe and nothing is deleted.', ['h' => $host]) }}</p>@endif
@if($p)
<section class="kpis">
  <div class="card kpi"><span class="l">{{ __('Licensed to') }}</span><span class="v">{{ $p['c'] }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Website') }}</span><span class="v small">{{ implode(', ', $p['d']) }}</span></div>
  <div class="card kpi"><span class="l">{{ __('People with a login') }}</span><span class="v">{{ $users }}</span><span class="small muted">{{ ($p['u'] ?? null) ? __(':n allowed', ['n' => $p['u']]) : __('no limit') }}</span></div>
  <div class="card kpi"><span class="l">{{ __('Valid until') }}</span><span class="v">{{ ($p['x'] ?? null) ? \Illuminate\Support\Carbon::parse($p['x'])->format('d M Y') : __('Lifetime') }}</span></div>
</section>
@endif
<section class="card form">
  <h2>{{ $p ? __('Change licence key') : __('Enter licence key') }}</h2>
  <form method="post" action="{{ route('licence.product.save') }}" class="form">@csrf
    <div class="field"><label for="key">{{ __('Licence key (starts with SLX1.)') }}</label>
      <textarea id="key" name="key" rows="3" required autocomplete="off" spellcheck="false" class="mono">{{ old('key') }}</textarea>
      @error('key')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <button class="btn p">{{ __('Save key') }}</button>
  </form>
  <p class="small muted">{{ __('No key yet? Solvix Web · Damini Rana · +91 82190 60177') }}</p>
</section>
@endsection
