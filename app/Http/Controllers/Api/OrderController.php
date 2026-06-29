<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\PaginatedRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Services\ApiResponseService;
use App\Services\OrderService;
use App\Services\PaginationService;
use Illuminate\Http\JsonResponse;

class OrderController extends BaseApiController
{
    public function __construct(
        ApiResponseService $apiResponse,
        private readonly OrderService $orderService,
        private readonly PaginationService $paginationService,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(PaginatedRequest $request): JsonResponse
    {
        $paginator = $this->orderService->listCustomerOrders(
            $request->user(),
            $this->paginationService->resolvePerPage($request),
            $this->paginationService->resolvePage($request),
        );

        return $this->apiResponse->paginatedSuccess(
            'Orders retrieved successfully.',
            $this->paginationService->format($paginator, OrderResource::class),
        );
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            $request->user(),
            $request->validated(),
        );

        return $this->apiResponse->success(
            'Order created successfully.',
            new OrderResource($order->load(['customer', 'driver', 'tracking'])),
            201,
        );
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->getOrder(request()->user(), $id);

        return $this->apiResponse->success(
            'Order retrieved successfully.',
            new OrderResource($order),
        );
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id): JsonResponse
    {
        $order = $this->orderService->updateStatus(
            $request->user(),
            $id,
            $request->validated(),
        );

        return $this->apiResponse->success(
            'Order status updated successfully.',
            new OrderResource($order),
        );
    }

    public function driverOrders(PaginatedRequest $request, int $id): JsonResponse
    {
        $paginator = $this->orderService->getDriverOrders(
            $request->user(),
            $id,
            $this->paginationService->resolvePerPage($request),
            $this->paginationService->resolvePage($request),
        );

        return $this->apiResponse->paginatedSuccess(
            'Driver orders retrieved successfully.',
            $this->paginationService->format($paginator, OrderResource::class),
        );
    }
}
