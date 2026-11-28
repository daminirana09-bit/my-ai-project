@extends('layouts.app')
@section('title', __('Doctors & chemists'))
@section('content')
@php $T = \App\Models\FieldContact::TYPES; $me = auth()->user(); @endphp
<div class="head"><div><h1>{{ __('Doctors & chemists') }}</h1><p>{{ __('Doctors, chemists, stockists and hospitals your team visits, with this month\'s visits against the target for their class.') }}</p></div>
  <a class="btn p" href="{{ route('field.contacts.create') }}"><x-icon name="plus"/>{{ __('Add') }}</a></div>

<form method="get" action="{{ route('field.contacts') }}" class="card form filters">
  <div class="f3">
    <div class="field"><label for="c_q">{{ __('Search') }}</label><input id="c_q" name="q" value="{{ $f['q'] ?? '' }}" placeholder="{{ __('Name, area, speciality, phone') }}"></div>
    <div class="field"><label for="c_type">{{ __('Type') }}</label><select id="c_type" name="type"><option value="">{{ __('All') }}</option>@foreach($T as $k => $l)<option value="{{ $k }}" @selected(($f['type'] ?? '') === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div class="field"><label for="c_class">{{ __('Class') }}</label><select id="c_class" name="class"><option value="">{{ __('All') }}</option>@foreach(\App\Models\FieldContact::CLASSES as $k => $l)<option value="{{ $k }}" @selected(($f['class'] ?? '') === $k)>{{ __($l) }}</option>@endforeach</select></div>
    @if($people->isNotEmpty())<div class="field"><label for="c_owner">{{ __('MR') }}</label><select id="c_owner" name="owner"><option value="">{{ __('All') }}</option>@foreach($people as $u)<option value="{{ $u->id }}" @selected((int) ($f['owner'] ?? 0) === $u->id)>{{ $u->name }}</option>@endforeach</select></div>@endif
  </div>
  <div class="row"><label class="check"><input type="checkbox" name="due" value="1" @checked($f['due'] ?? false)> {{ __('Only those still to meet this month') }}</label><button class="btn">{{ __('Filter') }}</button></div>
</form>

<section class="card flush">
  <div class="tbl"><table>
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Area') }}</th><th class="r">{{ __('Met this month') }}</th>@if($people->isNotEmpty())<th>{{ __('MR') }}</th>@endif<th></th></tr></thead>
    <tbody>
    @forelse($list as $c)
      @php $n = $met[$c->id] ?? 0; $t = $c->monthlyTarget(); @endphp
      <tr><td><b>{{ $c->label() }}</b><span class="sub">{{ collect([$c->speciality, $c->firm])->filter()->implode(' · ') }}</span></td>
        <td>{{ __($T[$c->type] ?? $c->type) }}<span class="sub">{{ __('Class :c', ['c' => $c->class]) }}</span></td>
        <td>{{ $c->area }}<span class="sub">{{ $c->city }}</span></td>
        <td class="r num"><span class="pill {{ $n >= $t ? 'good' : ($n > 0 ? 'warn' : 'bad') }}">{{ $n }} / {{ $t }}</span></td>
        @if($people->isNotEmpty())<td class="small">{{ $c->owner?->name }}</td>@endif
        <td><a class="btn sm" href="{{ route('field.contacts.edit', $c) }}" aria-label="{{ __('Edit') }}"><x-icon name="edit"/></a></td></tr>
    @empty
      <tr><td colspan="6" class="empty">{{ __('No doctors or chemists yet. Add them one by one, or import an Excel sheet below.') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>

<details class="card form">
  <summary><b>{{ __('Import from Excel / CSV') }}</b></summary>
  <p class="small muted">{{ __('Columns (first row): Type, Name, Speciality, Class, Clinic, Area, City, Phone, Email. Only Name is needed. Type: Doctor, Chemist, Stockist or Hospital; Class: A, B or C.') }}</p>
  <form method="post" action="{{ route('field.contacts.import') }}" enctype="multipart/form-data" class="form">@csrf
    <div class="f3"><div class="field"><label for="i_file">{{ __('File') }}</label><input type="file" id="i_file" name="file" required accept=".xlsx,.csv,.ods,.tsv,.txt">@error('file')<span class="bad-t small">{{ $message }}</span>@enderror</div>
      @if($people->isNotEmpty())<div class="field"><label for="i_owner">{{ __('For MR') }}</label><select id="i_owner" name="owner_id">@foreach($people as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>@endif</div>
    <button class="btn"><x-icon name="upload"/>{{ __('Import') }}</button>
  </form>
</details>
@endsection
