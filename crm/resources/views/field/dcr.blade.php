@extends('layouts.app')
@section('title', __('Daily report'))
@section('content')
@php
  $S = \App\Models\DailyReport::STATUSES; $K = \App\Models\DailyReportEntry::KINDS; $T = \App\Models\FieldContact::TYPES;
  $edit = $r->editable(); $pnames = $products->pluck('name', 'id');
  $tone = ['draft' => '', 'submitted' => 'warn', 'approved' => 'good', 'rejected' => 'bad'][$r->status] ?? '';
@endphp
<div class="head"><div><h1>{{ __('Daily report') }} · {{ $d->format('d M Y') }} <span class="pill {{ $tone }}">{{ __($S[$r->status]) }}</span></h1>
  <p>{{ __('Note every visit of the day: whom you met, what you talked about, samples and orders. Then send it to your manager.') }}</p></div></div>

<div class="chips">@foreach($days as $x)<a class="chip {{ $x->isSameDay($d) ? 'on' : '' }}" href="{{ route('dcr', ['date' => $x->toDateString()]) }}">{{ $x->isToday() ? __('Today') : ($x->isYesterday() ? __('Yesterday') : $x->format('d M')) }}</a>@endforeach</div>

@if($r->status === 'rejected' && $r->review_note)<p class="flash bad">{{ __('Sent back by :name: :note', ['name' => $r->reviewer?->name ?? __('Manager'), 'note' => $r->review_note]) }}</p>@endif
@if($plan)<p class="flash">{{ __('Tour plan for today:') }} <b>{{ $plan['area'] ?? '' }}</b>@if(filled($plan['note'] ?? null)) · {{ $plan['note'] }}@endif</p>@endif

@if($edit && $checkins->isNotEmpty())
<section class="card">
  <h2>{{ __('Visits you checked in today') }}</h2>
  <div class="list">@foreach($checkins as $c)
    <div class="item"><span class="bar info"></span><div><b>{{ $c->lead?->firm_name }}</b><small>{{ $c->occurred_at->format('h:i A') }} · {{ $c->lead?->city }}</small></div>
      <form method="post" action="{{ route('dcr.entry', $d->toDateString()) }}">@csrf<input type="hidden" name="kind" value="lead"><input type="hidden" name="lead_id" value="{{ $c->lead_id }}"><input type="hidden" name="time" value="{{ $c->occurred_at->format('H:i') }}">
        <button class="btn sm">{{ __('Add to report') }}</button></form></div>
  @endforeach</div>
</section>
@endif

<section class="card flush">
  <div class="ch"><h2>{{ __('Visits') }} <span class="pill accent">{{ $r->exists ? $r->entries->count() : 0 }}</span></h2>
    @if($r->exists && $r->entries->sum('order_value') > 0)<span class="small">{{ __('Orders') }}: <b>₹{{ number_format((float) $r->entries->sum('order_value'), 0) }}</b></span>@endif</div>
  <div class="list">
  @forelse($r->exists ? $r->entries : [] as $e)
    <div class="item dcr-visit"><span class="bar {{ $e->order_value > 0 ? 'good' : 'info' }}"></span>
      <div><b>{{ $e->who() }}</b> <span class="pill">{{ __($K[$e->kind] ?? $e->kind) }}</span>
        <small>{{ $e->time ? \Illuminate\Support\Carbon::parse($e->time)->format('h:i A') : '' }}@if($e->contact?->area) · {{ $e->contact->area }}@endif @if($e->distance_m !== null && $e->distance_m > 300) · <span class="bad-t">{{ __(':d from their place', ['d' => \App\Http\Controllers\TrackingController::distanceLabel($e->distance_m)]) }}</span>@endif</small>
        @if($e->products)<small>{{ __('Products') }}: {{ collect($e->products)->map(fn ($p) => $pnames[$p] ?? '')->filter()->implode(', ') }}</small>@endif
        @if($e->samples)<small>{{ __('Samples') }}: {{ collect($e->samples)->map(fn ($s) => ($pnames[$s['product_id']] ?? '').' × '.$s['qty'])->implode(', ') }}</small>@endif
        @if($e->order_value > 0)<small>{{ __('Order (POB)') }}: <b>₹{{ number_format((float) $e->order_value, 0) }}</b> {{ $e->order_note }}</small>@endif
        @if($e->remarks)<small>{{ $e->remarks }}</small>@endif</div>
      @if($edit)<form method="post" action="{{ route('dcr.entry.remove', $e) }}">@csrf @method('delete')<button class="btn sm bad" data-confirm="{{ __('Remove this visit?') }}" aria-label="{{ __('Remove') }}"><x-icon name="trash"/></button></form>@endif
    </div>
  @empty
    <p class="empty">{{ __('No visits yet.') }}</p>
  @endforelse
  </div>
