@extends('layouts.app')
@section('title', __('New leads'))
@section('content')
@php $via = \App\Http\Controllers\IncomingLeadsController::VIA; @endphp
<div class="head"><div><h1>{{ __('New leads') }}</h1>
  <p>{{ __('Every new enquiry from every platform comes here first, with the exact time it came in. Only the admin and managers see this page: give each lead to someone in your team.') }}</p></div></div>

<div class="chips">
  <a class="chip {{ $show === 'waiting' ? 'on' : '' }}" href="{{ route('leads.incoming') }}">{{ __('Waiting to be given') }} <b>{{ $waiting }}</b></a>
  <a class="chip {{ $show === 'assigned' ? 'on' : '' }}" href="{{ route('leads.incoming', ['show' => 'assigned']) }}">{{ __('Given out (30 days)') }}</a>
  <span class="chip">{{ __('New today') }} <b>{{ $today }}</b></span>
</div>

<form method="get" action="{{ route('leads.incoming') }}" class="card form filters">
  <input type="hidden" name="show" value="{{ $show }}">
  <div class="f3">
    <div class="field"><label for="f_source">{{ __('Platform') }}</label><select id="f_source" name="source"><option value="">{{ __('All') }}</option>
      @foreach($sources as $s)<option value="{{ $s }}" @selected(($f['source'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="field"><label for="f_from">{{ __('From') }}</label><input type="date" id="f_from" name="from" value="{{ $f['from'] ?? '' }}"></div>
    <div class="field"><label for="f_to">{{ __('To') }}</label><input type="date" id="f_to" name="to" value="{{ $f['to'] ?? '' }}"></div>
  </div>
  <div class="row"><button class="btn">{{ __('Filter') }}</button><a class="btn" href="{{ route('leads.incoming', ['show' => $show]) }}">{{ __('Clear') }}</a></div>
</form>

@if($show === 'waiting' && $leads->isNotEmpty())
<div class="card form bulk">
  <form id="bulk" method="post" action="{{ route('leads.incoming.assign') }}">@csrf</form>
  <div class="row">
    <label class="check"><input type="checkbox" data-check-all="lead-pick"> {{ __('Tick all on this page') }}</label>
    <label for="bulk_owner" class="sr">{{ __('Give to') }}</label>
    <select id="bulk_owner" name="owner_id" form="bulk" required><option value="">{{ __('Give ticked leads to…') }}</option>
      @foreach($team as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ __(\App\Models\User::ROLES[$u->role]) }})</option>@endforeach</select>
    <button class="btn p" form="bulk">{{ __('Give ticked leads') }}</button>
  </div>
</div>
@endif

<section class="card flush">
  <div class="tbl"><table class="incoming">
    <thead><tr>@if($show === 'waiting')<th><span class="sr">{{ __('Tick') }}</span></th>@endif<th>{{ __('Came in') }}</th><th>{{ __('Platform') }}</th><th>{{ __('Client') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Requirement') }}</th><th>{{ $show === 'waiting' ? __('Give to') : __('Given to') }}</th></tr></thead>
    <tbody>
    @forelse($leads as $l)
      @php $digits = preg_replace('/\D+/', '', (string) $l->phone); $wa = strlen($digits) === 10 ? '91'.$digits : $digits; @endphp
      <tr>
        @if($show === 'waiting')<td><input type="checkbox" name="lead_ids[]" value="{{ $l->id }}" form="bulk" class="lead-pick" aria-label="{{ __('Tick') }} {{ $l->firm_name }}"></td>@endif
        <td class="nowrap"><b>{{ $l->created_at->format('d M Y') }}</b><span class="sub">{{ $l->created_at->format('h:i:s A') }}</span><span class="sub">{{ $l->created_at->diffForHumans() }}</span></td>
        <td><span class="pill accent">{{ $l->source ?: '—' }}</span><span class="sub">{{ __($via[$l->created_via] ?? 'Added by hand') }}</span>@if($l->campaign)<span class="sub">{{ $l->campaign }}</span>@endif</td>
        <td><a href="{{ route('leads.show', $l) }}"><b>{{ $l->firm_name }}</b></a>@if($l->contact_name && $l->contact_name !== $l->firm_name)<span class="sub">{{ $l->contact_name }}</span>@endif
          <span class="sub">{{ collect([$l->city, $l->state])->filter()->implode(', ') }}</span></td>
        <td class="nowrap">@if($l->phone)<a class="mono" href="tel:+{{ $wa }}">{{ $l->phone }}</a><span class="sub"><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer">WhatsApp</a></span>@endif
          @if($l->email)<span class="sub"><a href="mailto:{{ $l->email }}">{{ $l->email }}</a></span>@endif</td>
        <td class="small">{{ $l->requirement }}@if($l->notes && $l->notes !== $l->requirement)<span class="sub">{{ \Illuminate\Support\Str::limit($l->notes, 160) }}</span>@endif</td>
        <td>
          @if($show === 'waiting')
            <form id="as-{{ $l->id }}" method="post" action="{{ route('leads.incoming.assign') }}">@csrf<input type="hidden" name="lead_ids[]" value="{{ $l->id }}"></form>
            <div class="row nowrap"><label for="o-{{ $l->id }}" class="sr">{{ __('Give to') }}</label>
              <select id="o-{{ $l->id }}" name="owner_id" form="as-{{ $l->id }}" required><option value="">—</option>@foreach($team as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
              <button class="btn sm p" form="as-{{ $l->id }}">{{ __('Give') }}</button></div>
          @else
            <b>{{ $l->owner?->name }}</b><span class="sub"><span class="pill {{ $l->status }}">{{ __(\App\Models\Lead::STATUSES[$l->status]) }}</span></span>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">{{ $show === 'waiting' ? __('No new leads waiting. Every lead has someone.') : __('No leads given out in the last 30 days.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
{{ $leads->links() }}
@endsection
