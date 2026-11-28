@php
    $me = auth()->user();
    $company = \App\Models\CompanySetting::current();
    $openClashes = $me->canManage() ? \App\Models\LeadClash::where('status', 'open')
        ->when(! $me->isAdmin(), fn ($q) => $q->where(fn ($w) => $w->whereIn('existing_owner_id', $me->visibleUserIds())->orWhereIn('other_user_id', $me->visibleUserIds())))->count() : 0;
    $myTasksDue = \App\Models\Task::where('assigned_to', $me->id)->where('status', '!=', 'done')->whereNotNull('due_on')->whereDate('due_on', '<=', today())->count();
    $myFollowUps = \App\Models\Lead::where('owner_id', $me->id)->open()->whereDate('next_follow_up_on', '<=', today())->count();
    $unread = $me->unreadNotifications()->count();
    $chatUnread = (int) \App\Models\WaConversation::visibleTo($me)->sum('unread');
    $nextPunch = app(\App\Services\AttendanceService::class)->nextPunchType($me);
    $on = fn (string ...$r) => request()->routeIs(...$r) ? 'on' : '';
    $initials = collect(explode(' ', $me->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() === 'hing' ? 'hi-Latn' : app()->getLocale() }}"@if(in_array(auth()->user()?->theme, ['light', 'dark'], true)) data-theme="{{ auth()->user()->theme }}"@endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="author" content="Solvix Web">
