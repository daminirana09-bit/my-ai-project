@extends('layouts.app')
@section('title', __('Team tour plans'))
@section('content')
@php $S = \App\Models\DailyReport::STATUSES; @endphp
<div class="head"><div><h1>{{ __('Team tour plans') }} · {{ $m->format('F Y') }}</h1><p>{{ __('Each person\'s plan for the month. Open a plan to approve it or send it back.') }}</p></div>
  <div class="chips">@foreach([-1, 0, 1] as $i)@php $mm = today()->startOfMonth()->addMonths($i); @endphp<a class="chip {{ $mm->format('Y-m') === $m->format('Y-m') ? 'on' : '' }}" href="{{ route('tour.team', ['month' => $mm->format('Y-m')]) }}">{{ $mm->format('M Y') }}</a>@endforeach</div></div>
<section class="card flush"><div class="tbl"><table>
  <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Status') }}</th><th class="r">{{ __('Days planned') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($people as $p)
    @php $pl = $plans[$p->id] ?? null; @endphp
    <tr><td><b>{{ $p->name }}</b></td>
      <td>@if($pl && $pl->status !== 'draft')<span class="pill {{ ['submitted' => 'warn', 'approved' => 'good', 'rejected' => 'bad'][$pl->status] ?? '' }}">{{ __($S[$pl->status]) }}</span>@else<span class="pill bad">{{ __('Not sent') }}</span>@endif</td>
      <td class="r num">{{ $pl ? count($pl->days ?? []) : 0 }}</td>
      <td>@if($pl)<a class="btn sm" href="{{ route('tour.view', $pl) }}">{{ __('Open') }}</a>@endif</td></tr>
  @empty
    <tr><td colspan="4" class="empty">{{ __('No one in your team yet.') }}</td></tr>
  @endforelse
  </tbody>
</table></div></section>
@endsection
