<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderItemRequest;
use App\Models\Order;
use App\Services\OrderItemService;
use Illuminate\Http\JsonResponse;

class OrderItemController
{
    public function __construct(private OrderItemService $orderItemService) {}

    public function create(StoreOrderItemRequest $request, Order $order): JsonResponse
    {
        return $this->orderItemService->addItem($order, $request->validated());
    }
}
