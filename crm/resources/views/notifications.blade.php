@extends('layouts.app')
@section('title', __('Alerts'))
@section('content')
<div class="head"><h1>{{ __('Alerts') }}</h1></div>
<div class="card"><div class="list">
  @forelse($list as $n)
    @php $d = $n->data; @endphp
    <div class="item"><span class="bar {{ $n->read_at ? '' : 'bad' }}"></span>
      <div>@if(($d['kind'] ?? '') === 'followup_soon')<b>{{ __('Follow-up at :t: :firm', ['t' => $d['time'] ?? '', 'firm' => $d['firm'] ?? '']) }}</b><small>{{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'followup_missed')<b>{{ __('Missed follow-up: :firm', ['firm' => $d['firm'] ?? '']) }}</b><small>{{ $d['rep'] ?? '' }} · {{ $d['time'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'leave_request')<b>{{ __(':name asked for leave', ['name' => $d['name'] ?? '']) }}</b><small>{{ $d['type'] ?? '' }} · {{ $d['from'] ?? '' }} – {{ $d['to'] ?? '' }} · {{ __(':n days', ['n' => $d['days'] ?? '']) }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'leave_decided')<b>{{ ($d['approved'] ?? false) ? __('Your leave is approved') : __('Your leave is not approved') }}</b><small>{{ $d['type'] ?? '' }} · {{ $d['from'] ?? '' }} – {{ $d['to'] ?? '' }} · {{ $d['by'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'claim_request')<b>{{ __(':name sent an expense claim', ['name' => $d['name'] ?? '']) }}</b><small>{{ $d['kind_label'] ?? ($d['kind'] ?? '') }} ₹{{ number_format((float) ($d['amount'] ?? 0), 2) }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'claim_decided')<b>{{ ($d['approved'] ?? false) ? __('Your claim is approved') : __('Your claim is not approved') }}</b><small>₹{{ number_format((float) ($d['amount'] ?? 0), 2) }} · {{ $d['by'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'payslip')<b>{{ __('Payslip ready: :m', ['m' => $d['month'] ?? '']) }}</b><small>{{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'chat_assigned')<b>{{ __('Chat given to you: :name', ['name' => $d['name'] ?? '']) }}</b><small>{{ $d['by'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'bot_handoff')<b>{{ __('Client wants to talk to you: :name', ['name' => $d['name'] ?? '']) }}</b><small>{{ __('The chatbot handed this chat over.') }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'wa_urgent')<b>{{ __('Urgent WhatsApp: :name', ['name' => $d['name'] ?? '']) }}</b><small>{{ $d['rep'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'password_help')<b>{{ __(':name forgot the password', ['name' => $d['name'] ?? '']) }}</b><small>{{ __('Set a new one under Users, or set up email in Company settings.') }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'catalogue')<b>{{ ($d['updated'] ?? false) ? __('Updated for everyone: :title', ['title' => $d['title'] ?? '']) : __('New file for the team: :title', ['title' => $d['title'] ?? '']) }}</b><small>{{ $d['by'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'lead_assigned')<b>{{ ($d['count'] ?? 1) > 1 ? __(':n new leads given to you', ['n' => $d['count']]) : __('New lead given to you: :firm', ['firm' => $d['firm'] ?? '']) }}</b><small>{{ $d['by'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'new_lead')<b>{{ ($d['again'] ?? false) ? __('Enquiry again: :firm', ['firm' => $d['firm'] ?? '']) : __('New lead: :firm', ['firm' => $d['firm'] ?? '']) }}</b><small>{{ $d['source'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'overdue_follow_ups')<b>{{ __('Follow-ups more than 2 days late') }}</b><small>{{ implode(' · ', $d['lines'] ?? []) }} · {{ $n->created_at->diffForHumans() }}</small>
        @elseif(($d['kind'] ?? '') === 'lead_clash')<b>{{ __('Lead clash: :firm', ['firm' => $d['firm'] ?? '']) }}</b><small>{{ __(':a has it, :b also tried.', ['a' => $d['owner'] ?? '—', 'b' => $d['other'] ?? '—']) }} · {{ $n->created_at->diffForHumans() }}</small>@endif</div>
      @if(($d['kind'] ?? '') === 'lead_clash')<a class="btn sm" href="{{ route('clashes.index') }}">{{ __('Decide') }}</a>@elseif(($d['kind'] ?? '') === 'password_help')<a class="btn sm" href="{{ route('users.edit', $d['user_id'] ?? 0) }}">{{ __('Reset') }}</a>@elseif(($d['kind'] ?? '') === 'catalogue')<a class="btn sm" href="{{ route('catalogue.index') }}">{{ __('Open') }}</a>@elseif(($d['kind'] ?? '') === 'new_lead')<a class="btn sm" href="{{ auth()->user()->canManage() && ! \App\Models\Lead::whereKey($d['lead_id'] ?? 0)->whereNotNull('owner_id')->exists() ? route('leads.incoming') : route('leads.show', $d['lead_id'] ?? 0) }}">{{ __('Open') }}</a>@elseif(($d['kind'] ?? '') === 'lead_assigned')<a class="btn sm" href="{{ ($d['count'] ?? 1) > 1 ? route('leads.index') : route('leads.show', $d['lead_id'] ?? 0) }}">{{ __('Open') }}</a>@elseif(in_array($d['kind'] ?? '', ['followup_soon', 'followup_missed'], true))<a class="btn sm" href="{{ route('leads.show', $d['lead_id'] ?? 0) }}">{{ __('Open') }}</a>@elseif(in_array($d['kind'] ?? '', ['leave_request', 'claim_request'], true))<a class="btn sm" href="{{ route('hr.approvals') }}">{{ __('Open') }}</a>@elseif(in_array($d['kind'] ?? '', ['leave_decided', 'claim_decided'], true))<a class="btn sm" href="{{ route('hr.me') }}">{{ __('Open') }}</a>@elseif(($d['kind'] ?? '') === 'payslip')<a class="btn sm" href="{{ route('hr.payslip', $d['payslip_id'] ?? 0) }}">{{ __('PDF') }}</a>@elseif(in_array($d['kind'] ?? '', ['wa_urgent', 'chat_assigned', 'bot_handoff'], true))<a class="btn sm" href="{{ route('inbox.show', $d['conversation_id'] ?? 0) }}">{{ __('Open') }}</a>@else<span></span>@endif
    </div>
  @empty
    <p class="muted">{{ __('No alerts.') }}</p>
  @endforelse
</div></div>
@endsection
