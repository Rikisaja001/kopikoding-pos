<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_name' => $this->customer_name,
            'payment_method' => $this->payment_method,
            'total_amount' => $this->total_amount,

            'items' => $this->whenLoaded('orderItems', function () {
                return $this->orderItems->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product?->name,
                        'quantity' => $item->quantity,
                        'price_at_purchase' => $item->price_at_purchase,
                        'subtotal' => $item->quantity * $item->price_at_purchase,
                    ];
                });
            }),

            'created_at' => $this->created_at,
        ];
    }
}