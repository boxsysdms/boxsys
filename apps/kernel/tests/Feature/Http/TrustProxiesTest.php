<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withHeaders;

beforeEach(function () {
    Route::get('/_proxy-test', fn (Request $request) => [
        'secure' => $request->isSecure(),
        'ip' => $request->ip(),
        'url' => $request->url(),
    ]);
});

it('trusts the forwarded headers set by the reverse proxy', function () {
    withHeaders([
        'X-Forwarded-For' => '203.0.113.10',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'api.example.com',
        'X-Forwarded-Port' => '443',
    ]);

    getJson('/_proxy-test')
        ->assertOk()
        ->assertExactJson([
            'secure' => true,
            'ip' => '203.0.113.10',
            'url' => 'https://api.example.com/_proxy-test',
        ]);
});
