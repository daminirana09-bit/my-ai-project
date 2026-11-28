@extends('layouts.app')
@section('title', $c->exists ? $c->label() : __('Add doctor / chemist'))
@section('content')
@php $T = \App\Models\FieldContact::TYPES; $K = \App\Models\DailyReportEntry::KINDS; @endphp
<div class="head"><div><h1>{{ $c->exists ? $c->label() : __('Add doctor / chemist') }}</h1></div><a class="btn" href="{{ route('field.contacts') }}">{{ __('Back') }}</a></div>
<form method="post" action="{{ $c->exists ? route('field.contacts.update', $c) : route('field.contacts.store') }}" class="card form">@csrf @if($c->exists) @method('put') @endif
  <div class="f3">
    <div class="field"><label for="f_type">{{ __('Type') }}</label><select id="f_type" name="type">@foreach($T as $k => $l)<option value="{{ $k }}" @selected(old('type', $c->type) === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div class="field"><label for="f_name">{{ __('Name') }}</label><input id="f_name" name="name" required maxlength="150" value="{{ old('name', $c->name) }}">@error('name')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="f_class">{{ __('Class') }}</label><select id="f_class" name="class">@foreach(\App\Models\FieldContact::CLASSES as $k => $l)<option value="{{ $k }}" @selected(old('class', $c->class) === $k)>{{ __($l) }} — {{ __(':n visits a month', ['n' => \App\Models\CompanySetting::current()->fieldVisits($k)]) }}</option>@endforeach</select></div>
    <div class="field"><label for="f_spec">{{ __('Speciality') }}</label><input id="f_spec" name="speciality" maxlength="80" value="{{ old('speciality', $c->speciality) }}" placeholder="{{ __('e.g. Dermatologist') }}"></div>
    <div class="field"><label for="f_qual">{{ __('Qualification') }}</label><input id="f_qual" name="qualification" maxlength="80" value="{{ old('qualification', $c->qualification) }}" placeholder="MBBS, MD"></div>
    <div class="field"><label for="f_firm">{{ __('Clinic / shop / hospital') }}</label><input id="f_firm" name="firm" maxlength="150" value="{{ old('firm', $c->firm) }}"></div>
    <div class="field"><label for="f_area">{{ __('Area') }}</label><input id="f_area" name="area" maxlength="100" value="{{ old('area', $c->area) }}"></div>
    <div class="field"><label for="f_city">{{ __('City') }}</label><input id="f_city" name="city" maxlength="80" value="{{ old('city', $c->city) }}"></div>
    <div class="field"><label for="f_phone">{{ __('Phone') }}</label><input id="f_phone" name="phone" maxlength="20" value="{{ old('phone', $c->phone) }}">@error('phone')<span class="bad-t small">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="f_email">{{ __('Email') }}</label><input type="email" id="f_email" name="email" maxlength="150" value="{{ old('email', $c->email) }}"></div>
    <div class="field"><label for="f_bday">{{ __('Birthday') }}</label><input type="date" id="f_bday" name="birthday" value="{{ old('birthday', $c->birthday?->toDateString()) }}"></div>
    <div class="field"><label for="f_ann">{{ __('Anniversary') }}</label><input type="date" id="f_ann" name="anniversary" value="{{ old('anniversary', $c->anniversary?->toDateString()) }}"></div>
    @if($people->count() > 1)<div class="field"><label for="f_owner">{{ __('MR') }}</label><select id="f_owner" name="owner_id">@foreach($people as $u)<option value="{{ $u->id }}" @selected((int) old('owner_id', $c->owner_id) === $u->id)>{{ $u->name }}</option>@endforeach</select>@error('owner_id')<span class="bad-t small">{{ $message }}</span>@enderror</div>@endif
  </div>
  <div class="field"><label for="f_notes">{{ __('Notes') }}</label><textarea id="f_notes" name="notes" rows="2" maxlength="2000">{{ old('notes', $c->notes) }}</textarea></div>
  <div class="row">@if($c->exists)<label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($c->active)> {{ __('Active') }}</label>@endif<button class="btn p">{{ __('Save') }}</button></div>
</form>
@if($c->exists && ($visits ?? collect())->isNotEmpty())
<section class="card"><h2>{{ __('Last visits') }}</h2><div class="list">
  @foreach($visits as $v)<div class="item"><span class="bar info"></span><div><b>{{ $v->report?->date?->format('d M Y') }}</b><small>{{ $v->report?->user?->name }}@if($v->order_value > 0) · ₹{{ number_format((float) $v->order_value, 0) }}@endif @if($v->remarks) · {{ \Illuminate\Support\Str::limit($v->remarks, 80) }}@endif</small></div></div>@endforeach
</div></section>
@endif
@endsection
