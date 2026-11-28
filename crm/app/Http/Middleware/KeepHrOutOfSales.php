<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The HR role works with people (attendance, leave, payroll), never with clients: every sales,
 * client and chat page is closed to it, whatever link is typed.
 */
class KeepHrOutOfSales
{
    private const SALES = ['analytics', 'analytics.*', 'automations*', 'availability*', 'calls.*', 'campaigns*', 'catalogue*', 'chatbot*', 'clashes*', 'customers*',
        'dialer*', 'followups*', 'inbox*', 'integrations*', 'leads.*', 'products*', 'quotes*', 'replies*', 'reports.*', 'sales*', 'search', 'share*', 'targets*',
        'tasks*', 'tracking*', 'whatsapp*', 'dcr*', 'tour*', 'field.*', 'samples*'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isHr() && $request->routeIs(...self::SALES)) {
            abort(403);
        }

        return $next($request);
    }
}
