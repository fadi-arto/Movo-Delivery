<?php

namespace App\Repositories;

use App\Models\Order;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Order
    {
        return Order::query()->create($data);
    }

    public function findById(int $id): ?Order
    {
        return Order::query()
            ->with(['customer', 'driver', 'tracking'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Order $order, array $data): Order
    {
        $order->update($data);

        return $order->fresh(['customer', 'driver', 'tracking']);
    }

    public function paginateByCustomerId(int $customerId, int $perPage, int $page): LengthAwarePaginator
    {
        return Order::query()
            ->with(['customer', 'driver', 'tracking'])
            ->where('customer_id', $customerId)
            ->orderByDesc('created_at')
            ->paginate(perPage: $perPage, page: $page);
    }

    public function paginateByDriverId(int $driverId, int $perPage, int $page): LengthAwarePaginator
    {
        return Order::query()
            ->with(['customer', 'driver', 'tracking'])
            ->where('driver_id', $driverId)
            ->orderByDesc('created_at')
            ->paginate(perPage: $perPage, page: $page);
    }
}
