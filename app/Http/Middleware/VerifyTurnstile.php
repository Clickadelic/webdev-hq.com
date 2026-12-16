<?php

namespace App\Http\Middleware;

use App\Services\TurnstileVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstile
{
    public function __construct(private readonly TurnstileVerifier $turnstileVerifier) {}

    public function handle(Request $request, Closure $next): Response
    {
        $expectedAction = match (true) {
            $request->routeIs('login.store') => 'login',
            $request->routeIs('register.store') => 'signup',
            default => null,
        };

        if ($expectedAction !== null && ! $this->turnstileVerifier->verify($request, $expectedAction)) {
            throw ValidationException::withMessages([
                'turnstile' => 'Please complete the security check and try again.',
            ]);
        }

        return $next($request);
    }
}
