<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Honeypot\ProtectAgainstSpam;
use Symfony\Component\HttpFoundation\Response;

class ProtectRegistrationFromSpam extends ProtectAgainstSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('register.store')) {
            return $next($request);
        }

        $required = config('honeypot.honeypot_fields_required_for_all_forms');
        config(['honeypot.honeypot_fields_required_for_all_forms' => true]);

        try {
            return parent::handle($request, $next);
        } finally {
            config(['honeypot.honeypot_fields_required_for_all_forms' => $required]);
        }
    }
}
