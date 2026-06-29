<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OtpService
{
    public function __construct(
        private readonly AuthRepositoryInterface $authRepository,
    ) {}

    /**
     * @return array{message: string, otp_code: string, expires_in: int, is_verified: bool, is_registered: bool}
     */
    public function sendCustomerOtp(string $phone): array
    {
        return $this->sendOtp($phone, UserRole::Customer);
    }

    /**
     * @return array{message: string, otp_code: string, expires_in: int, is_verified: bool, is_registered: bool}
     */
    public function sendDriverOtp(string $phone): array
    {
        return $this->sendOtp($phone, UserRole::Driver);
    }

    public function validateCustomerOtp(string $phone, string $otpCode): void
    {
        $this->validateOtp($phone, $otpCode, UserRole::Customer);
    }

    public function validateDriverOtp(string $phone, string $otpCode): void
    {
        $this->validateOtp($phone, $otpCode, UserRole::Driver);
    }

    /**
     * @return array{message: string, otp_code: string, expires_in: int, is_verified: bool, is_registered: bool}
     */
    private function sendOtp(string $phone, UserRole $role): array
    {
        try {
            $user = $this->authRepository->findByPhone($phone);

            if ($user !== null && $user->role !== $role) {
                throw new HttpException(422, 'Phone number is not valid for this account type.');
            }

            if ($role === UserRole::Driver && $user === null) {
                throw new HttpException(422, 'Driver account not found. Contact admin.');
            }

            Cache::put(
                $this->cacheKey($phone, $role),
                config('otp.mock_code'),
                config('otp.ttl_seconds'),
            );

            return [
                'message' => 'OTP sent successfully.',
                'otp_code' => config('otp.mock_code'),
                'expires_in' => config('otp.ttl_seconds'),
                'is_verified' => $user?->is_verified ?? false,
                'is_registered' => $user?->is_registered ?? false,
            ];
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to send OTP.', $exception);
        }
    }

    private function validateOtp(string $phone, string $otpCode, UserRole $role): void
    {
        $cachedOtp = Cache::get($this->cacheKey($phone, $role));

        if ($cachedOtp === null) {
            throw new HttpException(422, 'OTP has expired or was not sent. Please request a new OTP.');
        }

        if ($cachedOtp !== $otpCode) {
            throw new HttpException(422, 'Invalid OTP code.');
        }

        Cache::forget($this->cacheKey($phone, $role));
    }

    private function cacheKey(string $phone, UserRole $role): string
    {
        return config('otp.cache_prefix').$role->value.':'.$phone;
    }
}
