<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

pest()->use(RefreshDatabase::class)->group('feature', 'models');

it('casts email_verified_at to an immutable date', function () {
    $user = User::factory()->make(['email_verified_at' => '2026-01-01 10:00:00']);

    expect($user->email_verified_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('hashes the password', function () {
    $user = User::factory()->make(['password' => 'secret']);

    expect(Hash::check('secret', $user->password))->toBeTrue();
});

it('stores the email in lowercase', function () {
    $user = User::factory()->make(['email' => 'Maria@Example.com']);

    expect($user->email)->toBe('maria@example.com');
});

it('hides the integer id when serialized', function () {
    $user = User::factory()->create();

    expect($user->toArray())
        ->not->toHaveKey('id')
        ->toHaveKey('uuid', $user->uuid);
});
