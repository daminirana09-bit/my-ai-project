@extends('layouts.app')
@section('title', $state === 'unlicensed' ? __('Licence needed') : __('Subscription ended'))
@section('content')
<section class="card"><h1>{{ __('The CRM is closed for now') }}</h1>
  @if($state === 'unlicensed')
  <p>{{ __('This copy of the CRM has no valid licence for this website. Please ask your admin to enter the licence key from Solvix Web. All your work is safe.') }}</p>
  @else
  <p>{{ __('Your company\'s subscription has ended. Please ask your admin to renew it. All your work is safe and opens again as soon as it is renewed.') }}</p>
  @endif
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn">{{ __('Log out') }}</button></form></section>
@endsection
