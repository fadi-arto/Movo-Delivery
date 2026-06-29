<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Admin\StoreDriverRequest;
use App\Http\Resources\UserResource;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class DriverController extends BaseApiController
{
    public function __construct(
        ApiResponseService $apiResponse,
        private readonly AuthService $authService,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(StoreDriverRequest $request): JsonResponse
    {
        $driver = $this->authService->createDriver($request->validated());

        return $this->apiResponse->success(
            'Driver created successfully.',
            new UserResource($driver),
            201,
        );
    }
}
