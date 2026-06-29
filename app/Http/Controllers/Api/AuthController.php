<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\AdminLoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class AuthController extends BaseApiController
{
    public function __construct(
        ApiResponseService $apiResponse,
        private readonly AuthService $authService,
    ) {
        parent::__construct($apiResponse);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->registerCustomer(
            $request->user(),
            $request->validated(),
        );

        return $this->apiResponse->authSuccess('Account registered successfully.', $result, 201);
    }

    public function adminLogin(AdminLoginRequest $request): JsonResponse
    {
        $result = $this->authService->adminLogin($request->validated());

        return $this->apiResponse->authSuccess('Admin logged in successfully.', $result);
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $tokens = $this->authService->refresh($request->validated('refresh_token'));

        return $this->apiResponse->tokenSuccess('Token refreshed successfully.', $tokens);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return $this->apiResponse->success('Logged out successfully.');
    }
}
