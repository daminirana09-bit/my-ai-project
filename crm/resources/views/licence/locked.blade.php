@extends('layouts.app')
@section('title', __('Subscription ended'))
@section('content')
<section class="card"><h1>{{ __('The CRM is closed for now') }}</h1>
  <p>{{ __('Your company\'s subscription has ended. Please ask your admin to renew it. All your work is safe and opens again as soon as it is renewed.') }}</p>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn">{{ __('Log out') }}</button></form></section>
@endsection
