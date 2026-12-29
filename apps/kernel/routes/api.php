<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\TokenController;
use App\Http\Controllers\Auth\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])
    ->middleware('throttle:login')
    ->name('tokens.store');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [UserController::class, 'show'])->name('user.show');
});