</section>

@if($edit)
<details class="card form" id="add-visit" @if($errors->hasAny(['kind', 'field_contact_id', 'lead_id', 'name', 'sample_qty']) || ! $r->exists || $r->entries->isEmpty()) open @endif>
  <summary><b>{{ __('Add a visit') }}</b></summary>
  <form method="post" action="{{ route('dcr.entry', $d->toDateString()) }}" class="form" data-geo>@csrf
    <input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="accuracy">
    <div class="f3">
      <div class="field"><label for="v_kind">{{ __('Whom did you meet?') }}</label>
        <select id="v_kind" name="kind" data-kind-switch>
          @if($doctors)<option value="doctor" @selected(old('kind', 'doctor') === 'doctor')>{{ __('From my doctors & chemists') }}</option>@endif
          <option value="lead" @selected(old('kind', $doctors ? 'doctor' : 'lead') === 'lead')>{{ __($K['lead']) }}</option>
          <option value="other" @selected(old('kind') === 'other')>{{ __($K['other']) }}</option>
        </select></div>
      @if($doctors)
      <div class="field" data-kind-show="doctor"><label for="v_contact">{{ __('Doctor / chemist / stockist') }}</label>
        <select id="v_contact" name="field_contact_id"><option value="">—</option>
          @foreach($contacts->groupBy('type') as $type => $list)<optgroup label="{{ __($T[$type] ?? $type) }}">@foreach($list as $c)<option value="{{ $c->id }}" @selected((int) old('field_contact_id') === $c->id)>{{ $c->label() }}@if($c->area) · {{ $c->area }}@endif</option>@endforeach</optgroup>@endforeach
        </select>@error('field_contact_id')<span class="bad-t small">{{ $message }}</span>@enderror
        @if($contacts->isEmpty())<span class="small muted"><a href="{{ route('field.contacts.create') }}">{{ __('Add your doctors and chemists first') }}</a></span>@endif</div>
      @endif
      <div class="field" data-kind-show="lead"><label for="v_lead">{{ __('Client') }}</label>
        <select id="v_lead" name="lead_id"><option value="">—</option>@foreach($leads as $l)<option value="{{ $l->id }}" @selected((int) old('lead_id') === $l->id)>{{ $l->firm_name }}@if($l->city) · {{ $l->city }}@endif</option>@endforeach</select>
        @error('lead_id')<span class="bad-t small">{{ $message }}</span>@enderror</div>
      <div class="field" data-kind-show="other"><label for="v_name">{{ __('Name') }}</label><input id="v_name" name="name" maxlength="150" value="{{ old('name') }}">@error('name')<span class="bad-t small">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="v_time">{{ __('Time') }}</label><input type="time" id="v_time" name="time" value="{{ old('time', $d->isToday() ? now()->format('H:i') : '') }}"></div>
    </div>
    <div class="field"><label for="v_products">{{ __('Products talked about') }}</label>
      <select id="v_products" name="products[]" multiple size="4">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
      <span class="small muted">{{ __('Hold Ctrl (computer) or tap (phone) to choose more than one.') }}</span></div>
    @if($doctors)
    <div class="f3">
      @for($i = 0; $i < 3; $i++)
        <div class="field"><label for="s_p{{ $i }}">{{ __('Sample :n', ['n' => $i + 1]) }}</label>
          <div class="row"><select id="s_p{{ $i }}" name="sample_product[]"><option value="">—</option>@foreach($products as $p)@if(($stock[$p->id] ?? 0) > 0)<option value="{{ $p->id }}">{{ $p->name }} ({{ $stock[$p->id] }})</option>@endif @endforeach</select>
            <label for="s_q{{ $i }}" class="sr">{{ __('Quantity') }}</label><input type="number" id="s_q{{ $i }}" name="sample_qty[]" min="0" max="10000" placeholder="{{ __('Qty') }}" class="qty"></div></div>
      @endfor
    </div>
    @error('sample_qty')<p class="bad-t small">{{ $message }}</p>@enderror
    @if($stock->filter()->isEmpty())<p class="small muted">{{ __('You have no samples right now. Your manager gives them under Samples.') }}</p>@endif
    @endif
    <div class="f3">
      <div class="field"><label for="v_order">{{ __('Order booked (POB) ₹') }}</label><input type="number" id="v_order" name="order_value" min="0" step="1" value="{{ old('order_value') }}"></div>
      <div class="field"><label for="v_onote">{{ __('Order details') }}</label><input id="v_onote" name="order_note" maxlength="500" value="{{ old('order_note') }}"></div>
    </div>
    <div class="field"><label for="v_rem">{{ __('Remarks') }}</label><textarea id="v_rem" name="remarks" rows="2" maxlength="2000">{{ old('remarks') }}</textarea></div>
    <button class="btn p"><x-icon name="plus"/>{{ __('Add visit') }}</button>
    <p class="small muted">{{ __('Your location is saved with the visit if you allow it.') }}</p>
  </form>
