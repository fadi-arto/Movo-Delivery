<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'driver_id' => $this->driver_id,
            'pickup_address' => $this->pickup_address,
            'delivery_address' => $this->delivery_address,
            'status' => $this->status->value,
            'total_amount' => $this->total_amount,
            'customer' => new UserResource($this->whenLoaded('customer')),
            'driver' => new UserResource($this->whenLoaded('driver')),
            'tracking' => OrderTrackingResource::collection($this->whenLoaded('tracking')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
