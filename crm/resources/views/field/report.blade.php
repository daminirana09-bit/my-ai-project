@extends('layouts.app')
@section('title', __('Field report'))
@section('content')
<div class="head"><div><h1>{{ __('Field report') }} · {{ $m->format('F Y') }}</h1><p>{{ __('Each person\'s month in the field: daily reports sent, days missed, visits, orders booked and how many of their doctors were met as often as planned.') }}</p></div>
  <div class="row"><form method="get" action="{{ route('reports.field') }}" class="row"><label for="fr_m" class="sr">{{ __('Month') }}</label><input type="month" id="fr_m" name="month" value="{{ $m->format('Y-m') }}"><button class="btn">{{ __('Show') }}</button></form>
    <a class="btn" href="{{ route('reports.field', ['month' => $m->format('Y-m'), 'export' => 'xlsx']) }}"><x-icon name="download"/>{{ __('Export Excel') }}</a></div></div>
<section class="card flush">
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Name') }}</th><th class="r">{{ __('Reports sent') }}</th><th class="r">{{ __('Days missed') }}</th><th class="r">{{ __('Visits') }}</th><th class="r">{{ __('Visits a day') }}</th>
      @if($doctors)<th class="r">{{ __('Doctors') }}</th><th class="r">{{ __('Chemists') }}</th><th class="r">{{ __('Stockists') }}</th>@endif<th class="r">{{ __('Clients') }}</th><th class="r">{{ __('Orders (POB) ₹') }}</th>
      @if($doctors)<th class="r">{{ __('Samples given') }}</th><th class="r">{{ __('Coverage %') }}</th>@endif</tr></thead>
    <tbody>
    @forelse($rows as $r)
      <tr><td><b>{{ $r->user->name }}</b></td><td class="r num">{{ $r->sent }}<span class="sub">{{ __(':n approved', ['n' => $r->approved]) }}</span></td>
        <td class="r num">@if($r->missed->count())<span class="pill bad" title="{{ $r->missed->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->implode(', ') }}">{{ $r->missed->count() }}</span>@else 0 @endif</td>
        <td class="r num">{{ $r->visits }}</td><td class="r num">{{ $r->per_day }}</td>
        @if($doctors)<td class="r num">{{ $r->doctor }}</td><td class="r num">{{ $r->chemist }}</td><td class="r num">{{ $r->stockist }}</td>@endif
        <td class="r num">{{ $r->client }}</td><td class="r num">{{ number_format($r->pob, 0) }}</td>
        @if($doctors)<td class="r num">{{ $r->samples }}</td><td class="r num">@if($r->coverage !== null)<span class="pill {{ $r->coverage >= 80 ? 'good' : ($r->coverage >= 50 ? 'warn' : 'bad') }}">{{ $r->coverage }}%</span><span class="sub">{{ $r->covered }} / {{ $r->contacts }}</span>@else — @endif</td>@endif</tr>
    @empty
      <tr><td colspan="12" class="empty">{{ __('No one in your team yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
