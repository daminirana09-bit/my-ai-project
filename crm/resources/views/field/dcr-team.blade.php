@extends('layouts.app')
@section('title', __('Team daily reports'))
@section('content')
@php $S = \App\Models\DailyReport::STATUSES; $A = \App\Models\AttendanceDay::STATUSES; @endphp
<div class="head"><div><h1>{{ __('Team daily reports') }}</h1><p>{{ __('Who sent the daily report, how many visits and orders. Open a report to approve it or send it back.') }}</p></div>
  <form method="get" action="{{ route('dcr.team') }}" class="row"><label for="t_date" class="sr">{{ __('Date') }}</label><input type="date" id="t_date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}"><button class="btn">{{ __('Show') }}</button></form></div>

@if($waiting->isNotEmpty())
<section class="card">
  <h2>{{ __('Waiting for your approval') }} <span class="pill warn">{{ $waiting->count() }}</span></h2>
  <div class="list">@foreach($waiting as $w)<a class="item" href="{{ route('dcr.view', $w) }}"><span class="bar warn"></span><div><b>{{ $w->user?->name }}</b><small>{{ $w->date->format('d M Y') }} · {{ __('Sent :t', ['t' => $w->submitted_at?->diffForHumans()]) }}</small></div><span class="btn sm">{{ __('Open') }}</span></a>@endforeach</div>
</section>
@endif

<section class="card flush">
  <div class="ch"><h2>{{ $date->format('d M Y') }}</h2></div>
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Attendance') }}</th><th>{{ __('Report') }}</th><th class="r">{{ __('Visits') }}</th><th class="r">{{ __('Orders (POB) ₹') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($people as $p)
      @php $rep = $reports[$p->id] ?? null; $att = $attendance[$p->id] ?? null; @endphp
      <tr><td><b>{{ $p->name }}</b></td>
        <td>@if($att)<span class="pill {{ $att->status }}">{{ __($A[$att->status] ?? $att->status) }}</span>@else<span class="muted small">—</span>@endif</td>
        <td>@if($rep && $rep->status !== 'draft')<span class="pill {{ ['submitted' => 'warn', 'approved' => 'good', 'rejected' => 'bad'][$rep->status] ?? '' }}">{{ __($S[$rep->status]) }}</span>@else<span class="pill bad">{{ __('Not sent') }}</span>@endif</td>
        <td class="r num">{{ $rep?->entries_count ?? 0 }}</td><td class="r num">{{ number_format((float) ($rep?->pob ?? 0), 0) }}</td>
        <td>@if($rep && $rep->status !== 'draft')<a class="btn sm" href="{{ route('dcr.view', $rep) }}">{{ __('Open') }}</a>@endif</td></tr>
    @empty
      <tr><td colspan="6" class="empty">{{ __('No one in your team yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
