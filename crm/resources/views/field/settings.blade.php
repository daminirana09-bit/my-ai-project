@extends('layouts.app')
@section('title', __('Field work settings'))
@section('content')
<div class="head"><div><h1>{{ __('Field work settings') }}</h1><p>{{ __('How your field team (MR) works.') }}</p></div></div>
<form method="post" action="{{ route('field.settings.update') }}" class="card form">@csrf
  <label class="check"><input type="hidden" name="doctors" value="0"><input type="checkbox" name="doctors" value="1" @checked($c->fieldDoctors())> <b>{{ __('Our MRs meet doctors and chemists') }}</b></label>
  <p class="small muted">{{ __('Switch on for doctor and chemist lists, samples and coverage. Switch off if your team meets only distributors and franchise parties: the daily report then lists your clients.') }}</p>
  <h2>{{ __('Visits a month by class') }}</h2>
  <div class="f3">@foreach(['A', 'B', 'C'] as $k)<div class="field"><label for="v_{{ $k }}">{{ __('Class :c', ['c' => $k]) }}</label><input type="number" id="v_{{ $k }}" name="visits[{{ $k }}]" min="0" max="31" required value="{{ $c->fieldVisits($k) }}"></div>@endforeach</div>
  <label class="check"><input type="hidden" name="dcr_reminder" value="0"><input type="checkbox" name="dcr_reminder" value="1" @checked($c->fieldReminders())> {{ __('Remind MRs at 7 PM to send the daily report, and tell managers next morning who did not') }}</label>
  <button class="btn p">{{ __('Save') }}</button>
</form>
@endsection
