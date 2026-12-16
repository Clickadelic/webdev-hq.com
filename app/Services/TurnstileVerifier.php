<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use LogicException;

class TurnstileVerifier
{
    public function verify(Request $request, string $expectedAction): bool
    {
        $secret = config('services.turnstile.secret');
        $expectedHostnames = config('services.turnstile.hostnames');

        if (! is_string($secret) || trim($secret) === '' || ! is_array($expectedHostnames) || $expectedHostnames === []) {
            throw new LogicException('Turnstile must be configured with a secret and allowed hostnames.');
        }

        if (app()->isProduction() && array_intersect(['localhost', '127.0.0.1'], $expectedHostnames) !== []) {
            throw new LogicException('Local hostnames cannot be allowed in production Turnstile configuration.');
        }

        $token = $request->input('cf-turnstile-response');

        if (! is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            return false;
        }

        $result = Http::asForm()
            ->connectTimeout(3)
            ->timeout(10)
            ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ])
            ->throw()
            ->json();

        return is_array($result)
            && ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === $expectedAction
            && is_string($result['hostname'] ?? null)
            && in_array(strtolower($result['hostname']), $expectedHostnames, true);
    }
}
