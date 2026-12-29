<?php

declare(strict_types=1);

namespace App\Data\Auth;

use SensitiveParameter;
use Spatie\LaravelData\Data;

final class IssueTokenData extends Data
{
    public function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $password,
        public string $device_name,
    ) {}
}
