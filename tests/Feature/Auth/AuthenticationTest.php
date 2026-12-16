<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

beforeEach(function () {
    config([
        'services.turnstile.secret' => 'test-turnstile-secret',
        'services.turnstile.hostnames' => ['localhost'],
    ]);
});

function fakeSuccessfulLoginTurnstile(): void
{
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'localhost',
        ]),
    ]);
}

test('login screen can be rendered', function () {
    config(['services.unsplash.auth_screen_collection_id' => 'auth-screen-collection']);

    $response = $this->get(route('login'));

    $response
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->where('unsplashAuthScreenCollectionId', 'auth-screen-collection')
            ->where('turnstileSiteKey', '0x4AAAAAAGzK_cEEbE_gi3rh'));
});

test('users can authenticate using the login screen', function () {
    fakeSuccessfulLoginTurnstile();

    $user = User::factory()->withoutTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'cf-turnstile-response' => 'test-turnstile-token',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    Http::assertSent(fn (ClientRequest $request) => $request->data() === [
        'secret' => 'test-turnstile-secret',
        'response' => 'test-turnstile-token',
        'remoteip' => '127.0.0.1',
    ]);
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);
    fakeSuccessfulLoginTurnstile();

    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
        'cf-turnstile-response' => 'test-turnstile-token',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    fakeSuccessfulLoginTurnstile();

    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
        'cf-turnstile-response' => 'test-turnstile-token',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('index'));
});

test('users are rate limited', function () {
    fakeSuccessfulLoginTurnstile();

    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
        'cf-turnstile-response' => 'test-turnstile-token',
    ]);

    $response->assertTooManyRequests();
});

test('login requires a successful turnstile response with the login action and allowed hostname', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'signup',
            'hostname' => 'other.example',
        ]),
    ]);

    $this->post(route('login.store'), [
        'email' => 'test@example.com',
        'password' => 'password',
        'cf-turnstile-response' => 'test-turnstile-token',
    ])->assertSessionHasErrors('turnstile');

    $this->assertGuest();
});

test('login rejects a missing turnstile token without calling siteverify', function () {
    $this->post(route('login.store'), [
        'email' => 'test@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('turnstile');

    $this->assertGuest();
    Http::assertNothingSent();
});
