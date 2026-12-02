<?php

declare(strict_types=1);

use App\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    // --- Permissions ---

    Route::get('permissions', Controllers\Permissions\ListPermissionsController::class)
        ->name('permissions.index');
});
