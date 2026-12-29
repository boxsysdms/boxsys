<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Data\Auth\IssueTokenData;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

final readonly class IssueTokenAction
{
    /**
     * Exchange an email and password for a personal access token.
     *
     * @throws ValidationException
     */
    public function handle(IssueTokenData $data): NewAccessToken
    {
        $email = Str::lower($data->email);
        $credentials = ['email' => $email, 'password' => $data->password];

        if (! Auth::guard('web')->validate($credentials)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        return User::query()
            ->where('email', $email)
            ->firstOrFail()
            ->createToken($data->device_name);
    }
}
