<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\postJson;

pest()->use(RefreshDatabase::class)->group('feature', 'auth');

it('logs in with an email and password', function (string $email) {
    $user = User::factory()->create(['email' => 'maria@example.com']);

    postJson(route('login.store'), ['email' => $email, 'password' => 'password'])->assertOk();

    assertAuthenticatedAs($user);
})->with('email letter cases');

it('returns 422 when the credentials are wrong', function (string $email, string $password) {
    User::factory()->create(['email' => 'maria@example.com']);
    User::factory()->create(['email' => 'deleted@example.com'])->delete();

    postJson(route('login.store'), ['email' => $email, 'password' => $password])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['email' => __('auth.failed')]);

    assertGuest();
})->with('wrong credentials');

it('returns 422 when a field is invalid', function (string $field, mixed $value, string $rule) {
    postJson(route('login.store'), [
        'email' => 'maria@example.com',
        'password' => 'password',
        $field => $value,
    ])->assertUnprocessable()->assertOnlyJsonValidationErrors([
        $field => __("validation.{$rule}", ['attribute' => $field, 'max' => 255]),
    ]);
})->with('invalid login fields');

it('logs out', function () {
    actingAs(User::factory()->create());

    postJson(route('logout'))->assertNoContent();

    assertGuest();
});
