<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])
    ->middleware('throttle:login')
    ->name('tokens.store');
