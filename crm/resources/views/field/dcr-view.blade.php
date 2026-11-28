@extends('layouts.app')
@section('title', __('Daily report'))
@section('content')
@php $S = \App\Models\DailyReport::STATUSES; $K = \App\Models\DailyReportEntry::KINDS; $tone = ['draft' => '', 'submitted' => 'warn', 'approved' => 'good', 'rejected' => 'bad'][$r->status] ?? ''; @endphp
<div class="head"><div><h1>{{ $r->user?->name }} · {{ $r->date->format('d M Y') }} <span class="pill {{ $tone }}">{{ __($S[$r->status]) }}</span></h1>
  <p>{{ __('Area worked') }}: <b>{{ $r->area ?: '—' }}</b> · {{ __('Worked with (joint work)') }}: <b>{{ $r->partner?->name ?? __('Alone') }}</b>
  · {{ __('Visits') }}: <b>{{ $r->entries->count() }}</b> · {{ __('Orders (POB) ₹') }}: <b>{{ number_format((float) $r->entries->sum('order_value'), 0) }}</b></p></div>
  <a class="btn" href="{{ route('tracking.person', ['user' => $r->user_id, 'date' => $r->date->toDateString()]) }}"><x-icon name="pin"/>{{ __('Day on the map') }}</a></div>

<section class="card flush">
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Met') }}</th><th>{{ __('Products') }}</th><th>{{ __('Samples') }}</th><th class="r">{{ __('Order (POB)') }}</th><th>{{ __('Remarks') }}</th></tr></thead>
    <tbody>
    @forelse($r->entries as $e)
      <tr><td class="nowrap">{{ $e->time ? \Illuminate\Support\Carbon::parse($e->time)->format('h:i A') : '—' }}</td>
        <td><b>{{ $e->who() }}</b><span class="sub">{{ __($K[$e->kind] ?? $e->kind) }}@if($e->contact?->speciality) · {{ $e->contact->speciality }}@endif @if($e->contact?->area) · {{ $e->contact->area }}@endif</span>
          @if($e->distance_m !== null && $e->distance_m > 300)<span class="sub bad-t">{{ __(':d from their place', ['d' => \App\Http\Controllers\TrackingController::distanceLabel($e->distance_m)]) }}</span>@elseif($e->lat)<span class="sub good-t">{{ __('Location saved') }}</span>@endif</td>
        <td class="small">{{ collect($e->products ?? [])->map(fn ($p) => $products[$p] ?? '')->filter()->implode(', ') ?: '—' }}</td>
        <td class="small">{{ collect($e->samples ?? [])->map(fn ($s) => ($products[$s['product_id']] ?? '').' × '.$s['qty'])->implode(', ') ?: '—' }}</td>
        <td class="r num">{{ $e->order_value > 0 ? number_format((float) $e->order_value, 0) : '—' }}@if($e->order_note)<span class="sub">{{ $e->order_note }}</span>@endif</td>
        <td class="small">{{ $e->remarks }}</td></tr>
    @empty
      <tr><td colspan="6" class="empty">{{ __('No visits in this report.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@if($r->remarks || $r->next_plan)
<section class="card">@if($r->remarks)<p><b>{{ __('Remarks for the day') }}:</b> {{ $r->remarks }}</p>@endif @if($r->next_plan)<p><b>{{ __('Plan for tomorrow') }}:</b> {{ $r->next_plan }}</p>@endif</section>
@endif
@if($r->review_note)<p class="flash {{ $r->status === 'rejected' ? 'bad' : '' }}">{{ $r->reviewer?->name }}: {{ $r->review_note }}</p>@endif

@if($canReview)
<section class="card form">
  <h2>{{ __('Your decision') }}</h2>
  <form method="post" action="{{ route('dcr.review', $r) }}" class="form">@csrf
    <div class="field"><label for="rv_note">{{ __('Note (needed when sending back)') }}</label><input id="rv_note" name="note" maxlength="500">@error('note')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <div class="row"><button class="btn p" name="decision" value="approve">{{ __('Approve') }}</button><button class="btn bad" name="decision" value="reject">{{ __('Send back') }}</button></div>
  </form>
</section>
@endif
@endsection
