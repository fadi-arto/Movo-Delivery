<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;

class OtpController extends BaseApiController
{
    public function __construct(
        ApiResponseService $apiResponse,
        private readonly OtpService $otpService,
        private readonly AuthService $authService,
    ) {
        parent::__construct($apiResponse);
    }

    public function send(SendOtpRequest $request): JsonResponse
    {
        $result = $this->otpService->sendCustomerOtp($request->validated('phone'));

        return $this->apiResponse->success($result['message'], [
            'otp_code' => $result['otp_code'],
            'expires_in' => $result['expires_in'],
            'is_verified' => $result['is_verified'],
            'is_registered' => $result['is_registered'],
        ]);
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyCustomerOtp($request->validated());

        return $this->apiResponse->success('Phone verified successfully.', [
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => $result['token_type'],
            'expires_in' => $result['expires_in'],
            'is_registered' => $result['is_registered'],
        ]);
    }
}
