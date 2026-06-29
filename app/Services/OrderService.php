<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
    ) {}

    /**
     * @param  array{pickup_address: string, delivery_address: string, total_amount: float|int|string}  $data
     */
    public function createOrder(User $user, array $data): Order
    {
        try {
            if (! $user->isCustomer()) {
                throw new AccessDeniedHttpException('Only customers can create orders.');
            }

            if (! $user->is_registered) {
                throw new HttpException(422, 'Please complete registration before creating an order.');
            }

            return $this->orderRepository->create([
                'customer_id' => $user->id,
                'pickup_address' => $data['pickup_address'],
                'delivery_address' => $data['delivery_address'],
                'total_amount' => $data['total_amount'],
                'status' => OrderStatus::Pending,
            ]);
        } catch (AccessDeniedHttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to create order.', $exception);
        }
    }

    public function getOrder(User $user, int $orderId): Order
    {
        try {
            $order = $this->orderRepository->findById($orderId);

            if ($order === null) {
                throw new NotFoundHttpException('Order not found.');
            }

            if (! $this->canAccessOrder($user, $order)) {
                throw new AccessDeniedHttpException('You are not authorized to view this order.');
            }

            return $order;
        } catch (NotFoundHttpException|AccessDeniedHttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to retrieve order.', $exception);
        }
    }

    /**
     * @param  array{status: string, driver_id?: int|null}  $data
     */
    public function updateStatus(User $user, int $orderId, array $data): Order
    {
        try {
            $order = $this->orderRepository->findById($orderId);

            if ($order === null) {
                throw new NotFoundHttpException('Order not found.');
            }

            $newStatus = OrderStatus::from($data['status']);

            $this->authorizeStatusUpdate($user, $order, $newStatus, $data);

            $updateData = ['status' => $newStatus];

            if ($newStatus === OrderStatus::Assigned) {
                $updateData['driver_id'] = $data['driver_id'] ?? null;
            }

            return $this->orderRepository->update($order, $updateData);
        } catch (NotFoundHttpException|AccessDeniedHttpException|HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to update order status.', $exception);
        }
    }

    public function listCustomerOrders(User $user, int $perPage, int $page): LengthAwarePaginator
    {
        try {
            if (! $user->isCustomer()) {
                throw new AccessDeniedHttpException('Only customers can list their orders.');
            }

            if (! $user->is_registered) {
                throw new HttpException(422, 'Please complete registration before viewing orders.');
            }

            return $this->orderRepository->paginateByCustomerId($user->id, $perPage, $page);
        } catch (AccessDeniedHttpException|HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to retrieve orders.', $exception);
        }
    }

    public function getDriverOrders(User $user, int $driverId, int $perPage, int $page): LengthAwarePaginator
    {
        try {
            $driver = User::query()->find($driverId);

            if ($driver === null || $driver->role !== UserRole::Driver) {
                throw new NotFoundHttpException('Driver not found.');
            }

            if (! $user->isDriver() || $user->id !== $driverId) {
                throw new AccessDeniedHttpException('You can only view your own orders.');
            }

            return $this->orderRepository->paginateByDriverId($driverId, $perPage, $page);
        } catch (NotFoundHttpException|AccessDeniedHttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new HttpException(500, 'Failed to retrieve driver orders.', $exception);
        }
    }

    private function canAccessOrder(User $user, Order $order): bool
    {
        return $order->customer_id === $user->id
            || $order->driver_id === $user->id;
    }

    /**
     * @param  array{status: string, driver_id?: int|null}  $data
     */
    private function authorizeStatusUpdate(User $user, Order $order, OrderStatus $newStatus, array $data): void
    {
        if ($newStatus === OrderStatus::Cancelled) {
            if ($order->customer_id !== $user->id) {
                throw new AccessDeniedHttpException('Only the customer can cancel an order.');
            }

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Assigned], true)) {
                throw new HttpException(422, 'Order cannot be cancelled in its current status.');
            }

            return;
        }

        if ($newStatus === OrderStatus::Assigned) {
            if (empty($data['driver_id'])) {
                throw new HttpException(422, 'A driver must be assigned when setting status to assigned.');
            }

            $driver = User::query()->find($data['driver_id']);

            if ($driver === null || $driver->role !== UserRole::Driver) {
                throw new HttpException(422, 'Invalid driver specified.');
            }

            if ($order->status !== OrderStatus::Pending) {
                throw new HttpException(422, 'Only pending orders can be assigned.');
            }

            return;
        }

        if (! $user->isDriver() || $order->driver_id !== $user->id) {
            throw new AccessDeniedHttpException('Only the assigned driver can update this order status.');
        }

        $allowedTransitions = [
            OrderStatus::Assigned->value => [OrderStatus::PickedUp],
            OrderStatus::PickedUp->value => [OrderStatus::Delivered],
        ];

        $currentStatus = $order->status->value;
        $allowed = $allowedTransitions[$currentStatus] ?? [];

        if (! in_array($newStatus, $allowed, true)) {
            throw new HttpException(422, 'Invalid status transition.');
        }
    }
}
