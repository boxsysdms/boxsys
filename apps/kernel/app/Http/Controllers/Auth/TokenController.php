<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\IssueTokenAction;
use App\Data\Auth\IssueTokenData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreTokenRequest;
use App\Http\Resources\Auth\TokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class TokenController extends Controller
{
    /**
     * Issue a token. This is the only time its plain text value is available.
     */
    public function store(StoreTokenRequest $request, IssueTokenAction $issueToken): JsonResponse
    {
        $token = $issueToken->handle(IssueTokenData::from($request->validated()));

        return TokenResource::make($token)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
