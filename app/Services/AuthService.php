<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenBlacklistedException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthService
{
    private const string REFRESH_TOKEN_CLAIM = 'token_type';

    private const string REFRESH_TOKEN_VALUE = 'refresh';

    public function __construct(
        private readonly AuthRepositoryInterface $authRepository,
        private readonly OtpService $otpService,
    ) {}

    /**
     * @param  array{phone: string, otp_code: string, fcm_token: string}  $data
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int, is_registered: bool}
     */
    public function verifyCustomerOtp(array $data): array
    {
        try {
            $this->otpService->validateCustomerOtp($data['phone'], $data['otp_code']);

            $user = $this->authRepository->findByPhone($data['phone']);

            if ($user !== null && ! $user->isCustomer()) {
                throw new HttpException(422, 'Phone number is not valid for customer login.');
            }

            if ($user !== null) {
                $user = $this->authRepository->update($user, [
                    'fcm_token' => $data['fcm_token'],
                    'is_verified' => true,
                ]);
            } else {
                $user = $this->authRepository->create([
                    'phone' => $data['phone'],
                    'fcm_token' => $data['fcm_token'],
                    'is_verified' => true,
                    'is_registered' => false,
                    'role' => UserRole::Customer->value,
                ]);
            }

            return array_merge($this->generateTokens($user), [
                'is_registered' => $user->is_registered,
            ]);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'OTP verification failed.', $exception);
        }
    }

    /**
     * @param  array{phone: string, otp_code: string, fcm_token: string}  $data
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     */
    public function verifyDriverOtp(array $data): array
    {
        try {
            $this->otpService->validateDriverOtp($data['phone'], $data['otp_code']);

            $user = $this->authRepository->findByPhone($data['phone']);

            if ($user === null || ! $user->isDriver()) {
                throw new HttpException(422, 'Driver account not found. Contact admin.');
            }

            $user = $this->authRepository->update($user, [
                'fcm_token' => $data['fcm_token'],
                'is_verified' => true,
            ]);

            return $this->generateTokens($user);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Driver OTP verification failed.', $exception);
        }
    }

    /**
     * @param  array{name: string, address: string, latitude: float|int|string, longitude: float|int|string}  $data
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int, user: User}
     */
    public function registerCustomer(User $user, array $data): array
    {
        try {
            if (! $user->is_verified) {
                throw new HttpException(422, 'Phone number is not verified. Please verify OTP first.');
            }

            if ($user->is_registered) {
                throw new HttpException(422, 'Account is already registered.');
            }

            if (! $user->isCustomer()) {
                throw new HttpException(403, 'Only customers can register through this endpoint.');
            }

            $user = $this->authRepository->update($user, [
                'name' => $data['name'],
                'address' => $data['address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'is_registered' => true,
            ]);

            return array_merge($this->generateTokens($user), ['user' => $user]);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Registration failed.', $exception);
        }
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int, user: User}
     */
    public function adminLogin(array $credentials): array
    {
        try {
            if (! Auth::guard('api')->attempt([
                'email' => $credentials['email'],
                'password' => $credentials['password'],
            ])) {
                throw new UnauthorizedHttpException('Bearer', 'Invalid credentials.');
            }

            /** @var User $user */
            $user = Auth::guard('api')->user();

            if (! $user->isAdmin()) {
                throw new HttpException(403, 'Only admin accounts can login with email and password.');
            }

            return array_merge($this->generateTokens($user), ['user' => $user]);
        } catch (UnauthorizedHttpException|HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Admin login failed.', $exception);
        }
    }

    /**
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     */
    public function refresh(string $refreshToken): array
    {
        try {
            $payload = JWTAuth::setToken($refreshToken)->getPayload();

            if ($payload->get(self::REFRESH_TOKEN_CLAIM) !== self::REFRESH_TOKEN_VALUE) {
                throw new UnauthorizedHttpException('Bearer', 'Invalid refresh token.');
            }

            /** @var User $user */
            $user = JWTAuth::setToken($refreshToken)->toUser();

            JWTAuth::setToken($refreshToken)->invalidate();

            return $this->generateTokens($user);
        } catch (TokenExpiredException) {
            throw new UnauthorizedHttpException('Bearer', 'Refresh token has expired.');
        } catch (TokenInvalidException|TokenBlacklistedException) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid refresh token.');
        } catch (UnauthorizedHttpException $exception) {
            throw $exception;
        } catch (JWTException $exception) {
            throw new UnauthorizedHttpException('Bearer', 'Could not refresh token.', $exception);
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Token refresh failed.', $exception);
        }
    }

    public function logout(): void
    {
        try {
            JWTAuth::parseToken()->invalidate();
        } catch (JWTException $exception) {
            throw new UnauthorizedHttpException('Bearer', 'Could not logout.', $exception);
        }
    }

    /**
     * @param  array{name: string, email: string, phone: string}  $data
     */
    public function createDriver(array $data): User
    {
        try {
            if ($this->authRepository->findByEmail($data['email']) !== null) {
                throw new HttpException(422, 'Email is already registered.');
            }

            if ($this->authRepository->findByPhone($data['phone']) !== null) {
                throw new HttpException(422, 'Phone number is already registered.');
            }

            return $this->authRepository->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => UserRole::Driver->value,
                'is_verified' => false,
                'is_registered' => true,
            ]);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to create driver.', $exception);
        }
    }

    /**
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     */
    private function generateTokens(User $user): array
    {
        $accessToken = Auth::guard('api')
            ->claims([self::REFRESH_TOKEN_CLAIM => 'access'])
            ->login($user);

        $refreshToken = Auth::guard('api')
            ->setTTL((int) config('jwt.refresh_token_ttl'))
            ->claims([self::REFRESH_TOKEN_CLAIM => self::REFRESH_TOKEN_VALUE])
            ->login($user);

        Auth::guard('api')->setTTL((int) config('jwt.ttl'));

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
        ];
    }
}
