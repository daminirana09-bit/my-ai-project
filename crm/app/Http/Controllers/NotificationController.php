<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $list = $user->notifications()->latest()->limit(100)->get();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications', ['list' => $list]);
    }

    /** For the bell and the alert sound: unread count and the newest alert (checked every minute by the page). */
    public function poll(Request $request)
    {
        $u = $request->user();
        $n = $u->unreadNotifications()->latest()->first();
        $d = $n?->data ?? [];
        $title = match ($d['kind'] ?? '') {
            'followup_soon' => __('Follow-up at :t: :firm', ['t' => $d['time'] ?? '', 'firm' => $d['firm'] ?? '']),
            'followup_missed' => __('Missed follow-up: :firm', ['firm' => $d['firm'] ?? '']),
            'new_lead' => __('New lead: :firm', ['firm' => $d['firm'] ?? '']),
            'lead_assigned' => __('New lead given to you: :firm', ['firm' => $d['firm'] ?? '']),
            'dcr_reminder' => __('Send today\'s daily report'),
            'dcr_submitted' => __(':name sent the daily report for :d', ['name' => $d['name'] ?? '', 'd' => $d['date'] ?? '']),
            'wa_urgent' => __('Urgent WhatsApp: :name', ['name' => $d['name'] ?? '']),
            'bot_handoff' => __('Client wants to talk to you: :name', ['name' => $d['name'] ?? '']),
            default => $n ? __('New alert') : null,
        };

        return response()->json(['count' => $u->unreadNotifications()->count(), 'id' => $n?->id, 'title' => $title,
            'loud' => in_array($d['kind'] ?? '', ['followup_soon', 'followup_missed', 'wa_urgent', 'bot_handoff', 'new_lead', 'lead_assigned', 'dcr_reminder'], true),
            'url' => ($d['kind'] ?? '') === 'new_lead' && $u->canManage() ? route('leads.incoming') : (isset($d['lead_id']) ? route('leads.show', $d['lead_id']) : route('notifications'))]);
    }
}
