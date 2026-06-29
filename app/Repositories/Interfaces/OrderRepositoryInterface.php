<?php

namespace App\Repositories\Interfaces;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{

    public function create(array $data): Order;

    public function findById(int $id): ?Order;


    public function update(Order $order, array $data): Order;

    public function paginateByCustomerId(int $customerId, int $perPage, int $page): LengthAwarePaginator;

    public function paginateByDriverId(int $driverId, int $perPage, int $page): LengthAwarePaginator;
}
