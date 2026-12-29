<?php

declare(strict_types=1);

use App\Models\User;

/**
 * Each invalid field is a field, its value and the validation rule it breaks.
 */
$invalidCredentialFields = [
    'missing email' => ['email', null, 'required'],
    'email that is not an email' => ['email', 'maria', 'email'],
    'email that is not a string' => ['email', ['maria@example.com'], 'string'],
    'email that is too long' => ['email', str_repeat('a', 244).'@example.com', 'max.string'],
    'missing password' => ['password', null, 'required'],
    'password that is not a string' => ['password', ['password'], 'string'],
    'password that is too long' => ['password', str_repeat('a', 256), 'max.string'],
];

dataset('invalid login fields', [
    ...$invalidCredentialFields,
    'remember that is not a boolean' => ['remember', 'maybe', 'boolean'],
]);

dataset('invalid token fields', [
    ...$invalidCredentialFields,
    'missing device name' => ['device_name', null, 'required'],
    'device name that is not a string' => ['device_name', ['Pixel 9'], 'string'],
    'device name that is too long' => ['device_name', str_repeat('a', 256), 'max.string'],
]);

dataset('email letter cases', [
    'email as stored' => 'maria@example.com',
    'email in another letter case' => 'Maria@Example.com',
]);

dataset('wrong credentials', [
    'wrong password' => ['maria@example.com', 'wrong'],
    'unknown email' => ['unknown@example.com', 'password'],
    'deleted user' => ['deleted@example.com', 'password'],
]);

dataset('invalid tokens', [
    'unknown token' => fn (): string => '1|unknown',
    'revoked token' => function (): string {
        $token = User::factory()->create()->createToken('Pixel 9');
        $token->accessToken->delete();

        return $token->plainTextToken;
    },
    'expired token' => fn (): string => User::factory()->create()
        ->createToken('Pixel 9', expiresAt: now()->subMinute())->plainTextToken,
    'token of a deleted user' => function (): string {
        $user = User::factory()->create();
        $token = $user->createToken('Pixel 9');
        $user->delete();

        return $token->plainTextToken;
    },
]);
