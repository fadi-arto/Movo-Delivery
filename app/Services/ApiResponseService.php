<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Str;

class ApiResponseService
{
    /**
     * @param  array<string, mixed>|JsonResource|ResourceCollection|null  $data
     */
    public function success(
        string $message,
        array|JsonResource|ResourceCollection|null $data = null,
        int $statusCode = 200,
    ): JsonResponse {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $this->formatData($data),
        ], $statusCode);
    }

    /**
     * @param  array<string, mixed>|JsonResource|ResourceCollection|null  $data
     */
    public function error(
        string $message,
        array|JsonResource|ResourceCollection|null $data = null,
        int $statusCode = 400,
    ): JsonResponse {
        return response()->json([
            'status' => false,
            'message' => $message,
            'data' => $this->formatData($data),
        ], $statusCode);
    }

    /**
     * @param  array{access_token: string, refresh_token: string, token_type: string, expires_in: int, user: \App\Models\User}  $result
     */
    public function authSuccess(string $message, array $result, int $statusCode = 200): JsonResponse
    {
        return $this->success($message, [
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => $result['token_type'],
            'expires_in' => $result['expires_in'],
            'user' => (new UserResource($result['user']))->resolve(request()),
        ], $statusCode);
    }

    /**
     * @param  array{access_token: string, refresh_token: string, token_type: string, expires_in: int}  $tokens
     */
    public function tokenSuccess(string $message, array $tokens): JsonResponse
    {
        return $this->success($message, $tokens);
    }

    /**
     * @param  array{items: array<int, mixed>, pagination: array<string, int|null>}  $paginatedData
     */
    public function paginatedSuccess(string $message, array $paginatedData): JsonResponse
    {
        return $this->success($message, $paginatedData);
    }

    private function formatData(mixed $data): mixed
    {
        if ($data instanceof JsonResource || $data instanceof ResourceCollection) {
            $data = $data->resolve(request());
        }

        return $this->convertKeysToCamelCase($data);
    }

    private function convertKeysToCamelCase(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $converted = [];

        foreach ($data as $key => $value) {
            $camelKey = is_string($key) ? Str::camel($key) : $key;
            $converted[$camelKey] = $this->convertKeysToCamelCase($value);
        }

        return $converted;
    }
}
