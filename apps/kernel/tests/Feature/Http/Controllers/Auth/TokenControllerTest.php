<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\postJson;

pest()->use(RefreshDatabase::class)->group('feature', 'auth');

it('issues a token for the user', function (string $email) {
    $user = User::factory()->create(['email' => 'maria@example.com']);

    $response = postJson(route('tokens.store'), [
        'email' => $email,
        'password' => 'password',
        'device_name' => 'Pixel 9',
    ]);

    $response->assertCreated()->assertJsonStructure(['data' => ['token']]);
    $token = PersonalAccessToken::findToken($response->json('data.token'));
    expect($token)
        ->name->toBe('Pixel 9')
        ->tokenable->is($user)->toBeTrue();
})->with('email letter cases');

it('returns 422 when the credentials are wrong', function (string $email, string $password) {
    User::factory()->create(['email' => 'maria@example.com']);
    User::factory()->create(['email' => 'deleted@example.com'])->delete();

    postJson(route('tokens.store'), ['email' => $email, 'password' => $password, 'device_name' => 'Pixel 9'])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['email' => __('auth.failed')]);

    assertDatabaseCount('personal_access_tokens', 0);
})->with('wrong credentials');

it('returns 422 when a field is invalid', function (string $field, mixed $value, string $rule) {
    postJson(route('tokens.store'), [
        'email' => 'maria@example.com',
        'password' => 'password',
        'device_name' => 'Pixel 9',
        $field => $value,
    ])->assertUnprocessable()->assertOnlyJsonValidationErrors([
        $field => __("validation.{$rule}", ['attribute' => str_replace('_', ' ', $field), 'max' => 255]),
    ]);
})->with('invalid token fields');

it('returns 429 after five attempts in a minute, shared with the web login', function () {
    User::factory()->create(['email' => 'maria@example.com']);
    $credentials = ['email' => 'maria@example.com', 'password' => 'wrong', 'device_name' => 'Pixel 9'];

    foreach (range(1, 5) as $attempt) {
        postJson(route('tokens.store'), $credentials)->assertUnprocessable();
    }

    postJson(route('tokens.store'), [...$credentials, 'password' => 'password'])->assertTooManyRequests();
    postJson(route('login.store'), [...$credentials, 'password' => 'password'])->assertTooManyRequests();
    assertDatabaseCount('personal_access_tokens', 0);
});
