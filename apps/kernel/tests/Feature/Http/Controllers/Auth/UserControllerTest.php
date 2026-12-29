<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withCredentials;
use function Pest\Laravel\withToken;

pest()->use(RefreshDatabase::class)->group('feature', 'auth');

it('shows the user of the token', function () {
    $user = User::factory()->create([
        'name' => 'Maria',
        'email' => 'maria@example.com',
        'email_verified_at' => '2026-01-01 10:00:00',
    ]);
    User::factory()->create();

    withToken($user->createToken('Pixel 9')->plainTextToken)
        ->getJson(route('user.show'))
        ->assertOk()
        ->assertExactJson(['data' => [
            'uuid' => $user->uuid,
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'email_verified_at' => '2026-01-01T10:00:00.000000Z',
        ]]);
});

it('accepts the web login session only from the stateful domains', function (string $origin, int $status) {
    config()->set('sanctum.stateful', ['portal.test']);
    User::factory()->create(['email' => 'maria@example.com']);
    postJson(route('login.store'), ['email' => 'maria@example.com', 'password' => 'password'])->assertOk();
    $sessionId = session()->getId();

    // Forget what the login left in memory, so the session has to come from the cookie.
    Auth::forgetGuards();
    session()->flush();

    withCredentials()
        ->withCookie(config()->string('session.cookie'), $sessionId)
        ->withHeader('Origin', $origin)
        ->getJson(route('user.show'))
        ->assertStatus($status);
})->with([
    'stateful domain' => ['https://portal.test', 200],
    'other domain' => ['https://other.test', 401],
]);

it('returns 401 when the token is missing', function () {
    getJson(route('user.show'))->assertUnauthorized();
});

it('returns 401 when the token is not valid', function (string $token) {
    withToken($token)->getJson(route('user.show'))->assertUnauthorized();
})->with('invalid tokens');
