<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\UserResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

final class UserController extends Controller
{
    /**
     * Show the authenticated user.
     */
    public function show(#[CurrentUser] User $user): UserResource
    {
        return UserResource::make($user);
    }
}
