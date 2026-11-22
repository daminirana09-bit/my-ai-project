<?php

namespace App\Http\Middleware;

use App\Services\Licence\LicenceManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the subscription has ended (after the grace days), the CRM stays closed until it is renewed:
 * the admin sees only the Subscription page; everyone else a message. Nothing is deleted, and leads
 * from portals and WhatsApp keep arriving so nothing is lost.
 */
class EnforceLicence
{
    private const ALWAYS = ['login', 'logout', 'password.*', 'login.*', 'setup', 'setup.*', 'subscription', 'subscription.*', 'hub', 'hub.*', 'logo', 'profile.theme',
        'licence.product', 'licence.product.*'];

    public function __construct(private LicenceManager $licence, private \App\Services\Licence\ProductKey $product) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        // The product licence: this copy of the CRM opens only on the website it was sold for.
        if ($user && ! $request->routeIs(...self::ALWAYS) && ! $this->product->allowed($request->getHost())) {
            return $user->isAdmin() ? redirect()->route('licence.product')
                : response()->view('licence.locked', ['state' => 'unlicensed'], 402);
        }
        if (! $user || ! $this->licence->configured() || $request->routeIs(...self::ALWAYS) || ! $this->licence->locked()) {
            return $next($request);
        }
        if ($user->isAdmin()) {
            return redirect()->route('subscription');
        }

        return response()->view('licence.locked', ['state' => $this->licence->state()], 402);
    }
}