<title>@yield('title', __('Dashboard')) · {{ $company->company_name }}</title>
<link rel="icon" href="{{ asset('brand/favicon-32.png') }}">
<link rel="stylesheet" href="{{ asset_v('css/app.css') }}">
<script src="{{ asset_v('js/app.js') }}" defer></script>
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="sb-brand">
      @if($company->logo_path)<img src="{{ route('logo') }}" alt="">@else<span class="mark">{{ mb_strtoupper(mb_substr($company->company_name, 0, 1)) }}</span>@endif
      <div><b>{{ $company->company_name }}</b><small>{{ __('Sales CRM') }}</small></div>
    </div>
    <nav class="sb-nav" aria-label="{{ __('Menu') }}">
      <a class="sb-link {{ $on('dashboard') }}" href="{{ route('dashboard') }}"><x-icon name="dashboard"/>{{ __('Dashboard') }}</a>

      @unless($me->isHr())
      <a class="sb-link {{ $on('inbox', 'inbox.*') }}" href="{{ route('inbox') }}"><x-icon name="chat"/><span class="sp">{{ __('WhatsApp inbox') }}</span>@if($chatUnread)<span class="count">{{ $chatUnread }}</span>@endif</a>

      <span class="sb-grp">{{ __('Sales') }}</span>
      <a class="sb-link {{ $on('dialer') }}" href="{{ route('dialer') }}"><x-icon name="phone"/>{{ __('Calling list') }}</a>
      @if($me->canManage())
        @php $newWaiting = \App\Http\Controllers\IncomingLeadsController::waitingCount(); @endphp
        <a class="sb-link {{ $on('leads.incoming') }}" href="{{ route('leads.incoming') }}"><x-icon name="bolt"/><span class="sp">{{ __('New leads') }}</span>@if($newWaiting)<span class="count">{{ $newWaiting }}</span>@endif</a>
      @endif
      <a class="sb-link {{ $on('leads.index', 'leads.show', 'leads.create', 'leads.edit', 'leads.import') }}" href="{{ route('leads.index') }}"><x-icon name="leads"/><span class="sp">{{ __('Leads') }}</span>@if($myFollowUps)<span class="count soft" title="{{ __('Follow-ups due') }}">{{ $myFollowUps }}</span>@endif</a>
      <a class="sb-link {{ $on('customers.*') }}" href="{{ route('customers.index') }}"><x-icon name="customers"/>{{ __('Customers') }}</a>
      <a class="sb-link {{ $on('tasks.*') }}" href="{{ route('tasks.index') }}"><x-icon name="tasks"/><span class="sp">{{ __('Tasks') }}</span>@if($myTasksDue)<span class="count">{{ $myTasksDue }}</span>@endif</a>
      <a class="sb-link {{ $on('quotes.*') }}" href="{{ route('quotes.index') }}"><x-icon name="audit"/>{{ __('Quotations') }}</a>
      <a class="sb-link {{ $on('targets.*') }}" href="{{ route('targets.index') }}"><x-icon name="target"/>{{ __('Targets & orders') }}</a>
      @if($me->canManage())
        <a class="sb-link {{ $on('tracking.*') }}" href="{{ route('tracking.team') }}"><x-icon name="pin"/>{{ __('Team tracking') }}</a>
      @else
        <a class="sb-link {{ $on('tracking.*') }}" href="{{ route('tracking.person', $me) }}"><x-icon name="pin"/>{{ __('My day') }}</a>
      @endif
      @if($me->canManage())
        <a class="sb-link {{ $on('clashes.*') }}" href="{{ route('clashes.index') }}"><x-icon name="clash"/><span class="sp">{{ __('Lead clashes') }}</span>@if($openClashes)<span class="count">{{ $openClashes }}</span>@endif</a>
      @endif
      <a class="sb-link {{ $on('products.*') }}" href="{{ route('products.index') }}"><x-icon name="products"/>{{ __('Products') }}</a>
      <a class="sb-link {{ $on('catalogue.*') }}" href="{{ route('catalogue.index') }}"><x-icon name="folder"/>{{ __('Catalogue & files') }}</a>
      <a class="sb-link {{ $on('share') }}" href="{{ route('share') }}"><x-icon name="star"/>{{ __('Share & reviews') }}</a>
      @if($me->allows('view_analytics'))
        <a class="sb-link {{ $on('analytics') }}" href="{{ route('analytics') }}"><x-icon name="analytics"/>{{ __('Analytics') }}</a>
        <a class="sb-link {{ $on('reports.deals') }}" href="{{ route('reports.deals') }}"><x-icon name="target"/>{{ __('Deals report') }}</a>
        <a class="sb-link {{ $on('reports.monthly') }}" href="{{ route('reports.monthly') }}"><x-icon name="audit"/>{{ __('Monthly sales report') }}</a>
      @endif
      @if($me->canManage() && $me->allows('send_campaigns'))
        <a class="sb-link {{ $on('campaigns.*') }}" href="{{ route('campaigns.index') }}"><x-icon name="megaphone"/>{{ __('Marketing') }}</a>
        <a class="sb-link {{ $on('followups') }}" href="{{ route('followups') }}"><x-icon name="bolt"/>{{ __('Auto follow-ups') }}</a>
      @endif
      @if($me->canManage())
        <a class="sb-link {{ $on('replies.*') }}" href="{{ route('replies.index') }}"><x-icon name="globe"/>{{ __('Ready replies') }}</a>
      @endif


      @php $fieldDoctors = \App\Models\CompanySetting::current()?->fieldDoctors(); @endphp
      <span class="sb-grp">{{ __('Field work') }}</span>
      <a class="sb-link {{ $on('dcr', 'dcr.view') }}" href="{{ route('dcr') }}"><x-icon name="note"/>{{ __('Daily report') }}</a>
      <a class="sb-link {{ $on('tour', 'tour.view') }}" href="{{ route('tour') }}"><x-icon name="calendar"/>{{ __('Tour plan') }}</a>
      @if($fieldDoctors)
        <a class="sb-link {{ $on('field.contacts*') }}" href="{{ route('field.contacts') }}"><x-icon name="users"/>{{ __('Doctors & chemists') }}</a>
        <a class="sb-link {{ $on('samples') }}" href="{{ route('samples') }}"><x-icon name="briefcase"/>{{ __('Samples') }}</a>
      @endif
      @if($me->canManage())
        @php $dcrWaiting = \App\Models\DailyReport::where('status', 'submitted')->whereIn('user_id', \App\Models\User::visibleTo($me)->whereKeyNot($me->id)->select('id'))->count(); @endphp
        <a class="sb-link {{ $on('dcr.team') }}" href="{{ route('dcr.team') }}"><x-icon name="check"/><span class="sp">{{ __('Team daily reports') }}</span>@if($dcrWaiting)<span class="count">{{ $dcrWaiting }}</span>@endif</a>
        <a class="sb-link {{ $on('tour.team') }}" href="{{ route('tour.team') }}"><x-icon name="route"/>{{ __('Team tour plans') }}</a>
        <a class="sb-link {{ $on('reports.field') }}" href="{{ route('reports.field') }}"><x-icon name="analytics"/>{{ __('Field report') }}</a>
      @endif
      @endunless

      <span class="sb-grp">{{ __('HR & attendance') }}</span>
      <a class="sb-link {{ $on('attendance.mine') }}" href="{{ route('attendance.mine') }}"><x-icon name="clock"/>{{ __('My attendance') }}</a>
      <a class="sb-link {{ $on('hr.me') }}" href="{{ route('hr.me') }}"><x-icon name="briefcase"/>{{ __('Leave, claims & payslips') }}</a>
      @if($me->canHr() || $me->allows('approve_leaves'))
        @php $hrPending = \App\Models\LeaveRequest::whereIn('user_id', \App\Models\User::hrVisibleTo($me)->whereKeyNot($me->id)->select('id'))->where('status', 'pending')->count()
          + \App\Models\ExpenseClaim::whereIn('user_id', \App\Models\User::hrVisibleTo($me)->whereKeyNot($me->id)->select('id'))->where('status', 'pending')->count(); @endphp
        <a class="sb-link {{ $on('hr.approvals') }}" href="{{ route('hr.approvals') }}"><x-icon name="check"/><span class="sp">{{ __('Approvals') }}</span>@if($hrPending)<span class="count">{{ $hrPending }}</span>@endif</a>
      @endif
      @if($me->seesPeople())
        <a class="sb-link {{ $on('hr.dashboard') }}" href="{{ route('hr.dashboard') }}"><x-icon name="users"/>{{ __('HR dashboard') }}</a>
      @endif
      @if($me->canHr())
        <a class="sb-link {{ $on('hr.employees', 'hr.employees.*') }}" href="{{ route('hr.employees') }}"><x-icon name="customers"/>{{ __('Employees') }}</a>
        <a class="sb-link {{ $on('hr.payroll', 'hr.payroll.*') }}" href="{{ route('hr.payroll') }}"><x-icon name="rupee"/>{{ __('Payroll') }}</a>
        <a class="sb-link {{ $on('hr.settings') }}" href="{{ route('hr.settings') }}"><x-icon name="calendar"/>{{ __('Holidays & HR rules') }}</a>
      @endif
      @if($me->seesPeople())
        <a class="sb-link {{ $on('attendance.today', 'attendance.person') }}" href="{{ route('attendance.today') }}"><x-icon name="users"/>{{ __('Today\'s attendance') }}</a>
        <a class="sb-link {{ $on('attendance.register') }}" href="{{ route('attendance.register') }}"><x-icon name="calendar"/>{{ __('Monthly register') }}</a>
      @endif
      @if($me->isAdmin())
        <a class="sb-link {{ $on('office-hours') }}" href="{{ route('office-hours') }}"><x-icon name="office"/>{{ __('Office hours') }}</a>

        @if(config('licence.hub'))
          <span class="sb-grp">Solvix Hub</span>
          <a class="sb-link {{ $on('hub', 'hub.licence') }}" href="{{ route('hub') }}"><x-icon name="rupee"/>{{ __('Customers & licences') }}</a>
          <a class="sb-link {{ $on('hub.plans') }}" href="{{ route('hub.plans') }}"><x-icon name="list"/>{{ __('Plans & payments setup') }}</a>
        @endif
        <span class="sb-grp">{{ __('Admin') }}</span>
        <a class="sb-link {{ $on('users.*') }}" href="{{ route('users.index') }}"><x-icon name="users"/>{{ __('Users') }}</a>
        <a class="sb-link {{ $on('roles') }}" href="{{ route('roles') }}"><x-icon name="shield"/>{{ __('Roles & permissions') }}</a>
        <a class="sb-link {{ $on('integrations.*') }}" href="{{ route('integrations.index') }}"><x-icon name="plug"/>{{ __('Lead integrations') }}</a>
        <a class="sb-link {{ $on('calling') }}" href="{{ route('calling') }}"><x-icon name="phone"/>{{ __('Calling & SMS') }}</a>
        <a class="sb-link {{ $on('whatsapp.*') }}" href="{{ route('whatsapp.settings') }}"><x-icon name="chat"/>{{ __('WhatsApp settings') }}</a>
        <a class="sb-link {{ $on('chatbot') }}" href="{{ route('chatbot') }}"><x-icon name="bot"/>{{ __('Chatbot') }}</a>
        <a class="sb-link {{ $on('automations') }}" href="{{ route('automations') }}"><x-icon name="bolt"/>{{ __('Automations') }}</a>
        <a class="sb-link {{ $on('masters.*') }}" href="{{ route('masters.index') }}"><x-icon name="list"/>{{ __('Masters') }}</a>
        <a class="sb-link {{ $on('settings') }}" href="{{ route('settings') }}"><x-icon name="settings"/>{{ __('Company settings') }}</a>
        <a class="sb-link {{ $on('field.settings') }}" href="{{ route('field.settings') }}"><x-icon name="route"/>{{ __('Field work settings') }}</a>
        <a class="sb-link {{ $on('licence.product') }}" href="{{ route('licence.product') }}"><x-icon name="lock"/>{{ __('Licence') }}</a>
        @if(app(\App\Services\Licence\LicenceManager::class)->configured())<a class="sb-link {{ $on('subscription') }}" href="{{ route('subscription') }}"><x-icon name="rupee"/>{{ __('Subscription') }}</a>@endif
        <a class="sb-link {{ $on('audit') }}" href="{{ route('audit') }}"><x-icon name="audit"/>{{ __('Activity log') }}</a>
        <a class="sb-link {{ $on('system') }}" href="{{ route('system') }}"><x-icon name="check"/>{{ __('System check') }}</a>
      @endif
    </nav>
    <div class="sb-foot">
      <img src="{{ asset('brand/solvix-icon-64.png') }}" alt="Solvix Web" width="34" height="34">
      <div class="who">{{ __('Designed & developed by') }}<b>Solvix Web</b></div>
    </div>
  </aside>

  <div class="main-col">
    <header class="topbar">
      <button class="btn menu-btn" data-menu type="button" aria-label="{{ __('Menu') }}"><x-icon name="menu"/></button>
      @unless($me->isHr())
      <form class="search" method="get" action="{{ route('search') }}" role="search">
        <label class="sr" for="gq">{{ __('Search') }}</label>
        <input id="gq" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="{{ __('Search name, email, phone, GSTIN, product…') }}" autocomplete="off">
        <button type="submit" aria-label="{{ __('Search') }}"><x-icon name="search"/></button>
      </form>
      @endunless
      <span class="sp"></span>
      <form method="post" action="{{ route('attendance.punch') }}" data-geo>
        @csrf
        <input type="hidden" name="type" value="{{ $nextPunch }}"><input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="accuracy">
        <button class="btn {{ $nextPunch === 'in' ? 'good' : 'bad' }}"><x-icon name="clock"/>{{ $nextPunch === 'in' ? __('Punch in') : __('Punch out') }}</button>
      </form>
      <form method="post" action="{{ route('profile.theme') }}" data-theme-toggle>@csrf<input type="hidden" name="theme" value="{{ $me->theme === 'dark' ? 'light' : 'dark' }}"><button class="iconbtn" aria-label="{{ __('Light / dark') }}" title="{{ __('Light / dark') }}"><span class="i-moon"><x-icon name="moon"/></span><span class="i-sun"><x-icon name="sun"/></span></button></form>
      <a class="iconbtn" href="{{ route('notifications') }}" aria-label="{{ __('Alerts') }}" title="{{ __('Alerts') }}" id="bell" data-poll="{{ route('notifications.poll') }}" data-count="{{ $unread }}"><x-icon name="bell"/>@if($unread)<span class="count">{{ $unread }}</span>@endif</a>
      <a class="userchip" href="{{ route('profile') }}" title="{{ __('My profile') }}"><span class="avatar">{{ mb_strtoupper($initials) }}</span><span><b>{{ $me->name }}</b><small>{{ __(\App\Models\User::ROLES[$me->role]) }}</small></span></a>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="iconbtn" aria-label="{{ __('Log out') }}" title="{{ __('Log out') }}"><x-icon name="logout"/></button></form>
    </header>
    <main class="content">
      <div class="wrap">
        @php $lic = app(\App\Services\Licence\LicenceManager::class); $licState = $lic->state(); @endphp
        @if(($me->isAdmin() && in_array($licState, ['trial', 'expiring', 'grace'], true)) || $licState === 'grace')
          <div class="flash {{ $licState === 'grace' ? 'bad' : 'warn' }} licence-bar">
            @if($licState === 'trial'){{ __('Free trial: :n days left.', ['n' => max(0, $lic->daysLeft())]) }}
            @elseif($licState === 'expiring'){{ __('Your subscription ends in :n days.', ['n' => max(0, $lic->daysLeft())]) }}
            @else{{ __('Your subscription has ended. The CRM closes in :n days unless it is renewed.', ['n' => max(0, (int) config('licence.grace_days') + $lic->daysLeft())]) }}@endif
            @if($me->isAdmin()) <a href="{{ route('subscription') }}">{{ __('Renew now') }}</a>@endif
          </div>
        @endif
        @include('partials.flash')
        @yield('content')
        @include('partials.credit')
      </div>
    </main>
  </div>
</div>
</body>
</html>
