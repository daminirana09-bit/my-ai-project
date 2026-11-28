@extends('layouts.app')
@section('title', __('Tour plan'))
@section('content')
@php
  $S = \App\Models\DailyReport::STATUSES; $tone = ['draft' => '', 'submitted' => 'warn', 'approved' => 'good', 'rejected' => 'bad'][$plan->status] ?? '';
  $edit = $mine && $plan->editable(); $days = $plan->days ?? []; $names = $partners->pluck('name', 'id');
@endphp
<div class="head"><div><h1>{{ __('Tour plan') }} · {{ $m->format('F Y') }}@unless($mine) · {{ $plan->user?->name }}@endunless <span class="pill {{ $tone }}">{{ __($S[$plan->status] ?? $plan->status) }}</span></h1>
  <p>{{ __('Which area you will work in on each day, and with whom. Send it to your manager before the month starts.') }}</p></div>
  @if($mine)<div class="chips">@foreach([-1, 0, 1] as $i)@php $mm = today()->startOfMonth()->addMonths($i); @endphp<a class="chip {{ $mm->format('Y-m') === $m->format('Y-m') ? 'on' : '' }}" href="{{ route('tour', ['month' => $mm->format('Y-m')]) }}">{{ $mm->format('M Y') }}</a>@endforeach</div>@endif</div>
@if($plan->status === 'rejected' && $plan->review_note)<p class="flash bad">{{ __('Sent back by :name: :note', ['name' => $plan->reviewer?->name ?? __('Manager'), 'note' => $plan->review_note]) }}</p>@endif
@error('month')<p class="flash bad">{{ $message }}</p>@enderror

<form method="post" action="{{ route('tour.save') }}">@csrf<input type="hidden" name="month" value="{{ $m->format('Y-m') }}">
<section class="card flush">
  <div class="tbl"><table class="tour">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Area') }}</th><th>{{ __('Work / doctors to meet') }}</th><th>{{ __('With') }}</th></tr></thead>
    <tbody>
    @foreach($dates as $x)
      @php $k = $x['date']->toDateString(); $v = $days[$k] ?? []; @endphp
      <tr class="{{ $x['off'] || $x['holiday'] ? 'muted-row' : '' }}"><td class="nowrap"><b>{{ $x['date']->format('d D') }}</b>@if($x['off'])<span class="sub">{{ __('Weekly off') }}</span>@elseif($x['holiday'])<span class="sub">{{ __('Holiday') }}</span>@endif</td>
        @if($edit)
          <td><label for="a-{{ $k }}" class="sr">{{ __('Area') }}</label><input id="a-{{ $k }}" name="area[{{ $k }}]" maxlength="100" value="{{ $v['area'] ?? '' }}"></td>
          <td><label for="n-{{ $k }}" class="sr">{{ __('Work / doctors to meet') }}</label><input id="n-{{ $k }}" name="note[{{ $k }}]" maxlength="200" value="{{ $v['note'] ?? '' }}"></td>
          <td><label for="w-{{ $k }}" class="sr">{{ __('With') }}</label><select id="w-{{ $k }}" name="with[{{ $k }}]"><option value="">—</option>@foreach($partners as $u)<option value="{{ $u->id }}" @selected(($v['with'] ?? null) == $u->id)>{{ $u->name }}</option>@endforeach</select></td>
        @else
          <td>{{ $v['area'] ?? '' }}</td><td class="small">{{ $v['note'] ?? '' }}</td><td class="small">{{ isset($v['with']) && $v['with'] ? ($names[$v['with']] ?? '') : '' }}</td>
        @endif
      </tr>
    @endforeach
    </tbody>
  </table></div>
</section>
@if($edit)<div class="row"><button class="btn">{{ __('Save') }}</button><button class="btn p" name="send" value="1" data-confirm="{{ __('Send this plan to your manager?') }}">{{ __('Send to manager') }}</button></div>@endif
</form>

@if(($canReview ?? false))
<section class="card form">
  <h2>{{ __('Your decision') }}</h2>
  <form method="post" action="{{ route('tour.review', $plan) }}" class="form">@csrf
    <div class="field"><label for="tv_note">{{ __('Note (needed when sending back)') }}</label><input id="tv_note" name="note" maxlength="500">@error('note')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <div class="row"><button class="btn p" name="decision" value="approve">{{ __('Approve') }}</button><button class="btn bad" name="decision" value="reject">{{ __('Send back') }}</button></div>
  </form>
</section>
@endif
@endsection
