@extends('layouts.app')
@section('title', __('Calling list'))
@section('content')
@php $W = ['due' => __('Follow-up due'), 'new' => __('New lead, not called yet'), 'score' => __('High score')]; @endphp
<div class="head"><div><h1>{{ __('Calling list') }}</h1><p>{{ __('Your clients in the right order: late follow-ups first, then today\'s, new leads, and the highest scores. Call, note the result, and the next one comes up.') }}</p></div>
  <span class="pill accent">{{ __(':n calls today', ['n' => $done]) }}</span></div>
@error('call')<p class="flash bad">{{ $message }}</p>@enderror
@if(! $lead)
  <section class="card"><p class="empty">{{ __('Nothing left to call right now. Well done!') }}</p>
    <form method="post" action="{{ route('dialer.restart') }}">@csrf<button class="btn">{{ __('Show skipped clients again') }}</button></form></section>
@else
<div class="grid g21">
  <section class="card dial">
    <span class="pill {{ $why === 'due' ? 'warn' : 'accent' }}">{{ $W[$why] }}</span>
    @if($lead->score !== null)<span class="pill score {{ $lead->score >= 70 ? 'hot' : ($lead->score >= 40 ? 'warm' : 'cold') }}">{{ __('Score :n', ['n' => $lead->score]) }}</span>@endif
    <h2><a href="{{ route('leads.show', $lead) }}">{{ $lead->firm_name }}</a></h2>
    <p class="muted">{{ implode(' · ', array_filter([$lead->contact_name, $lead->city, $lead->source])) }}@if($lead->next_follow_up_on) · {{ __('Follow-up') }} {{ $lead->next_follow_up_on->format('d M') }}{{ $lead->next_follow_up_time ? ' '.substr($lead->next_follow_up_time, 0, 5) : '' }}@endif</p>
    @if($lead->requirement)<p>{{ $lead->requirement }}</p>@endif
    <div class="row dial-actions">
      @if($canCall)
        <form method="post" action="{{ route('leads.call', $lead) }}">@csrf<button class="btn good big"><x-icon name="phone"/>{{ __('Call now (recorded)') }}</button></form>
      @endif
      <a class="btn {{ $canCall ? '' : 'good big' }}" href="tel:+91{{ \App\Services\Calls\Telephony::digits($lead->phone) }}"><x-icon name="phone"/>{{ $canCall ? __('Call from my phone') : __('Call now') }}</a>
      <a class="btn" href="https://wa.me/91{{ \App\Services\Calls\Telephony::digits($lead->phone) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
      <form method="post" action="{{ route('dialer.skip', $lead) }}">@csrf<button class="btn">{{ __('Skip') }}</button></form>
    </div>
    <form method="post" action="{{ route('dialer.log', $lead) }}" class="form">
      @csrf
      <h3>{{ __('How did the call go?') }}</h3>
      <div class="chips outcome">@foreach(\App\Models\LeadActivity::CALL_OUTCOMES as $k => $l)<label class="chip"><input type="radio" name="outcome" value="{{ $k }}" required @checked($loop->first)> {{ __($l) }}</label>@endforeach</div>
      <div class="field"><label for="d_note">{{ __('What happened?') }}</label><input id="d_note" name="note" maxlength="2000"></div>
      <div class="f3">
        <div class="field"><label for="d_next">{{ __('Next follow-up') }}</label><input type="date" id="d_next" name="next_follow_up_on" min="{{ today()->toDateString() }}"></div>
        <div class="field"><label for="d_time">{{ __('Time') }}</label><input type="time" id="d_time" name="next_follow_up_time"></div>
        <div class="field"><label for="d_status">{{ __('Change status') }}</label><select id="d_status" name="status"><option value="">{{ __('No change') }}</option>@foreach(\App\Models\Lead::STATUSES as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
      </div>
      @if($canCall)<label class="check"><input type="checkbox" name="auto" value="1" @checked($auto)> {{ __('Call the next client automatically after saving') }}</label>@endif
      <div><button class="btn p">{{ __('Save and next') }}</button></div>
    </form>
    @if($lead->activities->isNotEmpty())
      <h3>{{ __('Last time') }}</h3>
      <div class="timeline">@foreach($lead->activities as $a)<div class="tl {{ $a->type }}"><b>{{ __(\App\Models\LeadActivity::TYPES[$a->type] ?? $a->type) }}</b>@if($a->outcome) · {{ __(\App\Models\LeadActivity::CALL_OUTCOMES[$a->outcome] ?? $a->outcome) }}@endif<div>{{ $a->note }}</div><span class="small muted">{{ $a->user?->name }} · {{ $a->occurred_at->format('d M, h:i A') }}</span></div>@endforeach</div>
    @endif
  </section>
  <section class="card flush"><div class="ch"><h2>{{ __('Next in line') }}</h2><span class="small muted">{{ $total }}</span></div>
    <div class="list">@forelse($queue as [$l, $w])
      <a class="item" href="{{ route('leads.show', $l) }}"><span class="bar {{ $w === 'due' ? 'warn' : '' }}"></span><div><b>{{ $l->firm_name }}</b><small>{{ $W[$w] }}{{ $l->city ? ' · '.$l->city : '' }}</small></div><span class="num">{{ $l->score ?? '' }}</span></a>
    @empty<p class="empty">{{ __('No one else.') }}</p>@endforelse</div>
  </section>
</div>
@endif
@endsection