</details>

<section class="card form">
  <h2>{{ __('The day') }}</h2>
  <form method="post" action="{{ route('dcr.save', $d->toDateString()) }}" class="form">@csrf
    <div class="f3">
      <div class="field"><label for="d_area">{{ __('Area worked') }}</label><input id="d_area" name="area" maxlength="150" value="{{ old('area', $r->area ?? ($plan['area'] ?? '')) }}"></div>
      <div class="field"><label for="d_with">{{ __('Worked with (joint work)') }}</label><select id="d_with" name="worked_with"><option value="">{{ __('Alone') }}</option>@foreach($partners as $u)<option value="{{ $u->id }}" @selected((int) old('worked_with', $r->worked_with) === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label for="d_rem">{{ __('Remarks for the day') }}</label><textarea id="d_rem" name="remarks" rows="2" maxlength="3000" placeholder="{{ __('Market news, competitor activity, problems…') }}">{{ old('remarks', $r->remarks) }}</textarea>@error('remarks')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="d_next">{{ __('Plan for tomorrow') }}</label><textarea id="d_next" name="next_plan" rows="2" maxlength="2000">{{ old('next_plan', $r->next_plan) }}</textarea></div>
    <div class="row"><button class="btn">{{ __('Save') }}</button><button class="btn p" name="send" value="1" data-confirm="{{ __('Send this report to your manager? You cannot change it after that.') }}">{{ __('Send to manager') }}</button></div>
  </form>
</section>
@else
<section class="card">
  <h2>{{ __('The day') }}</h2>
  <p>{{ __('Area worked') }}: <b>{{ $r->area ?: '—' }}</b> · {{ __('Worked with (joint work)') }}: <b>{{ $r->partner?->name ?? __('Alone') }}</b></p>
  @if($r->remarks)<p>{{ $r->remarks }}</p>@endif
  @if($r->next_plan)<p class="small">{{ __('Plan for tomorrow') }}: {{ $r->next_plan }}</p>@endif
  <p class="small muted">{{ __('Sent :t', ['t' => $r->submitted_at?->format('d M, h:i A')]) }}@if($r->reviewed_at) · {{ __(':s by :name', ['s' => __($S[$r->status]), 'name' => $r->reviewer?->name]) }}@endif</p>
</section>
@endif
@endsection
