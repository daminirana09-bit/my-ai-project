@extends('layouts.app')
@section('title', __('Samples'))
@section('content')
@php $me = auth()->user(); $R = \App\Models\SampleMove::REASONS; $pn = $people->pluck('name', 'id'); @endphp
<div class="head"><div><h1>{{ __('Samples') }}</h1><p>{{ $me->canManage() ? __('Give samples to your team. They hand them out in their daily report, and the balance goes down by itself.') : __('Samples you have now. They go down when you note them in your daily report.') }}</p></div>
  @if($me->canManage() && $people->count() > 1)<form method="get" action="{{ route('samples') }}" class="row"><label for="sm_u" class="sr">{{ __('MR') }}</label><select id="sm_u" name="user"><option value="">{{ __('Everyone') }}</option>@foreach($people as $u)<option value="{{ $u->id }}" @selected($who?->id === $u->id)>{{ $u->name }}</option>@endforeach</select><button class="btn">{{ __('Show') }}</button></form>@endif</div>

<section class="card flush">
  <div class="ch"><h2>{{ __('Balance') }}</h2></div>
  <div class="tbl"><table>
    <thead><tr>@if($me->canManage())<th>{{ __('MR') }}</th>@endif<th>{{ __('Product') }}</th><th class="r">{{ __('In hand') }}</th></tr></thead>
    <tbody>
    @forelse($balances->filter(fn ($b) => (int) $b->q !== 0) as $b)
      <tr>@if($me->canManage())<td>{{ $pn[$b->user_id] ?? '' }}</td>@endif<td>{{ $names[$b->product_id] ?? '' }}</td><td class="r num"><b>{{ (int) $b->q }}</b></td></tr>
    @empty
      <tr><td colspan="3" class="empty">{{ __('No samples in hand.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>

@if($me->canManage())
<section class="card form">
  <h2>{{ __('Give or take back samples') }}</h2>
  <form method="post" action="{{ route('samples.move') }}" class="form">@csrf
    <div class="f3">
      <div class="field"><label for="sm_to">{{ __('MR') }}</label><select id="sm_to" name="user_id" required>@foreach($people as $u)<option value="{{ $u->id }}" @selected($who?->id === $u->id)>{{ $u->name }}</option>@endforeach</select>@error('user_id')<span class="bad-t small">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="sm_p">{{ __('Product') }}</label><select id="sm_p" name="product_id" required>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
      <div class="field"><label for="sm_q">{{ __('Quantity') }}</label><input type="number" id="sm_q" name="qty" min="1" max="100000" required>@error('qty')<span class="bad-t small">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="sm_r">{{ __('What') }}</label><select id="sm_r" name="reason"><option value="issued">{{ __('Give to MR') }}</option><option value="returned">{{ __('MR returned') }}</option><option value="correction_add">{{ __('Correction: add') }}</option><option value="correction_less">{{ __('Correction: less') }}</option></select></div>
      <div class="field"><label for="sm_n">{{ __('Note') }}</label><input id="sm_n" name="note" maxlength="255"></div>
    </div>
    <button class="btn p">{{ __('Save') }}</button>
    @if($products->isEmpty())<p class="small muted">{{ __('Add your products first (Products).') }}</p>@endif
  </form>
</section>
@endif

<section class="card flush">
  <div class="ch"><h2>{{ __('History') }}</h2></div>
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Date') }}</th>@if($me->canManage())<th>{{ __('MR') }}</th>@endif<th>{{ __('Product') }}</th><th class="r">{{ __('Quantity') }}</th><th>{{ __('What') }}</th></tr></thead>
    <tbody>
    @forelse($moves as $mv)
      <tr><td class="nowrap">{{ $mv->date?->format('d M Y') }}</td>@if($me->canManage())<td>{{ $mv->user?->name }}</td>@endif<td>{{ $mv->product?->name }}</td>
        <td class="r num {{ $mv->qty < 0 ? 'bad-t' : 'good-t' }}">{{ $mv->qty > 0 ? '+' : '' }}{{ $mv->qty }}</td><td class="small">{{ __($R[$mv->reason] ?? $mv->reason) }}@if($mv->note) · {{ $mv->note }}@endif</td></tr>
    @empty
      <tr><td colspan="5" class="empty">{{ __('Nothing yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
