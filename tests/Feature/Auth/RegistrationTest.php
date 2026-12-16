<?php

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Honeypot\EncryptedTime;
use Spatie\Honeypot\Events\SpamDetectedEvent;
use Spatie\Honeypot\Honeypot;

beforeEach(function () {
    config([
        'services.turnstile.secret' => 'test-turnstile-secret',
        'services.turnstile.hostnames' => ['localhost'],
    ]);
});

function fakeSuccessfulSignupTurnstile(): void
{
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'signup',
            'hostname' => 'localhost',
        ]),
    ]);
}

function validRegistrationHoneypot(): array
{
    $honeypot = app(Honeypot::class)->toArray();

    return [
        $honeypot['nameFieldName'] => '',
        $honeypot['validFromFieldName'] => EncryptedTime::create(now()->subSeconds(2)),
        'cf-turnstile-response' => 'test-turnstile-token',
    ];
}

test('registration screen can be rendered', function () {
    $this->withoutVite()->get(route('register'))->assertSuccessful();
});

test('new users can register', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('verification email is sent after registration', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'test@example.com')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('newly registered user has unverified email', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    expect($user->email_verified_at)->toBeNull();
});

test('unverified user is redirected to verification notice when accessing dashboard', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('registration requires valid email', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'not-an-email',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $this->assertGuest();
    expect(User::where('email', 'not-an-email')->exists())->toBeFalse();
});

test('registration requires matching passwords', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'different-password',
    ])->assertRedirect();

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('registration requires unique email', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();

    User::factory()->create(['email' => 'existing@example.com']);

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Another User',
        'email' => 'existing@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $this->assertGuest();
    expect(User::where('email', 'existing@example.com')->count())->toBe(1);
});

test('registration accepts the honeypot fields provided by the registration page', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();
    config(['honeypot.enabled' => true]);

    $response = $this->withoutVite()->get(route('register'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
            ->where('honeypot.enabled', true)
            ->has('honeypot.nameFieldName')
            ->has('honeypot.validFromFieldName')
            ->has('honeypot.encryptedValidFrom'));

    $honeypot = $response->viewData('page')['props']['honeypot'];
    $this->travel(2)->seconds();

    $this->post(route('register.store'), [
        $honeypot['nameFieldName'] => '',
        $honeypot['validFromFieldName'] => $honeypot['encryptedValidFrom'],
        'cf-turnstile-response' => 'test-turnstile-token',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration rejects spam honeypot submissions', function (string $submission) {
    config(['honeypot.enabled' => true]);
    Event::fake([SpamDetectedEvent::class]);

    $honeypot = app(Honeypot::class)->toArray();
    $fields = match ($submission) {
        'missing' => [],
        'filled' => [
            $honeypot['nameFieldName'] => 'bot',
            $honeypot['validFromFieldName'] => EncryptedTime::create(now()->subSeconds(2)),
        ],
        'too fast' => [
            $honeypot['nameFieldName'] => '',
            $honeypot['validFromFieldName'] => $honeypot['encryptedValidFrom'],
        ],
        'invalid timestamp' => [
            $honeypot['nameFieldName'] => '',
            $honeypot['validFromFieldName'] => 'invalid',
        ],
    };

    $this->post(route('register.store'), [
        ...$fields,
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    Event::assertDispatched(SpamDetectedEvent::class);
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
})->with(['missing', 'filled', 'too fast', 'invalid timestamp']);

test('registration works without honeypot fields when protection is disabled', function () {
    fakeSuccessfulSignupTurnstile();
    Notification::fake();
    config(['honeypot.enabled' => false]);

    $this->post(route('register.store'), [
        'cf-turnstile-response' => 'test-turnstile-token',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration requires a successful turnstile response with the signup action and allowed hostname', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'other.example',
        ]),
    ]);

    $this->post(route('register.store'), [
        ...validRegistrationHoneypot(),
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('turnstile');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
