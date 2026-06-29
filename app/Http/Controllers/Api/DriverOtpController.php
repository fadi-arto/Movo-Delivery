<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;

class DriverOtpController extends BaseApiController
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
        $result = $this->otpService->sendDriverOtp($request->validated('phone'));

        return $this->apiResponse->success($result['message'], [
            'otp_code' => $result['otp_code'],
            'expires_in' => $result['expires_in'],
            'is_verified' => $result['is_verified'],
            'is_registered' => $result['is_registered'],
        ]);
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $tokens = $this->authService->verifyDriverOtp($request->validated());

        return $this->apiResponse->tokenSuccess('Driver phone verified successfully.', $tokens);
    }
}
